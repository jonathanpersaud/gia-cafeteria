<?php

use App\Models\LedgerEntry;
use App\Models\Student;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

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
