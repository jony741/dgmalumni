<?php

namespace App\Filament\Resources\AbandonedRegistrations\Tables;

use App\Filament\Resources\Registrations\RegistrationActions;
use App\Filament\Resources\Registrations\RegistrationResource;
use App\Filament\Resources\Registrations\Tables\RegistrationsTable;
use App\Models\Registration;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class AbandonedRegistrationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('latestPayment')->withCount('payments'))
            ->defaultSort('registered_at', 'desc')
            ->striped()
            ->emptyStateHeading(__('No abandoned registrations'))
            ->emptyStateDescription(__('Everyone who registered online has paid.'))
            ->columns([
                ImageColumn::make('photo_path')->label(__('Photo'))->disk('public')->visibility('public')
                    ->circular()->imageSize(44)
                    ->defaultImageUrl(fn (Registration $r) => RegistrationsTable::initialAvatar($r->name)),
                TextColumn::make('reg_no')->label(__('Reg. no.'))->searchable()->sortable(),
                TextColumn::make('name')->label(__('Name'))->searchable()->sortable()->weight('medium')
                    ->description(fn (Registration $r) => $r->father_name ? __('Father: :name', ['name' => $r->father_name]) : null),
                TextColumn::make('phone')->label(__('Mobile'))->searchable()->copyable(),
                TextColumn::make('last_class')->label(__('Class'))->sortable(),
                TextColumn::make('batch')->label(__('Batch'))->sortable(),
                TextColumn::make('payments_count')->label(__('Payment attempts'))->alignCenter()->sortable(),
                TextColumn::make('latestPayment.status')->label(__('Last attempt'))->badge()
                    ->placeholder(__('Never tried')),
                TextColumn::make('registered_at')->label(__('Registered'))->dateTime('d M Y, h:i A')->sortable()
                    ->description(fn (Registration $r) => $r->registered_at?->diffForHumans()),
            ])
            ->filters([
                SelectFilter::make('batch')->label(__('Batch'))->multiple()->searchable()
                    ->options(fn () => Registration::query()->abandoned()->distinct()->orderByDesc('batch')->pluck('batch', 'batch')->all()),
                SelectFilter::make('last_class')->label(__('Class'))->multiple()
                    ->options(array_combine(Registration::CLASSES, Registration::CLASSES)),
                TrashedFilter::make(),
            ])
            ->recordUrl(fn (Registration $record) => RegistrationResource::getUrl('view', ['record' => $record]))
            ->recordActions([
                ActionGroup::make([
                    Action::make('view')->label(__('View'))->icon(Heroicon::OutlinedEye)
                        ->url(fn (Registration $record) => RegistrationResource::getUrl('view', ['record' => $record])),
                    RegistrationActions::whatsappPayLink(),
                    RegistrationActions::recordPayment(),
                    DeleteAction::make()
                        ->before(function (Registration $record, DeleteAction $action) {
                            if ($record->hasPaymentInProgress()) {
                                Notification::make()->title(__('A bKash payment is in progress. Try again in 30 minutes.'))->warning()->send();
                                $action->halt();
                            }
                        })
                        ->disabled(fn (Registration $record) => $record->hasPaymentInProgress())
                        ->tooltip(fn (Registration $record) => $record->hasPaymentInProgress()
                            ? __('A bKash payment is in progress. Try again in 30 minutes.') : null),
                    RestoreAction::make(),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('delete')
                        ->label(__('Delete selected'))
                        ->icon(Heroicon::OutlinedTrash)
                        ->color('danger')
                        ->authorize('deleteAny', Registration::class)
                        ->requiresConfirmation()
                        ->modalDescription(__('They go to the deleted list and can be restored. If someone registers again with the same mobile number, their entry is brought back.'))
                        ->action(function (Collection $records) {
                            $records = $records->reject(fn (Registration $r) => $r->trashed());
                            $busy = $records->filter(fn (Registration $r) => $r->hasPaymentInProgress());
                            $records->diff($busy)->each(fn (Registration $r) => $r->delete());

                            Notification::make()
                                ->title(__(':count deleted', ['count' => $records->count() - $busy->count()]))
                                ->body($busy->isEmpty() ? null : __(':count skipped: a bKash payment is in progress. Try again in 30 minutes.', ['count' => $busy->count()]))
                                ->color($busy->isEmpty() ? 'success' : 'warning')
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }
}
