{{--
    Manajemen Menu — Menu & Kategori tab partial
    Mobile  : square-card grid, 2-col; no list/grid toggle
    Tablet  : square-card grid, 3-col (md), max-w-4xl centered
    Desktop : unchanged grid/table views with full toolbar

    All routes, JS modal functions, and data logic are untouched.
--}}

{{-- =========================================================
     MOBILE / TABLET LAYOUT  (hidden on lg+)
     ========================================================= --}}
<div class="lg:hidden space-y-0">

    {{-- Sticky search + filter row --}}
    <div class="sticky top-[calc(4rem+env(safe-area-inset-top,0px))] z-20 bg-[#F2F5E2] pt-2 pb-2 -mx-3.5 px-3.5 sm:-mx-5 sm:px-5 border-b border-[#E3DEA4]/60">

        {{-- Search bar + action-sheet trigger --}}
        <div class="flex items-center gap-2">
            <div class="flex-1 min-w-0">
                <button type="button"
                        onclick="openMenuSearchModal()"
                        class="w-full h-12 bg-[#F2F5E2] border border-[#E3DEA4] rounded-full pl-10 pr-4 flex items-center justify-between text-left cursor-pointer transition-all active:scale-[0.99] relative">
                    <i data-lucide="search" class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-[#775533]"></i>
                    <span class="text-sm {{ request('search') ? 'text-[#290024] font-semibold' : 'text-[#775533]/60' }} truncate">
                        {{ request('search') ? 'Pencarian: "' . request('search') . '"' : 'Cari nama menu, varian, rasa...' }}
                    </span>
                    @if(request('search'))
                        <a href="{{ route('admin.catalog.index', array_merge(request()->except('search', 'page'), ['tab' => 'menu'])) }}"
                           onclick="event.stopPropagation()"
                           class="w-7 h-7 rounded-full bg-[#E3DEA4]/70 hover:bg-[#E3DEA4] text-[#290024] flex items-center justify-center transition-colors shrink-0"
                           title="Hapus pencarian">
                            <i data-lucide="x" class="w-3.5 h-3.5"></i>
                        </a>
                    @endif
                </button>
            </div>

            {{-- Filter & Sort sheet --}}
            @php
                $activeFilterCount = collect([
                    request('sort') && request('sort') !== 'terlaris' ? 1 : 0,
                    request('status') ? 1 : 0,
                ])->sum();
            @endphp
            <x-mobile.filter-sheet
                id="catalog-filter-sheet"
                :badge-count="$activeFilterCount"
                label="Filter & Urut"
            >
                {{-- Sort options --}}
                <div class="space-y-2">
                    <p class="text-xs font-bold text-[#290024] uppercase tracking-wide">Urutan</p>
                    @foreach([
                        'terlaris'   => 'Terlaris',
                        'nama'       => 'Nama (A-Z)',
                        'harga_asc'  => 'Harga Terendah',
                        'harga_desc' => 'Harga Tertinggi',
                    ] as $sortKey => $sortLabel)
                        <a
                            href="{{ route('admin.catalog.index', array_merge(request()->query(), ['sort' => $sortKey, 'page' => 1])) }}"
                            class="flex items-center justify-between w-full py-2.5 px-4 rounded-2xl text-sm transition-colors {{ request('sort', 'terlaris') === $sortKey ? 'bg-[#290024] text-[#F2F5E2] font-semibold' : 'text-[#290024] hover:bg-[#E3DEA4]/50' }}"
                            onclick="closeBottomSheet('catalog-filter-sheet')"
                        >
                            <span>{{ $sortLabel }}</span>
                            @if(request('sort', 'terlaris') === $sortKey)
                                <i data-lucide="check" class="w-4 h-4"></i>
                            @endif
                        </a>
                    @endforeach
                </div>

                <div class="h-px bg-[#E3DEA4]/60 my-3"></div>

                {{-- Status filter --}}
                <div class="space-y-2">
                    <p class="text-xs font-bold text-[#290024] uppercase tracking-wide">Status</p>
                    @foreach(['all' => 'Semua Aktif', 'available' => 'Tersedia', 'unavailable' => 'Habis (Nonaktif)', 'trashed' => 'Terhapus (Arsip Rekap)'] as $statusKey => $statusLabel)
                        <a
                            href="{{ route('admin.catalog.index', array_merge(request()->query(), ['status' => $statusKey === 'all' ? null : $statusKey, 'page' => 1])) }}"
                            class="flex items-center justify-between w-full py-2.5 px-4 rounded-2xl text-sm transition-colors {{ (request('status', 'all') === $statusKey || ($statusKey === 'all' && !request('status'))) ? 'bg-[#290024] text-[#F2F5E2] font-semibold' : 'text-[#290024] hover:bg-[#E3DEA4]/50' }}"
                            onclick="closeBottomSheet('catalog-filter-sheet')"
                        >
                            <span>{{ $statusLabel }}</span>
                            @if(request('status', 'all') === $statusKey || ($statusKey === 'all' && !request('status')))
                                <i data-lucide="check" class="w-4 h-4"></i>
                            @endif
                        </a>
                    @endforeach
                </div>

                <div class="h-px bg-[#E3DEA4]/60 my-3"></div>

                <x-slot:footer>
                    <a
                        href="{{ route('admin.catalog.index', ['tab' => 'menu']) }}"
                        class="block w-full text-center py-3 rounded-2xl text-sm font-semibold text-[#290024] border border-[#E3DEA4] hover:bg-[#E3DEA4]/60 transition-colors"
                        onclick="closeBottomSheet('catalog-filter-sheet')"
                    >
                        Atur Ulang Filter
                    </a>
                </x-slot:footer>
            </x-mobile.filter-sheet>

            {{-- More-actions (Gabungkan, Kelola Kategori) --}}
            <x-mobile.action-sheet id="catalog-more-actions" label="Aksi Lainnya">
                <button
                    type="button"
                    onclick="closeBottomSheet('catalog-more-actions'); openMergeMenuModal();"
                    class="flex items-center gap-3 w-full px-4 py-3.5 rounded-2xl text-sm font-semibold text-[#290024] hover:bg-[#E3DEA4]/50 transition-colors text-left min-h-[48px]"
                >
                    <i data-lucide="combine" class="w-5 h-5 text-[#775533] shrink-0"></i>
                    <span>Gabungkan Menu</span>
                </button>
                <a
                    href="{{ route('admin.catalog.index', ['tab' => 'menu', '#' => 'kategori']) }}"
                    onclick="closeBottomSheet('catalog-more-actions')"
                    class="flex items-center gap-3 w-full px-4 py-3.5 rounded-2xl text-sm font-semibold text-[#290024] hover:bg-[#E3DEA4]/50 transition-colors text-left min-h-[48px]"
                >
                    <i data-lucide="folder" class="w-5 h-5 text-[#775533] shrink-0"></i>
                    <span>Kelola Kategori</span>
                </a>
            </x-mobile.action-sheet>
        </div>

        {{-- Category chips --}}
        @php
            $chips = array_merge(
                [[
                    'label'  => 'Semua',
                    'count'  => \App\Models\Menu::count(),
                    'href'   => route('admin.catalog.index', array_merge(request()->query(), ['category_id' => 'all', 'page' => 1])),
                    'active' => !request('category_id') || request('category_id') === 'all',
                ]],
                $categories->map(fn ($cat) => [
                    'label'  => $cat->name,
                    'count'  => $cat->menus()->count(),
                    'href'   => route('admin.catalog.index', array_merge(request()->query(), ['category_id' => $cat->id, 'page' => 1])),
                    'active' => request('category_id') == $cat->id,
                ])->toArray()
            );
        @endphp
        <div class="mt-2">
            <x-mobile.chip-scroller :chips="$chips" id="catalog-chips" />
        </div>
    </div>

    {{-- Results summary --}}
    <div class="flex items-center pt-3 pb-2 text-xs text-[#775533]">
        <div class="flex items-center gap-2 min-w-0">
            <span>Menampilkan {{ $menus->firstItem() ?? 0 }}–{{ $menus->lastItem() ?? 0 }} dari {{ $menus->total() }} menu</span>
            @if(request('search'))
                <span class="text-[#290024] font-semibold truncate hidden sm:inline">&bull; "{{ request('search') }}"</span>
            @endif
        </div>
    </div>

    {{-- MENU ITEMS: square-card grid, one card per menu --}}
    <div class="grid grid-cols-2 md:grid-cols-3 gap-3 md:max-w-4xl md:mx-auto">
        @forelse($menus as $menu)
            @php
                $sheetId  = 'menu-action-' . $menu->id;
                $isTrashed = $menu->trashed();
                $isBest   = (bool) $menu->is_best_seller;
                $isAvail  = (bool) $menu->is_available;
                $menuJson = Illuminate\Support\Js::from($menu);
            @endphp

            {{-- Single card per menu --}}
            <div
                data-menu-id="{{ $menu->id }}"
                data-menu-item="true"
                data-search-text="{{ strtolower($menu->name . ' ' . ($menu->variant_group ?? '') . ' ' . ($menu->variant_label ?? '') . ' ' . ($menu->description ?? '') . ' ' . ($menu->category?->name ?? '')) }}"
                class="bg-[#F2F5E2] rounded-2xl border border-[#E3DEA4]/60 shadow-sm overflow-hidden flex flex-col transition-all hover:border-[#290024]/20 {{ $isTrashed ? 'opacity-75 bg-gray-100/80 border-dashed border-red-300' : '' }}"
            >
                {{-- Square photo area --}}
                <div class="relative w-full aspect-square bg-[#E3DEA4]/40 overflow-hidden shrink-0">
                    <img
                        src="{{ $menu->image }}"
                        alt="{{ $menu->name }}"
                        class="w-full h-full object-cover cursor-pointer"
                        loading="lazy"
                        onerror="this.onerror=null; this.src='{{ asset('images/logo.png') }}'; this.classList.add('p-3', 'object-contain', 'opacity-50');"
                        onclick="openBottomSheet('{{ $sheetId }}')"
                    >
                    {{-- Badges --}}
                    @if($isTrashed)
                        <span class="absolute top-1.5 left-1.5 bg-red-800 text-white text-[8px] font-bold px-1.5 py-0.5 rounded shadow-xs leading-none whitespace-nowrap">
                            Terhapus (Rekap)
                        </span>
                    @elseif($isBest)
                        <span class="absolute top-1.5 left-1.5 bg-[#D4954D] text-[#290024] text-[8px] font-bold px-1.5 py-0.5 rounded shadow-xs leading-none whitespace-nowrap">
                            Best Seller
                        </span>
                    @endif
                    @if(!$isTrashed && !$isAvail)
                        <span class="absolute top-1.5 right-1.5 bg-[#775533] text-beige text-[8px] font-bold px-1.5 py-0.5 rounded shadow-xs leading-none">
                            Habis
                        </span>
                    @endif

                    {{-- 3-dots action sheet trigger: bottom-right --}}
                    <button
                        type="button"
                        onclick="openBottomSheet('{{ $sheetId }}')"
                        class="absolute bottom-1.5 right-1.5 w-6 h-6 rounded-full bg-[#290024]/70 hover:bg-[#290024] text-[#F2F5E2] flex items-center justify-center backdrop-blur-xs transition-colors shadow-xs"
                        aria-label="Aksi untuk {{ $menu->name }}"
                    >
                        <i data-lucide="more-horizontal" class="w-3.5 h-3.5"></i>
                    </button>
                </div>

                {{-- Text body --}}
                <div
                    onclick="openBottomSheet('{{ $sheetId }}')"
                    class="flex-1 flex flex-col px-2.5 pt-2 pb-1 text-left min-w-0 w-full cursor-pointer focus:outline-none"
                    role="button"
                    tabindex="0"
                    onkeydown="if(event.key==='Enter'||event.key===' '){openBottomSheet('{{ $sheetId }}')}"
                    aria-label="Detail {{ $menu->name }}"
                >
                    {{-- Name: 2-line clamp, fixed height for alignment --}}
                    <h3 class="font-bold text-[11px] sm:text-xs text-[#290024] line-clamp-2 leading-tight" style="min-height:2.4em">
                        {{ $menu->trashed() ? $menu->name : $menu->catalogDisplayName() }}
                    </h3>
                    {{-- Category: olive wood --}}
                    <p class="text-[10px] text-[#775533] mt-0.5 truncate font-medium">
                        {{ $menu->category?->name }}
                    </p>
                    {{-- Price: single line, tabular, bold --}}
                    <p class="font-bold text-[11px] sm:text-xs text-[#290024] mt-auto pt-1 whitespace-nowrap tabular-nums">
                        {{ $menu->priceRangeLabel() }}
                    </p>
                </div>

                {{-- Footer: availability label + toggle / restore button --}}
                <div
                    class="px-2.5 py-1.5 border-t border-[#E3DEA4]/40 flex items-center justify-between"
                    onclick="event.stopPropagation()"
                >
                    @if($isTrashed)
                        <span class="text-[9px] sm:text-[10px] font-semibold text-red-700">Terhapus (Rekap)</span>
                        <form action="{{ route('admin.catalog.menu.restore', $menu->id) }}" method="POST">
                            @csrf
                            <button
                                type="submit"
                                class="px-2 py-0.5 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white text-[9px] font-semibold flex items-center gap-1 shadow-xs transition-colors"
                                title="Pulihkan Menu"
                            >
                                <i data-lucide="rotate-ccw" class="w-3 h-3"></i>
                                <span>Pulihkan</span>
                            </button>
                        </form>
                    @else
                        <span class="text-[9px] sm:text-[10px] font-semibold text-[#775533]">
                            {{ $isAvail ? 'Tersedia' : 'Habis' }}
                        </span>
                        <form action="{{ route('admin.catalog.menu.toggle.available', $menu->id) }}" method="POST">
                            @csrf
                            <button
                                type="submit"
                                class="min-w-[44px] min-h-[44px] -my-1.5 -mr-2 flex items-center justify-center p-1 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#D4954D]/70 rounded-full"
                                title="{{ $isAvail ? 'Tandai Habis' : 'Tandai Tersedia' }}"
                                aria-label="{{ $isAvail ? 'Tandai Habis' : 'Tandai Tersedia' }} {{ $menu->name }}"
                            >
                                <div class="w-9 h-5 rounded-full p-0.5 transition-colors {{ $isAvail ? 'bg-[#775533]' : 'bg-[#775533]/30' }}">
                                    <div class="w-4 h-4 rounded-full bg-beige shadow-sm transition-transform {{ $isAvail ? 'translate-x-4' : 'translate-x-0' }}"></div>
                                </div>
                            </button>
                        </form>
                    @endif
                </div>
            </div>

            {{-- Action bottom sheet --}}
            <x-mobile.bottom-sheet :id="$sheetId" :title="$menu->trashed() ? $menu->name : $menu->catalogDisplayName()" :subtitle="$menu->category?->name">
                <div class="space-y-1">
                    @if($isTrashed)
                        <div class="p-3 bg-red-500/10 border border-red-500/20 rounded-xl text-xs text-red-900 leading-relaxed mb-2">
                            Menu ini telah dihapus dari katalog (Soft Delete). Data menu tetap dipertahankan untuk keperluan rekap transaksi cafe.
                        </div>

                        <form action="{{ route('admin.catalog.menu.restore', $menu->id) }}" method="POST">
                            @csrf
                            <button
                                type="submit"
                                class="flex items-center gap-3 w-full px-4 py-3.5 rounded-2xl text-sm font-semibold text-emerald-800 hover:bg-emerald-50 transition-colors text-left min-h-[48px]"
                            >
                                <i data-lucide="rotate-ccw" class="w-5 h-5 text-emerald-600 shrink-0"></i>
                                <span>Pulihkan Menu (Aktifkan Kembali)</span>
                            </button>
                        </form>
                    @else
                        <a
                            href="{{ route('admin.catalog.menu.edit', $menu->id) }}"
                            class="flex items-center gap-3 w-full px-4 py-3.5 rounded-2xl text-sm font-semibold text-[#290024] hover:bg-[#E3DEA4]/50 transition-colors text-left min-h-[48px]"
                        >
                            <i data-lucide="edit" class="w-5 h-5 text-[#775533] shrink-0"></i>
                            <span>Ubah Menu</span>
                        </a>

                        <form action="{{ route('admin.catalog.menu.toggle.available', $menu->id) }}" method="POST">
                            @csrf
                            <button
                                type="submit"
                                class="flex items-center gap-3 w-full px-4 py-3.5 rounded-2xl text-sm font-semibold text-[#290024] hover:bg-[#E3DEA4]/50 transition-colors text-left min-h-[48px]"
                            >
                                <i data-lucide="{{ $isAvail ? 'eye-off' : 'eye' }}" class="w-5 h-5 text-[#775533] shrink-0"></i>
                                <span>{{ $isAvail ? 'Nonaktifkan (Tandai Habis)' : 'Aktifkan (Tandai Tersedia)' }}</span>
                            </button>
                        </form>

                        <form action="{{ route('admin.catalog.menu.duplicate', $menu->id) }}" method="POST">
                            @csrf
                            <button
                                type="submit"
                                class="flex items-center gap-3 w-full px-4 py-3.5 rounded-2xl text-sm font-semibold text-[#290024] hover:bg-[#E3DEA4]/50 transition-colors text-left min-h-[48px]"
                            >
                                <i data-lucide="copy" class="w-5 h-5 text-[#775533] shrink-0"></i>
                                <span>Duplikat Menu</span>
                            </button>
                        </form>

                        <div class="h-px bg-[#E3DEA4]/60 my-2"></div>

                        <button
                            type="button"
                            onclick="closeBottomSheet('{{ $sheetId }}'); openDeleteMenuModal({{ $menu->id }}, '{{ addslashes($menu->trashed() ? $menu->name : $menu->catalogDisplayName()) }}');"
                            class="flex items-center gap-3 w-full px-4 py-3.5 rounded-2xl text-sm font-semibold text-cafe-danger hover:bg-cafe-danger/10 transition-colors text-left min-h-[48px]"
                        >
                            <i data-lucide="trash-2" class="w-5 h-5 text-cafe-danger shrink-0"></i>
                            <span>Hapus Menu</span>
                        </button>
                    @endif
                </div>
            </x-mobile.bottom-sheet>
        @empty
            <div class="col-span-2 md:col-span-3">
                <x-mobile.empty-state
                    icon="coffee"
                    title="Tidak Ada Menu Ditemukan"
                    message="Coba ubah kata kunci pencarian atau atur ulang filter."
                    action-label="Atur Ulang Filter"
                    :action-href="route('admin.catalog.index', ['tab' => 'menu'])"
                />
            </div>
        @endforelse
    </div>


    {{-- Pagination --}}
    @if($menus->hasPages())
        <div class="pt-4 pb-2 sm:max-w-3xl sm:mx-auto">
            {{ $menus->links() }}
        </div>
    @endif

    {{-- Bottom padding >= 112px to clear FAB + bottom nav --}}
    <div class="h-32 sm:h-36"></div>
</div>

{{-- FAB: Tambah Menu (mobile/tablet only) --}}
<x-mobile.fab
    id="catalog-fab-add"
    icon="plus"
    label="Tambah Menu"
    href="{{ route('admin.catalog.menu.create') }}"
/>

{{-- =========================================================
     DESKTOP LAYOUT  (hidden below lg)
     ========================================================= --}}
<div class="hidden lg:block space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h2 class="font-serif text-xl sm:text-2xl font-bold text-cafe-dark">Katalog Menu</h2>
            <p class="text-xs text-cafe-muted mt-0.5">Kelola racikan kopi, minuman segar, camilan, dan aneka hidangan ABS Cafe</p>
        </div>

        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
            <button type="button" onclick="openMergeMenuModal()" class="w-full sm:w-auto px-5 py-2.5 rounded-full bg-cafe-card border border-cafe-beige text-cafe-dark font-semibold text-xs hover:bg-cafe-beige/60 transition-all flex items-center justify-center gap-2">
                <i data-lucide="combine" class="w-4 h-4 text-cafe-bronze"></i>
                <span>Gabungkan Menu</span>
            </button>
            <a href="{{ route('admin.catalog.menu.create') }}" class="w-full sm:w-auto px-5 py-2.5 rounded-full bg-cafe-dark hover:bg-cafe-brown text-cafe-cream font-semibold text-xs shadow-md transition-all flex items-center justify-center gap-2">
                <i data-lucide="plus" class="w-4 h-4 text-[#D4954D]"></i>
                <span>Tambah Menu Baru</span>
            </a>
        </div>
    </div>

    {{-- Status Filter Tabs (Desktop) --}}
    @php
        $currentStatus = request('status', 'all');
    @endphp
    <div class="flex items-center gap-2 overflow-x-auto pb-1 scrollbar-none text-xs">
        <a href="{{ route('admin.catalog.index', array_merge(request()->query(), ['status' => null, 'page' => 1])) }}"
           class="px-3.5 py-1.5 rounded-full font-semibold whitespace-nowrap transition-all flex items-center gap-1.5 {{ $currentStatus === 'all' || !$currentStatus ? 'bg-cafe-dark text-cafe-cream shadow-xs' : 'bg-cafe-card border border-cafe-beige/60 text-cafe-dark hover:bg-cafe-beige/40' }}">
            <span>Semua Aktif</span>
            <span class="px-1.5 py-0.2 rounded-full text-[10px] {{ $currentStatus === 'all' || !$currentStatus ? 'bg-cafe-gold text-cafe-dark' : 'bg-cafe-beige text-cafe-text' }}">
                {{ $totalActiveCount ?? \App\Models\Menu::count() }}
            </span>
        </a>
        <a href="{{ route('admin.catalog.index', array_merge(request()->query(), ['status' => 'available', 'page' => 1])) }}"
           class="px-3.5 py-1.5 rounded-full font-semibold whitespace-nowrap transition-all flex items-center gap-1.5 {{ $currentStatus === 'available' ? 'bg-cafe-dark text-cafe-cream shadow-xs' : 'bg-cafe-card border border-cafe-beige/60 text-cafe-dark hover:bg-cafe-beige/40' }}">
            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
            <span>Tersedia</span>
            <span class="px-1.5 py-0.2 rounded-full text-[10px] {{ $currentStatus === 'available' ? 'bg-cafe-gold text-cafe-dark' : 'bg-cafe-beige text-cafe-text' }}">
                {{ $availableCount ?? \App\Models\Menu::where('is_available', true)->count() }}
            </span>
        </a>
        <a href="{{ route('admin.catalog.index', array_merge(request()->query(), ['status' => 'unavailable', 'page' => 1])) }}"
           class="px-3.5 py-1.5 rounded-full font-semibold whitespace-nowrap transition-all flex items-center gap-1.5 {{ $currentStatus === 'unavailable' ? 'bg-cafe-dark text-cafe-cream shadow-xs' : 'bg-cafe-card border border-cafe-beige/60 text-cafe-dark hover:bg-cafe-beige/40' }}">
            <span class="w-2 h-2 rounded-full bg-amber-500"></span>
            <span>Habis (Nonaktif)</span>
            <span class="px-1.5 py-0.2 rounded-full text-[10px] {{ $currentStatus === 'unavailable' ? 'bg-cafe-gold text-cafe-dark' : 'bg-cafe-beige text-cafe-text' }}">
                {{ $unavailableCount ?? \App\Models\Menu::where('is_available', false)->count() }}
            </span>
        </a>
        <a href="{{ route('admin.catalog.index', array_merge(request()->query(), ['status' => 'trashed', 'page' => 1])) }}"
           class="px-3.5 py-1.5 rounded-full font-semibold whitespace-nowrap transition-all flex items-center gap-1.5 {{ $currentStatus === 'trashed' ? 'bg-red-800 text-white shadow-xs' : 'bg-cafe-card border border-red-200 text-red-700 hover:bg-red-50' }}"
           title="Menu yang dihapus (Soft Delete) tetap tersimpan untuk rekap transaksi cafe">
            <i data-lucide="archive" class="w-3.5 h-3.5 {{ $currentStatus === 'trashed' ? 'text-amber-300' : 'text-red-500' }}"></i>
            <span>Terhapus (Arsip Rekap)</span>
            <span class="px-1.5 py-0.2 rounded-full text-[10px] {{ $currentStatus === 'trashed' ? 'bg-white text-red-800 font-bold' : 'bg-red-100 text-red-700' }}">
                {{ $trashedCount ?? \App\Models\Menu::onlyTrashed()->count() }}
            </span>
        </a>
    </div>

    @if(request('status') === 'trashed')
        <div class="p-3 bg-red-500/10 border border-red-500/20 rounded-2xl flex items-center justify-between gap-3 text-xs text-red-950">
            <div class="flex items-center gap-2">
                <i data-lucide="info" class="w-4 h-4 text-red-700 shrink-0"></i>
                <span><strong>Menu Terhapus (Soft Delete):</strong> Menu pada daftar ini disembunyikan dari katalog pelanggan dan kasir sehingga tidak bisa dipesan lagi. Seluruh data historis transaksi tetap tersimpan untuk rekap laporan cafe.</span>
            </div>
            <a href="{{ route('admin.catalog.index', array_merge(request()->query(), ['status' => null, 'page' => 1])) }}" class="underline font-semibold hover:text-red-700 shrink-0">
                Kembali ke Menu Aktif
            </a>
        </div>
    @endif

    {{-- Toolbar --}}
    <div class="bg-cafe-card p-4 sm:p-5 rounded-2xl shadow-soft border border-cafe-beige/40 flex flex-col md:flex-row items-stretch md:items-center justify-between gap-4">
        {{-- Tombol Kaca Pembesar (Membuka Pop-up Pencarian) --}}
        <div class="flex items-center gap-1.5 shrink-0">
            <button type="button"
                    onclick="openMenuSearchModal()"
                    class="w-10 h-10 rounded-full bg-[#E3DEA4]/50 hover:bg-[#E3DEA4] text-cafe-dark border border-cafe-beige transition-all shadow-xs flex items-center justify-center cursor-pointer group active:scale-95 relative"
                    title="Cari Menu"
                    aria-label="Cari Menu">
                <i data-lucide="search" class="w-4 h-4 text-cafe-bronze group-hover:scale-110 transition-transform"></i>
                @if(request('search'))
                    <span class="absolute top-1 right-1 w-2.5 h-2.5 rounded-full bg-cafe-gold ring-2 ring-cafe-card animate-pulse"></span>
                @endif
            </button>
            @if(request('search'))
                <a href="{{ route('admin.catalog.index', array_merge(request()->except('search', 'page'), ['tab' => 'menu'])) }}"
                   class="p-2 rounded-full hover:bg-cafe-beige/60 text-cafe-muted hover:text-cafe-dark transition-colors shrink-0"
                   title="Hapus Filter Pencarian: '{{ request('search') }}'">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </a>
            @endif
        </div>

        {{-- Category Tabs --}}
        <div class="flex items-center gap-1.5 overflow-x-auto pb-1 md:pb-0 scrollbar-none">
            <a href="{{ route('admin.catalog.index', array_merge(request()->query(), ['category_id' => 'all'])) }}" class="px-3.5 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap transition-all {{ !request('category_id') || request('category_id') === 'all' ? 'bg-cafe-dark text-cafe-cream shadow-xs' : 'bg-cafe-beige/40 text-cafe-text hover:bg-cafe-beige/70' }}">
                Semua ({{ \App\Models\Menu::count() }})
            </a>
            @foreach($categories as $cat)
                <a href="{{ route('admin.catalog.index', array_merge(request()->query(), ['category_id' => $cat->id])) }}" class="px-3.5 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap transition-all {{ request('category_id') == $cat->id ? 'bg-cafe-dark text-cafe-cream shadow-xs' : 'bg-cafe-beige/40 text-cafe-text hover:bg-cafe-beige/70' }}">
                    {{ $cat->name }} ({{ $cat->menus()->count() }})
                </a>
            @endforeach
        </div>

        {{-- Sort & View Mode --}}
        <div class="flex items-center gap-2 shrink-0">
            <div class="flex items-center gap-1 bg-cafe-beige/40 px-3 py-1.5 rounded-full border border-cafe-beige">
                <i data-lucide="arrow-up-down" class="w-3.5 h-3.5 text-cafe-muted"></i>
                <select onchange="location = this.value;" class="bg-transparent text-xs text-cafe-dark font-medium focus:outline-none cursor-pointer">
                    <option value="{{ route('admin.catalog.index', array_merge(request()->query(), ['sort' => 'terlaris'])) }}" {{ request('sort') == 'terlaris' ? 'selected' : '' }}>Terlaris</option>
                    <option value="{{ route('admin.catalog.index', array_merge(request()->query(), ['sort' => 'nama'])) }}" {{ request('sort') == 'nama' ? 'selected' : '' }}>Nama (A-Z)</option>
                    <option value="{{ route('admin.catalog.index', array_merge(request()->query(), ['sort' => 'harga_asc'])) }}" {{ request('sort') == 'harga_asc' ? 'selected' : '' }}>Harga Terendah</option>
                    <option value="{{ route('admin.catalog.index', array_merge(request()->query(), ['sort' => 'harga_desc'])) }}" {{ request('sort') == 'harga_desc' ? 'selected' : '' }}>Harga Tertinggi</option>
                </select>
            </div>

            <div class="flex items-center bg-cafe-beige/40 p-1 rounded-full border border-cafe-beige">
                <a href="{{ route('admin.catalog.index', array_merge(request()->query(), ['view' => 'grid'])) }}" class="p-1.5 rounded-full transition-all {{ $viewMode === 'grid' ? 'bg-cafe-dark text-cafe-cream shadow-xs' : 'text-cafe-muted hover:text-cafe-dark' }}" title="Grid">
                    <i data-lucide="layout-grid" class="w-4 h-4"></i>
                </a>
                <a href="{{ route('admin.catalog.index', array_merge(request()->query(), ['view' => 'table'])) }}" class="p-1.5 rounded-full transition-all {{ $viewMode === 'table' ? 'bg-cafe-dark text-cafe-cream shadow-xs' : 'text-cafe-muted hover:text-cafe-dark' }}" title="Tabel">
                    <i data-lucide="list" class="w-4 h-4"></i>
                </a>
            </div>
        </div>
    </div>

    {{-- Content: Grid or Table --}}
    @if($viewMode === 'grid')
        <div class="grid grid-cols-2 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-3 xl:grid-cols-4 gap-3 sm:gap-5">
            @forelse($menus as $menu)
                @php
                    $isTrashed = $menu->trashed();
                @endphp
                <div data-menu-item="true"
                     data-search-text="{{ strtolower($menu->name . ' ' . ($menu->variant_group ?? '') . ' ' . ($menu->variant_label ?? '') . ' ' . ($menu->description ?? '') . ' ' . ($menu->category?->name ?? '')) }}"
                     class="bg-cafe-card rounded-2xl shadow-soft hover:shadow-soft-lg border border-cafe-beige/50 overflow-hidden flex flex-col justify-between transition-all group {{ $isTrashed ? 'opacity-80 bg-gray-50 border-dashed border-red-300' : '' }}">
                    <div>
                        <div class="relative h-32 sm:h-44 w-full bg-cafe-beige overflow-hidden">
                            <img src="{{ $menu->image }}" alt="{{ $menu->name }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
                                 onerror="this.onerror=null; this.src='{{ asset('images/logo.png') }}'; this.classList.add('p-4', 'object-contain', 'opacity-50');">

                            <div class="absolute top-3 left-3">
                                <span class="px-2.5 py-1 rounded-full bg-[#290024]/80 backdrop-blur-md text-[#F2F5E2] text-[10px] font-semibold tracking-wide">
                                    {{ $menu->category->name }}
                                </span>
                            </div>

                            @if($isTrashed)
                                <div class="absolute top-3 right-3">
                                    <span class="px-2.5 py-1 rounded-full bg-red-800 text-white text-[10px] font-bold shadow-sm flex items-center gap-1">
                                        <i data-lucide="archive" class="w-3 h-3"></i>
                                        <span>Terhapus</span>
                                    </span>
                                </div>
                            @elseif($menu->is_best_seller)
                                <div class="absolute top-3 right-3">
                                    <span class="px-2.5 py-1 rounded-full bg-cafe-gold text-cafe-dark text-[10px] font-bold shadow-sm flex items-center gap-1">
                                        <i data-lucide="star" class="w-3 h-3 fill-current"></i>
                                        <span>Best Seller</span>
                                    </span>
                                </div>
                            @endif
                        </div>

                        @php
                            $cardName = $isTrashed ? $menu->name : $menu->catalogDisplayName();
                            $cardVariants = $isTrashed ? (filled($menu->variant_label) ? [$menu->variant_label] : []) : $menu->variantLabels();
                        @endphp
                        <div class="p-4 space-y-2">
                            <div class="flex items-start justify-between gap-2">
                                <h3 class="font-serif font-bold text-base text-cafe-dark leading-snug">{{ $cardName }}</h3>
                                <span class="font-bold text-sm text-cafe-brown shrink-0">{{ $menu->priceRangeLabel() }}</span>
                            </div>
                            @if(count($cardVariants) > 0)
                                <div class="flex flex-wrap gap-1">
                                    @foreach($cardVariants as $vLabel)
                                        <span class="px-2 py-0.5 rounded-full text-[9px] font-semibold border bg-cafe-success/10 text-cafe-success border-cafe-success/30">
                                            Varian: {{ $vLabel }}
                                        </span>
                                    @endforeach
                                </div>
                            @endif
                            <p class="text-xs text-cafe-muted line-clamp-2 leading-relaxed">{{ $menu->description }}</p>
                        </div>
                    </div>

                    <div class="p-4 pt-2 border-t border-cafe-beige/40 flex items-center justify-between text-xs">
                        @if($isTrashed)
                            <span class="text-[11px] font-medium text-red-700">Data Rekap</span>
                            <form action="{{ route('admin.catalog.menu.restore', $menu->id) }}" method="POST">
                                @csrf
                                <button type="submit" class="px-3 py-1.5 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold flex items-center gap-1.5 shadow-xs transition-colors">
                                    <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                                    <span>Pulihkan</span>
                                </button>
                            </form>
                        @else
                            <form action="{{ route('admin.catalog.menu.toggle.available', $menu->id) }}" method="POST">
                                @csrf
                                <button type="submit" class="flex items-center gap-2 cursor-pointer select-none">
                                    <div class="w-8 h-4.5 rounded-full p-0.5 transition-colors {{ $menu->is_available ? 'bg-cafe-success' : 'bg-cafe-muted/40' }}">
                                        <div class="w-3.5 h-3.5 rounded-full bg-beige transition-transform {{ $menu->is_available ? 'translate-x-3.5' : 'translate-x-0' }}"></div>
                                    </div>
                                    <span class="text-[11px] font-medium text-cafe-text">{{ $menu->is_available ? 'Tersedia' : 'Habis' }}</span>
                                </button>
                            </form>

                            <div class="flex items-center gap-1">
                                <form action="{{ route('admin.catalog.menu.duplicate', $menu->id) }}" method="POST" class="inline">
                                    @csrf
                                    <button type="submit" class="p-1.5 rounded-full text-cafe-muted hover:text-cafe-dark hover:bg-cafe-beige/60 transition-colors" title="Duplikasi Menu">
                                        <i data-lucide="copy" class="w-3.5 h-3.5"></i>
                                    </button>
                                </form>
                                <a href="{{ route('admin.catalog.menu.edit', $menu->id) }}" class="p-1.5 rounded-full text-cafe-brown hover:text-cafe-dark hover:bg-cafe-beige/60 transition-colors" title="Edit Menu">
                                    <i data-lucide="edit" class="w-3.5 h-3.5"></i>
                                </a>
                                <button onclick="openDeleteMenuModal({{ $menu->id }}, '{{ addslashes($cardName) }}')" class="p-1.5 rounded-full text-cafe-danger hover:bg-cafe-danger/10 transition-colors" title="Hapus Menu">
                                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                </button>
                            </div>
                        @endif
                    </div>
                </div>
            @empty
                <div class="col-span-4 p-12 text-center bg-cafe-card/50 rounded-2xl border border-dashed border-cafe-beige/80">
                    <i data-lucide="coffee" class="w-10 h-10 text-cafe-muted mx-auto mb-2"></i>
                    <h4 class="font-serif font-bold text-base text-cafe-dark">Tidak Ada Menu Ditemukan</h4>
                    <p class="text-xs text-cafe-muted mt-1">Coba ganti filter atau tambahkan menu baru sekarang.</p>
                </div>
            @endforelse
        </div>
    @else
        {{-- Table View --}}
        <x-responsive-table>
            <x-slot:headers>
                <th class="py-3.5 pl-6">Foto & Nama</th>
                <th class="py-3.5 px-3">Kategori</th>
                <th class="py-3.5 px-3">Harga</th>
                <th class="py-3.5 px-3">Terjual</th>
                <th class="py-3.5 px-3">Best Seller</th>
                <th class="py-3.5 px-3">Status</th>
                <th class="py-3.5 pr-6 text-right">Aksi</th>
            </x-slot:headers>

            @foreach($menus as $idx => $menu)
                <x-responsive-table.row :index="$idx"
                                        data-menu-item="true"
                                        data-search-text="{{ strtolower($menu->name . ' ' . ($menu->variant_group ?? '') . ' ' . ($menu->variant_label ?? '') . ' ' . ($menu->description ?? '') . ' ' . ($menu->category?->name ?? '')) }}">
                    <x-slot:title>
                        <div class="flex items-center gap-3">
                            <img src="{{ $menu->image }}" alt="{{ $menu->name }}" class="w-12 h-12 rounded-xl object-cover bg-cafe-beige shrink-0 shadow-xs"
                                 onerror="this.onerror=null; this.src='{{ asset('images/logo.png') }}'; this.classList.add('p-1', 'object-contain', 'opacity-50');">
                            <div class="min-w-0 flex-1">
                                <p class="font-bold text-xs sm:text-sm text-cafe-dark truncate">{{ $menu->trashed() ? $menu->name : $menu->catalogDisplayName() }}</p>
                                <p class="text-[11px] text-cafe-muted mt-0.5">{{ $menu->category->name }}</p>
                            </div>
                        </div>
                    </x-slot:title>

                    <x-slot:badge>
                        @if($menu->trashed())
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold border bg-cafe-danger/10 text-cafe-danger border-cafe-danger/30">
                                Terhapus (Rekap)
                            </span>
                        @else
                            @if($menu->is_best_seller)
                                <span class="px-2 py-0.5 rounded-full bg-cafe-gold text-cafe-dark text-[10px] font-bold shadow-xs inline-flex items-center gap-0.5">
                                    <i data-lucide="star" class="w-3 h-3 fill-current"></i> Best
                                </span>
                            @endif
                            <form action="{{ route('admin.catalog.menu.toggle.available', $menu->id) }}" method="POST">
                                @csrf
                                <button type="submit" class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold border transition-all {{ $menu->is_available ? 'bg-cafe-success/10 text-cafe-success border-cafe-success/30' : 'bg-cafe-danger/10 text-cafe-danger border-cafe-danger/30' }}">
                                    {{ $menu->is_available ? 'Tersedia' : 'Habis' }}
                                </button>
                            </form>
                        @endif
                    </x-slot:badge>

                    <x-slot:fields>
                        @php
                            $rowVariants = $menu->trashed() ? (filled($menu->variant_label) ? [$menu->variant_label] : []) : $menu->variantLabels();
                        @endphp
                        <x-responsive-table.field label="Harga" :value="$menu->priceRangeLabel()" />
                        <x-responsive-table.field label="Terjual" :value="$menu->sold_count . ' porsi'" />
                        @if(count($rowVariants) > 0)
                            <x-responsive-table.field label="Varian">
                                <div class="flex flex-wrap gap-1">
                                    @foreach($rowVariants as $vLabel)
                                        <span class="px-1.5 py-0.5 rounded-full text-[9px] font-semibold border bg-cafe-success/10 text-cafe-success border-cafe-success/30">{{ $vLabel }}</span>
                                    @endforeach
                                </div>
                            </x-responsive-table.field>
                        @endif
                    </x-slot:fields>

                    @if($menu->description)
                        <x-slot:content>
                            <p class="text-xs text-cafe-muted">{{ $menu->description }}</p>
                        </x-slot:content>
                    @endif

                    <x-slot:actions>
                        <div class="flex items-center gap-1.5 w-full justify-end">
                            @if($menu->trashed())
                                <form action="{{ route('admin.catalog.menu.restore', $menu->id) }}" method="POST" class="inline">
                                    @csrf
                                    <button type="submit" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold bg-cafe-success/10 text-cafe-success border border-cafe-success/30 hover:bg-cafe-success/20 transition-all">
                                        <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i> Pulihkan
                                    </button>
                                </form>
                            @else
                                <form action="{{ route('admin.catalog.menu.duplicate', $menu->id) }}" method="POST" class="inline">
                                    @csrf
                                    <button type="submit" class="p-2 rounded-full hover:bg-cafe-beige/60 text-cafe-muted hover:text-cafe-dark" title="Duplikasi">
                                        <i data-lucide="copy" class="w-4 h-4"></i>
                                    </button>
                                </form>
                                <a href="{{ route('admin.catalog.menu.edit', $menu->id) }}" class="p-2 rounded-full hover:bg-cafe-beige/60 text-cafe-brown hover:text-cafe-dark inline-flex items-center justify-center" title="Edit">
                                    <i data-lucide="edit" class="w-4 h-4"></i>
                                </a>
                                <button onclick="openDeleteMenuModal({{ $menu->id }}, '{{ addslashes($menu->trashed() ? $menu->name : $menu->catalogDisplayName()) }}')" class="p-2 rounded-full hover:bg-cafe-danger/10 text-cafe-danger" title="Hapus">
                                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                                </button>
                            @endif
                        </div>
                    </x-slot:actions>

                    {{-- Desktop Cells --}}
                    <x-slot:desktop>
                        <td class="hidden md:table-cell py-3 pl-6">
                            <div class="flex items-center gap-3">
                                <img src="{{ $menu->image }}" alt="{{ $menu->name }}" class="w-11 h-11 rounded-xl object-cover bg-cafe-beige shrink-0 shadow-xs"
                                     onerror="this.onerror=null; this.src='{{ asset('images/logo.png') }}'; this.classList.add('p-1', 'object-contain', 'opacity-50');">
                                <div>
                                    @php
                                        $tableName = $menu->trashed() ? $menu->name : $menu->catalogDisplayName();
                                        $tableVariants = $menu->trashed() ? (filled($menu->variant_label) ? [$menu->variant_label] : []) : $menu->variantLabels();
                                    @endphp
                                    <p class="font-semibold text-cafe-dark text-xs">{{ $tableName }}</p>
                                    <p class="text-[11px] text-cafe-muted line-clamp-1 max-w-xs">{{ $menu->description }}</p>
                                    @if(count($tableVariants) > 0)
                                        <div class="flex flex-wrap gap-1 mt-1">
                                            @foreach($tableVariants as $vLabel)
                                                <span class="px-1.5 py-0.5 rounded-full text-[9px] font-semibold border bg-cafe-success/10 text-cafe-success border-cafe-success/30">{{ $vLabel }}</span>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td class="hidden md:table-cell py-3 px-3 font-medium text-cafe-text">{{ $menu->category->name }}</td>
                        <td class="hidden md:table-cell py-3 px-3 font-bold text-cafe-dark">{{ $menu->priceRangeLabel() }}</td>
                        <td class="hidden md:table-cell py-3 px-3 text-cafe-muted">{{ $menu->sold_count }} porsi</td>
                        <td class="hidden md:table-cell py-3 px-3">
                            @if($menu->is_best_seller)
                                <span class="text-xs font-bold text-cafe-gold inline-flex items-center gap-1">
                                    <i data-lucide="star" class="w-3.5 h-3.5 fill-current"></i> Ya
                                </span>
                            @else
                                <span class="text-cafe-muted">-</span>
                            @endif
                        </td>
                        <td class="hidden md:table-cell py-3 px-3">
                            @if($menu->trashed())
                                <span class="px-3 py-1 rounded-full text-[11px] font-semibold border bg-cafe-danger/10 text-cafe-danger border-cafe-danger/30">
                                    Terhapus (Rekap)
                                </span>
                            @else
                                <form action="{{ route('admin.catalog.menu.toggle.available', $menu->id) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="px-3 py-1 rounded-full text-[11px] font-semibold border transition-all {{ $menu->is_available ? 'bg-cafe-success/10 text-cafe-success border-cafe-success/30' : 'bg-cafe-danger/10 text-cafe-danger border-cafe-danger/30' }}">
                                        {{ $menu->is_available ? 'Tersedia' : 'Habis' }}
                                    </button>
                                </form>
                            @endif
                        </td>
                        <td class="hidden md:table-cell py-3 pr-6 text-right">
                            <div class="flex items-center justify-end gap-1.5">
                                @if($menu->trashed())
                                    <form action="{{ route('admin.catalog.menu.restore', $menu->id) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-cafe-success/10 text-cafe-success border border-cafe-success/30 hover:bg-cafe-success/20 transition-all" title="Pulihkan Menu">
                                            <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i> Pulihkan
                                        </button>
                                    </form>
                                @else
                                    <form action="{{ route('admin.catalog.menu.duplicate', $menu->id) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" class="p-1.5 rounded-full hover:bg-cafe-beige/60 text-cafe-muted hover:text-cafe-dark" title="Duplikasi">
                                            <i data-lucide="copy" class="w-3.5 h-3.5"></i>
                                        </button>
                                    </form>
                                    <a href="{{ route('admin.catalog.menu.edit', $menu->id) }}" class="p-1.5 rounded-full hover:bg-cafe-beige/60 text-cafe-brown hover:text-cafe-dark inline-flex items-center justify-center" title="Edit">
                                        <i data-lucide="edit" class="w-3.5 h-3.5"></i>
                                    </a>
                                    <button onclick="openDeleteMenuModal({{ $menu->id }}, '{{ addslashes($tableName) }}')" class="p-1.5 rounded-full hover:bg-cafe-danger/10 text-cafe-danger" title="Hapus">
                                        <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                    </button>
                                @endif
                            </div>
                        </td>
                    </x-slot:desktop>
                </x-responsive-table.row>
            @endforeach
        </x-responsive-table>
    @endif

    {{-- Desktop pagination --}}
    @if($menus->hasPages())
        <div class="mt-4">
            {{ $menus->links() }}
        </div>
    @endif
</div>


{{-- =========================================================
     SHARED MODALS (mobile + desktop)
     ========================================================= --}}

{{-- MODAL KONFIRMASI HAPUS --}}
<div id="delete-menu-modal" class="fixed inset-0 z-[80] flex items-center justify-center p-4 sm:p-6 overflow-y-auto hidden">
    <div class="fixed inset-0 bg-[#290024]/40 backdrop-blur-sm" onclick="closeDeleteMenuModal()"></div>

    <div class="relative w-full max-w-md bg-cafe-card rounded-2xl shadow-soft-lg border border-cafe-beige/60 overflow-hidden z-10 my-8 p-6 space-y-4">
        <div class="flex items-start gap-3">
            <div class="w-10 h-10 rounded-2xl bg-cafe-danger/10 text-cafe-danger flex items-center justify-center shrink-0">
                <i data-lucide="trash-2" class="w-5 h-5"></i>
            </div>
            <div>
                <h4 class="font-serif text-lg font-bold text-cafe-dark">Hapus Menu</h4>
                <p class="text-xs text-cafe-muted mt-0.5" id="delete-menu-message">Apakah Anda yakin ingin menghapus menu ini?</p>
            </div>
        </div>

        <div class="p-3 bg-cafe-beige/40 rounded-xl border border-cafe-beige/60 flex items-start gap-2.5">
            <i data-lucide="info" class="w-4 h-4 text-cafe-gold shrink-0 mt-0.5"></i>
            <p class="text-[11px] text-cafe-muted leading-relaxed">
                Menu yang dihapus tidak akan tampil di katalog pelanggan dan kasir, serta tidak bisa dipesan lagi. <strong class="text-cafe-dark">Data historis penjualan tetap tersimpan aman untuk rekap laporan cafe.</strong>
            </p>
        </div>

        <form id="delete-menu-form" method="POST" action="">
            @csrf
            @method('DELETE')
            <div class="flex items-center justify-end gap-3 pt-3 border-t border-cafe-beige/60">
                <button type="button" onclick="closeDeleteMenuModal()" class="px-4 py-2 rounded-full text-xs font-semibold text-cafe-dark hover:bg-cafe-beige/60">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-full bg-cafe-danger hover:bg-cafe-danger/90 text-beige font-semibold text-xs shadow-sm inline-flex items-center gap-1.5">
                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i> Hapus Menu
                </button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL POP UP PENCARIAN MENU -->
<div id="menu-search-modal" class="fixed inset-0 z-50 flex items-start justify-center pt-8 sm:pt-16 p-3 sm:p-4 overflow-y-auto hidden" role="dialog" aria-modal="true">
    <!-- Backdrop with blur -->
    <div class="fixed inset-0 bg-[#290024]/60 backdrop-blur-sm transition-opacity" onclick="closeMenuSearchModal()"></div>

    <!-- Modal Content -->
    <div class="relative w-full max-w-2xl bg-[#F2F5E2] rounded-3xl shadow-soft-lg border border-[#E3DEA4] overflow-hidden z-10 flex flex-col my-auto sm:my-0 animate-in fade-in zoom-in-95 duration-150">
        <!-- Header Form Input -->
        <form id="menu-search-modal-form" method="GET" action="{{ route('admin.catalog.index') }}" class="p-3 sm:p-4 border-b border-[#E3DEA4] bg-[#F2F5E2]">
            <input type="hidden" name="tab" value="menu">
            <input type="hidden" name="view" value="{{ $viewMode }}">
            <input type="hidden" name="status" value="{{ request('status') }}">
            <input type="hidden" name="sort" value="{{ request('sort') }}">

            <div class="relative flex items-center">
                <i data-lucide="search" class="w-5 h-5 text-cafe-bronze absolute left-4 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                <input type="text"
                       name="search"
                       id="menu-search-modal-input"
                       value="{{ request('search') }}"
                       placeholder="Ketik nama menu, varian, rasa, atau kategori..."
                       autocomplete="off"
                       class="w-full bg-[#E3DEA4]/40 focus:bg-beige text-sm sm:text-base font-medium text-cafe-dark placeholder:text-cafe-muted/60 pl-11 pr-24 py-3 sm:py-3.5 rounded-2xl border border-cafe-beige focus:border-cafe-gold focus:outline-none transition-all">

                <div class="absolute right-3 top-1/2 -translate-y-1/2 flex items-center gap-1">
                    <button type="button"
                            id="menu-search-clear-btn"
                            onclick="clearMenuSearchModalInput()"
                            class="p-1.5 rounded-full hover:bg-cafe-beige/60 text-cafe-muted hover:text-cafe-dark transition-colors {{ request('search') ? '' : 'hidden' }}"
                            title="Hapus input">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                    <button type="button"
                            onclick="closeMenuSearchModal()"
                            class="px-2.5 py-1 rounded-xl bg-cafe-beige/50 hover:bg-cafe-beige text-[11px] font-bold text-cafe-dark transition-colors"
                            title="Tutup (Esc)">
                        ESC
                    </button>
                </div>
            </div>
        </form>

        <!-- Live Results Body -->
        <div id="menu-search-results" class="max-h-[60vh] overflow-y-auto divide-y divide-[#E3DEA4]/40 p-2 sm:p-3">
            <div id="menu-search-default-hint" class="p-8 text-center text-cafe-muted">
                <i data-lucide="coffee" class="w-10 h-10 text-cafe-muted/60 mx-auto mb-2 animate-bounce"></i>
                <p class="text-xs font-semibold text-cafe-dark">Pencarian Cepat Menu ABS Cafe</p>
                <p class="text-[11px] text-cafe-muted mt-1">Ketik minimal 1 karakter untuk mencari otomatis, atau tekan Enter untuk melihat hasil di katalog.</p>

                <div class="flex flex-wrap justify-center gap-1.5 mt-4">
                    <span class="text-[10px] text-cafe-muted self-center mr-1">Rekomendasi pencarian:</span>
                    <button type="button" onclick="setQuickSearch('Kopi')" class="px-2.5 py-1 rounded-full bg-cafe-beige/60 hover:bg-cafe-gold/20 text-cafe-dark text-[11px] font-medium transition-colors">Kopi</button>
                    <button type="button" onclick="setQuickSearch('Latte')" class="px-2.5 py-1 rounded-full bg-cafe-beige/60 hover:bg-cafe-gold/20 text-cafe-dark text-[11px] font-medium transition-colors">Latte</button>
                    <button type="button" onclick="setQuickSearch('Snack')" class="px-2.5 py-1 rounded-full bg-cafe-beige/60 hover:bg-cafe-gold/20 text-cafe-dark text-[11px] font-medium transition-colors">Snack</button>
                    <button type="button" onclick="setQuickSearch('Ice')" class="px-2.5 py-1 rounded-full bg-cafe-beige/60 hover:bg-cafe-gold/20 text-cafe-dark text-[11px] font-medium transition-colors">Ice</button>
                </div>
            </div>

            <div id="menu-search-loading" class="hidden p-8 text-center text-cafe-muted">
                <div class="inline-block w-6 h-6 border-2 border-cafe-gold border-t-transparent rounded-full animate-spin"></div>
                <p class="text-xs text-cafe-muted mt-2">Mencari menu...</p>
            </div>

            <div id="menu-search-empty" class="hidden p-8 text-center">
                <i data-lucide="search-x" class="w-10 h-10 text-cafe-muted/60 mx-auto mb-2"></i>
                <p class="text-xs font-bold text-cafe-dark">Tidak Ada Menu Ditemukan</p>
                <p class="text-[11px] text-cafe-muted mt-1" id="menu-search-empty-text">Coba gunakan kata kunci lain.</p>
            </div>

            <div id="menu-search-items-list" class="space-y-1"></div>
        </div>

        <!-- Footer -->
        <div class="px-4 py-3 bg-[#E3DEA4]/30 border-t border-[#E3DEA4] flex items-center justify-between text-[11px] text-cafe-muted">
            <div class="flex items-center gap-1.5">
                <i data-lucide="info" class="w-3.5 h-3.5 text-cafe-bronze"></i>
                <span>Tekan <strong class="text-cafe-dark">Enter</strong> untuk terapkan ke katalog</span>
            </div>
            <button type="button" onclick="document.getElementById('menu-search-modal-form').submit()" class="px-3.5 py-1.5 rounded-full bg-cafe-dark hover:bg-cafe-brown text-cafe-cream font-semibold text-xs shadow-xs transition-all cursor-pointer">
                Terapkan Pencarian
            </button>
        </div>
    </div>
</div>

@include('admin.catalog.partials.merge-menu', ['mergeAction' => route('admin.catalog.menu.merge')])

<script>
    function openMenuSearchModal() {
        const modal = document.getElementById('menu-search-modal');
        if (!modal) return;
        modal.classList.remove('hidden');
        modal.style.display = 'flex';
        const input = document.getElementById('menu-search-modal-input');
        if (input) {
            setTimeout(() => {
                input.focus();
                input.select();
            }, 50);
            if (input.value.trim()) {
                performModalLiveSearch(input.value.trim());
            }
        }
        if (window.lucide && typeof lucide.createIcons === 'function') {
            lucide.createIcons();
        }
    }

    function closeMenuSearchModal() {
        const modal = document.getElementById('menu-search-modal');
        if (!modal) return;
        modal.classList.add('hidden');
        modal.style.display = 'none';
    }

    window.openMenuSearchModal = openMenuSearchModal;
    window.closeMenuSearchModal = closeMenuSearchModal;

    function clearMenuSearchModalInput() {
        const input = document.getElementById('menu-search-modal-input');
        if (input) {
            input.value = '';
            input.focus();
            document.getElementById('menu-search-clear-btn')?.classList.add('hidden');
            document.getElementById('menu-search-default-hint')?.classList.remove('hidden');
            document.getElementById('menu-search-empty')?.classList.add('hidden');
            document.getElementById('menu-search-loading')?.classList.add('hidden');
            const list = document.getElementById('menu-search-items-list');
            if (list) list.innerHTML = '';
        }
    }

    function setQuickSearch(term) {
        const input = document.getElementById('menu-search-modal-input');
        if (input) {
            input.value = term;
            performModalLiveSearch(term);
        }
    }

    let searchDebounceTimer = null;
    function performModalLiveSearch(query) {
        const q = (query || '').trim();
        const clearBtn = document.getElementById('menu-search-clear-btn');
        const defaultHint = document.getElementById('menu-search-default-hint');
        const loading = document.getElementById('menu-search-loading');
        const empty = document.getElementById('menu-search-empty');
        const emptyText = document.getElementById('menu-search-empty-text');
        const list = document.getElementById('menu-search-items-list');

        if (clearBtn) {
            if (q.length > 0) clearBtn.classList.remove('hidden');
            else clearBtn.classList.add('hidden');
        }

        if (!q) {
            if (defaultHint) defaultHint.classList.remove('hidden');
            if (loading) loading.classList.add('hidden');
            if (empty) empty.classList.add('hidden');
            if (list) list.innerHTML = '';
            return;
        }

        if (defaultHint) defaultHint.classList.add('hidden');
        if (empty) empty.classList.add('hidden');
        if (loading) loading.classList.remove('hidden');

        clearTimeout(searchDebounceTimer);
        searchDebounceTimer = setTimeout(async () => {
            try {
                const resp = await fetch(`/admin/katalog?search=${encodeURIComponent(q)}&ajax=1`);
                const data = await resp.json();
                if (loading) loading.classList.add('hidden');

                if (!data.success || !data.data || data.data.length === 0) {
                    if (list) list.innerHTML = '';
                    if (empty) {
                        empty.classList.remove('hidden');
                        if (emptyText) emptyText.innerText = `Tidak ada menu ditemukan untuk "${q}".`;
                    }
                    if (window.lucide && typeof lucide.createIcons === 'function') {
                        lucide.createIcons();
                    }
                    return;
                }

                if (empty) empty.classList.add('hidden');
                if (list) {
                    list.innerHTML = data.data.map(item => `
                        <div class="p-2.5 sm:p-3 rounded-2xl hover:bg-cafe-cream/90 transition-all flex items-center justify-between gap-3 group border border-transparent hover:border-[#E3DEA4]">
                            <div class="flex items-center gap-3 min-w-0 flex-1 cursor-pointer" onclick="window.location.href='/admin/katalog?search=${encodeURIComponent(item.name)}'">
                                <img src="${item.image || '/images/logo.png'}" alt="${item.name}" class="w-12 h-12 rounded-xl object-cover bg-cafe-beige shrink-0 border border-cafe-beige shadow-xs" onerror="this.onerror=null; this.src='/images/logo.png';">
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <h5 class="font-bold text-xs sm:text-sm text-cafe-dark truncate group-hover:text-cafe-brown transition-colors">${item.name}</h5>
                                        ${item.variant_label ? `<span class="px-1.5 py-0.2 rounded-full text-[9px] font-semibold border bg-cafe-success/10 text-cafe-success border-cafe-success/30">${item.variant_label}</span>` : ''}
                                        ${item.is_best_seller ? `<span class="px-1.5 py-0.2 rounded-full text-[9px] font-bold bg-cafe-gold text-cafe-dark">Best</span>` : ''}
                                    </div>
                                    <div class="flex items-center gap-2 mt-0.5 text-[11px] text-cafe-muted">
                                        <span>${item.category || '-'}</span>
                                        <span>&bull;</span>
                                        <span class="font-bold text-cafe-dark">${item.price_label}</span>
                                        <span>&bull;</span>
                                        <span class="${item.is_available ? 'text-emerald-700' : 'text-amber-700 font-semibold'}">${item.is_available ? 'Tersedia' : 'Habis'}</span>
                                    </div>
                                </div>
                            </div>
                            <div class="flex items-center gap-1.5 shrink-0">
                                <a href="${item.edit_url}" class="px-3 py-1.5 rounded-full bg-cafe-card hover:bg-cafe-beige/70 text-cafe-dark border border-cafe-beige text-xs font-semibold flex items-center gap-1 transition-all">
                                    <span>Edit</span>
                                </a>
                            </div>
                        </div>
                    `).join('');
                    if (window.lucide && typeof lucide.createIcons === 'function') {
                        lucide.createIcons();
                    }
                }
            } catch (err) {
                console.warn('Search error:', err);
                if (loading) loading.classList.add('hidden');
            }
        }, 220);
    }

    document.addEventListener('keydown', function (e) {
        if ((e.ctrlKey || e.metaKey) && (e.key === 'k' || e.key === 'K')) {
            e.preventDefault();
            openMenuSearchModal();
        }
        if (e.key === 'Escape') {
            closeMenuSearchModal();
        }
    });

    document.addEventListener('DOMContentLoaded', function() {
        const input = document.getElementById('menu-search-modal-input');
        if (input) {
            input.addEventListener('input', function() {
                performModalLiveSearch(this.value);
            });
        }
    });

    function openDeleteMenuModal(id, name) {
        document.getElementById('delete-menu-message').innerText = `Apakah Anda yakin ingin menghapus "${name}"?`;
        document.getElementById('delete-menu-form').action = `/admin/katalog/menu/${id}`;
        document.getElementById('delete-menu-modal').classList.remove('hidden');
    }

    function closeDeleteMenuModal() {
        document.getElementById('delete-menu-modal').classList.add('hidden');
    }
</script>
