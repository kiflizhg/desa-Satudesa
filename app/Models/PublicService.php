<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['department_id', 'name', 'slug', 'description', 'requirements', 'processing_time', 'fee', 'fee_note', 'is_active'])]
class PublicService extends Model
{
    use SoftDeletes;

    protected function casts(): array
    {
        return ['requirements' => 'array', 'is_active' => 'boolean'];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(OfficialDepartment::class, 'department_id');
    }
}
