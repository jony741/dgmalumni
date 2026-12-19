<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Models\User;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('name')->label(__('Name'))->required()->maxLength(255),
                TextInput::make('email')->label(__('Email (login)'))->email()->required()->maxLength(255)->unique(ignoreRecord: true),
                TextInput::make('password')->label(__('Password'))
                    ->password()->revealable()
                    ->minLength(8)->maxLength(100)
                    ->required(fn (string $operation) => $operation === 'create')
                    ->dehydrated(fn (?string $state) => filled($state))
                    ->helperText(fn (string $operation) => $operation === 'edit' ? __('Leave empty to keep the current password.') : null),
                Toggle::make('is_active')->label(__('Active (can log in)'))->default(true)->inline(false)
                    ->disabled(fn (?User $record) => $record?->is(auth()->user()))
                    ->helperText(__('You cannot deactivate yourself.')),
                Toggle::make('is_super_admin')->label(__('Super admin'))->default(false)->inline(false)
                    ->disabled(fn (?User $record) => $record?->is(auth()->user()))
                    ->helperText(__('Super admins can add admins and edit their details. You cannot remove your own super admin role.')),
            ]);
    }
}
