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
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
             $table->foreignId('reservation_id')
                ->constrained('reservations')
                ->restrictOnDelete();

            $table->string('invoice_number')->unique();

            $table->date('issued_at');

            $table->enum('status', [
                'draft',
                'issued',
                'paid',
                'partially_paid',
                'cancelled',
            ])->default('draft');

            $table->decimal('subtotal', 10, 2)->default(0);

            $table->decimal('tax', 10, 2)->default(0);

            $table->decimal('discount', 10, 2)->default(0);

            $table->decimal('total', 10, 2)->default(0);

            $table->decimal('amount_paid', 10, 2)->default(0);

            $table->decimal('amount_due', 10, 2)->default(0);

            $table->timestamps();

            $table->unique('reservation_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
