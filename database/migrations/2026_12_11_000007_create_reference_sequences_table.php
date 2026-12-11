<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Gap-free counters for receipt numbers: TU-10001 (top-ups), TR-10001 (transfers).
        Schema::create('reference_sequences', function (Blueprint $table) {
            $table->string('prefix', 8)->primary();
            $table->unsignedBigInteger('next_value');
        });

        DB::table('reference_sequences')->insert([
            ['prefix' => 'TU', 'next_value' => 10001],
            ['prefix' => 'TR', 'next_value' => 10001],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('reference_sequences');
    }
};
