<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use App\Notifications\LoginCodeNotification;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class StaffLoginTest extends TestCase
{
    use RefreshDatabase;

    private function signInWithCode(User $user): TestResponse
    {
        Notification::fake();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('login.code'));

        $code = null;
        Notification::assertSentTo($user, LoginCodeNotification::class, function ($n) use (&$code) {
            $code = $n->code;

            return true;
        });

        return $this->post('/login/code', ['code' => $code]);
    }

    public function test_guests_are_sent_to_sign_in(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertSee('Sign in')->assertSee('Counter (PIN)');
    }

    public function test_password_alone_does_not_sign_in(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password']);

        $this->assertGuest();
    }

    public function test_each_staff_role_lands_on_its_dashboard_after_the_code(): void
    {
        $cases = [
            [Role::SuperAdmin, '/admin'],
            [Role::HealthClinic, '/clinic'],
            [Role::VendorManager, '/vendor'],
        ];

        foreach ($cases as [$role, $path]) {
            $user = $role === Role::VendorManager
                ? User::factory()->vendorManager()->create()
                : User::factory()->role($role)->create();

            $this->signInWithCode($user)->assertRedirect($path);
            $this->assertAuthenticatedAs($user);
            $this->post('/logout');
        }
    }

    public function test_wrong_password_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'nope'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_wrong_code_is_rejected_and_locks_after_five_tries(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $this->post('/login', ['email' => $user->email, 'password' => 'password']);

        for ($i = 0; $i < 4; $i++) {
            $this->post('/login/code', ['code' => '000000'])->assertSessionHasErrors('code');
        }
        $this->post('/login/code', ['code' => '000000'])->assertRedirect('/login');

        $this->assertGuest();
        $this->get('/login/code')->assertRedirect('/login');
    }

    public function test_expired_code_is_rejected(): void
    {
        $user = User::factory()->create();
        Notification::fake();
        $this->post('/login', ['email' => $user->email, 'password' => 'password']);

        $this->travel(11)->minutes();

        $this->post('/login/code', ['code' => '123456'])->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_inactive_staff_cannot_sign_in(): void
    {
        $user = User::factory()->create(['is_active' => false]);

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
    }

    public function test_sign_in_is_rate_limited(): void
    {
        $user = User::factory()->create();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'nope']);
        }

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors(['email' => 'Too many attempts. Try again in 60 seconds.']);
    }

    public function test_code_is_shown_on_screen_only_outside_production_with_log_mail(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        config(['mail.default' => 'log']);
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHas('login.dev_code');
        $this->get('/login/code')->assertSee('Test environment: your code is');

        // Leaving the 'testing' env turns CSRF checks back on; switch them off so the requests really run.
        $this->withoutMiddleware(ValidateCsrfToken::class);

        $this->app['env'] = 'production';
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('login.code'))
            ->assertSessionMissing('login.dev_code');

        $this->app['env'] = 'staging';
        config(['mail.default' => 'smtp']);
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('login.code'))
            ->assertSessionMissing('login.dev_code');
    }
}
