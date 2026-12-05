<?php

namespace App\Services;

use App\Models\CafeSetting;
use App\Models\Menu;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderTimeline;
use App\Models\Promo;
use App\Models\Table;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

/**
 * Layanan inti untuk pengelolaan pesanan: pembuatan kode pesanan, kalkulasi item & promo,
 * perubahan status pesanan, pembatalan/refund, hingga pelepasan meja.
 */
class OrderService
{
    /**
     * Nomor pesanan unik berurutan: #ORD-00001, #ORD-00002, dst.
     */
    public function generateCode(): string
    {
        $last = Order::where('order_code', 'like', '#ORD-%')
            ->lockForUpdate()
            ->orderByDesc('id')
            ->value('order_code');

        $seq = $last ? ((int) substr($last, -5)) + 1 : 1;

        do {
            $code = '#ORD-'.str_pad((string) $seq, 5, '0', STR_PAD_LEFT);
            $seq++;
        } while (Order::where('order_code', $code)->exists());

        return $code;
    }

    /**
     * Hitung subtotal dari payload item (harga diambil ulang dari DB).
     *
     * @param  array<int, array{menu_id: int, quantity: int, notes?: string|null}>  $lines
     * @return array{items: array<int, array<string, mixed>>, subtotal: float}
     */
    public function buildLines(array $lines): array
    {
        $menus = Menu::whereIn('id', collect($lines)->pluck('menu_id')->unique())->get()->keyBy('id');

        $built = [];
        $subtotal = 0.0;

        foreach ($lines as $line) {
            $menu = $menus->get((int) $line['menu_id']);
            if (! $menu) {
                throw ValidationException::withMessages(['cart' => 'Menu tidak ditemukan.']);
            }
            if (! $menu->is_available) {
                throw ValidationException::withMessages(['cart' => "Menu \"{$menu->name}\" sedang habis."]);
            }

            $quantity = max(1, (int) ($line['quantity'] ?? 1));
            $price = (float) $menu->price;

            $lineSubtotal = round($price * $quantity, 2);
            $subtotal += $lineSubtotal;

            $built[] = [
                'menu_id' => $menu->id,
                'name' => $menu->name,
                'price' => $price,
                'quantity' => $quantity,
                'subtotal' => $lineSubtotal,
                'notes' => $line['notes'] ?? null,
            ];
        }

        if (empty($built)) {
            throw ValidationException::withMessages(['cart' => 'Keranjang masih kosong.']);
        }

        return ['items' => $built, 'subtotal' => round($subtotal, 2)];
    }

    /**
     * Cari dan validasi promo berdasarkan kode voucher yang dimasukkan.
     *
     * @throws ValidationException
     */
    public function findPromo(?string $code): ?Promo
    {
        if (! $code) {
            return null;
        }

        $promo = Promo::whereRaw('UPPER(code) = ?', [strtoupper(trim($code))])->first();

        if (! $promo) {
            throw ValidationException::withMessages(['voucher' => 'Kode voucher tidak ditemukan.']);
        }
        if (! $promo->isRunning()) {
            throw ValidationException::withMessages(['voucher' => 'Voucher belum aktif atau sudah berakhir.']);
        }
        if ($promo->remainingQuota() !== null && $promo->remainingQuota() <= 0) {
            throw ValidationException::withMessages(['voucher' => 'Kuota voucher sudah habis.']);
        }

        return $promo;
    }

    /**
     * Cari dan validasi promo berdasarkan ID promo.
     *
     * @throws ValidationException
     */
    public function findPromoById(?int $promoId): ?Promo
    {
        if (! $promoId) {
            return null;
        }

        $promo = Promo::find($promoId);

        if (! $promo) {
            throw ValidationException::withMessages(['voucher' => 'Promo tidak ditemukan.']);
        }
        if (! $promo->isRunning()) {
            throw ValidationException::withMessages(['voucher' => 'Promo belum aktif atau sudah berakhir.']);
        }
        if ($promo->remainingQuota() !== null && $promo->remainingQuota() <= 0) {
            throw ValidationException::withMessages(['voucher' => 'Kuota promo sudah habis.']);
        }

        return $promo;
    }

    /**
     * Cari promo diskon aktif terbaik yang memenuhi syarat untuk keranjang saat ini.
     *
     * @param  array<int, array<string, mixed>>  $items
     */
    public function resolveBestAutoPromo(array $items, float $subtotal): ?Promo
    {
        $candidates = Promo::running()
            ->where('type', '!=', 'non_diskon')
            ->get();

        $bestPromo = null;
        $bestDiscount = 0.0;

        foreach ($candidates as $candidate) {
            if ($candidate->remainingQuota() !== null && $candidate->remainingQuota() <= 0) {
                continue;
            }
            if ($subtotal < (float) $candidate->min_spend) {
                continue;
            }
            if ($this->eligibleSubtotal($candidate, $items) <= 0) {
                continue;
            }

            $discount = $this->computeDiscountAmount($candidate, $items, $subtotal);
            if ($discount > $bestDiscount) {
                $bestDiscount = $discount;
                $bestPromo = $candidate;
            }
        }

        return $bestPromo;
    }

