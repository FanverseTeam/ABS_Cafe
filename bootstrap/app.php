<?php

use App\Http\Middleware\AdminAuth;
use App\Http\Middleware\EnforceRoleSessionTimeout;
use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\NoIndexStaf;
use App\Http\Middleware\RejectEmojiInput;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');

        $middleware->web(append: [
            EnforceRoleSessionTimeout::class,
        ]);

        $middleware->alias([
            'admin.auth' => AdminAuth::class,
            'role' => EnsureUserHasRole::class,
            'reject.emoji' => RejectEmojiInput::class,
            'noindex.staf' => NoIndexStaf::class,
            'role.timeout' => EnforceRoleSessionTimeout::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (PostTooLargeException $e, Request $request) {
            if ($request->expectsJson()) {
                return null;
            }

            // Exception ini terjadi sebelum session aktif, jadi pakai halaman sederhana (bukan flash).
            $html = '<!doctype html><html lang="id"><head><meta charset="utf-8">'
                .'<meta name="viewport" content="width=device-width, initial-scale=1">'
                .'<title>Ukuran data terlalu besar</title></head>'
                .'<body style="font-family:sans-serif;max-width:480px;margin:15vh auto;padding:0 16px;text-align:center">'
                .'<h2>Ukuran data terlalu besar</h2>'
                .'<p>Biasanya karena foto yang diunggah terlalu besar. Gunakan foto yang lebih kecil, lalu coba simpan lagi.</p>'
                .'<p><a href="javascript:history.back()">&larr; Kembali ke formulir</a></p>'
                .'</body></html>';

            return response($html, 413);
        });

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
