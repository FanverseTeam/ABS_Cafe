<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Menu;
use App\Models\Order;
use App\Models\Promo;
use App\Support\HeicConverter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Mengelola CRUD promo, pengaktifan/penonaktifan, unggah banner, dan statistik penggunaan promo oleh Owner.
 */
class PromoController extends Controller
{
    /**
     * Menampilkan daftar seluruh promo beserta statistik jumlah pemakaian, total diskon, dan penjualan terkait.
     */
    public function index()
    {
        $promos = Promo::with(['targetCategory', 'targetMenu'])->orderBy('created_at', 'desc')->get()->map(function (Promo $promo) {
            // Hitung transaksi yang menggunakan promo ini dan tidak dibatalkan
            $orders = Order::where('promo_id', $promo->id)->where('payment_status', '!=', 'dibatalkan');

            $used = (clone $orders)->count();
            $promo->setAttribute('used_count', $used);
            $promo->setAttribute('total_discount', (float) Order::where('promo_id', $promo->id)->sum('discount'));
            $promo->setAttribute('generated_sales', (float) $orders->sum('total'));
            $promo->setAttribute('remaining_quota', $promo->quota !== null ? max(0, $promo->quota - $used) : null);

            return $promo;
        });

        $categories = Category::where('is_active', true)->get();

        $stats = [
            'active' => $promos->where('is_active', true)->count(),
            'total' => $promos->count(),
            'total_discount' => (float) $promos->sum('total_discount'),
            'generated_sales' => (float) $promos->sum('generated_sales'),
        ];

        return view('owner.promos.index', compact('promos', 'categories', 'stats'));
    }

    /**
     * Menampilkan formulir pembuatan promo baru.
     */
    public function create()
    {
        $promo = new Promo;
        $categories = Category::where('is_active', true)->orderBy('name')->get();
        $menus = Menu::orderBy('name')->get();

        return view('promos.form', [
            'promo' => $promo,
            'categories' => $categories,
            'menus' => $menus,
            'isEdit' => false,
            'action' => route('owner.promos.store'),
            'backUrl' => route('owner.promos.index'),
            'layout' => 'owner.layouts.app',
            'role' => 'owner',
        ]);
    }

    /**
     * Menampilkan formulir penyuntingan data promo yang sudah ada.
     */
    public function edit($promo)
    {
        $promo = $promo instanceof Promo ? $promo : Promo::findOrFail($promo);
        $categories = Category::where('is_active', true)->orderBy('name')->get();
        $menus = Menu::orderBy('name')->get();

        return view('promos.form', [
            'promo' => $promo,
            'categories' => $categories,
            'menus' => $menus,
            'isEdit' => true,
            'action' => route('owner.promos.update', $promo->id),
            'backUrl' => route('owner.promos.index'),
            'layout' => 'owner.layouts.app',
            'role' => 'owner',
        ]);
    }

    /**
     * Menyimpan data promo baru beserta unggahan gambar banner jika ada.
     */
    public function store(Request $request)
    {
        $validated = $this->validatePromo($request);
        if ($request->hasFile('banner')) {
            $validated['banner'] = $this->handleBannerUpload($request->file('banner'));
        }

        $promo = Promo::create($validated);

        $this->log($request, "Membuat promo baru: {$promo->title}");

        return redirect()->route('owner.promos.index')->with('success', "Promo {$promo->title} berhasil dibuat.");
    }

    /**
     * Memperbarui data promo dan mengganti banner jika diunggah ulang.
     */
    public function update(Request $request, int $id)
    {
        $promo = Promo::findOrFail($id);
        $validated = $this->validatePromo($request, $promo->id);
        if ($request->hasFile('banner')) {
            $validated['banner'] = $this->handleBannerUpload($request->file('banner'));
        } elseif (empty($validated['banner'])) {
            $validated['banner'] = $promo->banner;
        }

        $promo->update($validated);

        $this->log($request, "Memperbarui promo: {$promo->title}");

        return redirect()->route('owner.promos.index')->with('success', "Promo {$promo->title} berhasil diperbarui.");
    }

    /**
     * Mengonversi (jika HEIC) dan menyimpan file gambar banner promo ke direktori publik.
     */
    private function handleBannerUpload($file): string
    {
        $file = HeicConverter::convertUploadedFile($file);
        $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $filename = 'promo_'.time().'_'.Str::random(8).'.'.$ext;
        $targetDir = public_path('images/promos');
        if (! File::isDirectory($targetDir)) {
            File::makeDirectory($targetDir, 0755, true);
        }
        $file->move($targetDir, $filename);

        return '/images/promos/'.$filename;
    }

    /**
     * Mengubah status aktif/nonaktif promo secara cepat.
     */
    public function toggleActive(Request $request, int $id)
    {
        $promo = Promo::findOrFail($id);
        $promo->is_active = ! $promo->is_active;
        $promo->save();

        $state = $promo->is_active ? 'diaktifkan' : 'dinonaktifkan';
        $this->log($request, "Promo {$promo->title} {$state}");

        return back()->with('success', "Promo {$promo->title} berhasil {$state}.");
    }

    /**
     * Menghapus promo berdasarkan ID dan mencatatnya ke log aktivitas.
     */
    public function destroy(Request $request, int $id)
    {
        $promo = Promo::findOrFail($id);
        $title = $promo->title;
        $promo->delete();

        $this->log($request, "Menghapus promo: {$title}");

        return back()->with('success', "Promo {$title} telah dihapus.");
    }

