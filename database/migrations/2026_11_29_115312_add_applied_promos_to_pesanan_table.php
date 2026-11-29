<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('pesanan') && ! Schema::hasColumn('pesanan', 'applied_promos')) {
            Schema::table('pesanan', function (Blueprint $table) {
                $table->json('applied_promos')->nullable()->after('promo_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('pesanan') && Schema::hasColumn('pesanan', 'applied_promos')) {
            Schema::table('pesanan', function (Blueprint $table) {
                $table->dropColumn('applied_promos');
            });
        }
    }
};
