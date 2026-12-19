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
                TextInput::make('name')->label(__('Name'))->required()->maxLength(255),
                TextInput::make('phone')->label(__('Mobile'))->tel()->maxLength(20),
                TextInput::make('note')->label(__('Note'))->maxLength(255)->placeholder(__('e.g. Dakhil 2009 batch representative')),
                Toggle::make('is_active')->label(__('Active'))->default(true)->inline(false)
                    ->helperText(__('Inactive collectors are hidden from the "Collected by" list.')),
            ]);
    }
}
