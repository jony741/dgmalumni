<?php

namespace App\Exports;

use App\Models\Registration;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Registrations as CSV. Starts with a UTF-8 BOM so Excel shows Bangla correctly.
 */
class RegistrationsCsv
{
    private const HEADERS = [
        'Reg No', 'Name', "Father's name", 'Mobile', 'WhatsApp', 'Class', 'Batch', 'Profession',
        'Location', 'Address', 'Source', 'Fee', 'Method', 'Amount', 'TrxID / Receipt',
        'Collected by', 'Registered', 'Paid at', 'Form no', 'Notes',
        // Added later: kept at the end so existing spreadsheets keep their column positions.
        "Mother's name", 'Gender', 'Blood group', 'Organization name', 'Organization address',
    ];

    /**
     * @param  Builder<Registration>|Collection<int, Registration>  $records
     */
    public static function download(Builder|Collection $records, ?string $filename = null): StreamedResponse
    {
        $filename ??= 'registrations-'.now()->format('Y-m-d-His').'.csv';

        return response()->streamDownload(function () use ($records) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, array_map(fn (string $h) => __($h), self::HEADERS), escape: '');

            $write = function (Registration $r) use ($out) {
                fputcsv($out, self::row($r), escape: '');
            };

            if ($records instanceof Builder) {
                $records->with(['collector', 'paidPayment'])->chunk(200, fn ($chunk) => $chunk->each($write));
            } else {
                $records->loadMissing(['collector', 'paidPayment'])->each($write);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @return list<string|null>
     */
    public static function row(Registration $r): array
    {
        $payment = $r->paidPayment;

        return [
            $r->reg_no,
            $r->name,
            $r->father_name,
            $r->phone,
            $r->whatsapp,
            $r->last_class,
            $r->batch,
            $r->profession,
            $r->location,
            $r->address,
            $r->source?->getLabel(),
            $r->payment_status?->getLabel(),
            $payment?->method?->getLabel(),
            $payment ? (string) (float) $payment->amount : null,
            $payment?->trx_id ?? $payment?->receipt_no,
            $r->collector?->name,
            $r->registered_at?->format('Y-m-d'),
            $r->paid_at?->format('Y-m-d H:i'),
            $r->form_no,
            $r->notes,
            $r->mother_name,
            Registration::genderOptions()[$r->gender] ?? $r->gender,
            $r->blood_group,
            $r->organization_name,
            $r->organization_address,
        ];
    }
}