    /**
     * Hitung nominal diskon untuk satu promo tertentu terhadap item dan subtotal pesanan.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @return array{promo: Promo|null, discount: float}
     */
    public function calculateDiscount(?Promo $promo, array $items, float $subtotal): array
    {
        if (! $promo) {
            return ['promo' => null, 'discount' => 0.0];
        }

        if (! $promo->hasDiscount()) {
            return ['promo' => $promo, 'discount' => 0.0];
        }

        if ($subtotal < (float) $promo->min_spend) {
            throw ValidationException::withMessages([
                'voucher' => 'Minimal belanja Rp '.number_format((float) $promo->min_spend, 0, ',', '.').' untuk memakai voucher ini.',
            ]);
        }

        return ['promo' => $promo, 'discount' => $this->computeDiscountAmount($promo, $items, $subtotal)];
    }

    /**
     * Kumpulkan & validasi daftar promo (mendukung combo promo & multi-voucher).
     *
     * @param  array<string, mixed>  $data
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, Promo>
     */
    public function resolvePromosForOrder(array $data, array $items, float $subtotal): array
    {
        $promosById = [];

        if (! empty($data['voucher_codes']) && is_array($data['voucher_codes'])) {
            foreach ($data['voucher_codes'] as $code) {
                $code = trim((string) $code);
                if ($code !== '') {
                    $p = $this->findPromo($code);
                    if ($p) {
                        $promosById[$p->id] = $p;
                    }
                }
            }
        }

        if (! empty($data['voucher'])) {
            $codes = array_filter(array_map('trim', explode(',', (string) $data['voucher'])));
            foreach ($codes as $code) {
                $p = $this->findPromo($code);
                if ($p) {
                    $promosById[$p->id] = $p;
                }
            }
        }

        if (! empty($data['promo_ids']) && is_array($data['promo_ids'])) {
            foreach ($data['promo_ids'] as $id) {
                $id = (int) $id;
                if ($id > 0 && ! isset($promosById[$id])) {
                    $p = $this->findPromoById($id);
                    if ($p) {
                        $promosById[$p->id] = $p;
                    }
                }
            }
        } elseif (! empty($data['promo_id'])) {
            $id = (int) $data['promo_id'];
            if ($id > 0 && ! isset($promosById[$id])) {
                $p = $this->findPromoById($id);
                if ($p) {
                    $promosById[$p->id] = $p;
                }
            }
        }

        // Jika tidak ada promo manual yang dipilih dan fitur promo otomatis tidak dinonaktifkan, pilih promo terbaik
        if (empty($promosById) && empty($data['no_promo'])) {
            $best = $this->resolveBestAutoPromo($items, $subtotal);
            if ($best) {
                $promosById[$best->id] = $best;
            }
        }

        return array_values($promosById);
    }

    /**
     * Hitung total diskon gabungan dari beberapa promo (combo) yang memenuhi syarat.
     *
     * @param  array<int, Promo>  $promos
     * @param  array<int, array<string, mixed>>  $items
     * @return array{discount: float, primary_promo: Promo|null, applied: array<int, array<string, mixed>>}
     */
    public function calculateCombinedDiscount(array $promos, array $items, float $subtotal): array
    {
        $totalDiscount = 0.0;
        $applied = [];
        $primaryPromo = null;

        foreach ($promos as $promo) {
            if (! $promo instanceof Promo) {
                continue;
            }
            ['discount' => $disc] = $this->calculateDiscount($promo, $items, $subtotal);
            if ($disc <= 0) {
                continue;
            }
            $primaryPromo ??= $promo;
            $applied[] = [
                'id' => $promo->id,
                'title' => $promo->title,
                'code' => $promo->code,
                'type' => $promo->type,
                'discount' => round($disc, 2),
            ];
            $totalDiscount += $disc;
        }

        return [
            'discount' => round(min($totalDiscount, $subtotal), 2),
            'primary_promo' => $primaryPromo,
            'applied' => $applied,
        ];
    }

