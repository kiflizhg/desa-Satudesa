<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'slug', 'is_active'])]
class UmkmProductCategory extends Model
{
    public function products(): HasMany
    {
        return $this->hasMany(UmkmProduct::class, 'category_id');
    }
}
