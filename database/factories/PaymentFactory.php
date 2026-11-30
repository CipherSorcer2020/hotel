<?php

namespace Database\Factories;

use App\Models\Payment;
use App\Models\Reservations;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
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
            'invoice_id' => null,
            'amount' => 100,
            'method' => 'card',
            'status' => 'completed',
            'transaction_reference' => 'TXN-'.fake()->unique()->numerify('#####'),
            'received_by' => null,
            'paid_at' => now(),
            'notes' => null,
        ];
    }
}
