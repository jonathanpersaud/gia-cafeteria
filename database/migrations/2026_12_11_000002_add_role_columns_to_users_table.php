<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 32)->default('counter_staff')->after('email')->index();
            $table->foreignId('vendor_id')->nullable()->after('role')->constrained()->nullOnDelete();
            // Counter staff sign in with a 4-digit PIN on a counter device (stored hashed).
            $table->string('pin')->nullable()->after('password');
            $table->boolean('is_active')->default(true)->after('pin');
            $table->timestamp('last_login_at')->nullable()->after('is_active');
        });

        // Counter staff have no email; they are picked by name on the counter device.
        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable()->change();
            $table->string('password')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('vendor_id');
            $table->dropColumn(['role', 'pin', 'is_active', 'last_login_at']);
        });
    }
};
