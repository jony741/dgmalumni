<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The admin panel speaks the language the signed-in admin picked (Bangla by default).
 * Before login it uses the language chosen last in this browser.
 */
class SetAdminLocale
{
    public const LOCALES = ['bn' => 'বাংলা', 'en' => 'English'];

    public const SESSION_KEY = 'admin_locale';

    public function handle(Request $request, Closure $next): Response
    {
        app()->setLocale(self::current());

        return $next($request);
    }

    public static function current(): string
    {
        $locale = auth()->user()?->locale ?? session(self::SESSION_KEY, 'bn');

        return array_key_exists($locale, self::LOCALES) ? $locale : 'bn';
    }
}
