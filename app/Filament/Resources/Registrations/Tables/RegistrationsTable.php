<?php

namespace App\Filament\Resources\Registrations\Tables;

use App\Enums\PaymentMethod;
use App\Enums\RegistrationPaymentStatus;
use App\Enums\RegistrationSource;
use App\Exports\RegistrationsCsv;
use App\Filament\Resources\Registrations\RegistrationActions;
use App\Filament\Resources\Registrations\RegistrationResource;
use App\Models\Registration;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\Summarizers\Count;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class RegistrationsTable
{
    /**
     * Placeholder avatar with the person's first letter, for rows without a photo.
     */
    public static function initialAvatar(?string $name): string
    {
        $letter = e(mb_substr(trim((string) $name), 0, 1) ?: '?');
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 40 40"><rect width="40" height="40" fill="#0d3b2e"/>'
            .'<text x="20" y="26.5" text-anchor="middle" font-family="sans-serif" font-size="18" fill="#f6dc96">'.$letter.'</text></svg>';

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }

    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['collector', 'paidPayment']))
            ->defaultSort('registered_at', 'desc')
            ->striped()
            ->columns([
                ImageColumn::make('photo_path')->label('Photo')->disk('public')->visibility('public')
                    ->circular()->imageSize(44)
                    ->defaultImageUrl(fn (Registration $r) => self::initialAvatar($r->name)),
                TextColumn::make('reg_no')->label('Reg. no.')->searchable()->sortable()->toggleable(),
                TextColumn::make('name')->label('Name')->searchable()->sortable()->weight('medium')
                    ->description(fn (Registration $r) => $r->father_name ? 'Father: '.$r->father_name : null)
                    ->summarize(Count::make()->label('Registrations')),
                TextColumn::make('father_name')->label("Father's name")->searchable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('phone')->label('Mobile')->searchable()->copyable()->placeholder('—'),
                TextColumn::make('last_class')->label('Class')->sortable(),
                TextColumn::make('batch')->label('Batch')->sortable(),
                TextColumn::make('source')->label('Source')->badge(),
                TextColumn::make('payment_status')->label('Fee')->badge()
                    ->summarize(Count::make()->label('Paid')->query(fn ($query) => $query->where('payment_status', RegistrationPaymentStatus::Paid->value))),
                TextColumn::make('paidPayment.method')->label('Method')->badge()->placeholder('—')->toggleable(),
                TextColumn::make('paidPayment.trx_id')->label('TrxID / receipt')
                    ->state(fn (Registration $r) => $r->paidPayment?->trx_id ?? $r->paidPayment?->receipt_no)
                    ->searchable(query: fn (Builder $query, string $search) => $query->whereHas('payments', fn ($q) => $q
                        ->where('trx_id', 'like', "%{$search}%")->orWhere('receipt_no', 'like', "%{$search}%")))
                    ->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('collector.name')->label('Collected by')->placeholder('—')->toggleable(),
                TextColumn::make('registered_at')->label('Registered')->date('d M Y')->sortable(),
                TextColumn::make('form_no')->label('Form no.')->searchable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('profession')->label('Profession')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('location')->label('Location')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('source')->label('Source')->options(RegistrationSource::class),
                SelectFilter::make('payment_status')->label('Fee')->options(RegistrationPaymentStatus::class),
                SelectFilter::make('batch')->label('Batch')->multiple()->searchable()
                    ->options(fn () => Registration::query()->distinct()->orderByDesc('batch')->pluck('batch', 'batch')->all()),
                SelectFilter::make('last_class')->label('Class')->multiple()
                    ->options(array_combine(Registration::CLASSES, Registration::CLASSES)),
                SelectFilter::make('collector')->label('Collected by')->relationship('collector', 'name')->searchable()->preload(),
                SelectFilter::make('method')->label('Payment method')->options(PaymentMethod::class)
                    ->query(fn (Builder $query, array $data) => $query->when(
                        $data['value'] ?? null,
                        fn (Builder $q, $method) => $q->whereHas('paidPayment', fn ($p) => $p->where('method', $method)),
                    )),
                SelectFilter::make('location')->label('Location')
                    ->options(array_combine(Registration::LOCATIONS, Registration::LOCATIONS)),
                Filter::make('registered_at')->label('Registration date')
                    ->schema([
                        DatePicker::make('from')->label('Registered from'),
                        DatePicker::make('until')->label('Registered until'),
                    ])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['from'] ?? null, fn (Builder $q, $d) => $q->whereDate('registered_at', '>=', $d))
                        ->when($data['until'] ?? null, fn (Builder $q, $d) => $q->whereDate('registered_at', '<=', $d)))
                    ->indicateUsing(fn (array $data) => array_filter([
                        ($data['from'] ?? null) ? 'From '.$data['from'] : null,
                        ($data['until'] ?? null) ? 'Until '.$data['until'] : null,
                    ])),
                TrashedFilter::make(),
            ])
            ->filtersFormColumns(3)
            ->groups([
                Group::make('batch')->label('Batch')->orderQueryUsing(fn (Builder $q, string $direction) => $q->orderBy('batch', 'desc')),
                Group::make('last_class')->label('Class'),
                Group::make('source')->label('Source'),
                Group::make('payment_status')->label('Fee'),
                Group::make('collector.name')->label('Collected by'),
            ])
            ->recordUrl(fn (Registration $record) => RegistrationResource::getUrl('view', ['record' => $record]))
            ->recordActions([
                ActionGroup::make([
                    ViewAction::make(),
                    EditAction::make(),
                    RegistrationActions::recordPayment(),
                    RegistrationActions::whatsapp(),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('exportSelected')
                        ->label('Export selected (CSV)')
                        ->icon(Heroicon::OutlinedArrowDownTray)
                        ->action(fn (Collection $records) => RegistrationsCsv::download($records)),
                    DeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }
}
