<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

/**
 * Creates (or re-activates) a GIA Super Admin with a one-time password that is
 * printed once and must be changed at first sign-in. Non-interactive, so it
 * runs from Laravel Cloud's Commands tab. No password is ever stored in code.
 */
class CreateSuperAdmin extends Command
{
    protected $signature = 'gia:create-admin {email} {--name=GIA Super Admin}';

    protected $description = 'Create a Super Admin account with a temporary password';

    public function handle(): int
    {
        $data = ['email' => strtolower(trim($this->argument('email'))), 'name' => trim((string) $this->option('name'))];

        $validator = Validator::make($data, [
            'email' => ['required', 'email'],
            'name' => ['required', 'string', 'max:255'],
        ]);

        if ($validator->fails()) {
            $this->error($validator->errors()->first());

            return self::FAILURE;
        }

        $existing = User::where('email', $data['email'])->first();

        if ($existing && $existing->role !== Role::SuperAdmin) {
            $this->error("{$data['email']} already belongs to a {$existing->role->label()} account. Use another email.");

            return self::FAILURE;
        }

        $password = User::temporaryPassword();

        $user = User::updateOrCreate(['email' => $data['email']], [
            'name' => $data['name'],
            'role' => Role::SuperAdmin,
            'vendor_id' => null,
            'password' => $password,
            'must_change_password' => true,
            'is_active' => true,
        ]);

        AuditLog::create([
            'action' => $existing ? 'user.admin_reset_by_command' : 'user.admin_created_by_command',
            'subject_type' => $user->getMorphClass(),
            'subject_id' => $user->id,
        ]);

        $this->info(($existing ? 'Reset' : 'Created')." Super Admin {$user->email}.");
        $this->line("Temporary password: {$password}");
        $this->line('Sign in with it, then choose your own password. It is not shown again.');

        return self::SUCCESS;
    }
}
