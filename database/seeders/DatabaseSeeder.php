<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Counter;
use App\Models\Family;
use App\Models\Guardian;
use App\Models\Student;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Database\Seeder;

/**
 * Demo data matching the prototype. Local and staging only: refuses to run in production.
 * Staff password is "password"; counter PIN is 1234. Sign-in codes go to the mail log.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->warn('Skipping demo data in production.');

            return;
        }

        $vendor = Vendor::firstOrCreate(['name' => 'Campus Café']);
        Counter::firstOrCreate(['vendor_id' => $vendor->id, 'name' => 'Main counter']);

        $staff = [
            ['GIA Super Admin', 'admin@example.test', Role::SuperAdmin, null],
            ['Health Clinic', 'clinic@example.test', Role::HealthClinic, null],
            ['Vendor Manager', 'manager@example.test', Role::VendorManager, $vendor->id],
        ];

        foreach ($staff as [$name, $email, $role, $vendorId]) {
            User::updateOrCreate(['email' => $email], [
                'name' => $name, 'password' => 'password', 'role' => $role, 'vendor_id' => $vendorId,
            ]);
        }

        foreach (['Anita (counter)', 'Ravi (counter)'] as $name) {
            User::updateOrCreate(['name' => $name, 'role' => Role::CounterStaff], [
                'pin' => '1234', 'vendor_id' => $vendor->id,
            ]);
        }

        $families = [
            ['PERSAUD-F01', 'Persaud', 'Priya Persaud', [['GIA-1001', 'Maya', 'Grade 2'], ['GIA-1002', 'Dev', 'Grade 4'], ['GIA-1003', 'Arjun', 'Grade 6']]],
            ['THOMAS-F02', 'Thomas', 'Lisa Thomas', [['GIA-1004', 'Ella', 'Grade 3']]],
            ['THOMAS-F10', 'Thomas', 'Mark Thomas', [['GIA-1005', 'Noah', 'Grade 1']]],
        ];

        foreach ($families as [$code, $surname, $guardian, $children]) {
            $family = Family::firstOrCreate(['code' => $code], ['surname' => $surname]);
            Guardian::firstOrCreate(['family_id' => $family->id, 'name' => $guardian], [
                'relationship' => 'Mother', 'email' => strtolower(str_replace(' ', '.', $guardian)).'@example.test', 'is_primary' => true,
            ]);

            foreach ($children as [$studentCode, $first, $class]) {
                Student::firstOrCreate(['student_code' => $studentCode], [
                    'family_id' => $family->id, 'first_name' => $first, 'last_name' => $surname, 'class_name' => $class,
                ]);
            }
        }
    }
}
