<?php

namespace Tests\Feature;

use App\Models\OfficialDepartment;
use App\Models\Role;
use App\Models\UmkmBusiness;
use App\Models\User;
use App\Models\VillageOfficial;
use Database\Seeders\AccessControlSeeder;
use Database\Seeders\DevelopmentDemoAccountSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DevelopmentDemoAccountSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AccessControlSeeder::class);
    }

    public function test_development_seeder_does_not_create_fake_umkm_catalog_entries(): void
    {
        $admin = $this->userWithRole('admin_utama');

        $seeder = app(DevelopmentDemoAccountSeeder::class);
        $seeder->run();
        $seeder->run();

        $residents = User::query()->where('email', 'like', 'warga.demo%@cipakat.test')->get();
        $this->assertCount(10, $residents);
        $this->assertSame(8, $residents->where('verification_status', 'approved')->count());
        $this->assertSame(2, $residents->where('verification_status', 'pending')->count());

        $this->assertSame(0, UmkmBusiness::query()->where('slug', 'like', 'usaha-demo-%')->count());
        $this->assertSame($admin->id, $residents->firstWhere('verification_status', 'approved')->verification_reviewer_id);
        $this->assertSame(5, VillageOfficial::query()->whereIn('department_id', OfficialDepartment::query()->pluck('id'))->count());
        $this->assertTrue(Hash::check('CipakatDemo#2026', $residents->first()->password));
    }

    private function userWithRole(string $slug): User
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::query()->where('slug', $slug)->value('id'));

        return $user;
    }
}
