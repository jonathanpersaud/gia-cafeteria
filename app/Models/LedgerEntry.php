<?php

namespace App\Models;

use App\Enums\LedgerType;
use App\Enums\PaymentMethod;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use LogicException;

/**
 * One row per balance change. Append-only: updates and deletes are refused.
 */
class LedgerEntry extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'student_id', 'vendor_id', 'counter_id', 'user_id', 'type', 'amount',
        'balance_after', 'reference', 'method', 'item', 'note', 'related_entry_id',
    ];

    protected function casts(): array
    {
        return [
            'type' => LedgerType::class,
            'method' => PaymentMethod::class,
            'amount' => 'integer',
            'balance_after' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Ledger entries are append-only.'));
        static::deleting(fn () => throw new LogicException('Ledger entries are append-only.'));
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class)->withTrashed();
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function voidRequest(): HasOne
    {
        return $this->hasOne(VoidRequest::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
