<?php

namespace App\Filament\Resources\Registrations\Schemas;

use App\Models\Registration;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class RegistrationInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Section::make('Person')
                    ->columnSpan(2)
                    ->columns(2)
                    ->schema([
                        TextEntry::make('name')->label('Full name')->weight('bold')->size('lg'),
                        TextEntry::make('father_name')->label("Father's name")->placeholder('—'),
                        TextEntry::make('phone')->label('Mobile')->copyable()->placeholder('—'),
                        TextEntry::make('whatsapp')->label('WhatsApp')->copyable()->placeholder('—'),
                        TextEntry::make('class_batch')->label('Class / batch')
                            ->state(fn (Registration $r) => "{$r->last_class} — {$r->batch}"),
                        TextEntry::make('profession')->label('Profession')->placeholder('—'),
                        TextEntry::make('location')->label('Location')->placeholder('—'),
                        TextEntry::make('address')->label('Address')->placeholder('—'),
                        IconEntry::make('volunteer')->label('Wants to volunteer')->boolean(),
                        IconEntry::make('show_phone_to_batch')->label('Phone visible to batch')->boolean(),
                        TextEntry::make('memory')->label('Memory')->placeholder('—')->columnSpanFull(),
                        TextEntry::make('notes')->label('Admin notes')->placeholder('—')->columnSpanFull(),
                    ]),
                Grid::make(1)
                    ->columnSpan(1)
                    ->schema([
                        Section::make('Registration')
                            ->schema([
                                ImageEntry::make('photo_path')->label('')->disk('public')->circular()->imageHeight(96)->hidden(fn (Registration $r) => ! $r->photo_path),
                                TextEntry::make('reg_no')->label('Registration no.')->copyable()->weight('bold'),
                                TextEntry::make('payment_status')->label('Fee')->badge(),
                                TextEntry::make('source')->label('Source')->badge(),
                                TextEntry::make('registered_at')->label('Registered on')->date('d M Y'),
                                TextEntry::make('paid_at')->label('Paid on')->dateTime('d M Y, h:i A')->placeholder('—'),
                                TextEntry::make('form_no')->label('Paper form no.')->placeholder('—'),
                                TextEntry::make('collector.name')->label('Collected by')->placeholder('—'),
                                TextEntry::make('enteredBy.name')->label('Entered by (admin)')->placeholder('— (online)'),
                                TextEntry::make('last_login_at')->label('Last login')->since()->placeholder('Never'),
                            ]),
                    ]),
            ]);
    }
}
