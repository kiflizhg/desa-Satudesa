<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\ResidentAccountRecovery;
use App\Models\Role;
use App\Models\User;
use App\Notifications\PortalNotice;
use Database\Seeders\AccessControlSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AccountRecoveryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AccessControlSeeder::class);
    }

    public function test_operational_user_can_reset_password_by_email_and_admin_can_review_the_audit(): void
    {
        Notification::fake();
        $operationalUsers = [];
        foreach (['admin_utama', 'admin_umkm', 'sekdes', 'perangkat'] as $roleSlug) {
            $user = $this->userWithRole($roleSlug);
            $newPassword = 'Baru-'.$roleSlug.'-Password123!';
            $operationalUsers[] = [$user, $newPassword];

            if ($roleSlug === 'perangkat') {
                $this->post(route('password.email'), ['email' => $user->email])
                    ->assertRedirect()->assertSessionHas('success');
                Notification::assertSentTo($user, ResetPassword::class);
            }

            $this->post(route('password.update'), [
                'token' => Password::createToken($user),
                'email' => $user->email,
                'password' => $newPassword,
                'password_confirmation' => $newPassword,
            ])->assertRedirect(route('login'))->assertSessionHas('success');

            $this->assertTrue(Hash::check($newPassword, $user->fresh()->password));
        }

        $activity = ActivityLog::query()->where('action', 'account.password_reset')->firstOrFail();
        $this->assertSame($operationalUsers[0][0]->id, $activity->actor_id);
        $this->assertSame(['channel' => 'email'], $activity->properties);
        $this->assertStringNotContainsString($operationalUsers[0][1], json_encode($activity->properties));

        $admin = $this->userWithRole('admin_utama');
        $this->actingAs($admin)->get(route('accounts.index', ['kategori' => 'perangkat']))
            ->assertOk()->assertSee($operationalUsers[3][0]->name)->assertSee('Kata sandi akun diatur ulang melalui email');
    }

    public function test_resident_email_reset_does_not_send_a_link_and_resident_recovery_waits_for_admin(): void
    {
        Notification::fake();
        $admin = $this->userWithRole('admin_utama');
        $resident = $this->userWithRole('warga', ['email' => 'warga.lama@example.test']);
        $resident->residentProfile()->create(['nik' => '3206010101010001', 'phone' => '081234567890', 'address' => 'Kedusunan I, Desa Cipakat']);

        $this->post(route('password.email'), ['email' => $resident->email])->assertRedirect()->assertSessionHas('success');
        Notification::assertNotSentTo($resident, ResetPassword::class);

        $newEmail = 'warga.baru@example.test';
        $newPassword = 'WargaPasswordBaru123!';
        $this->get(route('resident-recovery.create'))->assertOk()->assertSee('Lupa email dan kata sandi?');
        $this->post(route('resident-recovery.store'), [
            'nik' => '3206010101010001',
            'phone' => '0812-3456-7890',
            'new_email' => $newEmail,
            'password' => $newPassword,
            'password_confirmation' => $newPassword,
        ])->assertRedirect()->assertSessionHas('success');

        $recovery = ResidentAccountRecovery::query()->sole();
        $this->assertSame('pending', $recovery->status);
        $this->assertSame($newPassword, $recovery->new_password);
        $this->assertStringNotContainsString($newPassword, $recovery->getRawOriginal('new_password'));
        $this->assertDatabaseHas('users', ['id' => $resident->id, 'email' => 'warga.lama@example.test']);

        $this->actingAs($admin)->get(route('accounts.index', ['kategori' => 'warga']))
            ->assertOk()->assertSee($newEmail)->assertDontSee($newPassword);
        $this->patch(route('accounts.recovery.review', $recovery), ['status' => 'approved'])
            ->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', ['id' => $resident->id, 'email' => $newEmail, 'verification_status' => 'approved']);
        $this->assertTrue(Hash::check($newPassword, $resident->fresh()->password));
        $this->assertDatabaseHas('resident_account_recoveries', ['id' => $recovery->id, 'status' => 'approved', 'new_password' => null]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'resident.recovery_requested', 'subject_id' => $resident->id]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'resident.recovery_approved', 'actor_id' => $admin->id, 'subject_id' => $resident->id]);
        Notification::assertSentTo($resident, PortalNotice::class);
    }

    public function test_admin_rejecting_resident_recovery_clears_the_stored_password(): void
    {
        $admin = $this->userWithRole('admin_utama');
        $resident = $this->userWithRole('warga');
        $resident->residentProfile()->create(['nik' => '3206010101010002', 'phone' => '081234567891', 'address' => 'Kedusunan II, Desa Cipakat']);
        $this->post(route('resident-recovery.store'), [
            'nik' => '3206010101010002',
            'phone' => '081234567891',
            'new_email' => 'ditolak@example.test',
            'password' => 'WargaPasswordBaru123!',
            'password_confirmation' => 'WargaPasswordBaru123!',
        ]);
        $recovery = ResidentAccountRecovery::query()->sole();

        $this->actingAs($admin)->patch(route('accounts.recovery.review', $recovery), [
            'status' => 'rejected',
            'review_note' => 'Nomor telepon tidak cocok dengan pemeriksaan langsung.',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('resident_account_recoveries', ['id' => $recovery->id, 'status' => 'rejected', 'new_password' => null]);
        $this->assertDatabaseHas('users', ['id' => $resident->id, 'email' => $resident->email]);
    }

    public function test_recovery_requires_matching_resident_identity_and_admin_approval(): void
    {
        $admin = $this->userWithRole('admin_utama');
        $resident = $this->userWithRole('warga', ['email' => 'warga.lama@example.test']);
        $resident->residentProfile()->create(['nik' => '3206010101010003', 'phone' => '081234567892', 'address' => 'Kedusunan III, Desa Cipakat']);

        $this->post(route('resident-recovery.store'), [
            'nik' => '3206010101010003',
            'phone' => '081234000000',
            'new_email' => 'warga.salah@example.test',
            'password' => 'WargaPasswordBaru123!',
            'password_confirmation' => 'WargaPasswordBaru123!',
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertDatabaseMissing('resident_account_recoveries', ['user_id' => $resident->id]);
        $this->actingAs($admin)->get(route('accounts.index', ['kategori' => 'warga']))
            ->assertOk()->assertSee('Tidak ada permintaan pemulihan yang menunggu pemeriksaan.');
    }

    public function test_help_pages_and_login_password_visibility_control_are_available(): void
    {
        $this->get(route('login'))->assertOk()->assertSee('data-password-toggle="password"', false)->assertSee('Lupa kata sandi perangkat');
        $this->get(route('password.request'))->assertOk()->assertSee('Atur ulang kata sandi');
        $this->get(route('resident-recovery.create'))->assertOk()->assertSee('Lupa email dan kata sandi?');
        $this->get(route('password.reset', 'sample-token').'?email=device@example.test')->assertOk()->assertSee('Buat kata sandi baru');
    }

    private function userWithRole(string $slug, array $attributes = []): User
    {
        $user = User::factory()->create($attributes);
        $user->roles()->attach(Role::query()->where('slug', $slug)->value('id'));

        return $user;
    }
}
