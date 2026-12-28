<?php
namespace App\Models\Biscuit;

use Illuminate\Database\Eloquent\Model;

class MaterialInbound extends Model
{
    protected $table='material_inbound';
    public $timestamps=false;
    public const SOURCE=[1=>'采购到货',2=>'核实期初',3=>'内部来源'];
    protected $fillable=['inbound_no','receipt_no','order_id','material_id','supplier_name','manufacturer_name','supplier_batch_no','batch_raw','manufactured_on','expires_on','shelf_life_text','inbound_date','inbound_at','source_type','input_qty','input_unit','actual_qty','receipt_total_cost','quality_note','report_no','status','remark','operator_id','created_at','material_code','material_name','material_type','base_unit','unit_content','photo_paths','report_path','receipt_remark','initial_quality_status','snapshot_version','created_by','reverse_reason','reversed_at','reversed_by'];
    protected $casts=['source_type'=>'integer','status'=>'integer','snapshot_version'=>'integer','material_type'=>'integer','initial_quality_status'=>'integer','input_qty'=>'decimal:3','actual_qty'=>'decimal:3','receipt_total_cost'=>'decimal:2','unit_content'=>'decimal:3','photo_paths'=>'array'];
    public function material() { return $this->belongsTo(Material::class,'material_id'); }
    public function order() { return $this->belongsTo(SalesOrder::class,'order_id'); }
    public function stocks() { return $this->hasMany(StockBatch::class,'source_id')->where('source_type',1); }
}
