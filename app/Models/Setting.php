<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;
use Throwable;

/**
 * Key/value overrides for config('cafeteria.*'), edited on the Settings screen.
 */
class Setting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['key', 'value'];

    /** Settings the admin can edit, with their type. */
    public const EDITABLE = [
        'low_balance_alert' => 'int',
        'mail_daily_limit' => 'int',
        'mail_reserve' => 'int',
        'weekly_summaries' => 'bool',
        'weekly_day' => 'int',          // 1 = Monday … 7 = Sunday
        'weekly_time' => 'string',      // "06:30"
    ];

    /** Email delivery settings (Settings → SMTP / Brevo). Secrets are stored encrypted. */
    public const MAIL = [
        'mail_driver' => 'string',      // log | brevo_api | brevo_smtp
        'mail_from_address' => 'string',
        'mail_from_name' => 'string',
        'brevo_api_key' => 'secret',
        'brevo_smtp_login' => 'string',
        'brevo_smtp_key' => 'secret',
    ];

    /** Copy stored values over config('cafeteria.*'). Safe before migrations have run. */
    public static function applyToConfig(): void
    {
        try {
            $stored = static::query()->pluck('value', 'key');
        } catch (Throwable) {
            return;
        }

        foreach (self::EDITABLE as $key => $type) {
            if ($stored->has($key)) {
                config(["cafeteria.{$key}" => match ($type) {
                    'bool' => (bool) $stored[$key],
                    'string' => (string) $stored[$key],
                    default => (int) $stored[$key],
                }]);
            }
        }

        static::applyMail($stored->only(array_keys(self::MAIL))->all());
    }

    /** Point Laravel's mailer at Brevo when it is configured on the Settings screen; otherwise .env decides. */
    public static function applyMail(array $stored): void
    {
        $get = fn (string $k) => self::MAIL[$k] === 'secret' ? static::decrypt($stored[$k] ?? null) : ($stored[$k] ?? null);

        if (filled($from = $get('mail_from_address'))) {
            config(['mail.from.address' => $from]);
        }
        if (filled($name = $get('mail_from_name'))) {
            config(['mail.from.name' => $name]);
        }

        match ($get('mail_driver')) {
            'brevo_api' => filled($get('brevo_api_key')) && config([
                'mail.mailers.brevo' => ['transport' => 'brevo', 'key' => $get('brevo_api_key')],
                'mail.default' => 'brevo',
            ]),
            'brevo_smtp' => filled($get('brevo_smtp_key')) && config([
                'mail.mailers.smtp.host' => 'smtp-relay.brevo.com',
                'mail.mailers.smtp.port' => 587,
                'mail.mailers.smtp.scheme' => 'smtp',
                'mail.mailers.smtp.url' => null,
                'mail.mailers.smtp.username' => $get('brevo_smtp_login'),
                'mail.mailers.smtp.password' => $get('brevo_smtp_key'),
                'mail.default' => 'smtp',
            ]),
            'log' => config(['mail.default' => 'log']),
            default => null,
        };
    }

    public static function put(string $key, int|bool|string|null $value): void
    {
        $stored = match (true) {
            is_bool($value) => (int) $value,
            (self::MAIL[$key] ?? null) === 'secret' && filled($value) => Crypt::encryptString($value),
            default => $value,
        };
        static::updateOrCreate(['key' => $key], ['value' => $stored]);

        if (array_key_exists($key, self::EDITABLE)) {
            config(["cafeteria.{$key}" => $value]);
        }
    }

    /** A stored setting's value (secrets decrypted), or null. */
    public static function value(string $key): ?string
    {
        try {
            $raw = static::query()->whereKey($key)->value('value');
        } catch (Throwable) {
            return null;
        }

        return (self::MAIL[$key] ?? null) === 'secret' ? static::decrypt($raw) : $raw;
    }

    private static function decrypt(?string $value): ?string
    {
        if (blank($value)) {
            return null;
        }
        try {
            return Crypt::decryptString($value);
        } catch (Throwable) {
            return null;
        }
    }
}
