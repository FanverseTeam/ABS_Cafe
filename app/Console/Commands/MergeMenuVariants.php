<?php

namespace App\Console\Commands;

use App\Models\Menu;
use App\Services\MenuMergeService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Perintah Artisan untuk mendeteksi, menggabungkan, atau membatalkan penggabungan menu varian Hot/Ice.
 *
 * Mendukung mode simulasi (`--dry-run` bawaan), eksekusi langsung (`--apply`),
 * serta rollback sebagian (`--rollback`) maupun seluruhnya (`--rollback-all`).
 */
#[Signature('menu:merge-variants {--dry-run : Tampilkan rencana tanpa mengubah data} {--apply : Jalankan penggabungan sungguhan} {--rollback= : ID menu induk yang akan dibatalkan} {--rollback-all : Batalkan semua penggabungan}')]
#[Description('Deteksi dan gabungkan menu Hot/Ice menjadi satu menu dengan varian')]
class MergeMenuVariants extends Command
{
    /**
     * Menjalankan analisis, penggabungan varian menu, atau rollback sesuai opsi CLI.
     */
    public function handle(MenuMergeService $merge): int
    {
        // Jalankan mode rollback jika opsi --rollback atau --rollback-all diberikan
        if ($this->option('rollback') || $this->option('rollback-all')) {
            return $this->rollback($merge);
        }

        $analysis = $merge->analyze();

        $this->renderGroups($analysis['groups']);
        $this->renderAmbiguous($analysis['ambiguous']);
        $this->renderCategorySuggestions($analysis['category_suggestions']);

        $this->newLine();
        $this->line('Grup siap digabung: <info>'.count($analysis['groups']).'</info>');
        $this->line('Kasus dilewati/meragukan: <comment>'.count($analysis['ambiguous']).'</comment>');

        // Berhenti di mode dry-run bila --apply tidak disertakan
        if (! $this->option('apply')) {
            $this->newLine();
            $this->comment('Mode dry-run. Tidak ada data yang diubah. Jalankan dengan --apply setelah menyetujui laporan ini.');

            return self::SUCCESS;
        }

        if ($analysis['groups'] === []) {
            $this->info('Tidak ada grup yang perlu digabung.');

            return self::SUCCESS;
        }

        $merged = $merge->mergeAllDetected();

        foreach ($merged as $menu) {
            $this->line("Digabung: <info>{$menu->name}</info> (#{$menu->id})");
        }

        $this->info('Selesai. '.count($merged).' grup menu berhasil digabung.');

        return self::SUCCESS;
    }

    /**
     * Menampilkan tabel rencana penggabungan grup menu yang lolos aturan.
     *
     * @param  array<int, array<string, mixed>>  $groups
     */
    private function renderGroups(array $groups): void
    {
        $this->info('Rencana penggabungan');
        $this->newLine();

        if ($groups === []) {
            $this->line('Tidak ada pasangan yang memenuhi aturan ketat.');

            return;
        }

        $this->table(
            ['Kategori', 'Nama Baru', 'Varian', 'Menu Lama (harga)'],
            array_map(fn (array $group) => [
                $group['category_name'],
                $group['display_name'],
                implode(', ', $group['variant_labels']),
                collect($group['menus'])
                    ->map(fn (array $menu) => $menu['name'].' (Rp '.number_format($menu['price'], 0, ',', '.').')')
                    ->implode(PHP_EOL),
            ], $groups)
        );
    }

    /**
     * Menampilkan daftar pasangan menu yang ambigu sehingga dilewati dari penggabungan otomatis.
     *
     * @param  array<int, array<string, mixed>>  $ambiguous
     */
    private function renderAmbiguous(array $ambiguous): void
    {
        if ($ambiguous === []) {
            return;
        }

        $this->newLine();
        $this->warn('Kasus meragukan (tidak digabung)');

        $this->table(
            ['Kategori', 'Nama Dasar', 'Alasan', 'Menu'],
            array_map(fn (array $row) => [
                $row['category_name'],
                $row['base'],
                $row['reason'],
                collect($row['menus'])->pluck('name')->implode(', '),
            ], $ambiguous)
        );
    }

    /**
     * Menampilkan saran penyatuan nama kategori yang mirip untuk ditinjau manual.
     *
     * @param  array<int, array<string, mixed>>  $suggestions
     */
    private function renderCategorySuggestions(array $suggestions): void
    {
        if ($suggestions === []) {
            return;
        }

        $this->newLine();
        $this->comment('Saran penyatuan kategori (perlu konfirmasi manual, tidak diubah otomatis)');

        $this->table(
            ['Kategori Saat Ini', 'Nama Kategori yang Disarankan'],
            array_map(fn (array $row) => [
                implode(', ', $row['categories']),
                $row['suggested_name'],
            ], $suggestions)
        );
    }

    /**
     * Memulihkan menu-menu lama dari satu menu induk atau seluruh hasil penggabungan.
     */
    private function rollback(MenuMergeService $merge): int
    {
        // Ambil seluruh menu induk yang memiliki anak gabungan, atau hanya satu ID tertentu
        $parents = $this->option('rollback-all')
            ? Menu::withTrashed()
                ->whereIn('id', Menu::withTrashed()->whereNotNull('merged_into_menu_id')->pluck('merged_into_menu_id'))
                ->get()
            : Menu::withTrashed()->whereKey((int) $this->option('rollback'))->get();

        if ($parents->isEmpty()) {
            $this->warn('Menu induk tidak ditemukan atau tidak memiliki riwayat penggabungan.');

            return self::SUCCESS;
        }

        $restored = 0;

        foreach ($parents as $parent) {
            $count = $merge->rollback($parent);
            $restored += $count;
            $this->line("Rollback <info>{$parent->name}</info>: {$count} menu lama dipulihkan.");
        }

        $this->info("Rollback selesai. {$restored} menu lama dipulihkan.");

        return self::SUCCESS;
    }
}
