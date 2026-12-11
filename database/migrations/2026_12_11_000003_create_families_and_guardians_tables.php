<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('families', function (Blueprint $table) {
            $table->id();
            // FAMILYNAME-F##, e.g. PERSAUD-F01. code_number is unique across all
            // surnames so a code is never reused by an unrelated family.
            $table->string('code', 64)->unique();
            $table->unsignedInteger('code_number')->unique();
            $table->string('surname');
            // Optional per-family override of the school-wide low-balance alert level.
            $table->unsignedBigInteger('alert_level')->nullable();
            $table->timestamp('archived_at')->nullable()->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('guardians', function (Blueprint $table) {
            $table->id();
            $table->foreignId('family_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('relationship', 64)->nullable();
            $table->string('email')->nullable();
            // E.164, any country code (e.g. +5926001234, +14165550100).
            $table->string('phone', 32)->nullable();
            $table->boolean('is_primary')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guardians');
        Schema::dropIfExists('families');
    }
};
