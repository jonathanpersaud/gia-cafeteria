<?php

namespace App\Models;

use App\Enums\StudentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Student extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'student_code',
        'family_id',
        'first_name',
        'last_name',
        'class_name',
        'status',
        'allergies',
        'food_preference',
        'photo_path',
        'sticker_issued_at',
        'hold_reason',
        'held_at',
        'alert_level',
        // 'balance' is deliberately not fillable: only ledger entries change it.
    ];

    protected function casts(): array
    {
        return [
            'status' => StudentStatus::class,
            'sticker_issued_at' => 'datetime',
            'held_at' => 'datetime',
            'balance' => 'integer',
            'alert_level' => 'integer',
        ];
    }

    public function family(): BelongsTo
    {
        return $this->belongsTo(Family::class);
    }

    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(LedgerEntry::class);
    }

    public function siblings(): HasMany
    {
        return $this->hasMany(Student::class, 'family_id', 'family_id')->whereKeyNot($this->getKey());
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('status', StudentStatus::Active);
    }

    public function getFullNameAttribute(): string
    {
        return "{$this->first_name} {$this->last_name}";
    }

    public function isOnHold(): bool
    {
        return $this->held_at !== null;
    }

    /** Per-student level, else the family's, else the school-wide default. */
    public function effectiveAlertLevel(): int
    {
        return $this->alert_level
            ?? $this->family?->alert_level
            ?? (int) config('cafeteria.low_balance_alert');
    }
}
