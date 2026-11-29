@extends('admin.layouts.app')

@section('title', 'Pengaturan Cafe')
@section('page_title', 'Pengaturan')

@section('content')
<div class="space-y-6">
    <!-- Breadcrumb -->
    <x-breadcrumb
        :items="[
            ['label' => 'Admin', 'url' => route('admin.dashboard'), 'icon' => 'home'],
            ['label' => 'Pengaturan Cafe'],
        ]"
        class="mb-3"
    />

    <!-- Page Header -->
    <div>
        <h2 class="font-serif text-2xl font-bold text-cafe-dark">Konfigurasi Sistem &amp; Kafe</h2>
        <p class="text-xs text-cafe-muted mt-0.5">Kelola identitas kafe, biaya layanan, dan akun admin</p>
    </div>

    <!-- Tabs Navigation -->
    <div class="flex items-center gap-2 overflow-x-auto border-b border-cafe-beige/60 pb-2 scrollbar-none text-xs font-semibold">
        <a href="{{ route('admin.settings.index', ['tab' => 'profil']) }}" class="px-4 py-2 rounded-full whitespace-nowrap transition-all {{ $tab === 'profil' ? 'bg-cafe-dark text-cafe-cream shadow-xs' : 'text-cafe-muted hover:text-cafe-dark hover:bg-cafe-beige/50' }}">
            Profil Cafe
        </a>
        <a href="{{ route('admin.settings.index', ['tab' => 'pajak']) }}" class="px-4 py-2 rounded-full whitespace-nowrap transition-all {{ $tab === 'pajak' ? 'bg-cafe-dark text-cafe-cream shadow-xs' : 'text-cafe-muted hover:text-cafe-dark hover:bg-cafe-beige/50' }}">
            Biaya Layanan
        </a>
        <a href="{{ route('admin.settings.index', ['tab' => 'akun']) }}" class="px-4 py-2 rounded-full whitespace-nowrap transition-all {{ $tab === 'akun' ? 'bg-cafe-dark text-cafe-cream shadow-xs' : 'text-cafe-muted hover:text-cafe-dark hover:bg-cafe-beige/50' }}">
            Akun Saya
        </a>
    </div>

    <!-- TAB 1: PROFIL CAFE -->
    @if($tab === 'profil')
        <div class="bg-cafe-card rounded-2xl p-6 sm:p-8 shadow-soft border border-cafe-beige/40 max-w-3xl">
            <h3 class="font-serif font-bold text-lg text-cafe-dark mb-1">Identitas &amp; Jam Operasional ABS Cafe</h3>
            <p class="text-xs text-cafe-muted mb-6">Informasi ini akan tertera pada struk pembelian, website katalog, dan dokumen resmi.</p>

            <form action="{{ route('admin.settings.profile') }}" method="POST" enctype="multipart/form-data" class="space-y-4 text-xs">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="space-y-1">
                        <label class="font-semibold text-cafe-dark">Nama Cafe *</label>
                        <input type="text" name="cafe_name" value="{{ $settings['cafe_name'] }}" required class="w-full bg-[#E3DEA4]/40 focus:bg-beige text-xs p-3 rounded-xl border border-cafe-beige focus:border-cafe-gold focus:outline-none">
                    </div>
                    <div class="space-y-1">
                        <label class="font-semibold text-cafe-dark">Tagline *</label>
                        <input type="text" name="cafe_tagline" value="{{ $settings['cafe_tagline'] }}" required class="w-full bg-[#E3DEA4]/40 focus:bg-beige text-xs p-3 rounded-xl border border-cafe-beige focus:border-cafe-gold focus:outline-none">
                    </div>
                </div>

                <div class="space-y-1">
                    <label class="font-semibold text-cafe-dark">Upload Logo Website dari Galeri</label>
                    <div class="flex flex-col gap-3 rounded-xl border border-cafe-beige bg-[#F2F5E2]/60 p-3 sm:flex-row sm:items-center">
                        <div id="settings-logo-preview" class="shrink-0 flex items-center justify-center">
                            <x-logo size="sm" :show-text="false" />
                        </div>
                        <div class="flex-1 space-y-1">
                            <input type="file" name="cafe_logo" id="settings_logo_input" accept="image/*,.jpeg,.jpg,.png,.webp,.gif,.bmp,.svg,.heic,.heif,.avif,.jfif,.pjpeg,.jpe,.tif,.tiff,.JPEG,.JPG,.PNG,.WEBP,.GIF,.BMP,.SVG,.HEIC,.HEIF,.AVIF,.JFIF,.TIF,.TIFF,image/jpeg,image/pjpeg,image/png,image/webp,image/gif,image/bmp,image/svg+xml,image/heic,image/heif,image/avif,image/tiff" onchange="previewSettingsLogo(this)" class="w-full bg-beige focus:bg-beige text-xs p-2.5 rounded-xl border border-cafe-beige focus:border-cafe-gold focus:outline-none cursor-pointer file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-cafe-dark file:text-cafe-cream">
                            <p class="text-[10px] text-cafe-muted">Pilih gambar logo dari penyimpanan lokal/galeri (JPEG, JPG, PNG, WebP, HEIC, SVG, dll). Maks 50MB.</p>
                        </div>
                    </div>
                </div>

                <div class="space-y-1">
                    <label class="font-semibold text-cafe-dark">Alamat Lengkap</label>
                    <textarea name="cafe_address" rows="2" class="w-full bg-[#E3DEA4]/40 focus:bg-beige text-xs p-3 rounded-xl border border-cafe-beige focus:border-cafe-gold focus:outline-none">{{ $settings['cafe_address'] }}</textarea>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="space-y-1">
                        <label class="font-semibold text-cafe-dark">Nomor Telepon / WhatsApp</label>
                        <input type="text" name="cafe_phone" value="{{ $settings['cafe_phone'] }}" class="w-full bg-[#E3DEA4]/40 focus:bg-beige text-xs p-3 rounded-xl border border-cafe-beige focus:border-cafe-gold focus:outline-none">
                    </div>
                    <div class="space-y-1">
                        <label class="font-semibold text-cafe-dark">Email Kontak</label>
                        <input type="email" name="cafe_email" value="{{ $settings['cafe_email'] }}" class="w-full bg-[#E3DEA4]/40 focus:bg-beige text-xs p-3 rounded-xl border border-cafe-beige focus:border-cafe-gold focus:outline-none">
                    </div>
                </div>

                <div class="space-y-1 pt-1">
                    <label class="font-semibold text-cafe-dark">Tautan Google Maps</label>
                    <input type="url" name="cafe_maps_url" value="{{ $settings['cafe_maps_url'] ?? '' }}" placeholder="https://maps.app.goo.gl/..." class="w-full bg-[#E3DEA4]/40 focus:bg-beige text-xs p-3 rounded-xl border border-cafe-beige focus:border-cafe-gold focus:outline-none">
                    <p class="text-[10px] text-cafe-muted">Tautan yang dibuka ketika pengunjung mengklik tombol "Lihat di Google Maps".</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-1">
                    <div class="space-y-1">
                        <label class="font-semibold text-cafe-dark">Koordinat Latitude (Peta &amp; Schema)</label>
                        <input type="text" name="peta_lat" value="{{ $settings['peta_lat'] ?? '-8.0646338' }}" placeholder="-8.0646338" class="w-full bg-[#E3DEA4]/40 focus:bg-beige text-xs p-3 rounded-xl border border-cafe-beige focus:border-cafe-gold focus:outline-none">
                        @error('peta_lat')<p class="text-[10px] text-midnight mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div class="space-y-1">
                        <label class="font-semibold text-cafe-dark">Koordinat Longitude (Peta &amp; Schema)</label>
                        <input type="text" name="peta_lng" value="{{ $settings['peta_lng'] ?? '111.9111798' }}" placeholder="111.9111798" class="w-full bg-[#E3DEA4]/40 focus:bg-beige text-xs p-3 rounded-xl border border-cafe-beige focus:border-cafe-gold focus:outline-none">
                        @error('peta_lng')<p class="text-[10px] text-midnight mt-1">{{ $message }}</p>@enderror
                    </div>
                </div>
                <p class="text-[10px] text-cafe-muted mt-1">Ambil koordinat dari tautan Google Maps bagian !3d dan !4d, bukan angka setelah tanda @ (itu titik tengah peta).</p>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
                    <div class="space-y-1">
                        <label class="font-semibold text-cafe-dark">Jam Buka Hari Kerja (Senin - Kamis)</label>
                        <input type="text" name="hours_weekday" value="{{ $settings['hours_weekday'] }}" placeholder="09:00 - 23:00" class="w-full bg-[#E3DEA4]/40 focus:bg-beige text-xs p-3 rounded-xl border border-cafe-beige focus:border-cafe-gold focus:outline-none">
                    </div>
                    <div class="space-y-1">
                        <label class="font-semibold text-cafe-dark">Jam Buka Akhir Pekan (Jumat - Minggu)</label>
                        <input type="text" name="hours_weekend" value="{{ $settings['hours_weekend'] }}" placeholder="09:00 - 23:00" class="w-full bg-[#E3DEA4]/40 focus:bg-beige text-xs p-3 rounded-xl border border-cafe-beige focus:border-cafe-gold focus:outline-none">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-1">
                    <div class="space-y-1">
                        <label class="font-semibold text-cafe-dark">Teks Jam Buka Beranda</label>
                        <input type="text" name="cafe_hours" value="{{ $settings['cafe_hours'] ?? '' }}" placeholder="Buka Setiap Hari 09.00 - 23.00 WIB" class="w-full bg-[#E3DEA4]/40 focus:bg-beige text-xs p-3 rounded-xl border border-cafe-beige focus:border-cafe-gold focus:outline-none">
                    </div>
                    <div class="space-y-1">
                        <label class="font-semibold text-cafe-dark">Batas Order Terakhir (Last Order)</label>
                        <input type="text" name="last_order" value="{{ $settings['last_order'] ?? '' }}" placeholder="22.00 WIB" class="w-full bg-[#E3DEA4]/40 focus:bg-beige text-xs p-3 rounded-xl border border-cafe-beige focus:border-cafe-gold focus:outline-none">
                    </div>
                </div>

                {{-- Status Manual Buka/Tutup Kafe --}}
                <div class="pt-3 mt-2 border-t border-cafe-beige/60 space-y-3">
                    <h4 class="font-semibold text-cafe-dark text-sm">Kontrol Buka / Tutup Kafe</h4>
                    <p class="text-[10px] text-cafe-muted -mt-2">Override status kafe secara manual. Pilih "Otomatis" agar mengikuti jam operasional di atas.</p>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="space-y-1">
                            <label class="font-semibold text-cafe-dark">Status Kafe</label>
                            <select name="cafe_manual_status" class="w-full bg-[#E3DEA4]/40 focus:bg-beige text-xs p-3 rounded-xl border border-cafe-beige focus:border-cafe-gold focus:outline-none">
                                <option value="otomatis" {{ ($settings['cafe_manual_status'] ?? 'otomatis') === 'otomatis' ? 'selected' : '' }}>⏰ Otomatis (Ikuti Jam Operasional)</option>
                                <option value="buka_paksa" {{ ($settings['cafe_manual_status'] ?? '') === 'buka_paksa' ? 'selected' : '' }}>✅ Buka Paksa (Selalu Buka)</option>
                                <option value="tutup_sementara" {{ ($settings['cafe_manual_status'] ?? '') === 'tutup_sementara' ? 'selected' : '' }}>🔴 Tutup Sementara (Selalu Tutup)</option>
                            </select>
                        </div>
                        <div class="space-y-1">
                            <label class="font-semibold text-cafe-dark">Pesan Khusus Saat Tutup <span class="font-normal text-cafe-muted text-[10px]">(Opsional)</span></label>
                            <input type="text" name="cafe_closed_message" value="{{ $settings['cafe_closed_message'] ?? '' }}" placeholder="Contoh: Mohon maaf, kami tutup karena renovasi." class="w-full bg-[#E3DEA4]/40 focus:bg-beige text-xs p-3 rounded-xl border border-cafe-beige focus:border-cafe-gold focus:outline-none">
                        </div>
                    </div>
                </div>

                <div class="pt-4 border-t border-cafe-beige/60 flex justify-end">
                    <button type="submit" class="px-6 py-2.5 rounded-full bg-cafe-dark hover:bg-cafe-brown text-cafe-cream font-semibold text-xs shadow-md transition-all">Simpan Profil Cafe</button>
                </div>
            </form>
        </div>
    @endif

    <!-- TAB 2: BIAYA LAYANAN -->
    @if($tab === 'pajak')
        <div class="bg-cafe-card rounded-2xl p-6 sm:p-8 shadow-soft border border-cafe-beige/40 max-w-2xl">
            <h3 class="font-serif font-bold text-lg text-cafe-dark mb-1">Pengaturan Biaya Layanan</h3>
            <p class="text-xs text-cafe-muted mb-6">Atur biaya pelayanan kafe (service charge).</p>

            <form action="{{ route('admin.settings.tax') }}" method="POST" class="space-y-4 text-xs">
                @csrf
                <div class="space-y-3">
                    <label class="flex items-center gap-2 cursor-pointer select-none">
                        <input type="checkbox" name="service_charge_active" value="1" {{ $settings['service_charge_active'] == '1' ? 'checked' : '' }} class="w-4 h-4 rounded text-cafe-dark accent-[#290024]">
                        <span class="font-semibold text-cafe-dark">Aktifkan Service Charge (Biaya Layanan)</span>
                    </label>

                    <div class="space-y-1 w-48 pl-6">
                        <label class="font-semibold text-cafe-muted">Persentase Service Charge (%)</label>
                        <div class="relative">
                            <input type="number" name="service_charge_percent" value="{{ $settings['service_charge_percent'] }}" min="0" max="100" class="w-full bg-[#E3DEA4]/40 focus:bg-beige text-xs p-3 pr-8 rounded-xl border border-cafe-beige focus:border-cafe-gold focus:outline-none">
                            <span class="absolute right-3 top-1/2 -translate-y-1/2 font-bold text-cafe-muted">%</span>
                        </div>
                    </div>
                </div>

                <div class="pt-4 border-t border-cafe-beige/60 flex justify-end">
                    <button type="submit" class="px-6 py-2.5 rounded-full bg-cafe-dark hover:bg-cafe-brown text-cafe-cream font-semibold text-xs shadow-md transition-all">Simpan Pengaturan</button>
                </div>
            </form>
        </div>
    @endif

    <!-- TAB 3: AKUN SAYA -->
    @if($tab === 'akun')
        <div class="bg-cafe-card rounded-2xl p-6 sm:p-8 shadow-soft border border-cafe-beige/40 max-w-2xl">
            <h3 class="font-serif font-bold text-lg text-cafe-dark mb-1">Akun Administrator Saya</h3>
            <p class="text-xs text-cafe-muted mb-6">Ubah nama, username login, dan perbarui kata sandi akun administrator.</p>

            <form action="{{ route('admin.settings.account') }}" method="POST" class="space-y-4 text-xs">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="space-y-1">
                        <label class="font-semibold text-cafe-dark">Nama Admin *</label>
                        <input type="text" name="name" value="{{ Auth::user()->name }}" required class="w-full bg-[#E3DEA4]/40 focus:bg-beige text-xs p-3 rounded-xl border border-cafe-beige focus:border-cafe-gold focus:outline-none">
                    </div>
                    <div class="space-y-1">
                        <label class="font-semibold text-cafe-dark">Username Admin *</label>
                        <input type="text" name="username" value="{{ Auth::user()->username }}" required class="w-full bg-[#E3DEA4]/40 focus:bg-beige text-xs p-3 rounded-xl border border-cafe-beige focus:border-cafe-gold focus:outline-none">
                    </div>
                </div>

                <div class="pt-2 border-t border-cafe-beige/40 space-y-4">
                    <h4 class="font-semibold text-cafe-dark">Ganti Kata Sandi (Opsional)</h4>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="space-y-1">
                            <label class="font-semibold text-cafe-muted">Password Baru</label>
                            <input type="password" name="password" placeholder="Minimal 6 karakter" class="w-full bg-[#E3DEA4]/40 focus:bg-beige text-xs p-3 rounded-xl border border-cafe-beige focus:border-cafe-gold focus:outline-none">
                        </div>
                        <div class="space-y-1">
                            <label class="font-semibold text-cafe-muted">Ulangi Password Baru</label>
                            <input type="password" name="password_confirmation" placeholder="Ulangi password baru" class="w-full bg-[#E3DEA4]/40 focus:bg-beige text-xs p-3 rounded-xl border border-cafe-beige focus:border-cafe-gold focus:outline-none">
                        </div>
                    </div>
                </div>

                <div class="pt-4 border-t border-cafe-beige/60 flex justify-end">
                    <button type="submit" class="px-6 py-2.5 rounded-full bg-cafe-dark hover:bg-cafe-brown text-cafe-cream font-semibold text-xs shadow-md transition-all">Simpan Akun Saya</button>
                </div>
            </form>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
    async function previewSettingsLogo(input) {
        if (!input || !input.files || !input.files[0]) return;
        let file = input.files[0];

        if (/\.(heic|heif)$/i.test(file.name) || file.type === 'image/heic' || file.type === 'image/heif') {
            if (typeof window.heic2any === 'function') {
                try {
                    const blob = await window.heic2any({ blob: file, toType: 'image/jpeg', quality: 0.9 });
                    const resBlob = Array.isArray(blob) ? blob[0] : blob;
                    file = new File([resBlob], file.name.replace(/\.(heic|heif)$/i, '.jpg'), { type: 'image/jpeg' });
                } catch (e) {
                    console.warn('HEIC preview error:', e);
                }
            }
        }

        const reader = new FileReader();
        reader.onload = function(e) {
            const container = document.getElementById('settings-logo-preview');
            if (container) {
                container.innerHTML = '<span style="display:inline-flex;width:36px;height:36px;flex-shrink:0;align-items:center;justify-content:center;background-color:transparent;"><img src="' + e.target.result + '" style="display:block;width:100%;height:100%;object-fit:contain;"></span>';
            }
        };
        reader.readAsDataURL(file);
    }
</script>
@endpush
