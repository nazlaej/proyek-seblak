<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $hidden = ['external_order_id', 'external_payload_hash'];

    protected $fillable = [
        'nama_pelanggan',
        'nama_menu',
        'jumlah',
        'harga',
        'total_harga',
        'metode_pembayaran',
        'status',
        'alasan_pembatalan',
        'sumber_pesanan',
        'external_order_id',
        'external_payload_hash',
    ];

    protected function casts(): array
    {
        return [
            'jumlah' => 'integer',
            'harga' => 'decimal:2',
            'total_harga' => 'decimal:2',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
}
