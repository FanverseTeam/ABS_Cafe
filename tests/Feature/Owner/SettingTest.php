<?php

namespace Tests\Feature\Owner;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_settings_routes_are_removed(): void
    {
        $this->actingAsOwner()->get('/owner/pengaturan')->assertNotFound();
        $this->actingAsOwner()->post('/owner/pengaturan', [])->assertNotFound();
        $this->actingAsOwner()->post('/owner/pengaturan/akun', [])->assertNotFound();
        $this->actingAsOwner()->post('/owner/pengaturan/akun/password', [])->assertNotFound();
    }

    public function test_owner_profile_routes_are_removed(): void
    {
        $this->actingAsOwner()->get('/owner/profil')->assertNotFound();
    }
}
