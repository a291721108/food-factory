<?php
namespace App\Models\Biscuit;

use Illuminate\Database\Eloquent\Model;

class ProductionBatch extends Model
{
    protected $table='production_batch';
    protected $fillable=['batch_no','entry_key','order_id','order_no','customer_name','product_id','sku_code','product_name','recipe_code','flavor','piece_weight_g','pieces_per_box','pieces_per_carton','piece_price_snapshot','shelf_life_months','sugar_material_id','sugar_material_name','started_on','baked_on','reweighed_on','compressed_on','packed_on','stocked_on','produced_on','expires_on','baked_weight_g','reweighed_weight_g','crushed_weight_g','output_weight_g','loss_g','good_pieces','bad_pieces','packed_pieces','loose_pieces','loose_boxes','carton_count','process_data','photo_groups','quality_note','loss_reason','bad_reason','process_note','remark','status','snapshot_version','created_by','reversed_by','reversed_at','reverse_reason'];
    protected $casts=['piece_weight_g'=>'decimal:3','piece_price_snapshot'=>'decimal:4','pieces_per_box'=>'integer','pieces_per_carton'=>'integer','shelf_life_months'=>'integer','baked_weight_g'=>'decimal:3','reweighed_weight_g'=>'decimal:3','crushed_weight_g'=>'decimal:3','output_weight_g'=>'decimal:3','loss_g'=>'decimal:3','good_pieces'=>'integer','bad_pieces'=>'integer','packed_pieces'=>'integer','loose_pieces'=>'integer','loose_boxes'=>'integer','carton_count'=>'integer','process_data'=>'array','photo_groups'=>'array','trace_publication'=>'array','status'=>'integer','snapshot_version'=>'integer'];
    public function traceUnits() { return $this->hasMany(ProductUnit::class,'production_id'); }
    public function inputs() { return $this->hasMany(ProductionInput::class,'production_id')->orderBy('id'); }
    public function stock() { return $this->hasOne(StockBatch::class,'source_id')->where('source_type',2)->where('type',3); }
    public function baking() { return $this->hasMany(BakingRecord::class,'production_id'); }
    public function energy() { return $this->hasMany(EnergyRecord::class,'production_id'); }
    public function equipment() { return $this->hasMany(EquipmentRecord::class,'production_id'); }
    public function inspections() { return $this->hasMany(QualityInspection::class,'production_id'); }
}
