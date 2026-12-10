<?php

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Enums\RegistrationPaymentStatus;
use App\Models\ActivityLog;
use App\Models\Payment;
use App\Models\Registration;
use App\Services\Bkash\BkashClient;
use App\Services\Bkash\BkashException;
use App\Services\Bkash\BkashTimeoutException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use LogicException;
use Throwable;

/**
 * Registration fee payments via bKash.
 *
 * Golden rule: a payment is only marked paid from a server-side Execute/Query
 * response that says "Completed" AND matches our amount, invoice and paymentId.
 * Nothing the browser sends (e.g. status=success on the callback) is trusted.
 */
class PaymentService
{
    public function __construct(private readonly BkashClient $bkash) {}

    public function fee(): float
    {
        return (float) config('bkash.fee');
    }

    /**
     * Create a bKash payment for the registration and return the bKash checkout URL.
     *
     * @throws BkashException
     */
    public function start(Registration $registration): string
    {
        if ($registration->isPaid()) {
            throw new LogicException('Registration is already paid.');
        }

        $payment = $registration->payments()->create([
            'invoice_number' => 'DGM-'.Str::ulid(),
            'amount' => $this->fee(),
            'currency' => config('bkash.currency'),
            'status' => PaymentStatus::Initiated,
        ]);

        try {
            $response = $this->bkash->createPayment($payment, $registration->phone, route('payment.callback'));
        } catch (Throwable $e) {
            $payment->update(['status' => PaymentStatus::Failed, 'failure_reason' => Str::limit('create: '.$e->getMessage(), 250)]);

            throw $e;
        }

        $paymentId = $response['paymentId'] ?? $response['paymentID'] ?? null;
        $url = $response['bkashURL'] ?? $response['bKashURL'] ?? null;

        if (! is_string($paymentId) || $paymentId === '' || ! is_string($url) || ! $this->isBkashUrl($url)) {
            $payment->update(['status' => PaymentStatus::Failed, 'failure_reason' => 'create: unexpected response']);

            throw new BkashException('bKash create payment returned an unexpected response.');
        }

        $payment->update(['bkash_payment_id' => $paymentId]);

        return $url;
    }

    /**
     * Handle the customer returning from bKash. Safe to call any number of times.
     */
    public function handleCallback(Payment $payment, string $status): Payment
    {
        return $this->withLock($payment, function (Payment $payment) use ($status) {
            if ($status === 'success') {
                try {
                    return $this->apply($payment, $this->bkash->executePayment($payment));
                } catch (BkashTimeoutException) {
                    // No answer within 30 s: outcome unknown. Query; if still unfinished, reconcile later.
                    return $this->settleFromQuery($payment, closeIfUnfinished: false);
                } catch (BkashException $e) {
                    // bKash rejected the execute. Confirm with Query; if not completed, the customer must start again.
                    return $this->settleFromQuery($payment, closeIfUnfinished: true, reason: 'execute: '.$e->getMessage());
                }
            }

            // Cancel / failure: still confirm with bKash, in case the money did move.
            return $this->settleFromQuery(
                $payment,
                closeIfUnfinished: true,
                closeAs: $status === 'cancel' ? PaymentStatus::Cancelled : PaymentStatus::Failed,
                reason: 'callback: '.$status,
            );
        });
    }

    /**
     * Settle a payment that never came back through the callback (e.g. browser closed).
     */
    public function reconcile(Payment $payment): Payment
    {
        return $this->withLock($payment, function (Payment $payment) {
            if ($payment->bkash_payment_id === null) {
                return $this->close($payment, PaymentStatus::Failed, 'create: no paymentId');
            }

            try {
                $query = $this->bkash->queryPayment($payment);
            } catch (BkashException) {
                return $payment; // try again on the next run
            }

            if (($query['transactionStatus'] ?? null) === 'Completed') {
                return $this->apply($payment, $query);
            }

            // Customer authorised on bKash but we never executed: finish it now.
            if (($query['transactionStatus'] ?? null) === 'Initiated' && ($query['verificationStatus'] ?? null) === 'Complete') {
                try {
                    return $this->apply($payment, $this->bkash->executePayment($payment));
                } catch (BkashException) {
                    return $payment;
                }
            }

            $expired = $payment->created_at->lt(now()->subMinutes((int) config('bkash.expire_after_minutes')));

            return $expired ? $this->close($payment, PaymentStatus::Failed, 'expired') : $payment;
        });
    }

