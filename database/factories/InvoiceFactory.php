<?php

namespace Database\Factories;

use App\Models\Invoice;
use App\Models\Reservations;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Invoice>
 */
class InvoiceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'reservation_id' => Reservations::factory(),
            'invoice_number' => 'INV-'.fake()->unique()->numerify('#####'),
            'issued_at' => today(),
            'status' => 'issued',
            'subtotal' => 250,
            'tax' => 20,
            'discount' => 0,
            'total' => 270,
            'amount_paid' => 0,
            'amount_due' => 270,
        ];
    }
}
