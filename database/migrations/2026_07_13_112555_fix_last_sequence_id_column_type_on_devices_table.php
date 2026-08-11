<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            Schema::table('devices', function (Blueprint $table) {
                $table->dropConstrainedForeignId('last_sequence_id');
            });
            Schema::table('devices', function (Blueprint $table) {
                $table->foreignId('last_sequence_id')->nullable()->after('last_content_type')->constrained('content_sequences')->nullOnDelete();
            });
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            $table->dropConstrainedForeignId('last_sequence_id');
        });
    }
};
