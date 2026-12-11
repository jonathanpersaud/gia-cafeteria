<?php

namespace App\Enums;

/**
 * Staff roles from the BRD. Parents are not users in phase 1: they only
 * receive email, which admins and vendor managers can see under "Parent messages".
 */
enum Role: string
{
    case SuperAdmin = 'super_admin';
    case HealthClinic = 'health_clinic';
    case VendorManager = 'vendor_manager';
    case CounterStaff = 'counter_staff';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'GIA Super Admin',
            self::HealthClinic => 'Health Clinic',
            self::VendorManager => 'Vendor Manager',
            self::CounterStaff => 'Counter Staff',
        };
    }

    /** Roles that belong to a vendor rather than to GIA. */
    public function isVendorRole(): bool
    {
        return in_array($this, [self::VendorManager, self::CounterStaff], true);
    }

    /** The health clinic never sees balances, transactions or statements. */
    public function canSeeMoney(): bool
    {
        return $this !== self::HealthClinic;
    }

    /** Add, edit, archive and delete students and families. */
    public function canManageRecords(): bool
    {
        return $this === self::SuperAdmin;
    }

    /** View student and family records (counter staff only see the counter card). */
    public function canViewRecords(): bool
    {
        return $this !== self::CounterStaff;
    }

    public function canEditAllergies(): bool
    {
        return in_array($this, [self::SuperAdmin, self::HealthClinic], true);
    }

    public function canEditFoodPreference(): bool
    {
        return in_array($this, [self::SuperAdmin, self::VendorManager], true);
    }

    public function canUploadPhotos(): bool
    {
        return in_array($this, [self::SuperAdmin, self::HealthClinic], true);
    }

    /** Counter staff sign in on a counter device with a 4-digit PIN. */
    public function usesPin(): bool
    {
        return $this === self::CounterStaff;
    }

    public function homeRoute(): string
    {
        return match ($this) {
            self::SuperAdmin => 'admin.dashboard',
            self::HealthClinic => 'clinic.dashboard',
            self::VendorManager => 'vendor.dashboard',
            self::CounterStaff => 'counter.home',
        };
    }
}
