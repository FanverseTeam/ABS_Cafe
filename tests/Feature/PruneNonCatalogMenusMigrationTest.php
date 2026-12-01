<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Menu;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PruneNonCatalogMenusMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_prune_non_catalog_menus_keeps_official_menus_and_removes_extra_rows(): void
    {
        $category = Category::factory()->create();

        $officialFirst = Menu::factory()->for($category)->create(['name' => 'Espresso (Hot)']);
        $officialDuplicate = Menu::factory()->for($category)->create(['name' => 'Espresso (Hot)']);
        $anotherOfficial = Menu::factory()->for($category)->create(['name' => 'Nasi Mandhi']);
        $nonCatalogMenu = Menu::factory()->for($category)->create(['name' => 'Jas Jus']);

        $order = Order::factory()->create();

        DB::table('pesanan_item')->insert([
            'order_id' => $order->id,
            'menu_id' => $nonCatalogMenu->id,
            'name' => $nonCatalogMenu->name,
            'price' => 20000,
            'quantity' => 1,
            'subtotal' => 20000,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $migration = require database_path('migrations/2026_12_01_203138_prune_non_catalog_menus.php');
        $migration->up();

        $this->assertDatabaseHas('menu', ['id' => $officialFirst->id]);
        $this->assertDatabaseHas('menu', ['id' => $anotherOfficial->id]);
        $this->assertDatabaseMissing('menu', ['id' => $officialDuplicate->id]);
        $this->assertDatabaseMissing('menu', ['id' => $nonCatalogMenu->id]);
        $this->assertDatabaseHas('pesanan_item', [
            'order_id' => $order->id,
            'menu_id' => null,
            'name' => 'Jas Jus',
        ]);
    }
}
