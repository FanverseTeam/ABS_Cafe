<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Menu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogTrashedChecklistTest extends TestCase
{
    use RefreshDatabase;

    public function test_trashed_menus_show_checklist_and_can_be_restored_before_permanent_delete(): void
    {
        $category = Category::factory()->create();
        $trashedMenu = Menu::factory()->create([
            'name' => 'Menu Arsip Test',
            'category_id' => $category->id,
        ]);
        $trashedMenu->delete();

        $trashedPage = $this->actingAsAdmin()->get(route('admin.catalog.index', ['status' => 'trashed']));
        $trashedPage->assertOk();
        $trashedPage->assertSee('Menu Arsip Test');
        $trashedPage->assertSee('Hapus Permanen Terpilih');
        $trashedPage->assertSee('trashed-menu-checkbox');

        $restoreResponse = $this->actingAsAdmin()->post(route('admin.catalog.menu.restore', $trashedMenu->id));
        $restoreResponse->assertSessionHasNoErrors();
        $this->assertNull($trashedMenu->fresh()->deleted_at);
    }

    public function test_checked_trashed_menus_can_be_permanently_hidden_while_preserving_db_row(): void
    {
        $category = Category::factory()->create();

        $menuToHide = Menu::factory()->create([
            'name' => 'Kopi Dihapus Permanen',
            'category_id' => $category->id,
        ]);
        $menuToHide->delete();

        $menuToKeepInArchive = Menu::factory()->create([
            'name' => 'Teh Tetap Di Arsip',
            'category_id' => $category->id,
        ]);
        $menuToKeepInArchive->delete();

        $response = $this->actingAsAdmin()->post(route('admin.catalog.menu.permanent-delete'), [
            'menu_ids' => [$menuToHide->id],
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('admin.catalog.index', ['tab' => 'menu', 'status' => 'trashed']));

        // Data di database tetap ada (hanya ditandai permanently_deleted_at)
        $this->assertDatabaseHas('menu', [
            'id' => $menuToHide->id,
            'name' => 'Kopi Dihapus Permanen',
        ]);
        $this->assertNotNull(Menu::withTrashed()->findOrFail($menuToHide->id)->permanently_deleted_at);

        // Tidak tampil lagi di halaman arsip maupun menu aktif
        $trashedPage = $this->actingAsAdmin()->get(route('admin.catalog.index', ['status' => 'trashed']));
        $trashedPage->assertOk();
        $trashedPage->assertDontSee('Kopi Dihapus Permanen');
        $trashedPage->assertSee('Teh Tetap Di Arsip');
        $this->assertSame(1, $trashedPage->viewData('trashedCount'));

        // Menu yang sudah dihapus permanen tidak bisa di-restore dari UI
        $restoreHidden = $this->actingAsAdmin()->post(route('admin.catalog.menu.restore', $menuToHide->id));
        $restoreHidden->assertNotFound();

        // Menu arsip lain yang tidak dicentang masih bisa di-restore
        $restoreKept = $this->actingAsAdmin()->post(route('admin.catalog.menu.restore', $menuToKeepInArchive->id));
        $restoreKept->assertSessionHasNoErrors();
        $this->assertNull($menuToKeepInArchive->fresh()->deleted_at);
    }

    public function test_permanent_delete_requires_at_least_one_checked_menu(): void
    {
        $response = $this->actingAsAdmin()->post(route('admin.catalog.menu.permanent-delete'), [
            'menu_ids' => [],
        ]);

        $response->assertSessionHasErrors('menu_ids');
    }
}
