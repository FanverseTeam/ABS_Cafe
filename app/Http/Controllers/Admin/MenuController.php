<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Menu;
use App\Services\MenuMergeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * Controller untuk mengelola daftar menu (tampilan admin menu) beserta operasi CRUD, duplikasi, dan penggabungan varian.
 */
class MenuController extends Controller
{
    /**
     * Menampilkan daftar menu dengan filter status, pencarian, kategori, dan pengurutan.
     */
    public function index(Request $request)
    {
        $categories = Category::where('is_active', true)->orderBy('order', 'asc')->get();

        $status = $request->input('status', 'all');
        if ($status === 'trashed') {
            $query = Menu::onlyTrashed()->with('category');
        } else {
            $query = Menu::with('category');
            if ($status === 'available') {
                $query->where('is_available', true);
            } elseif ($status === 'unavailable') {
                $query->where('is_available', false);
            }
        }

        // Pencarian berdasarkan nama, deskripsi, grup/label varian, atau nama kategori
        if ($request->filled('search')) {
            $search = trim($request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('variant_group', 'like', "%{$search}%")
                    ->orWhere('variant_label', 'like', "%{$search}%")
                    ->orWhereHas('category', function ($catQ) use ($search) {
                        $catQ->where('name', 'like', "%{$search}%");
                    });
            });
        }

        // Filter kategori (hanya diterapkan jika tidak sedang melakukan pencarian teks)
        if (! $request->filled('search') && $request->filled('category_id') && $request->input('category_id') !== 'all') {
            $query->where('category_id', $request->input('category_id'));
        }

        // Pengurutan hasil query
        $sort = $request->input('sort', 'terlaris');
        match ($sort) {
            'nama' => $query->orderBy('name', 'asc'),
            'harga_asc' => $query->orderBy('price', 'asc'),
            'harga_desc' => $query->orderBy('price', 'desc'),
            default => $query->orderBy('sold_count', 'desc'),
        };

        $menus = $query->get();
        $viewMode = $request->input('view', 'grid');

