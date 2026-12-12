<?php

namespace App\Providers;

use App\Mail\Transport\BrevoApiTransport;
use App\Models\Setting;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Brevo API transport (used when Settings → SMTP is set to "Brevo API").
        Mail::extend('brevo', fn (array $config) => new BrevoApiTransport((string) ($config['key'] ?? '')));

        Setting::applyToConfig();

        Blade::directive('money', fn (string $expr) => "<?php echo e(\\App\\Support\\Money::format((int) ({$expr}))); ?>");
    }
}
