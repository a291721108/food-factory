<?php

namespace App\Models\Biscuit;

use Illuminate\Database\Eloquent\Model;

class SalesOrderItem extends Model
{
    protected $table='sales_order_item';
    public $timestamps=false;
    protected $fillable=['order_id','product_id','quantity','sale_unit','unit_price','unit_weight_g','sale_unit_pieces','amount','created_at','sku_code','product_name','recipe_code','flavor','piece_weight_g','pieces_per_box','pieces_per_carton','piece_price_snapshot','reference_unit_price','piece_count','weight_g','line_no'];
    protected $casts=['quantity'=>'decimal:3','unit_price'=>'decimal:4','unit_weight_g'=>'decimal:3','amount'=>'decimal:2',
        'piece_weight_g'=>'decimal:3','pieces_per_box'=>'integer','pieces_per_carton'=>'integer','sale_unit_pieces'=>'integer',
        'piece_price_snapshot'=>'decimal:4','reference_unit_price'=>'decimal:4','piece_count'=>'integer','weight_g'=>'decimal:3','line_no'=>'integer'];
    public function order() { return $this->belongsTo(SalesOrder::class,'order_id'); }
    public function product() { return $this->belongsTo(Product::class,'product_id'); }
}
