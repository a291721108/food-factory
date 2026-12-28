<?php
namespace App\Models\Biscuit;

use Illuminate\Database\Eloquent\Model;

class StockLog extends Model
{
    protected $table='stock_log';
    public $timestamps=false;
    public const TYPES=['INBOUND'=>'到货入库','ADJUST'=>'库存更正','QUALITY'=>'质量状态变更','REVERSE'=>'到货冲销','INPUT'=>'生产领用','OUTPUT'=>'生产入库','SHIPMENT'=>'发货出库','SHIPMENT_RESTORE'=>'撤销错误发货恢复成品','PROD_RESTORE'=>'生产冲销恢复原料','PROD_VOID'=>'生产冲销成品'];
    protected $fillable=['stock_id','op_key','biz_type','biz_id','change_qty','before_qty','after_qty','change_piece_count','before_piece_count','after_piece_count','before_box_count','after_box_count','before_carton_count','after_carton_count','business_date','remark','operator_id','created_at','actor_key','metadata'];
    protected $casts=['change_qty'=>'decimal:3','before_qty'=>'decimal:3','after_qty'=>'decimal:3','metadata'=>'array'];
    public function stock() { return $this->belongsTo(StockBatch::class,'stock_id'); }
}
