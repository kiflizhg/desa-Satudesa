<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\Role;
use App\Models\UmkmBusiness;
use App\Models\UmkmCategory;
use App\Models\UmkmOrder;
use App\Models\UmkmProduct;
use App\Models\UmkmProductCategory;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UmkmOrderWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AccessControlSeeder::class);
    }

    public function test_admin_forwards_resident_order_to_business_owner_and_tracks_completed_sales(): void
    {
        $buyer = $this->userWithRole('warga', ['verification_status' => 'approved']);
        $owner = $this->userWithRole('warga', ['verification_status' => 'approved']);
        $admin = $this->userWithRole('admin_umkm');
        $category = UmkmCategory::query()->where('slug', 'makanan')->firstOrFail();
        $productCategory = UmkmProductCategory::query()->where('slug', 'makanan')->firstOrFail();
        $business = UmkmBusiness::query()->create([
            'owner_id' => $owner->id,
            'category_id' => $category->id,
            'name' => 'Warung Cipakat',
            'slug' => 'warung-cipakat',
            'description' => 'Usaha warga.',
            'phone' => '08123456789',
            'address' => 'Desa Cipakat',
            'status' => 'approved',
        ]);
        $product = $business->products()->create([
            'category_id' => $productCategory->id,
            'title' => 'Sale Pisang',
            'slug' => 'sale-pisang',
            'description' => 'Produk lokal.',
            'price' => 12000,
            'stock' => 5,
            'unit' => 'bungkus',
            'status' => 'published',
        ]);

        $this->get(route('public.show', ['produk', $product->id]))->assertOk()->assertSee('Masuk untuk membeli');
        $this->actingAs($buyer)->get(route('public.show', ['produk', $product->id]))->assertOk()->assertSee('Beli produk ini');

        $this->actingAs($buyer)->post(route('umkm-orders.store', $product), [
            'quantity' => 2,
            'customer_name' => $buyer->name,
            'customer_phone' => '081111111111',
            'delivery_address' => 'Kampung Cipakat',
        ])->assertRedirect(route('umkm-orders.index'))->assertSessionHasNoErrors();

        $order = UmkmOrder::query()->sole();
        $this->assertSame('pending_admin', $order->status);
        $this->assertDatabaseHas('umkm_products', ['id' => $product->id, 'stock' => 3]);
        $this->actingAs($owner)->get(route('umkm-orders.index'))->assertSee('0 pesanan')->assertDontSee('Menunggu Admin UMKM');
        $this->actingAs($admin)->get(route('umkm-admin.index'))->assertOk()->assertSee($order->order_number);

        $this->actingAs($admin)->patch(route('umkm-admin.orders.forward', $order))
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('forwarded', $order->fresh()->status);
        $this->actingAs($buyer)->patch(route('umkm-admin.orders.forward', $order))->assertForbidden();

        foreach (['accepted', 'preparing', 'ready', 'completed'] as $status) {
            $this->actingAs($owner)->patch(route('umkm-orders.status', $order), ['status' => $status])
                ->assertRedirect()->assertSessionHasNoErrors();
            $order->refresh();
        }

        $this->assertSame('completed', $order->status);
        $this->actingAs($owner)->get(route('umkm-orders.index'))
            ->assertOk()->assertSee('Rp 24.000')->assertSee('1 transaksi');
        $this->actingAs($buyer)->get(route('umkm-orders.index'))->assertSee('Pesanan saya');
    }

    public function test_only_verified_resident_can_order_published_products(): void
    {
        $owner = $this->userWithRole('warga', ['verification_status' => 'approved']);
        $unverifiedBuyer = $this->userWithRole('warga');
        $business = UmkmBusiness::query()->create([
            'owner_id' => $owner->id,
            'category_id' => UmkmCategory::query()->where('slug', 'makanan')->value('id'),
            'name' => 'Toko Uji',
            'slug' => 'toko-uji',
            'description' => 'Usaha warga.',
            'phone' => '08123456789',
            'address' => 'Desa Cipakat',
            'status' => 'approved',
        ]);
        $product = $business->products()->create([
            'category_id' => UmkmProductCategory::query()->where('slug', 'makanan')->value('id'),
            'title' => 'Kue Uji',
            'slug' => 'kue-uji',
            'description' => 'Produk lokal.',
            'price' => 5000,
            'stock' => 2,
            'unit' => 'buah',
            'status' => 'published',
        ]);

        $this->actingAs($unverifiedBuyer)->post(route('umkm-orders.store', $product), [
            'quantity' => 1,
            'customer_name' => 'Warga Uji',
            'customer_phone' => '081111111111',
            'delivery_address' => 'Desa Cipakat',
        ])->assertForbidden();
        $this->assertDatabaseCount('umkm_orders', 0);
    }

    public function test_uploaded_product_photo_is_visible_after_moderation_and_verified_residents_can_buy(): void
    {
        Storage::fake('public');
        $owner = $this->userWithRole('warga', ['verification_status' => 'approved']);
        $admin = $this->userWithRole('admin_umkm');
        $buyer = $this->userWithRole('warga', ['verification_status' => 'approved']);
        $business = UmkmBusiness::query()->create([
            'owner_id' => $owner->id,
            'category_id' => UmkmCategory::query()->where('slug', 'makanan')->value('id'),
            'name' => 'Warung Foto Uji',
            'slug' => 'warung-foto-uji',
            'description' => 'Usaha warga untuk pengujian foto dan pembelian.',
            'phone' => '08123456789',
            'address' => 'Desa Cipakat',
            'status' => 'approved',
        ]);
        $photo = UploadedFile::fake()->image('sale-pisang.webp');

        $this->actingAs($owner)->post(route('business-products.store'), [
            'business_id' => $business->id,
            'category_id' => UmkmProductCategory::query()->where('slug', 'makanan')->value('id'),
            'title' => 'Sale Pisang Foto Uji',
            'description' => 'Sale pisang buatan warga.',
            'price' => 12000,
            'stock' => 5,
            'unit' => 'bungkus',
            'image' => $photo,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $product = UmkmProduct::query()->sole();
        $this->assertSame('pending_review', $product->status);
        $media = Media::query()->findOrFail($product->media_id);
        Storage::disk('public')->assertExists($media->path);
        $this->actingAs($owner)->get(route('business-products.index'))->assertOk()->assertSee($media->path);
        $this->actingAs($admin)->get(route('umkm-admin.index'))->assertOk()->assertSee($media->path);
        $this->get(route('public.index', 'produk'))->assertOk()->assertDontSee('Sale Pisang Foto Uji');

        $this->actingAs($admin)->patch(route('umkm-admin.products.moderate', $product), [
            'status' => 'published',
            'moderation_note' => null,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->get(route('public.index', 'produk'))
            ->assertOk()
            ->assertSee($media->path)
            ->assertSee('Lihat & beli');
        auth()->logout();
        $this->get(route('public.show', ['produk', $product->id]))
            ->assertOk()
            ->assertSee($media->path)
            ->assertSee('Masuk untuk membeli');

        $this->actingAs($buyer)->get(route('public.show', ['produk', $product->id]))
            ->assertOk()
            ->assertSee('Beli produk ini')
            ->assertSee('Buat pesanan');
        $this->post(route('umkm-orders.store', $product), [
            'quantity' => 1,
            'customer_name' => $buyer->name,
            'customer_phone' => '081234567890',
            'delivery_address' => 'Desa Cipakat',
        ])->assertRedirect(route('umkm-orders.index'))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('umkm_order_items', ['product_id' => $product->id, 'quantity' => 1]);
    }

    /** @param array<string, mixed> $attributes */
    private function userWithRole(string $slug, array $attributes = []): User
    {
        $user = User::factory()->create($attributes);
        $user->roles()->attach(Role::query()->where('slug', $slug)->value('id'));

        return $user->refresh();
    }
}
