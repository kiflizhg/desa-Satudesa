<?php

namespace App\Services;

use App\Models\UmkmOrder;
use App\Models\UmkmProduct;
use App\Models\User;
use App\Notifications\PortalNotice;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class UmkmOrderWorkflowService
{
    /** @param array{quantity: int, customer_name: string, customer_phone: string, delivery_address: string, customer_note?: ?string} $data */
    public function placeOrder(User $buyer, UmkmProduct $product, array $data): UmkmOrder
    {
        if (! $buyer->isVerifiedResident()) {
            throw ValidationException::withMessages(['account' => 'Akun warga harus disetujui sebelum memesan.']);
        }

        return DB::transaction(function () use ($buyer, $product, $data): UmkmOrder {
            $lockedProduct = UmkmProduct::query()->with('business.owner')->lockForUpdate()->findOrFail($product->id);
            $business = $lockedProduct->business;
            if ($lockedProduct->status !== 'published' || $business->status !== 'approved') {
                throw ValidationException::withMessages(['product' => 'Produk ini tidak tersedia untuk dipesan.']);
            }
            if ($business->owner_id === $buyer->id) {
                throw ValidationException::withMessages(['product' => 'Pemilik usaha tidak dapat memesan produknya sendiri.']);
            }
            if ($lockedProduct->stock < $data['quantity']) {
                throw ValidationException::withMessages(['quantity' => 'Stok produk tidak mencukupi.']);
            }

            $subtotal = $lockedProduct->price * $data['quantity'];
            $order = UmkmOrder::query()->create([
                'order_number' => 'CPK-'.now()->format('ymd').'-'.Str::upper(Str::random(8)),
                'buyer_id' => $buyer->id,
                'owner_id' => $business->owner_id,
                'business_id' => $business->id,
                'status' => 'pending_admin',
                'customer_name' => $data['customer_name'],
                'customer_phone' => $data['customer_phone'],
                'delivery_address' => $data['delivery_address'],
                'customer_note' => $data['customer_note'] ?? null,
                'total' => $subtotal,
            ]);
            $order->items()->create([
                'product_id' => $lockedProduct->id,
                'product_name' => $lockedProduct->title,
                'unit_price' => $lockedProduct->price,
                'quantity' => $data['quantity'],
                'subtotal' => $subtotal,
            ]);
            $lockedProduct->decrement('stock', $data['quantity']);

            User::query()->whereHas('roles', fn ($query) => $query->where('roles.slug', 'admin_umkm'))->get()
                ->each(fn (User $admin): mixed => $admin->notify(new PortalNotice('Pesanan '.$order->order_number.' menunggu diteruskan ke pemilik usaha.', route('umkm-admin.index'))));

            return $order->load('items');
        });
    }

    public function forwardOrder(User $admin, UmkmOrder $order): UmkmOrder
    {
        if (! $admin->hasRole('admin_umkm') || ! $admin->hasPermission('umkm.manage') || $order->status !== 'pending_admin') {
            throw ValidationException::withMessages(['order' => 'Pesanan ini tidak dapat diteruskan oleh akun Anda.']);
        }

        $order->update(['status' => 'forwarded', 'forwarded_by' => $admin->id, 'forwarded_at' => now()]);
        $order->owner->notify(new PortalNotice('Pesanan baru '.$order->order_number.' dari '.$order->customer_name.' menunggu keputusan Anda.', route('umkm-orders.index')));
        $order->buyer->notify(new PortalNotice('Pesanan '.$order->order_number.' telah diteruskan ke pemilik usaha.', route('umkm-orders.index')));

        return $order->fresh();
    }

    public function updateOwnerStatus(User $owner, UmkmOrder $order, string $status): UmkmOrder
    {
        if ($order->owner_id !== $owner->id || ! $owner->hasPermission('umkm.own.manage')) {
            throw ValidationException::withMessages(['order' => 'Anda tidak memiliki hak untuk mengubah pesanan ini.']);
        }

        $transitions = ['forwarded' => ['accepted', 'rejected'], 'accepted' => ['preparing', 'rejected'], 'preparing' => ['ready'], 'ready' => ['completed']];
        if (! in_array($status, $transitions[$order->status] ?? [], true)) {
            throw ValidationException::withMessages(['status' => 'Tahap pesanan tidak sesuai.']);
        }

        DB::transaction(function () use ($order, $status): void {
            $locked = UmkmOrder::query()->lockForUpdate()->findOrFail($order->id);
            if ($locked->status !== $order->status) {
                throw ValidationException::withMessages(['status' => 'Pesanan baru saja berubah. Muat ulang halaman.']);
            }
            $locked->update(['status' => $status]);
            if ($status === 'rejected') {
                foreach ($locked->items()->whereNotNull('product_id')->get() as $item) {
                    UmkmProduct::query()->whereKey($item->product_id)->increment('stock', $item->quantity);
                }
            }
            $locked->buyer->notify(new PortalNotice('Pesanan '.$locked->order_number.': '.UmkmOrder::STATUSES[$status].'.', route('umkm-orders.index')));
        });

        return $order->fresh();
    }
}
