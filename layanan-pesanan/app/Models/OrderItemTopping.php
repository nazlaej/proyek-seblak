<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItemTopping extends Model
{
    protected $fillable = [
        'order_item_id',
        'topping_id',
        'nama_snapshot',
        'jumlah',
        'harga_satuan_snapshot',
        'subtotal_snapshot',
        'stok_dikurangi',
    ];

    protected function casts(): array
    {
        return [
            'jumlah' => 'integer',
            'harga_satuan_snapshot' => 'decimal:2',
            'subtotal_snapshot' => 'decimal:2',
            'stok_dikurangi' => 'boolean',
        ];
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function topping(): BelongsTo
    {
        return $this->belongsTo(Topping::class);
    }
}
