<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JurnalPenjualan extends Model
{
    protected $table = 'jurnal_penjualan';

    protected $fillable = [
        'message_id',
        'order_id',
        'nama_menu',
        'jumlah',
        'harga_satuan',
        'total',
        'terjadi_pada',
        'status',
        'alasan_pembatalan',
        'sumber_pesanan',
        'status_updated_at',
    ];

    protected $casts = [
        'jumlah' => 'integer',
        'harga_satuan' => 'integer',
        'total' => 'integer',
        'terjadi_pada' => 'datetime',
        'order_id' => 'integer',
        'status_updated_at' => 'datetime',
    ];
}
