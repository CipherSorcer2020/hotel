<?php

namespace Database\Factories;

use App\Models\Invoice;
use App\Models\InvoiceItems;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InvoiceItems>
 */
class InvoiceItemsFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'invoice_id' => Invoice::factory(),
            'description' => fake()->words(3, true),
            'quantity' => 1,
            'unit_price' => 120,
            'subtotal' => 120,
            'tax' => 0,
            'total' => 120,
        ];
    }
}
