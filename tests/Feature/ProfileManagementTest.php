<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AccessControlSeeder::class);
    }

    public function test_profile_page_and_update_route_work_for_every_role(): void
    {
        foreach (['admin_utama', 'admin_umkm', 'sekdes', 'perangkat', 'warga'] as $roleSlug) {
            $user = $this->userWithRole($roleSlug);
            if ($roleSlug === 'warga') {
                $user->residentProfile()->create(['nik' => '3206010101010001', 'phone' => '081234567890', 'address' => 'Kedusunan I, Desa Cipakat']);
            }

            $response = $this->actingAs($user)->get(route('profile.edit'));
            $response->assertOk()->assertSee('Pengaturan akun');
            if ($roleSlug !== 'warga') {
                $response->assertSee('Logo Desa Cipakat');
            }

            $profileData = ['name' => 'Nama Diubah'];
            if ($roleSlug === 'warga') {
                $profileData += ['nik' => '3206010101010001', 'phone' => '081234567890', 'address' => 'Kedusunan I, Desa Cipakat'];
            }

            $this->patch(route('profile.update'), $profileData)->assertRedirect()->assertSessionHasNoErrors();
            $this->assertDatabaseHas('users', ['id' => $user->id, 'name' => 'Nama Diubah']);
        }
    }

    public function test_resident_can_delete_own_account_after_password_and_confirmation(): void
    {
        $resident = $this->userWithRole('warga', ['password' => 'password']);

        $this->actingAs($resident)->delete(route('profile.destroy'), [
            'current_password' => 'password',
            'confirmation' => 'HAPUS AKUN',
        ])->assertRedirect(route('home'));

        $this->assertSoftDeleted('users', ['id' => $resident->id]);
        $this->assertGuest();
    }

    public function test_resident_account_deletion_requires_confirmation_and_current_password(): void
    {
        $resident = $this->userWithRole('warga', ['password' => 'password']);

        $this->actingAs($resident)->from(route('profile.edit'))->delete(route('profile.destroy'), [
            'current_password' => 'wrong-password',
            'confirmation' => 'SAYA YAKIN',
        ])->assertRedirect(route('profile.edit'))->assertSessionHasErrors(['current_password', 'confirmation']);

        $this->assertModelExists($resident);
    }

    public function test_admin_can_delete_a_resident_only_when_the_selected_profile_data_is_invalid(): void
    {
        $admin = $this->userWithRole('admin_utama');
        $invalidResident = $this->userWithRole('warga');
        $invalidResident->residentProfile()->create(['nik' => '12345', 'phone' => '081234567890', 'address' => 'Kedusunan I, Desa Cipakat']);
        $residentWithoutAddress = $this->userWithRole('warga');
        $residentWithoutAddress->residentProfile()->create(['nik' => '3206010101010003', 'phone' => '081234567890', 'address' => null]);
        $validResident = $this->userWithRole('warga');
        $validResident->residentProfile()->create(['nik' => '3206010101010002', 'phone' => '081234567890', 'address' => 'Kedusunan I, Desa Cipakat']);

        $this->actingAs($admin)->delete(route('accounts.residents.destroy', $validResident), ['reason' => 'invalid_nik'])
            ->assertSessionHasErrors('reason');
        $this->assertModelExists($validResident);

        $this->delete(route('accounts.residents.destroy', $invalidResident), ['reason' => 'invalid_nik'])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSoftDeleted('users', ['id' => $invalidResident->id]);

        $this->delete(route('accounts.residents.destroy', $residentWithoutAddress), ['reason' => 'missing_address'])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSoftDeleted('users', ['id' => $residentWithoutAddress->id]);
    }

    public function test_resident_cannot_use_admin_account_deletion(): void
    {
        $resident = $this->userWithRole('warga');
        $target = $this->userWithRole('warga');
        $target->residentProfile()->create(['nik' => '12345', 'address' => null]);

        $this->actingAs($resident)->delete(route('accounts.residents.destroy', $target), ['reason' => 'invalid_nik'])->assertForbidden();
        $this->assertModelExists($target);
    }

    public function test_password_change_is_recorded_without_recording_the_password(): void
    {
        $device = $this->userWithRole('perangkat', ['password' => 'password']);
        $newPassword = 'PerangkatBaruPassword123!';

        $this->actingAs($device)->patch(route('profile.update'), [
            'name' => $device->name,
            'current_password' => 'password',
            'password' => $newPassword,
            'password_confirmation' => $newPassword,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $activity = ActivityLog::query()->where('action', 'account.password_changed')->sole();
        $this->assertSame(['channel' => 'profile'], $activity->properties);
        $this->assertStringNotContainsString($newPassword, json_encode($activity->properties));
        $this->assertDatabaseHas('users', ['id' => $device->id]);
    }

    public function test_admin_and_secretary_can_change_profile_photo_and_password(): void
    {
        Storage::fake('public');

        foreach (['admin_utama', 'sekdes'] as $roleSlug) {
            $user = $this->userWithRole($roleSlug, ['password' => 'KataSandiLama123!']);
            $newPassword = 'KataSandiBaruYangAman123!';

            $this->actingAs($user)->patch(route('profile.update'), [
                'name' => 'Profil '.$roleSlug,
                'current_password' => 'KataSandiLama123!',
                'password' => $newPassword,
                'password_confirmation' => $newPassword,
                'avatar' => UploadedFile::fake()->image($roleSlug.'.png'),
            ])->assertRedirect()->assertSessionHasNoErrors();

            $user->refresh();
            $this->assertSame('Profil '.$roleSlug, $user->name);
            $this->assertNotNull($user->avatar_path);
            Storage::disk('public')->assertExists($user->avatar_path);
            $this->assertTrue(Hash::check($newPassword, $user->password));
        }
    }

    private function userWithRole(string $slug, array $attributes = []): User
    {
        $user = User::factory()->create($attributes);
        $user->roles()->attach(Role::query()->where('slug', $slug)->value('id'));

        return $user;
    }
}
