<?php

namespace Tests\Feature;

use App\Models\News;
use App\Models\VillageProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_renders_database_content_for_cipakat(): void
    {
        VillageProfile::factory()->create(['name' => 'Desa Cipakat', 'tagline' => 'Maju bersama warga']);
        News::query()->create([
            'title' => 'Kabar Warga Cipakat',
            'slug' => 'kabar-warga-cipakat',
            'excerpt' => 'Kabar terbaru.',
            'body' => 'Isi informasi untuk warga.',
            'published_at' => now(),
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Maju bersama warga')
            ->assertSee('Kabar Warga Cipakat')
            ->assertSee('Desa Cipakat')
            ->assertDontSee('Pilih Desa');
    }
}
