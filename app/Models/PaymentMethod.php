<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Model untuk mengelola daftar metode pembayaran yang tersedia di kafe.
 */
class PaymentMethod extends Model
{
    use HasFactory;

    /**
     * Nama tabel database yang digunakan oleh model ini.
     *
     * @var string
     */
    protected $table = 'metode_bayar';

    /**
     * Daftar atribut yang dapat diisi secara massal (mass assignment).
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'code',
        'type',
        'description',
        'instructions',
        'is_active',
        'sort_order',
    ];

    /**
     * Konversi tipe data atribut model secara otomatis.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    /**
     * Query scope untuk mengambil metode pembayaran yang aktif dan terurut.
     *
     * @param  \Illuminate\Database\Eloquent\Builder<\App\Models\PaymentMethod>  $query
     * @return \Illuminate\Database\Eloquent\Builder<\App\Models\PaymentMethod>
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true)->orderBy('sort_order');
    }

    /**
     * Mengembalikan nama ikon UI yang sesuai dengan kode metode pembayaran.
     */
    public function icon(): string
    {
        return match ($this->code) {
            'tunai' => 'banknote',
            'qris' => 'qr-code',
            'transfer' => 'building-2',
            'ewallet' => 'smartphone',
            default => 'credit-card',
        };
    }

    /**
     * Accessor untuk mendapatkan nama ikon metode pembayaran.
     */
    public function getIconAttribute(): string
    {
        return $this->icon();
    }
}
