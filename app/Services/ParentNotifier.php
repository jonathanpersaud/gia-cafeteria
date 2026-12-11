<?php

namespace App\Services;

use App\Enums\LedgerType;
use App\Mail\ParentEmail;
use App\Models\Family;
use App\Models\LedgerEntry;
use App\Models\ParentMessage;
use App\Models\Student;
use App\Support\Money;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Sends emails to a family's guardians and logs each one for "Parent messages".
 */
class ParentNotifier
{
    /** @param Collection<int, LedgerEntry> $entries top-up entries for one family */
    public function topUpReceipt(Collection $entries): void
    {
        $entries = $entries->filter(fn (LedgerEntry $e) => $e->type === LedgerType::TopUp);

        if ($entries->isEmpty()) {
            return;
        }

        $entries->load('student.family');
        $family = $entries->first()->student->family;
        $method = $entries->first()->method?->label();
        $total = (int) $entries->sum('amount');

        $lines = ['We received your payment of '.Money::format($total).($method ? " by {$method}" : '').'.'];

        foreach ($entries as $entry) {
            $lines[] = "{$entry->student->first_name}: ".Money::format($entry->amount)
                ." added, receipt {$entry->reference}. New balance ".Money::format($entry->balance_after).'.';
        }

        $this->send(
            $family,
            ParentMessage::TYPE_TOP_UP,
            'Top-up receipt '.$entries->pluck('reference')->implode(', '),
            $lines,
            $entries->pluck('student_id')->all(),
            $entries->pluck('reference')->implode(' '),
        );
    }

    /**
     * After a sale: alert the family when a child's balance first drops below
     * their alert level, or first goes negative. One email per crossing.
     */
    public function balanceAlerts(Student $student, int $balanceBefore): void
    {
        $after = $student->balance;
        $level = $student->effectiveAlertLevel();
        $family = $student->family;

        if ($balanceBefore >= 0 && $after < 0) {
            $this->send($family, ParentMessage::TYPE_NEGATIVE_BALANCE,
                "{$student->first_name}'s cafeteria balance is negative",
                ["{$student->first_name}'s balance is now ".Money::format($after).'.',
                    'Please top up so the amount owed is cleared.'],
                [$student->id]);

            return;
        }

        if ($balanceBefore >= $level && $after < $level && $after >= 0) {
            $this->send($family, ParentMessage::TYPE_LOW_BALANCE,
                "{$student->first_name}'s cafeteria balance is low",
                ["{$student->first_name}'s balance is down to ".Money::format($after).'.',
                    'You can top up at the cafeteria counter with cash, POS card, MMG or bank transfer.'],
                [$student->id]);
        }
    }

    /** @param list<string> $lines */
    private function send(Family $family, string $type, string $subject, array $lines, array $studentIds, ?string $reference = null): void
    {
        $guardians = $family->guardians()->whereNotNull('email')->where('email', '!=', '')->get();

        foreach ($guardians as $guardian) {
            $greeting = "Dear {$guardian->name},";

            // The money has already moved; a mail failure must not undo or hide that.
            // An unsent message is logged with no sent_at so it can be resent.
            try {
                Mail::to($guardian->email)->send(new ParentEmail($subject, $greeting, $lines));
                $sentAt = now();
            } catch (Throwable $e) {
                report($e);
                $sentAt = null;
            }

            ParentMessage::create([
                'family_id' => $family->id,
                'guardian_id' => $guardian->id,
                'type' => $type,
                'to_email' => $guardian->email,
                'subject' => $subject,
                'student_ids' => $studentIds,
                'reference' => $reference,
                'body' => $greeting."\n\n".implode("\n\n", $lines),
                'sent_at' => $sentAt,
            ]);
        }
    }
}
