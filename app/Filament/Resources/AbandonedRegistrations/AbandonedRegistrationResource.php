<?php

namespace App\Filament\Resources\AbandonedRegistrations;

use App\Filament\Resources\AbandonedRegistrations\Pages\ListAbandonedRegistrations;
use App\Filament\Resources\AbandonedRegistrations\Tables\AbandonedRegistrationsTable;
use App\Models\Registration;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Online registrations that were never paid. They are not counted anywhere else
 * (main list, dashboard, CSV, batch lists) until they pay; admins can remind them, super admins can delete them.
 */
class AbandonedRegistrationResource extends Resource
{
    protected static ?string $model = Registration::class;

    protected static ?string $slug = 'abandoned-registrations';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserMinus;

    protected static ?int $navigationSort = 2;

    protected static bool $isGloballySearchable = false;

    public static function getModelLabel(): string
    {
        return __('abandoned registration');
    }

    public static function getPluralModelLabel(): string
    {
        return __('abandoned registrations');
    }

    public static function getNavigationLabel(): string
    {
        return __('Abandoned registrations');
    }

    public static function getNavigationBadge(): ?string
    {
        $count = Registration::query()->abandoned()->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return __('Online registrations that did not pay');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->abandoned();
    }

    public static function table(Table $table): Table
    {
        return AbandonedRegistrationsTable::configure($table);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAbandonedRegistrations::route('/'),
        ];
    }
}
