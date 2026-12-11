<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AccessLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_failed_attempts_are_logged(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $staff = User::factory()->counterStaff('4321')->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'wrong']);
        $this->post('/login', ['email' => 'ghost@example.test', 'password' => 'wrong']);
        $this->post('/counter/login', ['user_id' => $staff->id, 'pin' => '0000']);
        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->post('/login/code', ['code' => '000000']);

        $this->assertSame(2, AuditLog::where('action', 'auth.login_failed')->count());
        $this->assertSame('ghost@example.test', AuditLog::where('action', 'auth.login_failed')->latest('id')->first()->changes['email']);
        $this->assertSame(1, AuditLog::where('action', 'auth.pin_failed')->where('subject_id', $staff->id)->count());
        $this->assertSame(1, AuditLog::where('action', 'auth.code_failed')->where('subject_id', $user->id)->count());
    }

    public function test_super_admin_sees_and_filters_the_access_log(): void
    {
        $admin = User::factory()->create(['name' => 'Jonathan']);
        $other = User::factory()->create(['name' => 'Sarah']);

        AuditLog::create(['action' => 'auth.login', 'user_id' => $other->id, 'subject_type' => $other->getMorphClass(), 'subject_id' => $other->id, 'ip_address' => '10.0.0.5']);
        AuditLog::create(['action' => 'auth.login_failed', 'changes' => ['email' => 'ghost@example.test'], 'ip_address' => '10.0.0.9']);
        AuditLog::create(['action' => 'ledger.sale', 'user_id' => $other->id]);

        $this->actingAs($admin)->get('/admin/access-log')->assertOk()
            ->assertSee('Signed in')->assertSee('10.0.0.5')
            ->assertSee('Failed sign-in (wrong email or password)')->assertSee('ghost@example.test')
            ->assertSee('Failed sign-ins today: ')
            ->assertDontSee('ledger.sale');

        $this->get('/admin/access-log?group=failed')->assertSee('ghost@example.test')->assertDontSee('10.0.0.5');
        $this->get('/admin/access-log?user='.$other->id)->assertSee('10.0.0.5')->assertDontSee('ghost@example.test');
    }
}
