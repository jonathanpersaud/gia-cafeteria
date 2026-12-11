<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'action', 'subject_type', 'subject_id', 'changes', 'ip_address'];

    protected function casts(): array
    {
        return ['changes' => 'array'];
    }

    /** Groups shown as filters on the access log. */
    public const GROUPS = [
        'sign_ins' => ['auth.login', 'auth.logout'],
        'failed' => ['auth.login_failed', 'auth.code_failed', 'auth.pin_failed'],
        'passwords' => ['user.password_changed', 'user.password_reset', 'user.password_reset_requested',
            'user.password_reset_completed', 'user.admin_created_by_command', 'user.admin_reset_by_command'],
        'users' => ['user.created', 'user.updated', 'vendor.created'],
    ];

    public const LABELS = [
        'auth.login' => 'Signed in',
        'auth.logout' => 'Signed out',
        'auth.login_failed' => 'Failed sign-in (wrong email or password)',
        'auth.code_failed' => 'Failed sign-in (wrong 6-digit code)',
        'auth.pin_failed' => 'Failed counter sign-in (wrong PIN)',
        'user.password_changed' => 'Changed own password',
        'user.password_reset' => 'Temporary password issued by admin',
        'user.password_reset_requested' => 'Asked for a password reset email',
        'user.password_reset_completed' => 'Reset password from email link',
        'user.admin_created_by_command' => 'Super Admin created from the server',
        'user.admin_reset_by_command' => 'Super Admin reset from the server',
        'user.created' => 'Staff account created',
        'user.updated' => 'Staff account changed',
        'vendor.created' => 'Vendor added',
    ];

    public function label(): string
    {
        return self::LABELS[$this->action] ?? $this->action;
    }

    public function isFailure(): bool
    {
        return in_array($this->action, self::GROUPS['failed'], true);
    }

    public static function record(string $action, ?Model $subject = null, array $changes = []): self
    {
        return self::create([
            'user_id' => auth()->id(),
            'action' => $action,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'changes' => $changes ?: null,
            'ip_address' => request()?->ip(),
        ]);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }
}
