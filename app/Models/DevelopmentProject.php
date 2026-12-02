<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['title', 'slug', 'location', 'description', 'budget', 'status', 'progress', 'year', 'media_id', 'is_published'])]
class DevelopmentProject extends Model
{
    use SoftDeletes;

    public function media(): BelongsTo
    {
        return $this->belongsTo(Media::class);
    }
}
