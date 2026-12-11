<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Mail\ParentEmail;
use App\Models\Family;
use App\Models\Guardian;
use App\Models\ParentMessage;
use App\Models\Student;
use App\Models\User;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Foundation\Exceptions\Handler;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class TopUpTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_finds_a_student_by_family_id(): void
    {
        $family = Family::create(['code' => 'PERSAUD-F01', 'surname' => 'Persaud']);
        Student::factory()->for($family)->create(['first_name' => 'Maya', 'last_name' => 'Persaud']);

        $this->actingAs(User::factory()->vendorManager()->create())
            ->get('/vendor/top-ups?q=persaud-f01')
            ->assertOk()->assertSee('Maya Persaud');
    }

    public function test_split_top_up_emails_one_receipt_and_logs_it(): void
    {
        Mail::fake();
        $family = Family::create(['code' => 'PERSAUD-F01', 'surname' => 'Persaud']);
        Guardian::create(['family_id' => $family->id, 'name' => 'Priya Persaud', 'email' => 'priya@example.test']);
        [$a, $b] = Student::factory()->count(2)->for($family)->create()->all();

        $response = $this->actingAs(User::factory()->vendorManager()->create())
            ->post('/vendor/top-ups', ['amounts' => [$a->id => 3000, $b->id => 2000], 'method' => 'mmg']);

        $response->assertRedirect();
        $this->followRedirects($response)->assertSee('TU-10001')->assertSee('TU-10002')->assertSee('G$5,000');

        Mail::assertSent(ParentEmail::class, 1);
        Mail::assertSent(ParentEmail::class, fn ($m) => $m->hasTo('priya@example.test') && str_contains($m->subjectLine, 'TU-10001'));

        $message = ParentMessage::sole();
        $this->assertSame(ParentMessage::TYPE_TOP_UP, $message->type);
        $this->assertSame('TU-10001 TU-10002', $message->reference);
        $this->assertNotNull($message->sent_at);
        $this->assertStringContainsString('G$5,000 by MMG', $message->body);
    }

    public function test_mail_failure_does_not_undo_the_top_up(): void
    {
        $this->withoutExceptionHandling();
        $this->app->instance(ExceptionHandler::class, new class($this->app) extends Handler
        {
            public function report(\Throwable $e): void {}
        });
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('SMTP down'));

        $family = Family::create(['code' => 'PERSAUD-F01', 'surname' => 'Persaud']);
        Guardian::create(['family_id' => $family->id, 'name' => 'Priya Persaud', 'email' => 'priya@example.test']);
        $student = Student::factory()->for($family)->create();

        $this->actingAs(User::factory()->vendorManager()->create())
            ->post('/vendor/top-ups', ['amounts' => [$student->id => 1000], 'method' => 'cash'])
            ->assertRedirect();

        $this->assertSame(1000, $student->fresh()->balance);
        $this->assertNull(ParentMessage::sole()->sent_at, 'logged as unsent so it can be resent');
    }

    public function test_invalid_top_up_shows_an_error(): void
    {
        $student = Student::factory()->create();

        $this->actingAs(User::factory()->vendorManager()->create())
            ->from('/vendor/top-ups?student='.$student->id)
            ->post('/vendor/top-ups', ['amounts' => [$student->id => 0], 'method' => 'cash'])
            ->assertSessionHasErrors('amounts');

        $this->assertSame(0, $student->fresh()->balance);
    }

    public function test_other_roles_cannot_top_up(): void
    {
        $student = Student::factory()->create();

        foreach ([Role::SuperAdmin, Role::HealthClinic] as $role) {
            $this->actingAs(User::factory()->role($role)->create())
                ->post('/vendor/top-ups', ['amounts' => [$student->id => 1000], 'method' => 'cash'])
                ->assertForbidden();
        }

        $this->actingAs(User::factory()->counterStaff()->create())
            ->post('/vendor/top-ups', ['amounts' => [$student->id => 1000], 'method' => 'cash'])
            ->assertForbidden();

        $this->assertSame(0, $student->fresh()->balance);
    }
}
