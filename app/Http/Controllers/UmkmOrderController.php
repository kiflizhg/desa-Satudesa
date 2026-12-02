<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUmkmOrderRequest;
use App\Models\UmkmBusiness;
use App\Models\UmkmOrder;
use App\Models\UmkmProduct;
use App\Services\UmkmOrderWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UmkmOrderController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $isAdmin = $user->hasPermission('umkm.manage');
        $isOwner = $user->hasRole('warga') && UmkmBusiness::query()->where('owner_id', $user->id)->exists();
        abort_unless($isAdmin || $isOwner || $user->hasRole('warga'), 403);

        $orders = UmkmOrder::query()->with(['buyer', 'owner', 'business', 'items'])
            ->when(! $isAdmin && $isOwner, fn ($query) => $query->where(fn ($orders) => $orders
                ->where(fn ($ownedOrders) => $ownedOrders->where('owner_id', $user->id)->where('status', '!=', 'pending_admin'))
                ->orWhere('buyer_id', $user->id)))
            ->when(! $isAdmin && ! $isOwner && $user->hasRole('warga'), fn ($query) => $query->where('buyer_id', $user->id))
            ->latest('id')->paginate(20);

        $businesses = $isAdmin || $isOwner
            ? UmkmBusiness::query()->when(! $isAdmin, fn ($query) => $query->where('owner_id', $user->id))
                ->withSum(['orders as completed_sales' => fn ($query) => $query->where('status', 'completed')], 'total')
                ->withCount(['orders as completed_order_count' => fn ($query) => $query->where('status', 'completed')])->get()
            : collect();

        return view('umkm-orders.index', ['orders' => $orders, 'businesses' => $businesses, 'isAdmin' => $isAdmin, 'isOwner' => $isOwner]);
    }

    public function store(StoreUmkmOrderRequest $request, UmkmProduct $product, UmkmOrderWorkflowService $workflow): RedirectResponse
    {
        $order = $workflow->placeOrder($request->user(), $product, $request->validated());

        return redirect()->route('umkm-orders.index')->with('success', 'Pesanan '.$order->order_number.' telah dikirim untuk diperiksa Admin UMKM.');
    }

    public function forward(Request $request, UmkmOrder $order, UmkmOrderWorkflowService $workflow): RedirectResponse
    {
        $workflow->forwardOrder($request->user(), $order);

        return back()->with('success', 'Pesanan diteruskan kepada pemilik usaha.');
    }

    public function updateStatus(Request $request, UmkmOrder $order, UmkmOrderWorkflowService $workflow): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(array_keys(UmkmOrder::STATUSES))]]);
        $workflow->updateOwnerStatus($request->user(), $order, $data['status']);

        return back()->with('success', 'Status pesanan diperbarui.');
    }
}
