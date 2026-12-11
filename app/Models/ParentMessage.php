<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ParentMessage extends Model
{
    public const TYPE_TOP_UP = 'top_up_receipt';

    public const TYPE_LOW_BALANCE = 'low_balance';

    public const TYPE_NEGATIVE_BALANCE = 'negative_balance';

    protected $fillable = [
        'family_id', 'guardian_id', 'type', 'to_email', 'subject',
        'student_ids', 'reference', 'body', 'sent_at',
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
