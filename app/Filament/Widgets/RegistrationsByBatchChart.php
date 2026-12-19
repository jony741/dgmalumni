<?php

namespace App\Filament\Widgets;

use App\Enums\RegistrationPaymentStatus;
use App\Models\Registration;
use Filament\Widgets\ChartWidget;

class RegistrationsByBatchChart extends ChartWidget
{
    protected static ?int $sort = 2;

    public function getHeading(): ?string
    {
        return __('Registrations by batch');
    }

    public function getDescription(): ?string
    {
        return __('Paid and unpaid per pass year');
    }

    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '320px';

    protected ?string $pollingInterval = null;

    protected function getData(): array
    {
        $rows = Registration::query()->notAbandoned()
            ->selectRaw('batch, payment_status, COUNT(*) as total')
            ->groupBy('batch', 'payment_status')
            ->orderBy('batch')
            ->get();

        $batches = $rows->pluck('batch')->unique()->values();
        $series = fn (RegistrationPaymentStatus $status) => $batches
            ->map(fn ($batch) => (int) $rows->first(fn ($r) => $r->batch === $batch && $r->payment_status === $status)?->total)
            ->all();

        return [
            'datasets' => [
                ['label' => __('Paid'), 'data' => $series(RegistrationPaymentStatus::Paid), 'backgroundColor' => '#0f766e', 'stack' => 'fee'],
                ['label' => __('Unpaid'), 'data' => $series(RegistrationPaymentStatus::Unpaid), 'backgroundColor' => '#d9ad55', 'stack' => 'fee'],
            ],
            'labels' => $batches->all(),
        ];
    }

    protected function getOptions(): array
    {
        return [
            'scales' => [
                'x' => ['stacked' => true],
                'y' => ['stacked' => true, 'ticks' => ['precision' => 0]],
            ],
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
