<?php

namespace Tests\Feature;

use App\Models\OfficialDepartment;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminStaffAccountManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AccessControlSeeder::class);
    }

    public function test_admin_utama_can_create_a_device_account_with_department_assignment(): void
    {
        $admin = $this->userWithRole('admin_utama');
        $this->assertTrue($admin->hasRole('admin_utama'));
        $this->assertTrue($admin->hasPermission('officials.manage'));
        $this->assertTrue($admin->isActive());
        $department = OfficialDepartment::query()->where('slug', 'pembangunan')->firstOrFail();

        $this->actingAs($admin)->post(route('accounts.officials.store'), [
            'name' => 'Petugas Uji',
            'email' => 'petugas@example.test',
            'position' => 'Perangkat pembangunan',
            'department_id' => $department->id,
            'password' => 'StrongPassword123!',
            'password_confirmation' => 'StrongPassword123!',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $device = User::query()->where('email', 'petugas@example.test')->sole();
        $this->assertTrue($device->hasRole('perangkat'));
        $this->assertSame($department->id, $device->villageOfficial->department_id);
        $this->assertTrue(Hash::check('StrongPassword123!', $device->password));
    }

    public function test_secretary_and_admin_umkm_cannot_manage_official_accounts(): void
    {
        $department = OfficialDepartment::query()->where('slug', 'pelayanan')->firstOrFail();
        foreach (['sekdes', 'admin_umkm'] as $roleSlug) {
            $user = $this->userWithRole($roleSlug);
            $this->actingAs($user)->post(route('accounts.officials.store'), [
                'name' => 'Tidak diizinkan',
                'email' => $roleSlug.'@example.test',
                'position' => 'Perangkat',
                'department_id' => $department->id,
                'password' => 'StrongPassword123!',
                'password_confirmation' => 'StrongPassword123!',
            ])->assertForbidden();
        }

        $this->assertDatabaseMissing('users', ['email' => 'sekdes@example.test']);
        $this->assertDatabaseMissing('users', ['email' => 'admin_umkm@example.test']);
    }

    public function test_admin_utama_can_create_an_umkm_administrator(): void
    {
        $admin = $this->userWithRole('admin_utama');

        $this->actingAs($admin)->post(route('accounts.umkm-admins.store'), [
            'name' => 'Admin UMKM Baru',
            'email' => 'admin.umkm@example.test',
            'password' => 'StrongPassword123!',
            'password_confirmation' => 'StrongPassword123!',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $createdAdmin = User::query()->where('email', 'admin.umkm@example.test')->sole();
        $this->assertTrue($createdAdmin->hasRole('admin_umkm'));
        $this->assertTrue(Hash::check('StrongPassword123!', $createdAdmin->password));
        $this->actingAs($admin)->get(route('accounts.index', ['kategori' => 'admin_umkm']))
            ->assertOk()->assertSee('Admin UMKM Baru');
    }

    private function userWithRole(string $slug): User
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::query()->where('slug', $slug)->value('id'));

        return $user;
    }
}
