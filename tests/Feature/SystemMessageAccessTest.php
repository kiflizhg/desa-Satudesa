<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\SystemMessage;
use App\Models\User;
use App\Notifications\StatusUpdated;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class SystemMessageAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_management_roles_can_coordinate_with_admin_but_residents_cannot_access_system_messages(): void
    {
        Notification::fake();
        $admin = $this->userWithRole('admin_utama');
        $secretary = $this->userWithRole('sekdes');
        $umkmAdmin = $this->userWithRole('admin_umkm');
        $device = $this->userWithRole('perangkat');
        $resident = $this->userWithRole('warga');

        $this->actingAs($admin)->get(route('system-messages.index'))
            ->assertOk()
            ->assertSee($secretary->name)
            ->assertSee($umkmAdmin->name);

        $this->post(route('system-messages.store'), [
            'recipient_id' => $secretary->id,
            'body' => 'Mohon koordinasi pembaruan sistem laporan.',
        ])->assertSessionHasNoErrors();

        $message = SystemMessage::query()->sole();
        Notification::assertSentTo($secretary, StatusUpdated::class);
        $this->actingAs($secretary)->get(route('system-messages.show', $message->thread_id))
            ->assertOk()
            ->assertSee('Mohon koordinasi pembaruan sistem laporan.');
        $this->post(route('system-messages.reply', $message->thread_id), ['body' => 'Siap, akan kami tindak lanjuti.'])
            ->assertSessionHasNoErrors();
        $this->actingAs($secretary)->get(route('system-messages.index'))->assertOk()->assertSee($device->name);
        $this->post(route('system-messages.store'), [
            'recipient_id' => $device->id,
            'body' => 'Mohon koordinasi jadwal pelayanan desa.',
        ])->assertSessionHasNoErrors();
        Notification::assertSentTo($device, StatusUpdated::class);
        $this->assertDatabaseCount('system_messages', 3);

        $this->actingAs($resident)->get(route('system-messages.index'))->assertForbidden();
        $this->post(route('system-messages.store'), [
            'recipient_id' => $admin->id,
            'body' => 'Pesan warga tidak boleh memakai kanal ini.',
        ])->assertForbidden();
    }

    private function userWithRole(string $slug): User
    {
        $role = Role::query()->firstOrCreate(['slug' => $slug], ['name' => $slug, 'is_system' => true]);
        $user = User::factory()->create();
        $user->roles()->attach($role->id);

        return $user->refresh();
    }
}
