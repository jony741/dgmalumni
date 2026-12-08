<?php

namespace App\Filament\Resources\Payments\Schemas;

use App\Filament\Resources\Registrations\RegistrationResource;
use App\Models\Payment;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PaymentInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Payment')->columns(3)->columnSpanFull()->schema([
                TextEntry::make('registration.name')->label('Registration')
                    ->url(fn (Payment $p) => RegistrationResource::getUrl('view', ['record' => $p->registration_id])),
                TextEntry::make('registration.reg_no')->label('Reg. no.'),
                TextEntry::make('amount')->label('Amount')->formatStateUsing(fn ($state) => '৳'.number_format((float) $state)),
                TextEntry::make('method')->label('Method')->badge(),
                TextEntry::make('status')->label('Status')->badge(),
                TextEntry::make('paid_at')->label('Paid at')->dateTime('d M Y, h:i A')->placeholder('—'),
                TextEntry::make('trx_id')->label('bKash TrxID')->copyable()->placeholder('—'),
                TextEntry::make('receipt_no')->label('Receipt no.')->placeholder('—'),
                TextEntry::make('invoice_number')->label('Invoice')->copyable(),
                TextEntry::make('collector.name')->label('Collected by')->placeholder('—'),
                TextEntry::make('recordedBy.name')->label('Recorded by')->placeholder('— (bKash)'),
                TextEntry::make('customer_msisdn')->label('Paid from wallet')->placeholder('—'),
                TextEntry::make('bkash_payment_id')->label('bKash paymentId')->placeholder('—'),
                TextEntry::make('failure_reason')->label('Failure reason')->placeholder('—'),
                TextEntry::make('note')->label('Note')->placeholder('—'),
            ]),
        ]);
    }
}
