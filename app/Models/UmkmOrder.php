<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['order_number', 'buyer_id', 'owner_id', 'business_id', 'status', 'customer_name', 'customer_phone', 'delivery_address', 'customer_note', 'total', 'forwarded_by', 'forwarded_at'])]
class UmkmOrder extends Model
{
    public const STATUSES = ['pending_admin' => 'Menunggu Admin UMKM', 'forwarded' => 'Diteruskan ke pemilik', 'accepted' => 'Diterima pemilik', 'preparing' => 'Sedang disiapkan', 'ready' => 'Siap diserahkan', 'completed' => 'Selesai', 'rejected' => 'Tidak dapat dipenuhi', 'cancelled' => 'Dibatalkan'];

    protected function casts(): array
    {
        return ['forwarded_at' => 'datetime'];
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(UmkmBusiness::class, 'business_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(UmkmOrderItem::class, 'order_id');
    }
}
