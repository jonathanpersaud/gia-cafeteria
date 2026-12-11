<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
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
                config(["cafeteria.{$key}" => $type === 'bool' ? (bool) $stored[$key] : (int) $stored[$key]]);
            }
        }
    }

    public static function put(string $key, int|bool $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => is_bool($value) ? (int) $value : $value]);
        config(["cafeteria.{$key}" => $value]);
    }
}
