<?php

namespace App\Models\Biscuit;

use Illuminate\Database\Eloquent\Model;

class QualityInspection extends Model
{
    protected $table='quality_inspection';
    public const RESULTS=[0=>'未判定',1=>'合格',2=>'不合格'];
    public const WEIGHT_BASES=[0=>'原表未注明',1=>'标称净含量',2=>'实际检测值'];
    protected $fillable=['inspection_no','production_id','stock_id','batch_reference','inspection_date','bacteria_samples','bacteria_unit',
        'coliform_samples','coliform_unit','microbiology_raw','moisture_pct','moisture_unit','net_weight_g','net_weight_basis','result',
        'report_no','report_url','inspector_name','remark','operator_id','status','void_reason','updated_by'];
    protected $casts=['production_id'=>'integer','stock_id'=>'integer','inspection_date'=>'date:Y-m-d',
        'bacteria_samples'=>'array','coliform_samples'=>'array','moisture_pct'=>'decimal:3','net_weight_g'=>'decimal:3',
        'net_weight_basis'=>'integer','result'=>'integer','status'=>'integer'];

    public function stock() { return $this->belongsTo(StockBatch::class,'stock_id'); }

    public function samplesText(string $field): string
    {
        $samples=$this->{$field};
        if (!is_array($samples) || !$samples) return '未记录';
        return implode(' / ',array_map(function($s) {
            if (!is_array($s)) return (string)$s;
            return (string)($s['raw']??((($s['operator']??'=')==='='?'':($s['operator']??'')).($s['value']??'')));
        },$samples));
    }
}
