<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::disableForeignKeyConstraints();

        Schema::dropIfExists('pengguna_izin');
        Schema::dropIfExists('pengguna_peran');
        Schema::dropIfExists('peran_izin');
        Schema::dropIfExists('izin');
        Schema::dropIfExists('peran');
        Schema::dropIfExists('menu_variants');

        Schema::enableForeignKeyConstraints();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Tabel-tabel ini tidak digunakan oleh aplikasi (digantikan oleh kolom role di pengguna dan varian di menu).
    }
};
