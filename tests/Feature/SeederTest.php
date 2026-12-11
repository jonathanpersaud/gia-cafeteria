<?php

namespace Tests\Feature;

use App\Models\Family;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_seed_runs_twice_without_duplicates(): void
    {
        $this->seed();
        $this->seed();

        $this->assertSame(10, Family::count());
        $this->assertSame(16, Student::count());
        $this->assertSame(5, User::count());
        // Ends on the prototype's balances, and the cached balances match the ledger.
        $this->assertSame(-1500, Student::where('student_code', 'GIA-1004')->value('balance'));
        $this->assertSame(22000, Student::where('student_code', 'GIA-1011')->value('balance'));
        $this->artisan('ledger:verify')->assertSuccessful();
        $this->assertSame(3, Family::where('code', 'PERSAUD-F01')->first()->students()->count());
    }
}
