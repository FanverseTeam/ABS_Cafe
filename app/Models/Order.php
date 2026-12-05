<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Model untuk merepresentasikan pesanan pelanggan baik dari kasir offline maupun web.
 */
class Order extends Model
{
    use HasFactory;

    /**
     * Nama tabel database yang digunakan oleh model ini.
     *
     * @var string
     */
    protected $table = 'pesanan';

    /**
     * Pemetaan label sumber pesanan yang dapat dibaca pengguna.
     *
     * @var array<string, string>
     */
    public const SOURCE_LABELS = [
        'offline' => 'Offline',
        'web' => 'Web',
    ];

    /**
     * Daftar atribut yang dapat diisi secara massal (mass assignment).
     *
     * @var list<string>
     */
    protected $fillable = [
        'order_code',
        'customer_name',
        'customer_phone',
        'customer_email',
        'table_number',
        'order_type',
        'source',
        'subtotal',
        'tax',
        'service_charge',
        'discount',
        'promo_id',
        'applied_promos',
        'total',
        'payment_method',
        'payment_status',
        'order_status',
        'cashier_name',
        'cashier_id',
        'cash_shift_id',
        'paid_at',
        'received_at',
        'cancel_reason',
    ];

    /**
     * Konversi tipe data atribut model secara otomatis.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'subtotal' => 'decimal:2',
        'tax' => 'decimal:2',
        'service_charge' => 'decimal:2',
        'discount' => 'decimal:2',
        'total' => 'decimal:2',
        'table_number' => 'integer',
        'applied_promos' => 'array',
        'paid_at' => 'datetime',
        'received_at' => 'datetime',
    ];

    /**
     * Relasi ke daftar item menu di dalam pesanan ini.
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Menghasilkan ringkasan label promo yang diterapkan pada pesanan (mendukung multi-promo maupun promo tunggal).
     */
    public function promoSummaryLabel(): string
    {
        $list = $this->applied_promos;
        if (is_array($list) && count($list) > 0) {
            return collect($list)
                ->map(fn ($p) => ($p['title'] ?? 'Promo').(! empty($p['code']) ? ' ('.$p['code'].')' : ''))
                ->implode(' + ');
        }

        if ($this->promo) {
            return $this->promo->title.($this->promo->code ? ' ('.$this->promo->code.')' : '');
        }

        return '';
    }

    /**
     * Relasi ke riwayat perubahan status pesanan yang diurutkan secara kronologis.
     */
    public function timelines(): HasMany
    {
        return $this->hasMany(OrderTimeline::class)->orderBy('logged_at', 'asc');
    }

    /**
     * Relasi ke daftar catatan pembayaran yang terkait dengan pesanan ini.
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * Relasi ke promo utama yang digunakan pada pesanan ini.
     */
    public function promo(): BelongsTo
    {
        return $this->belongsTo(Promo::class);
    }

