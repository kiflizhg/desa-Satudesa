<?php

namespace App\Models;

use Database\Factories\DevelopmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['title', 'location', 'description', 'budget', 'status', 'progress', 'year', 'image_path', 'is_public'])]
class Development extends Model
{
    /** @use HasFactory<DevelopmentFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['budget' => 'integer', 'progress' => 'integer', 'year' => 'integer', 'is_public' => 'boolean'];
    }
}
