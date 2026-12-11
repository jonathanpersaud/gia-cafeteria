<?php

namespace Database\Factories;

use App\Enums\Role;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'role' => Role::SuperAdmin,
            'is_active' => true,
        ];
    }

    public function role(Role $role): static
    {
        return $this->state(fn () => ['role' => $role]);
    }

    public function vendorManager(?Vendor $vendor = null): static
    {
        return $this->state(fn () => [
            'role' => Role::VendorManager,
            'vendor_id' => $vendor?->id ?? Vendor::factory(),
        ]);
    }

    /** Counter staff have no email or password, only a PIN. */
    public function counterStaff(string $pin = '1234', ?Vendor $vendor = null): static
    {
        return $this->state(fn () => [
            'role' => Role::CounterStaff,
            'vendor_id' => $vendor?->id ?? Vendor::factory(),
            'email' => null,
            'password' => null,
            'pin' => Hash::make($pin),
        ]);
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
