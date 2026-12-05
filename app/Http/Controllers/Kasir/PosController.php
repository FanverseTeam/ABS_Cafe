<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\CafeSetting;
use App\Models\Category;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\Promo;
use App\Models\Table;
use App\Services\OrderService;
use App\Services\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * Mengelola antarmuka Point of Sale (POS) untuk pembuatan dan pembayaran pesanan di tempat oleh Kasir.
 */
class PosController extends Controller
{
    /**
     * Menyuntikkan layanan pesanan dan pembayaran untuk transaksi POS.
     */
    public function __construct(
        private readonly OrderService $orders,
        private readonly PaymentService $payments,
    ) {}

    /**
     * Menampilkan halaman utama POS beserta daftar menu aktif, meja, promo, dan pesanan yang ditahan.
     */
    public function index(Request $request)
    {
        $categories = Category::where('is_active', true)
            ->orderBy('order')
            ->with(['menus' => fn ($q) => $q->orderByDesc('is_best_seller')->orderBy('name')])
            ->get();

        $tables = Table::orderBy('number')->get();
        $paymentMethods = PaymentMethod::active()->where('code', '!=', 'ewallet')->get();
        // Saring promo aktif yang masih memiliki sisa kuota
        $promos = Promo::running()
            ->where('type', '!=', 'non_diskon')
            ->get()
            ->filter(fn (Promo $p) => $p->remainingQuota() === null || $p->remainingQuota() > 0)
            ->values();

        // Pesanan yang ditahan hari ini: belum dibayar & belum selesai
        $heldOrders = Order::with('items')->unpaid()
            ->where('order_status', '!=', 'selesai')
            ->today()
            ->latest()
            ->get();

        $resume = null;
        if ($request->filled('resume')) {
            $resume = Order::with('items')->find($request->integer('resume'));
        }

        $activePenjaga = session('active_penjaga_kasir') ?: CafeSetting::get('active_penjaga_kasir');

        return view('kasir.pos.index', compact(
            'categories',
            'tables',
            'paymentMethods',
            'promos',
            'heldOrders',
            'resume',
            'activePenjaga',
        ));
    }

    /**
     * Menghitung ringkasan subtotal, diskon promo/voucher, biaya layanan, dan total akhir secara real-time (JSON).
     */
    public function totals(Request $request)
    {
        $cart = json_decode($request->input('cart', '[]'), true);
        $cart = is_array($cart) ? $cart : [];

        try {
            $built = $this->orders->buildLines($cart);
            $voucherInput = trim($request->input('voucher', '')) ?: null;
            $promo = null;
            $discount = 0.0;
            $voucherError = null;

            // Terapkan voucher manual jika diisi, atau cari promo otomatis terbaik
            if ($voucherInput) {
                try {
                    $promos = $this->orders->resolvePromosForOrder(['voucher' => $voucherInput], $built['items'], $built['subtotal']);
                    ['discount' => $discount, 'primary_promo' => $promo, 'applied' => $applied] = $this->orders->calculateCombinedDiscount($promos, $built['items'], $built['subtotal']);
                } catch (ValidationException $ve) {
                    $promo = null;
                    $applied = [];
                    $discount = 0.0;
                    $voucherError = collect($ve->errors())->flatten()->first();
                }
            } else {
                $promo = $this->orders->resolveBestAutoPromo($built['items'], $built['subtotal']);
                ['discount' => $discount, 'applied' => $applied] = $this->orders->calculateCombinedDiscount($promo ? [$promo] : [], $built['items'], $built['subtotal']);
            }

            // Hitung biaya layanan jika fitur service charge diaktifkan pada pengaturan
            $serviceActive = (bool) CafeSetting::get('service_charge_active', 0);
            $service = $serviceActive ? round(($built['subtotal'] - $discount) * (float) CafeSetting::get('service_charge_percent', 5) / 100, 2) : 0;
            $total = round($built['subtotal'] + $service - $discount, 2);

            $promoLabel = ! empty($applied)
                ? collect($applied)->map(fn ($p) => $p['code'] ?: $p['title'])->implode(' + ')
                : ($promo?->code ?: $promo?->title);

            return response()->json([
                'ok' => true,
                'subtotal' => $built['subtotal'],
                'discount' => $discount,
                'service' => $service,
                'total' => $total,
                'voucher' => $promoLabel,
                'promo_title' => $promoLabel,
                'is_auto_promo' => empty($voucherInput) && $promo !== null,
                'voucher_error' => $voucherError,
            ]);
        } catch (ValidationException $e) {
            return response()->json(['ok' => false, 'message' => collect($e->errors())->flatten()->first()], 422);
        }
    }

