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
                Section::make(__('Person'))
                    ->columnSpan(2)
                    ->columns(2)
                    ->schema([
                        TextEntry::make('name')->label(__('Full name'))->weight('bold')->size('lg'),
                        TextEntry::make('father_name')->label(__("Father's name"))->placeholder('—'),
                        TextEntry::make('mother_name')->label(__("Mother's name"))->placeholder('—'),
                        TextEntry::make('gender')->label(__('Gender'))->placeholder('—')
                            ->formatStateUsing(fn (?string $state) => Registration::genderOptions()[$state] ?? $state),
                        TextEntry::make('blood_group')->label(__('Blood group'))->placeholder('—'),
                        TextEntry::make('phone')->label(__('Mobile'))->copyable()->placeholder('—'),
                        TextEntry::make('whatsapp')->label(__('WhatsApp'))->copyable()->placeholder('—'),
                        TextEntry::make('class_batch')->label(__('Class / batch'))
                            ->state(fn (Registration $r) => "{$r->last_class} — {$r->batch}"),
                        TextEntry::make('profession')->label(__('Profession'))->placeholder('—'),
                        TextEntry::make('organization_name')->label(__('Organization name'))->placeholder('—'),
                        TextEntry::make('organization_address')->label(__('Organization address'))->placeholder('—'),
                        TextEntry::make('location')->label(__('Location'))->placeholder('—'),
                        TextEntry::make('address')->label(__('Address'))->placeholder('—'),
                        IconEntry::make('show_phone_to_batch')->label(__('Phone visible to batch'))->boolean(),
                        TextEntry::make('notes')->label(__('Admin notes'))->placeholder('—')->columnSpanFull(),
                    ]),
                Grid::make(1)
                    ->columnSpan(1)
                    ->schema([
                        Section::make(__('Registration'))
                            ->schema([
                                ImageEntry::make('photo_path')->label('')->disk('public')->circular()->imageHeight(96)->hidden(fn (Registration $r) => ! $r->photo_path),
                                TextEntry::make('reg_no')->label(__('Registration no.'))->copyable()->weight('bold'),
                                TextEntry::make('payment_status')->label(__('Fee'))->badge(),
                                TextEntry::make('source')->label(__('Source'))->badge(),
                                TextEntry::make('registered_at')->label(__('Registered on'))->date('d M Y'),
                                TextEntry::make('paid_at')->label(__('Paid on'))->dateTime('d M Y, h:i A')->placeholder('—'),
                                TextEntry::make('form_no')->label(__('Paper form no.'))->placeholder('—'),
                                TextEntry::make('collector.name')->label(__('Collected by'))->placeholder('—'),
                                TextEntry::make('enteredBy.name')->label(__('Entered by (admin)'))->placeholder(__('— (online)')),
                                TextEntry::make('last_login_at')->label(__('Last login'))->since()->placeholder(__('Never')),
                            ]),
                    ]),
            ]);
    }
}
