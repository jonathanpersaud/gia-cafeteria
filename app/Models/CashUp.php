<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CashUp extends Model
{
    protected $fillable = ['vendor_id', 'business_date', 'expected_cash', 'counted_cash', 'difference', 'reason', 'totals', 'closed_by'];

    protected function casts(): array
    {
        return ['business_date' => 'date', 'totals' => 'array'];
    }

    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }
}
