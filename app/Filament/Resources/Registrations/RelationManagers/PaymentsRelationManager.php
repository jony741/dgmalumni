<?php

namespace App\Filament\Resources\Registrations\RelationManagers;

use App\Filament\Resources\Registrations\RegistrationResource;
use App\Models\Payment;
use App\Services\OfflinePaymentService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class PaymentsRelationManager extends RelationManager
{
    protected static string $relationship = 'payments';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('Payments');
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->label(__('Date'))->dateTime('d M Y, h:i A'),
                TextColumn::make('method')->label(__('Method'))->badge(),
                TextColumn::make('status')->label(__('Status'))->badge(),
                TextColumn::make('amount')->label(__('Amount'))->formatStateUsing(fn ($state) => '৳'.number_format((float) $state)),
                TextColumn::make('reference')->label(__('TrxID / receipt'))
                    ->state(fn (Payment $p) => $p->trx_id ?? $p->receipt_no)->placeholder('—')->copyable(),
                TextColumn::make('collector.name')->label(__('Collected by'))->placeholder('—'),
                TextColumn::make('recordedBy.name')->label(__('Recorded by'))->placeholder('—'),
                TextColumn::make('failure_reason')->label(__('Note'))
                    ->state(fn (Payment $p) => $p->note ?? $p->failure_reason)->placeholder('—')->limit(40),
            ])
            ->recordActions([
                Action::make('undo')
                    ->label(__('Undo'))
                    ->icon(Heroicon::OutlinedArrowUturnLeft)
                    ->color('danger')
                    ->authorize('delete')
                    ->visible(fn (Payment $record) => $record->isOffline() && $record->isCompleted())
                    ->requiresConfirmation()
                    ->modalHeading(__('Undo this offline payment?'))
                    ->modalDescription(__('Use this only if the payment was recorded by mistake. The registration becomes unpaid.'))
                    ->action(function (Payment $record) {
                        app(OfflinePaymentService::class)->undo($record);
                        Notification::make()->title(__('Payment removed'))->success()->send();
                        $this->redirect(RegistrationResource::getUrl('view', ['record' => $this->getOwnerRecord()]));
                    }),
            ]);
    }
}
