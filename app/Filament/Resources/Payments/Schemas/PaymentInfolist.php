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
            Section::make(__('Payment'))->columns(3)->columnSpanFull()->schema([
                TextEntry::make('registration.name')->label(__('Registration'))
                    ->url(fn (Payment $p) => RegistrationResource::getUrl('view', ['record' => $p->registration_id])),
                TextEntry::make('registration.reg_no')->label(__('Reg. no.')),
                TextEntry::make('amount')->label(__('Amount'))->formatStateUsing(fn ($state) => '৳'.number_format((float) $state)),
                TextEntry::make('method')->label(__('Method'))->badge(),
                TextEntry::make('status')->label(__('Status'))->badge(),
                TextEntry::make('paid_at')->label(__('Paid at'))->dateTime('d M Y, h:i A')->placeholder('—'),
                TextEntry::make('trx_id')->label(__('bKash TrxID'))->copyable()->placeholder('—'),
                TextEntry::make('receipt_no')->label(__('Receipt no.'))->placeholder('—'),
                TextEntry::make('invoice_number')->label(__('Invoice'))->copyable(),
                TextEntry::make('collector.name')->label(__('Collected by'))->placeholder('—'),
                TextEntry::make('recordedBy.name')->label(__('Recorded by'))->placeholder(__('— (bKash)')),
                TextEntry::make('customer_msisdn')->label(__('Paid from wallet'))->placeholder('—'),
                TextEntry::make('bkash_payment_id')->label(__('bKash paymentId'))->placeholder('—'),
                TextEntry::make('failure_reason')->label(__('Failure reason'))->placeholder('—'),
                TextEntry::make('note')->label(__('Note'))->placeholder('—'),
            ]),
        ]);
    }
}
