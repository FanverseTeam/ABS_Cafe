<?php

namespace Tests\Feature\Integration;

use App\Models\Menu;
use App\Models\Order;
use App\Models\Table;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PosShiftFlowTest extends TestCase
{
    use RefreshDatabase;

    private function cart(Menu $menu, int $qty = 1): string
    {
        return json_encode([['menu_id' => $menu->id, 'quantity' => $qty]]);
    }

    public function test_cash_sale_flow_works_end_to_end(): void
    {
        $kasir = User::factory()->kasir()->create();
        $this->actingAs($kasir);

        $menu = Menu::factory()->create(['price' => 20000, 'sold_count' => 0]);

        $this->post('/kasir/pos/store', [
            'order_type' => 'take_away',
            'customer_name' => 'Budi',
            'cart' => $this->cart($menu),
            'action' => 'pay',
            'payment_method' => 'tunai',
            'cash_received' => 50000,
        ])->assertRedirect();

        $order = Order::where('customer_name', 'Budi')->latest('id')->firstOrFail();
        $this->assertSame('lunas', $order->payment_status);
        $this->assertSame(20000.0, (float) $order->total);
        $this->assertDatabaseHas('pembayaran', ['order_id' => $order->id, 'method' => 'tunai', 'amount' => 20000]);

        $menu->refresh();
        $this->assertSame(1, $menu->sold_count);

        $this->post("/kasir/pesanan/{$order->id}/status", ['status' => 'siap'])->assertRedirect();
        $this->post("/kasir/pesanan/{$order->id}/status", ['status' => 'selesai'])->assertRedirect();
        $this->assertSame('selesai', $order->fresh()->order_status);
    }

    public function test_dine_in_order_pays_and_releases_table_end_to_end(): void
    {
        $kasir = User::factory()->kasir()->create();
        $this->actingAs($kasir);

        $menu = Menu::factory()->create(['price' => 15000, 'sold_count' => 0]);
        Table::factory()->create(['number' => 5, 'status' => 'tersedia']);

        $this->post('/kasir/pos/store', [
            'order_type' => 'dine_in',
            'customer_name' => 'Siti',
            'table_number' => 5,
            'cart' => $this->cart($menu),
            'action' => 'save',
        ])->assertRedirect();

        $order = Order::latest('id')->firstOrFail();
        $this->assertSame('menunggu_pembayaran', $order->payment_status);
        $this->assertSame('terpakai', Table::where('number', 5)->firstOrFail()->status);

        $this->post("/kasir/pesanan/{$order->id}/status", ['status' => 'siap'])->assertRedirect();
        $this->assertSame('siap', $order->fresh()->order_status);

        $this->post("/kasir/pembayaran/{$order->id}/bayar", [
            'method' => 'qris',
            'reference' => 'REF-1',
        ])->assertRedirect(route('kasir.payments.receipt', $order));

        $this->assertSame('lunas', $order->fresh()->payment_status);
        $this->assertSame('tersedia', Table::where('number', 5)->firstOrFail()->status);
        $this->assertSame(1, $menu->fresh()->sold_count);
    }
}
