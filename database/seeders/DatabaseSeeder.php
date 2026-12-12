<?php

namespace Database\Seeders;

use App\Enums\PaymentMethod;
use App\Enums\Role;
use App\Models\Counter;
use App\Models\Family;
use App\Models\Guardian;
use App\Models\LedgerEntry;
use App\Models\QuickSaleItem;
use App\Models\Student;
use App\Models\User;
use App\Models\Vendor;
use App\Services\LedgerService;
use App\Services\ParentNotifier;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Demo data matching the clickable prototype: 10 families, 16 students, a week of
 * sales and this morning's top-ups. Refuses to run in production unless
 * CAFETERIA_DEMO_DATA=true (for a demo environment).
 * Staff password is "password"; counter PIN is 1234. Sign-in codes go to the mail log.
 */
class DatabaseSeeder extends Seeder
{
    public const FAMILIES = [
        ['PERSAUD-F01', 'Persaud', [['Anita Persaud', 'anita.persaud@example.com', '+5926001101']]],
        ['THOMAS-F02', 'Thomas', [['Kezia Thomas', 'kezia.thomas@example.com', '+5926001102']]],
        ['RAMDHANIE-F03', 'Ramdhanie', [['Vishal Ramdhanie', 'v.ramdhanie@example.com', '+5926001103']]],
        ['WILLIAMS-F04', 'Williams', [['Marcia Williams', 'marcia.w@example.com', '+5926001104']]],
        ['CHEN-F05', 'Chen', [['Mei Chen', 'mei.chen@example.com', '+5926001105'], ['David Chen', 'david.chen@example.com', '+5926001115']]],
        ['SINGH-F06', 'Singh', [['Reshma Singh', 'reshma.singh@example.com', '+5926001106']]],
        ['FERNANDES-F07', 'Fernandes', [['Paulo Fernandes', 'paulo.f@example.com', '+5926001107']]],
        ['BAPTISTE-F08', 'Baptiste', [['Claire Baptiste', 'claire.b@example.com', '+5926001108']]],
        ['ALI-F09', 'Ali', [['Farah Ali', 'farah.ali@example.com', '+5926001109']]],
        ['THOMAS-F10', 'Thomas', [['Andre Thomas', 'andre.thomas@example.com', '+5926001110']]],
    ];

    /** code, first, last, class, family, balance now, extras */
    public const STUDENTS = [
        ['GIA-1001', 'Arjun', 'Persaud', 'Grade 7', 'PERSAUD-F01', 9200, ['sticker' => false]],
        ['GIA-1002', 'Maya', 'Persaud', 'Grade 4', 'PERSAUD-F01', 2400, []],
        ['GIA-1003', 'Dev', 'Persaud', 'Grade 1', 'PERSAUD-F01', 6000, []],
        ['GIA-1004', 'Jada', 'Thomas', 'Grade 10', 'THOMAS-F02', -1500, []],
        ['GIA-1005', 'Malik', 'Thomas', 'Grade 8', 'THOMAS-F02', 4100, []],
        ['GIA-1006', 'Ravi', 'Ramdhanie', 'Grade 6', 'RAMDHANIE-F03', 15000, ['allergies' => 'Peanuts (severe) — EpiPen in clinic']],
        ['GIA-1007', 'Tyrese', 'Williams', 'Grade 11', 'WILLIAMS-F04', -6000, ['hold' => 'Balance unpaid since 2 Nov; parent contacted twice']],
        ['GIA-1008', 'Lily', 'Chen', 'Grade 3', 'CHEN-F05', 12750, ['allergies' => 'Shellfish']],
        ['GIA-1009', 'Ethan', 'Chen', 'Grade 5', 'CHEN-F05', 8300, []],
        ['GIA-1010', 'Priya', 'Singh', 'Grade 9', 'SINGH-F06', 3200, ['food_preference' => 'Vegetarian']],
        ['GIA-1011', 'Gabriel', 'Fernandes', 'Grade 12', 'FERNANDES-F07', 22000, []],
        ['GIA-1012', 'Sofia', 'Fernandes', 'Grade 2', 'FERNANDES-F07', 1000, ['allergies' => 'Dairy (lactose)']],
        ['GIA-1013', 'Nia', 'Baptiste', 'Kindergarten', 'BAPTISTE-F08', 5500, ['allergies' => 'Gluten', 'sticker' => false]],
        ['GIA-1014', 'Omar', 'Ali', 'Grade 10', 'ALI-F09', 7700, ['food_preference' => 'No pork']],
        ['GIA-1015', 'Maya', 'Ali', 'Grade 8', 'ALI-F09', 11200, []],
        ['GIA-1016', 'Zoe', 'Thomas', 'Grade 3', 'THOMAS-F10', 6400, []],
    ];

    private const PRICES = ['Breakfast' => 800, 'Lunch' => 1500, 'Snack' => 500, 'Drink' => 300];

