<?php

namespace App\Models\Biscuit;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $table = 'product';


    protected $fillable = [
        'sku_code',
        'name',
        'recipe_code',
        'flavor',
        'pack_name',
        'piece_unit',
        'piece_weight_g',
        'pieces_per_box',
        'pieces_per_carton',
        'sale_unit',
        'sale_unit_pieces',
        'sale_unit_weight_g',
        'unit_price',
        'sale_options',
        'status',
        'remark',
        'created_by',
        'updated_by',
        'shelf_life_months',
        'image_path',
    ];

    protected $casts = [
        'piece_weight_g' => 'decimal:3',
        'pieces_per_box' => 'integer',
        'pieces_per_carton' => 'integer',
        'sale_unit_pieces' => 'integer',
        'sale_unit_weight_g' => 'decimal:3',
        'unit_price' => 'decimal:4',
        'sale_options' => 'array',
        'status' => 'integer',
        'shelf_life_months' => 'integer',
    ];

    public function orderItems()
    {
        return $this->hasMany(SalesOrderItem::class, 'product_id');
    }

    public function stocks()
    {
        return $this->hasMany(StockBatch::class, 'product_id');
    }
}
