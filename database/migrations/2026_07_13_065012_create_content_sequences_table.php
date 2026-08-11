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
        Schema::create('content_sequences', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable(); // optional label, e.g. "Lobby Rotation"
            $table->integer('slide_duration_seconds')->default(8);
            $table->timestamps();
        });

        Schema::create('content_sequence_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('content_sequence_id')->constrained()->cascadeOnDelete();
            $table->string('filename');
            $table->string('type')->default('image'); // image or video, in case you mix later
            $table->integer('order');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('content_sequence_items');
        Schema::dropIfExists('content_sequences');
    }
};
