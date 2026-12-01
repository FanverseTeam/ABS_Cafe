<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('menu')) {
            return;
        }

        $officialNames = [
            // Coffee Base (12)
            'Espresso (Hot)',
            'Americano (Ice)',
            'Long Black (Ice)',
            'Vietnam Drip (Ice)',
            'Vietnam Drip (Hot)',
            'Cappucino (Ice)',
            'Cappucino (Hot)',
            'Brown Sugar Coffe Latte (Ice)',
            'Avocado Latte (Ice)',
            'Caramel Latte (Ice)',
            'Tiramisu Latte (Ice)',
            'Vanilla Latte (Ice)',
            // Speciality Drinks (10)
            'Milo Ice Blend',
            'Milo Caramel Coffe',
            'Spanish Latte (Ice)',
            'Spanish Latte (Hot)',
            'Sea Salt Spanish Latte (Ice)',
            'Oreo Spanish Latte (Ice)',
            'Coffee Milk (Ice)',
            'Choco Matcha (Ice)',
            'Matcha Coffee (Ice)',
            'Salted Brown Sugar Coffee (Ice)',
            // Signature (Hot Only) (10)
            'Kopi Tubruk',
            'Kopi Tubruk Susu',
            'Kopi Arab',
            'Kopi Arab Susu',
            'Kopi Jahe',
            'Kopi Susu Jahe',
            'Susu Rempah ABS',
            'Teh Adeni',
            'Jahe Merah',
            'Jahe Merah Susu',
            // Basic Milk (11)
            'Milo Dino (Ice)',
            'Matcha Milk (Ice)',
            'Matcha Milk (Hot)',
            'Chocho Milk (Ice)',
            'Chocho Milk (Hot)',
            'Red Velvet Milk (Ice)',
            'Red Velvet Milk (Hot)',
            'Oreo Milk (Ice)',
            'Avocado Milk (Ice)',
            'Avocado Milk (Hot)',
            'Strawberry Milk (Ice)',
            // Jus Series (4)
            'Jus Melon',
            'Jus Semangka',
            'Jeruk Peras',
            'Jus Lemon',
            // Basic Tea (10)
            'Original Tea (Ice)',
            'Original Tea (Hot)',
            'Teh Tarik (Ice)',
            'Teh Tarik (Hot)',
            'Brown Sugar Milk Tea (Ice)',
            'Brown Sugar Milk Tea (Hot)',
            'Leci Tea (Ice)',
            'Strawberry Tea (Ice)',
            'Lemon Tea (Ice)',
            'Thai Tea (Ice)',
            // Basic Squash (4)
            'Soda Gembira',
            'Lemon Squash',
            'Leci Squash',
            'Strawberry Squash',
            // Cream Series (6)
            'Oreo Berry Cream',
            'Matcha Cream',
            'Spanish Latte Cream',
            'Chocho Cream',
            'Red Velvet Cream',
            'Avocado Cream',
            // Regal Series (4)
            'Caramel Regal',
            'Vanilla Regal',
            'Brown Sugar Regal',
            'Spanish Regal Latte',
            // Snacks (33)
            'Bakso Goreng',
            'Cireng',
            'Churros',
            'Donat Kentang',
            'Dimsum',
            'Dimsum Mentai',
            'Dimsum Goreng',
            'Enoki Krispy',
            'Gyoza',
            'Kentang',
            'Kentang Balado',
            'Kebab',
            'Kroket',
            'Lumpia Roll',
            'Mix Platter',
            'Mendoan',
            'Maryam Original',
            'Maryam Coklat Keju',
            'Maryam Madu',
            'Nugget',
            'Omlet',
            'Onion Rings',
            'Pisang Goreng Wijen',
            'Pisang Goreng Madu',
            'Pisang Goreng Coklat Keju',
            'Risol Mayo',
            'Risol Sayur',
            'Roti Bakar Coklat Keju',
            'Samboza',
            'Sosis',
            'Tahu Cabe Garam',
            'Tahu Petis',
            'Tahu Cocol',
            // Main Course (15)
            'Nasi Goreng ABS',
            'Nasi Ayam Sambal Bawang',
            'Nasi Ayam Teriyaki',
            'Nasi Ayam Lada Hitam',
            'Nasi Ayam Mentega',
            'Nasi Ayam Pedas Manis',
            'Nasi Ayam Saos Bangkok',
            'Nasi Udang Saos Bangkok',
            'Nasi Gila',
            'Nasi Telur Sambal Bawang',
            'Nasi Penyetan',
            'Mie Goreng ABS',
            'Mie Kuah ABS',
            'Beef Steak',
            'Chicken Steak',
            // Speciality Food (4)
            'Nasi Ayam Katsu',
            'Nasi Goreng ABS Spesial',
            'Mie Goreng ABS Spesial',
            'Mie Kuah ABS Spesial',
            // Others (5)
            'Mie Goreng',
            'Mie Kuah Soto',
            'Mie Kuah Ayam Bawang',
            'Nasi',
            'Telur',
            // Signature (Nasi Arab) (4)
            'Nasi Briyani',
            'Nasi Kabuli',
            'Nasi Khabsah',
            'Nasi Mandhi',
        ];

        $keepIds = DB::table('menu')
            ->whereIn('name', $officialNames)
            ->selectRaw('MIN(id) as keep_id')
            ->groupBy('name')
            ->pluck('keep_id')
            ->all();

        $deleteQuery = DB::table('menu');

        if ($keepIds !== []) {
            $deleteQuery->whereNotIn('id', $keepIds);
        }

        $deleteIds = $deleteQuery->pluck('id')->all();

        if ($deleteIds === []) {
            return;
        }

        if (Schema::hasTable('pesanan_item') && Schema::hasColumn('pesanan_item', 'menu_id')) {
            DB::table('pesanan_item')->whereIn('menu_id', $deleteIds)->update(['menu_id' => null]);
        }

        if (Schema::hasTable('promo') && Schema::hasColumn('promo', 'target_menu_id')) {
            DB::table('promo')->whereIn('target_menu_id', $deleteIds)->update(['target_menu_id' => null]);
        }

        if (Schema::hasTable('favorit') && Schema::hasColumn('favorit', 'menu_id')) {
            DB::table('favorit')->whereIn('menu_id', $deleteIds)->delete();
        }

        if (Schema::hasColumn('menu', 'merged_into_menu_id')) {
            DB::table('menu')->whereIn('merged_into_menu_id', $deleteIds)->update(['merged_into_menu_id' => null]);
        }

        DB::table('menu')->whereIn('id', $deleteIds)->delete();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Deleted non-catalog menus are not automatically restored.
    }
};
