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

    public function holdPlaced(Student $student): void
    {
        $this->send($student->family, ParentMessage::TYPE_HOLD,
            "{$student->first_name}'s cafeteria account is on hold",
            ["{$student->first_name}'s cafeteria account has been put on hold: {$student->hold_reason}.",
                "{$student->first_name} can't buy from the cafeteria until the hold is released. Current balance: ".Money::format($student->balance).'.',
                'Please contact the cafeteria manager to resolve it.'],
            [$student->id]);
    }

    public function holdReleased(Student $student): void
    {
        $this->send($student->family, ParentMessage::TYPE_RELEASE,
            "{$student->first_name}'s cafeteria account is active again",
            ["The hold on {$student->first_name}'s cafeteria account has been released, so they can buy again.",
                'Current balance: '.Money::format($student->balance).'.'],
            [$student->id]);
    }

    public function transfer(LedgerEntry $out, LedgerEntry $in): void
    {
        $out->loadMissing('student.family');
        $in->loadMissing('student');
        $from = $out->student;
        $to = $in->student;

        $this->send($from->family, ParentMessage::TYPE_TRANSFER,
            "Transfer {$in->reference}: ".Money::format($in->amount)." from {$from->first_name} to {$to->first_name}",
            ['As you asked, we moved '.Money::format($in->amount)." from {$from->first_name} to {$to->first_name} (reference {$in->reference}).",
                "{$from->first_name}'s new balance: ".Money::format($out->balance_after).'.',
                "{$to->first_name}'s new balance: ".Money::format($in->balance_after).'.'],
            [$from->id, $to->id],
            $in->reference);
    }

    public function saleVoided(LedgerEntry $void): void
    {
        $void->loadMissing('student.family');
        $student = $void->student;

        $this->send($student->family, ParentMessage::TYPE_VOID,
            "Refund to {$student->first_name}'s cafeteria account",
            ['A sale of '.Money::format($void->amount)." ({$void->item}) was cancelled and the money returned to {$student->first_name}'s account.",
                'New balance: '.Money::format($void->balance_after).'.'],
            [$student->id]);
    }

    /** Send a logged message again, optionally to a corrected address. */
    public function resend(ParentMessage $message, ?string $toEmail = null): ParentMessage
    {
        $to = $toEmail ?: $message->to_email;
        [$greeting, $rest] = array_pad(explode("\n\n", $message->body, 2), 2, '');
        $lines = $rest === '' ? [] : explode("\n\n", $rest);

        try {
            Mail::to($to)->send(new ParentEmail($message->subject, $greeting, $lines));
            $sentAt = now();
        } catch (Throwable $e) {
            report($e);
            $sentAt = null;
        }

        return ParentMessage::create([
            'family_id' => $message->family_id,
            'guardian_id' => $message->guardian_id,
            'type' => $message->type,
            'to_email' => $to,
            'subject' => $message->subject,
            'student_ids' => $message->student_ids,
            'reference' => $message->reference,
            'body' => $message->body,
            'sent_at' => $sentAt,
            'resent_from_id' => $message->id,
        ]);
    }

    /** @param list<string> $lines */
    public function sendToFamily(Family $family, string $type, string $subject, array $lines, array $studentIds, ?string $reference = null): void
    {
        $this->send($family, $type, $subject, $lines, $studentIds, $reference);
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
