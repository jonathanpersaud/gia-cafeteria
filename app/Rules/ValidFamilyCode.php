<?php

namespace App\Rules;

use App\Models\Family;
use App\Support\FamilyCode;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Checks the FAMILYNAME-F## format and that the code number is not already
 * used by another family (under any surname).
 */
class ValidFamilyCode implements ValidationRule
{
    public function __construct(private ?int $ignoreFamilyId = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $parsed = is_string($value) ? FamilyCode::parse($value) : null;

        if ($parsed === null) {
            $fail('The :attribute must use the FAMILYNAME-F## format, for example PERSAUD-F01.');

            return;
        }

        $taken = Family::withTrashed()
            ->where('code_number', $parsed[1])
            ->when($this->ignoreFamilyId, fn ($q) => $q->whereKeyNot($this->ignoreFamilyId))
            ->first();

        if ($taken) {
            $fail("Code F{$parsed[1]} is already used by family {$taken->code}.");
        }
    }
}
