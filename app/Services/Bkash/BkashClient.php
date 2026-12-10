<?php

namespace App\Services\Bkash;

use App\Models\BkashApiLog;
use App\Models\Payment;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Thin client for bKash Dynamic Charging (Payment Only, mode 1011).
 *
 * - Every call has a 30 s timeout and requires TLS 1.2+.
 * - The grant token is cached (encrypted) and shared, because bKash allows
 *   at most two Grant Token calls per hour.
 * - Every call is written to bkash_api_logs with secrets redacted.
 */
class BkashClient
{
    private const TOKEN_CACHE_KEY = 'bkash:id_token';

    private const TOKEN_LOCK_KEY = 'bkash:id_token:lock';

    /** Keys whose values must never be stored in logs. */
    private const REDACT = ['app_key', 'app_secret', 'username', 'password', 'id_token', 'access_token', 'refresh_token', 'authorization'];

    /**
     * @param  array<string, mixed>  $config
     */
    public function __construct(private readonly array $config) {}

    /**
     * @return array<string, mixed>
     */
    public function createPayment(Payment $payment, string $payerReference, string $callbackUrl): array
    {
        return $this->call('create', [
            'mode' => $this->config['mode'],
            'payerReference' => $payerReference,
            'callbackURL' => $callbackUrl,
            'amount' => self::formatAmount((float) $payment->amount),
            'currency' => $payment->currency,
            'intent' => $this->config['intent'],
            'merchantInvoiceNumber' => $payment->invoice_number,
        ], $payment);
    }

    /**
     * @return array<string, mixed>
     */
    public function executePayment(Payment $payment): array
    {
        return $this->call('execute', ['paymentId' => $payment->bkash_payment_id], $payment);
    }

    /**
     * @return array<string, mixed>
     */
    public function queryPayment(Payment $payment): array
    {
        return $this->call('query', ['paymentId' => $payment->bkash_payment_id], $payment);
    }

    /**
     * @return array<string, mixed>
     */
    public function searchTransaction(string $trxId): array
    {
        return $this->call('search', ['trxID' => $trxId]);
    }

    /**
     * Return a valid id_token, granting a new one only when the cached one is missing.
     */
    public function token(): string
    {
        if ($cached = $this->cachedToken()) {
            return $cached;
        }

        // Only one request at a time may grant a token; the others wait and reuse it.
        return Cache::lock(self::TOKEN_LOCK_KEY, 40)->block(40, function (): string {
            if ($cached = $this->cachedToken()) {
                return $cached;
            }

            $response = $this->send('grant_token', [
                'app_key' => $this->config['app_key'],
                'app_secret' => $this->config['app_secret'],
            ], [
                'username' => (string) $this->config['username'],
                'password' => (string) $this->config['password'],
            ]);

            $token = $response['id_token'] ?? null;

            if (! is_string($token) || $token === '') {
                throw new BkashException('bKash grant token response had no id_token.');
            }

            $ttl = max(60, (int) ($response['expires_in'] ?? 3600) - (int) $this->config['token_refresh_margin']);
            Cache::put(self::TOKEN_CACHE_KEY, Crypt::encryptString($token), $ttl);

            return $token;
        });
    }

    /**
     * What is wrong with this configuration for taking payments, as readable sentences.
     * In production a sandbox address, a non-https address or a missing credential is never allowed.
     *
     * @param  array<string, mixed>  $config
     * @return list<string>
     */
    public static function configProblems(array $config, bool $production): array
    {
        $problems = [];

        foreach (['username', 'password', 'app_key', 'app_secret'] as $key) {
            if (blank($config[$key] ?? null)) {
                $problems[] = 'BKASH_'.strtoupper($key).' is not set.';
            }
        }

        $url = (string) ($config['base_url'] ?? '');

        if (! str_starts_with($url, 'https://')) {
            $problems[] = 'BKASH_BASE_URL must start with https://.';
        }

        if ($production && self::isSandboxUrl($url)) {
            $problems[] = 'BKASH_BASE_URL is the bKash SANDBOX address, but the site is in production. Use the production URL from bKash.';
        }

        return $problems;
    }

