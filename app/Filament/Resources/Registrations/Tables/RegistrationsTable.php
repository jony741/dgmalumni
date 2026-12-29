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
                ImageColumn::make('photo_path')->label(__('Photo'))->disk('public')->visibility('public')
                    ->circular()->imageSize(44)
                    ->defaultImageUrl(fn (Registration $r) => self::initialAvatar($r->name)),
                TextColumn::make('reg_no')->label(__('Reg. no.'))->searchable()->sortable()->toggleable(),
                TextColumn::make('name')->label(__('Name'))->searchable()->sortable()->weight('medium')
                    ->description(fn (Registration $r) => $r->father_name ? __('Father: :name', ['name' => $r->father_name]) : null)
                    ->summarize(Count::make()->label(__('Registrations'))),
                TextColumn::make('father_name')->label(__("Father's name"))->searchable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('mother_name')->label(__("Mother's name"))->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('gender')->label(__('Gender'))->placeholder('—')
                    ->formatStateUsing(fn (?string $state) => Registration::genderOptions()[$state] ?? $state)
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('blood_group')->label(__('Blood group'))->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('phone')->label(__('Mobile'))->searchable()->copyable()->placeholder('—'),
                TextColumn::make('last_class')->label(__('Class'))->sortable(),
                TextColumn::make('batch')->label(__('Batch'))->sortable(),
                TextColumn::make('source')->label(__('Source'))->badge(),
                TextColumn::make('payment_status')->label(__('Fee'))->badge()
                    ->summarize(Count::make()->label(__('Paid'))->query(fn ($query) => $query->where('payment_status', RegistrationPaymentStatus::Paid->value))),
                TextColumn::make('paidPayment.method')->label(__('Method'))->badge()->placeholder('—')->toggleable(),
                TextColumn::make('paidPayment.trx_id')->label(__('TrxID / receipt'))
                    ->state(fn (Registration $r) => $r->paidPayment?->trx_id ?? $r->paidPayment?->receipt_no)
                    ->searchable(query: fn (Builder $query, string $search) => $query->whereHas('payments', fn ($q) => $q
                        ->where('trx_id', 'like', "%{$search}%")->orWhere('receipt_no', 'like', "%{$search}%")))
                    ->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('collector.name')->label(__('Collected by'))->placeholder('—')->toggleable(),
                TextColumn::make('registered_at')->label(__('Registered'))->date('d M Y')->sortable(),
                TextColumn::make('form_no')->label(__('Form no.'))->searchable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('profession')->label(__('Profession'))->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('organization_name')->label(__('Organization name'))->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('organization_address')->label(__('Organization address'))->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('location')->label(__('Location'))->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('source')->label(__('Source'))->options(RegistrationSource::class),
                SelectFilter::make('payment_status')->label(__('Fee'))->options(RegistrationPaymentStatus::class),
                SelectFilter::make('batch')->label(__('Batch'))->multiple()->searchable()
                    ->options(fn () => Registration::query()->distinct()->orderByDesc('batch')->pluck('batch', 'batch')->all()),
                SelectFilter::make('last_class')->label(__('Class'))->multiple()
                    ->options(array_combine(Registration::CLASSES, Registration::CLASSES)),
                SelectFilter::make('collector')->label(__('Collected by'))->relationship('collector', 'name')->searchable()->preload(),
                SelectFilter::make('method')->label(__('Payment method'))->options(PaymentMethod::class)
                    ->query(fn (Builder $query, array $data) => $query->when(
                        $data['value'] ?? null,
                        fn (Builder $q, $method) => $q->whereHas('paidPayment', fn ($p) => $p->where('method', $method)),
                    )),
                SelectFilter::make('location')->label(__('Location'))
                    ->options(array_combine(Registration::LOCATIONS, Registration::LOCATIONS)),
                SelectFilter::make('gender')->label(__('Gender'))->options(fn () => Registration::genderOptions()),
                SelectFilter::make('blood_group')->label(__('Blood group'))->multiple()
                    ->options(array_combine(Registration::BLOOD_GROUPS, Registration::BLOOD_GROUPS)),
                Filter::make('registered_at')->label(__('Registration date'))
                    ->schema([
                        DatePicker::make('from')->label(__('Registered from')),
                        DatePicker::make('until')->label(__('Registered until')),
                    ])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['from'] ?? null, fn (Builder $q, $d) => $q->whereDate('registered_at', '>=', $d))
                        ->when($data['until'] ?? null, fn (Builder $q, $d) => $q->whereDate('registered_at', '<=', $d)))
                    ->indicateUsing(fn (array $data) => array_filter([
                        ($data['from'] ?? null) ? __('From :date', ['date' => $data['from']]) : null,
                        ($data['until'] ?? null) ? __('Until :date', ['date' => $data['until']]) : null,
                    ])),
                TrashedFilter::make(),
            ])
            ->filtersFormColumns(3)
            ->groups([
                Group::make('batch')->label(__('Batch'))->orderQueryUsing(fn (Builder $q, string $direction) => $q->orderBy('batch', 'desc')),
                Group::make('last_class')->label(__('Class')),
                Group::make('source')->label(__('Source')),
                Group::make('payment_status')->label(__('Fee')),
                Group::make('collector.name')->label(__('Collected by')),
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
                        ->label(__('Export selected (CSV)'))
                        ->icon(Heroicon::OutlinedArrowDownTray)
                        ->authorize('export', Registration::class)
                        ->action(fn (Collection $records) => RegistrationsCsv::download($records)),
                    DeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }
}
