<?php

namespace App\Http\Requests\Biscuit;

use Illuminate\Foundation\Http\FormRequest;

class QualityInspectionRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'inspection_no'=>['required','regex:/^QC-\d{8}-[A-Z0-9]{16}$/D'],
            'inspection_date'=>['required','date_format:Y-m-d','before_or_equal:today'],
            'production_id'=>['nullable','integer','min:1'],'stock_id'=>['nullable','integer','min:1'],
            'batch_reference'=>['nullable','string','max:120'],
            'bacteria_text'=>['nullable','string','max:3000'],'bacteria_unit'=>['nullable','string','max:30'],
            'coliform_text'=>['nullable','string','max:3000'],'coliform_unit'=>['nullable','string','max:30'],
            'microbiology_raw'=>['nullable','string','max:10000'],
            'moisture_pct'=>['nullable','regex:/^\d{1,5}(?:\.\d{1,3})?$/D'],
            'moisture_unit'=>['nullable','string','max:20'],
            'net_weight_g'=>['nullable','regex:/^\d{1,15}(?:\.\d{1,3})?$/D','numeric','gt:0'],
            'net_weight_basis'=>['required','integer','in:0,1,2'],
            'result'=>['required','integer','in:0,1,2'],
            'report_no'=>['nullable','string','max:120'],
            'report_url'=>['nullable','string','max:500'],
            'inspector_name'=>['nullable','string','max:80'],
            'remark'=>['nullable','string','max:500'],
        ];
    }

    public function attributes(): array
    {
        return ['inspection_no'=>'抽查编号','inspection_date'=>'日期','production_id'=>'实际生产批次','stock_id'=>'实际库存批次',
            'batch_reference'=>'批次原文','bacteria_text'=>'菌落总数样本','bacteria_unit'=>'菌落总数单位',
            'coliform_text'=>'大肠菌群样本','coliform_unit'=>'大肠菌群单位','microbiology_raw'=>'菌落总数/大肠菌群原文',
            'moisture_pct'=>'水分（原始数值）','moisture_unit'=>'水分单位','net_weight_g'=>'净含量（克）','net_weight_basis'=>'净含量口径',
            'result'=>'质检判定','report_no'=>'报告编号','report_url'=>'报告存储路径','inspector_name'=>'检验人','remark'=>'备注'];
    }
    public function messages(): array
    {
        return ['required'=>':attribute不能为空。','date_format'=>':attribute格式不正确。','before_or_equal'=>':attribute不能晚于今天。',
            'regex'=>':attribute格式不正确，数值最多3位小数。','gt'=>':attribute必须大于0。','max'=>':attribute超出允许范围。',
            'in'=>':attribute请选择有效选项。','integer'=>':attribute必须为整数。'];
    }
}
