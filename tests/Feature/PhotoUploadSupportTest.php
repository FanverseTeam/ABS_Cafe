<?php

namespace Tests\Feature;

use App\Models\CafeSetting;
use App\Models\Category;
use App\Models\Menu;
use App\Models\Promo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PhotoUploadSupportTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_menu_upload_supports_jpeg_and_other_photo_types(): void
    {
        Storage::fake('public');
        $category = Category::factory()->create();

        // 1. Upload .jpeg pada Create Menu
        $jpegFile = UploadedFile::fake()->image('coffee_latte.jpeg', 400, 400);

        $response = $this->actingAsAdmin()->post(route('admin.catalog.menu.store'), [
            'name' => 'Caramel Macchiato',
            'category_id' => $category->id,
            'price' => 28000,
            'image_file' => $jpegFile,
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('admin.catalog.index'));

        $menu = Menu::where('name', 'Caramel Macchiato')->firstOrFail();
        $this->assertNotNull($menu->image);
        $this->assertMatchesRegularExpression('/\.(jpg|jpeg)$/', $menu->image);

        // 2. Upload .jpg pada Update Menu
        $jpgFile = UploadedFile::fake()->image('coffee_new.jpg', 400, 400);

        $updateResponse = $this->actingAsAdmin()->post(route('admin.catalog.menu.update', $menu->id), [
            'name' => 'Caramel Macchiato Deluxe',
            'category_id' => $category->id,
            'price' => 30000,
            'image_file' => $jpgFile,
        ]);

        $updateResponse->assertSessionHasNoErrors();
        $updateResponse->assertRedirect();

        $menu->refresh();
        $this->assertStringEndsWith('.jpg', $menu->image);
    }

    public function test_admin_voucher_banner_upload_supports_jpeg(): void
    {
        $file = UploadedFile::fake()->image('promo_banner.jpeg', 800, 400);

        $response = $this->actingAsAdmin()->post(route('admin.vouchers.store'), [
            'title' => 'Promo Diskon Kopi JPEG',
            'code' => 'KOPIJPEG',
            'description' => 'Promo khusus pencinta kopi',
            'type' => 'persen',
            'value' => 20,
            'applies_to' => 'semua',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(7)->toDateString(),
            'banner' => $file,
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('admin.vouchers.index'));

        $promo = Promo::where('code', 'KOPIJPEG')->firstOrFail();
        $this->assertNotNull($promo->banner);
        $this->assertStringContainsString('promo_', $promo->banner);
        $this->assertStringEndsWith('.jpeg', $promo->banner);

        // Bersihkan berkas fisik yang dibuat di public/images/promos
        $createdFile = public_path(ltrim($promo->banner, '/'));
        if (File::exists($createdFile)) {
            File::delete($createdFile);
        }
    }

    public function test_owner_promo_banner_upload_supports_jpeg(): void
    {
        $file = UploadedFile::fake()->image('owner_banner.jpeg', 800, 400);

        $response = $this->actingAsOwner()->post(route('owner.promos.store'), [
            'title' => 'Owner Diskon Kopi JPEG',
            'code' => 'OWNERJPEG',
            'description' => 'Promo dari owner',
            'type' => 'persen',
            'value' => 15,
            'applies_to' => 'semua',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(5)->toDateString(),
            'banner' => $file,
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('owner.promos.index'));

        $promo = Promo::where('code', 'OWNERJPEG')->firstOrFail();
        $this->assertNotNull($promo->banner);
        $this->assertStringEndsWith('.jpeg', $promo->banner);

        $createdFile = public_path(ltrim($promo->banner, '/'));
        if (File::exists($createdFile)) {
            File::delete($createdFile);
        }
    }

    public function test_website_logo_upload_supports_jpeg(): void
    {
        $logoFile = UploadedFile::fake()->image('abs_logo.jpeg', 300, 300);

        $response = $this->actingAsAdmin()->post(route('admin.website.profile'), [
            'cafe_name' => 'ABS Cafe Test',
            'cafe_tagline' => 'Accessories & Coffee',
            'cafe_address' => 'Jl. Test No. 123',
            'cafe_phone' => '089620102010',
            'cafe_email' => 'halo@abscafe.com',
            'cafe_logo' => $logoFile,
        ]);

        $response->assertSessionHasNoErrors();

        $savedLogo = CafeSetting::get('cafe_logo');
        $this->assertNotNull($savedLogo);
        $this->assertStringEndsWith('.jpeg', $savedLogo);

        $savedFilePath = public_path(ltrim($savedLogo, '/'));
        if (File::exists($savedFilePath)) {
            File::delete($savedFilePath);
        }
    }

    public function test_admin_settings_logo_upload_supports_jpeg(): void
    {
        if (! config('features.legacy_admin')) {
            $this->markTestSkipped('Legacy admin settings routes are disabled.');
        }

        $logoFile = UploadedFile::fake()->image('abs_logo_setting.jpeg', 300, 300);

        $response = $this->actingAsAdmin()->post(route('admin.settings.profile'), [
            'cafe_name' => 'ABS Cafe Settings Test',
            'cafe_tagline' => 'Good Coffee',
            'cafe_address' => 'Jl. Test No. 456',
            'cafe_phone' => '089620102010',
            'cafe_email' => 'settings@abscafe.com',
            'cafe_logo' => $logoFile,
        ]);

        $response->assertSessionHasNoErrors();

        $savedLogo = CafeSetting::get('cafe_logo');
        $this->assertNotNull($savedLogo);
        $this->assertStringEndsWith('.jpeg', $savedLogo);

        $savedFilePath = public_path(ltrim($savedLogo, '/'));
        if (File::exists($savedFilePath)) {
            File::delete($savedFilePath);
        }
    }

    public function test_landing_page_photo_slot_and_gallery_supports_jpeg(): void
    {
        // 1. Slot Landing Page (Hero)
        $heroFile = UploadedFile::fake()->image('hero_bg.jpeg', 1200, 800);

        $slotResponse = $this->actingAsAdmin()->post(route('admin.website.landing.photo'), [
            'slot' => 'hero',
            'photo' => $heroFile,
        ]);

        $slotResponse->assertSessionHasNoErrors();
        $slotResponse->assertRedirect();

        $expectedSlotFile = public_path('images/pelanggan/hero.jpeg');
        $this->assertTrue(File::exists($expectedSlotFile));
        File::delete($expectedSlotFile);

        // 2. Galeri Tambah Foto
        $galleryFile = UploadedFile::fake()->image('galeri_1.jpeg', 800, 1000);

        $galResponse = $this->actingAsAdmin()->post(route('admin.website.landing.gallery.add'), [
            'title' => 'Suasana Hangat Kafe',
            'photo' => $galleryFile,
        ]);

        $galResponse->assertSessionHasNoErrors();
        $galResponse->assertRedirect();

        $galleryData = json_decode(CafeSetting::get('landing_gallery', '[]'), true);
        $this->assertNotEmpty($galleryData);
        $lastItem = end($galleryData);
        $this->assertSame('Suasana Hangat Kafe', $lastItem['title']);
        $this->assertStringEndsWith('.jpeg', $lastItem['image']);

        $uploadedGalleryPath = public_path(ltrim($lastItem['image'], '/'));
        if (File::exists($uploadedGalleryPath)) {
            File::delete($uploadedGalleryPath);
        }
    }

    public function test_menu_and_hero_cup_upload_accept_non_square_ratios_and_auto_crop_to_square(): void
    {
        if (! extension_loaded('gd')) {
            $this->markTestSkipped('GD extension required for cropped image verification.');
        }

        Storage::fake('public');
        $category = Category::factory()->create();

        // 1. Upload foto menu rasio 16:9 -> otomatis ter-crop 1:1
        $wideMenuPhoto = UploadedFile::fake()->image('wide_menu.jpg', 1200, 675);

        $menuResponse = $this->actingAsAdmin()->post(route('admin.catalog.menu.store'), [
            'name' => 'Signature Espresso Wide',
            'category_id' => $category->id,
            'price' => 24000,
            'image_file' => $wideMenuPhoto,
        ]);

        $menuResponse->assertSessionHasNoErrors();
        $menu = Menu::where('name', 'Signature Espresso Wide')->firstOrFail();
        $menuRelative = ltrim(str_replace('/storage/', '', (string) $menu->getRawOriginal('image')), '/');
        $menuSize = getimagesize(Storage::disk('public')->path($menuRelative));
        $this->assertNotFalse($menuSize);
        $this->assertSame(675, $menuSize[0]);
        $this->assertSame(675, $menuSize[1]);

        // 2. Upload foto hero_cup rasio portrait 9:16 -> otomatis ter-crop 1:1
        $portraitHeroCup = UploadedFile::fake()->image('hero_cup_tall.jpg', 600, 1200);

        $cupResponse = $this->actingAsAdmin()->post(route('admin.website.landing.photo'), [
            'slot' => 'hero_cup',
            'photo' => $portraitHeroCup,
        ]);

        $cupResponse->assertSessionHasNoErrors();
        $cupPath = public_path('images/pelanggan/hero_cup.jpg');
        $this->assertTrue(File::exists($cupPath));
        $cupSize = getimagesize($cupPath);
        $this->assertNotFalse($cupSize);
        $this->assertSame(600, $cupSize[0]);
        $this->assertSame(600, $cupSize[1]);
        File::delete($cupPath);
    }
}
