<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BrevoMailTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->role(Role::SuperAdmin)->create();
    }

    public function test_brevo_settings_store_keys_encrypted_and_send_through_the_api(): void
    {
        Http::fake([
            'api.brevo.com/v3/smtp/email' => Http::response(['messageId' => '<abc@smtp-relay.mailin.fr>'], 201),
            'api.brevo.com/v3/account' => Http::response(['companyName' => 'GIA', 'email' => 'it@giagy.com', 'plan' => [['type' => 'free', 'credits' => 287, 'creditsType' => 'sendLimit']]]),
            'api.brevo.com/v3/smtp/statistics/*' => Http::response(['requests' => 13]),
        ]);

        $this->actingAs($this->admin)->put(route('settings.update'), [
            'section' => 'smtp', 'mail_driver' => 'brevo_api', 'mail_from_address' => 'cafeteria@giagy.com', 'mail_from_name' => 'GIA Cafeteria',
        ])->assertSessionHasErrors('brevo_api_key');

        $this->put(route('settings.update'), [
            'section' => 'smtp', 'mail_driver' => 'brevo_api', 'mail_from_address' => 'cafeteria@giagy.com', 'mail_from_name' => 'GIA Cafeteria',
            'brevo_api_key' => 'xkeysib-test-1234',
        ])->assertSessionHasNoErrors();

        $raw = Setting::find('brevo_api_key')->value;
        $this->assertStringNotContainsString('xkeysib', $raw);
        $this->assertSame('xkeysib-test-1234', Setting::value('brevo_api_key'));

        Setting::applyToConfig();
        $this->assertSame('brevo', config('mail.default'));
        $this->assertSame('cafeteria@giagy.com', config('mail.from.address'));

        $this->get(route('settings.edit', ['tab' => 'smtp']))->assertOk()
            ->assertSee('287')->assertSee('Sent today (Brevo)')->assertDontSee('xkeysib-test-1234')->assertSee('••••1234');

        $this->post(route('settings.test-email'))->assertSessionHasNoErrors();
        Http::assertSent(fn ($r) => $r->url() === 'https://api.brevo.com/v3/smtp/email'
            && $r->hasHeader('api-key', 'xkeysib-test-1234')
            && $r['sender']['email'] === 'cafeteria@giagy.com'
            && $r['to'][0]['email'] === $this->admin->email);

        // Saving again with a blank key keeps it.
        $this->put(route('settings.update'), ['section' => 'smtp', 'mail_driver' => 'brevo_api', 'mail_from_address' => 'cafeteria@giagy.com', 'mail_from_name' => 'GIA']);
        $this->assertSame('xkeysib-test-1234', Setting::value('brevo_api_key'));
    }

    public function test_brevo_smtp_relay_settings(): void
    {
        $this->actingAs($this->admin)->put(route('settings.update'), [
            'section' => 'smtp', 'mail_driver' => 'brevo_smtp', 'mail_from_address' => 'cafeteria@giagy.com', 'mail_from_name' => 'GIA Cafeteria',
            'brevo_smtp_login' => '8a1b2c001@smtp-brevo.com', 'brevo_smtp_key' => 'xsmtpsib-secret',
        ])->assertSessionHasNoErrors();

        Setting::applyToConfig();
        $this->assertSame('smtp', config('mail.default'));
        $this->assertSame('smtp-relay.brevo.com', config('mail.mailers.smtp.host'));
        $this->assertSame(587, config('mail.mailers.smtp.port'));
        $this->assertSame('8a1b2c001@smtp-brevo.com', config('mail.mailers.smtp.username'));
        $this->assertSame('xsmtpsib-secret', config('mail.mailers.smtp.password'));
        $this->get(route('settings.edit', ['tab' => 'smtp']))->assertDontSee('xsmtpsib-secret');
    }
}
