<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Model untuk merepresentasikan sesi shift kasir beserta ringkasan kas dan transaksi.
 */
class CashShift extends Model
{
    use HasFactory;

    /**
     * Nama tabel database yang digunakan oleh model ini.
     *
     * @var string
     */
    protected $table = 'shift';

    /**
     * Daftar atribut yang dapat diisi secara massal (mass assignment).
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'opened_at',
        'closed_at',
        'opening_cash',
        'opening_cash_source',
        'expected_cash',
        'closing_cash',
        'cash_difference',
        'total_sales',
        'total_transactions',
        'status',
        'is_auto_closed',
        'notes',
    ];

    /**
     * Konversi tipe data atribut model secara otomatis.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'opened_at' => 'datetime',
        'closed_at' => 'datetime',
        'opening_cash' => 'decimal:2',
        'expected_cash' => 'decimal:2',
        'closing_cash' => 'decimal:2',
        'cash_difference' => 'decimal:2',
        'total_sales' => 'decimal:2',
        'total_transactions' => 'integer',
        'is_auto_closed' => 'boolean',
    ];

    /**
     * Relasi ke pengguna (kasir) yang membuka dan menjalankan shift ini.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Relasi ke seluruh pesanan yang diproses selama shift berlangsung.
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'cash_shift_id');
    }

    /**
     * Relasi ke catatan pergerakan kas masuk dan keluar pada shift ini.
     */
    public function cashMovements(): HasMany
    {
        return $this->hasMany(CashMovement::class, 'shift_id');
    }

    /**
     * Relasi ke catatan penyesuaian saldo kas pada shift ini.
     */
    public function adjustments(): HasMany
    {
        return $this->hasMany(CashAdjustment::class, 'shift_id');
    }

    /**
     * Relasi ke seluruh catatan kas (masuk, keluar, maupun penyesuaian) pada shift ini.
     */
    public function kas(): HasMany
    {
        return $this->hasMany(Kas::class, 'shift_id');
    }

    /**
     * Menghasilkan label durasi shift dalam format jam dan menit yang mudah dibaca.
     */
    public function durationLabel(): string
    {
        if (! $this->opened_at || ! $this->closed_at) {
            return $this->opened_at ? 'Sedang berjalan' : '-';
        }

        $minutes = $this->opened_at->diffInMinutes($this->closed_at);
        $hours = intdiv($minutes, 60);
        $mins = $minutes % 60;

        return $hours > 0 ? "{$hours} jam {$mins} mnt" : "{$mins} menit";
    }

    /**
     * Mengembalikan label dan warna badge untuk status shift saat ini.
     *
     * @return array{label: string, color: string}
     */
    public function statusBadge(): array
    {
        return $this->status === 'tutup'
            ? ['label' => 'Ditutup', 'color' => 'muted']
            : ['label' => 'Berjalan', 'color' => 'success'];
    }

    /**
     * Mengembalikan label dan warna badge berdasarkan selisih kas akhir shift.
     *
     * @return array{label: string, color: string}
     */
    public function differenceBadge(): array
    {
        $diff = (float) $this->cash_difference;

        // Toleransi selisih kurang dari 1 dianggap sesuai
        if (abs($diff) < 1) {
            return ['label' => 'Sesuai', 'color' => 'success'];
        }

        return $diff > 0
            ? ['label' => 'Surplus', 'color' => 'warning']
            : ['label' => 'Kurang', 'color' => 'danger'];
    }

    /**
     * Query scope untuk memfilter shift yang dibuka dalam rentang waktu tertentu.
     *
     * @param  \Illuminate\Database\Eloquent\Builder<\App\Models\CashShift>  $query
     * @return \Illuminate\Database\Eloquent\Builder<\App\Models\CashShift>
     */
    public function scopeInPeriod($query, Carbon $start, Carbon $end)
    {
        return $query->whereBetween('opened_at', [$start, $end]);
    }
}
