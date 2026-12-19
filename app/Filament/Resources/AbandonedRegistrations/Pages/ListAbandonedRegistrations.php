<?php

namespace App\Filament\Resources\AbandonedRegistrations\Pages;

use App\Filament\Resources\AbandonedRegistrations\AbandonedRegistrationResource;
use Filament\Resources\Pages\ListRecords;

class ListAbandonedRegistrations extends ListRecords
{
    protected static string $resource = AbandonedRegistrationResource::class;

    public function getSubheading(): string
    {
        return __('Filled in the online form but did not pay by bKash. Not counted in the registration list or the reports. When they pay, they move to Registrations automatically.');
    }
}
