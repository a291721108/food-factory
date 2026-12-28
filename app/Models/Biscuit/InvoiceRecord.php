<?php
namespace App\Models\Biscuit;

use Illuminate\Database\Eloquent\Model;

class InvoiceRecord extends Model
{
    protected $table = 'invoice_record';
    protected $fillable = ['business_type','order_id','invoice_date','invoice_no','buyer_name','item_name','quantity','quantity_unit','amount','status','remark','operator_id','attachment_path','entry_key','updated_by'];
    protected $casts = ['business_type'=>'integer','status'=>'integer','quantity'=>'decimal:3','amount'=>'decimal:2'];
}
