<?php

use App\Models\LedgerEntry;
use App\Models\Student;
use App\Services\WeeklySummaries;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('ledger:verify', function () {
    // Each student's cached balance must equal the sum of their ledger entries.
    $mismatches = Student::withTrashed()
        ->leftJoinSub(
            LedgerEntry::selectRaw('student_id, SUM(amount) as total')->groupBy('student_id'),
            'l', 'l.student_id', '=', 'students.id'
        )
        ->whereRaw('students.balance <> COALESCE(l.total, 0)')
        ->get(['students.student_code', 'students.balance', 'l.total']);

    if ($mismatches->isEmpty()) {
        $this->info('All balances match the ledger.');

        return 0;
    }

    $this->table(['Student', 'Cached balance', 'Ledger total'], $mismatches->map(fn ($m) => [$m->student_code, $m->balance, (int) $m->total]));

    return 1;
})->purpose('Check every student balance against the ledger');

Artisan::command('gia:weekly-summaries {--dry-run : Count what would be sent without sending}', function (WeeklySummaries $summaries) {
    if (! config('cafeteria.weekly_summaries') && ! $this->option('dry-run')) {
        $this->warn('Weekly summaries are turned off in Settings.');

        return 0;
    }

    $result = $summaries->run((bool) $this->option('dry-run'));
    $verb = $this->option('dry-run') ? 'Would send' : 'Sent';
    $this->info("{$verb} {$result['emails']} emails to {$result['sent_families']} families (today's budget {$result['budget']}). {$result['remaining']} families left for the next run.");

    return 0;
})->purpose('Send last week\'s summary to each family, within the daily email limit');

// Runs daily at the time chosen in Settings → Email. From the chosen day, each run sends what fits
// in the day's email budget until every family has had the summary.
Schedule::command('gia:weekly-summaries')->dailyAt((string) config('cafeteria.weekly_time', '06:30'))->timezone(config('app.timezone'))->withoutOverlapping();
