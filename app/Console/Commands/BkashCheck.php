<?php

namespace App\Console\Commands;

use App\Services\Bkash\BkashClient;
use App\Services\Bkash\BkashException;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Support\Facades\Cache;
use Throwable;

#[Signature('bkash:check {--live : Also log in to bKash once to prove the credentials work (uses 1 of the 2 logins bKash allows per hour)}')]
#[Description('Go-live readiness check for bKash payments')]
class BkashCheck extends Command
{
    private int $failures = 0;

    public function handle(Schedule $schedule): int
    {
        $config = (array) config('bkash');
        $production = app()->isProduction();
        $url = (string) $config['base_url'];
        $sandbox = BkashClient::isSandboxUrl($url);

        $this->line('Environment: <options=bold>'.app()->environment().'</> · bKash: <options=bold>'.($sandbox ? 'SANDBOX' : 'PRODUCTION').'</> ('.$url.')');
        $this->newLine();

        $this->check('Payments switched on (BKASH_ENABLED)', (bool) $config['enabled']);

        foreach (['username', 'password', 'app_key', 'app_secret'] as $key) {
            $value = (string) ($config[$key] ?? '');
            $shown = in_array($key, ['password', 'app_secret'], true) ? mb_strlen($value).' characters' : self::mask($value);
            $this->check('BKASH_'.strtoupper($key).' set', $value !== '', $value !== '' ? $shown : 'missing');
        }

        $this->check('bKash address is https', str_starts_with($url, 'https://'));
        $this->check('bKash address matches environment', ! ($production && $sandbox),
            $production && $sandbox ? 'site is in production but BKASH_BASE_URL is the sandbox' : ($sandbox ? 'sandbox (fine for testing)' : 'production'));

        $callback = route('payment.callback');
        $this->check('Return address (callback) is https', str_starts_with($callback, 'https://') || ! $production,
            $callback.(str_starts_with($callback, 'https://') ? '' : ' (http is only OK while testing)'));
        $this->check('APP_DEBUG off in production', ! ($production && config('app.debug')));
        $this->check('Cache supports locks (one token request at a time)', Cache::getStore() instanceof LockProvider, config('cache.default'));

        $scheduled = collect($schedule->events())->contains(fn ($event) => str_contains((string) $event->command, 'bkash:reconcile'));
        $this->check('bkash:reconcile scheduled every 5 minutes', $scheduled);
        $this->line('  <fg=gray>i</> The server also needs the cron line: * * * * * cd '.base_path().' && php artisan schedule:run');

        $upload = self::bytes((string) ini_get('upload_max_filesize'));
        $post = self::bytes((string) ini_get('post_max_size'));
        $this->check('PHP accepts 4 MB photos', $upload >= 5 * 1048576 && $post >= 6 * 1048576,
            'upload_max_filesize='.ini_get('upload_max_filesize').', post_max_size='.ini_get('post_max_size').' (web server may differ from CLI)');

        if ($this->option('live')) {
            try {
                app(BkashClient::class)->token();
                $this->check('Logged in to bKash with these credentials', true);
            } catch (BkashException $e) {
                $this->check('Logged in to bKash with these credentials', false, $e->getMessage().($e->bkashCode ? " ({$e->bkashCode})" : ''));
            } catch (Throwable $e) {
                $this->check('Logged in to bKash with these credentials', false, $e->getMessage());
            }
        } else {
            $this->line('  <fg=gray>–</> Live login not tested (add --live; uses 1 of 2 bKash logins allowed per hour)');
        }

        $this->newLine();

        if ($this->failures > 0) {
            $this->error("{$this->failures} problem(s) to fix before taking payments.");

            return self::FAILURE;
        }

        $this->info('Ready.');

        return self::SUCCESS;
    }

    private function check(string $label, bool $ok, ?string $detail = null): void
    {
        $this->failures += $ok ? 0 : 1;
        $this->line(($ok ? '  <fg=green>✓</> ' : '  <fg=red>✗</> ').$label.($detail ? " <fg=gray>— {$detail}</>" : ''));
    }

    /** Show only enough of a secret to recognise it. */
    public static function mask(string $value): string
    {
        return mb_strlen($value) <= 4 ? '****' : mb_substr($value, 0, 2).str_repeat('•', 6).mb_substr($value, -2);
    }

    private static function bytes(string $value): int
    {
        $number = (int) $value;

        return match (strtoupper(substr(trim($value), -1))) {
            'G' => $number * 1073741824,
            'M' => $number * 1048576,
            'K' => $number * 1024,
            default => $number,
        };
    }
}
