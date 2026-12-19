<?php

namespace App\Filament\Widgets;

use App\Enums\PaymentStatus;
use App\Enums\RegistrationPaymentStatus;
use App\Models\Collector;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class CollectorSummary extends TableWidget
{
    protected static ?int $sort = 4;

    protected function getTableHeading(): ?string
    {
        return __('Collections by collector');
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => Collector::query()
                ->withCount([
                    'registrations',
                    'registrations as paid_registrations_count' => fn ($q) => $q->where('payment_status', RegistrationPaymentStatus::Paid->value),
                ])
                ->withSum(['payments as collected_sum' => fn ($q) => $q->where('status', PaymentStatus::Completed->value)], 'amount'))
            ->defaultSort('collected_sum', 'desc')
            ->paginated([5, 10, 25])
            ->defaultPaginationPageOption(5)
            ->columns([
                TextColumn::make('name')->label(__('Collector')),
                TextColumn::make('registrations_count')->label(__('Registrations'))->alignEnd()->sortable(),
                TextColumn::make('paid_registrations_count')->label(__('Paid'))->alignEnd()->sortable(),
                TextColumn::make('collected_sum')->label(__('Collected'))->alignEnd()->sortable()
                    ->formatStateUsing(fn ($state) => '৳'.number_format((float) $state)),
            ]);
    }
}
