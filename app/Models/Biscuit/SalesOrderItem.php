<?php

namespace App\Models\Biscuit;

use Illuminate\Database\Eloquent\Model;

class SalesOrderItem extends Model
{
    protected $table = 'sales_order_item';
    public const UPDATED_AT = null;


    protected $fillable = [
        'order_id',
        'product_id',
        'quantity',
        'sale_unit',
        'unit_price',
        'unit_weight_g',
        'sale_unit_pieces',
        'amount',
    ];

    protected $casts = [
        'order_id' => 'integer',
        'product_id' => 'integer',
        'quantity' => 'decimal:3',
        'unit_price' => 'decimal:4',
        'unit_weight_g' => 'decimal:3',
        'sale_unit_pieces' => 'integer',
        'amount' => 'decimal:2',
    ];

    public function order()
    {
        return $this->belongsTo(SalesOrder::class, 'order_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }
}
