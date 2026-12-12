<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Vendor $vendor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['name' => 'Jonathan']);
        $this->vendor = Vendor::factory()->create();
    }

    public function test_create_admin_command_prints_a_one_time_password(): void
    {
        $this->artisan('gia:create-admin', ['email' => 'Owner@Example.test', '--name' => 'Owner'])
            ->expectsOutputToContain('Created Super Admin owner@example.test')
            ->expectsOutputToContain('Temporary password:')
            ->assertSuccessful();

        $user = User::where('email', 'owner@example.test')->sole();
        $this->assertSame(Role::SuperAdmin, $user->role);
        $this->assertTrue($user->must_change_password);
        $this->assertTrue(AuditLog::where('action', 'user.admin_created_by_command')->exists());
    }

    public function test_create_admin_command_refuses_another_roles_email(): void
    {
        User::factory()->vendorManager()->create(['email' => 'm@example.test']);

        $this->artisan('gia:create-admin', ['email' => 'm@example.test'])->assertFailed();
        $this->artisan('gia:create-admin', ['email' => 'not-an-email'])->assertFailed();
    }

    public function test_temporary_password_must_be_changed_before_anything_else(): void
    {
        $user = User::factory()->create(['password' => 'temp-pass-123', 'must_change_password' => true]);

        $this->actingAs($user)->get('/admin')->assertRedirect('/account/password');
        $this->get('/account/password')->assertOk()->assertSee('temporary password');

        $this->put('/account/password', ['current_password' => 'temp-pass-123', 'password' => 'short', 'password_confirmation' => 'short'])
            ->assertSessionHasErrors('password');

        $this->put('/account/password', [
            'current_password' => 'temp-pass-123', 'password' => 'NewPassword2026', 'password_confirmation' => 'NewPassword2026',
        ])->assertRedirect('/');

        $user->refresh();
        $this->assertFalse($user->must_change_password);
        $this->assertTrue(Hash::check('NewPassword2026', $user->password));
        $this->get('/admin')->assertOk();
    }

    public function test_admin_adds_a_vendor_manager_and_sees_the_temporary_password_once(): void
    {
        $response = $this->actingAs($this->admin)->post('/admin/users', [
            'name' => 'Sarah Manager', 'role' => 'vendor_manager', 'email' => 'Sarah@Example.test', 'vendor_id' => $this->vendor->id,
        ]);

        $response->assertRedirect('/admin/users');
        $page = $this->get('/admin/users');
        $page->assertSee('Temporary password for sarah@example.test');
        $this->get('/admin/users')->assertDontSee('Temporary password for');

        $user = User::where('email', 'sarah@example.test')->sole();
        $this->assertSame(Role::VendorManager, $user->role);
        $this->assertSame($this->vendor->id, $user->vendor_id);
        $this->assertTrue($user->must_change_password);
        $this->assertTrue(AuditLog::where('action', 'user.created')->where('subject_id', $user->id)->exists());
    }

    public function test_admin_adds_counter_staff_with_a_pin(): void
    {
        $this->actingAs($this->admin)->post('/admin/users', [
            'name' => 'Anita', 'role' => 'counter_staff', 'vendor_id' => $this->vendor->id, 'pin' => '5823', 'pin_confirmation' => '5823',
        ])->assertRedirect('/admin/users');

        $staff = User::where('name', 'Anita')->sole();
        $this->assertNull($staff->email);
        $this->assertTrue(Hash::check('5823', $staff->pin));

        $this->post('/logout');
        $this->post('/counter/login', ['user_id' => $staff->id, 'pin' => '5823'])->assertRedirect('/counter');
    }

    public function test_validation_rules_for_new_users(): void
    {
        $this->actingAs($this->admin);

        $this->post('/admin/users', ['name' => 'X', 'role' => 'vendor_manager', 'email' => 'x@example.test'])
            ->assertSessionHasErrors('vendor_id');
        $this->post('/admin/users', ['name' => 'X', 'role' => 'counter_staff', 'vendor_id' => $this->vendor->id, 'pin' => '12', 'pin_confirmation' => '12'])
            ->assertSessionHasErrors('pin');
        $this->post('/admin/users', ['name' => 'X', 'role' => 'counter_staff', 'vendor_id' => $this->vendor->id, 'pin' => '5823', 'pin_confirmation' => '5824'])
            ->assertSessionHasErrors('pin');
        $this->post('/admin/users', ['name' => 'X', 'role' => 'health_clinic'])
            ->assertSessionHasErrors('email');
        $this->post('/admin/users', ['name' => 'X', 'role' => 'health_clinic', 'email' => $this->admin->email])
            ->assertSessionHasErrors('email');
    }

    public function test_deactivated_user_cannot_sign_in(): void
    {
        $manager = User::factory()->vendorManager($this->vendor)->create();

        $this->actingAs($this->admin)->put("/admin/users/{$manager->id}", [
            'name' => $manager->name, 'role' => 'vendor_manager', 'email' => $manager->email,
            'vendor_id' => $this->vendor->id, 'is_active' => '0',
        ])->assertRedirect('/admin/users');

        $this->assertFalse($manager->fresh()->is_active);
        $this->post('/logout');
        $this->post('/login', ['email' => $manager->email, 'password' => 'password'])->assertSessionHasErrors('email');
    }

    public function test_admin_cannot_lock_themselves_out(): void
    {
        $this->actingAs($this->admin)->put("/admin/users/{$this->admin->id}", [
            'name' => 'Jonathan', 'role' => 'super_admin', 'email' => $this->admin->email, 'is_active' => '0',
        ])->assertSessionHasErrors('role');

        $this->put("/admin/users/{$this->admin->id}", [
            'name' => 'Jonathan', 'role' => 'health_clinic', 'email' => $this->admin->email, 'is_active' => '1',
        ])->assertSessionHasErrors('role');

        $this->assertTrue($this->admin->fresh()->is_active);
    }

    public function test_last_active_super_admin_cannot_be_removed(): void
    {
        $other = User::factory()->create();
        $this->admin->update(['is_active' => false]);

        // $other is now the only active super admin; acting as an inactive one is blocked anyway,
        // so check the rule through a second admin.
        $second = User::factory()->create();
        $second->update(['is_active' => true]);
        $this->actingAs($second)->put("/admin/users/{$other->id}", [
            'name' => $other->name, 'role' => 'super_admin', 'email' => $other->email, 'is_active' => '0',
        ])->assertRedirect('/admin/users');

        $this->actingAs($second)->put("/admin/users/{$second->id}", [
            'name' => $second->name, 'role' => 'super_admin', 'email' => $second->email, 'is_active' => '0',
        ])->assertSessionHasErrors('role');
    }

    public function test_counter_pin_can_be_changed_and_kept(): void
    {
        $staff = User::factory()->counterStaff('1111', $this->vendor)->create();
        $this->actingAs($this->admin);

        $this->put("/admin/users/{$staff->id}", ['name' => 'Renamed', 'role' => 'counter_staff', 'vendor_id' => $this->vendor->id])
            ->assertRedirect('/admin/users');
        $this->assertTrue(Hash::check('1111', $staff->fresh()->pin), 'blank PIN keeps the old one');

        $this->put("/admin/users/{$staff->id}", ['name' => 'Renamed', 'role' => 'counter_staff', 'vendor_id' => $this->vendor->id,
            'pin' => '7302', 'pin_confirmation' => '7302']);
        $this->assertTrue(Hash::check('7302', $staff->fresh()->pin));
    }

    public function test_switching_between_pin_and_email_accounts_is_refused(): void
    {
        $staff = User::factory()->counterStaff('1111', $this->vendor)->create();

        $this->actingAs($this->admin)->put("/admin/users/{$staff->id}", [
            'name' => 'X', 'role' => 'health_clinic', 'email' => 'x@example.test',
        ])->assertSessionHasErrors('role');
    }

    public function test_admin_issues_a_new_temporary_password(): void
    {
        $manager = User::factory()->vendorManager($this->vendor)->create();

        $this->actingAs($this->admin)->post("/admin/users/{$manager->id}/reset-password")->assertRedirect('/admin/users');

        $this->get('/admin/users')->assertSee("Temporary password for {$manager->email}");
        $this->assertTrue($manager->fresh()->must_change_password);
        $this->assertFalse(Hash::check('password', $manager->fresh()->password));
    }

    public function test_admin_adds_a_vendor_with_business_details(): void
    {
        $this->actingAs($this->admin)->post('/admin/vendors', ['name' => 'Juice Bar'])->assertSessionHasErrors(['contact_name', 'contact_phone', 'contact_email', 'address', 'started_on']);

        $this->post('/admin/vendors', [
            'name' => 'Juice Bar', 'contact_name' => 'Kim Ali', 'contact_phone' => '+592 600 1234',
            'contact_email' => 'kim@juicebar.example', 'address' => '12 Main St, Georgetown', 'started_on' => '2026-09-01',
        ])->assertRedirect('/admin/vendors');

        $vendor = Vendor::where('name', 'Juice Bar')->sole();
        $this->assertSame(1, $vendor->counters()->count());
        $this->assertSame('2026-09-01', $vendor->started_on->format('Y-m-d'));
        $this->get('/admin/vendors')->assertOk()->assertSee('12 Main St, Georgetown')->assertSee('Kim Ali');

        $this->put("/admin/vendors/{$vendor->id}", [
            'name' => 'Juice Bar GY', 'contact_name' => 'Kim Ali', 'contact_phone' => '+592 600 1234',
            'contact_email' => 'kim@juicebar.example', 'address' => '12 Main St', 'started_on' => '2026-09-01', 'is_active' => '1',
        ])->assertRedirect('/admin/vendors');
        $this->assertSame('Juice Bar GY', $vendor->fresh()->name);
    }

    public function test_users_page_shows_the_employee_dashboard(): void
    {
        User::factory()->counterStaff('1234', $this->vendor)->create(['name' => 'Pat Counter']);

        $this->actingAs($this->admin)->get('/admin/users')->assertOk()
            ->assertSee('Active users')->assertSee('Signed in today')->assertSee('Pat Counter');
        $this->get('/admin/users?role=counter_staff')->assertSee('Pat Counter')->assertDontSee($this->admin->email);
    }

    public function test_only_super_admin_manages_users(): void
    {
        foreach ([User::factory()->vendorManager($this->vendor)->create(), User::factory()->role(Role::HealthClinic)->create()] as $user) {
            $this->actingAs($user)->get('/admin/users')->assertForbidden();
            $this->actingAs($user)->post('/admin/users', ['name' => 'X', 'role' => 'super_admin', 'email' => 'h@example.test'])->assertForbidden();
            $this->actingAs($user)->get('/admin/access-log')->assertForbidden();
        }

        $this->assertFalse(User::where('email', 'h@example.test')->exists());
    }
}
