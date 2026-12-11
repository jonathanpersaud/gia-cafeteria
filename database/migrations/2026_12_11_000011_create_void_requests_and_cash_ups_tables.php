<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Counter staff ask; the vendor manager approves (which voids the sale) or rejects.
        Schema::create('void_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ledger_entry_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('vendor_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reason');
            $table->string('status', 16)->default('pending')->index();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->string('decision_note')->nullable();
            $table->timestamps();
        });

        // End-of-day cash count per vendor. One per vendor per business day.
        Schema::create('cash_ups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_id')->constrained()->restrictOnDelete();
            $table->date('business_date');
            $table->bigInteger('expected_cash');
            $table->bigInteger('counted_cash');
            $table->bigInteger('difference');
            $table->string('reason')->nullable();
            $table->json('totals')->nullable();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['vendor_id', 'business_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_ups');
        Schema::dropIfExists('void_requests');
    }
};
