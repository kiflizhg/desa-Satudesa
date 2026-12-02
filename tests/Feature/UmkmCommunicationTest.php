<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\UmkmBusiness;
use App\Models\UmkmCategory;
use App\Models\UmkmMessage;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UmkmCommunicationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AccessControlSeeder::class);
    }

    public function test_business_owner_and_umkm_admin_can_message_each_other_in_one_conversation(): void
    {
        $owner = $this->userWithRole('warga', ['verification_status' => 'approved']);
        $admin = $this->userWithRole('admin_umkm');
        $business = $this->businessOwnedBy($owner);

        $this->actingAs($owner)->get(route('umkms.index'))
            ->assertOk()
            ->assertSee('Hubungi Admin UMKM');

        $this->post(route('umkm.messages.store', $business), ['message' => 'Mohon cek pendaftaran usaha saya.'])
            ->assertRedirect(route('umkm.messages.show', $business))
            ->assertSessionHasNoErrors();

        $message = UmkmMessage::query()->sole();
        $this->assertSame($business->id, $message->business_id);
        $this->assertSame($owner->id, $message->sender_id);
        $this->assertSame(1, $admin->unreadNotifications()->count());

        $this->actingAs($admin)->get(route('umkm-admin.messages.index'))
            ->assertOk()
            ->assertSee('1 pesan baru')
            ->assertSee('Warung Warga Uji');

        $this->get(route('umkm.messages.show', $business))
            ->assertOk()
            ->assertSee('Mohon cek pendaftaran usaha saya.')
            ->assertSee('Balas kepada pemilik usaha');
        $this->assertNotNull($message->fresh()->read_at);

        $this->post(route('umkm.messages.store', $business), ['message' => 'Pengajuan sedang kami periksa.'])
            ->assertRedirect(route('umkm.messages.show', $business))
            ->assertSessionHasNoErrors();

        $this->actingAs($owner)->get(route('umkm.messages.show', $business))
            ->assertOk()
            ->assertSee('Pengajuan sedang kami periksa.')
            ->assertSee('Tulis pesan kepada Admin UMKM');
        $this->assertSame(2, UmkmMessage::query()->count());
        $this->assertSame(1, $owner->fresh()->unreadNotifications()->count());
    }

    public function test_only_the_business_owner_or_umkm_admin_can_access_the_conversation(): void
    {
        $owner = $this->userWithRole('warga', ['verification_status' => 'approved']);
        $otherResident = $this->userWithRole('warga', ['verification_status' => 'approved']);
        $sekdes = $this->userWithRole('sekdes');
        $business = $this->businessOwnedBy($owner);

        $this->actingAs($otherResident)->get(route('umkm.messages.show', $business))->assertForbidden();
        $this->actingAs($otherResident)->post(route('umkm.messages.store', $business), ['message' => 'Pesan tidak sah'])->assertForbidden();
        $this->actingAs($sekdes)->get(route('umkm.messages.show', $business))->assertForbidden();
    }

    private function userWithRole(string $slug, array $attributes = []): User
    {
        $user = User::factory()->create($attributes);
        $user->roles()->attach(Role::query()->where('slug', $slug)->value('id'));

        return $user->refresh();
    }

    private function businessOwnedBy(User $owner): UmkmBusiness
    {
        $business = UmkmBusiness::query()->create([
            'owner_id' => $owner->id,
            'category_id' => UmkmCategory::query()->where('slug', 'makanan')->value('id'),
            'name' => 'Warung Warga Uji',
            'slug' => 'warung-warga-uji-'.$owner->id,
            'description' => 'Usaha warga desa.',
            'phone' => '08123456789',
            'address' => 'Desa Cipakat',
            'status' => 'pending_review',
        ]);
        $business->registration()->create(['status' => 'pending', 'submitted_at' => now()]);

        return $business;
    }
}
