<?php

namespace App\Filament\Resources\Registrations;

use App\Enums\PaymentMethod;
use App\Filament\Resources\Registrations\Schemas\RegistrationForm;
use App\Models\Registration;
use App\Services\OfflinePaymentService;
use App\Services\RegistrationCredentials;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;
use Illuminate\Support\HtmlString;
use LogicException;

/**
 * Admin actions on a single registration, shared by the table and the view page.
 */
class RegistrationActions
{
    public static function recordPayment(): Action
    {
        return Action::make('recordPayment')
            ->label('Record payment')
            ->icon(Heroicon::OutlinedBanknotes)
            ->color('success')
            ->visible(fn (Registration $record) => ! $record->isPaid() && ! $record->trashed())
            ->modalHeading(fn (Registration $record) => "Record offline payment — {$record->name}")
            ->modalDescription('Amount: ৳'.number_format((float) config('bkash.fee')).' (fixed).')
            ->schema([
                Select::make('method')->label('Method')
                    ->options(PaymentMethod::offlineOptions())->default(PaymentMethod::Cash->value)->required(),
                Select::make('collector_id')->label('Collected by')
                    ->relationship('collector', 'name', fn ($query) => $query->where('is_active', true)->orderBy('name'))
                    ->default(fn (Registration $record) => $record->collector_id)
                    ->searchable()->preload()->required(),
                DatePicker::make('paid_on')->label('Paid on')->default(now())->maxDate(now())->required(),
                TextInput::make('receipt_no')->label('Receipt no.')->maxLength(50),
                Textarea::make('note')->label('Note')->rows(2)->maxLength(255),
            ])
            ->action(function (Registration $record, array $data) {
                try {
                    app(OfflinePaymentService::class)->record(
                        $record,
                        PaymentMethod::from($data['method']),
                        (int) $data['collector_id'],
                        Carbon::parse($data['paid_on']),
                        $data['receipt_no'] ?? null,
                        $data['note'] ?? null,
                        auth()->id(),
                    );
                } catch (LogicException $e) {
                    Notification::make()->title($e->getMessage())->danger()->send();

                    return;
                }

                Notification::make()->title("Payment recorded for {$record->name}")->success()->send();
            });
    }

    public static function changePhoto(): Action
    {
        return Action::make('changePhoto')
            ->label(fn (Registration $record) => $record->photo_path ? 'Change photo' : 'Add photo')
            ->icon(Heroicon::OutlinedCamera)
            ->color('gray')
            ->modalHeading(fn (Registration $record) => "Photo — {$record->name}")
            ->modalWidth('md')
            ->fillForm(fn (Registration $record) => ['photo_path' => $record->photo_path])
            ->schema([RegistrationForm::photoUpload()->hiddenLabel()])
            ->action(function (Registration $record, array $data) {
                $record->update(['photo_path' => $data['photo_path'] ?? null]);
                Notification::make()->title($record->photo_path ? 'Photo saved' : 'Photo removed')->success()->send();
            });
    }

    public static function showPassword(): Action
    {
        return Action::make('showPassword')
            ->label('Show password')
            ->icon(Heroicon::OutlinedKey)
            ->color('gray')
            ->modalHeading(fn (Registration $record) => "Login details — {$record->name}")
            ->modalContent(function (Registration $record) {
                $password = RegistrationCredentials::reveal($record, auth()->id());

                $passwordLine = $password !== null
                    ? '<p style="font-size:1.6rem;font-weight:700;letter-spacing:.1em">'.e($password).'</p>'
                    : '<p>The alumnus set their own password, so it can\'t be shown. Use <b>Reset password</b> to give them a new one.</p>';

                return new HtmlString(
                    '<div style="display:grid;gap:.5rem">'
                    .'<p>Registration ID: <b>'.e($record->reg_no).'</b></p>'
                    .'<p>Login mobile: <b>'.e($record->phone ?? '— (no mobile; add one to allow login)').'</b></p>'
                    .$passwordLine
                    .'</div>'
                );
            })
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Close');
    }

    public static function resetPassword(): Action
    {
        return Action::make('resetPassword')
            ->label('Reset password')
            ->icon(Heroicon::OutlinedArrowPath)
            ->color('warning')
            ->requiresConfirmation()
            ->modalDescription('A new 8-digit password will be generated. The old one stops working immediately.')
            ->action(function (Registration $record) {
                $password = RegistrationCredentials::reset($record, auth()->id());

                Notification::make()
                    ->title("New password for {$record->name}: {$password}")
                    ->body('Send it to them with "Send via WhatsApp".')
                    ->success()
                    ->persistent()
                    ->send();
            });
    }

    public static function whatsapp(): Action
    {
        return Action::make('whatsapp')
            ->label('Send via WhatsApp')
            ->icon(Heroicon::OutlinedChatBubbleLeftRight)
            ->color('success')
            ->visible(fn (Registration $record) => filled($record->whatsapp ?: $record->phone))
            ->url(fn (Registration $record) => RegistrationCredentials::whatsappUrl($record, RegistrationCredentials::reveal($record)))
            ->openUrlInNewTab();
    }

    public static function copyDetails(): Action
    {
        return Action::make('copyDetails')
            ->label('Copy details')
            ->icon(Heroicon::OutlinedClipboardDocument)
            ->color('gray')
            ->modalHeading('Login details message')
            ->modalDescription('Select all and copy, then paste into SMS, Messenger or WhatsApp.')
            ->modalContent(fn (Registration $record) => new HtmlString(
                '<textarea readonly rows="14" onclick="this.select()" style="width:100%;font-family:inherit;padding:.75rem;border-radius:.5rem;border:1px solid rgba(127,127,127,.4);background:transparent">'
                .e(RegistrationCredentials::message($record, RegistrationCredentials::reveal($record, auth()->id())))
                .'</textarea>'
            ))
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Close');
    }

    public static function openVerify(): Action
    {
        return Action::make('openVerify')
            ->label('Verify page')
            ->icon(Heroicon::OutlinedQrCode)
            ->color('gray')
            ->url(fn (Registration $record) => route('verify', $record->public_id))
            ->openUrlInNewTab();
    }
}
