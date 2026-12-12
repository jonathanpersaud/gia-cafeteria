<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Family;
use App\Models\Guardian;
use App\Models\ParentMessage;
use App\Models\Setting;
use App\Models\Student;
use App\Models\User;
use App\Models\Vendor;
use App\Services\LedgerService;
use App\Services\ParentNotifier;
use App\Services\StudentImport;
use App\Services\WeeklySummaries;
use App\Support\Code128;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class AdminToolsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $manager;

    private User $clinic;

    private Student $maya;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Storage::fake('local');

        $vendor = Vendor::factory()->create();
        $this->admin = User::factory()->role(Role::SuperAdmin)->create();
        $this->clinic = User::factory()->role(Role::HealthClinic)->create();
        $this->manager = User::factory()->vendorManager($vendor)->create();

        $family = Family::create(['code' => 'PERSAUD-F01', 'surname' => 'Persaud']);
        Guardian::create(['family_id' => $family->id, 'name' => 'Priya Persaud', 'email' => 'priya@example.test', 'is_primary' => true]);
        $this->maya = Student::factory()->for($family)->create(['first_name' => 'Maya', 'last_name' => 'Persaud', 'student_code' => 'GIA-1017']);
        $entries = app(LedgerService::class)->topUp([$this->maya->id => 5000], PaymentMethod::Cash, $this->manager);
        app(ParentNotifier::class)->topUpReceipt($entries);
    }

    public function test_every_new_screen_renders(): void
    {
        $this->actingAs($this->admin);
        foreach (['transactions.index', 'messages.index', 'settings.edit', 'audit-log', 'labels.index', 'bulk.index'] as $route) {
            $this->get(route($route))->assertOk();
        }
        $this->get(route('messages.show', ParentMessage::first()))->assertOk()->assertSee('priya@example.test');
        $this->get(route('transactions.index', ['export' => 'csv']))->assertOk();
    }

    public function test_access_by_role(): void
    {
        $this->actingAs($this->manager)->get(route('messages.index'))->assertOk();
        $this->actingAs($this->manager)->get(route('transactions.index'))->assertForbidden();
        $this->actingAs($this->clinic)->get(route('messages.index'))->assertForbidden();
        $this->actingAs($this->clinic)->get(route('bulk.index'))->assertOk()->assertDontSee('Students from a spreadsheet');
        $this->actingAs($this->clinic)->post(route('bulk.preview'))->assertForbidden();
    }

    public function test_transactions_search_by_reference(): void
    {
        $ref = $this->maya->ledgerEntries()->first()->reference;
        $this->actingAs($this->admin)->get(route('transactions.index', ['q' => $ref]))->assertOk()->assertSee($ref)->assertSee('Maya Persaud');
    }

    public function test_messages_search_by_child_and_resend_to_new_address(): void
    {
        $original = ParentMessage::firstOrFail();
        $this->actingAs($this->manager)->get(route('messages.index', ['q' => 'Maya']))->assertSee($original->subject);

        $this->actingAs($this->manager)->post(route('messages.resend', $original), ['to_email' => 'priya.new@example.test'])->assertRedirect();
        $copy = ParentMessage::latest('id')->first();
        $this->assertSame('priya.new@example.test', $copy->to_email);
        $this->assertSame($original->id, $copy->resent_from_id);
        $this->assertNotNull($copy->sent_at);
        $this->assertDatabaseHas('audit_logs', ['action' => 'message.resent']);
    }

    public function test_settings_override_config_and_are_logged(): void
    {
        $this->actingAs($this->admin)->put(route('settings.update'), ['section' => 'balances', 'low_balance_alert' => 2500])
            ->assertRedirect(route('settings.edit', ['tab' => 'balances']));
        $this->put(route('settings.update'), [
            'section' => 'email', 'mail_daily_limit' => 200, 'mail_reserve' => 50, 'weekly_summaries' => '0', 'weekly_day' => 6, 'weekly_time' => '17:00',
        ])->assertSessionHasNoErrors();

        config(['cafeteria.low_balance_alert' => 1, 'cafeteria.weekly_day' => 1]);
        Setting::applyToConfig();
        $this->assertSame(2500, config('cafeteria.low_balance_alert'));
        $this->assertFalse(config('cafeteria.weekly_summaries'));
        $this->assertSame(6, config('cafeteria.weekly_day'));
        $this->assertSame('17:00', config('cafeteria.weekly_time'));
        $this->assertSame('settings.updated', AuditLog::latest('id')->first()->action);

        $this->put(route('settings.update'), ['section' => 'email', 'mail_daily_limit' => 10, 'mail_reserve' => 20, 'weekly_day' => 1, 'weekly_time' => '06:30'])
            ->assertSessionHasErrors('mail_reserve');
        $this->put(route('settings.update'), ['section' => 'email', 'mail_daily_limit' => 10, 'mail_reserve' => 2, 'weekly_day' => 9, 'weekly_time' => '25:00'])
            ->assertSessionHasErrors(['weekly_day', 'weekly_time']);

        foreach (['balances', 'email', 'smtp'] as $tab) {
            $this->get(route('settings.edit', ['tab' => $tab]))->assertOk();
        }
    }

    public function test_weekly_summary_week_follows_the_chosen_send_day(): void
    {
        $summaries = app(WeeklySummaries::class);
        $wed = CarbonImmutable::parse('2026-12-09 08:00', config('app.timezone')); // a Wednesday

        config(['cafeteria.weekly_day' => 1]); // Monday: the week before
        $this->assertSame('2026-11-30', $summaries->weekStart($wed)->toDateString());
        config(['cafeteria.weekly_day' => 5]); // Friday, not reached yet this week: still last cycle
        $this->assertSame('2026-11-23', $summaries->weekStart($wed)->toDateString());
        config(['cafeteria.weekly_day' => 6]); // Saturday: that week itself
        $this->assertSame('2026-11-30', $summaries->weekStart($wed)->toDateString());
        $this->assertSame('2026-12-07', $summaries->weekStart($wed->addDays(3))->toDateString());
    }

    public function test_weekly_summaries_respect_budget_and_surname_order(): void
    {
        foreach (['Adams' => 2, 'Zhou' => 3, 'Baptiste' => 4] as $surname => $n) {
            $f = Family::create(['code' => strtoupper($surname).'-F0'.$n, 'surname' => $surname]);
            Guardian::create(['family_id' => $f->id, 'name' => "Parent {$surname}", 'email' => strtolower($surname).'@example.test', 'is_primary' => true]);
            Student::factory()->for($f)->create(['last_name' => $surname]);
        }

        // 1 email already went today (the top-up receipt); limit 3, reserve 0 → 2 summaries today.
        config(['cafeteria.mail_daily_limit' => 3, 'cafeteria.mail_reserve' => 0]);
        $service = app(WeeklySummaries::class);
        $result = $service->run();

        $this->assertSame(2, $result['sent_families']);
        $this->assertSame(2, $result['remaining']);
        $sentTo = ParentMessage::where('type', ParentMessage::TYPE_WEEKLY)->orderBy('id')->pluck('to_email')->all();
        $this->assertSame(['adams@example.test', 'baptiste@example.test'], $sentTo);

        // Next day: the rest, and nobody twice.
        $this->travel(1)->days();
        $service->run();
        $this->assertSame(4, ParentMessage::where('type', ParentMessage::TYPE_WEEKLY)->distinct()->count('family_id'));
        $this->assertSame(0, $service->run()['sent_families']);
    }

    public function test_weekly_summary_lines(): void
    {
        $family = $this->maya->family->load('students');
        $lines = app(WeeklySummaries::class)->lines($family, CarbonImmutable::now()->startOfWeek(), CarbonImmutable::now()->endOfWeek());
        $this->assertStringContainsString('Maya: spent', $lines[1]);
        $this->assertStringContainsString('topped up', $lines[1]);
    }

    public function test_student_csv_preview_and_import(): void
    {
        $csv = implode("\n", [
            implode(',', StudentImport::COLUMNS),
            'Dev,Persaud,Grade 1A,PERSAUD-F01,,,,,,',
            'Aisha,Mohamed,Grade 2A,,Omar Mohamed,omar@example.test,+592 600 1234,,,Peanuts',
            'Zain,Mohamed,Grade 5C,,Omar Mohamed,omar@example.test,,,,',
            'Maya,Persaud,Grade 4B,PERSAUD-F01,,,,,,',
            'Ken,Thomas,,THOMAS-F01,Ann Thomas,ann@example.test,,,,',
            ',NoFirst,,,,x@example.test,,,,',
        ]);
        $file = UploadedFile::fake()->createWithContent('students.csv', "\xEF\xBB\xBF".$csv);

        $this->actingAs($this->admin)->post(route('bulk.preview'), ['csv' => $file])->assertRedirect(route('bulk.index'));
        $this->actingAs($this->admin)->get(route('bulk.index'))->assertOk()
            ->assertSee('MOHAMED-F02')->assertSee('already in PERSAUD-F01')->assertSee('already used by PERSAUD-F01');

        $this->actingAs($this->admin)->post(route('bulk.import'))->assertRedirect();
        $this->assertSame(3, Student::where('id', '!=', $this->maya->id)->count());
        $aisha = Student::where('first_name', 'Aisha')->first();
        $zain = Student::where('first_name', 'Zain')->first();
        $this->assertSame($aisha->family_id, $zain->family_id);
        $this->assertSame('MOHAMED-F02', $aisha->family->code);
        $this->assertSame('Peanuts', $aisha->allergies);
        $this->assertSame($this->maya->family_id, Student::where('first_name', 'Dev')->first()->family_id);
    }

    public function test_bulk_photos_from_zip_match_student_ids(): void
    {
        $zipPath = tempnam(sys_get_temp_dir(), 'zip');
        $zip = new ZipArchive;
        $zip->open($zipPath, ZipArchive::OVERWRITE);
        $img = imagecreatetruecolor(400, 500);
        ob_start();
        imagepng($img);
        $zip->addFromString('class/gia-1017.png', ob_get_clean());
        $zip->addFromString('GIA-9999.png', 'x');
        $zip->close();

        $this->actingAs($this->clinic)->post(route('bulk.photos'), ['photos' => [new UploadedFile($zipPath, 'photos.zip', 'application/zip', null, true)]])
            ->assertSessionHas('photo_result', fn ($r) => $r['saved'] === 1 && $r['unmatched'] === ['GIA-9999.png']);
        $this->assertNotNull($this->maya->fresh()->photo_path);
    }

    public function test_label_sheet_and_mark_issued(): void
    {
        $this->actingAs($this->admin)->get(route('labels.sheet', ['layout' => 'L7160', 'which' => 'no_sticker', 'skip' => 2]))
            ->assertOk()->assertSee('GIA-1017')->assertSee('<svg', false);

        $this->actingAs($this->admin)->post(route('labels.issued'), ['ids' => [$this->maya->id]])->assertRedirect(route('labels.index'));
        $this->assertNotNull($this->maya->fresh()->sticker_issued_at);
    }

    public function test_code128_checksum(): void
    {
        // Start B (104) + "A" (33) * 1 = 137 % 103 = 34
        $this->assertSame([104, 33, 34, 106], Code128::values('A'));
    }
}
