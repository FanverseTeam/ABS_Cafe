<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Menu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogVariantPriceTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_and_edit_pages_display_variant_price_builder(): void
    {
        $category = Category::factory()->create();
        $menu = Menu::factory()->create(['category_id' => $category->id]);

        $createPage = $this->actingAsAdmin()->get(route('admin.catalog.menu.create'));
        $createPage->assertOk();
        $createPage->assertSee('Daftar Varian &amp; Harga Khusus', false);

        $editPage = $this->actingAsAdmin()->get(route('admin.catalog.menu.edit', $menu->id));
        $editPage->assertOk();
        $editPage->assertSee('Daftar Varian &amp; Harga Khusus', false);
    }

    public function test_store_menu_with_multiple_variants_saves_price_per_variant(): void
    {
        $category = Category::factory()->create();

        $response = $this->actingAsAdmin()->post(route('admin.catalog.menu.store'), [
            'name' => 'Milo Ice Blend',
            'category_id' => $category->id,
            'price' => 17000,
            'variant_items' => [
                ['label' => 'Hot', 'price' => 17000],
                ['label' => 'Ice', 'price' => 18000],
            ],
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('admin.catalog.index'));

        $hotMenu = Menu::where('variant_group', 'Milo Ice Blend')->where('variant_label', 'Hot')->firstOrFail();
        $iceMenu = Menu::where('variant_group', 'Milo Ice Blend')->where('variant_label', 'Ice')->firstOrFail();

        $this->assertSame('Milo Ice Blend (Hot)', $hotMenu->name);
        $this->assertSame(17000.0, (float) $hotMenu->price);
        $this->assertSame('Milo Ice Blend (Ice)', $iceMenu->name);
        $this->assertSame(18000.0, (float) $iceMenu->price);
        $this->assertSame('Rp 17.000 - Rp 18.000', $hotMenu->priceRangeLabel());
    }

    public function test_store_menu_with_single_variant_displays_single_price(): void
    {
        $category = Category::factory()->create();

        $response = $this->actingAsAdmin()->post(route('admin.catalog.menu.store'), [
            'name' => 'Matcha Latte',
            'category_id' => $category->id,
            'price' => 20000,
            'variant_items' => [
                ['label' => 'Hot', 'price' => 19000],
            ],
        ]);

        $response->assertSessionHasNoErrors();

        $menu = Menu::where('variant_group', 'Matcha Latte')->firstOrFail();
        $this->assertSame(19000.0, (float) $menu->price);
        $this->assertSame('Rp 19.000', $menu->priceRangeLabel());
    }

    public function test_update_menu_can_edit_existing_variant_price_and_add_new_variant(): void
    {
        $category = Category::factory()->create();
        $hotMenu = Menu::factory()->create([
            'name' => 'Kopi Susu (Hot)',
            'variant_group' => 'Kopi Susu',
            'variant_label' => 'Hot',
            'category_id' => $category->id,
            'price' => 15000,
        ]);

        $response = $this->actingAsAdmin()->post(route('admin.catalog.menu.update', $hotMenu->id), [
            'name' => 'Kopi Susu (Hot)',
            'category_id' => $category->id,
            'price' => 16000,
            'variant_group' => 'Kopi Susu',
            'variant_items' => [
                ['id' => $hotMenu->id, 'label' => 'Hot', 'price' => 16000],
                ['label' => 'Ice', 'price' => 18000],
                ['label' => 'Large', 'price' => 22000],
            ],
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('admin.catalog.index'));

        $hotMenu->refresh();
        $this->assertSame(16000.0, (float) $hotMenu->price);

        $iceMenu = Menu::where('variant_group', 'Kopi Susu')->where('variant_label', 'Ice')->firstOrFail();
        $largeMenu = Menu::where('variant_group', 'Kopi Susu')->where('variant_label', 'Large')->firstOrFail();

        $this->assertSame(18000.0, (float) $iceMenu->price);
        $this->assertSame(22000.0, (float) $largeMenu->price);
        $this->assertSame('Rp 16.000 - Rp 22.000', $hotMenu->priceRangeLabel());
    }

    public function test_admin_catalog_displays_single_grouped_card_for_multi_variant_menu(): void
    {
        $category = Category::factory()->create();

        $hot = Menu::factory()->create([
            'name' => 'Sari sari mardian (Hot)',
            'variant_group' => 'Sari sari mardian',
            'variant_label' => 'Hot',
            'category_id' => $category->id,
            'price' => 20000,
        ]);
        $ice = Menu::factory()->create([
            'name' => 'Sari sari mardian (Ice)',
            'variant_group' => 'Sari sari mardian',
            'variant_label' => 'Ice',
            'category_id' => $category->id,
            'price' => 21000,
        ]);

        $indexPage = $this->actingAsAdmin()->get(route('admin.catalog.index'));
        $indexPage->assertOk();
        $this->assertSame(1, $indexPage->viewData('menus')->total());
        $indexPage->assertSee('<h3 class="font-serif font-bold text-base text-cafe-dark leading-snug">Sari sari mardian</h3>', false);
        $indexPage->assertDontSee('Sari sari mardian (Ice)');
        $indexPage->assertSee('Rp 20.000 - Rp 21.000');
        $indexPage->assertSee('Varian: Hot');
        $indexPage->assertSee('Varian: Ice');

        $this->actingAsAdmin()->post(route('admin.catalog.menu.toggle.available', $hot->id));
        $this->assertFalse((bool) $hot->fresh()->is_available);
        $this->assertFalse((bool) $ice->fresh()->is_available);

        $this->actingAsAdmin()->delete(route('admin.catalog.menu.destroy', $hot->id));
        $this->assertSoftDeleted('menu', ['id' => $hot->id]);
        $this->assertSoftDeleted('menu', ['id' => $ice->id]);
    }

    public function test_base_price_is_optional_and_ignored_when_variants_are_submitted(): void
    {
        $category = Category::factory()->create();

        $storeResponse = $this->actingAsAdmin()->post(route('admin.catalog.menu.store'), [
            'name' => 'Aren Latte',
            'category_id' => $category->id,
            'variant_items' => [
                ['label' => 'Hot', 'price' => 18000],
                ['label' => 'Ice', 'price' => 20000],
            ],
        ]);

        $storeResponse->assertSessionHasNoErrors();
        $storeResponse->assertRedirect(route('admin.catalog.index'));

        $hot = Menu::where('variant_group', 'Aren Latte')->where('variant_label', 'Hot')->firstOrFail();
        $ice = Menu::where('variant_group', 'Aren Latte')->where('variant_label', 'Ice')->firstOrFail();
        $this->assertSame(18000.0, (float) $hot->price);
        $this->assertSame(20000.0, (float) $ice->price);

        // Even if stale base price is sent in payload, variant prices take precedence
        $updateResponse = $this->actingAsAdmin()->post(route('admin.catalog.menu.update', $hot->id), [
            'name' => 'Aren Latte',
            'category_id' => $category->id,
            'price' => 99999,
            'variant_items' => [
                ['id' => $hot->id, 'label' => 'Hot', 'price' => 19000],
                ['id' => $ice->id, 'label' => 'Ice', 'price' => 21000],
            ],
        ]);

        $updateResponse->assertSessionHasNoErrors();
        $this->assertSame(19000.0, (float) $hot->fresh()->price);
        $this->assertSame(21000.0, (float) $ice->fresh()->price);
    }
}
