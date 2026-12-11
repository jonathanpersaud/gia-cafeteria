<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_each_role_reaches_only_its_own_area(): void
    {
        $areas = ['/admin', '/clinic', '/vendor', '/counter'];

        $users = [
            '/admin' => User::factory()->role(Role::SuperAdmin)->create(),
            '/clinic' => User::factory()->role(Role::HealthClinic)->create(),
            '/vendor' => User::factory()->vendorManager()->create(),
            '/counter' => User::factory()->counterStaff()->create(),
        ];

        foreach ($users as $home => $user) {
            $this->actingAs($user)->get('/')->assertRedirect($home);

            foreach ($areas as $area) {
                $this->actingAs($user)->get($area)->assertStatus($area === $home ? 200 : 403);
            }
        }
    }

    public function test_deactivated_user_is_blocked(): void
    {
        $user = User::factory()->create(['is_active' => false]);

        $this->actingAs($user)->get('/admin')->assertForbidden();
    }

    public function test_health_clinic_dashboard_shows_no_money(): void
    {
        $student = Student::factory()->create();
        $student->forceFill(['balance' => 5000])->save();

        $this->actingAs(User::factory()->role(Role::HealthClinic)->create())
            ->get('/clinic')
            ->assertOk()
            ->assertDontSee('G$')
            ->assertDontSee('Prepaid balances');
    }

    public function test_admin_dashboard_shows_money_figures(): void
    {
        $student = Student::factory()->create();
        $student->forceFill(['balance' => 5000])->save();

        $this->actingAs(User::factory()->create())
            ->get('/admin')
            ->assertOk()
            ->assertSee('Prepaid balances held')
            ->assertSee('G$5,000');
    }
}
