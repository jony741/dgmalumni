<?php

namespace App\Services\Bkash;

use RuntimeException;

/**
 * bKash answered with an error (HTTP error, or an error code in the body).
 */
class BkashException extends RuntimeException
{
    /**
     * @param  array<string, mixed>  $response
     */
    public function __construct(
        string $message,
        public readonly ?string $bkashCode = null,
        public readonly ?string $messageBn = null,
        public readonly array $response = [],
    ) {
        parent::__construct($message);
    }
}
