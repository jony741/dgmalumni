<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Only alumni whose fee is paid (valid registrations) may use this page.
 */
class EnsureRegistrationPaid
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user('alumni')?->isPaid()) {
            return redirect()->route('alumni.me')
                ->with('status_error', 'এই পাতাটি দেখতে আগে নিবন্ধন ফি পরিশোধ করুন।');
        }

        return $next($request);
    }
}
