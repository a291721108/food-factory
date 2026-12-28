<?php
namespace App\Models\Biscuit;

use Illuminate\Database\Eloquent\Model;

class EquipmentRecord extends Model
{
    protected $table = 'equipment_record';
    protected $fillable = ['production_id','record_date','equipment_name','operation_note','fault_status','fault_note','handling_note','operator_name','operator_id','batch_reference','remark','entry_key','updated_by'];
    protected $casts = ['fault_status'=>'integer'];
}
