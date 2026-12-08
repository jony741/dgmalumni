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

class PaymentsRelationManager extends RelationManager
{
    protected static string $relationship = 'payments';

    protected static ?string $title = 'Payments';

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Date')->dateTime('d M Y, h:i A'),
                TextColumn::make('method')->label('Method')->badge(),
                TextColumn::make('status')->label('Status')->badge(),
                TextColumn::make('amount')->label('Amount')->formatStateUsing(fn ($state) => '৳'.number_format((float) $state)),
                TextColumn::make('reference')->label('TrxID / receipt')
                    ->state(fn (Payment $p) => $p->trx_id ?? $p->receipt_no)->placeholder('—')->copyable(),
                TextColumn::make('collector.name')->label('Collected by')->placeholder('—'),
                TextColumn::make('recordedBy.name')->label('Recorded by')->placeholder('—'),
                TextColumn::make('failure_reason')->label('Note')
                    ->state(fn (Payment $p) => $p->note ?? $p->failure_reason)->placeholder('—')->limit(40),
            ])
            ->recordActions([
                Action::make('undo')
                    ->label('Undo')
                    ->icon(Heroicon::OutlinedArrowUturnLeft)
                    ->color('danger')
                    ->visible(fn (Payment $record) => $record->isOffline() && $record->isCompleted())
                    ->requiresConfirmation()
                    ->modalHeading('Undo this offline payment?')
                    ->modalDescription('Use this only if the payment was recorded by mistake. The registration becomes unpaid.')
                    ->action(function (Payment $record) {
                        app(OfflinePaymentService::class)->undo($record);
                        Notification::make()->title('Payment removed')->success()->send();
                        $this->redirect(RegistrationResource::getUrl('view', ['record' => $this->getOwnerRecord()]));
                    }),
            ]);
    }
}
