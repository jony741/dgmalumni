<?php

namespace App\Console\Commands;

use App\Services\Bkash\BkashClient;
use App\Services\Bkash\BkashException;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('bkash:search {trxID : bKash transaction ID}')]
#[Description('Look up a bKash transaction by its trxID')]
class BkashSearchTransaction extends Command
{
    public function handle(BkashClient $bkash): int
    {
        try {
            $result = $bkash->searchTransaction((string) $this->argument('trxID'));
        } catch (BkashException $e) {
            $this->error("bKash: {$e->getMessage()} ({$e->bkashCode})");

            return self::FAILURE;
        }

        $this->table(['Field', 'Value'], collect($result)->map(fn ($v, $k) => [$k, is_scalar($v) ? (string) $v : json_encode($v)])->values()->all());

        return self::SUCCESS;
    }
}
