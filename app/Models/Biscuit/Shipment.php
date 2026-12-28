<?php
namespace App\Models\Biscuit;

use Illuminate\Database\Eloquent\Model;

class Shipment extends Model
{
    protected $table='shipment';
    public const STATUS=[1=>'已发货',2=>'已撤销'];
    protected $fillable=['shipment_no','entry_key','request_hash','shipment_kind','order_id','order_no','customer_id','customer_name','recipient','recipient_phone','recipient_address','shipped_on','sales_channel','logistics_company','tracking_no','freight','remark','total_pieces','status','snapshot_version','revision','created_by','updated_by','reversed_by','reversed_at','reverse_reason'];
    protected $casts=['shipment_kind'=>'integer','total_pieces'=>'integer','status'=>'integer','snapshot_version'=>'integer','revision'=>'integer','freight'=>'decimal:2'];
    public function items(){return $this->hasMany(ShipmentItem::class,'shipment_id')->orderBy('line_no')->orderBy('id');}
    public function order(){return $this->belongsTo(SalesOrder::class,'order_id');}
}
