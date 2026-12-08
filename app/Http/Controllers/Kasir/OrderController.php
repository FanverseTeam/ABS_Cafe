<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\CafeSetting;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * Mengelola daftar pesanan, perubahan status, pembatalan, dan pemindaian QR pesanan di panel Kasir.
 */
class OrderController extends Controller
{
    /**
     * Menyuntikkan layanan pesanan untuk transisi status dan pencatatan timeline.
     */
    public function __construct(private readonly OrderService $orders) {}

    /**
     * Menampilkan daftar pesanan hari ini berdasarkan tab status (aktif, web, belum bayar, selesai/hari ini).
     */
    public function index(Request $request)
    {
        $tab = $request->get('tab', 'aktif');

        // Pesanan masuk di kasir dibuat per hari ini saja. Jika beda hari, kasir mulai kosong kembali.
        $query = Order::with(['items', 'timelines' => fn ($q) => $q->latest('logged_at')])
            ->today();

        // Tab 'selesai' (Hari Ini) menampilkan seluruh riwayat pesanan hari ini, baik yang dibatalkan maupun tidak.
        if ($tab !== 'selesai') {
            $query->forKasir();
        }

        if ($request->filled('source')) {
            $query->where('source', $request->get('source'));
        }

        // Terapkan filter tab aktif yang dipilih pengguna
        $query = match ($tab) {
            'web' => $query->where('source', 'web')->whereIn('order_status', ['diproses', 'siap']),
            'belum_bayar' => $query->unpaid()->where('order_status', '!=', 'selesai'),
            'selesai' => $query,
            default => $query->active(),
        };

        $orders = $query->latest()->paginate(12)->withQueryString();

        // Hitung jumlah pesanan untuk badge pada masing-masing tab
        $counts = [
            'aktif' => Order::forKasir()->today()->active()->count(),
            'web' => Order::forKasir()->today()->where('source', 'web')->whereIn('order_status', ['diproses', 'siap'])->count(),
            'belum_bayar' => Order::forKasir()->today()->unpaid()->where('order_status', '!=', 'selesai')->count(),
        ];

        return view('kasir.orders.index', compact('orders', 'tab', 'counts'));
    }

    /**
     * Mengembalikan detail lengkap pesanan beserta item dan riwayat timeline dalam format JSON.
     */
    public function show(Order $order)
    {
        $order->load('items', 'timelines', 'promo');

        return response()->json([
            'order' => [
                'id' => $order->id,
                'code' => $order->order_code,
                'customer' => $order->customer_name,
                'table' => $order->table_number,
                'type' => $order->orderTypeLabel(),
                'source' => $order->sourceLabel(),
                'status' => $order->orderStatusBadge(),
                'payment' => $order->paymentStatusBadge(),
                'subtotal' => (float) $order->subtotal,
                'service' => (float) $order->service_charge,
                'discount' => (float) $order->discount,
                'total' => (float) $order->total,
                'created' => $order->created_at?->format('d/m/Y H:i'),
                'cashier' => $order->cashier_name,
                'note' => $order->cancel_reason,
            ],
            'items' => $order->items->map(fn ($i) => [
                'name' => $i->name,
                'qty' => $i->quantity,
                'price' => (float) $i->price,
                'subtotal' => (float) $i->subtotal,
                'notes' => $i->notes,
            ]),
            'timelines' => $order->timelines->map(fn ($t) => [
                'status' => $t->status,
                'actor' => $t->actor,
                'description' => $t->description,
                'time' => $t->logged_at?->format('d/m/Y H:i'),
            ]),
        ]);
    }

    /**
     * Menerima pesanan web baru dan menetapkan nama penjaga kasir yang bertugas.
     */
    public function accept(Request $request, Order $order)
    {
        // Ambil nama penjaga kasir aktif dari session, pengaturan, atau akun login
        $penjagaName = session('active_penjaga_kasir')
            ?: CafeSetting::get('active_penjaga_kasir')
            ?: (Auth::user()?->name ?: 'Kasir');

        try {
            $this->orders->advanceStatus($order, Auth::user(), 'diterima');
            if (empty($order->cashier_name)) {
                $order->update(['cashier_name' => $penjagaName]);
            }
        } catch (ValidationException $e) {
            return back()->with('error', collect($e->errors())->flatten()->first());
        }

        $this->log($request, "Menerima pesanan Web {$order->order_code} oleh penjaga {$penjagaName}");

        return back()->with('success', "Pesanan {$order->order_code} diterima oleh {$penjagaName}.");
    }

    /**
     * Memperbarui status pesanan ke tahap berikutnya atau ke status tertentu.
     */
    public function status(Request $request, Order $order)
    {
        $data = $request->validate([
            'status' => 'nullable|string|max:20',
        ]);

        try {
            $this->orders->advanceStatus($order, Auth::user(), $data['status'] ?? null);
        } catch (ValidationException $e) {
            return back()->with('error', collect($e->errors())->flatten()->first());
        }

        $this->log($request, "Memperbarui status {$order->order_code} menjadi {$order->fresh()->order_status}");

        return back()->with('success', "Status pesanan {$order->order_code} diperbarui.");
    }

