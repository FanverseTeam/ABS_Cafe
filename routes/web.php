<?php

use App\Http\Controllers\Admin\ActivityController;
use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\CatalogController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\FotoDiagnosticController;
use App\Http\Controllers\Admin\MenuController;
use App\Http\Controllers\Admin\OperationsController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\PromoController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\StaffController;
use App\Http\Controllers\Admin\TableController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\VoucherController;
use App\Http\Controllers\Admin\WebsiteController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Kasir\DashboardController as KasirDashboardController;
use App\Http\Controllers\Kasir\OrderController as KasirOrderController;
use App\Http\Controllers\Kasir\PaymentController as KasirPaymentController;
use App\Http\Controllers\Kasir\PosController as KasirPosController;
use App\Http\Controllers\Kasir\ReservationController as KasirReservationController;
use App\Http\Controllers\Kasir\TableController as KasirTableController;
use App\Http\Controllers\Owner\CashAdjustmentController as OwnerCashAdjustmentController;
use App\Http\Controllers\Owner\DashboardController as OwnerDashboardController;
use App\Http\Controllers\Owner\PromoController as OwnerPromoController;
use App\Http\Controllers\Owner\ReportController as OwnerReportController;
use App\Http\Controllers\Owner\StaffController as OwnerStaffController;
use App\Http\Controllers\Pelanggan\PelangganController;
use App\Http\Controllers\PublicStorageController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Autentikasi & Portal Staf (Dilindungi Header NoIndex)
|--------------------------------------------------------------------------
| Rute login, logout, dan pengalihan dashboard per peran (admin, owner, kasir).
| Middleware `noindex.staf` mencegah mesin pencari mengindeks halaman staf.
*/
// Splash / Layar Animasi Selamat Datang Staf (Portal Staf ABS Cafe)
// Catatan: Untuk mengaktifkan kembali landing lama, ubah return view('staf.splash') menjadi return view('landing')
Route::middleware('noindex.staf')->group(function () {
    // Arahkan staf yang sudah login langsung ke dashboard perannya masing-masing
    Route::get('/staf', function () {
        if (auth()->check()) {
            return redirect(LoginController::dashboardFor(auth()->user()));
        }

        return redirect()->route('login');
    })->name('staf.landing');

    // Login utama terpadu (dibatasi 10 percobaan per menit untuk mencegah brute-force)
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.post')->middleware('throttle:10,1');

    // Alias rute login/logout khusus Admin
    Route::get('/admin/login', fn () => redirect()->route('login'))->name('admin.login');
    Route::post('/admin/login', [LoginController::class, 'login'])->name('admin.login.post')->middleware('throttle:10,1');
    Route::post('/admin/logout', [LoginController::class, 'logout'])->name('admin.logout');

    // Alias rute login/logout khusus Owner
    Route::get('/owner/login', fn () => redirect()->route('login'))->name('owner.login');
    Route::post('/owner/login', [LoginController::class, 'login'])->name('owner.login.post')->middleware('throttle:10,1');
    Route::post('/owner/logout', [LoginController::class, 'logout'])->name('owner.logout');

    // Alias rute login/logout khusus Kasir
    Route::get('/kasir/login', fn () => redirect()->route('login'))->name('kasir.login');
    Route::post('/kasir/logout', [LoginController::class, 'logout'])->name('kasir.logout');
});

/*
|--------------------------------------------------------------------------
| Utilitas Sesi & Penyajian Berkas Publik
|--------------------------------------------------------------------------
| Endpoint keep-alive sesi pengguna terautentikasi dan fallback pembacaan
| berkas storage publik saat symlink `public/storage` tidak tersedia.
*/
// Ping route untuk memperbarui sesi (keep-alive) — digunakan oleh skrip deteksi idle timeout
Route::post('/session/ping', function () {
    if (auth()->check()) {
        session()->put('last_activity_time', now()->timestamp);
    }

    return response()->json(['status' => 'ok']);
})->middleware('auth')->name('session.ping');

// Foto menu/upload publik. Cadangan bila symlink public/storage tidak ada di hosting.
Route::get('/storage/{path}', [PublicStorageController::class, 'show'])
    ->where('path', '.*')
    ->name('storage.public');

