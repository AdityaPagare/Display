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
            $table->string('powerbi_report_id')->nullable();
            $table->string('powerbi_workspace_id')->nullable();
            $table->string('powerbi_report_name')->nullable();
            $table->text('powerbi_embed_url')->nullable();
        });
    }

    /**9
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            $table->dropColumn([
                'powerbi_report_id',
                'powerbi_workspace_id',
                'powerbi_report_name',
                'powerbi_embed_url',
            ]);
        });
    }
};
