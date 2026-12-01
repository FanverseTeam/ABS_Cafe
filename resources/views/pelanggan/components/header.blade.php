<div x-data="{
            mobileMenuOpen: false,
            isScrolled: false,
            activeSection: 'beranda',
            init() {
                this.isScrolled = (window.pageYOffset > 20);
                this.$watch('mobileMenuOpen', val => document.body.style.overflow = val ? 'hidden' : '');

                const sections = ['beranda', 'tentang-kami', 'suasana', 'favorit', 'lokasi', 'reservasi'];
                const observer = new IntersectionObserver((entries) => {
                    entries.forEach(entry => {
                        if (entry.isIntersecting) {
                            this.activeSection = entry.target.id;
                        }
                    });
                }, {
                    rootMargin: '-15% 0px -65% 0px',
                    threshold: 0
                });

                sections.forEach(id => {
                    const el = document.getElementById(id);
                    if (el) observer.observe(el);
                });
            }
        }"
     @scroll.window="isScrolled = (window.pageYOffset > 20)"
     @keydown.escape.window="mobileMenuOpen = false">
    <header :class="isScrolled
                ? 'bg-[#000000]/95 backdrop-blur-md border-b border-[#D4954D]/20 shadow-[0_4px_24px_rgba(0,0,0,0.5)] py-3 lg:bg-transparent lg:border-transparent lg:shadow-none lg:py-0'
                : 'bg-transparent py-4 sm:py-6 lg:py-0'"
            class="fixed top-0 inset-x-0 z-40 transition-all duration-300 lg:top-4 lg:pointer-events-none lg:px-4 sm:lg:px-6">
    <div :class="isScrolled
            ? 'lg:bg-gradient-to-b lg:from-[#15100c]/95 lg:via-[#0b0806]/92 lg:to-[#040302]/95 lg:border-[#D4954D]/40 lg:shadow-[0_16px_40px_-4px_rgba(0,0,0,0.85),0_0_25px_rgba(212,149,77,0.15),inset_0_1px_1px_rgba(255,255,255,0.2)] lg:py-2'
            : 'lg:bg-gradient-to-b lg:from-[#1a140f]/85 lg:via-[#0e0a07]/80 lg:to-[#060403]/85 lg:border-[#D4954D]/25 lg:shadow-[0_14px_36px_-6px_rgba(0,0,0,0.75),0_0_20px_rgba(212,149,77,0.08),inset_0_1px_1px_rgba(255,255,255,0.15)] lg:py-2.5'"
         class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-6 xl:px-7 flex items-center justify-between gap-3 w-full transition-all duration-300 lg:pointer-events-auto lg:rounded-full lg:border lg:backdrop-blur-xl">
        <!-- Logo & Branding di Kiri -->
        <a href="{{ route('pelanggan.beranda') }}"
           @click="activeSection = 'beranda'"
           class="group flex items-center gap-3 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#D4954D] rounded-full pr-2 hover:scale-[1.02] active:scale-95 transition-all duration-200"
           aria-label="Beranda ABS Cafe">
            <x-logo on-dark :show-text="false" size="sm" class="shrink-0 group-hover:rotate-3 transition-transform duration-300" />
            <div class="flex flex-col text-left">
                <span class="font-serif text-base sm:text-lg font-bold tracking-wider text-[#F2F5E2] leading-tight group-hover:text-[#D4954D] transition-colors">
                    {{ $landing['cafe']['name'] ?? 'ABS CAFE' }}
                </span>
                <span class="text-[10px] sm:text-[11px] text-[#D4954D] tracking-wider italic font-medium font-serif leading-none mt-0.5 opacity-90 group-hover:opacity-100 transition-opacity">
                    {{ $landing['cafe']['tagline'] ?? 'Good Coffee, Better Moments.' }}
                </span>
            </div>
        </a>

        <!-- Menu Horizontal di Desktop (>= 1024px) -->
        <nav class="hidden lg:flex items-center gap-1 xl:gap-1.5" aria-label="Navigasi Utama Pelanggan">
            <!-- Beranda -->
            <a href="{{ route('pelanggan.beranda') }}"
               @click="activeSection = 'beranda'"
               :class="activeSection === 'beranda'
                   ? 'text-[#D4954D] bg-[#D4954D]/15 font-bold shadow-[0_2px_10px_rgba(212,149,77,0.2),inset_0_1px_0_rgba(255,255,255,0.15)] border border-[#D4954D]/35'
                   : 'text-[#F2F5E2]/80 hover:text-[#D4954D] hover:bg-white/[0.06] hover:-translate-y-0.5 border border-transparent'"
               class="text-xs uppercase tracking-wider px-3.5 py-1.5 rounded-full transition-all duration-200 active:scale-95 inline-flex items-center gap-1.5">
                <span x-show="activeSection === 'beranda'" class="w-1.5 h-1.5 rounded-full bg-[#D4954D] shadow-[0_0_8px_#D4954D] animate-pulse"></span>
                <span>Beranda</span>
            </a>

            <!-- Tentang Kami -->
            <a href="{{ route('pelanggan.beranda') }}#tentang-kami"
               @click="activeSection = 'tentang-kami'"
               :class="activeSection === 'tentang-kami'
                   ? 'text-[#D4954D] bg-[#D4954D]/15 font-bold shadow-[0_2px_10px_rgba(212,149,77,0.2),inset_0_1px_0_rgba(255,255,255,0.15)] border border-[#D4954D]/35'
                   : 'text-[#F2F5E2]/80 hover:text-[#D4954D] hover:bg-white/[0.06] hover:-translate-y-0.5 border border-transparent'"
               class="text-xs uppercase tracking-wider px-3.5 py-1.5 rounded-full transition-all duration-200 active:scale-95 inline-flex items-center gap-1.5">
                <span x-show="activeSection === 'tentang-kami'" class="w-1.5 h-1.5 rounded-full bg-[#D4954D] shadow-[0_0_8px_#D4954D] animate-pulse"></span>
                <span>Tentang Kami</span>
            </a>

            <!-- Galeri -->
            <a href="{{ route('pelanggan.beranda') }}#suasana"
               @click="activeSection = 'suasana'"
               :class="activeSection === 'suasana'
                   ? 'text-[#D4954D] bg-[#D4954D]/15 font-bold shadow-[0_2px_10px_rgba(212,149,77,0.2),inset_0_1px_0_rgba(255,255,255,0.15)] border border-[#D4954D]/35'
                   : 'text-[#F2F5E2]/80 hover:text-[#D4954D] hover:bg-white/[0.06] hover:-translate-y-0.5 border border-transparent'"
               class="text-xs uppercase tracking-wider px-3.5 py-1.5 rounded-full transition-all duration-200 active:scale-95 inline-flex items-center gap-1.5">
                <span x-show="activeSection === 'suasana'" class="w-1.5 h-1.5 rounded-full bg-[#D4954D] shadow-[0_0_8px_#D4954D] animate-pulse"></span>
                <span>Galeri</span>
            </a>

            <!-- Menu -->
            <a href="{{ route('pelanggan.beranda') }}#favorit"
               @click="activeSection = 'favorit'"
               :class="activeSection === 'favorit'
                   ? 'text-[#D4954D] bg-[#D4954D]/15 font-bold shadow-[0_2px_10px_rgba(212,149,77,0.2),inset_0_1px_0_rgba(255,255,255,0.15)] border border-[#D4954D]/35'
                   : 'text-[#F2F5E2]/80 hover:text-[#D4954D] hover:bg-white/[0.06] hover:-translate-y-0.5 border border-transparent'"
               class="text-xs uppercase tracking-wider px-3.5 py-1.5 rounded-full transition-all duration-200 active:scale-95 inline-flex items-center gap-1.5">
                <span x-show="activeSection === 'favorit'" class="w-1.5 h-1.5 rounded-full bg-[#D4954D] shadow-[0_0_8px_#D4954D] animate-pulse"></span>
                <span>Menu</span>
            </a>

            <!-- Lokasi -->
            <a href="{{ route('pelanggan.beranda') }}#lokasi"
               @click="activeSection = 'lokasi'"
               :class="activeSection === 'lokasi'
                   ? 'text-[#D4954D] bg-[#D4954D]/15 font-bold shadow-[0_2px_10px_rgba(212,149,77,0.2),inset_0_1px_0_rgba(255,255,255,0.15)] border border-[#D4954D]/35'
                   : 'text-[#F2F5E2]/80 hover:text-[#D4954D] hover:bg-white/[0.06] hover:-translate-y-0.5 border border-transparent'"
               class="text-xs uppercase tracking-wider px-3.5 py-1.5 rounded-full transition-all duration-200 active:scale-95 inline-flex items-center gap-1.5">
                <span x-show="activeSection === 'lokasi'" class="w-1.5 h-1.5 rounded-full bg-[#D4954D] shadow-[0_0_8px_#D4954D] animate-pulse"></span>
                <span>Lokasi</span>
            </a>

            <!-- Reservasi (Aksen Interaktif CTA) -->
            <a href="{{ route('pelanggan.beranda') }}#reservasi"
               @click="activeSection = 'reservasi'"
               :class="activeSection === 'reservasi'
                   ? 'bg-gradient-to-r from-[#D4954D] to-[#E5A864] text-[#290024] shadow-[0_4px_18px_rgba(212,149,77,0.5),inset_0_1px_0_rgba(255,255,255,0.35)] scale-105 border-transparent'
                   : 'bg-[#D4954D]/20 hover:bg-[#D4954D] text-[#D4954D] hover:text-[#290024] border border-[#D4954D]/40 hover:border-[#D4954D] shadow-[0_2px_10px_rgba(212,149,77,0.2)] hover:shadow-[0_4px_18px_rgba(212,149,77,0.45)] hover:-translate-y-0.5'"
               class="text-xs font-bold uppercase tracking-wider px-4 py-1.5 rounded-full transition-all duration-200 active:scale-95 inline-flex items-center gap-1.5 ml-1">
                <svg class="w-3.5 h-3.5 stroke-current" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                    <line x1="16" y1="2" x2="16" y2="6"></line>
                    <line x1="8" y1="2" x2="8" y2="6"></line>
                    <line x1="3" y1="10" x2="21" y2="10"></line>
                </svg>
                <span>Reservasi</span>
            </a>
        </nav>

        <!-- Tombol Hamburger di Mobile & Tablet (< 1024px) -->
        <button type="button"
                @click="mobileMenuOpen = !mobileMenuOpen"
                :aria-expanded="mobileMenuOpen"
                aria-controls="mobile-menu-overlay"
                aria-label="Buka menu navigasi"
                class="lg:hidden flex items-center justify-center min-h-[44px] min-w-[44px] rounded-xl text-[#F2F5E2] hover:text-[#D4954D] hover:bg-[#775533]/20 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#D4954D] transition-colors">
            <svg class="w-6 h-6 stroke-current" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <line x1="4" y1="7" x2="20" y2="7"></line>
                <line x1="4" y1="12" x2="20" y2="12"></line>
                <line x1="4" y1="17" x2="20" y2="17"></line>
            </svg>
        </button>
    </div>
    </header>

    <!-- Menu Mobile: Side Drawer Rapi di Pinggir Kanan (< 1024px) -->
    <div id="mobile-menu-overlay"
         x-show="mobileMenuOpen"
         x-cloak
         class="lg:hidden fixed inset-0 z-50 overflow-hidden"
         role="dialog"
         aria-modal="true"
         aria-label="Menu navigasi">

        <!-- Backdrop Gelap (Klik di luar menu untuk menutup) -->
        <div x-show="mobileMenuOpen"
             x-transition:enter="transition-opacity ease-out duration-300"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition-opacity ease-in duration-200"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             @click="mobileMenuOpen = false"
             class="fixed inset-0 bg-black/70 backdrop-blur-xs transition-opacity"
             aria-hidden="true"></div>

        <!-- Panel Menu di Pinggir Kanan (Kompak & Rapi) -->
        <div class="fixed inset-y-0 right-0 w-64 sm:w-72 max-w-[78vw] bg-[#0d0a08]/98 border-l border-[#D4954D]/25 shadow-2xl flex flex-col justify-between z-10"
             x-show="mobileMenuOpen"
             x-transition:enter="transition ease-out duration-300 transform"
             x-transition:enter-start="translate-x-full"
             x-transition:enter-end="translate-x-0"
             x-transition:leave="transition ease-in duration-200 transform"
             x-transition:leave-start="translate-x-0"
             x-transition:leave-end="translate-x-full">

            <!-- Header Menu Samping: Brand & Tombol Tutup -->
            <div class="px-4 py-3.5 border-b border-[#775533]/25 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <x-logo on-dark :show-text="false" size="sm" class="shrink-0 w-5 h-5" />
                    <span class="font-serif font-bold text-[#F2F5E2] text-xs sm:text-sm tracking-wider">
                        {{ $landing['cafe']['name'] ?? 'ABS CAFE' }}
                    </span>
                </div>

                <button type="button"
                        @click="mobileMenuOpen = false"
                        aria-label="Tutup menu"
                        class="w-7 h-7 flex items-center justify-center rounded-full bg-white/5 text-[#E3DEA4] hover:text-[#D4954D] hover:bg-white/10 transition-colors focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-[#D4954D]">
                    <svg class="w-3.5 h-3.5 stroke-current" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="18" y1="6" x2="6" y2="18"></line>
                        <line x1="6" y1="6" x2="18" y2="18"></line>
                    </svg>
                </button>
            </div>

            <!-- List Menu Rapi & Minimalis -->
            <nav class="flex-1 py-3 px-2.5 space-y-1 overflow-y-auto" aria-label="Navigasi Mobile">
                <!-- Beranda -->
                <a href="{{ route('pelanggan.beranda') }}"
                   @click="mobileMenuOpen = false; activeSection = 'beranda'"
                   :class="activeSection === 'beranda' ? 'bg-[#D4954D]/15 text-[#D4954D] font-semibold border-l-2 border-[#D4954D]' : 'text-[#F2F5E2]/85 hover:text-[#D4954D] hover:bg-white/5'"
                   class="flex items-center justify-between px-3 py-2 rounded-lg text-xs font-medium transition-all">
                    <span>Beranda</span>
                    <svg class="w-3.5 h-3.5 opacity-40" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                    </svg>
                </a>

                <!-- Tentang Kami -->
                <a href="{{ route('pelanggan.beranda') }}#tentang-kami"
                   @click="mobileMenuOpen = false; activeSection = 'tentang-kami'"
                   :class="activeSection === 'tentang-kami' ? 'bg-[#D4954D]/15 text-[#D4954D] font-semibold border-l-2 border-[#D4954D]' : 'text-[#F2F5E2]/85 hover:text-[#D4954D] hover:bg-white/5'"
                   class="flex items-center justify-between px-3 py-2 rounded-lg text-xs font-medium transition-all">
                    <span>Tentang Kami</span>
                    <svg class="w-3.5 h-3.5 opacity-40" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                    </svg>
                </a>

                <!-- Galeri -->
                <a href="{{ route('pelanggan.beranda') }}#suasana"
                   @click="mobileMenuOpen = false; activeSection = 'suasana'"
                   :class="activeSection === 'suasana' ? 'bg-[#D4954D]/15 text-[#D4954D] font-semibold border-l-2 border-[#D4954D]' : 'text-[#F2F5E2]/85 hover:text-[#D4954D] hover:bg-white/5'"
                   class="flex items-center justify-between px-3 py-2 rounded-lg text-xs font-medium transition-all">
                    <span>Galeri</span>
                    <svg class="w-3.5 h-3.5 opacity-40" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                    </svg>
                </a>

                <!-- Menu -->
                <a href="{{ route('pelanggan.beranda') }}#favorit"
                   @click="mobileMenuOpen = false; activeSection = 'favorit'"
                   :class="activeSection === 'favorit' ? 'bg-[#D4954D]/15 text-[#D4954D] font-semibold border-l-2 border-[#D4954D]' : 'text-[#F2F5E2]/85 hover:text-[#D4954D] hover:bg-white/5'"
                   class="flex items-center justify-between px-3 py-2 rounded-lg text-xs font-medium transition-all">
                    <span>Menu</span>
                    <svg class="w-3.5 h-3.5 opacity-40" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                    </svg>
                </a>

                <!-- Lokasi -->
                <a href="{{ route('pelanggan.beranda') }}#lokasi"
                   @click="mobileMenuOpen = false; activeSection = 'lokasi'"
                   :class="activeSection === 'lokasi' ? 'bg-[#D4954D]/15 text-[#D4954D] font-semibold border-l-2 border-[#D4954D]' : 'text-[#F2F5E2]/85 hover:text-[#D4954D] hover:bg-white/5'"
                   class="flex items-center justify-between px-3 py-2 rounded-lg text-xs font-medium transition-all">
                    <span>Lokasi</span>
                    <svg class="w-3.5 h-3.5 opacity-40" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                    </svg>
                </a>

                <div class="my-1.5 border-t border-[#775533]/20"></div>

                <!-- Reservasi -->
                <a href="{{ route('pelanggan.beranda') }}#reservasi"
                   @click="mobileMenuOpen = false; activeSection = 'reservasi'"
                   :class="activeSection === 'reservasi' ? 'bg-[#D4954D]/15 text-[#D4954D] font-semibold border-l-2 border-[#D4954D]' : 'text-[#F2F5E2]/85 hover:text-[#D4954D] hover:bg-white/5'"
                   class="flex items-center justify-between px-3 py-2 rounded-lg text-xs font-medium transition-all">
                    <span>Reservasi</span>
                    <svg class="w-3.5 h-3.5 opacity-40" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                    </svg>
                </a>
            </nav>

            <!-- Bagian Bawah Menu: Jam & Watermark Rapi -->
            <div class="p-3 border-t border-[#775533]/25 bg-black/40 space-y-1.5">
                <p class="text-[10px] text-[#E3DEA4]/70 text-center tracking-wide">
                    Buka Setiap Hari &bull; <span class="text-[#D4954D] font-medium">09:00 - 23:00</span>
                </p>
                <x-team-watermark theme="dark" class="!py-0 scale-90" />
            </div>
        </div>
    </div>
</div>