/*
|--------------------------------------------------------------------------
| Halaman Publik Pelanggan
|--------------------------------------------------------------------------
| Alur pemesanan mandiri pelanggan: beranda, katalog menu, keranjang,
| pengiriman pesanan, pelacakan status pesanan, serta reservasi meja.
*/
Route::get('/', [PelangganController::class, 'index'])->name('pelanggan.beranda');
Route::get('/menu', [PelangganController::class, 'menu'])->name('pelanggan.menu');
Route::get('/keranjang', [PelangganController::class, 'keranjang'])->name('pelanggan.keranjang');
Route::post('/pesanan', [PelangganController::class, 'storePesanan'])->name('pelanggan.pesanan.store');
Route::get('/pesanan/sukses/{code}', [PelangganController::class, 'orderSukses'])->name('pelanggan.pesanan.sukses');
Route::get('/pesanan/status/{code}', [PelangganController::class, 'orderStatus'])->name('pelanggan.pesanan.status');
Route::get('/reservasi', [PelangganController::class, 'reservasi'])->name('pelanggan.reservasi');
Route::post('/reservasi', [PelangganController::class, 'storeReservasi'])->name('pelanggan.reservasi.store');
Route::get('/reservasi/meja-status', [PelangganController::class, 'tableStatusJson'])->name('pelanggan.reservasi.tables');
Route::get('/reservasi/cek', [PelangganController::class, 'checkReservasi'])->name('pelanggan.reservasi.check');

// robots.txt dilayani via route agar dapat diuji dan di-override per environment
Route::get('/robots.txt', function () {
    return response(file_get_contents(public_path('robots.txt')), 200)
        ->header('Content-Type', 'text/plain');
})->name('robots.txt');

