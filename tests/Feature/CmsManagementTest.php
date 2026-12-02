<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\News;
use App\Models\Permission;
use App\Models\Role;
use App\Models\SiteSetting;
use App\Models\User;
use App\Notifications\PortalNotice;
use Database\Seeders\AccessControlSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CmsManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AccessControlSeeder::class);
    }

    public function test_admin_utama_can_edit_site_text_and_bind_uploaded_image_to_banner_setting(): void
    {
        Storage::fake('public');
        $admin = $this->userWithRole('admin_utama');
        $this->assertTrue($admin->hasRole('admin_utama'));
        $this->assertTrue($admin->hasPermission('cms.manage'));
        $this->assertTrue($admin->isActive());

        $this->actingAs($admin)->get(route('cms.index'))->assertOk()->assertSee('Judul banner utama')->assertSee('Footer');
        $this->patch(route('cms.settings.update'), [
            'settings' => [
                'hero_title' => 'Portal informasi Desa Cipakat',
                'footer_description' => 'Informasi resmi desa untuk seluruh warga.',
                'social_instagram' => 'https://instagram.com/desa.cipakat',
                'show_news' => '0',
            ],
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('site_settings', ['key' => 'hero_title', 'value' => 'Portal informasi Desa Cipakat']);
        $this->assertDatabaseHas('site_settings', ['key' => 'footer_description', 'value' => 'Informasi resmi desa untuk seluruh warga.']);
        $this->assertDatabaseHas('site_settings', ['key' => 'social_instagram', 'value' => 'https://instagram.com/desa.cipakat']);
        $this->assertDatabaseHas('site_settings', ['key' => 'show_news', 'value' => '0']);

        $this->post(route('cms.media.store'), [
            'file' => UploadedFile::fake()->image('banner.jpg'),
            'alt_text' => 'Balai Desa Cipakat',
            'collection' => 'site',
            'setting_key' => 'hero_image',
        ])->assertSessionHasNoErrors();

        $imagePath = SiteSetting::query()->where('key', 'hero_image')->value('value');
        $this->assertIsString($imagePath);
        Storage::disk('public')->assertExists($imagePath);
        $this->assertDatabaseHas('media', ['path' => $imagePath, 'uploaded_by' => $admin->id, 'alt_text' => 'Balai Desa Cipakat']);
    }

    public function test_admin_umkm_cannot_change_global_site_cms(): void
    {
        $admin = $this->userWithRole('admin_umkm');

        $this->actingAs($admin)->get(route('cms.index'))->assertForbidden();
        $this->patch(route('cms.settings.update'), ['settings' => ['hero_title' => 'Tidak diizinkan']])->assertForbidden();
        $this->assertDatabaseMissing('site_settings', ['key' => 'hero_title', 'value' => 'Tidak diizinkan']);
    }

    public function test_admin_can_publish_news_and_announcement_with_covers_and_only_verified_residents_are_notified(): void
    {
        Storage::fake('public');
        Notification::fake();
        $admin = $this->userWithRole('sekdes');
        $admin->roles()->firstOrFail()->permissions()->attach(Permission::query()->where('slug', 'cms.manage')->firstOrFail()->id);
        $resident = $this->userWithRole('warga', ['verification_status' => 'approved']);
        $pendingResident = $this->userWithRole('warga', ['verification_status' => 'pending']);

        $this->actingAs($admin)->post(route('cms.news.store'), [
            'title' => 'Kerja bakti lingkungan desa',
            'excerpt' => 'Warga bekerja bersama membersihkan lingkungan.',
            'body' => 'Kegiatan gotong royong dilaksanakan pada hari Minggu.',
            'cover' => UploadedFile::fake()->image('kerja-bakti.jpg'),
            'cover_alt_text' => 'Warga membersihkan jalan desa',
            'is_published' => '1',
        ])->assertSessionHasNoErrors();

        $news = News::query()->with('media')->sole();
        $this->assertNotNull($news->published_at);
        Storage::disk('public')->assertExists($news->media->path);
        $this->get(route('public.show', ['berita', $news->id]))->assertOk()->assertSee('Warga membersihkan jalan desa');
        Notification::assertSentTo($resident, PortalNotice::class);
        Notification::assertNotSentTo($pendingResident, PortalNotice::class);

        $this->post(route('cms.announcements.store'), [
            'title' => 'Jadwal pelayanan desa',
            'body' => 'Pelayanan tutup sementara pada hari libur nasional.',
            'cover' => UploadedFile::fake()->image('pengumuman.png'),
            'cover_alt_text' => 'Pemberitahuan jadwal pelayanan',
            'starts_at' => now()->format('Y-m-d\TH:i'),
            'is_published' => '1',
        ])->assertSessionHasNoErrors();

        $announcement = Announcement::query()->with('media')->sole();
        Storage::disk('public')->assertExists($announcement->media->path);
        $this->get(route('public.show', ['pengumuman', $announcement->id]))->assertOk()->assertSee('Pemberitahuan jadwal pelayanan');
        Notification::assertSentTo($resident, PortalNotice::class, fn (PortalNotice $notice): bool => str_ends_with($notice->url, '/informasi/pengumuman/'.$announcement->id));
        Notification::assertNotSentTo($pendingResident, PortalNotice::class);
    }

    /** @param array<string, mixed> $attributes */
    private function userWithRole(string $slug, array $attributes = []): User
    {
        $user = User::factory()->create($attributes);
        $user->roles()->attach(Role::query()->where('slug', $slug)->value('id'));

        return $user;
    }
}
