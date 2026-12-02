<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'slug', 'is_active'])]
class UmkmCategory extends Model
{
    public function businesses(): HasMany
    {
        return $this->hasMany(UmkmBusiness::class, 'category_id');
    }
}
