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

    /** Match a name, student ID (GIA-1017) or family ID (PERSAUD-F01). */
    public function scopeSearch(Builder $query, string $term): void
    {
        $term = trim($term);

        $query->where(function (Builder $q) use ($term) {
            $q->where('student_code', $term)
                ->orWhereHas('family', fn (Builder $f) => $f->where('code', strtoupper($term)));

            // Every word must match the first or last name: "maya pers" finds Maya Persaud only.
            $q->orWhere(function (Builder $names) use ($term) {
                foreach (preg_split('/\s+/', $term) as $word) {
                    $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $word).'%';
                    $names->where(fn (Builder $n) => $n->where('first_name', 'like', $like)->orWhere('last_name', 'like', $like));
                }
            });
        });
    }

    /** Next free student ID: GIA-1001, GIA-1002, … */
    public static function nextCode(): string
    {
        $prefix = config('cafeteria.student_code_prefix');
        $max = static::withTrashed()->where('student_code', 'like', $prefix.'%')->pluck('student_code')
            ->map(fn ($c) => (int) substr($c, strlen($prefix)))->max() ?? 1000;

        return $prefix.max(1001, $max + 1);
    }

    public function initials(): string
    {
        return mb_strtoupper(mb_substr($this->first_name, 0, 1).mb_substr($this->last_name, 0, 1));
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
