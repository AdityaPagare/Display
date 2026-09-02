<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            $table->string('sharepoint_drive_id')->nullable();
            $table->string('sharepoint_item_id')->nullable();
            $table->string('sharepoint_site_id')->nullable();
            $table->string('sharepoint_file_name')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            $table->dropColumn([
                'sharepoint_drive_id',
                'sharepoint_item_id',
                'sharepoint_site_id',
                'sharepoint_file_name',
            ]);
        });
    }
};
