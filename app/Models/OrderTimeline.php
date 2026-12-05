<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model untuk mencatat riwayat perubahan status dan aktivitas pada pesanan.
 */
class OrderTimeline extends Model
{
    use HasFactory;

    /**
     * Nama tabel database yang digunakan oleh model ini.
     *
     * @var string
     */
    protected $table = 'pesanan_riwayat';

    /**
     * Menonaktifkan kolom created_at dan updated_at bawaan karena tabel memakai logged_at.
     *
     * @var bool
     */
    public $timestamps = false;

    /**
     * Daftar atribut yang dapat diisi secara massal (mass assignment).
     *
     * @var list<string>
     */
    protected $fillable = [
        'order_id',
        'status',
        'actor',
        'description',
        'logged_at',
    ];

    /**
     * Konversi tipe data atribut model secara otomatis.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'logged_at' => 'datetime',
    ];

    /**
     * Relasi ke pesanan yang memiliki riwayat status ini.
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
