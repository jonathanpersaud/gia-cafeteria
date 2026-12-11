<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Every email sent to a parent, for the "Parent messages" section
        // (search by child, family ID and TU-/TR- reference, and resend).
        Schema::create('parent_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('family_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('guardian_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 32)->index();
            $table->string('to_email');
            $table->string('subject');
            $table->json('student_ids')->nullable();
            $table->string('reference', 64)->nullable()->index();
            $table->text('body');
            $table->timestamp('sent_at')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('parent_messages');
    }
};
