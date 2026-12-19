<?php

namespace App\Filament\Resources\Registrations\Pages;

use App\Filament\Resources\Registrations\RegistrationActions;
use App\Filament\Resources\Registrations\RegistrationResource;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewRegistration extends ViewRecord
{
    protected static string $resource = RegistrationResource::class;

    public function getTitle(): string
    {
        return "{$this->record->reg_no} — {$this->record->name}";
    }

    public function getSubheading(): ?string
    {
        return $this->record->isAbandoned()
            ? __('Abandoned: registered online but did not pay by bKash. Not counted in the registration list or the reports until paid.')
            : null;
    }

    protected function getHeaderActions(): array
    {
        return [
            RegistrationActions::recordPayment(),
            RegistrationActions::whatsappPayLink(),
            RegistrationActions::whatsapp()->hidden(fn () => $this->record->isAbandoned()),
            RegistrationActions::changePhoto(),
            ActionGroup::make([
                RegistrationActions::showPassword(),
                RegistrationActions::copyDetails(),
                RegistrationActions::resetPassword(),
                RegistrationActions::openVerify(),
            ])->label(__('Login & card'))->button()->color('gray'),
            EditAction::make(),
        ];
    }
}
