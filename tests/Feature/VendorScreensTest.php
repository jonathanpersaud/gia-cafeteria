<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Models\CashUp;
use App\Models\Family;
use App\Models\Guardian;
use App\Models\LedgerEntry;
use App\Models\ParentMessage;
use App\Models\QuickSaleItem;
use App\Models\Student;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VoidRequest;
use App\Services\LedgerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class VendorScreensTest extends TestCase
{
    use RefreshDatabase;

    private Vendor $vendor;

    private User $manager;

    private User $staff;

    private Student $maya;

    private Student $dev;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();

        $this->vendor = Vendor::factory()->create();
        $this->manager = User::factory()->vendorManager($this->vendor)->create();
        $this->staff = User::factory()->counterStaff('4321', $this->vendor)->create();

        $family = Family::create(['code' => 'PERSAUD-F01', 'surname' => 'Persaud']);
        Guardian::create(['family_id' => $family->id, 'name' => 'Priya Persaud', 'email' => 'priya@example.test']);
        $this->maya = Student::factory()->for($family)->create(['first_name' => 'Maya', 'last_name' => 'Persaud']);
        $this->dev = Student::factory()->for($family)->create(['first_name' => 'Dev', 'last_name' => 'Persaud']);

        app(LedgerService::class)->topUp([$this->maya->id => 5000, $this->dev->id => 1000], PaymentMethod::Cash, $this->manager);
    }

    private function sale(int $amount = 1500): LedgerEntry
    {
        return app(LedgerService::class)->sell([$this->maya->id => [['item' => 'Lunch', 'amount' => $amount]]], $this->staff)->first();
    }

    public function test_counter_requests_void_and_manager_approves(): void
    {
        $sale = $this->sale();

        $this->actingAs($this->staff)->get('/counter/recent')->assertOk()->assertSee('Maya Persaud')->assertSee('Request void');
        $this->post("/counter/recent/{$sale->id}/void", ['reason' => 'Rang up twice'])->assertRedirect();
        $this->post("/counter/recent/{$sale->id}/void", ['reason' => 'again'])->assertSessionHasErrors('void');

        $request = VoidRequest::sole();
        $this->actingAs($this->manager)->get('/vendor/voids')->assertSee('Rang up twice')->assertSee('Approve and refund');
        $this->post("/vendor/voids/{$request->id}/approve")->assertRedirect();

        $this->assertSame(5000, $this->maya->fresh()->balance);
        $this->assertSame('approved', $request->fresh()->status);
        $this->assertSame(1, ParentMessage::where('type', ParentMessage::TYPE_VOID)->count());

        // Approving twice does nothing more.
        $this->post("/vendor/voids/{$request->id}/approve")->assertSessionHasErrors('void');
        $this->assertSame(5000, $this->maya->fresh()->balance);
    }

    public function test_manager_rejects_void(): void
    {
        $sale = $this->sale();
        $this->actingAs($this->staff)->post("/counter/recent/{$sale->id}/void", ['reason' => 'Oops']);

        $this->actingAs($this->manager)->post('/vendor/voids/'.VoidRequest::sole()->id.'/reject', ['decision_note' => 'Child ate it']);

        $this->assertSame('rejected', VoidRequest::sole()->status);
        $this->assertSame(3500, $this->maya->fresh()->balance);
    }

    public function test_staff_cannot_request_void_on_someone_elses_sale(): void
    {
        $sale = $this->sale();
        $other = User::factory()->counterStaff('1111', $this->vendor)->create();

        $this->actingAs($other)->post("/counter/recent/{$sale->id}/void", ['reason' => 'x'])->assertForbidden();
    }

    public function test_manager_from_another_vendor_cannot_decide(): void
    {
        $sale = $this->sale();
        $this->actingAs($this->staff)->post("/counter/recent/{$sale->id}/void", ['reason' => 'Oops']);
        $stranger = User::factory()->vendorManager()->create();

        $this->actingAs($stranger)->post('/vendor/voids/'.VoidRequest::sole()->id.'/approve')->assertForbidden();
        $this->assertSame(3500, $this->maya->fresh()->balance);
    }

    public function test_hold_and_release_email_the_family(): void
    {
        $this->actingAs($this->manager)->get('/vendor/holds?q=maya')->assertSee('Put on hold');
        $this->post("/vendor/holds/{$this->maya->id}", ['reason' => 'Balance owed'])->assertRedirect('/vendor/holds');

        $this->assertTrue($this->maya->fresh()->isOnHold());
        $this->get('/vendor/holds')->assertSee('Balance owed');

        $this->delete("/vendor/holds/{$this->maya->id}")->assertRedirect('/vendor/holds');
        $this->assertFalse($this->maya->fresh()->isOnHold());

        $this->assertSame(1, ParentMessage::where('type', ParentMessage::TYPE_HOLD)->count());
        $this->assertSame(1, ParentMessage::where('type', ParentMessage::TYPE_RELEASE)->count());
    }

    public function test_sibling_transfer_screen(): void
    {
        $this->actingAs($this->manager)->get('/vendor/transfer?family='.$this->maya->family_id)->assertSee('Move money');

        $this->post('/vendor/transfer', ['from' => $this->maya->id, 'to' => $this->dev->id, 'amount' => 2000, 'parent_request' => 'Email 11 Dec'])
            ->assertRedirect();

        $this->assertSame([3000, 3000], [$this->maya->fresh()->balance, $this->dev->fresh()->balance]);
        $this->assertSame('TR-10001', ParentMessage::where('type', ParentMessage::TYPE_TRANSFER)->sole()->reference);

        $this->post('/vendor/transfer', ['from' => $this->dev->id, 'to' => $this->maya->id, 'amount' => 99999, 'parent_request' => 'x'])
            ->assertSessionHasErrors('amount');
        $this->post('/vendor/transfer', ['from' => $this->dev->id, 'to' => $this->maya->id, 'amount' => 100])
            ->assertSessionHasErrors('parent_request');
    }

    public function test_cash_up_needs_a_reason_when_off_and_closes_once(): void
    {
        $this->actingAs($this->manager)->get('/vendor/cash-up')->assertSee('G$6,000');

        $this->post('/vendor/cash-up', ['counted_cash' => 5900])->assertSessionHasErrors('reason');
        $this->post('/vendor/cash-up', ['counted_cash' => 5900, 'reason' => 'Change given wrong'])->assertRedirect();

        $cashUp = CashUp::sole();
        $this->assertSame(6000, $cashUp->expected_cash);
        $this->assertSame(-100, $cashUp->difference);

        $this->get('/vendor/cash-up')->assertSee('Day closed');
        $this->post('/vendor/cash-up', ['counted_cash' => 6000])->assertSessionHasErrors('counted_cash');
    }

    public function test_quick_sale_buttons(): void
    {
        $this->actingAs($this->manager)->post('/vendor/quick-sale', ['label' => 'Pastry', 'price' => 450])->assertRedirect();
        $item = QuickSaleItem::sole();
        $this->assertSame($this->vendor->id, $item->vendor_id);

        $this->put("/vendor/quick-sale/{$item->id}", ['label' => 'Pastry', 'price' => 500, 'sort_order' => 1, 'is_active' => '1']);
        $this->assertSame(500, $item->fresh()->price);

        $this->put("/vendor/quick-sale/{$item->id}", ['label' => 'Pastry', 'price' => 500]);
        $this->assertFalse($item->fresh()->is_active);

        $stranger = User::factory()->vendorManager()->create();
        $this->actingAs($stranger)->put("/vendor/quick-sale/{$item->id}", ['label' => 'Free', 'price' => 1])->assertForbidden();
    }

    public function test_reports_and_csv(): void
    {
        $this->sale();

        $this->actingAs($this->manager)->get('/vendor/reports')->assertOk()
            ->assertSee('Lunch')->assertSee('G$1,500')->assertSee('G$6,000');

        $csv = $this->get('/vendor/reports?export=csv')->assertOk()->streamedContent();
        $this->assertStringContainsString('Student ID', $csv);
        $this->assertStringContainsString('Lunch', $csv);
    }

    public function test_vendor_pages_load_and_are_manager_only(): void
    {
        foreach (['/vendor/voids', '/vendor/holds', '/vendor/transfer', '/vendor/cash-up', '/vendor/quick-sale', '/vendor/reports'] as $url) {
            $this->actingAs($this->manager)->get($url)->assertOk();
            $this->actingAs($this->staff)->get($url)->assertForbidden();
        }
    }
}