    /**
     * Menyimpan pesanan baru dari POS (ditahan atau langsung dibayar) dan menandai meja terpakai untuk dine-in.
     */
    public function store(Request $request)
    {
        // Validasi data pesanan dan metode pembayaran POS
        $data = $request->validate([
            'order_type' => 'required|in:dine_in,take_away',
            'table_number' => 'nullable|integer|exists:meja,number',
            'customer_name' => 'required|string|max:100',
            'customer_phone' => 'nullable|string|max:30',
            'customer_email' => 'nullable|email|max:100',
            'cart' => 'required|string',
            'voucher' => 'nullable|string|max:255',
            'action' => 'required|in:save,pay',
            'payment_method' => 'nullable|string|max:30|not_in:ewallet',
            'cash_received' => 'nullable|numeric|min:0',
            'reference' => 'nullable|string|max:100',
        ], [
            'customer_name.required' => 'Nama pelanggan wajib diisi.',
            'table_number.exists' => 'Nomor meja yang dipilih tidak valid.',
        ]);

        if ($data['order_type'] === 'dine_in' && empty($data['table_number'])) {
            return back()->withInput()->with('error', 'Nomor meja wajib dipilih untuk pesanan makan di tempat (Dine In).');
        }

        $cart = json_decode($data['cart'], true);
        if (! is_array($cart) || empty($cart)) {
            return back()->withInput()->with('error', 'Keranjang masih kosong.');
        }

        $penjagaName = session('active_penjaga_kasir')
            ?: session('active_cashier_name')
            ?: CafeSetting::get('active_penjaga_kasir')
            ?: Auth::user()->name;

        try {
            $order = $this->orders->createOrder([
                'items' => $cart,
                'order_type' => $data['order_type'],
                'table_number' => $data['table_number'] ?? null,
                'customer_name' => $data['customer_name'],
                'customer_phone' => $data['customer_phone'] ?? null,
                'customer_email' => $data['customer_email'] ?? null,
                'voucher' => $data['voucher'] ?? null,
                'source' => 'offline',
                'order_status' => 'baru',
                'payment_method' => $data['payment_method'] ?? 'tunai',
                'cashier_name' => $penjagaName,
            ], Auth::user(), null);

            if ($data['order_type'] === 'dine_in' && ! empty($data['table_number'])) {
                Table::where('number', $data['table_number'])->update(['status' => 'terpakai']);
            }
        } catch (ValidationException $e) {
            return back()->withInput()->with('error', collect($e->errors())->flatten()->first());
        }

        // Jika kasir memilih langsung bayar, catat pelunasan dan arahkan ke halaman struk
        if ($data['action'] === 'pay') {
            try {
                $this->payments->record($order, Auth::user(), [
                    'method' => $data['payment_method'] ?? 'tunai',
                    'cash_received' => $data['cash_received'] ?? 0,
                    'reference' => $data['reference'] ?? null,
                ]);
            } catch (ValidationException $e) {
                return redirect()->route('kasir.payments.checkout', $order)
                    ->with('error', collect($e->errors())->flatten()->first());
            }

            return redirect()->route('kasir.payments.receipt', $order)
                ->with('success', "Pesanan {$order->order_code} berhasil dibayar.");
        }

        $this->log($request, "Menyimpan pesanan ditahan {$order->order_code}");

        return redirect()->route('kasir.pos.index')
            ->with('success', "Pesanan {$order->order_code} disimpan. Bisa dilanjutkan/dibayar nanti.");
    }

    /**
     * Mencatat aktivitas transaksi POS ke log aktivitas.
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
