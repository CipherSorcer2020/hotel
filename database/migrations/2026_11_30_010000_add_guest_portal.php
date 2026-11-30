<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add guest accounts and the requests they can send to the front desk.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->enum('role', [
                'admin',
                'manager',
                'receptionist',
                'housekeeper',
                'maintenance',
                'guest',
            ])->default('receptionist')->change();

            $table->foreignId('guest_id')
                ->nullable()
                ->unique()
                ->constrained('guests')
                ->nullOnDelete();
        });

        Schema::create('guest_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('guest_id')
                ->constrained('guests')
                ->cascadeOnDelete();

            $table->foreignId('reservation_id')
                ->nullable()
                ->constrained('reservations')
                ->nullOnDelete();

            $table->foreignId('room_id')
                ->nullable()
                ->constrained('rooms')
                ->nullOnDelete();

            $table->enum('category', [
                'housekeeping',
                'maintenance',
                'front_desk',
            ]);

            $table->string('title');
            $table->text('description');

            $table->enum('priority', [
                'low',
                'normal',
                'high',
                'urgent',
            ])->default('normal');

            $table->enum('status', [
                'open',
                'in_progress',
                'resolved',
                'cancelled',
            ])->default('open');

            $table->foreignId('assigned_to')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->text('staff_notes')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['guest_id', 'status']);
            $table->index(['reservation_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('guest_requests');

        DB::table('users')->where('role', 'guest')->update(['role' => 'receptionist']);

        Schema::table('users', function (Blueprint $table): void {
            $table->dropForeign(['guest_id']);
            $table->dropUnique(['guest_id']);
            $table->dropColumn('guest_id');

            $table->enum('role', [
                'admin',
                'manager',
                'receptionist',
                'housekeeper',
                'maintenance',
            ])->default('receptionist')->change();
        });
    }
};
