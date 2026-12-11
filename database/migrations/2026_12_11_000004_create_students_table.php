<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            // Printed on the Code 128 barcode sticker, e.g. GIA-1017.
            $table->string('student_code', 32)->unique();
            $table->foreignId('family_id')->constrained()->restrictOnDelete();
            $table->string('first_name');
            $table->string('last_name');
            $table->string('class_name', 32)->nullable();
            $table->string('status', 16)->default('active')->index();
            // Maintained by the health clinic / GIA admin.
            $table->text('allergies')->nullable();
            // Vendor's note about what the child likes; not medical.
            $table->text('food_preference')->nullable();
            $table->string('photo_path')->nullable();
            $table->timestamp('sticker_issued_at')->nullable();
            $table->string('hold_reason')->nullable();
            $table->timestamp('held_at')->nullable();
            // Cached running balance in whole G$. The ledger is the source of
            // truth; this is updated in the same transaction as each entry.
            $table->bigInteger('balance')->default(0);
            $table->unsignedBigInteger('alert_level')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['last_name', 'first_name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('students');
    }
};
