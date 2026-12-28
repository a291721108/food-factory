<?php
namespace App\Models\Biscuit;

use Illuminate\Database\Eloquent\Model;

class LaborRecord extends Model
{
    protected $table = 'labor_record';
    protected $fillable = ['production_id','date_from','date_to','record_kind','worker_names','work_content','person_days','cost_amount','remark','operator_id','entry_key','updated_by'];
    protected $casts = ['person_days'=>'decimal:3','cost_amount'=>'decimal:2','record_kind'=>'integer'];
}
