<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_links_to_forgot_password(): void
    {
        $this->get('/login')->assertSee('Forgot password?');
        $this->get('/forgot-password')->assertOk();
    }

    public function test_reset_link_is_emailed_with_a_real_mailer(): void
    {
        config(['mail.default' => 'smtp']);
        Notification::fake();
        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email])
            ->assertSessionHas('status')
            ->assertSessionMissing('dev_reset_link');

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_unknown_email_gets_the_same_answer(): void
    {
        Notification::fake();

        $this->post('/forgot-password', ['email' => 'nobody@example.test'])
            ->assertSessionHas('status', fn ($s) => str_contains($s, 'If that email belongs to a staff account'));

        Notification::assertNothingSent();
    }

    public function test_dev_shows_the_link_on_screen_and_reset_works(): void
    {
        config(['mail.default' => 'log']);
        Notification::fake();
        $user = User::factory()->create(['must_change_password' => true]);

        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHas('dev_reset_link');
        Notification::assertNothingSent();

        $link = session('dev_reset_link');
        $this->get('/forgot-password')->assertSee('open your reset link');

        $path = parse_url($link, PHP_URL_PATH);
        $token = basename($path);
        $this->get($path.'?email='.urlencode($user->email))->assertOk()->assertSee('Choose a new password');

        $this->post('/reset-password', [
            'token' => $token, 'email' => $user->email,
            'password' => 'BrandNew2026', 'password_confirmation' => 'BrandNew2026',
        ])->assertRedirect('/login');

        $user->refresh();
        $this->assertTrue(Hash::check('BrandNew2026', $user->password));
        $this->assertFalse($user->must_change_password);
    }

    public function test_production_never_shows_the_link(): void
    {
        // Leaving the 'testing' env turns CSRF checks back on; switch them off so the request really runs.
        $this->withoutMiddleware(ValidateCsrfToken::class);
        $this->app['env'] = 'production';
        config(['mail.default' => 'log']);
        Notification::fake();
        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email])->assertRedirect()->assertSessionMissing('dev_reset_link');
        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_bad_token_is_refused(): void
    {
        $user = User::factory()->create();

        $this->post('/reset-password', [
            'token' => 'nope', 'email' => $user->email, 'password' => 'BrandNew2026', 'password_confirmation' => 'BrandNew2026',
        ])->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_deactivated_users_get_no_link(): void
    {
        config(['mail.default' => 'smtp']);
        Notification::fake();
        $user = User::factory()->create(['is_active' => false]);

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertNothingSent();
    }
}