    /**
     * Memvalidasi input form promo baik untuk jenis non-diskon maupun diskon.
     *
     * @return array<string, mixed>
     */
    private function validatePromo(Request $request, ?int $ignoreId = null): array
    {
        if ($request->filled('code')) {
            $request->merge(['code' => strtoupper(trim((string) $request->input('code')))]);
        }

        $bannerRules = $request->hasFile('banner')
            ? 'nullable|file'
            : 'nullable|string';

        $hasDiscount = $request->has('has_discount')
            ? $request->boolean('has_discount')
            : $request->input('type') !== 'non_diskon';

        if (! $hasDiscount) {
            $validated = $request->validate([
                'title' => 'required|string|max:255',
                'code' => 'nullable|string|max:50|unique:promo,code'.($ignoreId ? ','.$ignoreId : ''),
                'description' => 'required|string',
                'start_date' => 'required|date',
                'end_date' => 'required|date|after_or_equal:start_date',
                'banner' => $bannerRules,
                'quota' => 'nullable|integer|min:0',
            ], [
                'title.required' => 'Judul promo wajib diisi.',
                'title.max' => 'Judul promo maksimal 255 karakter.',
                'code.unique' => 'Kode promo sudah digunakan.',
                'description.required' => 'Deskripsi promo wajib diisi.',
                'start_date.required' => 'Tanggal mulai wajib diisi.',
                'start_date.date' => 'Format tanggal mulai tidak valid.',
                'end_date.required' => 'Tanggal selesai wajib diisi.',
                'end_date.date' => 'Format tanggal selesai tidak valid.',
                'end_date.after_or_equal' => 'Tanggal selesai harus sama atau setelah tanggal mulai.',
                'banner.file' => 'Banner harus berupa file yang valid.',
                'banner.max' => 'Ukuran banner maksimal 50 MB.',
            ]);

            $validated['code'] = $request->filled('code') ? strtoupper((string) $request->input('code')) : null;
            $validated['type'] = 'non_diskon';
            $validated['value'] = 0;
            $validated['applies_to'] = 'semua';
            $validated['target_category_id'] = null;
            $validated['target_menu_id'] = null;
            $validated['is_active'] = $request->boolean('is_active');
            $validated['min_spend'] = 0;
            $validated['banner'] = is_string($validated['banner'] ?? null) ? $validated['banner'] : null;

            return $validated;
        }

        $type = $request->input('type');
        $valueRules = match ($type) {
            'persen' => 'required|numeric|min:0|max:100',
            'buy_x_get_y' => 'nullable|numeric|min:0|max:100',
            default => 'required|numeric|min:0',
        };

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'code' => 'nullable|string|max:50|unique:promo,code'.($ignoreId ? ','.$ignoreId : ''),
            'description' => 'required|string',
            'type' => 'required|in:persen,nominal,buy_x_get_y',
            'value' => $valueRules,
            'applies_to' => 'required|in:semua,kategori,menu',
            'target_category_id' => 'nullable|required_if:applies_to,kategori|exists:kategori,id',
            'target_menu_id' => 'nullable|required_if:applies_to,menu|exists:menu,id',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'banner' => $bannerRules,
            'min_spend' => 'nullable|numeric|min:0',
            'quota' => 'nullable|integer|min:0',
        ], [
            'title.required' => 'Judul promo wajib diisi.',
            'title.max' => 'Judul promo maksimal 255 karakter.',
            'code.unique' => 'Kode promo sudah digunakan.',
            'description.required' => 'Deskripsi promo wajib diisi.',
            'type.required' => 'Jenis promo wajib dipilih.',
            'type.in' => 'Jenis promo tidak valid.',
            'value.required' => 'Nilai diskon wajib diisi.',
            'value.numeric' => 'Nilai diskon harus berupa angka.',
            'value.min' => 'Nilai diskon minimal 0.',
            'value.max' => 'Persentase diskon maksimal 100%.',
            'applies_to.required' => 'Ketentuan berlaku untuk wajib dipilih.',
            'target_category_id.required_if' => 'Kategori target wajib dipilih jika promo berlaku untuk kategori.',
            'target_category_id.exists' => 'Kategori target yang dipilih tidak valid.',
            'target_menu_id.required_if' => 'Menu target wajib dipilih jika promo berlaku untuk menu.',
            'target_menu_id.exists' => 'Menu target yang dipilih tidak valid.',
            'start_date.required' => 'Tanggal mulai wajib diisi.',
            'start_date.date' => 'Format tanggal mulai tidak valid.',
            'end_date.required' => 'Tanggal selesai wajib diisi.',
            'end_date.date' => 'Format tanggal selesai tidak valid.',
            'end_date.after_or_equal' => 'Tanggal selesai harus sama atau setelah tanggal mulai.',
            'banner.file' => 'Banner harus berupa file yang valid.',
            'banner.max' => 'Ukuran banner maksimal 50 MB.',
        ]);

        $validated['code'] = $request->filled('code') ? strtoupper((string) $request->input('code')) : null;
        if ($validated['type'] === 'buy_x_get_y') {
            $validated['value'] = 100;
        }
        if ($validated['applies_to'] !== 'kategori') {
            $validated['target_category_id'] = null;
        }
        if ($validated['applies_to'] !== 'menu') {
            $validated['target_menu_id'] = null;
        }
        $validated['is_active'] = $request->boolean('is_active');
        $validated['min_spend'] = $validated['min_spend'] ?? 0;
        $validated['banner'] = is_string($validated['banner'] ?? null) ? $validated['banner'] : null;

        return $validated;
    }

    /**
     * Mencatat aktivitas pengelolaan promo oleh Owner ke tabel log aktivitas.
     */
    private function log(Request $request, string $activity): void
    {
        $user = Auth::user();

        ActivityLog::create([
            'user_name' => $user->name,
            'role' => $user->primaryRole(),
            'activity' => $activity,
            'activity_type' => 'promo',
            'ip_address' => $request->ip(),
        ]);
    }
}
