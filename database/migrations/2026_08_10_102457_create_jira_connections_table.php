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
        Schema::create('jira_connections', function (Blueprint $table) {
          $table->id();
            $table->text('access_token');
            $table->text('refresh_token')->nullable();
            $table->string('cloud_id')->nullable();
            $table->string('site_url')->nullable();
            $table->string('site_name')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('jira_connections');
    }
};
