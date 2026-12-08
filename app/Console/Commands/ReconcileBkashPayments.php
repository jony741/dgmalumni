<?php

namespace App\Console\Commands;

use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('bkash:reconcile {--min-age=5 : Only check payments older than this many minutes}')]
#[Description('Settle unfinished bKash payments (e.g. customer closed the browser after paying)')]
class ReconcileBkashPayments extends Command
{
    public function handle(PaymentService $payments): int
    {
        $pending = Payment::where('status', PaymentStatus::Initiated)
            ->where('created_at', '<=', now()->subMinutes((int) $this->option('min-age')))
            ->orderBy('id')
            ->get();

        if ($pending->isEmpty()) {
            $this->info('No unfinished payments.');

            return self::SUCCESS;
        }

        foreach ($pending as $payment) {
            $result = $payments->reconcile($payment);
            $this->line(sprintf('%s  %s', $payment->invoice_number, $result->status === PaymentStatus::Initiated ? 'still waiting' : 'now '.$result->status->value));
        }

        return self::SUCCESS;
    }
}
