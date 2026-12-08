<?php

namespace App\Filament\Resources\Registrations\Schemas;

use App\Enums\PaymentMethod;
use App\Filament\Resources\Registrations\Pages\CreateRegistration;
use App\Models\Registration;
use App\Support\Phone;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

/**
 * Field order follows the paper registration form, so 300 forms can be typed quickly.
 */
class RegistrationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Paper form')
                    ->description('Who took this registration, and when.')
                    ->columns(3)
                    ->visibleOn('create')
                    ->schema(self::paperFields()),

                Section::make('Person')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')->label('Full name')->required()->maxLength(255)->autofocus(),
                        TextInput::make('father_name')->label("Father's name")->maxLength(255),
                        TextInput::make('address')->label('Village / address')->maxLength(255),
                        self::phoneInput('phone', 'Mobile')
                            ->unique(ignoreRecord: true)
                            ->validationMessages(['unique' => 'This mobile number is already registered. Search for it in the list.'])
                            ->helperText('Needed for login and online payment.'),
                        self::phoneInput('whatsapp', 'WhatsApp')->rule('max:20'),
                        TextInput::make('profession')->label('Profession')->maxLength(255),
                    ]),

                Section::make('Madrasa')
                    ->columns(3)
                    ->schema([
                        Select::make('last_class')->label('Last class')
                            ->options(array_combine(Registration::CLASSES, Registration::CLASSES))
                            ->required(),
                        Select::make('batch')->label('Batch (pass year)')
                            ->options(Registration::batchYears())
                            ->searchable()
                            ->required(),
                        Select::make('location')->label('Current location')
                            ->options(array_combine(Registration::LOCATIONS, Registration::LOCATIONS)),
                    ]),

                Section::make('Fee')
                    ->description('Fixed fee: ৳'.number_format((float) config('bkash.fee')).'. bKash online payments are recorded automatically.')
                    ->columns(4)
                    ->visibleOn('create')
                    ->schema([
                        Toggle::make('paid')->label('Paid')
                            ->default(fn () => (bool) session(CreateRegistration::REMEMBER.'paid', false))
                            ->live()
                            ->inline(false),
                        Select::make('payment_method')->label('Method')
                            ->options(PaymentMethod::offlineOptions())
                            ->default(fn () => session(CreateRegistration::REMEMBER.'payment_method', PaymentMethod::Cash->value))
                            ->required(fn (Get $get) => (bool) $get('paid'))
                            ->visible(fn (Get $get) => (bool) $get('paid')),
                        DatePicker::make('paid_on')->label('Paid on')
                            ->default(fn () => session(CreateRegistration::REMEMBER.'registered_at', now()->toDateString()))
                            ->maxDate(now())
                            ->required(fn (Get $get) => (bool) $get('paid'))
                            ->visible(fn (Get $get) => (bool) $get('paid')),
                        TextInput::make('receipt_no')->label('Receipt no.')->maxLength(50)
                            ->visible(fn (Get $get) => (bool) $get('paid')),
                    ]),

                Section::make('More')
                    ->columns(2)
                    ->collapsible()
                    ->collapsed(fn (string $operation) => $operation === 'create')
                    ->schema([
                        Section::make('Paper form')->columns(3)->visibleOn('edit')->schema(self::paperFields())->columnSpanFull(),
                        Toggle::make('volunteer')->label('Wants to join the organising team'),
                        Toggle::make('show_phone_to_batch')->label('Show phone to batchmates'),
                        FileUpload::make('photo_path')->label('Photo')
                            ->image()->disk('public')->directory('registrations')
                            ->maxSize(4096)->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp']),
                        Textarea::make('memory')->label('Memory (for the souvenir)')->rows(3)->maxLength(3000),
                        Textarea::make('notes')->label('Admin notes (not shown to the alumnus)')->rows(3)->maxLength(2000)->columnSpanFull(),
                    ]),
            ]);
    }

    /**
     * @return array<int, mixed>
     */
    private static function paperFields(): array
    {
        return [
            TextInput::make('form_no')->label('Form no.')
                ->maxLength(30)
                ->unique(ignoreRecord: true)
                ->validationMessages(['unique' => 'A registration with this form number already exists.']),
            Select::make('collector_id')->label('Collected by (volunteer)')
                ->relationship('collector', 'name', fn ($query) => $query->where('is_active', true)->orderBy('name'))
                ->searchable()
                ->preload()
                ->default(fn () => session(CreateRegistration::REMEMBER.'collector_id'))
                ->createOptionForm([
                    TextInput::make('name')->required()->maxLength(255),
                    TextInput::make('phone')->tel()->maxLength(20),
                ])
                ->required(fn (string $operation) => $operation === 'create'),
            DatePicker::make('registered_at')->label('Registration date')
                ->default(fn () => session(CreateRegistration::REMEMBER.'registered_at', now()->toDateString()))
                ->maxDate(now())
                ->required(),
        ];
    }

    /**
     * Phone input that accepts Bangla digits / +88 and normalises to 01XXXXXXXXX on blur.
     */
    private static function phoneInput(string $field, string $label): TextInput
    {
        return TextInput::make($field)->label($label)
            ->tel()
            ->placeholder('01XXXXXXXXX')
            ->live(onBlur: true)
            ->afterStateUpdated(fn (?string $state, Set $set) => $set($field, Phone::normalise($state)))
            ->dehydrateStateUsing(fn (?string $state) => Phone::normalise($state))
            ->rule('nullable')
            ->regex('/^01[3-9]\d{8}$/')
            ->validationMessages(['regex' => 'Enter a valid Bangladeshi mobile number (01XXXXXXXXX).']);
    }
}
