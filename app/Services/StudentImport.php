<?php

namespace App\Services;

use App\Enums\StudentStatus;
use App\Models\AuditLog;
use App\Models\Family;
use App\Models\Guardian;
use App\Models\Student;
use App\Support\FamilyCode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/**
 * Bulk student upload from a CSV. plan() checks every row without saving and
 * says what will happen; import() saves only the rows that passed.
 */
class StudentImport
{
    public const COLUMNS = [
        'first_name', 'last_name', 'class', 'family_code', 'guardian_name', 'guardian_email',
        'guardian_phone', 'guardian2_name', 'guardian2_email', 'allergies',
    ];

    public const MAX_ROWS = 2000;

    /** @return list<array<string, string>> rows keyed by column name */
    public function read(string $path): array
    {
        $handle = fopen($path, 'r');
        $header = null;
        $rows = [];

        while (($line = fgetcsv($handle, 0, ',', '"', '')) !== false) {
            if ($header === null) {
                $line[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) ($line[0] ?? '')); // Excel's BOM
                $header = array_map(fn ($h) => str_replace([' ', '-'], '_', strtolower(trim((string) $h))), $line);

                continue;
            }
            if (count(array_filter($line, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }
            $row = [];
            foreach ($header as $i => $col) {
                $row[$col] = trim((string) ($line[$i] ?? ''));
            }
            $rows[] = $row;
            if (count($rows) > self::MAX_ROWS) {
                break;
            }
        }
        fclose($handle);

        return $rows;
    }

    /**
     * @param  list<array<string, string>>  $rows
     * @return list<array{line: int, row: array<string, string>, errors: list<string>, family_code: ?string, family_id: ?int, new_family: bool}>
     */
    public function plan(array $rows): array
    {
        $nextNumber = (int) Family::withTrashed()->max('code_number') + 1;
        $newFamilies = [];   // key => code
        $usedNumbers = [];   // code_number => code, for codes typed in the CSV
        $seenNames = [];
        $familyHasGuardian = [];
        $plan = [];

        foreach ($rows as $i => $row) {
            $row = array_merge(array_fill_keys(self::COLUMNS, ''), array_intersect_key($row, array_flip(self::COLUMNS)));
            $errors = Validator::make($row, [
                'first_name' => ['required', 'max:100'],
                'last_name' => ['required', 'max:100'],
                'class' => ['nullable', 'max:32'],
                'guardian_email' => ['nullable', 'email'],
                'guardian2_email' => ['nullable', 'email'],
                'guardian_phone' => ['nullable', 'regex:/^\+?[0-9 ()-]{7,20}$/'],
                'allergies' => ['nullable', 'max:1000'],
            ], [
                'guardian_phone.regex' => 'The phone needs its country code, e.g. +592 600 1234.',
            ], [
                'first_name' => 'first name', 'last_name' => 'last name', 'guardian_email' => 'guardian email', 'guardian2_email' => 'second guardian email',
            ])->errors()->all();

            $familyCode = null;
            $familyId = null;
            $isNew = false;
            $typed = strtoupper($row['family_code']);

            if ($typed !== '') {
                $existing = Family::where('code', $typed)->first();
                if ($existing) {
                    $familyCode = $existing->code;
                    $familyId = $existing->id;
                } elseif (! FamilyCode::isValid($typed)) {
                    $errors[] = "Family ID {$typed} isn't in the FAMILYNAME-F## format.";
                } else {
                    $number = FamilyCode::parse($typed)[1];
                    $clash = Family::withTrashed()->where('code_number', $number)->value('code') ?? (($usedNumbers[$number] ?? $typed) !== $typed ? $usedNumbers[$number] : null);
                    if ($clash) {
                        $errors[] = "Number F{$number} is already used by {$clash}.";
                    } else {
                        $usedNumbers[$number] = $typed;
                        $familyCode = $typed;
                        $isNew = true;
                        $nextNumber = max($nextNumber, $number + 1);
                    }
                }
            } elseif ($row['last_name'] !== '') {
                $key = mb_strtolower($row['last_name']).'|'.mb_strtolower($row['guardian_email']);
                if (! isset($newFamilies[$key])) {
                    while (isset($usedNumbers[$nextNumber])) {
                        $nextNumber++;
                    }
                    $newFamilies[$key] = FamilyCode::format($row['last_name'], $nextNumber);
                    $usedNumbers[$nextNumber++] = $newFamilies[$key];
                }
                $familyCode = $newFamilies[$key];
                $isNew = true;
            }

            // The first row of a new family must name its primary guardian; siblings can leave it blank.
            if ($isNew && ! isset($familyHasGuardian[$familyCode])) {
                if ($row['guardian_name'] === '' || $row['guardian_email'] === '') {
                    $errors[] = 'A new family needs guardian_name and guardian_email on its first row.';
                } elseif ($errors === []) {
                    $familyHasGuardian[$familyCode] = true;
                }
            }

            $nameKey = mb_strtolower($row['first_name'].' '.$row['last_name']).'|'.$familyCode;
            if (isset($seenNames[$nameKey])) {
                $errors[] = "Same child as line {$seenNames[$nameKey]}.";
            } elseif ($familyId && Student::where('family_id', $familyId)
                ->whereRaw('LOWER(first_name) = ?', [mb_strtolower($row['first_name'])])
                ->whereRaw('LOWER(last_name) = ?', [mb_strtolower($row['last_name'])])->exists()) {
                $errors[] = "{$row['first_name']} {$row['last_name']} is already in {$familyCode}.";
            }
            $seenNames[$nameKey] ??= $i + 2;

            $plan[] = ['line' => $i + 2, 'row' => $row, 'errors' => $errors, 'family_code' => $familyCode, 'family_id' => $familyId, 'new_family' => $isNew];
        }

        return $plan;
    }

    /** @return array{students: int, families: int} */
    public function import(array $rows): array
    {
        $plan = array_filter($this->plan($rows), fn ($p) => $p['errors'] === []);

        return DB::transaction(function () use ($plan) {
            $families = [];
            $created = 0;

            foreach ($plan as $p) {
                $row = $p['row'];
                $family = $p['family_id'] ? Family::find($p['family_id']) : ($families[$p['family_code']] ?? null);

                if (! $family) {
                    $family = Family::create(['code' => $p['family_code'], 'surname' => $row['last_name']]);
                    foreach ([['guardian_name', 'guardian_email', 'guardian_phone'], ['guardian2_name', 'guardian2_email', null]] as $n => [$name, $email, $phone]) {
                        if ($row[$name] !== '') {
                            Guardian::create(['family_id' => $family->id, 'name' => $row[$name], 'email' => strtolower($row[$email]) ?: null,
                                'phone' => $phone ? ($row[$phone] ?: null) : null, 'is_primary' => $n === 0]);
                        }
                    }
                    $families[$family->code] = $family;
                }

                Student::create([
                    'student_code' => Student::nextCode(), 'family_id' => $family->id,
                    'first_name' => $row['first_name'], 'last_name' => $row['last_name'],
                    'class_name' => $row['class'] ?: null, 'allergies' => $row['allergies'] ?: null,
                    'status' => StudentStatus::Active,
                ]);
                $created++;
            }

            AuditLog::record('bulk.students_imported', null, ['students' => $created, 'families' => count($families)]);

            return ['students' => $created, 'families' => count($families)];
        });
    }
}
