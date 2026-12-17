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
        Schema::create('watch_rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('movie_id')->constrained('movies')->cascadeOnDelete();
            $table->foreignId('host_id')->constrained('users')->cascadeOnDelete();
            $table->string('code', 20)->unique();
            $table->string('name')->nullable();
            $table->string('kind')->default('party')->index();
            $table->string('status')->default('waiting')->index();
            $table->boolean('is_playing')->default(false);
            $table->decimal('position_seconds', 10, 3)->default(0);
            $table->timestamp('state_updated_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('watch_rooms');
    }
};