        return view('admin.menu.index', compact('menus', 'categories', 'viewMode'));
    }

    /**
     * Menyimpan menu baru beserta file foto opsional dan mencatat log aktivitas.
     */
    public function store(Request $request)
    {
        $this->validateMenu($request);

        $variantGroup = $request->filled('variant_group') ? trim($request->input('variant_group')) : null;
        $variantLabel = $request->filled('variant_label') ? trim($request->input('variant_label')) : null;

        // Deteksi otomatis grup dan label varian dari format nama "Nama (Varian)" jika belum diisi
        if (! $variantGroup && preg_match('/^(.+?)\s*\(([^)]+)\)\s*$/', $request->input('name'), $m)) {
            $variantGroup = trim($m[1]);
            $variantLabel = trim($m[2]);
        }

        $menu = Menu::create([
            'name' => $request->input('name'),
            'variant_group' => $variantGroup,
            'variant_label' => $variantLabel,
            'category_id' => $request->input('category_id'),
            'price' => $request->input('price'),
            'description' => $request->input('description'),
            'image' => null,
            'is_available' => $request->boolean('is_available', true),
            'is_best_seller' => $request->boolean('is_best_seller', false),
            'sold_count' => 0,
        ]);

        if ($request->hasFile('image_file')) {
            $menu->updateImageFile($request->file('image_file'));
            $menu->save();
        }

        ActivityLog::create([
            'user_name' => Auth::user()->name,
            'role' => Auth::user()->role,
            'activity' => "Menambahkan menu baru: {$menu->name} (Rp ".number_format($menu->price, 0, ',', '.').')',
            'activity_type' => 'menu',
            'ip_address' => $request->ip(),
        ]);

        return back()->with('success', "Menu {$menu->name} berhasil ditambahkan!");
    }

    /**
     * Memperbarui data menu yang sudah ada beserta foto baru jika diunggah.
     */
    public function update(Request $request, $id)
    {
        $this->validateMenu($request);

        $menu = Menu::findOrFail($id);

        $variantGroup = $request->filled('variant_group') ? trim($request->input('variant_group')) : null;
        $variantLabel = $request->filled('variant_label') ? trim($request->input('variant_label')) : null;

        if (! $variantGroup && preg_match('/^(.+?)\s*\(([^)]+)\)\s*$/', $request->input('name'), $m)) {
            $variantGroup = trim($m[1]);
            $variantLabel = trim($m[2]);
        }

        $data = [
            'name' => $request->input('name'),
            'variant_group' => $variantGroup,
            'variant_label' => $variantLabel,
            'category_id' => $request->input('category_id'),
            'price' => $request->input('price'),
            'description' => $request->input('description'),
            'is_available' => $request->boolean('is_available'),
            'is_best_seller' => $request->boolean('is_best_seller'),
        ];

        if ($request->hasFile('image_file')) {
            $data['image'] = $menu->updateImageFile($request->file('image_file'));
        }

        $menu->update($data);

        ActivityLog::create([
            'user_name' => Auth::user()->name,
            'role' => Auth::user()->role,
            'activity' => "Memperbarui informasi menu: {$menu->name}",
            'activity_type' => 'menu',
            'ip_address' => $request->ip(),
        ]);

        return back()->with('success', "Perubahan menu {$menu->name} berhasil disimpan.");
    }

    /**
     * Menduplikasi data menu yang dipilih dengan nama berakhiran "(Salinan)".
     */
    public function duplicate($id)
    {
        $original = Menu::findOrFail($id);
        $duplicate = $original->replicate();
        $duplicate->name = "{$original->name} (Salinan)";
        $duplicate->sold_count = 0;
        $duplicate->save();

        ActivityLog::create([
            'user_name' => Auth::user()->name,
            'role' => Auth::user()->role,
            'activity' => "Menduplikasi menu {$original->name}",
            'activity_type' => 'menu',
            'ip_address' => request()->ip(),
        ]);

        return back()->with('success', "Menu {$original->name} berhasil diduplikasi.");
    }

    /**
     * Mengubah status ketersediaan menu (Tersedia / Habis).
     */
    public function toggleAvailable($id)
    {
        $menu = Menu::findOrFail($id);
        $menu->is_available = ! $menu->is_available;
        $menu->save();

        $statusStr = $menu->is_available ? 'Tersedia' : 'Habis';

        ActivityLog::create([
            'user_name' => Auth::user()->name,
            'role' => Auth::user()->role,
            'activity' => "Mengubah status ketersediaan menu {$menu->name} menjadi {$statusStr}",
            'activity_type' => 'menu',
            'ip_address' => request()->ip(),
        ]);

        return back()->with('success', "Status menu {$menu->name} diubah menjadi {$statusStr}.");
    }

    /**
     * Mengubah status bestseller menu (Bestseller / Biasa).
     */
    public function toggleBestSeller($id)
    {
        $menu = Menu::findOrFail($id);
        $menu->is_best_seller = ! $menu->is_best_seller;
        $menu->save();

        $statusStr = $menu->is_best_seller ? 'Bestseller' : 'Biasa';

        ActivityLog::create([
            'user_name' => Auth::user()->name,
            'role' => Auth::user()->role,
            'activity' => "Mengubah status bestseller menu {$menu->name} menjadi {$statusStr}",
            'activity_type' => 'menu',
            'ip_address' => request()->ip(),
        ]);

        return back()->with('success', "Status bestseller menu {$menu->name} berhasil diubah menjadi {$statusStr}.");
    }

    /**
     * Melakukan soft delete pada menu agar data historis transaksi tetap terjaga.
     */
    public function destroy($id)
    {
        $menu = Menu::findOrFail($id);
        $name = $menu->name;
        // Soft delete: tandai deleted_at tanpa menghapus file gambar fisik agar data rekap historis tetap utuh
        $menu->delete();

        ActivityLog::create([
            'user_name' => Auth::user()->name,
            'role' => Auth::user()->role,
            'activity' => "Menghapus menu: {$name} (Soft Delete)",
            'activity_type' => 'menu',
            'ip_address' => request()->ip(),
        ]);

        return back()->with('success', "Menu {$name} berhasil dihapus (tetap tersimpan untuk data rekap).");
    }

    /**
     * Memulihkan menu yang sebelumnya dihapus (soft delete).
     */
    public function restore($id)
    {
        $menu = Menu::onlyTrashed()->findOrFail($id);
        $name = $menu->name;
        $menu->restore();

        ActivityLog::create([
            'user_name' => Auth::user()->name,
            'role' => Auth::user()->role,
            'activity' => "Memulihkan menu: {$name}",
            'activity_type' => 'menu',
            'ip_address' => request()->ip(),
        ]);

        return back()->with('success', "Menu {$name} berhasil dipulihkan.");
    }

    /**
     * Menggabungkan beberapa menu terpilih menjadi satu grup varian melalui MenuMergeService.
     */
    public function mergeMenus(Request $request, MenuMergeService $merge)
    {
        $data = $request->validate([
            'menu_ids' => 'required|array|min:2',
            'menu_ids.*' => 'required|integer|exists:menu,id',
        ], [
            'menu_ids.min' => 'Pilih minimal dua menu untuk digabungkan.',
        ]);

        try {
            $parent = $merge->mergeMenus($data['menu_ids'], Auth::user());
        } catch (ValidationException $exception) {
            return back()->with('error', collect($exception->errors())->flatten()->first());
        }

        return back()->with('success', "Menu berhasil digabungkan menjadi {$parent->name}.");
    }

    /**
     * Memvalidasi data input form pembuatan dan pembaruan menu.
     */
    private function validateMenu(Request $request): void
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'variant_group' => 'nullable|string|max:100',
            'variant_label' => 'nullable|string|max:50',
            'category_id' => 'required|exists:kategori,id',
            'price' => 'required|numeric|min:0',
            'description' => 'nullable|string',
            'image_file' => 'nullable|file',
            'variants' => 'nullable|array',
        ], [
            'image_file.file' => 'Foto menu harus berupa file valid.',
        ]);
    }
}
