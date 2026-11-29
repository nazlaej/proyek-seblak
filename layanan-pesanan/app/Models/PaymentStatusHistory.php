<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentStatusHistory extends Model
{
    protected $fillable = [
        'order_id',
        'status_sebelum',
        'status_sesudah',
        'nominal_dikonfirmasi',
        'aktor_id',
        'aktor_nama',
        'hasil_pemeriksaan',
        'terjadi_pada',
    ];

    protected function casts(): array
    {
        return [
            'nominal_dikonfirmasi' => 'integer',
            'terjadi_pada' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
