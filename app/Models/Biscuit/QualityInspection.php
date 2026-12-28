<?php
namespace App\Models\Biscuit;

use Illuminate\Database\Eloquent\Model;

class QualityInspection extends Model
{
    protected $table = 'quality_inspection';
    protected $fillable = ['inspection_no','production_id','stock_id','inspection_date','bacteria_samples','bacteria_unit','coliform_samples','coliform_unit','moisture_pct','net_weight_g','result','report_no','report_url','inspector_name','remark','operator_id','moisture_raw','net_content_raw','batch_reference','attachment_path','entry_key','updated_by'];
    protected $casts = ['bacteria_samples'=>'array','coliform_samples'=>'array','result'=>'integer','moisture_pct'=>'decimal:3','net_weight_g'=>'decimal:3'];
}