    /**
     * Hitung besaran nominal diskon aktual sesuai tipe promo (persen, nominal, atau buy_x_get_y).
     *
     * @param  array<int, array<string, mixed>>  $items
     */
    private function computeDiscountAmount(Promo $promo, array $items, float $subtotal): float
    {
        $eligible = $this->eligibleSubtotal($promo, $items);

        $discount = match ($promo->type) {
            'persen' => round($eligible * min(100.0, max(0.0, (float) $promo->value)) / 100, 2),
            'nominal' => min(max(0.0, (float) $promo->value), $eligible),
            'buy_x_get_y' => $this->buyXGetYDiscount($promo, $items),
            default => 0.0,
        };

        return round(min($discount, $subtotal), 2);
    }

    /**
     * Hitung subtotal item yang memenuhi syarat cakupan promo (semua, per kategori, atau per menu).
     *
     * @param  array<int, array<string, mixed>>  $items
     */
    private function eligibleSubtotal(Promo $promo, array $items): float
    {
        if ($promo->applies_to === 'kategori' && $promo->target_category_id) {
            $menuIds = Menu::where('category_id', $promo->target_category_id)->pluck('id');

            return (float) collect($items)->whereIn('menu_id', $menuIds)->sum('subtotal');
        }

        if ($promo->applies_to === 'menu' && $promo->target_menu_id) {
            return (float) collect($items)->where('menu_id', $promo->target_menu_id)->sum('subtotal');
        }

        return (float) collect($items)->sum('subtotal');
    }

    /**
     * Hitung diskon promo beli 2 gratis 1 (setiap kelipatan 3 unit menggratiskan unit termurah).
     *
     * @param  array<int, array<string, mixed>>  $items
     */
    private function buyXGetYDiscount(Promo $promo, array $items): float
    {
        $eligible = match (true) {
            $promo->applies_to === 'kategori' && (bool) $promo->target_category_id => collect($items)
                ->filter(fn ($i) => Menu::whereKey($i['menu_id'])->where('category_id', $promo->target_category_id)->exists()),
            $promo->applies_to === 'menu' && (bool) $promo->target_menu_id => collect($items)
                ->where('menu_id', $promo->target_menu_id),
            default => collect($items),
        };

        $units = [];
        foreach ($eligible as $item) {
            for ($i = 0; $i < (int) $item['quantity']; $i++) {
                $units[] = (float) $item['price'];
            }
        }

        $freeCount = intdiv(count($units), 3);
        if ($freeCount < 1) {
            return 0.0;
        }

        sort($units);

        return (float) array_sum(array_slice($units, 0, $freeCount));
    }

    /**
     * Buat pesanan baru beserta item dan riwayat timeline awalnya di dalam transaksi database.
     *
     * @param  array<string, mixed>  $data
     */
    public function createOrder(array $data, User $cashier): Order
    {
        return DB::transaction(function () use ($data, $cashier) {
            $built = $this->buildLines($data['items']);
            $promos = $this->resolvePromosForOrder($data, $built['items'], $built['subtotal']);
            ['discount' => $discount, 'primary_promo' => $promo, 'applied' => $appliedPromos] = $this->calculateCombinedDiscount($promos, $built['items'], $built['subtotal']);

            $serviceActive = (bool) CafeSetting::get('service_charge_active', 0);
            $servicePercent = $serviceActive ? (float) CafeSetting::get('service_charge_percent', 5) : 0;

            $service = round(($built['subtotal'] - $discount) * $servicePercent / 100, 2);
            $total = round($built['subtotal'] + $service - $discount, 2);

            $penjagaName = $data['cashier_name']
                ?? session('active_penjaga_kasir')
                ?? CafeSetting::get('active_penjaga_kasir')
                ?? $cashier?->name
                ?? 'Kasir';

            $orderData = [
                'order_code' => $this->generateCode(),
                'cash_shift_id' => $data['cash_shift_id'] ?? (Schema::hasTable('shift') ? app(ShiftService::class)->activeDrawerShift()?->id : null),
                'customer_name' => $data['customer_name'] ?: 'Pelanggan',
                'customer_phone' => $data['customer_phone'] ?? null,
                'customer_email' => $data['customer_email'] ?? null,
                'table_number' => $data['order_type'] === 'dine_in' ? ($data['table_number'] ?? null) : null,
                'order_type' => $data['order_type'] ?? 'dine_in',
                'source' => $data['source'] ?? 'offline',
                'subtotal' => $built['subtotal'],
                'tax' => 0,
                'service_charge' => $service,
                'discount' => $discount,
                'promo_id' => $promo?->id,
                'total' => $total,
                'payment_method' => $data['payment_method'] ?? 'tunai',
                'payment_status' => 'menunggu_pembayaran',
                'order_status' => $data['order_status'] ?? 'diproses',
                'cashier_name' => $data['cashier_name'] ?? $penjagaName,
                'cashier_id' => $cashier->id,
            ];

            if (Schema::hasColumn('pesanan', 'applied_promos')) {
                $orderData['applied_promos'] = ! empty($appliedPromos) ? $appliedPromos : null;
            }

            $order = Order::create($orderData);

            foreach ($built['items'] as $item) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'menu_id' => $item['menu_id'],
                    'name' => $item['name'],
                    'price' => $item['price'],
                    'quantity' => $item['quantity'],
                    'subtotal' => $item['subtotal'],
                    'notes' => $item['notes'],
                ]);
            }