/*
|--------------------------------------------------------------------------
| Back-Office Admin (7 Fitur Aktif)
|--------------------------------------------------------------------------
| Admin memiliki Dashboard + enam modul aktif. Halaman lama tetap tersedia
| di bawah sebagai grup LEGACY ADMIN yang dikendalikan FEATURE_LEGACY_ADMIN.
*/
Route::prefix('admin')->name('admin.')->middleware(['admin.auth', 'reject.emoji', 'noindex.staf'])->group(function () {
    // ACTIVE ADMIN: Dashboard tetap aktif meskipun FEATURE_LEGACY_ADMIN=false.
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // 1. Manajemen User Staf & Hak Akses
    Route::prefix('staf')->name('staff.')->group(function () {
        Route::get('/', [StaffController::class, 'index'])->name('index');
        Route::get('/tambah', [StaffController::class, 'create'])->name('create');
        Route::post('/store', [StaffController::class, 'store'])->name('store');
        Route::get('/{id}/edit', [StaffController::class, 'edit'])->name('edit');
        Route::post('/{id}/update', [StaffController::class, 'update'])->name('update');
        Route::post('/{id}/toggle-status', [StaffController::class, 'toggleStatus'])->name('toggle.status');
        Route::post('/{id}/reset-password', [StaffController::class, 'resetPassword'])->name('reset_password');
        Route::delete('/{id}', [StaffController::class, 'destroy'])->name('destroy');

        // Orang yang Jaga Kasir (Penjaga Kasir - Tanpa Login)
        Route::post('/penjaga/store', [StaffController::class, 'storePenjaga'])->name('penjaga.store');
        Route::post('/penjaga/{id}/update', [StaffController::class, 'updatePenjaga'])->name('penjaga.update');
        Route::post('/penjaga/{id}/toggle-status', [StaffController::class, 'toggleStatusPenjaga'])->name('penjaga.toggle.status');
        Route::delete('/penjaga/{id}', [StaffController::class, 'destroyPenjaga'])->name('penjaga.destroy');
    });

    // 2. Manajemen Menu (Menu & Kategori)
    Route::prefix('katalog')->name('catalog.')->group(function () {
        Route::get('/', [CatalogController::class, 'index'])->name('index');

        Route::prefix('menu')->name('menu.')->group(function () {
            Route::get('/create', [CatalogController::class, 'createMenu'])->name('create');
            Route::post('/store', [CatalogController::class, 'storeMenu'])->name('store');
            Route::get('/{id}/edit', [CatalogController::class, 'editMenu'])->name('edit');
            Route::post('/gabungkan', [CatalogController::class, 'mergeMenus'])->name('merge');
            Route::post('/{id}/update', [CatalogController::class, 'updateMenu'])->name('update');
            Route::post('/{id}/duplicate', [CatalogController::class, 'duplicateMenu'])->name('duplicate');
            Route::post('/{id}/toggle-available', [CatalogController::class, 'toggleMenuAvailable'])->name('toggle.available');
            Route::post('/{id}/toggle-bestseller', [CatalogController::class, 'toggleMenuBestSeller'])->name('toggle.bestseller');
            Route::post('/{id}/restore', [CatalogController::class, 'restoreMenu'])->name('restore');
            Route::delete('/{id}', [CatalogController::class, 'destroyMenu'])->name('destroy');
        });

        Route::prefix('kategori')->name('category.')->group(function () {
            Route::post('/store', [CatalogController::class, 'storeCategory'])->name('store');
            Route::post('/{id}/update', [CatalogController::class, 'updateCategory'])->name('update');
            Route::delete('/{id}', [CatalogController::class, 'destroyCategory'])->name('destroy');
        });
    });

    // 3. Meja
    Route::prefix('operasional')->name('operations.')->group(function () {
        Route::get('/', [OperationsController::class, 'index'])->name('index');
        Route::post('/qr-setting', [OperationsController::class, 'updateQrSetting'])->name('qr_setting.update');
        Route::get('/meja/cetak-semua-qr', [OperationsController::class, 'printAllQr'])->name('tables.print_all');
        Route::get('/meja/{id}/cetak-qr', [OperationsController::class, 'printSingleQr'])->name('tables.print_single');

        Route::prefix('meja')->name('tables.')->group(function () {
            Route::post('/store', [OperationsController::class, 'storeTable'])->name('store');
            Route::post('/{id}/update', [OperationsController::class, 'updateTable'])->name('update');
            Route::post('/{id}/status', [OperationsController::class, 'updateTableStatus'])->name('status');
            Route::delete('/{id}', [OperationsController::class, 'destroyTable'])->name('destroy');
        });

        Route::prefix('pembayaran')->name('payments.')->group(function () {
            Route::post('/store', [OperationsController::class, 'storePaymentMethod'])->name('store');
            Route::post('/{id}/update', [OperationsController::class, 'updatePaymentMethod'])->name('update');
            Route::post('/{id}/toggle-active', [OperationsController::class, 'togglePaymentMethod'])->name('toggle.active');
            Route::delete('/{id}', [OperationsController::class, 'destroyPaymentMethod'])->name('destroy');
        });
    });

    // 4. Promo / Voucher
    Route::prefix('promo-voucher')->name('vouchers.')->group(function () {
        Route::get('/', [VoucherController::class, 'index'])->name('index');
        Route::get('/tambah', [VoucherController::class, 'create'])->name('create');
        Route::post('/store', [VoucherController::class, 'store'])->name('store');
        Route::get('/{promo}/ubah', [VoucherController::class, 'edit'])->name('edit');
        Route::post('/{id}/update', [VoucherController::class, 'update'])->name('update');
        Route::post('/{id}/toggle-active', [VoucherController::class, 'toggleActive'])->name('toggle.active');
        Route::delete('/{id}', [VoucherController::class, 'destroy'])->name('destroy');
    });

    // 5. Pengaturan Website
    Route::prefix('website')->name('website.')->group(function () {
        Route::get('/', [WebsiteController::class, 'index'])->name('index');
        Route::post('/profile', [WebsiteController::class, 'updateProfile'])->name('profile');
        Route::post('/tax', [WebsiteController::class, 'updateTax'])->name('tax');
        Route::post('/payment', [WebsiteController::class, 'updatePayment'])->name('payment');
        Route::post('/receipt', [WebsiteController::class, 'updateReceipt'])->name('receipt');
        Route::post('/display', [WebsiteController::class, 'updateDisplay'])->name('display');
        Route::post('/account', [WebsiteController::class, 'updateAccount'])->name('account');
        Route::post('/qr-meja', [WebsiteController::class, 'updateQrSetting'])->name('qr_setting');
        Route::post('/landing', [WebsiteController::class, 'updateLanding'])->name('landing');
        Route::post('/landing/foto', [WebsiteController::class, 'updateLandingPhoto'])->name('landing.photo');
        Route::delete('/landing/foto/{slot}', [WebsiteController::class, 'deleteLandingPhoto'])->name('landing.photo.delete');
        Route::post('/landing/gallery/tambah', [WebsiteController::class, 'addGalleryPhoto'])->name('landing.gallery.add');
        Route::post('/landing/gallery/{id}/update', [WebsiteController::class, 'updateGalleryPhoto'])->name('landing.gallery.update');
        Route::delete('/landing/gallery/{id}', [WebsiteController::class, 'deleteGalleryPhoto'])->name('landing.gallery.delete');
        Route::post('/landing/gallery/reset', [WebsiteController::class, 'resetGallery'])->name('landing.gallery.reset');
    });

    // 6. Log Aktivitas
    Route::prefix('aktivitas')->name('activity.')->group(function () {
        Route::get('/', [ActivityController::class, 'index'])->name('index');
        Route::get('/export', [ActivityController::class, 'exportCsv'])->name('export');
    });
});

