<?php

namespace Tests\Feature;

use App\Models\CafeSetting;
use App\Models\Category;
use App\Models\Menu;
use App\Models\Promo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class PhotoUploadSupportTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_menu_upload_supports_jpeg_and_any_ratio_with_square_crop(): void
    {
        $category = Category::factory()->create();

        // 1. Upload .jpeg rasio lebar (1200x675) pada Create Menu -> disimpan di public/images/menus & auto crop 1:1
        $jpegFile = UploadedFile::fake()->image('coffee_latte.jpeg', 1200, 675);

        $response = $this->actingAsAdmin()->post(route('admin.catalog.menu.store'), [
            'name' => 'Caramel Macchiato',
            'category_id' => $category->id,
            'price' => 28000,
            'image_file' => $jpegFile,
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('admin.catalog.index'));

        $menu = Menu::where('name', 'Caramel Macchiato')->firstOrFail();
        $firstRawPath = $menu->getRawOriginal('image');
        $this->assertNotNull($firstRawPath);
        $this->assertStringStartsWith('/images/menus/', $firstRawPath);
        $this->assertStringEndsWith('.jpeg', $firstRawPath);

        $firstFullPath = public_path(ltrim($firstRawPath, '/'));
        $this->assertTrue(File::exists($firstFullPath));

        if (extension_loaded('gd')) {
            $dimensions = getimagesize($firstFullPath);
            $this->assertIsArray($dimensions);
            $this->assertSame(675, $dimensions[0]);
            $this->assertSame(675, $dimensions[1]);
        }

        // 2. Upload .jpg potret (500x900) pada Update Menu -> foto lama terhapus, foto baru auto crop 1:1
        $jpgFile = UploadedFile::fake()->image('coffee_new.jpg', 500, 900);

        $updateResponse = $this->actingAsAdmin()->post(route('admin.catalog.menu.update', $menu->id), [
            'name' => 'Caramel Macchiato Deluxe',
            'category_id' => $category->id,
            'price' => 30000,
            'image_file' => $jpgFile,
        ]);

        $updateResponse->assertSessionHasNoErrors();
        $updateResponse->assertRedirect();

        $menu->refresh();
        $secondRawPath = $menu->getRawOriginal('image');
        $this->assertStringStartsWith('/images/menus/', $secondRawPath);
        $this->assertStringEndsWith('.jpg', $secondRawPath);
        $this->assertFalse(File::exists($firstFullPath));

        $secondFullPath = public_path(ltrim($secondRawPath, '/'));
        $this->assertTrue(File::exists($secondFullPath));

        if (extension_loaded('gd')) {
            $dimensions = getimagesize($secondFullPath);
            $this->assertIsArray($dimensions);
            $this->assertSame(500, $dimensions[0]);
            $this->assertSame(500, $dimensions[1]);
        }

        if (File::exists($secondFullPath)) {
            File::delete($secondFullPath);
        }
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

    public function test_landing_page_photo_slot_and_gallery_supports_jpeg_and_square_hero_cup(): void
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

        // 1b. Slot Hero Cup auto-crop 1:1
        $cupFile = UploadedFile::fake()->image('cup_tall.jpeg', 600, 1200);

        $cupResponse = $this->actingAsAdmin()->post(route('admin.website.landing.photo'), [
            'slot' => 'hero_cup',
            'photo' => $cupFile,
        ]);

        $cupResponse->assertSessionHasNoErrors();
        $cupResponse->assertRedirect();

        $expectedCupFile = public_path('images/pelanggan/hero_cup.jpeg');
        $this->assertTrue(File::exists($expectedCupFile));
        if (extension_loaded('gd')) {
            $cupDimensions = getimagesize($expectedCupFile);
            $this->assertIsArray($cupDimensions);
            $this->assertSame(600, $cupDimensions[0]);
            $this->assertSame(600, $cupDimensions[1]);
        }
        File::delete($expectedCupFile);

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

    public function test_reservasi_page_photo_can_be_uploaded_rendered_and_reset(): void
    {
        $adminPage = $this->actingAsAdmin()->get(route('admin.website.index', ['tab' => 'landing']));
        $adminPage->assertOk();
        $adminPage->assertSee('Foto Halaman Reservasi Meja');

        $bannerFile = UploadedFile::fake()->image('reservasi_banner.jpeg', 1600, 700);

        $uploadResponse = $this->actingAsAdmin()->post(route('admin.website.landing.photo'), [
            'slot' => 'reservasi',
            'photo' => $bannerFile,
        ]);

        $uploadResponse->assertSessionHasNoErrors();
        $uploadResponse->assertRedirect(route('admin.website.index', ['tab' => 'landing']));

        $expectedBannerPath = public_path('images/pelanggan/reservasi.jpeg');
        $this->assertTrue(File::exists($expectedBannerPath));

        $reservasiPage = $this->get(route('pelanggan.reservasi'));
        $reservasiPage->assertOk();
        $reservasiPage->assertSee('images/pelanggan/reservasi.jpeg', false);

        $deleteResponse = $this->actingAsAdmin()->delete(route('admin.website.landing.photo.delete', 'reservasi'));
        $deleteResponse->assertSessionHasNoErrors();
        $deleteResponse->assertRedirect(route('admin.website.index', ['tab' => 'landing']));

        $this->assertFalse(File::exists($expectedBannerPath));

        $fallbackPage = $this->get(route('pelanggan.reservasi'));
        $fallbackPage->assertOk();
        $fallbackPage->assertSee('images/landing-bg-768.webp', false);
    }
}
