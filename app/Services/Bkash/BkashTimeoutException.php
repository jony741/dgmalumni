<?php

namespace App\Services\Bkash;

/**
 * No response from bKash (timeout or connection failure). The outcome is unknown,
 * so callers must check with Query Payment instead of assuming failure.
 */
class BkashTimeoutException extends BkashException {}
