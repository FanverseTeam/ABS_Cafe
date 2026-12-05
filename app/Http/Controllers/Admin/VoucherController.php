<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Menu;
use App\Models\Promo;
use App\Support\HeicConverter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Controller untuk mengelola voucher dan promo (termasuk promo diskon dan non-diskon) pada panel admin.
 */
class VoucherController extends Controller
{
    /**
     * Menampilkan daftar seluruh voucher/promo beserta kategori targetnya.
     */
    public function index()
    {
        $promos = Promo::with('targetCategory')->orderBy('created_at', 'desc')->get();
        $categories = Category::where('is_active', true)->get();

        return view('admin.vouchers.index', compact('promos', 'categories'));
    }

    /**
     * Menampilkan formulir pembuatan voucher atau promo baru.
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
            'action' => route('admin.vouchers.store'),
            'backUrl' => route('admin.vouchers.index'),
            'layout' => 'admin.layouts.app',
            'role' => 'admin',
        ]);
    }

    /**
     * Menampilkan formulir edit voucher/promo yang sudah ada.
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
            'action' => route('admin.vouchers.update', $promo->id),
            'backUrl' => route('admin.vouchers.index'),
            'layout' => 'admin.layouts.app',
            'role' => 'admin',
        ]);
    }

    /**
     * Menyimpan voucher atau promo baru ke database dan mencatat log aktivitas.
     */
    public function store(Request $request)
    {
        $validated = $this->validateVoucher($request);

        $bannerUrl = 'https://images.unsplash.com/photo-1501339847302-ac426a4a7cbb?w=800&auto=format&fit=crop&q=80';
        if ($request->hasFile('banner')) {
            $bannerUrl = $this->handleBannerUpload($request->file('banner'));
        } elseif (! empty($validated['banner']) && is_string($validated['banner'])) {
            $bannerUrl = $validated['banner'];
        }

        $promo = Promo::create([
            'title' => $validated['title'],
            'code' => $validated['code'],
            'description' => $validated['description'],
            'type' => $validated['type'],
            'value' => $validated['value'],
            'applies_to' => $validated['applies_to'],
            'target_category_id' => $validated['target_category_id'] ?? null,
            'target_menu_id' => $validated['target_menu_id'] ?? null,
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'banner' => $bannerUrl,
            'is_active' => $request->boolean('is_active', true),
            'min_spend' => $validated['min_spend'] ?? 0,
            'quota' => $validated['quota'] ?? null,
        ]);

        ActivityLog::create([
            'user_name' => Auth::user()->name,
            'role' => Auth::user()->role,
            'activity' => "Membuat promo baru: {$promo->title}",
            'activity_type' => 'promo',
            'ip_address' => $request->ip(),
        ]);

        return redirect()->route('admin.vouchers.index')->with('success', "Promo {$promo->title} berhasil dibuat!");
    }

    /**
     * Memperbarui data voucher/promo yang sudah ada dan mencatat log aktivitas.
     */
    public function update(Request $request, $id)
    {
        $promo = Promo::findOrFail($id);
        $validated = $this->validateVoucher($request, $promo->id);

        $bannerUrl = $promo->banner;
        if ($request->hasFile('banner')) {
            $bannerUrl = $this->handleBannerUpload($request->file('banner'));
        } elseif (! empty($validated['banner']) && is_string($validated['banner'])) {
            $bannerUrl = $validated['banner'];
        }

        $promo->update([
            'title' => $validated['title'],
            'code' => $validated['code'],
            'description' => $validated['description'],
            'type' => $validated['type'],
            'value' => $validated['value'],
            'applies_to' => $validated['applies_to'],
            'target_category_id' => $validated['target_category_id'] ?? null,
            'target_menu_id' => $validated['target_menu_id'] ?? null,
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'banner' => $bannerUrl,
            'is_active' => $request->boolean('is_active'),
            'min_spend' => $validated['min_spend'] ?? 0,
            'quota' => $validated['quota'] ?? null,
        ]);

        ActivityLog::create([
            'user_name' => Auth::user()->name,
            'role' => Auth::user()->role,
            'activity' => "Memperbarui promo: {$promo->title}",
            'activity_type' => 'promo',
            'ip_address' => $request->ip(),
        ]);

        return redirect()->route('admin.vouchers.index')->with('success', "Promo {$promo->title} berhasil diperbarui.");
    }

    /**
     * Memproses unggahan file banner promo (termasuk konversi HEIC jika diperlukan) ke folder publik.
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
     * Memvalidasi data input voucher/promo baik untuk tipe diskon maupun non-diskon.
     *
     * @return array<string, mixed>
     */
    private function validateVoucher(Request $request, ?int $ignoreId = null): array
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
            $validated['min_spend'] = 0;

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

        return $validated;
    }

    /**
     * Mengaktifkan atau menonaktifkan status voucher/promo secara langsung.
     */
    public function toggleActive($id)
    {
        $promo = Promo::findOrFail($id);
        $promo->is_active = ! $promo->is_active;
        $promo->save();

        $statusStr = $promo->is_active ? 'Diaktifkan' : 'Dinonaktifkan';

        ActivityLog::create([
            'user_name' => Auth::user()->name,
            'role' => Auth::user()->role,
            'activity' => "Promo {$promo->title} telah {$statusStr}",
            'activity_type' => 'promo',
            'ip_address' => request()->ip(),
        ]);

        return back()->with('success', "Status promo {$promo->title} berhasil diubah.");
    }

    /**
     * Menghapus voucher/promo dari database dan mencatat log aktivitas.
     */
    public function destroy($id)
    {
        $promo = Promo::findOrFail($id);
        $title = $promo->title;
        $promo->delete();

        ActivityLog::create([
            'user_name' => Auth::user()->name,
            'role' => Auth::user()->role,
            'activity' => "Menghapus promo: {$title}",
            'activity_type' => 'promo',
            'ip_address' => request()->ip(),
        ]);

        return back()->with('success', "Promo {$title} telah dihapus.");
    }
}
