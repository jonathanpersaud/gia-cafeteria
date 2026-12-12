<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Mail\ParentEmail;
use App\Models\Family;
use App\Models\Guardian;
use App\Models\ParentMessage;
use App\Models\QuickSaleItem;
use App\Models\Student;
use App\Models\User;
use App\Models\Vendor;
use App\Services\LedgerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CounterSaleTest extends TestCase
{
    use RefreshDatabase;

    private User $staff;

    private QuickSaleItem $lunch;

    private Student $maya;

    private Student $dev;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();

        $vendor = Vendor::factory()->create();
        $this->staff = User::factory()->counterStaff(vendor: $vendor)->create();
        $this->lunch = QuickSaleItem::create(['vendor_id' => $vendor->id, 'label' => 'Lunch', 'price' => 1500]);

        $family = Family::create(['code' => 'PERSAUD-F01', 'surname' => 'Persaud']);
        Guardian::create(['family_id' => $family->id, 'name' => 'Priya Persaud', 'email' => 'priya@example.test']);
        $this->maya = Student::factory()->for($family)->create(['student_code' => 'GIA-1001', 'first_name' => 'Maya', 'last_name' => 'Persaud', 'allergies' => 'Peanuts']);
        $this->dev = Student::factory()->for($family)->create(['student_code' => 'GIA-1002', 'first_name' => 'Dev', 'last_name' => 'Persaud']);

        app(LedgerService::class)->topUp([$this->maya->id => 4000, $this->dev->id => 6000], PaymentMethod::Cash, User::factory()->vendorManager($vendor)->create());

        $this->actingAs($this->staff);
    }

    public function test_scan_shows_student_card_with_allergy_and_siblings(): void
    {
        $this->post('/counter/start', ['code' => 'GIA-1001'])->assertRedirect('/counter');

        $this->get('/counter')->assertOk()
            ->assertSee('Maya Persaud')
            ->assertSee('PERSAUD-F01')
            ->assertSee('ALLERGY')->assertDontSee('Peanuts')
            ->assertSee('G$4,000')
            ->assertSee('1 sibling · tap a name to add')
            ->assertSee('Dev');
    }

    public function test_unknown_badge_falls_back_to_name_search(): void
    {
        $this->post('/counter/start', ['code' => 'maya'])->assertRedirect('/counter?q=maya');
        $this->get('/counter?q=maya')->assertSee('Maya Persaud');
    }

    public function test_single_sale_then_next_student(): void
    {
        $this->post('/counter/start', ['code' => 'GIA-1001']);
        $this->post('/counter/add', ['item_id' => $this->lunch->id]);
        $this->get('/counter')->assertSee('Confirm G$1,500');

        $this->post('/counter/confirm')->assertRedirect('/counter');
        $this->assertSame(2500, $this->maya->fresh()->balance);

        $this->get('/counter')->assertSee('Sale complete')->assertSee('New balance G$2,500')
            ->assertSee('Same student / sibling')->assertSee('Next student');

        $this->post('/counter/next');
        $this->get('/counter')->assertDontSee('Sale complete')->assertDontSee('Maya Persaud');
    }

    public function test_siblings_served_together_with_one_confirm(): void
    {
        $this->post('/counter/start', ['code' => 'GIA-1001']);
        $this->post('/counter/add', ['item_id' => $this->lunch->id]);
        $this->post('/counter/select', ['student_id' => $this->dev->id]);
        $this->post('/counter/add', ['label' => 'Juice', 'amount' => 400]);
        $this->post('/counter/add', ['item_id' => $this->lunch->id]);

        $this->get('/counter')->assertSee('Confirm G$3,400 for 2 children');

        $this->post('/counter/confirm');

        $this->assertSame(2500, $this->maya->fresh()->balance);
        $this->assertSame(4100, $this->dev->fresh()->balance);
        $this->get('/counter')->assertSee('Same students');

        // "Same students" keeps both children with an empty order.
        $this->post('/counter/same');
        $this->get('/counter')->assertSee('Serving Maya, Dev')->assertSee('Confirm sale');
    }

    public function test_remove_line_before_confirming(): void
    {
        $this->post('/counter/start', ['code' => 'GIA-1001']);
        $this->post('/counter/add', ['item_id' => $this->lunch->id]);
        $this->post('/counter/add', ['label' => 'Snack', 'amount' => 300]);
        $this->post('/counter/remove', ['student_id' => $this->maya->id, 'index' => 0]);

        $this->get('/counter')->assertSee('Confirm G$300');
    }

    public function test_cannot_select_a_student_from_another_family(): void
    {
        $stranger = Student::factory()->create();

        $this->post('/counter/start', ['code' => 'GIA-1001']);
        $this->post('/counter/select', ['student_id' => $stranger->id])->assertStatus(422);
    }

    public function test_held_student_sale_is_refused(): void
    {
        $this->maya->update(['held_at' => now(), 'hold_reason' => 'Unpaid balance']);

        $this->post('/counter/start', ['code' => 'GIA-1001']);
        $this->get('/counter')->assertSee('On hold:');

        $this->post('/counter/add', ['item_id' => $this->lunch->id]);
        $this->post('/counter/confirm');

        $this->get('/counter')->assertSee('on hold');
        $this->assertSame(4000, $this->maya->fresh()->balance);
    }

    public function test_low_balance_alert_sent_once_when_crossing_the_level(): void
    {
        // Default alert level is G$3,000. Maya: 4,000 → 2,500 crosses it.
        $this->post('/counter/start', ['code' => 'GIA-1001']);
        $this->post('/counter/add', ['item_id' => $this->lunch->id]);
        $this->post('/counter/confirm');

        $this->assertSame(1, ParentMessage::where('type', ParentMessage::TYPE_LOW_BALANCE)->count());

        // 2,500 → 1,000 is already below: no second alert.
        $this->post('/counter/same');
        $this->post('/counter/add', ['item_id' => $this->lunch->id]);
        $this->post('/counter/confirm');
        $this->assertSame(1, ParentMessage::where('type', ParentMessage::TYPE_LOW_BALANCE)->count());

        // 1,000 → -500 goes negative: negative-balance alert.
        $this->post('/counter/same');
        $this->post('/counter/add', ['item_id' => $this->lunch->id]);
        $this->post('/counter/confirm');
        $this->assertSame(1, ParentMessage::where('type', ParentMessage::TYPE_NEGATIVE_BALANCE)->count());
        $this->assertSame(-500, $this->maya->fresh()->balance);

        Mail::assertSent(ParentEmail::class, 2); // low + negative (setUp top-up bypasses the notifier)
    }

    public function test_quick_sale_items_from_another_vendor_cannot_be_used(): void
    {
        $other = QuickSaleItem::create(['vendor_id' => Vendor::factory()->create()->id, 'label' => 'Cheap', 'price' => 1]);

        $this->post('/counter/start', ['code' => 'GIA-1001']);
        $this->post('/counter/add', ['item_id' => $other->id])->assertNotFound();
    }
}
