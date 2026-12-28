<?php

namespace App\Http\Requests\Biscuit;

use App\Models\Biscuit\DailyManagementRecord;
use Illuminate\Foundation\Http\FormRequest;

class DailyManagementRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array
    {
        $rules=[
            'record_no'=>['required','regex:/^DM-\d{8}-[A-Z0-9]{16}$/D'],
            'record_type'=>['required','integer','in:1,2,3,4'],
            'record_date'=>['required','date_format:Y-m-d','before_or_equal:today'],
            'batch_reference'=>['nullable','string','max:120'],
            'inventory_record'=>['nullable','string','max:500'],
            'good_pieces'=>['nullable','integer','min:0','max:4294967295'],
            'bad_pieces'=>['nullable','integer','min:0','max:4294967295'],
            'piece_weight_g'=>['nullable','regex:/^\d{1,15}(?:\.\d{1,3})?$/D','numeric','gt:0'],
            'remark'=>['nullable','string','max:1000'],
        ];
        foreach(['purchase_record','production_record','finished_record','weighing_record','loss_record','finished_inbound_record'] as $field)
            $rules[$field]=['nullable','string','max:10000'];
        foreach(DailyManagementRecord::STAGES as $stage=>$label) {
            $rules[$stage.'_on']=['nullable','date_format:Y-m-d','before_or_equal:today'];
            $rules[$stage.'_time']=['nullable','date_format:H:i'];
        }
        foreach(['weighing_items','loss_items'] as $key) {
            $rules[$key]=['nullable','array','max:100'];
            $rules[$key.'.*']=['array'];
            $rules[$key.'.*.material_id']=['nullable','integer','min:1'];
            $rules[$key.'.*.input_qty']=['nullable','regex:/^\d{1,15}(?:\.\d{1,3})?$/D','numeric','min:0'];
            $rules[$key.'.*.input_unit']=['nullable','in:g,kg,斤'];
            $rules[$key.'.*.note']=['nullable','string','max:250'];
        }
        return $rules;
    }
    public function attributes(): array
    {
        $out=DailyManagementRecord::FIELD_LABELS+['record_type'=>'记录类型','record_date'=>'日期','record_no'=>'台账编号','remark'=>'备注'];
        foreach(DailyManagementRecord::STAGES as $stage=>$label) {
            $out[$stage.'_on']=$label.'（日期）'; $out[$stage.'_time']=$label.'（时分）';
        }
        foreach(['weighing_items'=>'配料称重明细','loss_items'=>'损耗明细'] as $key=>$label) {
            foreach ((array)$this->input($key,[]) as $i=>$row)
                foreach(['material_id'=>'物料','input_qty'=>'原数量','input_unit'=>'单位','note'=>'范围说明'] as $field=>$name)
                    $out["$key.$i.$field"]=$label.'第'.((int)$i+1).'行'.$name;
        }
        return $out;
    }
    public function messages(): array
    {
        return ['required'=>':attribute不能为空。','date_format'=>':attribute格式不正确。','before_or_equal'=>':attribute不能晚于今天。',
            'max'=>':attribute超出允许范围。','integer'=>':attribute必须为整数。','regex'=>':attribute格式不正确。','gt'=>':attribute必须大于0。'];
    }
}
