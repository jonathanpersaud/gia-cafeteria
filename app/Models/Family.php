<?php

namespace App\Models;

use App\Support\FamilyCode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use InvalidArgumentException;

class Family extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['code', 'surname', 'alert_level', 'archived_at'];

    protected function casts(): array
    {
        return [
            'archived_at' => 'datetime',
            'alert_level' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // Keep code_number in step with the code so uniqueness is enforced by the database.
        static::saving(function (Family $family) {
            $parsed = FamilyCode::parse((string) $family->code);

            if ($parsed === null) {
                throw new InvalidArgumentException("Invalid family code [{$family->code}]; expected FAMILYNAME-F##.");
            }

            $family->code_number = $parsed[1];
        });
    }

    public function guardians(): HasMany
    {
        return $this->hasMany(Guardian::class);
    }

    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }

    public function scopeCurrent(Builder $query): void
    {
        $query->whereNull('archived_at');
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    public function combinedBalance(): int
    {
        return (int) $this->students()->sum('balance');
    }
}
