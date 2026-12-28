<?php
namespace App\Models\Biscuit;

use Illuminate\Database\Eloquent\Model;

class BakingRecord extends Model
{
    protected $table = 'baking_record';
    protected $fillable = ['production_id','record_date','measured_at','roller_mold_hz','roller_conveyor_hz','oven_conveyor_hz','zone1_upper_c','zone1_lower_c','zone2_upper_c','zone2_lower_c','remark','operator_id','zones','batch_reference','entry_key','updated_by'];
    protected $casts = ['zones'=>'array','roller_mold_hz'=>'decimal:3','roller_conveyor_hz'=>'decimal:3','oven_conveyor_hz'=>'decimal:3','zone1_upper_c'=>'decimal:2','zone1_lower_c'=>'decimal:2','zone2_upper_c'=>'decimal:2','zone2_lower_c'=>'decimal:2'];
}
