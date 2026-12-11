<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ParentMessage extends Model
{
    public const TYPE_TOP_UP = 'top_up_receipt';

    public const TYPE_LOW_BALANCE = 'low_balance';

    public const TYPE_NEGATIVE_BALANCE = 'negative_balance';

    public const TYPE_HOLD = 'hold';

    public const TYPE_RELEASE = 'hold_released';

    public const TYPE_TRANSFER = 'sibling_transfer';

    public const TYPE_VOID = 'sale_voided';

    public const TYPE_WEEKLY = 'weekly_summary';

    public const LABELS = [
        self::TYPE_TOP_UP => 'Top-up receipt',
        self::TYPE_LOW_BALANCE => 'Low balance',
        self::TYPE_NEGATIVE_BALANCE => 'Negative balance',
        self::TYPE_HOLD => 'Account on hold',
        self::TYPE_RELEASE => 'Hold released',
        self::TYPE_TRANSFER => 'Sibling transfer',
        self::TYPE_VOID => 'Sale refunded',
        self::TYPE_WEEKLY => 'Weekly summary',
    ];

    protected $fillable = [
        'family_id', 'guardian_id', 'type', 'to_email', 'subject',
        'student_ids', 'reference', 'body', 'sent_at', 'resent_from_id',
    ];

    protected function casts(): array
    {
        return ['student_ids' => 'array', 'sent_at' => 'datetime'];
    }

    public function family(): BelongsTo
    {
        return $this->belongsTo(Family::class)->withTrashed();
    }
}
