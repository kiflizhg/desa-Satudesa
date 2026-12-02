<?php

namespace App\Models;

use Database\Factories\UmkmFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['owner_id', 'name', 'slug', 'category', 'description', 'owner_name', 'phone', 'address', 'image_path', 'status', 'review_note', 'reviewed_by'])]
class Umkm extends Model
{
    public const CATEGORIES = ['makanan' => 'Makanan & Minuman', 'kerajinan' => 'Kerajinan', 'pertanian' => 'Pertanian', 'fashion' => 'Fashion', 'jasa' => 'Jasa', 'lainnya' => 'Lainnya'];

    /** @use HasFactory<UmkmFactory> */
    use HasFactory;

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class);
    }
}
