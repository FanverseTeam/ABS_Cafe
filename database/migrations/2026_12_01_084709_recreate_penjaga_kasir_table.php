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
        if (! Schema::hasTable('penjaga_kasir')) {
            Schema::create('penjaga_kasir', function (Blueprint $table): void {
                $table->id();
                $table->string('name');
                $table->string('bagian', 30)->default('kasir');
                $table->string('phone', 30)->nullable();
                $table->string('status', 20)->default('aktif');
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('penjaga_kasir');
    }
};
