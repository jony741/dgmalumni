<?php

namespace App\Filament\Resources\Registrations\Schemas;

use App\Enums\PaymentMethod;
use App\Filament\Resources\Registrations\Pages\CreateRegistration;
use App\Models\Registration;
use App\Support\Phone;
use App\Support\Photo;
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
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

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
                Section::make(__('Paper form'))
                    ->description(__('Who took this registration, and when.'))
                    ->columns(3)
                    ->visibleOn('create')
                    ->schema(self::paperFields()),

                Section::make(__('Person'))
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')->label(__('Full name'))->required()->maxLength(255)->autofocus(),
                        TextInput::make('father_name')->label(__("Father's name"))->maxLength(255),
                        TextInput::make('mother_name')->label(__("Mother's name"))->maxLength(255),
                        Select::make('gender')->label(__('Gender'))->options(fn () => Registration::genderOptions()),
                        Select::make('blood_group')->label(__('Blood group'))
                            ->options(array_combine(Registration::BLOOD_GROUPS, Registration::BLOOD_GROUPS)),
                        TextInput::make('address')->label(__('Village / address'))->maxLength(255),
                        self::phoneInput('phone', __('Mobile'))
                            ->unique(ignoreRecord: true)
                            ->validationMessages(['unique' => __('This mobile number is already registered. Search for it in the list.')])
                            ->helperText(__('Needed for login and online payment.')),
                        self::phoneInput('whatsapp', __('WhatsApp'))->rule('max:20'),
                        TextInput::make('profession')->label(__('Profession'))->maxLength(255),
                        TextInput::make('organization_name')->label(__('Organization name'))->maxLength(255),
                        TextInput::make('organization_address')->label(__('Organization address'))->maxLength(255),
                        self::photoUpload()->columnSpanFull(),
                    ]),

                Section::make(__('Madrasa'))
                    ->columns(3)
                    ->schema([
                        Select::make('last_class')->label(__('Last class'))
                            ->options(array_combine(Registration::CLASSES, Registration::CLASSES))
                            ->required(),
                        Select::make('batch')->label(__('Batch (pass year)'))
                            // An older entry may have a year outside today's range: keep it selectable so it can still be edited.
                            ->options(fn (?Registration $record) => Registration::batchYears() + ($record?->batch ? [$record->batch => $record->batch] : []))
                            ->searchable()
                            ->required(),
                        Select::make('location')->label(__('Current location'))
                            ->options(array_combine(Registration::LOCATIONS, Registration::LOCATIONS)),
                    ]),

                Section::make(__('Fee'))
                    ->description(fn () => __('Fixed fee: ৳:amount. bKash online payments are recorded automatically.', ['amount' => number_format((float) config('bkash.fee'))]))
                    ->columns(4)
                    ->visibleOn('create')
                    ->schema([
                        Toggle::make('paid')->label(__('Paid'))
                            ->default(fn () => (bool) session(CreateRegistration::REMEMBER.'paid', false))
                            ->live()
                            ->inline(false),
                        Select::make('payment_method')->label(__('Method'))
                            ->options(PaymentMethod::offlineOptions())
                            ->default(fn () => session(CreateRegistration::REMEMBER.'payment_method', PaymentMethod::Cash->value))
                            ->required(fn (Get $get) => (bool) $get('paid'))
                            ->visible(fn (Get $get) => (bool) $get('paid')),
                        DatePicker::make('paid_on')->label(__('Paid on'))
                            ->default(fn () => session(CreateRegistration::REMEMBER.'registered_at', now()->toDateString()))
                            ->maxDate(now())
                            ->required(fn (Get $get) => (bool) $get('paid'))
                            ->visible(fn (Get $get) => (bool) $get('paid')),
                        TextInput::make('receipt_no')->label(__('Receipt no.'))->maxLength(50)
                            ->visible(fn (Get $get) => (bool) $get('paid')),
                    ]),

                Section::make(__('More'))
                    ->columns(2)
                    ->collapsible()
                    ->collapsed(fn (string $operation) => $operation === 'create')
                    ->schema([
                        Section::make(__('Paper form'))->columns(3)->visibleOn('edit')->schema(self::paperFields())->columnSpanFull(),
                        Toggle::make('show_phone_to_batch')->label(__('Show phone to batchmates')),
                        Textarea::make('notes')->label(__('Admin notes (not shown to the alumnus)'))->rows(3)->maxLength(2000)->columnSpanFull(),
                    ]),
            ]);
    }

    /**
     * Standard registration photo: JPG/PNG/WEBP, max 4 MB, at least 300×300 px,
     * cropped square and saved as a 600×600 JPEG (see App\Support\Photo).
     */
    public static function photoUpload(string $field = 'photo_path'): FileUpload
    {
        return FileUpload::make($field)->label(__('Photo'))
            ->image()
            ->avatar()
            ->imageEditor()
            ->circleCropper()
            ->disk('public')
            ->directory(Photo::DIRECTORY)
            ->visibility('public')
            ->maxSize(Photo::MAX_KB)
            ->acceptedFileTypes(Photo::MIMES)
            ->rule('dimensions:min_width='.Photo::MIN_PX.',min_height='.Photo::MIN_PX)
            ->validationMessages(['dimensions' => __('The photo is too small. Use a clear photo of at least :size pixels.', ['size' => Photo::MIN_PX.'×'.Photo::MIN_PX])])
            ->saveUploadedFileUsing(fn (TemporaryUploadedFile $file) => Photo::store($file))
            ->helperText(__('Recent, clear face photo (passport style). JPG, PNG or WEBP, max 4 MB. Saved as a square.'));
    }

    /**
     * @return array<int, mixed>
     */
    private static function paperFields(): array
    {
        return [
            TextInput::make('form_no')->label(__('Form no.'))
                ->maxLength(30)
                ->unique(ignoreRecord: true)
                ->validationMessages(['unique' => __('A registration with this form number already exists.')]),
            Select::make('collector_id')->label(__('Collected by'))
                ->relationship('collector', 'name', fn ($query) => $query->where('is_active', true)->orderBy('name'))
                ->searchable()
                ->preload()
                ->default(fn () => session(CreateRegistration::REMEMBER.'collector_id'))
                ->createOptionForm([
                    TextInput::make('name')->label(__('Name'))->required()->maxLength(255),
                    TextInput::make('phone')->label(__('Mobile'))->tel()->maxLength(20),
                ])
                ->required(fn (string $operation) => $operation === 'create'),
            DatePicker::make('registered_at')->label(__('Registration date'))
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
            ->placeholder(__('01XXXXXXXXX'))
            ->live(onBlur: true)
            ->afterStateUpdated(fn (?string $state, Set $set) => $set($field, Phone::normalise($state)))
            ->dehydrateStateUsing(fn (?string $state) => Phone::normalise($state))
            ->rule('nullable')
            ->regex('/^01[3-9]\d{8}$/')
            ->validationMessages(['regex' => __('Enter a valid Bangladeshi mobile number (01XXXXXXXXX).')]);
    }
}
