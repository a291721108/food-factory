<?php
namespace App\Models\Biscuit;

use Illuminate\Database\Eloquent\Model;

class ProductionInput extends Model
{
    protected $table='production_input';
    public $timestamps=false;
    protected $fillable=['production_id','stock_id','inbound_id','material_id','material_code','material_name','lot_no','stage','weigh_key','round_no','used_on','input_qty','input_unit','qty','base_unit','created_at'];
    protected $casts=['stage'=>'integer','round_no'=>'integer','input_qty'=>'decimal:3','qty'=>'decimal:3'];
    public function production() { return $this->belongsTo(ProductionBatch::class,'production_id'); }
    public function stock() { return $this->belongsTo(StockBatch::class,'stock_id'); }
    public function inbound() { return $this->belongsTo(MaterialInbound::class,'inbound_id'); }
}