/*
|--------------------------------------------------------------------------
| Admin Lama / Legacy (Opsional via Feature Flag)
|--------------------------------------------------------------------------
| Halaman back-office versi lama. Dinonaktifkan secara default sehingga URL
| mengembalikan 404 dan controller/view/query terkait tidak pernah diakses.
| Setel FEATURE_LEGACY_ADMIN=true untuk mengaktifkan kembali tampilan lama.
*/
if (config('features.legacy_admin')) {
    Route::prefix('admin')->name('admin.')->middleware(['admin.auth', 'reject.emoji', 'noindex.staf'])->group(function () {
        // LEGACY ADMIN: Pesanan
        Route::prefix('pesanan')->name('orders.')->group(function () {
            Route::get('/', [OrderController::class, 'index'])->name('index');
            Route::get('/export', [OrderController::class, 'exportCsv'])->name('export');
            Route::get('/{id}', [OrderController::class, 'show'])->name('show');
            Route::post('/{id}/status', [OrderController::class, 'updateStatus'])->name('status');
            Route::post('/{id}/cancel', [OrderController::class, 'cancel'])->name('cancel');
        });

        // LEGACY ADMIN: Menu standalone
        Route::prefix('menu')->name('menu.')->group(function () {
            Route::get('/', [MenuController::class, 'index'])->name('index');
            Route::post('/store', [MenuController::class, 'store'])->name('store');
            Route::post('/gabungkan', [MenuController::class, 'mergeMenus'])->name('merge');
            Route::post('/{id}/update', [MenuController::class, 'update'])->name('update');
            Route::post('/{id}/duplicate', [MenuController::class, 'duplicate'])->name('duplicate');
            Route::post('/{id}/toggle-available', [MenuController::class, 'toggleAvailable'])->name('toggle.available');
            Route::post('/{id}/toggle-bestseller', [MenuController::class, 'toggleBestSeller'])->name('toggle.bestseller');
            Route::post('/{id}/restore', [MenuController::class, 'restore'])->name('restore');
            Route::delete('/{id}', [MenuController::class, 'destroy'])->name('destroy');
        });

        // LEGACY ADMIN: Kategori standalone
        Route::prefix('kategori')->name('category.')->group(function () {
            Route::get('/', [CategoryController::class, 'index'])->name('index');
            Route::post('/store', [CategoryController::class, 'store'])->name('store');
            Route::post('/{id}/update', [CategoryController::class, 'update'])->name('update');
            Route::delete('/{id}', [CategoryController::class, 'destroy'])->name('destroy');
        });

        // LEGACY ADMIN: Promo standalone
        Route::prefix('promo')->name('promo.')->group(function () {
            Route::get('/', [PromoController::class, 'index'])->name('index');
            Route::post('/store', [PromoController::class, 'store'])->name('store');
            Route::post('/{id}/update', [PromoController::class, 'update'])->name('update');
            Route::post('/{id}/toggle-active', [PromoController::class, 'toggleActive'])->name('toggle.active');
            Route::delete('/{id}', [PromoController::class, 'destroy'])->name('destroy');
        });

        // LEGACY ADMIN: Pengguna (Staf) standalone
        Route::prefix('pengguna')->name('users.')->group(function () {
            Route::get('/', [UserController::class, 'index'])->name('index');
            Route::post('/store', [UserController::class, 'store'])->name('store');
            Route::post('/{id}/update', [UserController::class, 'update'])->name('update');
            Route::post('/{id}/toggle-status', [UserController::class, 'toggleStatus'])->name('toggle.status');
            Route::post('/{id}/reset-password', [UserController::class, 'resetPassword'])->name('reset_password');
            Route::delete('/{id}', [UserController::class, 'destroy'])->name('destroy');
        });

        // LEGACY ADMIN: Meja standalone
        Route::prefix('meja')->name('tables.')->group(function () {
            Route::get('/', [TableController::class, 'index'])->name('index');
            Route::post('/store', [TableController::class, 'store'])->name('store');
            Route::post('/{id}/update', [TableController::class, 'update'])->name('update');
            Route::post('/{id}/status', [TableController::class, 'updateStatus'])->name('status');
            Route::delete('/{id}', [TableController::class, 'destroy'])->name('destroy');
        });

        // LEGACY ADMIN: Pengaturan Cafe standalone
        Route::prefix('pengaturan')->name('settings.')->group(function () {
            Route::get('/', [SettingController::class, 'index'])->name('index');
            Route::post('/profile', [SettingController::class, 'updateProfile'])->name('profile');
            Route::post('/tax', [SettingController::class, 'updateTax'])->name('tax');
            Route::post('/payment', [SettingController::class, 'updatePayment'])->name('payment');
            Route::post('/receipt', [SettingController::class, 'updateReceipt'])->name('receipt');
            Route::post('/display', [SettingController::class, 'updateDisplay'])->name('display');
            Route::post('/account', [SettingController::class, 'updateAccount'])->name('account');
        });

        // LEGACY ADMIN: Log Aktivitas standalone
        Route::prefix('log')->name('logs.')->group(function () {
            Route::get('/', [ActivityLogController::class, 'index'])->name('index');
            Route::get('/export', [ActivityLogController::class, 'exportCsv'])->name('export');
        });
    });
}

