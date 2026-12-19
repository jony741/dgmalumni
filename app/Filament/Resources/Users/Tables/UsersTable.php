<?php

namespace App\Filament\Resources\Users\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label(__('Name'))->searchable()->sortable(),
                TextColumn::make('email')->label(__('Email'))->searchable(),
                IconColumn::make('is_active')->label(__('Active'))->boolean(),
                IconColumn::make('is_super_admin')->label(__('Super admin'))->boolean(),
                TextColumn::make('created_at')->label(__('Added'))->date('d M Y')->sortable(),
            ])
            ->recordActions([EditAction::make()]);
    }
}
