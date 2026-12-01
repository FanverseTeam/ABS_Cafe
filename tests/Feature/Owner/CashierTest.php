<?php

namespace Tests\Feature\Owner;

use App\Models\PenjagaKasir;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CashierTest extends TestCase
{
    use RefreshDatabase;

    public function test_legacy_cashier_performance_route_redirects_to_staff_management(): void
    {
        $this->actingAsOwner()->get('/owner/kinerja-kasir')
            ->assertRedirect(route('owner.staff.index'));
    }

    public function test_owner_staff_index_loads_registered_staff(): void
    {
        PenjagaKasir::create([
            'name' => 'Kasir Andalan',
            'bagian' => 'kasir',
            'status' => 'aktif',
        ]);

        $this->actingAsOwner()->get(route('owner.staff.index'))
            ->assertOk()
            ->assertSee('Kasir Andalan');
    }
}
