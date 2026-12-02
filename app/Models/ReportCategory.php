<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'slug', 'default_department_slug', 'is_active', 'sort_order'])]
class ReportCategory extends Model
{
    public function reports(): HasMany
    {
        return $this->hasMany(Report::class, 'category_id');
    }
}
