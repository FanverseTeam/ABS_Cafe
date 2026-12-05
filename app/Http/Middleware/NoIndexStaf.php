<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware penambah header HTTP `X-Robots-Tag` untuk halaman portal staf.
 *
 * Mencegah mesin pencari mengindeks atau mengikuti tautan di area login dan back-office staf.
 */
class NoIndexStaf
{
    /**
     * Menambahkan header `X-Robots-Tag: noindex, nofollow` pada respons.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');

        return $response;
    }
}
