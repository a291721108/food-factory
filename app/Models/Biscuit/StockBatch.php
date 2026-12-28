<?php
namespace App\Models\Biscuit;

use Illuminate\Database\Eloquent\Model;

class StockBatch extends Model
{
    protected $table='stock_batch';
    public const TYPES=[1=>'原料',3=>'压缩饼干成品',4=>'包材'];
    public const QUALITY=[0=>'待核验/隔离',1=>'已确认可用',2=>'不可用'];
    protected $fillable=['lot_no','type','source_type','source_id','material_id','product_id','produced_on','expires_on','base_unit','in_qty','remain_qty','in_piece_count','remain_piece_count','packed_box_count','packed_carton_count','quality_status','status','stocked_date','stocked_at','remark','item_code','item_name','snapshot_version','created_by','updated_by'];
    protected $casts=['type'=>'integer','source_type'=>'integer','status'=>'integer','quality_status'=>'integer','snapshot_version'=>'integer','in_qty'=>'decimal:3','remain_qty'=>'decimal:3','in_piece_count'=>'integer','remain_piece_count'=>'integer'];
    public function material() { return $this->belongsTo(Material::class,'material_id'); }
    public function product() { return $this->belongsTo(Product::class,'product_id'); }
    public function inbound() { return $this->belongsTo(MaterialInbound::class,'source_id'); } // Only valid if source_type=1.
    public function production() { return $this->belongsTo(ProductionBatch::class,'source_id'); } // Only for type=3, source_type=2.
    public function logs() { return $this->hasMany(StockLog::class,'stock_id'); }
}
