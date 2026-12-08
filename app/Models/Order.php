<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $hidden = ['external_order_id', 'external_payload_hash'];

    protected $fillable = [
        'daily_number',
        'nama_pelanggan',
        'nama_menu',
        'jumlah',
        'harga',
        'total_harga',
        'metode_pembayaran',
        'level_pedas',
        'catatan_pesanan',
        'status_pembayaran',
        'status',
        'alasan_pembatalan',
        'sumber_pesanan',
        'external_order_id',
        'external_payload_hash',
    ];

    protected function casts(): array
    {
        return [
            'daily_number' => 'integer',
            'jumlah' => 'integer',
            'harga' => 'decimal:2',
            'total_harga' => 'decimal:2',
            'level_pedas' => 'integer',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class);
    }

    public function paymentHistories(): HasMany
    {
        return $this->hasMany(PaymentStatusHistory::class);
    }
}
