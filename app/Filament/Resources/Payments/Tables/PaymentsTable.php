<?php

namespace App\Filament\Resources\Payments\Tables;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Payment;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PaymentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['registration', 'collector', 'recordedBy']))
            ->defaultSort('created_at', 'desc')
            ->striped()
            ->columns([
                TextColumn::make('paid_at')->label(__('Paid at'))->dateTime('d M Y, h:i A')->sortable()->placeholder('—'),
                TextColumn::make('registration.name')->label(__('Name'))->searchable()
                    ->description(fn (Payment $p) => $p->registration?->reg_no),
                TextColumn::make('registration.batch')->label(__('Batch')),
                TextColumn::make('method')->label(__('Method'))->badge(),
                TextColumn::make('status')->label(__('Status'))->badge(),
                TextColumn::make('amount')->label(__('Amount'))->alignEnd()
                    ->formatStateUsing(fn ($state) => '৳'.number_format((float) $state))
                    ->summarize(Sum::make()->label(__('Total'))->formatStateUsing(fn ($state) => '৳'.number_format((float) $state))),
                TextColumn::make('reference')->label(__('TrxID / receipt'))
                    ->state(fn (Payment $p) => $p->trx_id ?? $p->receipt_no)->placeholder('—')
                    ->searchable(query: fn (Builder $q, string $s) => $q->where(fn ($w) => $w->where('trx_id', 'like', "%{$s}%")->orWhere('receipt_no', 'like', "%{$s}%"))),
                TextColumn::make('collector.name')->label(__('Collected by'))->placeholder('—'),
                TextColumn::make('recordedBy.name')->label(__('Recorded by'))->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')->label(__('Created'))->dateTime('d M Y, h:i A')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')->label(__('Status'))->options(PaymentStatus::class)->default(PaymentStatus::Completed->value),
                SelectFilter::make('method')->label(__('Method'))->options(PaymentMethod::class)->multiple(),
                SelectFilter::make('collector')->label(__('Collected by'))->relationship('collector', 'name')->searchable()->preload(),
                Filter::make('paid_at')->label(__('Paid date'))
                    ->schema([
                        DatePicker::make('from')->label(__('Paid from')),
                        DatePicker::make('until')->label(__('Paid until')),
                    ])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['from'] ?? null, fn (Builder $q, $d) => $q->whereDate('paid_at', '>=', $d))
                        ->when($data['until'] ?? null, fn (Builder $q, $d) => $q->whereDate('paid_at', '<=', $d))),
            ])
            ->recordActions([ViewAction::make()]);
    }
}
