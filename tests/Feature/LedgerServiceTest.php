<?php

namespace Tests\Feature;

use App\Enums\LedgerType;
use App\Enums\PaymentMethod;
use App\Enums\StudentStatus;
use App\Exceptions\LedgerException;
use App\Models\Family;
use App\Models\LedgerEntry;
use App\Models\Student;
use App\Models\User;
use App\Services\LedgerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LedgerServiceTest extends TestCase
{
    use RefreshDatabase;

    private LedgerService $ledger;

    private User $manager;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ledger = app(LedgerService::class);
        $this->manager = User::factory()->vendorManager()->create();
    }

    private function family(int $children = 3): array
    {
        $family = Family::factory()->create();

        return Student::factory()->count($children)->for($family)->create()->all();
    }

    private function assertLedgerMatches(Student ...$students): void
    {
        foreach ($students as $s) {
            $this->assertSame($this->ledger->ledgerBalance($s), $s->fresh()->balance, "ledger vs cache for {$s->student_code}");
        }
    }

    public function test_top_up_credits_balance_with_sequential_receipts(): void
    {
        [$a] = $this->family(1);

        $first = $this->ledger->topUp([$a->id => 5000], PaymentMethod::Cash, $this->manager)->first();
        $second = $this->ledger->topUp([$a->id => 2000], PaymentMethod::Mmg, $this->manager)->first();

        $this->assertSame('TU-10001', $first->reference);
        $this->assertSame('TU-10002', $second->reference);
        $this->assertSame(7000, $a->fresh()->balance);
        $this->assertSame(7000, $second->balance_after);
        $this->assertSame($this->manager->vendor_id, $second->vendor_id);
        $this->assertLedgerMatches($a);
    }

    public function test_split_top_up_across_siblings(): void
    {
        [$a, $b, $c] = $this->family();

        $entries = $this->ledger->topUp([$a->id => 3000, $b->id => 2000, $c->id => 0], PaymentMethod::BankTransfer, $this->manager);

        $this->assertCount(2, $entries);
        $this->assertSame([3000, 2000, 0], [$a->fresh()->balance, $b->fresh()->balance, $c->fresh()->balance]);
        $this->assertEqualsCanonicalizing(['TU-10001', 'TU-10002'], $entries->pluck('reference')->all());
    }

    public function test_top_up_cannot_span_two_families(): void
    {
        [$a] = $this->family(1);
        [$b] = $this->family(1);

        $this->expectException(LedgerException::class);
        $this->ledger->topUp([$a->id => 100, $b->id => 100], PaymentMethod::Cash, $this->manager);
    }

    public function test_top_up_rejects_zero_and_negative(): void
    {
        [$a] = $this->family(1);

        foreach ([[$a->id => 0], [$a->id => -50]] as $amounts) {
            try {
                $this->ledger->topUp($amounts, PaymentMethod::Cash, $this->manager);
                $this->fail('expected LedgerException');
            } catch (LedgerException) {
            }
        }

        $this->assertSame(0, LedgerEntry::count());
    }

    public function test_sale_for_siblings_deducts_each_childs_own_balance(): void
    {
        // Matches the prototype check: Maya 2,400→900, Dev 6,000→4,700, Arjun 9,200→7,400.
        [$maya, $dev, $arjun] = $this->family();
        $this->ledger->topUp([$maya->id => 2400, $dev->id => 6000, $arjun->id => 9200], PaymentMethod::Cash, $this->manager);

        $entries = $this->ledger->sell([
            $maya->id => [['item' => 'Lunch', 'amount' => 1500]],
            $dev->id => [['item' => 'Snack', 'amount' => 300], ['item' => 'Breakfast', 'amount' => 1000]],
            $arjun->id => [['item' => 'Lunch', 'amount' => 1800]],
        ], $this->manager);

        $this->assertCount(4, $entries);
        $this->assertSame([900, 4700, 7400], [$maya->fresh()->balance, $dev->fresh()->balance, $arjun->fresh()->balance]);
        $this->assertTrue($entries->every(fn ($e) => $e->type === LedgerType::Sale && $e->amount < 0));
        $this->assertLedgerMatches($maya, $dev, $arjun);
    }

    public function test_sale_may_go_negative(): void
    {
        [$a] = $this->family(1);

        $this->ledger->sell([$a->id => [['item' => 'Lunch', 'amount' => 1500]]], $this->manager);

        $this->assertSame(-1500, $a->fresh()->balance);
    }

    public function test_sale_is_all_or_nothing_when_a_sibling_is_on_hold(): void
    {
        [$a, $b] = $this->family(2);
        $this->ledger->topUp([$a->id => 5000, $b->id => 5000], PaymentMethod::Cash, $this->manager);
        $b->update(['held_at' => now(), 'hold_reason' => 'Unpaid balance']);

        try {
            $this->ledger->sell([
                $a->id => [['item' => 'Lunch', 'amount' => 1500]],
                $b->id => [['item' => 'Lunch', 'amount' => 1500]],
            ], $this->manager);
            $this->fail('expected LedgerException');
        } catch (LedgerException $e) {
            $this->assertStringContainsString('on hold', $e->getMessage());
        }

        $this->assertSame(5000, $a->fresh()->balance, 'no partial sale');
        $this->assertSame(0, LedgerEntry::where('type', 'sale')->count());
    }

    public function test_inactive_students_cannot_transact(): void
    {
        [$a] = $this->family(1);
        $a->update(['status' => StudentStatus::Withdrawn]);

        $this->expectException(LedgerException::class);
        $this->ledger->topUp([$a->id => 100], PaymentMethod::Cash, $this->manager);
    }

    public function test_void_reverses_a_sale_once(): void
    {
        [$a] = $this->family(1);
        $this->ledger->topUp([$a->id => 3000], PaymentMethod::Cash, $this->manager);
        $sale = $this->ledger->sell([$a->id => [['item' => 'Lunch', 'amount' => 1500]]], $this->manager)->first();

        $void = $this->ledger->void($sale, $this->manager, 'Rang up twice');

        $this->assertSame(1500, $void->amount);
        $this->assertSame($sale->id, $void->related_entry_id);
        $this->assertSame(3000, $a->fresh()->balance);

        $this->expectException(LedgerException::class);
        $this->ledger->void($sale, $this->manager, 'again');
    }

    public function test_only_sales_can_be_voided(): void
    {
        [$a] = $this->family(1);
        $topUp = $this->ledger->topUp([$a->id => 3000], PaymentMethod::Cash, $this->manager)->first();

        $this->expectException(LedgerException::class);
        $this->ledger->void($topUp, $this->manager, 'mistake');
    }

    public function test_transfer_between_siblings(): void
    {
        [$a, $b] = $this->family(2);
        $this->ledger->topUp([$a->id => 5000], PaymentMethod::Cash, $this->manager);

        [$out, $in] = $this->ledger->transfer($a, $b, 2000, $this->manager, 'Mum emailed 11 Dec');

        $this->assertSame([3000, 2000], [$a->fresh()->balance, $b->fresh()->balance]);
        $this->assertSame('TR-10001', $in->reference);
        $this->assertSame($out->id, $in->related_entry_id);
        $this->assertLedgerMatches($a, $b);
    }

    public function test_transfer_rules(): void
    {
        [$a, $b] = $this->family(2);
        [$other] = $this->family(1);
        $this->ledger->topUp([$a->id => 1000], PaymentMethod::Cash, $this->manager);

        $cases = [
            'more than balance' => fn () => $this->ledger->transfer($a, $b, 1500, $this->manager, 'parent asked'),
            'no parent request' => fn () => $this->ledger->transfer($a, $b, 500, $this->manager, '  '),
            'other family' => fn () => $this->ledger->transfer($a, $other, 500, $this->manager, 'parent asked'),
            'same child' => fn () => $this->ledger->transfer($a, $a, 500, $this->manager, 'parent asked'),
        ];

        foreach ($cases as $name => $attempt) {
            try {
                $attempt();
                $this->fail("{$name} should be refused");
            } catch (LedgerException) {
            }
        }

        $this->assertSame(1000, $a->fresh()->balance);
    }

    public function test_ledger_verify_command(): void
    {
        [$a] = $this->family(1);
        $this->ledger->topUp([$a->id => 1000], PaymentMethod::Cash, $this->manager);

        $this->artisan('ledger:verify')->assertSuccessful();

        $a->forceFill(['balance' => 999])->save();
        $this->artisan('ledger:verify')->assertFailed();
    }
}
