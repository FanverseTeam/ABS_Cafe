<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Support\PublicStorage;

/**
 * Halaman diagnostik upload foto menu (khusus admin).
 * Buka: /admin/diagnostik-foto
 */
class FotoDiagnosticController extends Controller
{
    public function index()
    {
        $dir = PublicStorage::path('menus');
        $log = storage_path('logs/laravel.log');
        $logTail = '';
        if (is_file($log) && is_readable($log)) {
            $lines = @file($log, FILE_IGNORE_NEW_LINES) ?: [];
            $errors = array_values(array_filter($lines, fn ($l) => str_contains($l, 'ERROR') || str_contains($l, 'foto') || str_contains($l, 'ImageOptimizer')));
            $logTail = implode("\n", array_map(fn ($l) => mb_substr($l, 0, 300), array_slice($errors, -15)));
        }

        $rows = [
            'PHP versi' => PHP_VERSION,
            'file_uploads' => ini_get('file_uploads') ? 'aktif' : 'MATI (upload dinonaktifkan!)',
            'upload_max_filesize' => ini_get('upload_max_filesize'),
            'post_max_size' => ini_get('post_max_size'),
            'memory_limit' => ini_get('memory_limit'),
            'upload_tmp_dir' => ini_get('upload_tmp_dir') ?: '(default) '.sys_get_temp_dir(),
            'Folder tmp bisa ditulis' => is_writable(ini_get('upload_tmp_dir') ?: sys_get_temp_dir()) ? 'ya' : 'TIDAK',
            'Ekstensi GD' => extension_loaded('gd') ? 'ada' : 'tidak ada (foto disimpan apa adanya, tetap jalan)',
            'Ekstensi fileinfo' => extension_loaded('fileinfo') ? 'ada' : 'TIDAK ADA',
            'Folder storage/app/public/menus' => is_dir($dir) ? 'ada' : 'belum ada (dibuat otomatis saat upload)',
            'Folder menus bisa ditulis' => is_dir($dir) ? (is_writable($dir) ? 'ya' : 'TIDAK - ubah izin folder jadi 775/755') : (is_writable(dirname($dir)) ? 'ya (induk bisa ditulis)' : 'TIDAK'),
            'Jumlah file foto di folder' => is_dir($dir) ? count(glob($dir.'/*') ?: []) : 0,
            'Symlink public/storage' => is_link(public_path('storage')) ? 'ada' : (is_dir(public_path('storage')) ? 'folder biasa' : 'tidak ada (aman, ada route cadangan)'),
            'Menu aktif' => Menu::count(),
            'Menu tanpa foto di database' => Menu::whereNull('image')->orWhere('image', '')->count(),
        ];

        $menus = Menu::orderByDesc('id')->limit(10)->get()->map(function ($m) {
            $raw = $m->getRawOriginal('image');
            $path = Menu::extractStoragePath($raw);

            return [
                'id' => $m->id,
                'nama' => $m->name,
                'image_di_db' => $raw ?: '(KOSONG)',
                'file_ada' => $path ? (PublicStorage::exists($path) ? 'ya' : 'TIDAK') : '-',
            ];
        });

        return response()->view('admin.diagnostik-foto', compact('rows', 'menus', 'logTail'));
    }
}
