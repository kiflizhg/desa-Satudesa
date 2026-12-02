<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\UmkmBusiness;
use App\Models\UmkmCategory;
use App\Models\UmkmRegistration;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UmkmAdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AccessControlSeeder::class);
    }

    public function test_admin_umkm_dashboard_ignores_registrations_for_archived_businesses(): void
    {
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::query()->where('slug', 'admin_umkm')->value('id'));
        $owner = User::factory()->create();
        $owner->roles()->attach(Role::query()->where('slug', 'warga')->value('id'));
        $business = UmkmBusiness::query()->create([
            'owner_id' => $owner->id,
            'category_id' => UmkmCategory::query()->where('slug', 'makanan')->value('id'),
            'name' => 'Usaha arsip',
            'slug' => 'usaha-arsip-dashboard',
            'description' => 'Data arsip yang tidak boleh ditinjau.',
            'phone' => '08123456789',
            'address' => 'Desa Cipakat',
            'status' => 'pending_review',
        ]);
        UmkmRegistration::query()->create([
            'business_id' => $business->id,
            'status' => 'pending',
            'submitted_at' => now(),
        ]);
        $business->delete();

        $this->actingAs($admin)->get(route('umkm-admin.index'))
            ->assertOk()
            ->assertSee('Tidak ada pendaftaran yang menunggu keputusan.')
            ->assertDontSee('Usaha arsip');
    }

    public function test_admin_umkm_can_add_business_and_product_categories(): void
    {
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::query()->where('slug', 'admin_umkm')->value('id'));

        $this->actingAs($admin)->post(route('umkm-admin.categories.store'), [
            'kind' => 'business',
            'name' => 'Layanan Kesehatan',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('umkm_categories', ['slug' => 'layanan-kesehatan']);

        $this->post(route('umkm-admin.categories.store'), [
            'kind' => 'product',
            'name' => 'Jasa Perbaikan',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('umkm_product_categories', ['slug' => 'jasa-perbaikan']);
    }
}
