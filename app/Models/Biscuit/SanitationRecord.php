<?php
namespace App\Models\Biscuit;

use Illuminate\Database\Eloquent\Model;

class SanitationRecord extends Model
{
    protected $table = 'sanitation_record';
    protected $fillable = ['date_from','date_to','area','method','duration_minutes','executor_name','result','remark','operator_id','entry_key','updated_by'];
    protected $casts = ['duration_minutes'=>'decimal:2','result'=>'integer'];
}
