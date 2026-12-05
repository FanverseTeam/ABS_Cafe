<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model turunan Kas untuk mencatat pergerakan kas masuk dan kas keluar pada shift.
 *
 * Menggunakan global scope agar query selalu terfilter pada tipe 'masuk' dan 'keluar'.
 */
class CashMovement extends Kas
{
    use HasFactory;

    /**
     * Nama tabel database yang digunakan oleh model ini.
     *
     * @var string
     */
    protected $table = 'kas';

    /**
     * Mendaftarkan global scope dan event model saat proses booting.
     */
    protected static function booted(): void
    {
        // Batasi hasil query hanya untuk pergerakan kas masuk atau keluar
        static::addGlobalScope('movement', function (Builder $builder) {
            $builder->whereIn('type', ['masuk', 'keluar']);
        });

        // Set tipe default ke 'keluar' apabila belum diisi saat pembuatan data
        static::creating(function ($model) {
            if (empty($model->type)) {
                $model->type = 'keluar';
            }
        });
    }

    /**
     * Accessor untuk mendapatkan ID shift kasir dari kolom shift_id.
     *
     * @return mixed
     */
    public function getCashShiftIdAttribute()
    {
        return $this->attributes['shift_id'] ?? null;
    }

    /**
     * Mutator untuk menetapkan ID shift kasir ke kolom shift_id.
     *
     * @param  mixed  $value
     */
    public function setCashShiftIdAttribute($value): void
    {
        $this->attributes['shift_id'] = $value;
    }

    /**
     * Relasi ke shift kasir yang terkait dengan pergerakan kas ini.
     */
    public function cashShift(): BelongsTo
    {
        return $this->belongsTo(CashShift::class, 'shift_id');
    }
}
