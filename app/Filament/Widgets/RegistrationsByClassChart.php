<?php

namespace App\Filament\Widgets;

use App\Models\Registration;
use Filament\Widgets\ChartWidget;

class RegistrationsByClassChart extends ChartWidget
{
    protected static ?int $sort = 3;

    public function getHeading(): ?string
    {
        return __('By last class');
    }

    protected ?string $maxHeight = '260px';

    protected ?string $pollingInterval = null;

    protected function getData(): array
    {
        $counts = Registration::query()->notAbandoned()->selectRaw('last_class, COUNT(*) as total')->groupBy('last_class')->pluck('total', 'last_class');
        $labels = array_values(array_filter(Registration::CLASSES, fn ($c) => isset($counts[$c])));

        return [
            'datasets' => [[
                'data' => array_map(fn ($c) => (int) $counts[$c], $labels),
                'backgroundColor' => ['#0f766e', '#d9ad55', '#145240', '#94a3b8'],
            ]],
            'labels' => $labels,
        ];
    }

    protected function getOptions(): array
    {
        return ['scales' => ['x' => ['display' => false], 'y' => ['display' => false]]];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }
}
