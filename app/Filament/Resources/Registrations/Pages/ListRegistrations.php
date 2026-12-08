<?php

namespace App\Filament\Resources\Registrations\Pages;

use App\Exports\RegistrationsCsv;
use App\Filament\Resources\Registrations\RegistrationResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListRegistrations extends ListRecords
{
    protected static string $resource = RegistrationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export')
                ->label('Export CSV')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('gray')
                ->tooltip('Downloads the rows that match the current search and filters')
                ->action(fn () => RegistrationsCsv::download($this->getFilteredSortedTableQuery())),
            CreateAction::make()->label('Add offline registration')->icon(Heroicon::OutlinedPlus),
        ];
    }
}
