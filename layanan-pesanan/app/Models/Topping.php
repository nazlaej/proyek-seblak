<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Topping extends Model
{
    protected $fillable = ['nama', 'harga', 'aktif', 'pakai_stok', 'stok'];

    protected function casts(): array
    {
        return [
            'harga' => 'decimal:2',
            'aktif' => 'boolean',
            'pakai_stok' => 'boolean',
            'stok' => 'integer',
        ];
    }

    public function orderItemToppings(): HasMany
    {
        return $this->hasMany(OrderItemTopping::class);
    }
}
