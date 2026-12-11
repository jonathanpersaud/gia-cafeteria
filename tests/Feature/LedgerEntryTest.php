<?php

namespace Tests\Feature;

use App\Enums\LedgerType;
use App\Models\LedgerEntry;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class LedgerEntryTest extends TestCase
{
    use RefreshDatabase;

    private function entry(): LedgerEntry
    {
        return LedgerEntry::create([
            'student_id' => Student::factory()->create()->id,
            'type' => LedgerType::TopUp,
            'amount' => 5000,
            'balance_after' => 5000,
            'reference' => 'TU-10001',
        ]);
    }

    public function test_entries_cannot_be_changed(): void
    {
        $entry = $this->entry();

        $this->expectException(LogicException::class);
        $entry->update(['amount' => 1]);
    }

    public function test_entries_cannot_be_deleted(): void
    {
        $entry = $this->entry();

        $this->expectException(LogicException::class);
        $entry->delete();
    }

    public function test_balance_is_not_mass_assignable(): void
    {
        $student = Student::factory()->create();
        $student->update(['balance' => 99999]);

        $this->assertSame(0, $student->fresh()->balance);
    }
}
