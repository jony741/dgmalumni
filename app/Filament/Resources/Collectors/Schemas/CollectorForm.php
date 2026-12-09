<?php

namespace App\Filament\Resources\Collectors\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class CollectorForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('name')->label('Name')->required()->maxLength(255),
                TextInput::make('phone')->label('Mobile')->tel()->maxLength(20),
                TextInput::make('note')->label('Note')->maxLength(255)->placeholder('e.g. Dakhil 2009 batch representative'),
                Toggle::make('is_active')->label('Active')->default(true)->inline(false)
                    ->helperText('Inactive collectors are hidden from the "Collected by" list.'),
            ]);
    }
}
