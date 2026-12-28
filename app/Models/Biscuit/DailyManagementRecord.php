<?php

namespace App\Models\Biscuit;

use Illuminate\Database\Eloquent\Model;

class DailyManagementRecord extends Model
{
    protected $table='daily_management_record';
    public const TYPES=[1=>'日常管理',2=>'配料称重',3=>'生产批次',4=>'成品入库'];
    public const STAGES=[
        'round_completed'=>'饼干完成时间',
        'compressed_completed'=>'饼干/压缩饼干完成时间',
        'warehouse_entered'=>'压缩饼干进入库时间',
        'packing_completed'=>'压缩饼干包装完成时间',
    ];
    public const TYPE_FIELDS=[
        1=>['purchase_record','production_record','round_completed_on','round_completed_time','compressed_completed_on','compressed_completed_time',
            'warehouse_entered_on','warehouse_entered_time','packing_completed_on','packing_completed_time','finished_record'],
        2=>['weighing_record','loss_record','weighing_items','loss_items'],
        3=>['batch_reference','finished_record','good_pieces','bad_pieces','piece_weight_g'],
        4=>['finished_inbound_record','inventory_record','good_pieces','bad_pieces','piece_weight_g'],
    ];
    public const FIELD_LABELS=[
        'purchase_record'=>'进货记录','production_record'=>'生产记录','finished_record'=>'成品',
        'weighing_record'=>'配料称重','loss_record'=>'损耗','batch_reference'=>'生产批次',
        'finished_inbound_record'=>'成品入库','inventory_record'=>'库存（原文）',
        'good_pieces'=>'合格块数','bad_pieces'=>'不合格块数','piece_weight_g'=>'单块标称净重（克）',
    ];
    protected $fillable=['record_no','record_type','record_date','purchase_record','production_record','round_completed_on','round_completed_time',
        'compressed_completed_on','compressed_completed_time','warehouse_entered_on','warehouse_entered_time','packing_completed_on','packing_completed_time',
        'finished_record','weighing_record','loss_record','weighing_items','loss_items','batch_reference','finished_inbound_record','inventory_record','good_pieces','bad_pieces',
        'piece_weight_g','remark','status','void_reason','operator_id','updated_by'];
    protected $casts=['record_type'=>'integer','record_date'=>'date:Y-m-d','round_completed_on'=>'date:Y-m-d',
        'compressed_completed_on'=>'date:Y-m-d','warehouse_entered_on'=>'date:Y-m-d','packing_completed_on'=>'date:Y-m-d',
        'weighing_items'=>'array','loss_items'=>'array','good_pieces'=>'integer','bad_pieces'=>'integer','piece_weight_g'=>'decimal:3','status'=>'integer'];

    public function stageLabel(string $stage): string
    {
        $date=$this->{$stage.'_on'};
        if (!$date) return '—';
        $time=$this->{$stage.'_time'};
        return $date->format('Y-m-d').($time?' '.substr($time,0,5):'');
    }

    public function columnValue(string $field): string
    {
        if (isset(self::STAGES[$field])) return $this->stageLabel($field);
        $value=$this->{$field};
        return $value===null ? '—' : (string)$value;
    }
}
