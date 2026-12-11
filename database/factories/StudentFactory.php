<?php

namespace Database\Factories;

use App\Enums\StudentStatus;
use App\Models\Family;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Student>
 */
class StudentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'student_code' => 'GIA-'.fake()->unique()->numberBetween(1000, 9999),
            'family_id' => Family::factory(),
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'class_name' => 'Grade '.fake()->numberBetween(1, 6),
            'status' => StudentStatus::Active,
        ];
    }
}