    /**
     * Relasi ke pengguna (kasir) yang menangani pesanan ini.
     */
    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cashier_id');
    }

    /**
     * Relasi ke sesi shift kasir tempat pesanan ini diproses.
     */
    public function cashShift(): BelongsTo
    {
        return $this->belongsTo(CashShift::class, 'cash_shift_id');
    }

    /**
     * Nama kasir efektif (nama penjaga kasir atau nama user kasir).
     */
    public function cashierLabel(): string
    {
        return $this->cashier_name ?: ($this->cashier?->name ?: 'Kasir');
    }

    /**
     * Memeriksa apakah pembayaran pesanan sudah lunas.
     */
    public function isPaid(): bool
    {
        return $this->payment_status === 'lunas';
    }

    /**
     * Memeriksa apakah pesanan atau pembayarannya berstatus dibatalkan.
     */
    public function isCancelled(): bool
    {
        return in_array($this->payment_status, ['dibatalkan'], true) || $this->order_status === 'dibatalkan';
    }

    /**
     * Mengembalikan label sumber pesanan yang mudah dibaca.
     */
    public function sourceLabel(): string
    {
        return self::SOURCE_LABELS[$this->source] ?? ucfirst((string) $this->source);
    }

    /**
     * Mengembalikan label tipe pesanan (Dine-in atau Take-away).
     */
    public function orderTypeLabel(): string
    {
        return $this->order_type === 'take_away' ? 'Take-away' : 'Dine-in';
    }

    /**
     * Mengembalikan label metode pembayaran yang mudah dibaca.
     */
    public function paymentMethodLabel(): string
    {
        return match ($this->payment_method) {
            'tunai' => 'Tunai',
            'qris' => 'QRIS',
            'debit' => 'Kartu Debit',
            'transfer' => 'Transfer Bank',
            'ewallet' => 'E-Wallet',
            default => ucfirst((string) $this->payment_method),
        };
    }

    /**
     * Mengembalikan label dan warna badge untuk status pesanan saat ini.
     *
     * @return array{label: string, color: string}
     */
    public function orderStatusBadge(): array
    {
        if ($this->isCancelled()) {
            return ['label' => 'Dibatalkan', 'color' => 'danger'];
        }

        return match ($this->order_status) {
            'baru', 'menunggu' => ['label' => 'Menunggu', 'color' => 'warning'],
            'diterima' => ['label' => 'Diterima', 'color' => 'info'],
            'diproses' => ['label' => 'Diproses', 'color' => 'warning'],
            'siap' => ['label' => 'Siap / Disajikan', 'color' => 'info'],
            'selesai' => ['label' => 'Selesai', 'color' => 'success'],
            'dibatalkan' => ['label' => 'Dibatalkan', 'color' => 'danger'],
            default => ['label' => ucfirst((string) $this->order_status), 'color' => 'muted'],
        };
    }

    /**
     * Mengembalikan label dan warna badge untuk status pembayaran pesanan.
     *
     * @return array{label: string, color: string}
     */
    public function paymentStatusBadge(): array
    {
        return match ($this->payment_status) {
            'lunas' => ['label' => 'Lunas', 'color' => 'success'],
            'menunggu_pembayaran' => ['label' => 'Belum Dibayar', 'color' => 'warning'],
            'dibatalkan' => ['label' => 'Dibatalkan', 'color' => 'danger'],
            default => ['label' => ucfirst((string) $this->payment_status), 'color' => 'muted'],
        };
    }

    /**
     * Query scope untuk pesanan yang belum dibayar dan tidak dibatalkan.
     *
     * @param  \Illuminate\Database\Eloquent\Builder<\App\Models\Order>  $query
     * @return \Illuminate\Database\Eloquent\Builder<\App\Models\Order>
     */
    public function scopeUnpaid($query)
    {
        return $query->where('payment_status', 'menunggu_pembayaran')
            ->where('order_status', '!=', 'dibatalkan');
    }

    /**
     * Query scope untuk pesanan yang masih berjalan (belum selesai dan belum dibatalkan).
     *
     * @param  \Illuminate\Database\Eloquent\Builder<\App\Models\Order>  $query
     * @return \Illuminate\Database\Eloquent\Builder<\App\Models\Order>
     */
    public function scopeActive($query)
    {
        return $query->where('order_status', '!=', 'dibatalkan')
            ->where('order_status', '!=', 'selesai');
    }

    /**
     * Scope untuk membatasi pesanan khusus pada hari ini saja (tanggal saat ini).
     *
     * @param  \Illuminate\Database\Eloquent\Builder<\App\Models\Order>  $query
     * @return \Illuminate\Database\Eloquent\Builder<\App\Models\Order>
     */
    public function scopeToday($query)
    {
        return $query->whereDate('created_at', today());
    }

    /**
     * Scope untuk pesanan yang masuk ke daftar kasir (semua pesanan offline/POS, dan pesanan web termasuk status 'baru').
     *
     * @param  \Illuminate\Database\Eloquent\Builder<\App\Models\Order>  $query
     * @return \Illuminate\Database\Eloquent\Builder<\App\Models\Order>
     */
    public function scopeForKasir($query)
    {
        return $query->where(function ($q) {
            $q->where('source', '!=', 'web')
                ->orWhereIn('order_status', ['baru', 'diterima', 'diproses', 'siap', 'selesai']);
        });
    }

    /**
     * Mengambil data pembayaran terbaru untuk pesanan ini.
     */
    public function latestPayment(): ?Payment
    {
        return $this->payments()->latest('id')->first();
    }

    /**
     * Ringkasan "metode + status" untuk tautan cetak ulang.
     */
    public function payMethodReceipt(): string
    {
        $p = $this->latestPayment();

        return $p
            ? $p->methodLabel().' &bull; Lunas '.($p->paid_at?->format('d/m/y H:i') ?? $this->paid_at?->format('d/m/y H:i') ?? '-')
            : $this->paymentMethodLabel().' &bull; '.$this->paymentStatusBadge()['label'];
    }

    /**
     * Mengembalikan nominal uang tunai yang diterima pada pembayaran terbaru.
     */
    public function paymentCashReceived(): float
    {
        return (float) ($this->latestPayment()?->cash_received ?? $this->total);
    }

    /**
     * Mengembalikan nominal kembalian pada pembayaran terbaru.
     */
    public function paymentChange(): float
    {
        return (float) ($this->latestPayment()?->change_given ?? 0);
    }

    /**
     * URL yang dibuka kasir saat memindai QR Code pesanan pelanggan.
     */
    public function cashierScanUrl(): string
    {
        $baseUrl = CafeSetting::get('order_base_url');
        if ($baseUrl) {
            return rtrim($baseUrl, '/').'/kasir/pesanan/scan/'.urlencode($this->order_code);
        }

        return route('kasir.orders.scan', ['code' => $this->order_code]);
    }

    /**
     * URL API QR Code yang di-generate untuk pesanan ini.
     */
    public function qrCodeApiUrl(int $size = 300): string
    {
        return 'https://api.qrserver.com/v1/create-qr-code/?size='.$size.'x'.$size.'&data='.urlencode($this->cashierScanUrl());
    }
}
