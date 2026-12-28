<?php
namespace App\Models\Biscuit;

use Illuminate\Database\Eloquent\Model;

class EnergyRecord extends Model
{
    protected $table = 'energy_record';
    protected $fillable = ['record_date','production_id','production_record_no','meter_no','start_at','end_at','start_reading','end_reading','reading_unit','multiplier','used_kwh','remark','operator_id','comparable','reading_diff','batch_reference','entry_key','updated_by'];
    protected $casts = ['start_reading'=>'decimal:3','end_reading'=>'decimal:3','reading_diff'=>'decimal:3','comparable'=>'integer','used_kwh'=>'decimal:3'];
}
