<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::disableForeignKeyConstraints();

        // Lepas foreign key pada tabel pesanan jika merujuk ke tabel shift
        if (Schema::hasTable('pesanan')) {
            try {
                Schema::table('pesanan', function (Blueprint $table) {
                    $table->dropForeign(['cash_shift_id']);
                });
            } catch (Throwable) {
                // Abaikan jika foreign key sudah tidak ada
            }
        }

        // Hapus tabel-tabel yang fiturnya sudah tidak digunakan
        Schema::dropIfExists('kas');
        Schema::dropIfExists('penjaga_kasir');
        Schema::dropIfExists('shift');

        Schema::enableForeignKeyConstraints();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Fitur telah dihapus permanen sesuai permintaan
    }
};
