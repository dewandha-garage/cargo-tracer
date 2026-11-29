<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ShipmentItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'shipment_id',
        'item_name',
        'sku',
        'hs_code',
        'quantity',
        'package_type',
        'unit_weight_kg',
        'total_weight_kg',
        'unit_price_usd',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_weight_kg' => 'float',
            'total_weight_kg' => 'float',
            'unit_price_usd' => 'float',
        ];
    }

    public function shipment()
    {
        return $this->belongsTo(Shipment::class);
    }
}

