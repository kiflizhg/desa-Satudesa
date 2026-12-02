<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['uploaded_by', 'disk', 'path', 'original_name', 'mime_type', 'size_bytes', 'alt_text', 'collection'])]
class Media extends Model
{
    use SoftDeletes;

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function cmsSections(): HasMany
    {
        return $this->hasMany(CmsSection::class);
    }

    public function villageProfiles(): HasMany
    {
        return $this->hasMany(VillageProfile::class, 'logo_media_id');
    }

    public function news(): HasMany
    {
        return $this->hasMany(News::class);
    }

    public function announcements(): HasMany
    {
        return $this->hasMany(Announcement::class);
    }

    public function galleries(): HasMany
    {
        return $this->hasMany(Gallery::class);
    }
}
