<?php

namespace App\Models;

use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['umkm_id', 'title', 'category', 'description', 'seller_name', 'phone', 'address', 'price', 'stock', 'unit', 'image_path', 'is_public'])]
class Product extends Model
{
    public const CATEGORIES = ['makanan' => 'Makanan & Minuman', 'kerajinan' => 'Kerajinan', 'pertanian' => 'Pertanian', 'fashion' => 'Fashion', 'lainnya' => 'Lainnya'];

    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    public function umkm(): BelongsTo
    {
        return $this->belongsTo(Umkm::class);
    }

    protected function casts(): array
    {
        return ['price' => 'integer', 'stock' => 'integer', 'is_public' => 'boolean'];
    }
}
