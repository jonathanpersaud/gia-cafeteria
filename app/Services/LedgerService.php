<?php

namespace App\Services;

use App\Enums\LedgerType;
use App\Enums\PaymentMethod;
use App\Enums\StudentStatus;
use App\Exceptions\LedgerException;
use App\Models\AuditLog;
use App\Models\LedgerEntry;
use App\Models\Student;
use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The only place balances change. Each call runs in one database transaction,
 * locks the students it touches (in id order, to avoid deadlocks), writes one
 * append-only ledger row per student and updates the cached balance to match.
 */
class LedgerService
{
    /**
     * Record a top-up. Pass several students to split one payment across
     * siblings; each child gets their own TU- receipt number.
     *
     * @param  array<int, int>  $amounts  student id => amount (whole G$)
     * @return Collection<int, LedgerEntry>
     */
    public function topUp(array $amounts, PaymentMethod $method, User $by, ?string $note = null): Collection
    {
        $amounts = array_filter($amounts, fn ($a) => (int) $a !== 0);

        if ($amounts === []) {
            throw new LedgerException('Enter an amount for at least one student.');
        }

        foreach ($amounts as $amount) {
            if ((int) $amount <= 0) {
                throw new LedgerException('Top-up amounts must be more than zero.');
            }
        }

        return DB::transaction(function () use ($amounts, $method, $by, $note) {
            $students = $this->lock(array_keys($amounts));
            $this->assertSameFamily($students);

            return $students->map(function (Student $student) use ($amounts, $method, $by, $note) {
                $this->assertCanTransact($student);

                return $this->post($student, LedgerType::TopUp, (int) $amounts[$student->id], $by, [
                    'method' => $method,
                    'reference' => $this->nextReference('TU'),
                    'note' => $note,
                ]);
            })->values();
        });
    }

    /**
     * Record a counter sale for one or more students (siblings served together).
     * All lines succeed or none do. Students on hold cannot buy.
     *
     * @param  array<int, list<array{item: string, amount: int}>>  $lines  student id => items
     * @return Collection<int, LedgerEntry>
     */
    public function sell(array $lines, User $by, ?int $counterId = null): Collection
    {
        $lines = array_filter($lines);

        if ($lines === []) {
            throw new LedgerException('Add at least one item.');
        }

        return DB::transaction(function () use ($lines, $by, $counterId) {
            $students = $this->lock(array_keys($lines));
            $entries = collect();

            foreach ($students as $student) {
                $this->assertCanTransact($student);

                if ($student->isOnHold()) {
                    throw new LedgerException("{$student->full_name}'s account is on hold: {$student->hold_reason}");
                }

                foreach ($lines[$student->id] as $line) {
                    $amount = (int) $line['amount'];

                    if ($amount <= 0) {
                        throw new LedgerException('Item prices must be more than zero.');
                    }

                    $entries->push($this->post($student, LedgerType::Sale, -$amount, $by, [
                        'item' => mb_substr((string) $line['item'], 0, 64),
                        'counter_id' => $counterId,
                    ]));
                }
            }

            return $entries;
        });
    }

    /** Reverse a sale in full. Only sales can be voided, and only once. */
    public function void(LedgerEntry $sale, User $by, string $reason): LedgerEntry
    {
        if ($sale->type !== LedgerType::Sale) {
            throw new LedgerException('Only sales can be voided.');
        }

        if (trim($reason) === '') {
            throw new LedgerException('Give a reason for the void.');
        }

        return DB::transaction(function () use ($sale, $by, $reason) {
            $student = $this->lock([$sale->student_id], withTrashed: true)->first();

            $alreadyVoided = LedgerEntry::where('related_entry_id', $sale->id)
                ->where('type', LedgerType::Void)
                ->lockForUpdate()
                ->exists();

            if ($alreadyVoided) {
                throw new LedgerException('This sale has already been voided.');
            }

            return $this->post($student, LedgerType::Void, -$sale->amount, $by, [
                'item' => $sale->item,
                'note' => $reason,
                'related_entry_id' => $sale->id,
                'counter_id' => $sale->counter_id,
            ]);
        });
    }