/*
|--------------------------------------------------------------------------
| Portal Owner (Analisis Bisnis)
|--------------------------------------------------------------------------
| Owner bersifat melihat & menganalisis. Tidak mengelola user staf atau
| menu. Semua data bersumber dari modul admin.
*/
Route::prefix('owner')->name('owner.')->middleware(['auth', 'role:owner', 'noindex.staf'])->group(function () {
    // 1. Dashboard Bisnis
    Route::get('/', [OwnerDashboardController::class, 'index'])->name('dashboard');
    Route::get('/rekap-harian/export', [OwnerDashboardController::class, 'exportDailyRecap'])->name('daily_recap.export');

    // 2. Laporan (Penjualan / Keuangan)
    Route::prefix('laporan')->name('reports.')->group(function () {
        Route::get('/', [OwnerReportController::class, 'index'])->name('index');
        Route::get('/export', [OwnerReportController::class, 'exportCsv'])->name('export');
        Route::get('/cetak', [OwnerReportController::class, 'print'])->name('print');
    });

    // 3. Manajemen Staf
    Route::prefix('staf')->name('staff.')->group(function () {
        Route::get('/', [OwnerStaffController::class, 'index'])->name('index');
        Route::post('/store', [OwnerStaffController::class, 'store'])->name('store');
        Route::post('/{id}/update', [OwnerStaffController::class, 'update'])->name('update');
        Route::post('/{id}/toggle-status', [OwnerStaffController::class, 'toggleStatus'])->name('toggle.status');
        Route::delete('/{id}', [OwnerStaffController::class, 'destroy'])->name('destroy');
    });

    // Alias redirect lama kinerja kasir ke manajemen staf
    Route::get('/kinerja-kasir', fn () => redirect()->route('owner.staff.index'))->name('cashiers.index');

    // 4. Promo & Diskon
    Route::prefix('promo')->name('promos.')->group(function () {
        Route::get('/', [OwnerPromoController::class, 'index'])->name('index');
        Route::get('/tambah', [OwnerPromoController::class, 'create'])->name('create');
        Route::post('/store', [OwnerPromoController::class, 'store'])->name('store');
        Route::get('/{promo}/ubah', [OwnerPromoController::class, 'edit'])->name('edit');
        Route::post('/{id}/update', [OwnerPromoController::class, 'update'])->name('update');
        Route::post('/{id}/toggle-active', [OwnerPromoController::class, 'toggleActive'])->name('toggle');
        Route::delete('/{id}', [OwnerPromoController::class, 'destroy'])->name('destroy');
    });

    // 5. Penyesuaian Kas Laci
    Route::get('/penyesuaian-kas', [OwnerCashAdjustmentController::class, 'index'])->name('cash_adjustments.index');
    Route::post('/penyesuaian-kas', [OwnerCashAdjustmentController::class, 'store'])->name('cash_adjustments.store');

    // Logout (nama route khusus owner agar view mudah dipakai)
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
});

