<?php

namespace App\Filament\Resources\Registrations\Pages;

use App\Enums\PaymentMethod;
use App\Enums\RegistrationSource;
use App\Filament\Resources\Registrations\RegistrationResource;
use App\Models\Registration;
use App\Services\OfflinePaymentService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * "Add offline registration": typing in a paper form.
 */
class CreateRegistration extends CreateRecord
{
    /** Session prefix for values kept between forms (one bundle = one collector). */
    public const REMEMBER = 'admin.offline.';

    protected static string $resource = RegistrationResource::class;

    public function getTitle(): string
    {
        return __('Add offline registration');
    }

    protected static bool $canCreateAnother = true;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['source'] = RegistrationSource::Offline->value;

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $payment = [
            'paid' => (bool) ($data['paid'] ?? false),
            'method' => $data['payment_method'] ?? PaymentMethod::Cash->value,
            'paid_on' => $data['paid_on'] ?? null,
            'receipt_no' => $data['receipt_no'] ?? null,
        ];
        unset($data['paid'], $data['payment_method'], $data['paid_on'], $data['receipt_no']);

        // Remember the bundle's collector, date and payment method for the next form.
        session()->put([
            self::REMEMBER.'collector_id' => $data['collector_id'] ?? null,
            self::REMEMBER.'registered_at' => $data['registered_at'] ?? null,
            self::REMEMBER.'paid' => $payment['paid'],
            self::REMEMBER.'payment_method' => $payment['method'],
        ]);

        return DB::transaction(function () use ($data, $payment) {
            $registration = new Registration($data);
            $registration->entered_by_id = auth()->id();
            $registration->save();

            if ($payment['paid']) {
                app(OfflinePaymentService::class)->record(
                    $registration,
                    PaymentMethod::from($payment['method']),
                    $registration->collector_id,
                    Carbon::parse($payment['paid_on'] ?? $registration->registered_at),
                    $payment['receipt_no'],
                    null,
                    auth()->id(),
                );
            }

            return $registration;
        });
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return __('Saved :reg_no — :name', ['reg_no' => $this->record->reg_no, 'name' => $this->record->name]);
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('view', ['record' => $this->record]);
    }
}
