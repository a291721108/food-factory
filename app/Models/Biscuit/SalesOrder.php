<?php

namespace App\Models\Biscuit;

use Illuminate\Database\Eloquent\Model;

class SalesOrder extends Model
{
    protected $table='sales_order';
    public const STATUS=[1=>'待发货',2=>'部分发货',3=>'已完成',4=>'已取消'];
    protected $fillable=['order_no','customer_id','customer_name','customer_contact','customer_phone','customer_address','ordered_at','due_date','total_amount','status','remark','operator_id','snapshot_version','revision','created_by','updated_by','cancelled_at','cancel_reason'];
    protected $casts=['status'=>'integer','snapshot_version'=>'integer','revision'=>'integer','total_amount'=>'decimal:2'];
    public function items() { return $this->hasMany(SalesOrderItem::class,'order_id')->orderBy('line_no')->orderBy('id'); }
    public function customer() { return $this->belongsTo(Customer::class,'customer_id'); }
}
