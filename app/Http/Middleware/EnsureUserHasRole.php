<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware pembatasan akses route berdasarkan peran pengguna.
 *
 * Memverifikasi status autentikasi, keaktifan akun, dan kecocokan peran utama
 * terhadap daftar peran yang diizinkan pada parameter middleware.
 */
class EnsureUserHasRole
{
    /**
     * Batasi akses route hanya untuk peran tertentu, mis. `role:owner`.
     * Guest diarahkan ke halaman login peran terkait; peran yang tidak cocok
     * mendapat halaman 403 yang ramah.
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        // Arahkan tamu ke halaman login yang sesuai dengan peran target route
        if (! Auth::check()) {
            $loginRoute = match (true) {
                in_array('kasir', $roles, true) => 'kasir.login',
                in_array('owner', $roles, true) => 'owner.login',
                default => 'admin.login',
            };

            return redirect()->route($loginRoute)
                ->with('error', 'Silakan masuk terlebih dahulu untuk melanjutkan.');
        }

        $user = Auth::user();

        // Logout paksa apabila status akun pengguna tidak lagi aktif
        if ($user->status !== 'aktif') {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->with('error', 'Akun Anda sedang dinonaktifkan. Hubungi administrator.');
        }

        // Tolak akses dengan kode 403 jika peran utama pengguna tidak termasuk yang diizinkan
        if (! in_array($user->primaryRole(), $roles, true)) {
            abort(403, 'Anda tidak memiliki hak akses ke halaman ini.');
        }

        return $next($request);
    }
}
