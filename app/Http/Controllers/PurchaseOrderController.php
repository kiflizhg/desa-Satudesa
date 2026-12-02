<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\User;
use App\Notifications\StatusUpdated;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PurchaseOrderController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user->role === 'warga' || $user->managesUmkmOrders(), 403);
        $query = PurchaseOrder::query()->with(['items', 'umkm', 'buyer', 'owner']);
        if ($user->managesUmkmOrders()) {
            $mode = 'admin';
        } elseif ($user->role === 'warga') {
            if ($user->umkms()->where('status', 'approved')->exists()) {
                $query->where(function ($orders) use ($user): void {
                    $orders->where('buyer_id', $user->id)->orWhere('owner_id', $user->id);
                });
                $mode = 'account';
            } else {
                $query->where('buyer_id', $user->id);
                $mode = 'buyer';
            }
        } else {
            $query->where('owner_id', $user->id);
            $mode = 'seller';
        }

        return view('orders.index', ['orders' => $query->latest('id')->paginate(15), 'mode' => $mode]);
    }

    public function store(Request $request, Product $product): RedirectResponse
    {
        abort_unless($request->user()->role === 'warga', 403);
        $data = $request->validate([
            'quantity' => ['required', 'integer', 'between:1,100'],
            'payment_method' => ['required', Rule::in(['cash_on_delivery', 'bank_transfer', 'pickup'])],
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_phone' => ['required', 'string', 'max:30'],
            'delivery_address' => ['required', 'string', 'max:1000'],
            'customer_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $order = DB::transaction(function () use ($product, $request, $data): PurchaseOrder {
            $lockedProduct = Product::query()->with('umkm')->lockForUpdate()->findOrFail($product->id);
            abort_unless($lockedProduct->is_public && $lockedProduct->umkm?->status === 'approved', 404);
            abort_if($lockedProduct->umkm->owner_id === $request->user()->id, 403, 'Pemilik usaha tidak dapat memesan produknya sendiri.');
            if ($lockedProduct->stock < $data['quantity']) {
                throw ValidationException::withMessages(['quantity' => 'Stok produk tidak mencukupi.']);
            }
            $subtotal = $lockedProduct->price * $data['quantity'];
            $order = PurchaseOrder::query()->create([
                'order_number' => 'UMKM-'.now()->format('ymd').'-'.Str::upper(Str::random(8)),
                'buyer_id' => $request->user()->id,
                'owner_id' => $lockedProduct->umkm->owner_id,
                'umkm_id' => $lockedProduct->umkm_id,
                'status' => 'received',
                'payment_method' => $data['payment_method'],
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
            $order->owner->notify(new StatusUpdated('Pesanan baru '.$order->order_number.' masuk untuk '.$lockedProduct->title.'.', route('orders.index')));
            User::query()->where('role', 'admin_umkm')->get()->each(
                fn (User $admin): mixed => $admin->notify(new StatusUpdated('Pesanan baru '.$order->order_number.' masuk dari warga untuk '.$lockedProduct->umkm->name.'.', route('umkm-admin.orders'))),
            );

            return $order;
        });

        return redirect()->route('orders.index')->with('success', 'Pesanan '.$order->order_number.' berhasil dikirim ke pemilik usaha.');
    }

    public function update(Request $request, PurchaseOrder $purchaseOrder): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->managesUmkmOrders() || $purchaseOrder->owner_id === $user->id, 403);
        $data = $request->validate(['status' => ['required', Rule::in(array_keys(PurchaseOrder::STATUSES))]]);
        DB::transaction(function () use ($purchaseOrder, $data): void {
            $order = PurchaseOrder::query()->lockForUpdate()->with('items')->findOrFail($purchaseOrder->id);
            $transitions = ['received' => ['confirmed', 'cancelled'], 'confirmed' => ['preparing', 'cancelled'], 'preparing' => ['ready', 'cancelled'], 'ready' => ['completed', 'cancelled'], 'completed' => [], 'cancelled' => []];
            if (! in_array($data['status'], $transitions[$order->status] ?? [])) {
                throw ValidationException::withMessages(['status' => 'Tahap status pesanan tidak valid.']);
            }
            if ($data['status'] === 'cancelled') {
                foreach ($order->items as $item) {
                    if ($item->product_id) {
                        Product::query()->whereKey($item->product_id)->increment('stock', $item->quantity);
                    }
                }
            }
            $order->update($data);
            $order->buyer->notify(new StatusUpdated($order->order_number.': '.PurchaseOrder::STATUSES[$order->status], route('orders.index')));
        });

        return back()->with('success', 'Status pesanan diperbarui dan pembeli diberi kabar.');
    }
}
