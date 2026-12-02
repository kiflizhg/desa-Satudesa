<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AccessControlSeeder::class);
    }

    public function test_resident_registration_creates_pending_profile_and_assigns_resident_role(): void
    {
        $response = $this->post(route('register'), [
            'name' => 'Warga Cipakat',
            'nik' => '3206010101010001',
            'email' => 'warga@example.com',
            'phone' => '081234567890',
            'address' => 'Kedusunan I, Desa Cipakat',
            'password' => 'ResidentPassword123!',
            'password_confirmation' => 'ResidentPassword123!',
            'role' => 'admin_utama',
        ]);

        $response->assertRedirect(route('accounts.status'));
        $this->assertAuthenticated();
        $user = User::query()->where('email', 'warga@example.com')->sole();
        $this->assertTrue($user->hasRole('warga'));
        $this->assertFalse($user->hasRole('admin_utama'));
        $this->assertDatabaseHas('users', ['id' => $user->id, 'verification_status' => 'pending']);
        $this->assertDatabaseHas('resident_profiles', ['user_id' => $user->id, 'nik' => '3206010101010001']);
        $this->get(route('accounts.status'))->assertOk()->assertSee('Akun sedang diperiksa')->assertDontSee('Login')->assertDontSee('Daftar Warga');
    }

    public function test_only_admin_utama_can_approve_a_pending_resident(): void
    {
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::query()->where('slug', 'admin_utama')->value('id'));
        $resident = User::factory()->create(['verification_status' => 'pending']);
        $resident->roles()->attach(Role::query()->where('slug', 'warga')->value('id'));
        $resident->residentProfile()->create(['nik' => '3206010101010002', 'phone' => '081234567890', 'address' => 'Desa Cipakat']);

        $this->actingAs($admin)->patch(route('accounts.verify', $resident), ['status' => 'approved'])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', [
            'id' => $resident->id,
            'verification_status' => 'approved',
            'verification_reviewer_id' => $admin->id,
        ]);
        $this->assertDatabaseHas('notifications', ['notifiable_id' => $resident->id, 'notifiable_type' => User::class]);
    }

    public function test_approved_resident_refreshing_verification_page_is_sent_to_dashboard(): void
    {
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::query()->where('slug', 'admin_utama')->value('id'));
        $resident = User::factory()->create(['verification_status' => 'pending']);
        $resident->roles()->attach(Role::query()->where('slug', 'warga')->value('id'));
        $resident->residentProfile()->create(['nik' => '3206010101010003', 'phone' => '081234567890', 'address' => 'Desa Cipakat']);

        $this->actingAs($admin)->patch(route('accounts.verify', $resident), ['status' => 'approved'])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', ['id' => $resident->id, 'verification_status' => 'approved']);
        $this->actingAs($resident->fresh())->get(route('accounts.status'))->assertRedirect(route('dashboard'));
        $this->get(route('dashboard'))->assertOk()->assertDontSee('Akun sedang diperiksa');
    }

    public function test_registered_user_can_login_and_logout(): void
    {
        $user = User::factory()->create(['password' => 'password']);

        $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);

        $this->post(route('logout'))->assertRedirect(route('home'));
        $this->assertGuest();
    }

    public function test_login_with_public_home_as_intended_destination_opens_the_role_dashboard(): void
    {
        $user = User::factory()->create(['password' => 'password']);
        $user->roles()->attach(Role::query()->where('slug', 'admin_utama')->value('id'));

        $this->withSession(['url.intended' => route('home')])
            ->post(route('login'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('dashboard'));
    }
}
