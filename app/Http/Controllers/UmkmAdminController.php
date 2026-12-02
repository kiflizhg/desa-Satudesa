<?php

namespace App\Http\Controllers;

use App\Http\Requests\ModerateUmkmProductRequest;
use App\Http\Requests\ReviewUmkmRegistrationRequest;
use App\Models\UmkmBusiness;
use App\Models\UmkmCategory;
use App\Models\UmkmOrder;
use App\Models\UmkmProduct;
use App\Models\UmkmProductCategory;
use App\Models\UmkmRegistration;
use App\Services\UmkmWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class UmkmAdminController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->hasPermission('umkm.manage'), 403);

        return view('umkm-admin.index', [
            'registrations' => UmkmRegistration::query()->whereHas('business')->with('business.owner', 'business.category')
                ->whereIn('status', ['pending', 'revision_requested'])->latest('submitted_at')->paginate(15),
            'businesses' => UmkmBusiness::query()->with('owner', 'category')->latest('id')->paginate(15, ['*'], 'usaha'),
            'productCategories' => UmkmProductCategory::query()->orderBy('name')->get(),
            'pendingProducts' => UmkmProduct::query()->whereHas('business')->with('business.owner', 'category', 'media')->where('status', 'pending_review')->latest()->paginate(15, ['*'], 'produk'),
            'pendingOrders' => UmkmOrder::query()->whereHas('business')->with(['buyer', 'owner', 'business', 'items'])->where('status', 'pending_admin')->latest()->paginate(10, ['*'], 'pesanan'),
        ]);
    }

    public function review(ReviewUmkmRegistrationRequest $request, UmkmRegistration $registration, UmkmWorkflowService $workflow): RedirectResponse
    {
        $workflow->reviewRegistration($request->user(), $registration, $request->validated('status'), $request->validated('review_note'));

        return back()->with('success', 'Keputusan pendaftaran UMKM tersimpan.');
    }

    public function moderateProduct(ModerateUmkmProductRequest $request, UmkmProduct $product, UmkmWorkflowService $workflow): RedirectResponse
    {
        $workflow->moderateProduct($request->user(), $product, $request->validated('status'), $request->validated('moderation_note'));

        return back()->with('success', 'Status publikasi produk diperbarui.');
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('umkm.manage'), 403);
        $data = $request->validate([
            'kind' => ['required', 'in:business,product'],
            'name' => ['required', 'string', 'max:100'],
        ]);
        $categoryModel = $data['kind'] === 'business' ? UmkmCategory::class : UmkmProductCategory::class;
        $categoryModel::query()->firstOrCreate(
            ['slug' => Str::slug($data['name'])],
            ['name' => $data['name'], 'is_active' => true],
        );

        return back()->with('success', 'Kategori produk berhasil ditambahkan.');
    }
}
