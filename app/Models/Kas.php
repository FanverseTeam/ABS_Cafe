<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model dasar untuk mencatat seluruh transaksi kas (kas masuk, kas keluar, dan penyesuaian).
 */
class Kas extends Model
{
    use HasFactory;

    /**
     * Nama tabel database yang digunakan oleh model ini.
     *
     * @var string
     */
    protected $table = 'kas';

    /**
     * Daftar atribut yang dapat diisi secara massal (mass assignment).
     *
     * @var list<string>
     */
    protected $fillable = [
        'shift_id',
        'user_id',
        'type',
        'amount',
        'reason',
    ];

    /**
     * Konversi tipe data atribut model secara otomatis.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'amount' => 'decimal:2',
    ];

    /**
     * Relasi ke shift kasir yang terkait dengan catatan kas ini.
     */
    public function shift(): BelongsTo
    {
        return $this->belongsTo(CashShift::class, 'shift_id');
    }

    /**
     * Alias relasi ke shift kasir yang terkait dengan catatan kas ini.
     */
    public function cashShift(): BelongsTo
    {
        return $this->belongsTo(CashShift::class, 'shift_id');
    }

    /**
     * Alias relasi ke shift kasir penerima penyesuaian kas.
     */
    public function appliedShift(): BelongsTo
    {
        return $this->belongsTo(CashShift::class, 'shift_id');
    }

    /**
     * Relasi ke pengguna yang mencatat transaksi kas ini.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Query scope untuk memfilter catatan pergerakan kas (masuk dan keluar).
     */
    public function scopeMovements(Builder $query): Builder
    {
        return $query->whereIn('type', ['masuk', 'keluar']);
    }

    /**
     * Query scope untuk memfilter catatan penyesuaian kas.
     */
    public function scopeAdjustments(Builder $query): Builder
    {
        return $query->where('type', 'penyesuaian');
    }

    /**
     * Query scope untuk memfilter penyesuaian kas yang belum diterapkan ke shift mana pun.
     */
    public function scopeUnapplied(Builder $query): Builder
    {
        return $query->where('type', 'penyesuaian')->whereNull('shift_id');
    }

    /**
     * Query scope untuk memfilter catatan kas masuk.
     */
    public function scopeIn(Builder $query): Builder
    {
        return $query->where('type', 'masuk');
    }

    /**
     * Query scope untuk memfilter catatan kas keluar.
     */
    public function scopeOut(Builder $query): Builder
    {
        return $query->where('type', 'keluar');
    }

    /**
     * Memeriksa apakah catatan kas ini bertipe penyesuaian.
     */
    public function isAdjustment(): bool
    {
        return $this->type === 'penyesuaian';
    }

    /**
     * Memeriksa apakah catatan kas ini bertipe pergerakan kas (masuk atau keluar).
     */
    public function isMovement(): bool
    {
        return in_array($this->type, ['masuk', 'keluar'], true);
    }

    /**
     * Mengembalikan label dan warna badge sesuai tipe transaksi kas.
     *
     * @return array{label: string, color: string}
     */
    public function typeBadge(): array
    {
        return match ($this->type) {
            'masuk' => ['label' => 'Kas Masuk', 'color' => 'success'],
            'keluar' => ['label' => 'Kas Keluar', 'color' => 'danger'],
            default => ['label' => 'Penyesuaian', 'color' => 'warning'],
        };
    }
}
