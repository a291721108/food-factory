<?php
namespace App\Models\Biscuit;

use Illuminate\Database\Eloquent\Model;

class ShipmentItem extends Model
{
    protected $table='shipment_item';
    public $timestamps=false;
    protected $fillable=['shipment_id','order_item_id','product_id','stock_id','production_id','batch_no','lot_no','sku_code','product_name','recipe_code','flavor','piece_weight_g','pieces_per_box','pieces_per_carton','sale_unit','quantity','piece_count','weight_g','line_no','created_at'];
    protected $casts=['piece_weight_g'=>'decimal:3','quantity'=>'decimal:3','pieces_per_box'=>'integer','pieces_per_carton'=>'integer','piece_count'=>'integer','weight_g'=>'decimal:3','line_no'=>'integer'];
    public function shipment(){return $this->belongsTo(Shipment::class,'shipment_id');}
    public function orderItem(){return $this->belongsTo(SalesOrderItem::class,'order_item_id');}
    public function stock(){return $this->belongsTo(StockBatch::class,'stock_id');}
    public function production(){return $this->belongsTo(ProductionBatch::class,'production_id');}
}
