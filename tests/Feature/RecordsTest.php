<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Enums\Role;
use App\Enums\StudentStatus;
use App\Models\Family;
use App\Models\Guardian;
use App\Models\Student;
use App\Models\User;
use App\Models\Vendor;
use App\Services\LedgerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RecordsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $clinic;

    private User $manager;

    private User $staff;

    private Family $family;

    private Student $maya;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Storage::fake('local');

        $vendor = Vendor::factory()->create();
        $this->admin = User::factory()->role(Role::SuperAdmin)->create();
        $this->clinic = User::factory()->role(Role::HealthClinic)->create();
        $this->manager = User::factory()->vendorManager($vendor)->create();
        $this->staff = User::factory()->counterStaff('4321', $vendor)->create();

        $this->family = Family::create(['code' => 'PERSAUD-F01', 'surname' => 'Persaud']);
        Guardian::create(['family_id' => $this->family->id, 'name' => 'Priya Persaud', 'email' => 'priya@example.test', 'is_primary' => true]);
        $this->maya = Student::factory()->for($this->family)->create(['first_name' => 'Maya', 'last_name' => 'Persaud', 'student_code' => 'GIA-1017']);
        app(LedgerService::class)->topUp([$this->maya->id => 4250], PaymentMethod::Cash, $this->manager);
    }

    public function test_student_record_shows_the_barcode_label_and_can_be_withdrawn(): void
    {
        $this->actingAs($this->admin)->get("/students/{$this->maya->id}")->assertOk()
            ->assertSee('Barcode label')->assertSee('aria-label="Barcode GIA-1017"', false)
            ->assertSee('Not issued yet')->assertSee('Print label')->assertSee('Withdraw');

        $this->post("/students/{$this->maya->id}/withdraw")->assertRedirect();
        $this->assertSame(StudentStatus::Withdrawn, $this->maya->fresh()->status);
        $this->post("/students/{$this->maya->id}/withdraw");
        $this->assertSame(StudentStatus::Active, $this->maya->fresh()->status);

        // The clinic sees the barcode too, but can't print sheets or withdraw.
        $this->actingAs($this->clinic)->get("/students/{$this->maya->id}")->assertSee('Barcode label')->assertDontSee('Print label');
        $this->post("/students/{$this->maya->id}/withdraw")->assertForbidden();
    }

    public function test_clinic_sees_records_without_money(): void
    {
        $this->actingAs($this->clinic)->get(route('students.index'))
            ->assertOk()->assertSee('Maya Persaud')->assertDontSee('4,250');

        $this->actingAs($this->clinic)->get(route('students.show', $this->maya))
            ->assertOk()->assertDontSee('Statement')->assertDontSee('4,250');

        $this->actingAs($this->clinic)->get(route('families.show', $this->family))
            ->assertOk()->assertDontSee('Activity')->assertDontSee('4,250');
    }

    public function test_vendor_and_admin_see_balances(): void
    {
        $this->actingAs($this->manager)->get(route('students.index'))->assertOk()->assertSee('4,250');
        $this->actingAs($this->admin)->get(route('families.show', $this->family))->assertOk()->assertSee('4,250')->assertSee('Activity');
    }

    public function test_counter_staff_cannot_open_records(): void
    {
        $this->actingAs($this->staff)->get(route('students.index'))->assertForbidden();
        $this->actingAs($this->staff)->get(route('families.index'))->assertForbidden();
    }

    public function test_only_admin_can_add_or_edit(): void
    {
        foreach ([$this->clinic, $this->manager] as $user) {
            $this->actingAs($user)->get(route('students.create'))->assertForbidden();
            $this->actingAs($user)->put(route('students.update', $this->maya), [])->assertForbidden();
            $this->actingAs($user)->post(route('families.store'), [])->assertForbidden();
        }
    }

    public function test_admin_adds_student_to_new_family_with_suggested_code(): void
    {
        $this->actingAs($this->admin)->getJson(route('families.suggest-code', ['surname' => 'Mohamed']))
            ->assertOk()->assertJson(['code' => 'MOHAMED-F02']);

        $this->actingAs($this->admin)->post(route('students.store'), [
            'first_name' => 'Aisha', 'last_name' => 'Mohamed', 'class_name' => 'Grade 2A',
            'family_mode' => 'new', 'family_code' => 'mohamed-f02',
            'guardian_name' => 'Omar Mohamed', 'guardian_email' => 'Omar@Example.test', 'guardian_phone' => '+592 600 1234',
        ])->assertRedirect();

        $aisha = Student::where('first_name', 'Aisha')->firstOrFail();
        $this->assertSame('MOHAMED-F02', $aisha->family->code);
        $this->assertSame('GIA-1018', $aisha->student_code);
        $this->assertSame('omar@example.test', $aisha->family->guardians->first()->email);
    }

    public function test_duplicate_family_code_number_is_refused(): void
    {
        $this->actingAs($this->admin)->post(route('students.store'), [
            'first_name' => 'Ken', 'last_name' => 'Thomas', 'family_mode' => 'new', 'family_code' => 'THOMAS-F01',
            'guardian_name' => 'Ann Thomas', 'guardian_email' => 'ann@example.test',
        ])->assertSessionHasErrors('family_code');
    }

    public function test_duplicate_child_in_same_family_is_refused(): void
    {
        $this->actingAs($this->admin)->post(route('students.store'), [
            'first_name' => 'maya', 'last_name' => 'PERSAUD', 'family_mode' => 'existing', 'family_id' => $this->family->id,
        ])->assertSessionHasErrors('first_name');
    }

    public function test_student_with_balance_cannot_be_deleted_but_can_be_archived(): void
    {
        $this->actingAs($this->admin)->delete(route('students.destroy', $this->maya))->assertSessionHasErrors('delete');
        $this->assertNotSoftDeleted($this->maya);

        $this->actingAs($this->admin)->post(route('students.archive', $this->maya))->assertRedirect();
        $this->assertSame(StudentStatus::Archived, $this->maya->fresh()->status);
    }

    public function test_notes_follow_role(): void
    {
        $this->actingAs($this->clinic)->put(route('students.notes', $this->maya), ['allergies' => 'Peanuts', 'food_preference' => 'Rice'])->assertRedirect();
        $this->maya->refresh();
        $this->assertSame('Peanuts', $this->maya->allergies);
        $this->assertNull($this->maya->food_preference);

        $this->actingAs($this->manager)->put(route('students.notes', $this->maya), ['allergies' => '', 'food_preference' => 'Rice'])->assertRedirect();
        $this->maya->refresh();
        $this->assertSame('Peanuts', $this->maya->allergies);
        $this->assertSame('Rice', $this->maya->food_preference);
    }

    public function test_clinic_uploads_photo_and_counter_can_view_it(): void
    {
        $this->actingAs($this->manager)->post(route('students.photo.store', $this->maya), ['photo' => UploadedFile::fake()->image('maya.png', 800, 600)])->assertForbidden();

        $this->actingAs($this->clinic)->post(route('students.photo.store', $this->maya), ['photo' => UploadedFile::fake()->image('maya.png', 800, 600)])
            ->assertSessionHasNoErrors();
        $path = $this->maya->fresh()->photo_path;
        Storage::disk('local')->assertExists($path);
        [$w, $h] = getimagesizefromstring(Storage::disk('local')->get($path));
        $this->assertSame([320, 360], [$w, $h]);

        $this->actingAs($this->staff)->get(route('students.photo', $this->maya))->assertOk()->assertHeader('Content-Type', 'image/jpeg');
    }

    public function test_family_edit_renames_code_and_keeps_two_guardians(): void
    {
        $this->actingAs($this->admin)->put(route('families.update', $this->family), [
            'surname' => 'Persaud', 'code' => 'PERSAUD-SINGH-F01',
            'guardians' => [
                ['name' => 'Priya Persaud', 'email' => 'priya@example.test', 'relationship' => 'Mother'],
                ['name' => 'Ravi Singh', 'email' => 'ravi@example.test', 'phone' => '+1 416 555 0100'],
            ],
        ])->assertSessionHasNoErrors();

        $this->family->refresh();
        $this->assertSame('PERSAUD-SINGH-F01', $this->family->code);
        $this->assertSame(2, $this->family->guardians()->count());
        $this->assertTrue($this->family->guardians()->where('name', 'Priya Persaud')->first()->is_primary);
    }

    public function test_family_needs_primary_email_and_is_deletable_only_when_empty(): void
    {
        $this->actingAs($this->admin)->post(route('families.store'), [
            'surname' => 'Ali', 'code' => 'ALI-F05', 'guardians' => [['name' => 'Sam Ali', 'email' => '']],
        ])->assertSessionHasErrors('guardians.0.email');

        $this->actingAs($this->admin)->delete(route('families.destroy', $this->family))->assertSessionHasErrors('delete');

        $empty = Family::create(['code' => 'ALI-F05', 'surname' => 'Ali']);
        $this->actingAs($this->admin)->delete(route('families.destroy', $empty))->assertRedirect(route('families.index'));
        $this->assertSoftDeleted($empty);
    }

    public function test_family_activity_exports_csv(): void
    {
        $response = $this->actingAs($this->manager)->get(route('families.show', ['family' => $this->family, 'export' => 'csv']));
        $response->assertOk();
        $this->assertStringContainsString('Maya Persaud', $response->streamedContent());
        $this->assertStringContainsString('4250', $response->streamedContent());
    }

    public function test_all_record_pages_render_for_admin(): void
    {
        $this->actingAs($this->admin);
        foreach ([
            route('students.index'), route('students.index', ['status' => 'negative']), route('students.create'),
            route('students.create', ['family' => $this->family->id]), route('students.show', $this->maya),
            route('students.edit', $this->maya), route('families.index'), route('families.create'), route('families.edit', $this->family),
        ] as $url) {
            $this->get($url)->assertOk();
        }
    }
}
