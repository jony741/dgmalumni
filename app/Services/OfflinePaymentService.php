<?php

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\RegistrationPaymentStatus;
use App\Models\Payment;
use App\Models\Registration;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use LogicException;

/**
 * Fees collected by hand (cash, personal bKash, Nagad …), recorded by an admin.
 * They live in the same payments table as online bKash payments.
 */
class OfflinePaymentService
{
    public function record(
        Registration $registration,
        PaymentMethod $method,
        ?int $collectorId,
        CarbonInterface $paidAt,
        ?string $receiptNo = null,
        ?string $note = null,
        ?int $recordedById = null,
    ): Payment {
        if (! $method->isOffline()) {
            throw new InvalidArgumentException('Online bKash payments are recorded by the gateway, not by hand.');
        }

        return DB::transaction(function () use ($registration, $method, $collectorId, $paidAt, $receiptNo, $note, $recordedById) {
            $locked = Registration::whereKey($registration->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->isPaid()) {
                throw new LogicException('This registration is already paid.');
            }

            $payment = $locked->payments()->create([
                'invoice_number' => 'OFF-'.Str::ulid(),
                'amount' => (float) config('bkash.fee'),
                'currency' => 'BDT',
                'method' => $method,
                'status' => PaymentStatus::Completed,
                'collector_id' => $collectorId,
                'recorded_by_id' => $recordedById,
                'receipt_no' => $receiptNo ?: null,
                'note' => $note ?: null,
                'paid_at' => $paidAt,
            ]);

            $locked->forceFill([
                'payment_status' => RegistrationPaymentStatus::Paid,
                'paid_at' => $paidAt,
            ])->save();

            $registration->setRawAttributes($locked->getAttributes(), true);

            return $payment;
        });
    }

    /**
     * Undo a payment recorded by mistake. Online bKash payments can never be undone here.
     */
    public function undo(Payment $payment): void
    {
        if (! $payment->isOffline()) {
            throw new LogicException('Online bKash payments cannot be undone.');
        }

        DB::transaction(function () use ($payment) {
            $registration = Registration::whereKey($payment->registration_id)->lockForUpdate()->firstOrFail();
            $payment->delete();

            $stillPaid = $registration->payments()->where('status', PaymentStatus::Completed)->oldest('paid_at')->first();

            $registration->forceFill([
                'payment_status' => $stillPaid ? RegistrationPaymentStatus::Paid : RegistrationPaymentStatus::Unpaid,
                'paid_at' => $stillPaid?->paid_at,
            ])->save();
        });
    }
}
