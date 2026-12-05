<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;

/**
 * Mengelola proses autentikasi (login, logout, dan pengalihan portal) untuk pengguna internal.
 */
class LoginController extends Controller
{
    /**
     * Portal dashboard per peran. Peran yang belum memiliki portal (mis. kasir)
     * belum bisa masuk melalui login terpadu ini.
     *
     * @var array<string, array{label: string}>
     */
    public const ROLES = [
        'admin' => ['label' => 'Administrator'],
        'owner' => ['label' => 'Owner'],
        'kasir' => ['label' => 'Kasir'],
    ];

    /**
     * Menampilkan halaman login atau mengarahkan pengguna yang sudah masuk ke dashboard masing-masing.
     */
    public function show(Request $request)
    {
        if (Auth::check()) {
            $user = Auth::user();

            // Jika akun dinonaktifkan saat sesi masih aktif, paksa logout dan bersihkan cookie
            if ($user->status !== 'aktif') {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                $recallerName = Auth::guard()->getRecallerName();
                Cookie::queue(Cookie::forget($recallerName));

                return view('auth.login')->with('error', 'Akun Anda sedang dinonaktifkan. Hubungi administrator.');
            }

            return redirect($this->dashboardFor($user));
        }

        return view('auth.login');
    }

    /**
     * Memproses kredensial login, memvalidasi status dan peran akun, lalu membuat sesi baru.
     */
    public function login(Request $request)
    {
        // Validasi input username dan kata sandi wajib diisi
        $request->validate([
            'login' => 'required|string',
            'password' => 'required|string',
        ], [
            'login.required' => 'Username wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        // Normalisasi username ke huruf kecil tanpa spasi di tepi
        $login = trim($request->input('login'));
        $loginLower = strtolower($login);

        $credentials = [
            'username' => $loginLower,
            'password' => $request->input('password'),
        ];

        $remember = $request->boolean('remember');
        $recallerName = Auth::guard()->getRecallerName();
        $hadRememberCookie = $request->cookies->has($recallerName);

        // Kasir: tidak ada batas waktu time out. Otomatis aktifkan remember agar sesi tetap ada.
        $targetUser = User::where('username', $loginLower)->first();
        if ($targetUser && $targetUser->primaryRole() === 'kasir') {
            $remember = true;
        }

        if (! Auth::attempt($credentials, $remember)) {
            return back()->withInput()
                ->with('error', 'Username atau kata sandi salah.');
        }

        $user = Auth::user();

        // Tolak login jika status akun tidak aktif
        if ($user->status !== 'aktif') {
            Auth::logout();

            return back()->withInput()
                ->with('error', 'Akun Anda sedang dinonaktifkan. Hubungi administrator.');
        }

        // Peran tanpa portal belum bisa masuk.
        if (! array_key_exists($user->primaryRole(), self::ROLES)) {
            Auth::logout();

            return back()->withInput()
                ->with('error', 'Modul untuk peran ini belum tersedia. Fitur ini akan segera hadir.');
        }

        if ($user->primaryRole() === 'kasir') {
            $remember = true;
        }

        // Hapus cookie remember jika pengguna tidak memilih ingat saya
        if (! $remember) {
            if ($hadRememberCookie) {
                Cookie::queue(Cookie::forget($recallerName));
            }

            if (! empty($user->getRememberToken())) {
                $user->setRememberToken(Str::random(60));
                $user->save();
            }
        }

        $user->update(['last_login_at' => now()]);

        // Catat aktivitas login ke log sistem
        ActivityLog::create([
            'user_name' => $user->name,
            'role' => $user->primaryRole(),
            'activity' => ucfirst($user->primaryRole())." {$user->name} berhasil masuk ke dashboard",
            'activity_type' => 'sistem',
            'ip_address' => $request->ip(),
        ]);

        // Regenerasi ID sesi untuk mencegah session fixation dan simpan waktu aktivitas terakhir
        $request->session()->regenerate();
        $request->session()->put('last_activity_time', now()->timestamp);

        return redirect($this->dashboardFor($user))
            ->with('success', 'Selamat datang kembali di ABS Cafe!');
    }

    /**
     * Mengeluarkan pengguna dari sistem, mencatat log aktivitas, dan membersihkan sesi serta cookie.
     */
    public function logout(Request $request)
    {
        $role = 'admin';

        if (Auth::check()) {
            $user = Auth::user();
            $role = $user->primaryRole();

            ActivityLog::create([
                'user_name' => $user->name,
                'role' => $role,
                'activity' => ucfirst($role).' '.$user->name.' keluar dari sistem',
                'activity_type' => 'sistem',
                'ip_address' => $request->ip(),
            ]);

            Auth::logout();
        } else {
            Auth::logout();
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $recallerName = Auth::guard()->getRecallerName();
        Cookie::queue(Cookie::forget($recallerName));

        return redirect()->route('login')->with('success', 'Anda telah berhasil keluar.');
    }

    /**
     * Menentukan URL dashboard tujuan berdasarkan peran utama pengguna.
     */
    public static function dashboardFor(User $user): string
    {
        return match ($user->primaryRole()) {
            'owner' => route('owner.dashboard'),
            'admin' => route('admin.dashboard'),
            'kasir' => route('kasir.dashboard'),
            default => route('login'),
        };
    }
}