            $this->addTimeline($order, 'DIBUAT', $penjagaName,
                'Pesanan dibuat oleh kasir ('.($order->source === 'web' ? 'Web' : 'Offline').')');

            return $order->fresh(['items', 'timelines']);
        });
    }

    /**
     * Catat entri baru pada timeline riwayat status pesanan.
     */
    public function addTimeline(Order $order, string $status, ?string $actor, string $description): OrderTimeline
    {
        return OrderTimeline::create([
            'order_id' => $order->id,
            'status' => strtoupper($status),
            'actor' => $actor,
            'description' => $description,
            'logged_at' => now(),
        ]);
    }

    /**
     * Alur status offline: diproses → siap → selesai.
     * Alur web: baru → diterima → diproses → siap → selesai.
     */
    public function statusFlow(Order $order): array
    {
        return $order->source === 'web'
            ? ['baru', 'diterima', 'diproses', 'siap', 'selesai']
            : ['baru', 'diproses', 'siap', 'selesai'];
    }

    /**
     * Dapatkan status berikutnya yang valid untuk pesanan ini, atau null jika sudah di akhir alur.
     */
    public function nextStatus(Order $order): ?string
    {
        $flow = $this->statusFlow($order);
        $idx = array_search($order->order_status, $flow, true);

        return $idx !== false && isset($flow[$idx + 1]) ? $flow[$idx + 1] : null;
    }

    /**
     * Majukan status pesanan ke tahap berikutnya (atau ke status target yang ditentukan).
     *
     * @throws ValidationException
     */
    public function advanceStatus(Order $order, User $actor, ?string $target = null): Order
    {
        $target = $target ?: $this->nextStatus($order);
        $flow = $this->statusFlow($order);
        $currIdx = array_search($order->order_status, $flow, true);
        $targetIdx = $target ? array_search($target, $flow, true) : false;

        if (! $target || $targetIdx === false || ($currIdx !== false && $targetIdx <= $currIdx)) {
            throw ValidationException::withMessages(['status' => 'Status tujuan tidak valid untuk pesanan ini.']);
        }

        $description = match ($target) {
            'diterima' => 'Pesanan Web diterima kasir',
            'diproses' => 'Pesanan mulai dimasak bar/dapur',
            'siap' => 'Pesanan siap disajikan',
            'selesai' => $order->order_type === 'take_away' ? 'Pesanan diambil pelanggan' : 'Pesanan selesai disajikan',
            default => 'Status pesanan diperbarui',
        };

        $order->update(['order_status' => $target]);
        $this->addTimeline($order, $target, $actor->name, $description);

        if ($target === 'selesai') {
            $this->releaseTable($order);
        }

        return $order->fresh();
    }

    /**
     * Batalkan pesanan secara aman dengan penguncian baris, catat alasan, dan lepaskan meja.
     */
    public function cancel(Order $order, User $actor, string $reason): Order
    {
        return DB::transaction(function () use ($order, $actor, $reason) {
            $lockedOrder = Order::where('id', $order->id)->lockForUpdate()->firstOrFail();
            if ($lockedOrder->isCancelled()) {
                return $lockedOrder;
            }

            $lockedOrder->update([
                'payment_status' => 'dibatalkan',
                'order_status' => 'dibatalkan',
                'cancel_reason' => $reason,
            ]);

            $this->addTimeline($lockedOrder, 'DIBATALKAN', $actor->name, "Alasan: {$reason}");
            $this->releaseTable($lockedOrder);

            return $lockedOrder->fresh();
        });
    }

    /**
     * Proses refund pesanan dengan mendelegasikan ke mekanisme pembatalan pesanan.
     */
    public function refund(Order $order, User $actor, string $reason): Order
    {
        return $this->cancel($order, $actor, $reason);
    }

    /**
     * Ubah status meja kembali menjadi 'tersedia' jika tidak ada pesanan aktif lain di meja tersebut.
     */
    public function releaseTable(Order $order): void
    {
        if (! $order->table_number) {
            return;
        }

        $stillOccupied = Order::where('table_number', $order->table_number)
            ->where('id', '!=', $order->id)
            ->active()
            ->exists();

        if (! $stillOccupied) {
            Table::where('number', $order->table_number)->update(['status' => 'tersedia']);
        }
    }
}
