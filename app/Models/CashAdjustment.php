<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model turunan Kas khusus untuk transaksi penyesuaian saldo kasir.
 *
 * Menggunakan global scope agar query selalu terfilter pada tipe 'penyesuaian'.
 */
class CashAdjustment extends Kas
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
        // Batasi hasil query hanya untuk catatan kas bertipe 'penyesuaian'
        static::addGlobalScope('adjustment', function (Builder $builder) {
            $builder->where('type', 'penyesuaian');
        });

        // Pastikan tipe otomatis diset 'penyesuaian' saat membuat record baru
        static::creating(function ($model) {
            $model->type = 'penyesuaian';
        });
    }

    /**
     * Accessor untuk mendapatkan ID shift tujuan penyesuaian dari kolom shift_id.
     *
     * @return mixed
     */
    public function getAppliedToShiftIdAttribute()
    {
        return $this->attributes['shift_id'] ?? null;
    }

    /**
     * Mutator untuk menetapkan ID shift tujuan penyesuaian ke kolom shift_id.
     *
     * @param  mixed  $value
     */
    public function setAppliedToShiftIdAttribute($value): void
    {
        $this->attributes['shift_id'] = $value;
    }

    /**
     * Relasi ke shift kasir yang menerima penyesuaian kas.
     */
    public function appliedShift(): BelongsTo
    {
        return $this->belongsTo(CashShift::class, 'shift_id');
    }
}