    public function run(): void
    {
        if (app()->isProduction() && ! filter_var(env('CAFETERIA_DEMO_DATA'), FILTER_VALIDATE_BOOL)) {
            $this->command?->warn('Skipping demo data in production (set CAFETERIA_DEMO_DATA=true for a demo environment).');

            return;
        }

        $vendor = Vendor::firstOrCreate(['name' => 'Campus Café'], [
            'contact_name' => 'Carla J.', 'contact_phone' => '+592 600 2200', 'contact_email' => 'carla@campuscafe.example',
            'address' => 'GIA campus, Georgetown', 'started_on' => '2024-09-02',
        ]);
        $main = Counter::firstOrCreate(['vendor_id' => $vendor->id, 'name' => 'Main counter']);
        Counter::firstOrCreate(['vendor_id' => $vendor->id, 'name' => 'Snack window']);

        $items = [['Breakfast', 800], ['Lunch', 1500], ['Lunch + drink', 1800], ['Snack', 500], ['Drink', 300], ['Fruit cup', 400]];
        foreach ($items as $i => [$label, $price]) {
            QuickSaleItem::firstOrCreate(['vendor_id' => $vendor->id, 'label' => $label], ['price' => $price, 'sort_order' => $i]);
        }

        foreach ([
            ['Sarah (GIA)', 'admin@example.test', Role::SuperAdmin, null],
            ['Health clinic', 'clinic@example.test', Role::HealthClinic, null],
            ['Carla J.', 'manager@example.test', Role::VendorManager, $vendor->id],
        ] as [$name, $email, $role, $vendorId]) {
            User::updateOrCreate(['email' => $email], ['name' => $name, 'password' => 'password', 'role' => $role, 'vendor_id' => $vendorId]);
        }
        foreach (['Shanice B.', 'Devon K.'] as $name) {
            User::updateOrCreate(['name' => $name, 'role' => Role::CounterStaff], ['pin' => '1234', 'vendor_id' => $vendor->id]);
        }

        foreach (self::FAMILIES as [$code, $surname, $guardians]) {
            $family = Family::firstOrCreate(['code' => $code], ['surname' => $surname]);
            foreach ($guardians as $i => [$name, $email, $phone]) {
                Guardian::firstOrCreate(['family_id' => $family->id, 'name' => $name], [
                    'relationship' => in_array(strtok($name, ' '), ['Vishal', 'David', 'Paulo', 'Andre'], true) ? 'Father' : 'Mother', 'email' => $email, 'phone' => $phone, 'is_primary' => $i === 0,
                ]);
            }
        }

        $families = Family::pluck('id', 'code');
        foreach (self::STUDENTS as [$code, $first, $last, $class, $fam, $balance, $x]) {
            Student::firstOrCreate(['student_code' => $code], [
                'family_id' => $families[$fam], 'first_name' => $first, 'last_name' => $last, 'class_name' => $class,
                'allergies' => $x['allergies'] ?? null, 'food_preference' => $x['food_preference'] ?? null,
                'sticker_issued_at' => ($x['sticker'] ?? true) ? now()->subMonth() : null,
            ]);
        }

        if (LedgerEntry::count() === 0) {
            $this->seedHistory($main->id);
        }
    }

    /** A week of sales and this morning's top-ups, ending on the prototype's balances. */
    private function seedHistory(int $counterId): void
    {
        $ledger = app(LedgerService::class);
        $today = today();
        $manager = User::where('email', 'manager@example.test')->first();
        $cashier = User::where('name', 'Shanice B.')->first();
        $students = Student::orderBy('student_code')->get()->values();
        $cats = array_keys(self::PRICES);

        // Planned sales: [student index, item, time]
        $sales = [];
        for ($n = 6; $n >= 1; $n--) {
            $d = now()->subDays($n);
            if ($d->isWeekend()) {
                continue;
            }
            for ($k = 0; $k < 14 + (($n * 7) % 9); $k++) {
                $sales[] = [($k * 5 + $n) % 16, $cats[($k + $n) % 4], $d->copy()->setTime(8 + ($k % 6), ($k * 7) % 60)];
            }
        }
        for ($k = 0; $k < 6; $k++) {
            $sales[] = [$k * 2, $cats[$k % 4], now()->setTime(7, 40 + $k * 3)];
        }
        $todayTopUps = [[10, 10000, PaymentMethod::Cash], [7, 5000, PaymentMethod::Mmg], [2, 4000, PaymentMethod::PosCard]];

        // Opening balance = final balance + everything spent − today's top-ups.
        $opening = [];
        foreach (self::STUDENTS as $i => $row) {
            $spent = collect($sales)->where(0, $i)->sum(fn ($s) => self::PRICES[$s[1]]);
            $topped = collect($todayTopUps)->where(0, $i)->sum(1);
            $opening[$i] = $row[5] + $spent - $topped;
        }

        Carbon::setTestNow(now()->subDays(8)->setTime(9, 0));
        foreach ($opening as $i => $amount) {
            if ($amount > 0) {
                $ledger->topUp([$students[$i]->id => $amount], PaymentMethod::Cash, $manager, 'Opening balance');
            } elseif ($amount < 0) {
                $ledger->sell([$students[$i]->id => [['item' => 'Lunch', 'amount' => -$amount]]], $cashier, $counterId);
            }
        }

        usort($sales, fn ($a, $b) => $a[2] <=> $b[2]);
        foreach ($sales as [$i, $item, $at]) {
            if ($at->isSameDay($today)) {
                break;
            }
            Carbon::setTestNow($at);
            $ledger->sell([$students[$i]->id => [['item' => $item, 'amount' => self::PRICES[$item]]]], $cashier, $counterId);
        }
        foreach ($todayTopUps as $k => [$i, $amount, $method]) {
            Carbon::setTestNow($today->copy()->setTime(7, 20 + $k * 5));
            $entries = $ledger->topUp([$students[$i]->id => $amount], $method, $manager, $method === PaymentMethod::Cash ? null : 'REF-'.(4410 + $k));
            app(ParentNotifier::class)->topUpReceipt($entries);
        }
        foreach ($sales as [$i, $item, $at]) {
            if ($at->isSameDay($today)) {
                Carbon::setTestNow($at);
                $ledger->sell([$students[$i]->id => [['item' => $item, 'amount' => self::PRICES[$item]]]], $cashier, $counterId);
            }
        }
        Carbon::setTestNow();

        foreach (self::STUDENTS as $i => $row) {
            if (isset($row[6]['hold'])) {
                $students[$i]->forceFill(['held_at' => now(), 'hold_reason' => $row[6]['hold']])->save();
            }
        }
    }
}
