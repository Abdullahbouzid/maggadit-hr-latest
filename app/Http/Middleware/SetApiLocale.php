<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * API clients pick their own language with `Accept-Language`; anything else
 * (curl, tests, notifications) keeps the application default.
 */
class SetApiLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $requested = strtolower(substr((string) $request->header('Accept-Language', ''), 0, 2));
        $locale = in_array($requested, \App\Http\Middleware\SetLocale::SUPPORTED, true)
            ? $requested
            : (string) config('app.locale');

        app()->setLocale($locale);

        return $next($request);
    }
}
