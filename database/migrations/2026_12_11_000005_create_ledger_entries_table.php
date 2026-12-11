<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Append-only. Rows are never updated or deleted; a mistake is fixed
        // with a void or an adjustment that points back at the original.
        Schema::create('ledger_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->restrictOnDelete();
            $table->foreignId('vendor_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('counter_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 16)->index();
            // Signed whole G$: credits positive, debits negative.
            $table->bigInteger('amount');
            $table->bigInteger('balance_after');
            // TU-10003 for top-ups, TR-… for sibling transfers.
            $table->string('reference', 32)->nullable()->unique();
            $table->string('method', 16)->nullable();
            $table->string('item', 64)->nullable();
            $table->string('note')->nullable();
            $table->foreignId('related_entry_id')->nullable()->constrained('ledger_entries')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent()->index();

            $table->index(['student_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ledger_entries');
    }
};
