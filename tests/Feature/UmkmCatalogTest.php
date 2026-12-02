<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\UmkmBusiness;
use App\Models\UmkmCategory;
use App\Models\UmkmProduct;
use App\Models\UmkmProductCategory;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UmkmCatalogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AccessControlSeeder::class);
    }

    public function test_business_catalog_uses_approved_database_entries_and_hides_pending_entries(): void
    {
        $approvedBusiness = $this->business('Toko Anyaman Cipakat', 'approved');
        $pendingBusiness = $this->business('Usaha Menunggu Pemeriksaan', 'pending_review');

        $this->get(route('public.index', 'umkm'))
            ->assertOk()
            ->assertSee('Toko Anyaman Cipakat')
            ->assertSee('Disetujui Admin UMKM')
            ->assertSee('Sertifikasi:')
            ->assertDontSee('Usaha Menunggu Pemeriksaan');

        $this->get(route('public.show', ['umkm', $approvedBusiness->id]))
            ->assertOk()->assertSee('Persetujuan:')->assertSee('Sertifikasi:');
        $this->get(route('public.show', ['umkm', $pendingBusiness->id]))->assertNotFound();
    }

    public function test_product_and_service_catalog_only_shows_published_items_for_approved_businesses(): void
    {
        $approvedBusiness = $this->business('Bengkel Sepeda Cipakat', 'approved', 'Jasa');
        $pendingBusiness = $this->business('Jasa Menunggu Persetujuan', 'pending_review', 'Jasa');
        $productCategory = UmkmProductCategory::query()->where('slug', 'jasa')->firstOrFail();
        $published = $this->product($approvedBusiness, $productCategory, 'Servis sepeda ringan', 'published');
        $this->product($approvedBusiness, $productCategory, 'Servis belum diterbitkan', 'pending_review');
        $this->product($pendingBusiness, $productCategory, 'Servis usaha belum disetujui', 'published');

        $this->get(route('public.index', 'produk'))
            ->assertOk()
            ->assertSee('Servis sepeda ringan')
            ->assertSee('Bengkel Sepeda Cipakat')
            ->assertSee('Diterbitkan')
            ->assertDontSee('Servis belum diterbitkan')
            ->assertDontSee('Servis usaha belum disetujui');

        $this->get(route('public.show', ['produk', $published->id]))
            ->assertOk()->assertSee('Bengkel Sepeda Cipakat')->assertSee('Masuk untuk membeli');
    }

    public function test_catalog_search_and_category_filter_return_matching_database_records(): void
    {
        $foodBusiness = $this->business('Dapur Cipakat', 'approved', 'Makanan');
        $craftBusiness = $this->business('Anyaman Cipakat', 'approved', 'Kerajinan');

        $this->get(route('public.index', ['section' => 'umkm', 'q' => 'Dapur', 'category' => 'makanan']))
            ->assertOk()->assertSee('Dapur Cipakat')->assertDontSee('Anyaman Cipakat');
        $this->get(route('public.index', ['section' => 'umkm', 'category' => 'kerajinan']))
            ->assertOk()->assertSee('Anyaman Cipakat')->assertDontSee('Dapur Cipakat');
    }

    public function test_empty_catalog_explains_that_only_real_approved_data_is_shown(): void
    {
        $this->get(route('public.index', 'umkm'))
            ->assertOk()->assertSee('Belum ada usaha disetujui yang dapat ditampilkan')->assertSee('Data katalog aktual');
        $this->get(route('public.index', 'produk'))
            ->assertOk()->assertSee('Belum ada produk atau jasa yang diterbitkan');
    }

    private function business(string $name, string $status, string $categorySlug = 'kerajinan'): UmkmBusiness
    {
        $owner = User::factory()->create();
        $owner->roles()->attach(Role::query()->where('slug', 'warga')->value('id'));
        $category = UmkmCategory::query()->where('slug', str($categorySlug)->slug()->toString())->firstOrFail();

        return UmkmBusiness::query()->create([
            'owner_id' => $owner->id,
            'category_id' => $category->id,
            'name' => $name,
            'slug' => str($name)->slug().'-'.$owner->id,
            'description' => 'Informasi usaha yang diisi oleh pemilik usaha.',
            'phone' => '081234567890',
            'address' => 'Desa Cipakat',
            'status' => $status,
        ]);
    }

    private function product(UmkmBusiness $business, UmkmProductCategory $category, string $title, string $status): UmkmProduct
    {
        return UmkmProduct::query()->create([
            'business_id' => $business->id,
            'category_id' => $category->id,
            'title' => $title,
            'slug' => str($title)->slug().'-'.$business->id,
            'description' => 'Rincian yang diisi pemilik usaha.',
            'price' => 25000,
            'stock' => 4,
            'unit' => 'layanan',
            'status' => $status,
            'published_at' => $status === 'published' ? now() : null,
        ]);
    }
}
