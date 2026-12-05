<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware autentikasi khusus area back-office Admin.
 *
 * Memastikan pengguna sudah login, berstatus aktif, dan memiliki peran utama `admin`.
 */
class AdminAuth
{
    /**
     * Memeriksa autentikasi, status aktif, dan peran admin pada permintaan masuk.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Tolak tamu yang belum login dan arahkan ke halaman login admin
        if (! Auth::check()) {
            return redirect()->route('admin.login')->with('error', 'Silakan masuk terlebih dahulu untuk mengakses halaman admin.');
        }

        $user = Auth::user();

        // Putuskan sesi jika akun pengguna telah dinonaktifkan
        if ($user->status !== 'aktif') {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('error', 'Akun Anda sedang dinonaktifkan. Hubungi administrator.');
        }

        // Pastikan hanya pengguna dengan peran utama 'admin' yang boleh lanjut
        if ($user->primaryRole() !== 'admin') {
            Auth::logout();

            return redirect()->route('admin.login')->with('error', 'Akses ditolak. Hanya peran Admin yang dapat mengakses back-office ini.');
        }

        return $next($request);
    }
}
