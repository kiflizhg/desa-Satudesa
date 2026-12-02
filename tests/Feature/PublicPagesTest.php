<?php

namespace Tests\Feature;

use App\Models\News;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AccessControlSeeder::class);
    }

    public function test_public_navigation_pages_render_without_legacy_tables(): void
    {
        foreach (['/', '/login', '/informasi/berita', '/profil-desa', '/belanja-desa', '/pelayanan', '/aspirasi', '/cari?q=desa'] as $path) {
            $this->get($path)->assertOk();
        }
    }

    public function test_news_listing_only_displays_published_news(): void
    {
        News::query()->create([
            'title' => 'Kabar Desa Cipakat',
            'slug' => 'kabar-desa-cipakat',
            'excerpt' => 'Informasi terbaru desa.',
            'body' => 'Isi berita yang telah diterbitkan.',
            'published_at' => now()->subMinute(),
        ]);
        News::query()->create([
            'title' => 'Berita Mendatang',
            'slug' => 'berita-mendatang',
            'body' => 'Belum diterbitkan.',
            'published_at' => now()->addDay(),
        ]);

        $this->get('/informasi/berita')
            ->assertOk()
            ->assertSee('Kabar Desa Cipakat')
            ->assertDontSee('Berita Mendatang');
    }

    public function test_admin_utama_can_open_dashboard_account_and_cms_pages(): void
    {
        $admin = User::factory()->create(['account_status' => 'active']);
        $admin->roles()->attach(Role::query()->where('slug', 'admin_utama')->value('id'));
        $this->actingAs($admin);

        $this->get('/dashboard')->assertOk();
        $this->get('/akun')->assertOk();
        $this->get('/konten')->assertOk();
    }
}
