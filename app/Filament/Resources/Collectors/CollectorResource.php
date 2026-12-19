<?php

namespace App\Filament\Resources\Collectors;

use App\Filament\Resources\Collectors\Pages\CreateCollector;
use App\Filament\Resources\Collectors\Pages\EditCollector;
use App\Filament\Resources\Collectors\Pages\ListCollectors;
use App\Filament\Resources\Collectors\Schemas\CollectorForm;
use App\Filament\Resources\Collectors\Tables\CollectorsTable;
use App\Models\Collector;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class CollectorResource extends Resource
{
    protected static ?string $model = Collector::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHandRaised;

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getModelLabel(): string
    {
        return __('collector');
    }

    public static function getPluralModelLabel(): string
    {
        return __('collectors');
    }

    public static function getNavigationLabel(): string
    {
        return __('Collectors');
    }

    public static function form(Schema $schema): Schema
    {
        return CollectorForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CollectorsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCollectors::route('/'),
            'create' => CreateCollector::route('/create'),
            'edit' => EditCollector::route('/{record}/edit'),
        ];
    }
}
