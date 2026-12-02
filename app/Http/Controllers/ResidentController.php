<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Service;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ResidentController extends Controller
{
    public function marketplace(Request $request): View
    {
        abort_unless($request->user()->role === 'warga', 403);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', Rule::in(array_keys(Product::CATEGORIES))],
        ]);

        $products = Product::query()
            ->with('umkm')
            ->where('is_public', true)
            ->whereHas('umkm', fn (Builder $query): Builder => $query->where('status', 'approved'))
            ->when($filters['q'] ?? null, function (Builder $query, string $search): void {
                $query->where(function (Builder $productQuery) use ($search): void {
                    $productQuery->where('title', 'like', '%'.$search.'%')
                        ->orWhere('seller_name', 'like', '%'.$search.'%');
                });
            })
            ->when($filters['category'] ?? null, fn (Builder $query, string $category): Builder => $query->where('category', $category))
            ->latest('id')
            ->paginate(12)
            ->withQueryString();

        return view('resident-marketplace', ['products' => $products, 'categories' => Product::CATEGORIES]);
    }

    public function services(Request $request): View
    {
        abort_unless($request->user()->role === 'warga', 403);

        return view('resident-services', [
            'services' => Service::query()->with('department')->where('is_active', true)->whereHas('department', fn (Builder $query): Builder => $query->where('is_active', true))->orderBy('name')->get(),
        ]);
    }

    public function product(Request $request, Product $product): View
    {
        abort_unless($request->user()->role === 'warga', 403);
        abort_unless($product->is_public && $product->umkm()->where('status', 'approved')->exists(), 404);

        return view('resident-product', ['product' => $product->load('umkm')]);
    }
}
