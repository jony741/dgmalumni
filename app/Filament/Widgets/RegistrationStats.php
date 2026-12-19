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

    private static function paidUnpaid(int $paid, int $unpaid): string
    {
        return __(':paid paid · :unpaid unpaid', ['paid' => number_format($paid), 'unpaid' => number_format($unpaid)]);
    }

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
            Stat::make(__('Total registrations'), number_format($total))
                ->description(self::paidUnpaid($paid, $total - $paid))
                ->color('primary'),
            Stat::make(__('Online'), number_format($count(RegistrationSource::Online)))
                ->description(self::paidUnpaid($count(RegistrationSource::Online, RegistrationPaymentStatus::Paid), $count(RegistrationSource::Online, RegistrationPaymentStatus::Unpaid)))
                ->color('info'),
            Stat::make(__('Offline (paper)'), number_format($count(RegistrationSource::Offline)))
                ->description(self::paidUnpaid($count(RegistrationSource::Offline, RegistrationPaymentStatus::Paid), $count(RegistrationSource::Offline, RegistrationPaymentStatus::Unpaid)))
                ->color('gray'),
            Stat::make(__('Collected'), '৳'.number_format($online + $offline))
                ->description(__('bKash ৳:online · offline ৳:offline', ['online' => number_format($online), 'offline' => number_format($offline)]))
                ->color('success'),
        ];
    }
}
