<?php

namespace App\Models;

use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'pin',
        'role',
        'vendor_id',
        'is_active',
        'must_change_password',
    ];

    protected $hidden = [
        'password',
        'pin',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'pin' => 'hashed',
            'role' => Role::class,
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
        ];
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    /** A readable one-time password, e.g. "kite-river-4821". */
    public static function temporaryPassword(): string
    {
        $words = ['amber', 'basil', 'cedar', 'delta', 'ember', 'fable', 'grove', 'harbor', 'iris', 'juniper',
            'kite', 'lagoon', 'maple', 'nectar', 'orchid', 'pebble', 'quartz', 'river', 'saffron', 'timber'];

        return $words[random_int(0, 19)].'-'.$words[random_int(0, 19)].'-'.random_int(1000, 9999).random_int(10, 99);
    }

    public function hasRole(Role ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }
}
