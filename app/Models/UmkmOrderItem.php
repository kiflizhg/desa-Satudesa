<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['order_id', 'product_id', 'product_name', 'unit_price', 'quantity', 'subtotal'])]
class UmkmOrderItem extends Model
{
    public function order(): BelongsTo
    {
        return $this->belongsTo(UmkmOrder::class, 'order_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(UmkmProduct::class, 'product_id');
    }
}
