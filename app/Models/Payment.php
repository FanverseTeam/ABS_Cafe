<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model untuk mencatat detail transaksi pembayaran sebuah pesanan.
 */
class Payment extends Model
{
    use HasFactory;

    /**
     * Nama tabel database yang digunakan oleh model ini.
     *
     * @var string
     */
    protected $table = 'pembayaran';

    /**
     * Daftar atribut yang dapat diisi secara massal (mass assignment).
     *
     * @var list<string>
     */
    protected $fillable = [
        'order_id',
        'cashier_id',
        'method',
        'amount',
        'cash_received',
        'change_given',
        'reference',
        'status',
        'paid_at',
    ];

    /**
     * Konversi tipe data atribut model secara otomatis.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'amount' => 'decimal:2',
        'cash_received' => 'decimal:2',
        'change_given' => 'decimal:2',
        'paid_at' => 'datetime',
    ];

    /**
     * Relasi ke pesanan yang dibayar.
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Relasi ke pengguna (kasir) yang memproses pembayaran.
     */
    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cashier_id');
    }

    /**
     * Mengembalikan label metode pembayaran yang mudah dibaca.
     */
    public function methodLabel(): string
    {
        return match ($this->method) {
            'tunai' => 'Tunai',
            'qris' => 'QRIS',
            'debit' => 'Kartu Debit',
            default => ucfirst((string) $this->method),
        };
    }
}
