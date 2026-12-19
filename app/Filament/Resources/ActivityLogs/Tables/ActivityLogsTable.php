<?php

namespace App\Filament\Resources\ActivityLogs\Tables;

use App\Filament\Resources\Collectors\CollectorResource;
use App\Filament\Resources\Payments\PaymentResource;
use App\Filament\Resources\Registrations\RegistrationResource;
use App\Models\ActivityLog;
use App\Models\Collector;
use App\Models\Payment;
use App\Models\Registration;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * The activity log table, used for the full log and for one registration's history.
 */
class ActivityLogsTable
{
    public const EVENTS = [
        'created' => 'Added', 'updated' => 'Changed', 'deleted' => 'Deleted', 'force_deleted' => 'Deleted for good',
        'restored' => 'Restored', 'password_viewed' => 'Password viewed', 'login' => 'Logged in',
    ];

    /**
     * @return array<string, string>
     */
    public static function events(): array
    {
        return array_map(fn (string $label) => __($label), self::EVENTS);
    }

    public static function configure(Table $table, bool $forOneRecord = false): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->striped()
            ->columns(array_values(array_filter([
                TextColumn::make('created_at')->label(__('When'))->dateTime('d M Y, h:i A')->sortable()
                    ->description(fn (ActivityLog $log) => $log->created_at->diffForHumans()),
                TextColumn::make('causer_name')->label(__('Who'))->badge()
                    ->state(fn (ActivityLog $log) => $log->causerDisplay())
                    ->color(fn (ActivityLog $log) => match ($log->causerKind()) {
                        ActivityLog::CAUSER_ADMIN => 'primary',
                        ActivityLog::CAUSER_STUDENT => 'warning',
                        default => 'gray',
                    })
                    ->searchable(),
                TextColumn::make('event')->label(__('Action'))->badge()
                    ->formatStateUsing(fn (string $state) => self::events()[$state] ?? $state)
                    ->color(fn (string $state) => match ($state) {
                        'created', 'restored' => 'success',
                        'updated' => 'info',
                        'deleted', 'force_deleted' => 'danger',
                        'password_viewed' => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('description')->label(__('What happened'))->wrap()
                    ->formatStateUsing(fn (ActivityLog $record) => $record->displayDescription())
                    ->description(fn (ActivityLog $log) => $log->changedFieldsSummary()),
                $forOneRecord ? null : TextColumn::make('subject_label')->label(__('Record'))->searchable()
                    ->description(fn (ActivityLog $log) => $log->subjectKind())
                    ->url(fn (ActivityLog $log) => self::subjectUrl($log)),
                TextColumn::make('ip')->label(__('IP'))->toggleable(isToggledHiddenByDefault: true),
            ])))
            ->filters($forOneRecord ? [] : [
                SelectFilter::make('who')->label(__('Changed by'))
                    ->options(fn () => [
                        ActivityLog::CAUSER_ADMIN => __('Admins'),
                        ActivityLog::CAUSER_STUDENT => __('Students (self)'),
                        ActivityLog::CAUSER_SYSTEM => __('System / bKash'),
                    ])
                    ->query(fn (Builder $query, array $data) => match ($data['value'] ?? null) {
                        ActivityLog::CAUSER_ADMIN => $query->where('causer_type', (new User)->getMorphClass()),
                        ActivityLog::CAUSER_STUDENT => $query->where('causer_type', (new Registration)->getMorphClass()),
                        ActivityLog::CAUSER_SYSTEM => $query->whereNull('causer_type'),
                        default => $query,
                    }),
                SelectFilter::make('admin')->label(__('Admin'))
                    ->options(fn () => User::orderBy('name')->pluck('name', 'id')->all())
                    ->query(fn (Builder $query, array $data) => $query->when($data['value'] ?? null, fn (Builder $q, $id) => $q
                        ->where('causer_type', (new User)->getMorphClass())->where('causer_id', $id))),
                SelectFilter::make('subject_type')->label(__('Record type'))
                    ->options(fn () => [
                        (new Registration)->getMorphClass() => __('Registration'),
                        (new Payment)->getMorphClass() => __('Payment'),
                        (new Collector)->getMorphClass() => __('Collector'),
                        (new User)->getMorphClass() => __('Admin user'),
                    ]),
                SelectFilter::make('event')->label(__('Action'))->options(fn () => self::events())->multiple(),
                Filter::make('created_at')->label(__('Date'))
                    ->schema([
                        DatePicker::make('from')->label(__('From')),
                        DatePicker::make('until')->label(__('Until')),
                    ])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['from'] ?? null, fn (Builder $q, $d) => $q->whereDate('created_at', '>=', $d))
                        ->when($data['until'] ?? null, fn (Builder $q, $d) => $q->whereDate('created_at', '<=', $d))),
            ])
            ->filtersFormColumns(3)
            ->recordAction('details')
            ->recordActions([
                Action::make('details')
                    ->label(__('Details'))
                    ->icon(Heroicon::OutlinedEye)
                    ->color('gray')
                    ->modalHeading(fn (ActivityLog $record) => $record->displayDescription())
                    ->modalContent(fn (ActivityLog $record) => view('filament.activity-changes', ['log' => $record]))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel(__('Close')),
            ])
            ->emptyStateHeading(__('No activity yet'));
    }

    public static function subjectUrl(ActivityLog $log): ?string
    {
        if ($log->subject_id === null) {
            return null;
        }

        return match ($log->subject_type) {
            (new Registration)->getMorphClass() => Registration::withTrashed()->whereKey($log->subject_id)->exists()
                ? RegistrationResource::getUrl('view', ['record' => $log->subject_id]) : null,
            (new Payment)->getMorphClass() => Payment::whereKey($log->subject_id)->exists()
                ? PaymentResource::getUrl('view', ['record' => $log->subject_id]) : null,
            (new Collector)->getMorphClass() => Collector::whereKey($log->subject_id)->exists()
                ? CollectorResource::getUrl('edit', ['record' => $log->subject_id]) : null,
            default => null,
        };
    }
}