    /**
     * Membatalkan pesanan beserta alasan pembatalan yang wajib diisi.
     */
    public function cancel(Request $request, Order $order)
    {
        $data = $request->validate([
            'cancel_reason' => 'required|string|max:200',
        ]);

        try {
            $this->orders->cancel($order, Auth::user(), $data['cancel_reason']);
        } catch (ValidationException $e) {
            return back()->with('error', collect($e->errors())->flatten()->first());
        }

        $this->log($request, "Membatalkan pesanan {$order->order_code}");

        return back()->with('success', "Pesanan {$order->order_code} dibatalkan.");
    }

    /**
     * Memproses scan QR code pesanan dari pelanggan.
     * Mengubah status pesanan dari 'baru'/'menunggu' menjadi 'diproses'.
     */
    public function scan(Request $request, string $code)
    {
        // Ekstrak kode pesanan apabila hasil scan berupa URL lengkap (/scan/{code} atau /sukses/{code})
        $raw = trim($code);
        if (preg_match('~(?:scan|sukses)/([^/?#]+)~i', $raw, $matches)) {
            $raw = $matches[1];
        }
        $cleanCode = urldecode($raw);

        // Cocokkan kode pesanan baik dengan maupun tanpa awalan tanda pagar '#'
        $order = Order::where('order_code', $cleanCode)
            ->orWhere('order_code', '#'.$cleanCode)
            ->orWhere('order_code', ltrim($cleanCode, '#'))
            ->first();

        if (! $order) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => "Pesanan dengan kode {$cleanCode} tidak ditemukan.",
                ], 404);
            }

            return redirect()->route('kasir.orders.index')
                ->with('error', "Pesanan dengan kode {$cleanCode} tidak ditemukan.");
        }

        if ($order->isCancelled()) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => "Pesanan {$order->order_code} sudah dibatalkan.",
                ], 422);
            }

            return redirect()->route('kasir.orders.index')
                ->with('error', "Pesanan {$order->order_code} sudah dibatalkan.");
        }

        $user = Auth::user();
        $isNewlyProcessed = false;

        // Jika pesanan belum diproses (masih baru / diterima / menunggu), ubah ke diproses
        if (in_array($order->order_status, ['baru', 'diterima', 'menunggu'], true)) {
            $penjagaName = session('active_penjaga_kasir')
                ?: session('active_cashier_name')
                ?: CafeSetting::get('active_penjaga_kasir')
                ?: $user->name;
            $order->update([
                'order_status' => 'diproses',
                'cashier_id' => $order->cashier_id ?: $user->id,
                'cashier_name' => $order->cashier_name ?: $penjagaName,
            ]);

            $this->orders->addTimeline(
                $order,
                'DIPROSES',
                $user->name,
                'Pesanan diverifikasi melalui Scan QR Kasir dan mulai diproses bar/dapur'
            );

            $this->log($request, "Scan QR pesanan {$order->order_code} - status diubah menjadi Sedang Diproses");
            $isNewlyProcessed = true;
        }

        $checkoutUrl = route('kasir.payments.checkout', $order);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Pesanan {$order->order_code} berhasil di-scan! Status kini: Sedang Diproses.",
                'order_code' => $order->order_code,
                'order_status' => $order->order_status,
                'payment_status' => $order->payment_status,
                'checkout_url' => $checkoutUrl,
                'is_newly_processed' => $isNewlyProcessed,
            ]);
        }

        // Jika pesanan belum lunas, langsung arahkan kasir ke halaman pembayaran
        if (! $order->isPaid()) {
            return redirect()->route('kasir.payments.checkout', $order)
                ->with('success', "Pesanan {$order->order_code} berhasil di-scan! Status kini: Sedang Diproses. Silakan proses pembayaran.");
        }

        return redirect()->route('kasir.orders.index')
            ->with('success', "Pesanan {$order->order_code} berhasil di-scan! Status: Sedang Diproses.");
    }

    /**
     * Endpoint form submit untuk Scan QR / input manual dari modal kasir.
     */
    public function scanSubmit(Request $request)
    {
        $validated = $request->validate([
            'code' => 'required|string|max:150',
        ]);

        return $this->scan($request, $validated['code']);
    }

    /**
     * Mencatat aktivitas pengelolaan pesanan oleh kasir ke tabel log aktivitas.
     */
    private function log(Request $request, string $activity): void
    {
        ActivityLog::create([
            'user_name' => Auth::user()->name,
            'role' => Auth::user()->primaryRole(),
            'activity' => $activity,
            'activity_type' => 'pesanan',
            'ip_address' => $request->ip(),
        ]);
    }
}
