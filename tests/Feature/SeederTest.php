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

        $this->assertSame(3, Family::count());
        $this->assertSame(5, Student::count());
        $this->assertSame(5, User::count());
        $this->assertSame(3, Family::where('code', 'PERSAUD-F01')->first()->students()->count());
    }
}
