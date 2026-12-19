<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum RegistrationSource: string implements HasColor, HasLabel
{
    case Online = 'online';
    case Offline = 'offline';

    public function getLabel(): string
    {
        return __($this->englishLabel());
    }

    /** Untranslated label, for text that is stored (the activity log). */
    public function englishLabel(): string
    {
        return match ($this) {
            self::Online => 'Online',
            self::Offline => 'Offline',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Online => 'info',
            self::Offline => 'gray',
        };
    }
}
