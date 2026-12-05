<?php

namespace App\Models;

use App\Support\PublicStorage;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

/**
 * Model pengguna autentik untuk akun admin, owner, kasir, dan staf pada tabel pengguna.
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Nama tabel database yang digunakan oleh model ini.
     *
     * @var string
     */
    protected $table = 'pengguna';

    /**
     * Daftar atribut yang dapat diisi secara massal (mass assignment).
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'username',
        'email',
        'phone',
        'password',
        'role',
        'status',
        'avatar',
        'photo_path',
        'is_active',
        'last_login_at',
    ];

    /**
     * Atribut yang disembunyikan saat serialisasi model ke array atau JSON.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Mendefinisikan konversi tipe data atribut model.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Mendaftarkan event lifecycle model untuk rotasi token remember me dan normalisasi username.
     */
    protected static function booted(): void
    {
        static::updating(function (User $user): void {
            // Putar ulang remember_token saat password berubah agar sesi lama tidak berlaku
            if ($user->isDirty('password')) {
                $user->setRememberToken(Str::random(60));
            }

            // Putar ulang remember_token ketika akun dinonaktifkan
            if ($user->isDirty('status') && $user->status !== 'aktif') {
                $user->setRememberToken(Str::random(60));
            }
        });

        static::saving(function (User $user): void {
            if ($user->isDirty('username') && $user->username) {
                $user->username = strtolower(trim($user->username));
            }
        });
    }

    /**
     * Relasi ke daftar log aktivitas yang dilakukan oleh pengguna ini.
     */
    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }

    /**
     * Mengembalikan peran utama pengguna, dengan nilai default 'staf' apabila kosong.
     */
    public function primaryRole(): string
    {
        return ! empty($this->role) ? $this->role : 'staf';
    }

    /**
     * Mengembalikan label peran pengguna yang diformat untuk tampilan UI.
     */
    public function roleLabel(): string
    {
        return match ($this->primaryRole()) {
            'admin' => 'Admin',
            'owner' => 'Owner',
            'kasir' => 'Kasir',
            default => 'Staf',
        };
    }

    /**
     * Mengembalikan URL foto profil pengguna dari avatar eksternal maupun penyimpanan lokal.
     */
    public function photoUrl(): ?string
    {
        if ($this->avatar) {
            return $this->avatar;
        }

        return $this->photo_path ? PublicStorage::url($this->photo_path) : null;
    }

    /**
     * Menghasilkan inisial maksimal dua huruf dari nama pengguna untuk tampilan avatar.
     */
    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim((string) $this->name));

        $initials = collect($parts)
            ->filter()
            ->take(2)
            ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
            ->implode('');

        return $initials !== '' ? $initials : '?';
    }

    /**
     * Memeriksa apakah pengguna memiliki peran admin.
     */
    public function isAdmin(): bool
    {
        return $this->primaryRole() === 'admin';
    }
}
