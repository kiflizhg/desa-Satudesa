<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleDashboardPresentationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AccessControlSeeder::class);
    }

    public function test_secretary_dashboard_is_labeled_for_secretary_and_has_no_admin_controls(): void
    {
        $secretary = User::factory()->create();
        $secretary->roles()->attach(Role::query()->where('slug', 'sekdes')->value('id'));

        $this->actingAs($secretary)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Ruang Sekretaris Desa')
            ->assertSee('Pusat koordinasi laporan')
            ->assertSee('Administrasi dan koordinasi desa')
            ->assertSee('Periksa dan teruskan laporan')
            ->assertSee('Permohonan yang sedang ditangani bidang')
            ->assertDontSee('Pusat kendali Admin')
            ->assertDontSee('Akun warga');
    }
}
