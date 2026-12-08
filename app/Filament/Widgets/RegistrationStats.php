<?php

namespace App\Filament\Widgets;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\RegistrationPaymentStatus;
use App\Enums\RegistrationSource;
use App\Models\Payment;
use App\Models\Registration;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class RegistrationStats extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $pollingInterval = null;

    protected int|array|null $columns = 4;

    /**
     * @return array<int, Stat>
     */
    protected function getStats(): array
    {
        $counts = Registration::query()
            ->selectRaw('source, payment_status, COUNT(*) as total')
            ->groupBy('source', 'payment_status')
            ->get();

        $count = fn (?RegistrationSource $source = null, ?RegistrationPaymentStatus $status = null) => (int) $counts
            ->filter(fn ($row) => ($source === null || $row->source === $source) && ($status === null || $row->payment_status === $status))
            ->sum('total');

        $completed = Payment::query()->where('status', PaymentStatus::Completed);
        $online = (float) (clone $completed)->where('method', PaymentMethod::BkashGateway)->sum('amount');
        $offline = (float) (clone $completed)->where('method', '!=', PaymentMethod::BkashGateway)->sum('amount');

        $total = $count();
        $paid = $count(status: RegistrationPaymentStatus::Paid);

        return [
            Stat::make('Total registrations', number_format($total))
                ->description(number_format($paid).' paid · '.number_format($total - $paid).' unpaid')
                ->color('primary'),
            Stat::make('Online', number_format($count(RegistrationSource::Online)))
                ->description(number_format($count(RegistrationSource::Online, RegistrationPaymentStatus::Paid)).' paid · '
                    .number_format($count(RegistrationSource::Online, RegistrationPaymentStatus::Unpaid)).' unpaid')
                ->color('info'),
            Stat::make('Offline (paper)', number_format($count(RegistrationSource::Offline)))
                ->description(number_format($count(RegistrationSource::Offline, RegistrationPaymentStatus::Paid)).' paid · '
                    .number_format($count(RegistrationSource::Offline, RegistrationPaymentStatus::Unpaid)).' unpaid')
                ->color('gray'),
            Stat::make('Collected', '৳'.number_format($online + $offline))
                ->description('bKash ৳'.number_format($online).' · offline ৳'.number_format($offline))
                ->color('success'),
        ];
    }
}
