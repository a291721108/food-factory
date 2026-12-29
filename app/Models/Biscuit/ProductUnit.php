<?php
namespace App\Models\Biscuit;

use Illuminate\Database\Eloquent\Model;

class ProductUnit extends Model
{
    protected $table='product_unit';
    public const STATUS=[0=>'待贴码',1=>'已启用',2=>'已作废'];
    protected $fillable=['production_id','stock_id','product_id','piece_no','current_slot','trace_code','status','replaces_id','print_count','last_printed_at','activated_at','activated_by','voided_at','voided_by','void_reason','created_by'];
    protected $casts=['piece_no'=>'integer','current_slot'=>'integer','status'=>'integer','print_count'=>'integer'];
    public function production(){return $this->belongsTo(ProductionBatch::class,'production_id');}
    public function stock(){return $this->belongsTo(StockBatch::class,'stock_id');}
    public function replaces(){return $this->belongsTo(self::class,'replaces_id');}
}
