<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Menu;
use App\Services\MenuMergeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * Controller untuk mengelola katalog menu, varian, dan kategori pada panel admin.
 */
class CatalogController extends Controller
{
    /**
     * Menampilkan daftar menu dan kategori dengan dukungan filter, pencarian, pengurutan, serta respons AJAX.
     */
    public function index(Request $request)
    {
        $activeCategories = Category::where('is_active', true)->orderBy('order', 'asc')->get();
        $categories = Category::withCount('menus')->orderBy('order', 'asc')->get();

        $status = $request->input('status', 'all');
        if ($status === 'trashed') {
            $menuQuery = Menu::onlyTrashed()->with('category');
        } else {
            $menuQuery = Menu::with('category');
            if ($status === 'available') {
                $menuQuery->where('is_available', true);
            } elseif ($status === 'unavailable') {
                $menuQuery->where('is_available', false);
            }

            // Tampilkan hanya 1 baris perwakilan per variant_group agar menu bervarian tidak tampil ganda
            $menuQuery->where(function ($q) {
                $q->whereNull('variant_group')
                    ->orWhere('variant_group', '')
                    ->orWhereIn('id', function ($sub) {
                        $sub->selectRaw('MIN(id)')
                            ->from('menu')
                            ->whereNull('deleted_at')
                            ->whereNotNull('variant_group')
                            ->where('variant_group', '!=', '')
                            ->groupBy('variant_group');
                    });
            });
        }

        if ($request->filled('search')) {
            $search = trim($request->input('search'));
            $menuQuery->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('variant_group', 'like', "%{$search}%")
                    ->orWhere('variant_label', 'like', "%{$search}%")
                    ->orWhereHas('category', function ($catQuery) use ($search) {
                        $catQuery->where('name', 'like', "%{$search}%");
                    });
            });
        }

        if (! $request->filled('search') && $request->filled('category_id') && $request->input('category_id') !== 'all') {
            $menuQuery->where('category_id', $request->input('category_id'));
        }

        match ($request->input('sort', 'terlaris')) {
            'nama' => $menuQuery->orderBy('name', 'asc'),
            'harga_asc' => $menuQuery->orderBy('price', 'asc'),
            'harga_desc' => $menuQuery->orderBy('price', 'desc'),
            default => $menuQuery->orderBy('sold_count', 'desc'),
        };

        // Mode pencarian real-time via AJAX untuk dropdown/autocomplete
        if ($request->ajax() || $request->input('ajax') === '1' || $request->wantsJson()) {
            $results = $menuQuery->take(15)->get()->map(function ($m) {
                return [
                    'id' => $m->id,
                    'name' => $m->catalogDisplayName(),
                    'price_label' => $m->priceRangeLabel(),
                    'category' => $m->category?->name,
                    'variant_label' => $m->variantNameList() ?: $m->variant_label,
                    'image' => $m->image,
                    'is_available' => (bool) $m->is_available,
                    'is_best_seller' => (bool) $m->is_best_seller,
                    'is_trashed' => $m->trashed(),
                    'edit_url' => route('admin.catalog.menu.edit', $m->id),
                ];
            });

            return response()->json([
                'success' => true,
                'total' => $results->count(),
                'data' => $results,
            ]);
        }

        $menus = $menuQuery->paginate(20)->withQueryString();
        $viewMode = $request->input('view', 'grid');

        $totalActiveCount = Menu::count();
        $availableCount = Menu::where('is_available', true)->count();
        $unavailableCount = Menu::where('is_available', false)->count();
        $trashedCount = Menu::onlyTrashed()->count();

        return view('admin.catalog.index', compact(
            'menus',
            'categories',
            'activeCategories',
            'viewMode',
            'totalActiveCount',
            'availableCount',
            'unavailableCount',
            'trashedCount',
            'status'
        ));
    }

    /**
     * Menampilkan formulir pembuatan menu baru.
     */
    public function createMenu()
    {
        $categories = Category::where('is_active', true)->orderBy('order', 'asc')->get();
        if ($categories->isEmpty()) {
            $categories = Category::orderBy('order', 'asc')->get();
        }

        return view('admin.catalog.create', compact('categories'));
    }

    /**
     * Menampilkan formulir edit menu berdasarkan ID.
     */
    public function editMenu($id)
    {
        $menu = Menu::findOrFail($id);
        $categories = Category::where('is_active', true)->orderBy('order', 'asc')->get();
        if ($categories->isEmpty()) {
            $categories = Category::orderBy('order', 'asc')->get();
        }

        return view('admin.catalog.edit', compact('menu', 'categories'));
    }

    /**
     * Menyimpan menu baru beserta foto dan daftar variannya (jika ada).
     */
    public function storeMenu(Request $request)
    {
        $this->validateMenu($request);

        $variantGroup = $request->filled('variant_group') ? trim($request->input('variant_group')) : null;
        $variantLabel = $request->filled('variant_label') ? trim($request->input('variant_label')) : null;

        // Deteksi otomatis grup dan label varian dari format nama seperti "Nama (Varian)" jika tidak diisi manual
        if (! $variantGroup && preg_match('/^(.+?)\s*\(([^)]+)\)\s*$/', $request->input('name'), $m)) {
            $variantGroup = trim($m[1]);
            $variantLabel = trim($m[2]);
        }

        $variantItems = $this->extractVariantItems($request);
        $initialPrice = $variantItems !== [] ? $variantItems[0]['price'] : (float) $request->input('price');

        $menu = Menu::create([
            'name' => $request->input('name'),
            'variant_group' => $variantGroup,
            'variant_label' => $variantLabel,
            'category_id' => $request->input('category_id'),
            'price' => $initialPrice,
            'description' => $request->input('description'),
            'image' => null,
            'is_available' => $request->boolean('is_available', true),
            'is_best_seller' => $request->boolean('is_best_seller', false),
            'sold_count' => 0,
        ]);

        $imageWarning = $this->detectPhpUploadError();
        if ($request->hasFile('image_file')) {
            try {
                $menu->updateImageFile($request->file('image_file'));
                $menu->save();
                if (! $menu->fresh()?->getRawOriginal('image')) {
                    throw new \RuntimeException('Path foto tidak tersimpan ke database.');
                }
            } catch (\Throwable $e) {
                Log::error('Gagal menyimpan foto menu baru: '.$e->getMessage(), ['exception' => $e]);
                $imageWarning = 'Menu tersimpan, tetapi foto gagal diunggah. Silakan unggah ulang foto (lebih kecil) lewat tombol Edit.';
            }
        }

        $this->syncVariantItems($request, $menu, $variantGroup);

        $this->recordActivity(
            $request,
            "Menambahkan menu baru: {$menu->name} (Rp ".number_format((float) $menu->price, 0, ',', '.').')'
        );

        $redirect = redirect()->route('admin.catalog.index')->with('success', "Menu {$menu->name} berhasil ditambahkan!");

        return $imageWarning ? $redirect->with('error', $imageWarning) : $redirect;
    }

    /**
     * Memperbarui data menu yang sudah ada beserta foto dan sinkronisasi variannya.
     */
    public function updateMenu(Request $request, $id)
    {
        $this->validateMenu($request);

        $menu = Menu::findOrFail($id);

        $variantGroup = $request->filled('variant_group') ? trim($request->input('variant_group')) : null;
        $variantLabel = $request->filled('variant_label') ? trim($request->input('variant_label')) : null;

        if (! $variantGroup && preg_match('/^(.+?)\s*\(([^)]+)\)\s*$/', $request->input('name'), $m)) {
            $variantGroup = trim($m[1]);
            $variantLabel = trim($m[2]);
        }

        $variantItems = $this->extractVariantItems($request);
        $resolvedPrice = $variantItems !== [] ? $variantItems[0]['price'] : (float) $request->input('price');

        $data = [
            'name' => $request->input('name'),
            'variant_group' => $variantGroup,
            'variant_label' => $variantLabel,
            'category_id' => $request->input('category_id'),
            'price' => $resolvedPrice,
            'description' => $request->input('description'),
            'is_available' => $request->boolean('is_available'),
            'is_best_seller' => $request->boolean('is_best_seller'),
        ];

        $imageWarning = $this->detectPhpUploadError();
        if ($request->hasFile('image_file')) {
            try {
                $data['image'] = $menu->updateImageFile($request->file('image_file'));
            } catch (\Throwable $e) {
                Log::error('Gagal memperbarui foto menu: '.$e->getMessage(), ['exception' => $e]);
                $imageWarning = 'Perubahan tersimpan, tetapi foto baru gagal diunggah. Silakan coba foto yang lebih kecil.';
            }
        }

        $menu->update($data);

        $this->syncVariantItems($request, $menu, $variantGroup);

        $this->recordActivity($request, "Memperbarui informasi menu: {$menu->name}");

        $redirect = redirect()->route('admin.catalog.index')->with('success', "Perubahan menu {$menu->name} berhasil disimpan.");

        return $imageWarning ? $redirect->with('error', $imageWarning) : $redirect;
    }

    /**
     * Deteksi kegagalan upload dari PHP sebelum mencapai request Laravel.
     */
    private function detectPhpUploadError(): ?string
    {
        if (isset($_FILES['image_file']['error']) && $_FILES['image_file']['error'] !== UPLOAD_ERR_OK && $_FILES['image_file']['error'] !== UPLOAD_ERR_NO_FILE) {
            Log::error('Upload foto menu ditolak PHP, kode error: '.$_FILES['image_file']['error']);

            return 'Menu tersimpan, tetapi foto ditolak server (kode '.$_FILES['image_file']['error'].'). Buka /admin/diagnostik-foto untuk detail.';
        }

        return null;
    }

    /**
     * Catat log aktivitas tanpa pernah menggagalkan penyimpanan menu.
     */
    private function recordActivity(Request $request, string $activity): void
    {
        try {
            ActivityLog::create([
                'user_name' => Auth::user()->name,
                'role' => Auth::user()->role ?: 'admin',
                'activity' => $activity,
                'activity_type' => 'menu',
                'ip_address' => $request->ip(),
            ]);
        } catch (\Throwable $e) {
            Log::error('Gagal mencatat log aktivitas menu: '.$e->getMessage());
        }
    }

    /**
     * Menduplikasi menu yang dipilih dengan nama berakhiran "(Salinan)".
     */
    public function duplicateMenu($id)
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
     * Mengubah status ketersediaan menu (tersedia/habis), termasuk seluruh varian dalam grupnya.
     */
    public function toggleMenuAvailable($id)
    {
        $menu = Menu::findOrFail($id);
        $nextAvailable = ! $menu->is_available;

        // Jika menu memiliki grup varian, perbarui status ketersediaan untuk seluruh varian dalam grup
        if ($menu->hasVariantGroup()) {
            Menu::where('variant_group', $menu->variant_group)->update(['is_available' => $nextAvailable]);
        } else {
            $menu->is_available = $nextAvailable;
            $menu->save();
        }

        $status = $nextAvailable ? 'tersedia' : 'habis';

        ActivityLog::create([
            'user_name' => Auth::user()->name,
            'role' => Auth::user()->role,
            'activity' => "Mengubah status ketersediaan menu {$menu->name} menjadi {$status}",
            'activity_type' => 'menu',
            'ip_address' => request()->ip(),
        ]);

        return back()->with('success', "Status menu {$menu->name} diubah menjadi {$status}.");
    }

    /**
     * Mengubah status bestseller menu antara bestseller dan reguler.
     */
    public function toggleMenuBestSeller($id)
    {
        $menu = Menu::findOrFail($id);
        $menu->is_best_seller = ! $menu->is_best_seller;
        $menu->save();

        $status = $menu->is_best_seller ? 'bestseller' : 'reguler';

        ActivityLog::create([
            'user_name' => Auth::user()->name,
            'role' => Auth::user()->role,
            'activity' => "Mengubah status bestseller menu {$menu->name} menjadi {$status}",
            'activity_type' => 'menu',
            'ip_address' => request()->ip(),
        ]);

        return back()->with('success', "Status bestseller menu {$menu->name} berhasil diperbarui.");
    }

    /**
     * Melakukan soft delete pada menu (dan seluruh variannya jika tergabung dalam variant_group).
     */
    public function destroyMenu($id)
    {
        $menu = Menu::findOrFail($id);
        $name = $menu->catalogDisplayName();
        // Soft delete: tandai deleted_at tanpa menghapus file gambar fisik agar data rekap historis tetap utuh
        if ($menu->hasVariantGroup()) {
            Menu::where('variant_group', $menu->variant_group)->delete();
        } else {
            $menu->delete();
        }

        ActivityLog::create([
            'user_name' => Auth::user()->name,
            'role' => Auth::user()->role,
            'activity' => "Menghapus menu: {$name} (Soft Delete)",
            'activity_type' => 'menu',
            'ip_address' => request()->ip(),
        ]);

        $fallback = route('admin.catalog.index', ['tab' => 'menu']);
        $previous = url()->previous();
        $target = ($previous && ! str_contains($previous, '/edit') && $previous !== url('/')) ? $previous : $fallback;

        return redirect()->to($target)->with('success', "Menu \"{$name}\" berhasil dihapus. Menu tidak akan tampil di katalog dan tidak bisa dipesan, namun data historisnya tetap tersimpan untuk rekap transaksi cafe.");
    }

    /**
     * Memulihkan menu yang sebelumnya dihapus (soft delete) agar kembali aktif di katalog.
     */
    public function restoreMenu($id)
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

        $fallback = route('admin.catalog.index', ['tab' => 'menu', 'status' => 'trashed']);
        $previous = url()->previous();
        $target = ($previous && $previous !== url('/')) ? $previous : $fallback;

        return redirect()->to($target)->with('success', "Menu \"{$name}\" berhasil dipulihkan dan aktif kembali di katalog.");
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
     * Ekstrak daftar varian valid (label tidak kosong) dari request.
     *
     * @return array<int, array{id: ?int, label: string, price: float}>
     */
    private function extractVariantItems(Request $request): array
    {
        $rawItems = $request->input('variant_items');
        if (! is_array($rawItems)) {
            return [];
        }

        $items = [];
        foreach ($rawItems as $rawItem) {
            if (! is_array($rawItem)) {
                continue;
            }
            $label = trim((string) ($rawItem['label'] ?? ''));
            if ($label === '') {
                continue;
            }

            $price = is_numeric($rawItem['price'] ?? null)
                ? (float) $rawItem['price']
                : 0.0;

            $items[] = [
                'id' => ! empty($rawItem['id']) ? (int) $rawItem['id'] : null,
                'label' => $label,
                'price' => $price,
            ];
        }

        return $items;
    }

    /**
     * Sinkronkan daftar varian beserta harga khususnya ke baris menu terkait.
     */
    private function syncVariantItems(Request $request, Menu $primaryMenu, ?string $variantGroup): void
    {
        $items = $this->extractVariantItems($request);
        if ($items === []) {
            return;
        }

        $baseName = trim((string) preg_replace('/\s*\([^)]*\)\s*$/', '', $primaryMenu->name)) ?: $primaryMenu->name;
        $groupName = filled($variantGroup) ? trim($variantGroup) : $baseName;
        $sharedImage = $primaryMenu->getRawOriginal('image');
        $hasMultiple = count($items) > 1;

        $first = array_shift($items);
        $primaryMenu->update([
            'name' => $hasMultiple ? "{$baseName} ({$first['label']})" : $primaryMenu->name,
            'variant_group' => $groupName,
            'variant_label' => $first['label'],
            'price' => $first['price'],
        ]);

        foreach ($items as $item) {
            $sibling = $item['id'] ? Menu::find($item['id']) : null;
            $payload = [
                'name' => "{$baseName} ({$item['label']})",
                'variant_group' => $groupName,
                'variant_label' => $item['label'],
                'category_id' => $primaryMenu->category_id,
                'unit' => $primaryMenu->unit,
                'price' => $item['price'],
                'description' => $primaryMenu->description,
                'is_available' => $primaryMenu->is_available,
                'is_best_seller' => $primaryMenu->is_best_seller,
            ];

            if ($sharedImage) {
                $payload['image'] = $sharedImage;
            }

            if ($sibling && $sibling->id !== $primaryMenu->id) {
                $sibling->update($payload);
            } else {
                Menu::create(array_merge($payload, [
                    'sold_count' => 0,
                ]));
            }
        }
    }

    /**
     * Memvalidasi input data menu beserta daftar varian jika tersedia.
     */
    private function validateMenu(Request $request): void
    {
        $hasVariants = $this->extractVariantItems($request) !== [];

        $request->validate([
            'name' => 'required|string|max:255',
            'variant_group' => 'nullable|string|max:100',
            'variant_label' => 'nullable|string|max:50',
            'category_id' => 'required|exists:kategori,id',
            'price' => ($hasVariants ? 'nullable' : 'required').'|numeric|min:0',
            'description' => 'nullable|string',
            'image_file' => 'nullable|file',
            'variants' => 'nullable|array',
            'variant_items' => 'nullable|array',
            'variant_items.*.id' => 'nullable|integer|exists:menu,id',
            'variant_items.*.label' => 'nullable|string|max:50',
            'variant_items.*.price' => 'required_with:variant_items.*.label|nullable|numeric|min:0',
        ], [
            'image_file.file' => 'Foto menu harus berupa file valid.',
            'image_file.uploaded' => 'Foto gagal diunggah karena ukurannya melebihi batas server. Gunakan foto yang lebih kecil.',
        ]);
    }

    /**
     * Menyimpan kategori baru dari halaman manajemen katalog dan mencatat log aktivitas.
     */
    public function storeCategory(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'icon' => 'nullable|string|max:50',
            'description' => 'nullable|string',
            'order' => 'nullable|integer',
            'is_active' => 'nullable|boolean',
        ]);

        $category = Category::create([
            'name' => $validated['name'],
            'icon' => $validated['icon'] ?: 'coffee',
            'description' => $validated['description'] ?? null,
            'order' => $validated['order'] ?? 0,
            'is_active' => $request->boolean('is_active', true),
        ]);

        ActivityLog::create([
            'user_name' => Auth::user()->name,
            'role' => Auth::user()->role,
            'activity' => "Menambahkan kategori baru: {$category->name}",
            'activity_type' => 'menu',
            'ip_address' => $request->ip(),
        ]);

        return back()->with('success', "Kategori {$category->name} berhasil ditambahkan!");
    }

    /**
     * Memperbarui data kategori yang ada dan mencatat log aktivitas.
     */
    public function updateCategory(Request $request, $id)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'icon' => 'nullable|string|max:50',
            'description' => 'nullable|string',
            'order' => 'nullable|integer',
            'is_active' => 'nullable|boolean',
        ]);

        $category = Category::findOrFail($id);
        $category->update([
            'name' => $validated['name'],
            'icon' => $validated['icon'] ?: $category->icon,
            'description' => $validated['description'] ?? $category->description,
            'order' => $validated['order'] ?? $category->order,
            'is_active' => $request->boolean('is_active'),
        ]);

        ActivityLog::create([
            'user_name' => Auth::user()->name,
            'role' => Auth::user()->role,
            'activity' => "Memperbarui kategori: {$category->name}",
            'activity_type' => 'menu',
            'ip_address' => $request->ip(),
        ]);

        return back()->with('success', "Kategori {$category->name} berhasil diperbarui.");
    }

    /**
     * Menghapus kategori apabila tidak lagi memiliki menu terkait.
     */
    public function destroyCategory($id)
    {
        $category = Category::withCount('menus')->findOrFail($id);

        if ($category->menus_count > 0) {
            return back()->with('error', "Kategori {$category->name} tidak dapat dihapus karena masih memiliki {$category->menus_count} menu terkait.");
        }

        $name = $category->name;
        $category->delete();

        ActivityLog::create([
            'user_name' => Auth::user()->name,
            'role' => Auth::user()->role,
            'activity' => "Menghapus kategori: {$name}",
            'activity_type' => 'menu',
            'ip_address' => request()->ip(),
        ]);

        return back()->with('success', "Kategori {$name} telah berhasil dihapus.");
    }
}