    public static function isSandboxUrl(string $url): bool
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));

        return str_contains($host, 'sandbox') || str_starts_with($host, 'sb');
    }

    /**
     * Refuse to talk to bKash with a configuration that could take real students' money wrongly.
     */
    private function assertUsable(): void
    {
        if (! app()->isProduction()) {
            return;
        }

        $problems = self::configProblems($this->config, true);

        if ($problems !== []) {
            Log::critical('bKash payments blocked: configuration is not ready for production', ['problems' => $problems]);

            throw new BkashException('bKash is not configured for production: '.implode(' ', $problems), 'config');
        }
    }

    public function forgetToken(): void
    {
        Cache::forget(self::TOKEN_CACHE_KEY);
    }

    /**
     * Call an authorised endpoint. If the token was rejected, renew it once and retry.
     *
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     */
    private function call(string $endpoint, array $body, ?Payment $payment = null): array
    {
        // Grant errors (e.g. wrong credentials) propagate directly and are never retried.
        $headers = $this->authHeaders();

        try {
            return $this->send($endpoint, $body, $headers, $payment);
        } catch (BkashException $e) {
            if ($e instanceof BkashTimeoutException || $e->bkashCode !== '401') {
                throw $e;
            }

            $this->forgetToken();

            return $this->send($endpoint, $body, $this->authHeaders(), $payment);
        }
    }

    /**
     * @return array<string, string>
     */
    private function authHeaders(): array
    {
        return [
            'Authorization' => $this->token(),
            'X-APP-Key' => (string) $this->config['app_key'],
        ];
    }

    /**
     * @param  array<string, mixed>  $body
     * @param  array<string, string>  $headers
     * @return array<string, mixed>
     */
    private function send(string $endpoint, array $body, array $headers, ?Payment $payment = null): array
    {
        $this->assertUsable();

        $path = $this->config['endpoints'][$endpoint];
        $started = hrtime(true);

        try {
            $response = Http::baseUrl($this->config['base_url'])
                ->timeout($this->config['timeout'])
                ->connectTimeout($this->config['connect_timeout'])
                ->withOptions(['crypto_method' => STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT]) // TLS 1.2 minimum
                ->acceptJson()
                ->asJson()
                ->withHeaders($headers)
                ->post($path, $body);
        } catch (ConnectionException $e) {
            $this->log($endpoint, $body, null, ['error' => 'no_response', 'message' => $e->getMessage()], $started, $payment);

            throw new BkashTimeoutException("No response from bKash ({$endpoint}).");
        }

        $json = $response->json();
        $json = is_array($json) ? $json : ['raw' => mb_substr($response->body(), 0, 1000)];

        $this->log($endpoint, $body, $response->status(), $json, $started, $payment);

        $errorCode = $json['externalCode'] ?? $json['errorCode'] ?? null;
        $statusCode = $json['statusCode'] ?? null;

        if ($response->failed() || $errorCode !== null || ($statusCode !== null && $statusCode !== '0000')) {
            $code = (string) ($errorCode ?? ($statusCode ?? $response->status()));

            throw new BkashException(
                (string) ($json['errorMessageEn'] ?? $json['errorMessage'] ?? $json['statusMessage'] ?? $json['message'] ?? "bKash {$endpoint} failed (HTTP {$response->status()})"),
                $code,
                $json['errorMessageBn'] ?? null,
                $json,
            );
        }

        return $json;
    }

    /**
     * @param  array<string, mixed>  $request
     * @param  array<string, mixed>  $response
     */
    private function log(string $endpoint, array $request, ?int $status, array $response, int $started, ?Payment $payment): void
    {
        try {
            BkashApiLog::create([
                'payment_id' => $payment?->getKey(),
                'endpoint' => $endpoint,
                'http_status' => $status,
                'request' => self::redact($request),
                'response' => self::redact($response),
                'duration_ms' => (int) ((hrtime(true) - $started) / 1_000_000),
            ]);
        } catch (Throwable $e) {
            // Logging must never break a payment.
            Log::warning('Could not write bKash API log', ['endpoint' => $endpoint, 'error' => $e->getMessage()]);
        }
    }

    /**
     * Recursively replace secret values with "[redacted]".
     *
     * @param  array<mixed>  $data
     * @return array<mixed>
     */
    public static function redact(array $data): array
    {
        foreach ($data as $key => $value) {
            if (is_string($key) && in_array(strtolower($key), self::REDACT, true)) {
                $data[$key] = '[redacted]';
            } elseif (is_array($value)) {
                $data[$key] = self::redact($value);
            }
        }

        return $data;
    }

    public static function formatAmount(float $amount): string
    {
        return rtrim(rtrim(number_format($amount, 2, '.', ''), '0'), '.');
    }

    private function cachedToken(): ?string
    {
        $encrypted = Cache::get(self::TOKEN_CACHE_KEY);

        if (! is_string($encrypted)) {
            return null;
        }

        try {
            return Crypt::decryptString($encrypted);
        } catch (Throwable) {
            $this->forgetToken();

            return null;
        }
    }
}
