<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CounterLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_counter_screen_lists_active_staff_only(): void
    {
        User::factory()->counterStaff()->create(['name' => 'Anita']);
        User::factory()->counterStaff()->create(['name' => 'Gone', 'is_active' => false]);
        User::factory()->create(['name' => 'Admin Person']);

        $this->get('/counter/login')->assertOk()
            ->assertSee('Anita')
            ->assertDontSee('Gone')
            ->assertDontSee('Admin Person');
    }

    public function test_correct_pin_opens_the_counter(): void
    {
        $staff = User::factory()->counterStaff('4321')->create();

        $this->post('/counter/login', ['user_id' => $staff->id, 'pin' => '4321'])
            ->assertRedirect('/counter');
        $this->assertAuthenticatedAs($staff);
    }

    public function test_wrong_pin_shows_an_error(): void
    {
        $staff = User::factory()->counterStaff('4321')->create();

        $this->post('/counter/login', ['user_id' => $staff->id, 'pin' => '1111'])
            ->assertSessionHasErrors(['pin' => 'Wrong PIN.']);
        $this->assertGuest();
    }

    public function test_pin_sign_in_only_works_for_counter_staff(): void
    {
        $admin = User::factory()->create(['pin' => '1234']);

        $this->post('/counter/login', ['user_id' => $admin->id, 'pin' => '1234'])
            ->assertSessionHasErrors('pin');
        $this->assertGuest();
    }

    public function test_counter_staff_cannot_use_the_email_sign_in(): void
    {
        $staff = User::factory()->counterStaff()->create(['email' => 'c@example.test', 'password' => 'password']);

        $this->post('/login', ['email' => $staff->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
    }
}
