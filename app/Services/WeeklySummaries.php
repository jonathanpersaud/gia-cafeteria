<?php

namespace App\Services;

use App\Enums\LedgerType;
use App\Enums\StudentStatus;
use App\Models\Family;
use App\Models\LedgerEntry;
use App\Models\ParentMessage;
use App\Support\Money;
use Carbon\CarbonImmutable;

/**
 * Weekly balance summaries for every family, sent within the provider's daily
 * limit. Families go in surname order; whatever doesn't fit today goes out on
 * the next run, and a family is never sent the same week twice.
 */
class WeeklySummaries
{
    public function __construct(private ParentNotifier $notifier) {}

    /** Monday of last week, in the school's time zone. */
    /**
     * The Monday of the week being summarised. Sending starts on the chosen day
     * (Settings → Email) and carries on daily until every family has had it.
     * A Monday–Friday send day summarises the week before; Saturday or Sunday
     * summarises the school week just finished.
     */
    public function weekStart(?CarbonImmutable $now = null): CarbonImmutable
    {
        $now ??= CarbonImmutable::now(config('app.timezone'));
        $day = min(7, max(1, (int) config('cafeteria.weekly_day', 1)));
        $cycle = $now->startOfWeek()->addDays($day - 1);
        if ($now->isoWeekday() < $day) {
            $cycle = $cycle->subWeek();
        }

        return $day >= 6 ? $cycle->startOfWeek() : $cycle->startOfWeek()->subWeek();
    }

    /** When the next batch starts, e.g. "Monday 6:30 am". */
    public function scheduleLabel(): string
    {
        $day = CarbonImmutable::now()->startOfWeek()->addDays(min(7, max(1, (int) config('cafeteria.weekly_day', 1))) - 1)->format('l');
        $time = CarbonImmutable::createFromFormat('H:i', (string) config('cafeteria.weekly_time', '06:30'))->format('g:i a');

        return "{$day} {$time}";
    }

    public function reference(CarbonImmutable $weekStart): string
    {
        return 'WK-'.$weekStart->toDateString();
    }

    /** Emails left today after the reserve kept for receipts and alerts. */
    public function budgetToday(): int
    {
        $tz = config('app.timezone');
        $sentToday = ParentMessage::whereNotNull('sent_at')
            ->where('sent_at', '>=', CarbonImmutable::now($tz)->startOfDay()->utc())->count();

        return max(0, (int) config('cafeteria.mail_daily_limit') - (int) config('cafeteria.mail_reserve') - $sentToday);
    }

    /** Families still due a summary for this week, in surname order. */
    public function pending(CarbonImmutable $weekStart)
    {
        $done = ParentMessage::where('type', ParentMessage::TYPE_WEEKLY)
            ->where('reference', $this->reference($weekStart))->whereNotNull('sent_at')
            ->distinct()->pluck('family_id');

        return Family::current()
            ->whereNotIn('id', $done)
            ->whereHas('students', fn ($q) => $q->where('status', StudentStatus::Active))
            ->whereHas('guardians', fn ($q) => $q->whereNotNull('email')->where('email', '!=', ''))
            ->with(['students' => fn ($q) => $q->where('status', StudentStatus::Active)->orderBy('first_name'), 'guardians'])
            ->orderBy('surname')->orderBy('code')
            ->get();
    }

    /**
     * @return array{sent_families: int, emails: int, remaining: int, budget: int}
     */
    public function run(bool $dryRun = false, ?CarbonImmutable $now = null): array
    {
        $weekStart = $this->weekStart($now);
        $weekEnd = $weekStart->endOfWeek();
        $budget = $this->budgetToday();
        $pending = $this->pending($weekStart);
        $sentFamilies = 0;
        $emails = 0;

        foreach ($pending as $family) {
            $cost = $family->guardians->filter(fn ($g) => filled($g->email))->count();

            if ($emails + $cost > $budget) {
                break;
            }

            if (! $dryRun) {
                $this->notifier->sendToFamily(
                    $family,
                    ParentMessage::TYPE_WEEKLY,
                    'Cafeteria summary, week of '.$weekStart->format('j M Y'),
                    $this->lines($family, $weekStart, $weekEnd),
                    $family->students->pluck('id')->all(),
                    $this->reference($weekStart),
                );
            }

            $sentFamilies++;
            $emails += $cost;
        }

        return ['sent_families' => $sentFamilies, 'emails' => $emails, 'remaining' => $pending->count() - $sentFamilies, 'budget' => $budget];
    }

    /** @return list<string> */
    public function lines(Family $family, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $lines = ['Here is last week’s cafeteria summary ('.$from->format('j M').' to '.$to->format('j M Y').').'];

        foreach ($family->students as $student) {
            $entries = LedgerEntry::where('student_id', $student->id)
                ->whereBetween('created_at', [$from->startOfDay()->utc(), $to->endOfDay()->utc()])->get();
            $spent = -$entries->whereIn('type', [LedgerType::Sale, LedgerType::Void])->sum('amount');
            $added = $entries->where('type', LedgerType::TopUp)->sum('amount');
            $purchases = $entries->where('type', LedgerType::Sale)->count();

            $line = "{$student->first_name}: spent ".Money::format($spent)." on {$purchases} ".($purchases === 1 ? 'purchase' : 'purchases');
            if ($added > 0) {
                $line .= ', topped up '.Money::format($added);
            }
            $line .= '. Balance now '.Money::format($student->balance).'.';
            if ($student->balance < 0) {
                $line .= ' This account is overdrawn; please top up.';
            } elseif ($student->balance < $student->effectiveAlertLevel()) {
                $line .= ' This is below the low-balance level.';
            }
            $lines[] = $line;
        }

        $lines[] = 'Top up at the cafeteria counter. Reply to this email if anything looks wrong.';

        return $lines;
    }
}
