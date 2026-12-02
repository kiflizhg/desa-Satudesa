<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['owner_id', 'category_id', 'name', 'slug', 'description', 'phone', 'address', 'social_links', 'status', 'cover_media_id'])]
class UmkmBusiness extends Model
{
    use SoftDeletes;

    protected function casts(): array
    {
        return ['social_links' => 'array'];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(UmkmCategory::class, 'category_id');
    }

    public function registration(): HasOne
    {
        return $this->hasOne(UmkmRegistration::class, 'business_id');
    }

    public function products(): HasMany
    {
        return $this->hasMany(UmkmProduct::class, 'business_id');
    }

    public function cover(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'cover_media_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(UmkmOrder::class, 'business_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(UmkmMessage::class, 'business_id');
    }

    public function latestMessage(): HasOne
    {
        return $this->hasOne(UmkmMessage::class, 'business_id')->latestOfMany();
    }
}
