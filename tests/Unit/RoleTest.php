<?php

namespace Tests\Unit;

use App\Enums\Role;
use PHPUnit\Framework\TestCase;

class RoleTest extends TestCase
{
    public function test_only_the_health_clinic_is_kept_away_from_money(): void
    {
        foreach (Role::cases() as $role) {
            $this->assertSame($role !== Role::HealthClinic, $role->canSeeMoney(), $role->value);
        }
    }

    public function test_only_counter_staff_use_a_pin(): void
    {
        foreach (Role::cases() as $role) {
            $this->assertSame($role === Role::CounterStaff, $role->usesPin(), $role->value);
        }
    }

    public function test_vendor_roles(): void
    {
        $this->assertTrue(Role::VendorManager->isVendorRole());
        $this->assertTrue(Role::CounterStaff->isVendorRole());
        $this->assertFalse(Role::SuperAdmin->isVendorRole());
        $this->assertFalse(Role::HealthClinic->isVendorRole());
    }
}
