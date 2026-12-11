<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('parent_messages', function (Blueprint $table) {
            $table->foreignId('resent_from_id')->nullable()->after('sent_at')->constrained('parent_messages')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('parent_messages', function (Blueprint $table) {
            $table->dropConstrainedForeignId('resent_from_id');
        });
    }
};
