<?php

namespace Database\Factories;

use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Models\Registration;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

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
            'registration_id' => Registration::factory(),
            'invoice_number' => 'DGM-'.Str::ulid(),
            'amount' => 500,
            'currency' => 'BDT',
            'status' => PaymentStatus::Initiated,
            'bkash_payment_id' => 'DCPAY1011'.Str::random(20),
        ];
    }
}
