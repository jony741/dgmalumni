<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum PaymentMethod: string implements HasColor, HasLabel
{
    case BkashGateway = 'bkash_gateway';
    case Cash = 'cash';
    case BkashPersonal = 'bkash_personal';
    case Nagad = 'nagad';
    case Bank = 'bank';
    case Other = 'other';

    public function getLabel(): string
    {
        return __($this->englishLabel());
    }

    /** Untranslated label, for text that is stored (the activity log). */
    public function englishLabel(): string
    {
        return match ($this) {
            self::BkashGateway => 'bKash (online)',
            self::Cash => 'Cash',
            self::BkashPersonal => 'bKash (personal)',
            self::Nagad => 'Nagad',
            self::Bank => 'Bank',
            self::Other => 'Other',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::BkashGateway => 'info',
            self::Cash => 'success',
            default => 'warning',
        };
    }

    public function isOffline(): bool
    {
        return $this !== self::BkashGateway;
    }

    /**
     * Methods an admin can record by hand.
     *
     * @return array<string, string>
     */
    public static function offlineOptions(): array
    {
        return collect(self::cases())
            ->filter(fn (self $m) => $m->isOffline())
            ->mapWithKeys(fn (self $m) => [$m->value => $m->getLabel()])
            ->all();
    }
}
