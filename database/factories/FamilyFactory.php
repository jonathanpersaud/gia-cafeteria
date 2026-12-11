<?php

namespace Database\Factories;

use App\Models\Family;
use App\Support\FamilyCode;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Family>
 */
class FamilyFactory extends Factory
{
    private static int $sequence = 0;

    public function definition(): array
    {
        $surname = fake()->lastName();

        return [
            'surname' => $surname,
            'code' => FamilyCode::format($surname, ++self::$sequence + 900),
        ];
    }
}
