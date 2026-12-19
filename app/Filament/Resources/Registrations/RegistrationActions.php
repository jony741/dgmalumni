<?php

namespace App\Filament\Resources\Registrations;

use App\Enums\PaymentMethod;
use App\Filament\Resources\Registrations\Schemas\RegistrationForm;
use App\Http\Controllers\PaymentController;
use App\Models\Registration;
use App\Services\OfflinePaymentService;
use App\Services\RegistrationCredentials;
use App\Support\Bangla;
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
            ->label(__('Record payment'))
            ->icon(Heroicon::OutlinedBanknotes)
            ->color('success')
            ->visible(fn (Registration $record) => ! $record->isPaid() && ! $record->trashed())
            ->modalHeading(fn (Registration $record) => __('Record offline payment — :name', ['name' => $record->name]))
            ->modalDescription(fn () => __('Amount: ৳:amount (fixed).', ['amount' => number_format((float) config('bkash.fee'))]))
            ->schema([
                Select::make('method')->label(__('Method'))
                    ->options(PaymentMethod::offlineOptions())->default(PaymentMethod::Cash->value)->required(),
                Select::make('collector_id')->label(__('Collected by'))
                    ->relationship('collector', 'name', fn ($query) => $query->where('is_active', true)->orderBy('name'))
                    ->default(fn (Registration $record) => $record->collector_id)
                    ->searchable()->preload()->required(),
                DatePicker::make('paid_on')->label(__('Paid on'))->default(now())->maxDate(now())->required(),
                TextInput::make('receipt_no')->label(__('Receipt no.'))->maxLength(50),
                Textarea::make('note')->label(__('Note'))->rows(2)->maxLength(255),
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

                Notification::make()->title(__('Payment recorded for :name', ['name' => $record->name]))->success()->send();
            });
    }

    public static function changePhoto(): Action
    {
        return Action::make('changePhoto')
            ->label(fn (Registration $record) => $record->photo_path ? __('Change photo') : __('Add photo'))
            ->icon(Heroicon::OutlinedCamera)
            ->color('gray')
            ->modalHeading(fn (Registration $record) => __('Photo — :name', ['name' => $record->name]))
            ->modalWidth('md')
            ->fillForm(fn (Registration $record) => ['photo_path' => $record->photo_path])
            ->schema([RegistrationForm::photoUpload()->hiddenLabel()])
            ->action(function (Registration $record, array $data) {
                $record->update(['photo_path' => $data['photo_path'] ?? null]);
                Notification::make()->title($record->photo_path ? __('Photo saved') : __('Photo removed'))->success()->send();
            });
    }

    public static function showPassword(): Action
    {
        return Action::make('showPassword')
            ->label(__('Show password'))
            ->icon(Heroicon::OutlinedKey)
            ->color('gray')
            ->modalHeading(fn (Registration $record) => __('Login details — :name', ['name' => $record->name]))
            ->modalContent(function (Registration $record) {
                $password = RegistrationCredentials::reveal($record, auth()->id());

                $passwordLine = $password !== null
                    ? '<p style="font-size:1.6rem;font-weight:700;letter-spacing:.1em">'.e($password).'</p>'
                    : '<p>'.__('The alumnus set their own password, so it can\'t be shown. Use <b>Reset password</b> to give them a new one.').'</p>';

                return new HtmlString(
                    '<div style="display:grid;gap:.5rem">'
                    .'<p>'.__('Registration ID').': <b>'.e($record->reg_no).'</b></p>'
                    .'<p>'.__('Login mobile').': <b>'.e($record->phone ?? __('— (no mobile; add one to allow login)')).'</b></p>'
                    .$passwordLine
                    .'</div>'
                );
            })
            ->modalSubmitAction(false)
            ->modalCancelActionLabel(__('Close'));
    }

    public static function resetPassword(): Action
    {
        return Action::make('resetPassword')
            ->label(__('Reset password'))
            ->icon(Heroicon::OutlinedArrowPath)
            ->color('warning')
            ->requiresConfirmation()
            ->modalDescription(__('A new 8-digit password will be generated. The old one stops working immediately.'))
            ->action(function (Registration $record) {
                $password = RegistrationCredentials::reset($record, auth()->id());

                Notification::make()
                    ->title(__('New password for :name: :password', ['name' => $record->name, 'password' => $password]))
                    ->body(__('Send it to them with "Send via WhatsApp".'))
                    ->success()
                    ->persistent()
                    ->send();
            });
    }

    public static function whatsapp(): Action
    {
        return Action::make('whatsapp')
            ->label(__('Send via WhatsApp'))
            ->icon(Heroicon::OutlinedChatBubbleLeftRight)
            ->color('success')
            ->visible(fn (Registration $record) => filled($record->whatsapp ?: $record->phone))
            ->url(fn (Registration $record) => RegistrationCredentials::whatsappUrl($record, RegistrationCredentials::reveal($record)))
            ->openUrlInNewTab();
    }

    /**
     * WhatsApp an abandoned online registrant a link to pay by bKash (the link works for 7 days).
     */
    public static function whatsappPayLink(): Action
    {
        return Action::make('whatsappPayLink')
            ->label(__('Send payment link (WhatsApp)'))
            ->icon(Heroicon::OutlinedChatBubbleLeftRight)
            ->color('success')
            ->visible(fn (Registration $record) => config('bkash.enabled') && ! $record->isPaid() && ! $record->trashed()
                && filled($record->whatsapp ?: $record->phone))
            ->url(function (Registration $record) {
                $text = implode("\n", [
                    'আসসালামু আলাইকুম '.$record->name.',',
                    'সুবর্ণজয়ন্তী উদযাপনে আপনার অনলাইন নিবন্ধন ('.$record->reg_no.') এখনো সম্পন্ন হয়নি, কারণ নিবন্ধন ফি পরিশোধ করা হয়নি।',
                    '',
                    'এই লিংকে গিয়ে bKash দিয়ে ৳'.Bangla::number((int) config('bkash.fee')).' পরিশোধ করলেই নিবন্ধন সম্পন্ন হবে (লিংকটি ৭ দিন কাজ করবে):',
                    PaymentController::payUrl($record),
                ]);

                return 'https://wa.me/88'.($record->whatsapp ?: $record->phone).'?text='.rawurlencode($text);
            })
            ->openUrlInNewTab();
    }

    public static function copyDetails(): Action
    {
        return Action::make('copyDetails')
            ->label(__('Copy details'))
            ->icon(Heroicon::OutlinedClipboardDocument)
            ->color('gray')
            ->modalHeading(__('Login details message'))
            ->modalDescription(__('Select all and copy, then paste into SMS, Messenger or WhatsApp.'))
            ->modalContent(fn (Registration $record) => new HtmlString(
                '<textarea readonly rows="14" onclick="this.select()" style="width:100%;font-family:inherit;padding:.75rem;border-radius:.5rem;border:1px solid rgba(127,127,127,.4);background:transparent">'
                .e(RegistrationCredentials::message($record, RegistrationCredentials::reveal($record, auth()->id())))
                .'</textarea>'
            ))
            ->modalSubmitAction(false)
            ->modalCancelActionLabel(__('Close'));
    }

    public static function openVerify(): Action
    {
        return Action::make('openVerify')
            ->label(__('Verify page'))
            ->icon(Heroicon::OutlinedQrCode)
            ->color('gray')
            ->url(fn (Registration $record) => route('verify', $record->public_id))
            ->openUrlInNewTab();
    }
}
