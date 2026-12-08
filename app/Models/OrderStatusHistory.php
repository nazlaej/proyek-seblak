<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderStatusHistory extends Model
{
    protected $fillable = [
        'order_id',
        'status_sebelum',
        'status_sesudah',
        'aktor_layanan',
        'aktor_id',
        'aktor_nama',
        'command_id',
        'alasan',
        'terjadi_pada',
    ];

    protected function casts(): array
    {
        return ['terjadi_pada' => 'datetime'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
