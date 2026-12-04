<?php

namespace App\Http\Middleware;

use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetApiLocale
{
    public const SUPPORTED_LOCALES = ['ar', 'en'];
    public const DEFAULT_LOCALE = 'ar';

    /**
     * Resolve and apply the API locale ('ar' or 'en') for the incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $locale = self::resolveLocale($request);

        app()->setLocale($locale);
        Carbon::setLocale($locale);

        $response = $next($request);

        $response->headers->set('Content-Language', $locale);

        return $response;
    }

    public static function resolveLocale(Request $request): string
    {
        $raw = $request->input('lang')
            ?? $request->query('lang')
            ?? $request->header('X-Lang');

        if (is_string($raw)) {
            $normalized = mb_strtolower(trim($raw));
            if ($normalized === 'en' || str_starts_with($normalized, 'en-') || str_starts_with($normalized, 'en_')) {
                return 'en';
            }
        }

        return self::DEFAULT_LOCALE;
    }
}
