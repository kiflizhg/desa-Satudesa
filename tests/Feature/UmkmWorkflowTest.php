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

class UmkmWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AccessControlSeeder::class);
    }

    public function test_approved_resident_registers_business_and_umkm_admin_decides_it(): void
    {
        $resident = $this->userWithRole('warga', ['verification_status' => 'approved']);
        $admin = $this->userWithRole('admin_umkm');
        $category = UmkmCategory::query()->where('slug', 'makanan')->firstOrFail();

        $this->actingAs($resident)->post(route('umkms.store'), $this->businessInput($category->id))
            ->assertRedirect()->assertSessionHasNoErrors();

        $business = UmkmBusiness::query()->sole();
        $this->assertSame($resident->id, $business->owner_id);
        $this->assertSame('pending_review', $business->status);
        $this->assertSame('https://instagram.com/warung', $business->social_links['instagram']);
        $this->assertDatabaseHas('umkm_registrations', ['business_id' => $business->id, 'status' => 'pending']);

        $this->actingAs($admin)->patch(route('umkm-admin.review', $business->registration), [
            'status' => 'approved',
            'review_note' => null,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('umkm_businesses', ['id' => $business->id, 'status' => 'approved']);
        $this->assertDatabaseHas('umkm_registrations', ['business_id' => $business->id, 'reviewed_by' => $admin->id, 'status' => 'approved']);
    }

    public function test_unverified_resident_cannot_register_and_non_umkm_admin_cannot_review(): void
    {
        $resident = $this->userWithRole('warga', ['verification_status' => 'pending']);
        $sekdes = $this->userWithRole('sekdes');
        $category = UmkmCategory::query()->where('slug', 'makanan')->firstOrFail();

        $this->actingAs($resident)->post(route('umkms.store'), $this->businessInput($category->id))
            ->assertSessionHasErrors('account');
        $this->assertDatabaseCount('umkm_businesses', 0);

        $business = $this->approvedBusiness($resident, $category);
        $this->actingAs($sekdes)->patch(route('umkm-admin.review', $business->registration), [
            'status' => 'rejected',
            'review_note' => 'Tidak diizinkan.',
        ])->assertForbidden();
    }

    public function test_owner_can_submit_product_for_moderation_and_admin_umkm_can_publish_it(): void
    {
        $owner = $this->userWithRole('warga', ['verification_status' => 'approved']);
        $admin = $this->userWithRole('admin_umkm');
        $business = $this->approvedBusiness($owner, UmkmCategory::query()->where('slug', 'makanan')->firstOrFail());
        $category = UmkmProductCategory::query()->where('slug', 'makanan')->firstOrFail();

        $this->actingAs($owner)->post(route('business-products.store'), $this->productInput($business->id, $category->id))
            ->assertRedirect()->assertSessionHasNoErrors();

        $product = UmkmProduct::query()->sole();
        $this->assertSame('pending_review', $product->status);
        $this->actingAs($admin)->patch(route('umkm-admin.products.moderate', $product), [
            'status' => 'published',
            'moderation_note' => null,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('umkm_products', ['id' => $product->id, 'status' => 'published', 'moderated_by' => $admin->id]);
    }

    public function test_resident_cannot_manage_another_owners_business_or_products(): void
    {
        $owner = $this->userWithRole('warga', ['verification_status' => 'approved']);
        $otherResident = $this->userWithRole('warga', ['verification_status' => 'approved']);
        $category = UmkmCategory::query()->where('slug', 'makanan')->firstOrFail();
        $business = $this->approvedBusiness($owner, $category);
        $productCategory = UmkmProductCategory::query()->where('slug', 'makanan')->firstOrFail();
        $product = $business->products()->create([
            'category_id' => $productCategory->id,
            'title' => 'Produk pemilik',
            'slug' => 'produk-pemilik',
            'description' => 'Deskripsi produk.',
            'price' => 10000,
            'stock' => 2,
            'unit' => 'bungkus',
            'status' => 'pending_review',
        ]);

        $this->actingAs($otherResident)->patch(route('umkms.update', $business), $this->businessInput($category->id))
            ->assertSessionHasErrors('business');
        $this->post(route('business-products.store'), $this->productInput($business->id, $productCategory->id))
            ->assertSessionHasErrors('business_id');
        $this->patch(route('business-products.update', $product), $this->productInput($business->id, $productCategory->id))
            ->assertSessionHasErrors('business_id');
    }

    /** @param array<string, mixed> $attributes */
    private function userWithRole(string $slug, array $attributes = []): User
    {
        $user = User::factory()->create($attributes);
        $user->roles()->attach(Role::query()->where('slug', $slug)->value('id'));

        return $user->refresh();
    }

    private function approvedBusiness(User $owner, UmkmCategory $category): UmkmBusiness
    {
        $business = UmkmBusiness::query()->create([
            'owner_id' => $owner->id,
            'category_id' => $category->id,
            'name' => 'Warung Uji',
            'slug' => 'warung-uji-'.$owner->id,
            'description' => 'Usaha pengujian.',
            'phone' => '08123456789',
            'address' => 'Desa Cipakat',
            'social_links' => ['instagram' => 'https://instagram.com/warung'],
            'status' => 'approved',
        ]);
        $business->registration()->create(['status' => 'approved', 'submitted_at' => now(), 'reviewed_at' => now()]);

        return $business;
    }

    /** @return array<string, mixed> */
    private function businessInput(int $categoryId): array
    {
        return [
            'name' => 'Warung Baru',
            'category_id' => $categoryId,
            'description' => 'Deskripsi usaha untuk proses pengajuan.',
            'phone' => '08123456789',
            'address' => 'Desa Cipakat',
            'social_links' => ['instagram' => 'https://instagram.com/warung'],
        ];
    }

    /** @return array<string, mixed> */
    private function productInput(int $businessId, int $categoryId): array
    {
        return [
            'business_id' => $businessId,
            'category_id' => $categoryId,
            'title' => 'Produk Warga',
            'description' => 'Deskripsi produk untuk penjualan.',
            'price' => 15000,
            'stock' => 4,
            'unit' => 'bungkus',
        ];
    }
}
