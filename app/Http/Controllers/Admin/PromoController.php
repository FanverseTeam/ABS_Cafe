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
 * Controller untuk mengelola promo diskon dan banner promosi pada panel admin.
 */
class PromoController extends Controller
{
    /**
     * Menampilkan daftar seluruh promo beserta kategori dan menu target yang tersedia.
     */
    public function index()
    {
        $promos = Promo::with(['targetCategory', 'targetMenu'])->orderBy('created_at', 'desc')->get();
        $categories = Category::where('is_active', true)->get();
        $menus = Menu::orderBy('name')->get();

        return view('admin.promo.index', compact('promos', 'categories', 'menus'));
    }

    /**
     * Menyimpan promo baru dengan validasi jenis diskon, target, rentang tanggal, dan unggahan banner.
     */
    public function store(Request $request)
    {
        $bannerRules = $request->hasFile('banner')
            ? 'nullable|file'
            : 'nullable|string';

        $type = $request->input('type');
        // Aturan nilai diskon menyesuaikan tipe promo (persen dibatasi 0-100)
        $valueRules = match ($type) {
            'persen' => 'required|numeric|min:0|max:100',
            'buy_x_get_y' => 'nullable|numeric|min:0|max:100',
            default => 'required|numeric|min:0',
        };

        $request->validate([
            'title' => 'required|string|max:255',
            'code' => 'nullable|string|max:50|unique:promo,code',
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
        ], [
            'banner.file' => 'Banner harus berupa file yang valid.',
            'banner.max' => 'Ukuran banner maksimal 50 MB.',
            'value.max' => 'Persentase diskon maksimal 100%.',
        ]);

        $bannerUrl = 'https://images.unsplash.com/photo-1501339847302-ac426a4a7cbb?w=800&auto=format&fit=crop&q=80';
        if ($request->hasFile('banner')) {
            $bannerUrl = $this->handleBannerUpload($request->file('banner'));
        } elseif ($request->filled('banner')) {
            $bannerUrl = $request->input('banner');
        }

        $appliesTo = $request->input('applies_to');
        $promo = Promo::create([
            'title' => $request->input('title'),
            'code' => $request->filled('code') ? strtoupper($request->input('code')) : null,
            'description' => $request->input('description'),
            'type' => $type,
            'value' => $type === 'buy_x_get_y' ? 100 : $request->input('value'),
            'applies_to' => $appliesTo,
            'target_category_id' => $appliesTo === 'kategori' ? $request->input('target_category_id') : null,
            'target_menu_id' => $appliesTo === 'menu' ? $request->input('target_menu_id') : null,
            'start_date' => $request->input('start_date'),
            'end_date' => $request->input('end_date'),
            'banner' => $bannerUrl,
            'is_active' => $request->boolean('is_active', true),
            'min_spend' => $request->input('min_spend', 0) ?? 0,
        ]);

        ActivityLog::create([
            'user_name' => Auth::user()->name,
            'role' => Auth::user()->role,
            'activity' => "Membuat promo baru: {$promo->title}",
            'activity_type' => 'promo',
            'ip_address' => $request->ip(),
        ]);

        return back()->with('success', "Promo {$promo->title} berhasil dibuat!");
    }

    /**
     * Memperbarui data promo yang sudah ada beserta banner baru jika diunggah.
     */
    public function update(Request $request, $id)
    {
        $bannerRules = $request->hasFile('banner')
            ? 'nullable|file'
            : 'nullable|string';

        $type = $request->input('type');
        $valueRules = match ($type) {
            'persen' => 'required|numeric|min:0|max:100',
            'buy_x_get_y' => 'nullable|numeric|min:0|max:100',
            default => 'required|numeric|min:0',
        };

        $request->validate([
            'title' => 'required|string|max:255',
            'code' => 'nullable|string|max:50|unique:promo,code,'.$id,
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
        ], [
            'banner.file' => 'Banner harus berupa file yang valid.',
            'banner.max' => 'Ukuran banner maksimal 50 MB.',
            'value.max' => 'Persentase diskon maksimal 100%.',
        ]);

        $promo = Promo::findOrFail($id);

        $bannerUrl = $promo->banner;
        if ($request->hasFile('banner')) {
            $bannerUrl = $this->handleBannerUpload($request->file('banner'));
        } elseif ($request->filled('banner')) {
            $bannerUrl = $request->input('banner');
        }

        $appliesTo = $request->input('applies_to');
        $promo->update([
            'title' => $request->input('title'),
            'code' => $request->filled('code') ? strtoupper($request->input('code')) : null,
            'description' => $request->input('description'),
            'type' => $type,
            'value' => $type === 'buy_x_get_y' ? 100 : $request->input('value'),
            'applies_to' => $appliesTo,
            'target_category_id' => $appliesTo === 'kategori' ? $request->input('target_category_id') : null,
            'target_menu_id' => $appliesTo === 'menu' ? $request->input('target_menu_id') : null,
            'start_date' => $request->input('start_date'),
            'end_date' => $request->input('end_date'),
            'banner' => $bannerUrl,
            'is_active' => $request->boolean('is_active'),
            'min_spend' => $request->input('min_spend', 0) ?? 0,
        ]);

        ActivityLog::create([
            'user_name' => Auth::user()->name,
            'role' => Auth::user()->role,
            'activity' => "Memperbarui promo: {$promo->title}",
            'activity_type' => 'promo',
            'ip_address' => $request->ip(),
        ]);

        return back()->with('success', "Promo {$promo->title} berhasil diperbarui.");
    }

    /**
     * Memproses unggahan file banner promo (termasuk konversi HEIC jika perlu) ke direktori publik.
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
     * Mengaktifkan atau menonaktifkan status promo secara langsung.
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
     * Menghapus promo dari database dan mencatat log aktivitas.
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
