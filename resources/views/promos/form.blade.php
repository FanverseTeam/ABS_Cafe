@extends($layout)

@section('title', $isEdit ? 'Ubah Promo' : 'Buat Promo Baru')
@section('page_title', $isEdit ? 'Ubah Promo' : 'Buat Promo Baru')

@section('content')
<div class="max-w-3xl mx-auto space-y-5 sm:space-y-6 pb-28 lg:pb-10">
    <!-- Header with Back Button (Konsisten dengan form admin/owner lainnya) -->
    <div class="flex items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
            <a href="{{ $backUrl }}"
               id="form-back-btn"
               class="flex h-9 w-9 sm:h-10 sm:w-10 items-center justify-center rounded-2xl bg-cafe-beige/60 text-cafe-dark hover:bg-cafe-beige transition-all active:scale-95 shrink-0"
               title="Kembali ke Daftar Promo">
                <i data-lucide="arrow-left" class="w-4 h-4 sm:w-5 sm:h-5"></i>
            </a>
            <div class="min-w-0">
                <h2 class="font-serif text-lg sm:text-2xl font-bold text-cafe-dark truncate">{{ $isEdit ? 'Ubah Promo' : 'Buat Promo Baru' }}</h2>
                <p class="text-[11px] sm:text-xs text-cafe-muted truncate">Konfigurasi diskon, periode berlaku, dan syarat ketentuan voucher</p>
            </div>
        </div>
    </div>

    <!-- Error Summary (Tampil bila ada kegagalan validasi) -->
    @if($errors->any())
        <div class="mt-4 mb-2 p-4 rounded-2xl bg-[#775533]/10 border border-[#775533]/30 text-cafe-text animate-in fade-in">
            <div class="flex items-center gap-2 mb-2 text-cafe-danger font-semibold text-xs sm:text-sm">
                <i data-lucide="alert-circle" class="w-4 h-4 shrink-0"></i>
                <span>Terdapat kesalahan pada isian form:</span>
            </div>
            <ul class="list-disc list-inside text-xs text-cafe-text/90 space-y-1 pl-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Form Utama Promo (Mulai langsung 16px di bawah bilah) -->
    <form id="promo-form" method="POST" action="{{ $action }}" enctype="multipart/form-data" class="space-y-6 mt-4">
        @csrf

        <div class="bg-cafe-card rounded-2xl shadow-soft border border-cafe-beige/60 p-5 sm:p-7 space-y-6">
            <!-- 1. Informasi Promo -->
            <div class="space-y-4">
                <div class="border-b border-cafe-beige/50 pb-2">
                    <h3 class="font-serif font-bold text-sm sm:text-base text-cafe-dark">Informasi Promo</h3>
                    <p class="text-[11px] text-cafe-muted">Nama judul kampanye dan penjelasan promo</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="sm:col-span-2 space-y-1.5">
                        <label for="title" class="block text-xs font-semibold text-cafe-text">Judul Promo <span class="text-cafe-danger">*</span></label>
                        <input type="text"
                               name="title"
                               id="title"
                               value="{{ old('title', $promo->title) }}"
                               required
                               placeholder="misal: Buy 2 Get 1 Free All Coffee"
                               class="w-full bg-[#E3DEA4]/40 focus:bg-beige text-xs sm:text-sm text-cafe-text px-4 py-2.5 rounded-xl border border-cafe-beige focus:border-cafe-gold focus:outline-none focus:ring-2 focus:ring-cafe-gold/20 transition-all min-h-[44px]">
                        @error('title')
                            <p class="text-[11px] text-cafe-danger mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="sm:col-span-2 space-y-1.5">
                        <label for="code" class="block text-xs font-semibold text-cafe-text">Kode Promo / Voucher <span class="text-cafe-muted font-normal">(opsional)</span></label>
                        <input type="text"
                               name="code"
                               id="code"
                               value="{{ old('code', $promo->code) }}"
                               placeholder="misal: KOPIHEMAT (kosongkan jika tanpa kode)"
                               class="w-full bg-[#E3DEA4]/40 focus:bg-beige text-xs sm:text-sm text-cafe-text px-4 py-2.5 rounded-xl border border-cafe-beige focus:border-cafe-gold focus:outline-none focus:ring-2 focus:ring-cafe-gold/20 transition-all uppercase min-h-[44px]">
                        <p class="text-[10px] text-cafe-muted">Otomatis diubah menjadi huruf besar saat disimpan.</p>
                        @error('code')
                            <p class="text-[11px] text-cafe-danger mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="sm:col-span-2 space-y-1.5">
                        <label for="description" class="block text-xs font-semibold text-cafe-text">Deskripsi Promo <span class="text-cafe-danger">*</span></label>
                        <textarea name="description"
                                  id="description"
                                  rows="3"
                                  required
                                  placeholder="Jelaskan syarat dan ketentuan promo kafe..."
                                  class="w-full bg-[#E3DEA4]/40 focus:bg-beige text-xs sm:text-sm text-cafe-text px-4 py-2.5 rounded-xl border border-cafe-beige focus:border-cafe-gold focus:outline-none focus:ring-2 focus:ring-cafe-gold/20 transition-all">{{ old('description', $promo->description) }}</textarea>
                        @error('description')
                            <p class="text-[11px] text-cafe-danger mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            <!-- 2. Diskon -->
            @php
                $hasDiscountChecked = (bool) old('has_discount', $promo->exists ? $promo->hasDiscount() : true);
            @endphp
            <div class="space-y-4">
                <div class="border-b border-cafe-beige/50 pb-2 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                    <div>
                        <h3 class="font-serif font-bold text-sm sm:text-base text-cafe-dark">Diskon</h3>
                        <p class="text-[11px] text-cafe-muted">Aktifkan jika promo memberikan potongan harga; matikan untuk promo non-diskon</p>
                    </div>
                    <label class="inline-flex items-center gap-2.5 cursor-pointer select-none shrink-0">
                        <input type="hidden" name="has_discount" value="0">
                        <input type="checkbox"
                               name="has_discount"
                               id="has_discount"
                               value="1"
                               {{ $hasDiscountChecked ? 'checked' : '' }}
                               onchange="toggleDiscountSection()"
                               class="sr-only peer">
                        <div class="w-11 h-6 bg-cafe-beige/80 peer-focus:outline-none peer-focus:ring-2 peer-focus:ring-cafe-gold/50 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-beige after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-beige after:border-olive/40 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-cafe-success relative"></div>
                        <span id="has-discount-label" class="font-semibold text-xs text-cafe-dark">{{ $hasDiscountChecked ? 'Diskon Aktif' : 'Diskon Nonaktif' }}</span>
                    </label>
                </div>

                <div id="discount-disabled-notice" class="{{ $hasDiscountChecked ? 'hidden' : '' }} p-3.5 rounded-xl bg-[#E3DEA4]/35 border border-cafe-beige text-xs text-cafe-muted">
                    Diskon dimatikan. Promo ini akan disimpan sebagai promo non-diskon (event, informasi, atau penawaran lainnya) tanpa potongan harga.
                </div>

                <div id="discount-fields-container" class="{{ $hasDiscountChecked ? '' : 'hidden' }} grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <!-- Jenis Promo -->
                    <div class="space-y-1.5">
                        <label for="type" class="block text-xs font-semibold text-cafe-text">Jenis Promo <span class="text-cafe-danger">*</span></label>
                        <select name="type"
                                id="type"
                                required
                                onchange="updateTypeFields()"
                                class="w-full bg-[#E3DEA4]/40 focus:bg-beige text-xs sm:text-sm text-cafe-text px-4 py-2.5 rounded-xl border border-cafe-beige focus:border-cafe-gold focus:outline-none focus:ring-2 focus:ring-cafe-gold/20 transition-all min-h-[44px]">
                            @php
                                $selectedType = old('type', $promo->type ?: 'buy_x_get_y');
                            @endphp
                            <option value="buy_x_get_y" {{ $selectedType === 'buy_x_get_y' ? 'selected' : '' }}>Buy X Get Y (Beli 2 Gratis 1)</option>
                            <option value="persen" {{ $selectedType === 'persen' ? 'selected' : '' }}>Diskon Persen (%)</option>
                            <option value="nominal" {{ $selectedType === 'nominal' ? 'selected' : '' }}>Potongan Nominal (Rp)</option>
                        </select>
                        @error('type')
                            <p class="text-[11px] text-cafe-danger mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Nilai / Diskon -->
                    <div class="space-y-1.5" id="value-field-container">
                        <label for="value" id="value-label" class="block text-xs font-semibold text-cafe-text">
                            Nilai / Diskon <span class="text-cafe-danger">*</span>
                        </label>
                        <div class="relative flex items-center">
                            <span id="value-prefix" class="hidden absolute left-4 text-xs font-bold text-cafe-muted">Rp</span>
                            <input type="number"
                                   step="any"
                                   min="0"
                                   name="value"
                                   id="value"
                                   value="{{ old('value', $promo->value !== null ? (float) $promo->value : 0) }}"
                                   required
                                   placeholder="0"
                                   class="w-full bg-[#E3DEA4]/40 focus:bg-beige text-xs sm:text-sm text-cafe-text px-4 py-2.5 rounded-xl border border-cafe-beige focus:border-cafe-gold focus:outline-none focus:ring-2 focus:ring-cafe-gold/20 transition-all min-h-[44px]">
                            <span id="value-suffix" class="absolute right-4 text-xs font-bold text-cafe-muted">%</span>
                        </div>
                        <p id="value-helper" class="text-[10px] text-cafe-muted mt-1 leading-snug"></p>
                        @error('value')
                            <p class="text-[11px] text-cafe-danger mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Info Buy X Get Y -->
                    <div class="space-y-1.5 hidden" id="buy-x-get-y-info">
                        <label class="block text-xs font-semibold text-cafe-text">Mekanisme Promo</label>
                        <div class="p-3 rounded-xl bg-[#D4954D]/15 border border-[#D4954D]/35 text-xs text-cafe-dark leading-relaxed">
                            <strong>Beli 2 Gratis 1:</strong> Setiap kelipatan 3 item yang memenuhi syarat, 1 item dengan harga termurah otomatis gratis 100%.
                        </div>
                    </div>

                    <!-- Berlaku Untuk -->
                    <div class="space-y-1.5">
                        <label for="applies_to" class="block text-xs font-semibold text-cafe-text">Berlaku Untuk <span class="text-cafe-danger">*</span></label>
                        <select name="applies_to"
                                id="applies_to"
                                required
                                onchange="updateAppliesToFields()"
                                class="w-full bg-[#E3DEA4]/40 focus:bg-beige text-xs sm:text-sm text-cafe-text px-4 py-2.5 rounded-xl border border-cafe-beige focus:border-cafe-gold focus:outline-none focus:ring-2 focus:ring-cafe-gold/20 transition-all min-h-[44px]">
                            @php
                                $selectedApplies = old('applies_to', $promo->applies_to ?: 'semua');
                            @endphp
                            <option value="semua" {{ $selectedApplies === 'semua' ? 'selected' : '' }}>Semua Menu</option>
                            <option value="kategori" {{ $selectedApplies === 'kategori' ? 'selected' : '' }}>Kategori Tertentu</option>
                            <option value="menu" {{ $selectedApplies === 'menu' ? 'selected' : '' }}>Menu Tertentu</option>
                        </select>
                        @error('applies_to')
                            <p class="text-[11px] text-cafe-danger mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Kategori Target (Hanya bila Berlaku Untuk = Kategori) -->
                    <div class="space-y-1.5" id="target-category-container">
                        <label for="target_category_id" class="block text-xs font-semibold text-cafe-text">
                            Kategori Target <span class="text-cafe-danger">*</span>
                        </label>
                        <select name="target_category_id"
                                id="target_category_id"
                                class="w-full bg-[#E3DEA4]/40 focus:bg-beige text-xs sm:text-sm text-cafe-text px-4 py-2.5 rounded-xl border border-cafe-beige focus:border-cafe-gold focus:outline-none focus:ring-2 focus:ring-cafe-gold/20 transition-all min-h-[44px]">
                            <option value="">Pilih Kategori</option>
                            @php
                                $selectedCat = old('target_category_id', $promo->target_category_id);
                            @endphp
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}" {{ (string) $selectedCat === (string) $cat->id ? 'selected' : '' }}>
                                    {{ $cat->name }}
                                </option>
                            @endforeach
                        </select>
                        <p class="text-[10px] text-cafe-muted">Wajib dipilih jika promo berlaku untuk kategori tertentu.</p>
                        @error('target_category_id')
                            <p class="text-[11px] text-cafe-danger mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Menu Target (Hanya bila Berlaku Untuk = Menu) -->
                    <div class="space-y-1.5 hidden" id="target-menu-container">
                        <label for="target_menu_id" class="block text-xs font-semibold text-cafe-text">
                            Menu Target <span class="text-cafe-danger">*</span>
                        </label>
                        <select name="target_menu_id"
                                id="target_menu_id"
                                class="w-full bg-[#E3DEA4]/40 focus:bg-beige text-xs sm:text-sm text-cafe-text px-4 py-2.5 rounded-xl border border-cafe-beige focus:border-cafe-gold focus:outline-none focus:ring-2 focus:ring-cafe-gold/20 transition-all min-h-[44px]">
                            <option value="">Pilih Menu</option>
                            @php
                                $selectedMenu = old('target_menu_id', $promo->target_menu_id);
                            @endphp
                            @foreach(($menus ?? []) as $menuItem)
                                <option value="{{ $menuItem->id }}" {{ (string) $selectedMenu === (string) $menuItem->id ? 'selected' : '' }}>
                                    {{ $menuItem->name }}
                                </option>
                            @endforeach
                        </select>
                        <p class="text-[10px] text-cafe-muted">Wajib dipilih jika promo berlaku untuk menu tertentu.</p>
                        @error('target_menu_id')
                            <p class="text-[11px] text-cafe-danger mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Minimal Belanja -->
                    <div class="space-y-1.5">
                        <label for="min_spend" class="block text-xs font-semibold text-cafe-text">Minimal Belanja (Rp) <span class="text-cafe-muted font-normal">(opsional)</span></label>
                        <input type="number"
                               step="any"
                               min="0"
                               name="min_spend"
                               id="min_spend"
                               value="{{ old('min_spend', $promo->min_spend !== null ? (float) $promo->min_spend : 0) }}"
                               placeholder="0"
                               class="w-full bg-[#E3DEA4]/40 focus:bg-beige text-xs sm:text-sm text-cafe-text px-4 py-2.5 rounded-xl border border-cafe-beige focus:border-cafe-gold focus:outline-none focus:ring-2 focus:ring-cafe-gold/20 transition-all min-h-[44px]">
                        @error('min_spend')
                            <p class="text-[11px] text-cafe-danger mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Kuota Pemakaian -->
                    <div class="space-y-1.5">
                        <label for="quota" class="block text-xs font-semibold text-cafe-text">Kuota Pemakaian <span class="text-cafe-muted font-normal">(opsional)</span></label>
                        <input type="number"
                               min="0"
                               name="quota"
                               id="quota"
                               value="{{ old('quota', $promo->quota) }}"
                               placeholder="Kosongkan jika tanpa batas"
                               class="w-full bg-[#E3DEA4]/40 focus:bg-beige text-xs sm:text-sm text-cafe-text px-4 py-2.5 rounded-xl border border-cafe-beige focus:border-cafe-gold focus:outline-none focus:ring-2 focus:ring-cafe-gold/20 transition-all min-h-[44px]">
                        @error('quota')
                            <p class="text-[11px] text-cafe-danger mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            <!-- 3. Periode -->
            <div class="space-y-4">
                <div class="border-b border-cafe-beige/50 pb-2">
                    <h3 class="font-serif font-bold text-sm sm:text-base text-cafe-dark">Periode</h3>
                    <p class="text-[11px] text-cafe-muted">Rentang tanggal aktif berlakunya promo</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="space-y-1.5">
                        <label for="start_date" class="block text-xs font-semibold text-cafe-text">Tanggal Mulai <span class="text-cafe-danger">*</span></label>
                        <input type="date"
                               name="start_date"
                               id="start_date"
                               value="{{ old('start_date', $promo->start_date ? \Carbon\Carbon::parse($promo->start_date)->toDateString() : now()->toDateString()) }}"
                               required
                               class="w-full bg-[#E3DEA4]/40 focus:bg-beige text-xs sm:text-sm text-cafe-text px-4 py-2.5 rounded-xl border border-cafe-beige focus:border-cafe-gold focus:outline-none focus:ring-2 focus:ring-cafe-gold/20 transition-all min-h-[44px]">
                        @error('start_date')
                            <p class="text-[11px] text-cafe-danger mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="space-y-1.5">
                        <label for="end_date" class="block text-xs font-semibold text-cafe-text">Tanggal Selesai <span class="text-cafe-danger">*</span></label>
                        <input type="date"
                               name="end_date"
                               id="end_date"
                               value="{{ old('end_date', $promo->end_date ? \Carbon\Carbon::parse($promo->end_date)->toDateString() : now()->addDays(30)->toDateString()) }}"
                               required
                               class="w-full bg-[#E3DEA4]/40 focus:bg-beige text-xs sm:text-sm text-cafe-text px-4 py-2.5 rounded-xl border border-cafe-beige focus:border-cafe-gold focus:outline-none focus:ring-2 focus:ring-cafe-gold/20 transition-all min-h-[44px]">
                        @error('end_date')
                            <p class="text-[11px] text-cafe-danger mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            <!-- 4. Tampilan -->
            <div class="space-y-4">
                <div class="border-b border-cafe-beige/50 pb-2">
                    <h3 class="font-serif font-bold text-sm sm:text-base text-cafe-dark">Tampilan Banner Promo</h3>
                    <p class="text-[11px] text-cafe-muted">Upload gambar banner untuk kartu dan halaman promo (JPEG, JPG, PNG, WebP, GIF, BMP, HEIC, dll)</p>
                </div>

                <div class="space-y-3">
                    <div class="space-y-1.5">
                        <label for="banner" class="block text-xs font-semibold text-cafe-text">Pilih Berkas Foto Banner <span class="text-cafe-muted font-normal">(opsional)</span></label>
                        <input type="file"
                               name="banner"
                               id="banner"
                               accept="image/*,.jpeg,.jpg,.png,.webp,.gif,.bmp,.svg,.heic,.heif,.avif,.jfif,.pjpeg,.jpe,.tif,.tiff,.JPEG,.JPG,.PNG,.WEBP,.GIF,.BMP,.SVG,.HEIC,.HEIF,.AVIF,.JFIF,.TIF,.TIFF,image/jpeg,image/pjpeg,image/png,image/webp,image/gif,image/bmp,image/svg+xml,image/heic,image/heif,image/avif,image/tiff"
                               onchange="previewBannerFile(this)"
                               class="w-full bg-[#E3DEA4]/40 focus:bg-beige text-xs sm:text-sm text-cafe-text px-4 py-2.5 rounded-xl border border-cafe-beige focus:border-cafe-gold focus:outline-none transition-all cursor-pointer file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-cafe-dark file:text-cafe-cream">
                        @error('banner')
                            <p class="text-[11px] text-cafe-danger mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Pratinjau Banner Kecil -->
                    <div class="flex items-center gap-3 p-3 rounded-xl bg-[#E3DEA4]/30 border border-cafe-beige/60">
                        <div class="w-20 h-14 sm:w-28 sm:h-16 rounded-lg overflow-hidden bg-cafe-beige shrink-0 border border-cafe-beige">
                            <img id="banner-preview"
                                 src="{{ old('banner', $promo->banner ?: 'https://images.unsplash.com/photo-1501339847302-ac426a4a7cbb?w=800&auto=format&fit=crop&q=80') }}"
                                 alt="Pratinjau Banner"
                                 onerror="this.src='https://images.unsplash.com/photo-1501339847302-ac426a4a7cbb?w=800&auto=format&fit=crop&q=80'"
                                 class="w-full h-full object-cover">
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-semibold text-cafe-dark">Pratinjau Banner</p>
                            <p class="text-[10px] text-cafe-muted mt-0.5">Semua format didukung (JPEG, JPG, PNG, WebP, GIF, BMP, HEIC, dll). Maks 50MB. Banner akan ditampilkan pada kartu daftar promo dan aplikasi kasir.</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 5. Status -->
            <div class="space-y-4">
                <div class="border-b border-cafe-beige/50 pb-2">
                    <h3 class="font-serif font-bold text-sm sm:text-base text-cafe-dark">Status</h3>
                    <p class="text-[11px] text-cafe-muted">Status ketersediaan promo dalam sistem</p>
                </div>

                <div>
                    @php
                        $isActiveChecked = old('is_active', $promo->exists ? (bool) $promo->is_active : true);
                    @endphp
                    <label class="inline-flex items-center gap-3 cursor-pointer select-none">
                        <input type="checkbox"
                               name="is_active"
                               id="is_active"
                               value="1"
                               {{ $isActiveChecked ? 'checked' : '' }}
                               class="sr-only peer">
                        <div class="w-11 h-6 bg-cafe-beige/80 peer-focus:outline-none peer-focus:ring-2 peer-focus:ring-cafe-gold/50 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-beige after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-beige after:border-olive/40 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-cafe-success relative"></div>
                        <span class="font-semibold text-xs sm:text-sm text-cafe-dark">Aktifkan promo sekarang</span>
                    </label>
                    <p class="text-[10px] text-cafe-muted mt-1">Jika dinonaktifkan, promo tidak dapat diterapkan pada transaksi pelanggan.</p>
                </div>
            </div>
        </div>

        <!-- Bilah Aksi: Sticky di bawah pada Mobile & Tablet (dengan safe-area); di Desktop berada di bawah kartu -->
        <div class="fixed inset-x-0 bottom-0 z-30 bg-[#F2F5E2]/95 backdrop-blur-md border-t border-cafe-beige/60 p-4 pb-[max(1rem,env(safe-area-inset-bottom))] shadow-soft-lg lg:static lg:bg-transparent lg:border-t-0 lg:p-0 lg:shadow-none lg:mt-6">
            <div class="max-w-[800px] mx-auto flex items-center justify-end gap-3">
                <a href="{{ $backUrl }}"
                   id="btn-cancel"
                   class="min-h-[44px] px-6 py-2.5 rounded-full border border-cafe-beige/80 bg-cafe-card hover:bg-cafe-beige/50 text-cafe-dark font-semibold text-xs sm:text-sm transition-all flex items-center justify-center">
                    Batal
                </a>
                <button type="submit"
                        id="btn-submit"
                        class="min-h-[44px] px-7 py-2.5 rounded-full bg-cafe-dark hover:bg-cafe-brown text-cafe-cream font-semibold text-xs sm:text-sm shadow-md transition-all flex items-center justify-center gap-2">
                    <i data-lucide="check" class="w-4 h-4"></i>
                    <span>Simpan Promo</span>
                </button>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
    let isDirty = false;
    let isSubmitting = false;

    function toggleDiscountSection() {
        const toggle = document.getElementById('has_discount');
        const container = document.getElementById('discount-fields-container');
        const notice = document.getElementById('discount-disabled-notice');
        const label = document.getElementById('has-discount-label');
        const valueInput = document.getElementById('value');
        const catSelect = document.getElementById('target_category_id');
        const menuSelect = document.getElementById('target_menu_id');
        if (!toggle || !container) return;

        const enabled = toggle.checked;
        container.classList.toggle('hidden', !enabled);
        if (notice) notice.classList.toggle('hidden', enabled);
        if (label) label.textContent = enabled ? 'Diskon Aktif' : 'Diskon Nonaktif';

        if (enabled) {
            updateTypeFields();
            updateAppliesToFields();
        } else {
            if (valueInput) valueInput.removeAttribute('required');
            if (catSelect) catSelect.removeAttribute('required');
            if (menuSelect) menuSelect.removeAttribute('required');
        }
    }

    function updateTypeFields() {
        const typeEl = document.getElementById('type');
        if (!typeEl) return;
        const type = typeEl.value;
        const valueContainer = document.getElementById('value-field-container');
        const buyXInfo = document.getElementById('buy-x-get-y-info');
        const valueLabel = document.getElementById('value-label');
        const valueHelper = document.getElementById('value-helper');
        const valuePrefix = document.getElementById('value-prefix');
        const valueSuffix = document.getElementById('value-suffix');
        const valueInput = document.getElementById('value');

        if (type === 'persen') {
            if (valueContainer) valueContainer.classList.remove('hidden');
            if (buyXInfo) buyXInfo.classList.add('hidden');
            if (valueInput.dataset.autoBuyX === '1') {
                valueInput.value = '0';
                delete valueInput.dataset.autoBuyX;
            }
            valueInput.setAttribute('required', 'required');
            valueInput.setAttribute('max', '100');
            valueLabel.innerHTML = 'Nilai Diskon (%) <span class="text-cafe-danger">*</span>';
            valueHelper.textContent = 'Persentase potongan harga (0 - 100%, contoh: 20 untuk diskon 20%).';
            valuePrefix.classList.add('hidden');
            valueSuffix.classList.remove('hidden');
            valueSuffix.textContent = '%';
            valueInput.placeholder = '0';
            valueInput.classList.remove('pl-11');
            valueInput.classList.add('pr-10');
        } else if (type === 'nominal') {
            if (valueContainer) valueContainer.classList.remove('hidden');
            if (buyXInfo) buyXInfo.classList.add('hidden');
            if (valueInput.dataset.autoBuyX === '1') {
                valueInput.value = '0';
                delete valueInput.dataset.autoBuyX;
            }
            valueInput.setAttribute('required', 'required');
            valueInput.removeAttribute('max');
            valueLabel.innerHTML = 'Nominal Potongan (Rp) <span class="text-cafe-danger">*</span>';
            valueHelper.textContent = 'Jumlah potongan harga langsung dalam Rupiah (contoh: 15000 untuk Rp 15.000).';
            valuePrefix.classList.remove('hidden');
            valueSuffix.classList.add('hidden');
            valueInput.placeholder = '15000';
            valueInput.classList.add('pl-11');
            valueInput.classList.remove('pr-10');
        } else {
            // buy_x_get_y: tidak memakai input value manual, otomatis Beli 2 Gratis 1
            if (valueContainer) valueContainer.classList.add('hidden');
            if (buyXInfo) buyXInfo.classList.remove('hidden');
            valueInput.removeAttribute('required');
            valueInput.removeAttribute('max');
            valueInput.dataset.autoBuyX = '1';
            valueInput.value = '100';
        }
    }

    function updateAppliesToFields() {
        const appliesEl = document.getElementById('applies_to');
        if (!appliesEl) return;
        const applies = appliesEl.value;
        const catContainer = document.getElementById('target-category-container');
        const catSelect = document.getElementById('target_category_id');
        const menuContainer = document.getElementById('target-menu-container');
        const menuSelect = document.getElementById('target_menu_id');

        if (applies === 'kategori') {
            catContainer.classList.remove('hidden');
            catSelect.setAttribute('required', 'required');
        } else {
            catContainer.classList.add('hidden');
            catSelect.removeAttribute('required');
        }

        if (menuContainer && menuSelect) {
            if (applies === 'menu') {
                menuContainer.classList.remove('hidden');
                menuSelect.setAttribute('required', 'required');
            } else {
                menuContainer.classList.add('hidden');
                menuSelect.removeAttribute('required');
            }
        }
    }

    function previewBannerFile(input) {
        const preview = document.getElementById('banner-preview');
        if (!input || !preview || !input.files || !input.files[0]) return;
        const file = input.files[0];
        const reader = new FileReader();
        reader.onload = function (e) {
            preview.src = e.target.result;
        };
        reader.readAsDataURL(file);
    }

    document.addEventListener('DOMContentLoaded', function () {
        toggleDiscountSection();
        updateTypeFields();
        updateAppliesToFields();

        const form = document.getElementById('promo-form');
        if (form) {
            form.addEventListener('input', function () {
                isDirty = true;
            });
            form.addEventListener('change', function () {
                isDirty = true;
            });
            form.addEventListener('submit', function () {
                isSubmitting = true;
                isDirty = false;
            });
        }

        window.addEventListener('beforeunload', function (e) {
            if (isDirty && !isSubmitting) {
                e.preventDefault();
                e.returnValue = '';
            }
        });

        document.querySelectorAll('a').forEach(function (link) {
            link.addEventListener('click', function (e) {
                if (isDirty && !isSubmitting) {
                    e.preventDefault();
                    const href = link.getAttribute('href');
                    window.cafeConfirm({
                        title: 'Tinggalkan Halaman?',
                        message: 'Perubahan belum disimpan. Yakin ingin meninggalkan halaman ini?',
                        confirmText: 'Ya, Tinggalkan',
                        cancelText: 'Tetap di Sini',
                        variant: 'default',
                    }).then(function (confirmed) {
                        if (confirmed && href) {
                            isDirty = false;
                            window.location.href = href;
                        }
                    });
                }
            });
        });

        if (window.lucide) {
            lucide.createIcons();
        }
    });
</script>
@endpush
