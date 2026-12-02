<?php

namespace Tests\Feature;

use App\Models\Gallery;
use App\Models\Media;
use App\Models\News;
use App\Models\OfficialDepartment;
use App\Models\PublicService;
use App\Models\ReportCategory;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NavigationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AccessControlSeeder::class);
    }

    public function test_public_header_keeps_existing_navigation_and_links_render(): void
    {
        $response = $this->get(route('home'));
        $response->assertOk()->assertSee('aria-controls="site-navigation"', false)->assertSee('Berita')->assertSee('Profil Desa')->assertSee('Pelayanan')->assertSee('Daftar Warga');

        foreach (['/', '/situs', '/informasi/berita', '/profil-desa', '/pelayanan', '/belanja-desa', '/aspirasi', '/cari?q=desa'] as $path) {
            $this->get($path)->assertOk();
        }
        foreach (['sejarah', 'visi-misi', 'wilayah', 'galeri'] as $topic) {
            $this->get(route('public.topic', $topic))->assertOk();
        }
        $this->get('/desa/topik-tidak-ada')->assertNotFound();
    }

    public function test_authenticated_navigation_uses_their_role_and_keeps_report_routes_available(): void
    {
        $resident = User::factory()->create(['verification_status' => 'approved']);
        $resident->roles()->attach(Role::query()->where('slug', 'warga')->value('id'));
        $this->actingAs($resident)->get(route('home'))->assertRedirect(route('dashboard'));
        $this->get(route('public.home'))->assertOk()->assertSee('Pelayanan')->assertDontSee('Login')->assertDontSee('Daftar Warga');

        $secretary = User::factory()->create();
        $secretary->roles()->attach(Role::query()->where('slug', 'sekdes')->value('id'));
        $this->actingAs($secretary)->get(route('dashboard'))->assertOk()->assertSee('Pusat koordinasi laporan')->assertDontSee('Akun warga');
    }

    public function test_search_and_gallery_expose_only_published_content(): void
    {
        News::query()->create(['title' => 'Cipakat terbuka', 'slug' => 'cipakat-terbuka', 'body' => 'Informasi yang tersedia untuk warga.', 'published_at' => now()]);
        News::query()->create(['title' => 'Cipakat rahasia', 'slug' => 'cipakat-rahasia', 'body' => 'Konten draf.', 'published_at' => null]);
        $media = Media::query()->create([
            'path' => 'gallery/public.jpg', 'original_name' => 'public.jpg', 'mime_type' => 'image/jpeg', 'size_bytes' => 100,
        ]);
        Gallery::query()->create(['media_id' => $media->id, 'title' => 'Foto publik', 'is_published' => true]);
        Gallery::query()->create(['media_id' => $media->id, 'title' => 'Foto draf', 'is_published' => false]);

        $this->get(route('public.search', ['q' => 'Cipakat']))->assertSee('Cipakat terbuka')->assertDontSee('Cipakat rahasia');
        $this->get(route('public.index', 'galeri'))->assertSee('Foto publik')->assertDontSee('Foto draf');
        $this->get(route('public.search'))->assertOk();
        $this->get(route('public.search', ['q' => str_repeat('a', 101)]))->assertSessionHasErrors('q');
        $this->get(route('submissions.create'))->assertRedirect(route('login'));
    }

    public function test_resident_can_open_a_service_request_that_is_sent_directly_to_the_department(): void
    {
        $resident = User::factory()->create(['verification_status' => 'approved']);
        $resident->roles()->attach(Role::query()->where('slug', 'warga')->value('id'));
        $department = OfficialDepartment::query()->where('slug', 'pelayanan')->firstOrFail();
        $service = PublicService::query()->create([
            'department_id' => $department->id,
            'name' => 'Surat keterangan uji',
            'slug' => 'surat-keterangan-uji',
            'description' => 'Ajukan surat melalui formulir layanan warga.',
            'requirements' => ['Kartu keluarga'],
            'processing_time' => '1 hari kerja',
            'fee' => 0,
            'is_active' => true,
        ]);

        $this->actingAs($resident)->get(route('services.index'))
            ->assertOk()->assertSee('Ajukan layanan ini')->assertSee('Permohonan dikirim langsung kepada petugas bidang')->assertSee('Kartu keluarga')->assertDontSee('Login');
        $this->get(route('reports.create', ['category' => 'pelayanan', 'service' => $service->id]))
            ->assertOk()->assertSee('Permohonan layanan: '.$service->name)->assertSee('langsung kepada perangkat bidang')->assertSee('Kirim ke bidang pelayanan');
        $aspirationCategory = ReportCategory::query()->where('slug', 'aspirasi')->firstOrFail();
        $this->get(route('reports.create', ['type' => 'aspirasi']))
            ->assertOk()->assertSee('value="'.$aspirationCategory->id.'" data-slug="aspirasi" selected', false);
    }
}