    /**
     * Move money between siblings. Only on the parent's request, which must be
     * recorded; a child cannot take a sibling's money.
     *
     * @return array{0: LedgerEntry, 1: LedgerEntry} [out, in]
     */
    public function transfer(Student $from, Student $to, int $amount, User $by, string $parentRequest): array
    {
        if ($from->is($to)) {
            throw new LedgerException('Choose two different children.');
        }

        if ($amount <= 0) {
            throw new LedgerException('The amount must be more than zero.');
        }

        if (trim($parentRequest) === '') {
            throw new LedgerException("Record the parent's request before moving money.");
        }

        return DB::transaction(function () use ($from, $to, $amount, $by, $parentRequest) {
            $students = $this->lock([$from->id, $to->id]);
            $this->assertSameFamily($students);
            $from = $students->firstWhere('id', $from->id);
            $to = $students->firstWhere('id', $to->id);

            $this->assertCanTransact($from);
            $this->assertCanTransact($to);

            if ($amount > $from->balance) {
                throw new LedgerException("{$from->first_name} only has ".Money::format(max(0, $from->balance)).' to move.');
            }

            $reference = $this->nextReference('TR');

            $out = $this->post($from, LedgerType::TransferOut, -$amount, $by, [
                'reference' => $reference.'-OUT', 'note' => $parentRequest,
            ]);
            $in = $this->post($to, LedgerType::TransferIn, $amount, $by, [
                'reference' => $reference, 'note' => $parentRequest, 'related_entry_id' => $out->id,
            ]);

            return [$out, $in];
        });
    }

    /** Sum of the ledger for a student; should always equal the cached balance. */
    public function ledgerBalance(Student $student): int
    {
        return (int) LedgerEntry::where('student_id', $student->id)->sum('amount');
    }

    /** @return Collection<int, Student> */
    private function lock(array $ids, bool $withTrashed = false): Collection
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        sort($ids);

        $students = Student::query()
            ->when($withTrashed, fn ($q) => $q->withTrashed())
            ->whereKey($ids)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        if ($students->count() !== count($ids)) {
            throw new LedgerException('Student not found.');
        }

        return $students;
    }

    private function assertCanTransact(Student $student): void
    {
        if ($student->trashed() || $student->status !== StudentStatus::Active) {
            throw new LedgerException("{$student->full_name} is not an active student.");
        }
    }

    private function assertSameFamily(Collection $students): void
    {
        if ($students->pluck('family_id')->unique()->count() > 1) {
            throw new LedgerException('All students must be in the same family.');
        }
    }

    private function post(Student $student, LedgerType $type, int $amount, User $by, array $extra = []): LedgerEntry
    {
        $newBalance = $student->balance + $amount;

        $entry = LedgerEntry::create([
            'student_id' => $student->id,
            'vendor_id' => $by->vendor_id,
            'user_id' => $by->id,
            'type' => $type,
            'amount' => $amount,
            'balance_after' => $newBalance,
        ] + $extra);

        $student->forceFill(['balance' => $newBalance])->save();

        AuditLog::create([
            'user_id' => $by->id,
            'action' => 'ledger.'.$type->value,
            'subject_type' => $student->getMorphClass(),
            'subject_id' => $student->id,
            'changes' => ['entry_id' => $entry->id, 'amount' => $amount, 'balance_after' => $newBalance],
        ]);

        return $entry;
    }

    private function nextReference(string $prefix): string
    {
        $row = DB::table('reference_sequences')->where('prefix', $prefix)->lockForUpdate()->first();
        $value = $row ? $row->next_value : 10001;

        DB::table('reference_sequences')->updateOrInsert(['prefix' => $prefix], ['next_value' => $value + 1]);

        return "{$prefix}-{$value}";
    }
}
