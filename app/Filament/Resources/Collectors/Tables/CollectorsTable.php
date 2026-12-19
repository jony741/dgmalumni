<?php

namespace App\Filament\Resources\Collectors\Tables;

use App\Enums\PaymentStatus;
use App\Enums\RegistrationPaymentStatus;
use App\Filament\Resources\Registrations\RegistrationResource;
use App\Models\Collector;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CollectorsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query
                ->withCount([
                    'registrations',
                    'registrations as paid_registrations_count' => fn ($q) => $q->where('payment_status', RegistrationPaymentStatus::Paid->value),
                ])
                ->withSum(['payments as collected_sum' => fn ($q) => $q->where('status', PaymentStatus::Completed->value)], 'amount'))
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->label(__('Collector'))->searchable()->sortable()->weight('medium')
                    ->description(fn (Collector $c) => $c->note),
                TextColumn::make('phone')->label(__('Mobile'))->copyable()->placeholder('—'),
                TextColumn::make('registrations_count')->label(__('Registrations'))->sortable()->alignEnd(),
                TextColumn::make('paid_registrations_count')->label(__('Paid'))->sortable()->alignEnd(),
                TextColumn::make('collected_sum')->label(__('Collected'))->sortable()->alignEnd()
                    ->formatStateUsing(fn ($state) => '৳'.number_format((float) $state))
                    ->summarize(Sum::make()->label(__('Total'))->formatStateUsing(fn ($state) => '৳'.number_format((float) $state))),
                IconColumn::make('is_active')->label(__('Active'))->boolean(),
            ])
            ->recordActions([
                Action::make('registrations')
                    ->label(__('Registrations'))
                    ->icon(Heroicon::OutlinedUserGroup)
                    ->url(fn (Collector $record) => RegistrationResource::getUrl('index', [
                        'filters' => ['collector' => ['value' => $record->id]],
                    ])),
                EditAction::make(),
            ]);
    }
}
