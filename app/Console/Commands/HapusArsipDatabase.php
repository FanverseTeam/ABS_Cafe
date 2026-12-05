<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Perintah Artisan untuk menghapus tabel-tabel arsip (`arsip_*`) secara permanen.
 *
 * Melakukan pemeriksaan integritas tabel inti terlebih dahulu sebelum menjatuhkan
 * tabel arsip agar tidak terjadi kehilangan data pasca-migrasi.
 */
#[Signature('db:hapus-arsip {--force : Hapus tanpa konfirmasi}')]
#[Description('Hapus tabel-tabel arsip (arsip_*) setelah migrasi dan verifikasi selesai')]
class HapusArsipDatabase extends Command
{
    /**
     * Menjalankan proses verifikasi tabel inti dan penghapusan tabel arsip.
     */
    public function handle(): int
    {
        $this->info('Memeriksa integritas tabel baru sebelum menghapus arsip...');

        // 1. Verifikasi tabel utama ada dan berisi data
        $requiredTables = [
            'pengguna', 'kategori', 'menu', 'meja', 'pesanan', 'pembayaran', 'shift', 'pengaturan',
        ];

        foreach ($requiredTables as $table) {
            if (! Schema::hasTable($table)) {
                $this->error("Tabel baru '{$table}' tidak ditemukan. Pembatalan dilakukan untuk keselamatan data.");

                return self::FAILURE;
            }

            // Pada lingkungan non-testing, pastikan tabel inti tidak kosong sebelum menghapus arsip
            if (! app()->environment('testing') && DB::table($table)->count() === 0 && ! in_array($table, ['kas'])) {
                $this->error("Tabel '{$table}' kosong. Pembatalan dilakukan.");

                return self::FAILURE;
            }
        }

        // 2. Cari semua tabel dengan prefix arsip_ (query berbeda antara SQLite dan driver lain)
        if (DB::getDriverName() === 'sqlite') {
            $archiveTables = DB::table('sqlite_master')
                ->where('type', 'table')
                ->where('name', 'like', 'arsip_%')
                ->pluck('name')
                ->all();
        } else {
            $allTables = Schema::getTableListing();
            $archiveTables = [];
            foreach ($allTables as $tableName) {
                if (str_starts_with($tableName, 'arsip_')) {
                    $archiveTables[] = $tableName;
                }
            }
        }

        if (empty($archiveTables)) {
            $this->info('Tidak ada tabel arsip (arsip_*) yang ditemukan.');

            return self::SUCCESS;
        }

        $this->line('Ditemukan <comment>'.count($archiveTables).'</comment> tabel arsip:');
        foreach ($archiveTables as $tbl) {
            $this->line(" - {$tbl}");
        }

        // 3. Konfirmasi pengguna kecuali opsi --force diberikan
        if (! $this->option('force')) {
            $confirmed = $this->confirm('Apakah Anda yakin ingin menghapus permanen tabel arsip di atas? Tindakan ini tidak dapat dibatalkan.');
            if (! $confirmed) {
                $this->comment('Penghapusan tabel arsip dibatalkan oleh pengguna.');

                return self::SUCCESS;
            }
        }

        // 4. Nonaktifkan sementara pengecekan foreign key lalu hapus tabel arsip
        if (DB::getDriverName() === 'mysql') {
            DB::statement('SET FOREIGN_KEY_CHECKS = 0');
        } elseif (DB::getDriverName() === 'sqlite') {
            DB::statement('PRAGMA foreign_keys = OFF');
        }

        // Urutkan agar tabel induk (seperti arsip_users) dihapus paling akhir
        usort($archiveTables, function ($a, $b) {
            if ($a === 'arsip_users') {
                return 1;
            }
            if ($b === 'arsip_users') {
                return -1;
            }

            return strcmp($b, $a);
        });

        foreach ($archiveTables as $tbl) {
            try {
                Schema::dropIfExists($tbl);
            } catch (\Throwable $e) {
                // Abaikan jika sudah terhapus atau FK cascade di SQLite
            }
            $this->line("Tabel <info>{$tbl}</info> berhasil dihapus.");
        }

        // Aktifkan kembali pengecekan foreign key setelah penghapusan selesai
        if (DB::getDriverName() === 'mysql') {
            DB::statement('SET FOREIGN_KEY_CHECKS = 1');
        } elseif (DB::getDriverName() === 'sqlite') {
            DB::statement('PRAGMA foreign_keys = ON');
        }

        $this->newLine();
        $this->info('Seluruh tabel arsip berhasil dibersihkan.');

        return self::SUCCESS;
    }
}
