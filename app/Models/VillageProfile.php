<?php

namespace App\Models;

use Database\Factories\VillageProfileFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['name', 'district', 'regency', 'province', 'tagline', 'description', 'vision', 'missions', 'address', 'phone', 'email', 'logo_media_id'])]
class VillageProfile extends Model
{
    /** @use HasFactory<VillageProfileFactory> */
    use HasFactory;

    public function logo(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'logo_media_id');
    }

    protected function casts(): array
    {
        return ['missions' => 'array'];
    }
}
