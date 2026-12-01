<?php

namespace Tests\Feature\Admin;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BreadcrumbResponsiveTest extends TestCase
{
    use RefreshDatabase;

    public function test_breadcrumb_is_disabled_on_admin_pages(): void
    {
        $this->actingAsAdmin();

        $pages = [
            route('admin.staff.index'),
            route('admin.catalog.index'),
            route('admin.operations.index'),
            route('admin.vouchers.index'),
            route('admin.website.index'),
            route('admin.activity.index'),
        ];

        foreach ($pages as $url) {
            $this->get($url)
                ->assertOk()
                ->assertDontSee('aria-label="Breadcrumb"', false);
        }
    }

    public function test_breadcrumb_on_create_form_is_disabled_and_back_link_remains(): void
    {
        $this->actingAsAdmin()
            ->get(route('admin.staff.create'))
            ->assertOk()
            ->assertDontSee('aria-label="Breadcrumb"', false)
            ->assertSee('title="Kembali ke Daftar Staf"', false);
    }
}
