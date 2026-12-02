<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['order_number', 'buyer_id', 'owner_id', 'umkm_id', 'status', 'payment_method', 'customer_name', 'customer_phone', 'delivery_address', 'customer_note', 'total'])]
class PurchaseOrder extends Model
{
    public const STATUSES = ['received' => 'Pesanan diterima', 'confirmed' => 'Dikonfirmasi', 'preparing' => 'Sedang disiapkan', 'ready' => 'Siap dikirim/diambil', 'completed' => 'Selesai', 'cancelled' => 'Dibatalkan'];

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function umkm(): BelongsTo
    {
        return $this->belongsTo(Umkm::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class);
    }
}
