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
        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->string('room_number')->unique();

            $table->foreignId('room_type_id')
                ->constrained('room_types')
                ->cascadeOnUpdate()
                ->restrictOnDelete();

            $table->foreignId('floor_id')
                ->constrained('floors')
                ->cascadeOnUpdate()
                ->restrictOnDelete();

            $table->enum('status', [
                'available',
                'occupied',
                'cleaning',
                'maintenance',
                'out_of_order'
                ])->default('available');

            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rooms');
    }
};
