<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Str;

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
        'student.created' => 'Student added',
        'student.updated' => 'Student details changed',
        'student.notes_updated' => 'Allergies or food notes changed',
        'student.archived' => 'Student archived',
        'student.restored' => 'Student restored',
        'student.deleted' => 'Student deleted',
        'student.photo_uploaded' => 'Photo uploaded',
        'student.photo_removed' => 'Photo removed',
        'student.hold_placed' => 'Account put on hold',
        'student.hold_released' => 'Hold released',
        'family.created' => 'Family added',
        'family.updated' => 'Family details changed',
        'family.archived' => 'Family archived',
        'family.restored' => 'Family restored',
        'family.deleted' => 'Family deleted',
        'void.requested' => 'Void requested at the counter',
        'void.approved' => 'Void approved',
        'void.rejected' => 'Void rejected',
        'cash_up.closed' => 'Cash-up closed',
        'quick_sale.created' => 'Quick-sale button added',
        'quick_sale.updated' => 'Quick-sale button changed',
        'settings.updated' => 'Settings changed',
        'message.resent' => 'Parent email resent',
        'bulk.students_imported' => 'Students imported from CSV',
        'bulk.photos_uploaded' => 'Photos uploaded in bulk',
        'labels.marked_issued' => 'Barcode stickers marked as issued',
    ];

    public function label(): string
    {
        return self::LABELS[$this->action] ?? Str::headline(str_replace('.', ' ', $this->action));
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
