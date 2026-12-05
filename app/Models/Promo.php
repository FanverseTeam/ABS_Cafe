<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Model untuk mengelola program promo, diskon, dan kuota penggunaannya pada pesanan.
 */
class Promo extends Model
{
    use HasFactory;

    /**
     * Nama tabel database yang digunakan oleh model ini.
     *
     * @var string
     */
    protected $table = 'promo';

    /**
     * Daftar atribut yang dapat diisi secara massal (mass assignment).
     *
     * @var list<string>
     */
    protected $fillable = [
        'title',
        'code',
        'description',
        'type',
        'value',
        'applies_to',
        'target_category_id',
        'target_menu_id',
        'start_date',
        'end_date',
        'banner',
        'is_active',
        'min_spend',
        'quota',
    ];

    /**
     * Konversi tipe data atribut model secara otomatis.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'value' => 'decimal:2',
        'min_spend' => 'decimal:2',
        'is_active' => 'boolean',
        'start_date' => 'date',
        'end_date' => 'date',
        'quota' => 'integer',
    ];

    /**
     * Relasi ke kategori target apabila promo berlaku khusus kategori tertentu.
     */
    public function targetCategory(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'target_category_id');
    }

    /**
     * Relasi ke menu target apabila promo berlaku khusus menu tertentu.
     */
    public function targetMenu(): BelongsTo
    {
        return $this->belongsTo(Menu::class, 'target_menu_id');
    }

    /**
     * Relasi ke seluruh pesanan yang menggunakan promo ini.
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Accessor untuk menentukan label status promo berdasarkan flag aktif dan rentang tanggal.
     */
    public function getStatusLabelAttribute(): string
    {
        $today = now()->startOfDay();
        if (! $this->is_active) {
            return 'nonaktif';
        }
        if ($today->lt($this->start_date)) {
            return 'terjadwal';
        }
        if ($today->gt($this->end_date)) {
            return 'berakhir';
        }

        return 'berjalan';
    }

    /**
     * Query scope untuk memfilter promo yang sedang aktif dan berada dalam periode berlaku.
     */
    public function scopeRunning(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->whereDate('start_date', '<=', now())
            ->whereDate('end_date', '>=', now());
    }

    /**
     * Memeriksa apakah promo sedang aktif dan berlaku pada hari ini.
     */
    public function isRunning(): bool
    {
        return $this->is_active
            && $this->start_date <= now()->startOfDay()
            && $this->end_date >= now()->startOfDay();
    }

    /**
     * Menghitung jumlah pemakaian promo pada pesanan yang tidak dibatalkan.
     */
    public function usedCount(): int
    {
        return $this->orders()->where('payment_status', '!=', 'dibatalkan')->count();
    }

    /**
     * Menghitung sisa kuota promo yang masih tersedia, atau null jika tanpa batas kuota.
     */
    public function remainingQuota(): ?int
    {
        if ($this->quota === null) {
            return null;
        }

        return max(0, $this->quota - $this->usedCount());
    }

    /**
     * Memeriksa apakah promo memberikan potongan harga (bukan tipe non_diskon).
     */
    public function hasDiscount(): bool
    {
        return $this->type !== 'non_diskon';
    }

    /**
     * Mengembalikan label nilai atau jenis promo dalam format yang mudah dibaca.
     */
    public function typeLabel(): string
    {
        return match ($this->type) {
            'persen' => rtrim(rtrim(number_format((float) $this->value, 2, '.', ''), '0'), '.').'%',
            'nominal' => 'Rp '.number_format((float) $this->value, 0, ',', '.'),
            'buy_x_get_y' => 'Beli 2 Gratis 1',
            'non_diskon' => 'Promo Spesial',
            default => ucfirst((string) $this->type),
        };
    }
}
