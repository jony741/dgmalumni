<?php

namespace App\Console\Commands;

use App\Models\BkashApiLog;
use App\Services\Bkash\BkashClient;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('bkash:evidence {--path= : Where to save the file (default: storage/app/bkash-evidence-<date>.json)}')]
#[Description('Export sample bKash API requests/responses (secrets hidden) for bKash\'s sandbox validation step')]
class BkashEvidence extends Command
{
    private const ENDPOINTS = ['grant_token', 'create', 'execute', 'query', 'search'];

    public function handle(): int
    {
        $samples = [];
        $missing = [];

        foreach (self::ENDPOINTS as $endpoint) {
            $log = BkashApiLog::where('endpoint', $endpoint)->where('http_status', 200)->latest('id')
                ->get()->first(fn (BkashApiLog $l) => ! isset($l->response['externalCode']));

            $log ? $samples[$endpoint] = self::entry($log) : $missing[] = $endpoint;
        }

        $error = BkashApiLog::latest('id')->get()->first(fn (BkashApiLog $l) => isset($l->response['externalCode']));

        if ($error) {
            $samples['error_example'] = self::entry($error);
        }

        $document = [
            'merchant' => config('app.name'),
            'product' => 'Dynamic Charging – Payment Only (mode '.config('bkash.mode').')',
            'base_url' => config('bkash.base_url'),
            'generated_at' => now()->toIso8601String(),
            'note' => 'Credentials and tokens are replaced with [redacted].',
            'samples' => $samples,
        ];

        $path = $this->option('path') ?: storage_path('app/bkash-evidence-'.now()->format('Ymd-His').'.json');
        file_put_contents($path, json_encode($document, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        $this->info('Saved: '.$path);
        $this->line('Included: '.implode(', ', array_keys($samples)));

        if ($missing !== []) {
            $this->warn('No successful call yet for: '.implode(', ', $missing).'. Make a sandbox payment (and run bkash:search <TrxID>) first.');

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    /**
     * @return array<string, mixed>
     */
    private static function entry(BkashApiLog $log): array
    {
        return [
            'api' => $log->endpoint,
            'path' => config('bkash.endpoints.'.$log->endpoint),
            'called_at' => $log->created_at?->toIso8601String(),
            'http_status' => $log->http_status,
            'duration_ms' => $log->duration_ms,
            // Logs are redacted when written; redact again in case of older rows.
            'request' => BkashClient::redact((array) $log->request),
            'response' => BkashClient::redact((array) $log->response),
        ];
    }
}
