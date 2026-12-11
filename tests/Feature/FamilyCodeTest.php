<?php

namespace Tests\Feature;

use App\Models\Family;
use App\Rules\ValidFamilyCode;
use App\Support\FamilyCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;
use Tests\TestCase;

class FamilyCodeTest extends TestCase
{
    use RefreshDatabase;

    public function test_format_rules(): void
    {
        $this->assertTrue(FamilyCode::isValid('PERSAUD-F01'));
        $this->assertTrue(FamilyCode::isValid("O'BRIEN-F12"));
        $this->assertTrue(FamilyCode::isValid('SMITH-JONES-F103'));
        $this->assertFalse(FamilyCode::isValid('Persaud-F01'));
        $this->assertFalse(FamilyCode::isValid('PERSAUD-01'));
        $this->assertFalse(FamilyCode::isValid('PERSAUD-F1'));
        $this->assertFalse(FamilyCode::isValid('PERSAUD'));
    }

    public function test_format_builds_code_from_surname(): void
    {
        $this->assertSame('PERSAUD-F01', FamilyCode::format('Persaud', 1));
        $this->assertSame('DESOUZA-F11', FamilyCode::format('De Souza', 11));
        $this->assertSame('MULLER-F05', FamilyCode::format('Müller', 5));
    }

    public function test_suggest_uses_next_free_number(): void
    {
        Family::create(['code' => 'PERSAUD-F01', 'surname' => 'Persaud']);
        Family::create(['code' => 'THOMAS-F10', 'surname' => 'Thomas']);

        $this->assertSame('MOHAMED-F11', FamilyCode::suggest('Mohamed'));
    }

    public function test_rule_rejects_bad_format_and_reused_numbers(): void
    {
        Family::create(['code' => 'THOMAS-F02', 'surname' => 'Thomas']);

        $check = fn (string $code, ?int $ignore = null) => Validator::make(
            ['family_id' => $code], ['family_id' => [new ValidFamilyCode($ignore)]]
        )->passes();

        $this->assertTrue($check('THOMAS-F10'));
        $this->assertFalse($check('thomas-f10'));
        $this->assertFalse($check('THOMAS-F02'), 'exact duplicate');
        $this->assertFalse($check('SINGH-F02'), 'number already used under another surname');

        $existing = Family::where('code', 'THOMAS-F02')->first();
        $this->assertTrue($check('THOMAS-F02', $existing->id), 'editing the same family');
    }

    public function test_model_refuses_invalid_codes(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Family::create(['code' => 'Persaud', 'surname' => 'Persaud']);
    }
}
