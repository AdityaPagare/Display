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
            $table->string('device_id')->unique();
            $table->string('name')->nullable();
            $table->enum('status', ['pending', 'paired'])->default('pending');            
            $table->string('duid')->nullable();
            $table->string('mac_address')->nullable();
            $table->string('model')->nullable();
            $table->string('manufacturer')->nullable();
            $table->string('serial')->nullable();
            $table->string('firmware')->nullable();
            $table->string('resolution')->nullable();
            $table->string('platform')->nullable();
            $table->timestamp('paired_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            $table->dropColumn([
                'device_id','name','status','duid', 'mac_address', 'model', 'manufacturer',
                'serial', 'firmware', 'resolution', 'platform'
            ]);
        });
    }
};