    /**
     * Lock the payment row so callbacks and reconciliation can never process it twice.
     *
     * @param  callable(Payment): Payment  $callback
     */
    private function withLock(Payment $payment, callable $callback): Payment
    {
        return ActivityLog::asSystem('bKash', fn () => DB::transaction(function () use ($payment, $callback) {
            /** @var Payment $locked */
            $locked = Payment::whereKey($payment->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status !== PaymentStatus::Initiated) {
                return $locked; // already settled: idempotent
            }

            return $callback($locked);
        }));
    }

    private function settleFromQuery(
        Payment $payment,
        bool $closeIfUnfinished,
        PaymentStatus $closeAs = PaymentStatus::Failed,
        string $reason = 'execute failed',
    ): Payment {
        try {
            $query = $this->bkash->queryPayment($payment);
        } catch (BkashException) {
            // Can't confirm right now: leave it Initiated for bkash:reconcile.
            return $payment;
        }

        if (($query['transactionStatus'] ?? null) === 'Completed') {
            return $this->apply($payment, $query);
        }

        return $closeIfUnfinished ? $this->close($payment, $closeAs, $reason) : $payment;
    }

    /**
     * Verify a bKash Execute/Query response and mark the payment and registration paid.
     *
     * @param  array<string, mixed>  $response
     */
    private function apply(Payment $payment, array $response): Payment
    {
        $status = $response['transactionStatus'] ?? null;

        if ($status !== 'Completed') {
            return $this->close($payment, PaymentStatus::Failed, Str::limit('bKash status: '.($status ?? 'unknown'), 250));
        }

        $invoice = $response['merchantInvoiceNumber'] ?? $response['merchantInvoice'] ?? null;
        $mismatch = array_filter([
            'paymentId' => ($response['paymentId'] ?? $response['paymentID'] ?? null) !== $payment->bkash_payment_id,
            'invoice' => $invoice !== $payment->invoice_number,
            'amount' => ! is_numeric($response['amount'] ?? null) || round((float) $response['amount'], 2) !== round((float) $payment->amount, 2),
            'trxID' => self::trxId($response) === null,
        ]);

        if ($mismatch !== []) {
            // bKash says Completed but the details don't match what we asked for: needs a human.
            Log::critical('bKash payment verification mismatch', [
                'payment' => $payment->public_id,
                'fields' => array_keys($mismatch),
                'trxID' => self::trxId($response),
            ]);

            return $this->close($payment, PaymentStatus::Failed, 'verification mismatch: '.implode(', ', array_keys($mismatch)));
        }

        $payment->update([
            'status' => PaymentStatus::Completed,
            'trx_id' => self::trxId($response),
            'customer_msisdn' => isset($response['customerMsisdn']) ? Str::limit((string) $response['customerMsisdn'], 20, '') : null,
            'paid_at' => now(),
            'failure_reason' => null,
        ]);

        $registration = Registration::whereKey($payment->registration_id)->lockForUpdate()->firstOrFail();

        if ($registration->isPaid()) {
            // Paid twice (e.g. two tabs). Money was taken, so record it and flag it.
            Log::warning('Registration paid more than once', ['registration' => $registration->public_id, 'trxID' => $payment->trx_id]);
            $payment->update(['failure_reason' => 'duplicate payment for an already-paid registration']);
        } else {
            $registration->forceFill([
                'payment_status' => RegistrationPaymentStatus::Paid,
                'paid_at' => $payment->paid_at,
            ])->save();
        }

        return $payment;
    }

    /**
     * The bKash transaction ID. Dynamic Charging sends "trxID"; bKash's newer APIs spell it "trxId".
     *
     * @param  array<string, mixed>  $response
     */
    private static function trxId(array $response): ?string
    {
        $trxId = $response['trxID'] ?? $response['trxId'] ?? null;

        return is_scalar($trxId) && (string) $trxId !== '' ? (string) $trxId : null;
    }

    private function close(Payment $payment, PaymentStatus $status, string $reason): Payment
    {
        $payment->update(['status' => $status, 'failure_reason' => Str::limit($reason, 250)]);

        return $payment;
    }

    private function isBkashUrl(string $url): bool
    {
        $parts = parse_url($url);

        if (($parts['scheme'] ?? null) !== 'https' || ! isset($parts['host'])) {
            return false;
        }

        foreach (config('bkash.checkout_hosts') as $allowed) {
            if ($parts['host'] === $allowed || str_ends_with($parts['host'], '.'.$allowed)) {
                return true;
            }
        }

        return false;
    }
}
