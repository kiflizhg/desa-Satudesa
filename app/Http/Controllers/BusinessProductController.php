<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUmkmProductRequest;
use App\Models\Media;
use App\Models\UmkmBusiness;
use App\Models\UmkmProduct;
use App\Models\UmkmProductCategory;
use App\Services\UmkmWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BusinessProductController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->hasPermission('products.own.manage'), 403);

        return view('business-products.index', [
            'businesses' => UmkmBusiness::query()->where('owner_id', $request->user()->id)->where('status', 'approved')
                ->with(['products.category', 'products.media'])->orderBy('name')->get(),
            'categories' => UmkmProductCategory::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(StoreUmkmProductRequest $request, UmkmWorkflowService $workflow): RedirectResponse
    {
        $data = $request->safe()->except('image');
        $product = $workflow->addOwnedProduct(
            $request->user(),
            UmkmBusiness::query()->findOrFail($request->integer('business_id')),
            $data,
        );

        if ($request->hasFile('image')) {
            $product->update(['media_id' => $this->storeMedia($request, 'umkm-products')]);
        }

        return back()->with('success', 'Produk dikirim kepada Admin UMKM untuk dimoderasi.');
    }

    public function update(StoreUmkmProductRequest $request, UmkmProduct $product, UmkmWorkflowService $workflow): RedirectResponse
    {
        $workflow->updateOwnedProduct($request->user(), $product, $request->safe()->except(['image', 'business_id']));

        if ($request->hasFile('image')) {
            $product->update(['media_id' => $this->storeMedia($request, 'umkm-products')]);
        }

        return back()->with('success', 'Perubahan produk dikirim untuk dimoderasi ulang.');
    }

    private function storeMedia(StoreUmkmProductRequest $request, string $collection): int
    {
        $file = $request->file('image');
        $path = $file->store($collection, 'public');

        return Media::query()->create([
            'uploaded_by' => $request->user()->id,
            'disk' => 'public',
            'path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
            'size_bytes' => $file->getSize(),
            'alt_text' => null,
            'collection' => $collection,
        ])->id;
    }
}
