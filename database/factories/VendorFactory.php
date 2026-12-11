<?php

namespace Database\Factories;

use App\Models\Vendor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Vendor>
 */
class VendorFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Campus Café',
            'contact_name' => fake()->name(),
            'contact_email' => fake()->safeEmail(),
            'is_active' => true,
        ];
    }
}