/*
|--------------------------------------------------------------------------
| Portal Kasir (Operasional Harian)
|--------------------------------------------------------------------------
| Kasir menangani POS, pesanan, pembayaran, reservasi & meja.
*/
Route::prefix('kasir')->name('kasir.')->middleware(['auth', 'role:kasir', 'noindex.staf'])->group(function () {
    // 1. Dashboard Kasir & Pemilihan Penjaga
    Route::get('/', [KasirDashboardController::class, 'index'])->name('dashboard');
    Route::post('/pilih-penjaga', [KasirDashboardController::class, 'setPenjaga'])->name('set_penjaga');
    Route::get('/notifikasi/pending', [KasirDashboardController::class, 'pendingCount'])->name('notifications.pending');

    // 2. POS / Input Pesanan
    Route::prefix('pos')->name('pos.')->group(function () {
        Route::get('/', [KasirPosController::class, 'index'])->name('index');
        Route::post('/totals', [KasirPosController::class, 'totals'])->name('totals');
        Route::post('/store', [KasirPosController::class, 'store'])->name('store');
    });

    // 4. Pesanan Masuk & Status
    Route::prefix('pesanan')->name('orders.')->group(function () {
        Route::get('/', [KasirOrderController::class, 'index'])->name('index');
        Route::get('/scan/{code}', [KasirOrderController::class, 'scan'])->name('scan');
        Route::post('/scan', [KasirOrderController::class, 'scanSubmit'])->name('scan.submit');
        Route::get('/{order}/data', [KasirOrderController::class, 'show'])->name('data');
        Route::post('/{order}/terima', [KasirOrderController::class, 'accept'])->name('accept');
        Route::post('/{order}/status', [KasirOrderController::class, 'status'])->name('status');
        Route::post('/{order}/batal', [KasirOrderController::class, 'cancel'])->name('cancel');
    });

    // 5. Pembayaran & Cetak Struk
    Route::prefix('pembayaran')->name('payments.')->group(function () {
        Route::get('/', [KasirPaymentController::class, 'index'])->name('index');
        Route::get('/{order}/bayar', [KasirPaymentController::class, 'checkout'])->name('checkout');
        Route::post('/{order}/bayar', [KasirPaymentController::class, 'pay'])->name('pay');
        Route::get('/{order}/struk', [KasirPaymentController::class, 'receipt'])->name('receipt');
        Route::get('/{order}/data', [KasirPaymentController::class, 'receiptJson'])->name('data');
    });

    // 6. Reservasi & Meja
    Route::prefix('reservasi')->name('reservations.')->group(function () {
        Route::get('/', [KasirReservationController::class, 'index'])->name('index');
        Route::post('/store', [KasirReservationController::class, 'store'])->name('store');
        Route::post('/{reservation}/update', [KasirReservationController::class, 'update'])->name('update');
        Route::post('/{reservation}/status', [KasirReservationController::class, 'status'])->name('status');
        Route::delete('/{reservation}', [KasirReservationController::class, 'destroy'])->name('destroy');
    });

    // Meja: ubah status meja
    Route::post('/meja/{table}/status', [KasirTableController::class, 'update'])->name('tables.status');

    // Ganti nama kasir bertugas (tanpa logout)
    Route::post('/ganti-kasir', [KasirDashboardController::class, 'switchCashier'])->name('switch_cashier');

    // Logout (nama route khusus kasir agar view mudah dipakai)
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
});

// Diagnostik upload foto menu (admin saja).
Route::get('/admin/diagnostik-foto', [FotoDiagnosticController::class, 'index'])
    ->middleware(['admin.auth', 'noindex.staf'])
    ->name('admin.foto.diagnostik');
