<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\CafeSetting;
use App\Models\Menu;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Layanan untuk memproses pencatatan pembayaran pesanan, memperbarui stok terjual menu,
 * serta mencatat timeline dan log aktivitas transaksi.
 */
class PaymentService
{
    /**
     * Inisialisasi PaymentService dengan dependensi OrderService.
     */
    public function __construct(private readonly OrderService $orders) {}

    /**
     * Catat pembayaran lunas untuk pesanan, hitung kembalian tunai, dan perbarui status pesanan.
     *
     * @param  array{method: string, cash_received?: float, reference?: string|null}  $data
     *
     * @throws ValidationException
     */
    public function record(Order $order, User $cashier, array $data): Payment
    {
        if ($order->isCancelled()) {
            throw ValidationException::withMessages(['payment' => 'Pesanan sudah dibatalkan.']);
        }
        if ($order->isPaid()) {
            throw ValidationException::withMessages(['payment' => 'Pesanan ini sudah dibayar.']);
        }

        $method = $data['method'] ?? 'tunai';
        $total = (float) $order->total;
        $cashReceived = $method === 'tunai' ? (float) ($data['cash_received'] ?? 0) : $total;

        if ($method === 'tunai' && $cashReceived < $total) {
            throw ValidationException::withMessages(['cash_received' => 'Uang diterima kurang dari total tagihan.']);
        }

        return DB::transaction(function () use ($order, $cashier, $method, $total, $cashReceived, $data) {
            // Kunci baris pesanan untuk mencegah pembayaran ganda secara bersamaan (race condition)
            $lockedOrder = Order::where('id', $order->id)->lockForUpdate()->firstOrFail();
            if ($lockedOrder->isCancelled()) {
                throw ValidationException::withMessages(['payment' => 'Pesanan sudah dibatalkan.']);
            }
            if ($lockedOrder->isPaid()) {
                throw ValidationException::withMessages(['payment' => 'Pesanan ini sudah dibayar.']);
            }

            $payment = Payment::create([
                'order_id' => $lockedOrder->id,
                'cashier_id' => $cashier->id,
                'method' => $method,
                'amount' => $total,
                'cash_received' => $method === 'tunai' ? $cashReceived : $total,
                'change_given' => $method === 'tunai' ? round($cashReceived - $total, 2) : 0,
                'reference' => $data['reference'] ?? null,
                'status' => 'lunas',
                'paid_at' => now(),
            ]);

            $targetOrderStatus = in_array($lockedOrder->order_status, ['baru', 'diterima'], true)
                ? 'diproses'
                : $lockedOrder->order_status;

            $penjagaName = session('active_penjaga_kasir')
                ?: session('active_cashier_name')
                ?: CafeSetting::get('active_penjaga_kasir')
                ?: $lockedOrder->cashier_name
                ?: $cashier->name;

            if (empty($penjagaName)) {
                throw ValidationException::withMessages([
                    'penjaga' => 'Wajib memilih nama penjaga kasir yang bertugas sebelum memproses pembayaran.',
                ]);
            }

            $lockedOrder->update([
                'payment_status' => 'lunas',
                'payment_method' => $method,
                'order_status' => $targetOrderStatus,
                'paid_at' => now(),
                'cashier_id' => $lockedOrder->cashier_id ?: $cashier->id,
                'cashier_name' => $penjagaName ?: ($lockedOrder->cashier_name ?: $cashier->name),
            ]);

            // Tambahkan jumlah terjual (sold_count) pada setiap menu yang dipesan
            foreach ($lockedOrder->items as $item) {
                if ($item->menu_id) {
                    Menu::where('id', $item->menu_id)->increment('sold_count', (int) $item->quantity);
                }
            }

            $this->orders->addTimeline($lockedOrder, 'LUNAS', $penjagaName,
                'Pembayaran '.strtoupper($method).' lunas diverifikasi kasir');

            if ($targetOrderStatus === 'diproses' && $lockedOrder->order_status !== 'diproses') {
                $this->orders->addTimeline($lockedOrder, 'DIPROSES', $penjagaName,
                    'Pesanan mulai diproses oleh tim bar / dapur');
            }

            $this->orders->releaseTable($lockedOrder);

            ActivityLog::create([
                'user_name' => $cashier->name,
                'role' => $cashier->primaryRole(),
                'activity' => "Menerima pembayaran {$lockedOrder->order_code} sebesar Rp ".number_format($total, 0, ',', '.').' via '.strtoupper($method),
                'activity_type' => 'transaksi',
                'ip_address' => request()->ip(),
            ]);

            return $payment->fresh();
        });
    }
}
