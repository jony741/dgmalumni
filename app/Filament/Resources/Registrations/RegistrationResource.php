<?php

namespace App\Filament\Resources\Registrations;

use App\Filament\Resources\Registrations\Pages\CreateRegistration;
use App\Filament\Resources\Registrations\Pages\EditRegistration;
use App\Filament\Resources\Registrations\Pages\ListRegistrations;
use App\Filament\Resources\Registrations\Pages\ViewRegistration;
use App\Filament\Resources\Registrations\RelationManagers\HistoryRelationManager;
use App\Filament\Resources\Registrations\RelationManagers\PaymentsRelationManager;
use App\Filament\Resources\Registrations\Schemas\RegistrationForm;
use App\Filament\Resources\Registrations\Schemas\RegistrationInfolist;
use App\Filament\Resources\Registrations\Tables\RegistrationsTable;
use App\Models\Registration;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class RegistrationResource extends Resource
{
    protected static ?string $model = Registration::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getModelLabel(): string
    {
        return __('registration');
    }

    public static function getPluralModelLabel(): string
    {
        return __('registrations');
    }

    public static function getNavigationLabel(): string
    {
        return __('Registrations');
    }

    public static function form(Schema $schema): Schema
    {
        return RegistrationForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return RegistrationInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return RegistrationsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            PaymentsRelationManager::class,
            HistoryRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRegistrations::route('/'),
            'create' => CreateRegistration::route('/create'),
            'view' => ViewRegistration::route('/{record}'),
            'edit' => EditRegistration::route('/{record}/edit'),
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'phone', 'reg_no', 'form_no', 'father_name'];
    }

    public static function getGlobalSearchResultDetails(Model $record): array
    {
        return [
            __('Reg. no.') => $record->reg_no,
            __('Batch') => $record->last_class.' '.$record->batch,
            __('Fee') => $record->isAbandoned() ? __('Abandoned') : $record->payment_status?->getLabel(),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) Registration::query()->notAbandoned()->count();
    }

    /**
     * The list, its filters and its CSV export leave out abandoned online registrations:
     * those have their own menu (AbandonedRegistrationResource).
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->notAbandoned();
    }

    /**
     * View/edit pages open any registration, abandoned or deleted ones included.
     */
    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return Registration::query()->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    /**
     * Global search finds abandoned registrations too, so a phone number always leads somewhere.
     */
    public static function getGlobalSearchEloquentQuery(): Builder
    {
        return Registration::query();
    }
}
