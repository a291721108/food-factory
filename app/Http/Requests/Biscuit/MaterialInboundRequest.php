<?php

namespace App\Http\Requests\Biscuit;

use Illuminate\Foundation\Http\FormRequest;

class MaterialInboundRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $decimal = 'regex:/^\d+(?:\.\d{1,3})?$/D';
        $money = 'regex:/^\d+(?:\.\d{1,2})?$/D';
        return [
            'receipt_no' => ['required', 'regex:/^RK-\d{8}-[A-Z0-9]{16}$/D'],
            'order_id' => ['nullable', 'integer', 'min:1'],
            'source_type' => ['required', 'integer', 'in:1,2,3'],
            'supplier_name' => ['nullable', 'string', 'max:150'],
            'posted_stock' => ['nullable','integer','in:0,1'],
            'inbound_date' => ['required', 'date_format:Y-m-d'],
            'inbound_at' => ['nullable', 'date_format:Y-m-d\TH:i'],
            'receipt_total_cost' => ['nullable', $money],
            'materials' => ['required', 'array', 'min:1', 'max:100'],
            'materials.*' => ['required','array'],
            'materials.*.material_id' => ['required', 'integer', 'min:1'],
            'materials.*.supplier_name' => ['nullable','string','max:150'],
            'materials.*.material_name_raw' => ['nullable','string','max:150'],
            'materials.*.quantity_raw' => ['nullable','string','max:100'],
            'materials.*.stock_snapshot_text' => ['nullable','string','max:150'],
            'materials.*.stock_snapshot_on' => ['nullable','date_format:Y-m-d'],
            'materials.*.report_text' => ['nullable','string','max:10000'],
            'materials.*.manufacturer_name' => ['nullable', 'string', 'max:150'],
            'materials.*.supplier_batch_no' => ['nullable', 'string', 'max:100'],
            'materials.*.batch_raw' => ['nullable', 'string', 'max:250'],
            'materials.*.manufactured_on' => ['nullable', 'date_format:Y-m-d'],
            'materials.*.expires_on' => ['nullable', 'date_format:Y-m-d'],
            'materials.*.shelf_life_text' => ['nullable', 'string', 'max:50'],
            'materials.*.input_qty' => ['nullable', $decimal],
            'materials.*.input_unit' => ['nullable', 'in:g,kg,斤,pcs,袋,箱,桶,L,其他,件,包,个,未知'],
            'materials.*.required_qty' => ['nullable', $decimal],
            'materials.*.extra_qty' => ['nullable', $decimal],
            'materials.*.actual_qty' => ['nullable', $decimal],
            'materials.*.total_cost' => ['nullable', $money],
            'materials.*.quality_status' => ['nullable', 'integer', 'in:0,1,2'],
            'materials.*.quality_note' => ['nullable', 'string', 'max:500'],
            'materials.*.report_no' => ['nullable', 'string', 'max:250'],
            'materials.*.report_url' => ['nullable', 'string', 'max:500'],
            'materials.*.remark' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return ['required'=>':attribute不能为空。','regex'=>':attribute格式或小数位数不正确。','in'=>':attribute请选择有效选项。',
            'date_format'=>':attribute日期或时间格式不正确。','max'=>':attribute超出允许长度或数量。','integer'=>':attribute必须为整数。'];
    }

    public function attributes(): array
    {
        $labels = ['material_id'=>'品类（物料）','supplier_name'=>'供应商','manufacturer_name'=>'生产厂家',
            'supplier_batch_no'=>'厂家原始批号','batch_raw'=>'批次/日期原文','manufactured_on'=>'生产日期',
            'expires_on'=>'核实到期日','shelf_life_text'=>'保质期','input_qty'=>'数量','input_unit'=>'数量单位',
            'material_name_raw'=>'品类原文','quantity_raw'=>'数量原文','actual_qty'=>'核实实际基础量','required_qty'=>'计划基础数量','extra_qty'=>'计划多备数量',
            'stock_snapshot_text'=>'库存原文','stock_snapshot_on'=>'库存记录日期','report_text'=>'检验报告原文',
            'report_no'=>'检验报告编号','report_url'=>'报告存储路径','quality_status'=>'库存质量状态',
            'quality_note'=>'检验结论','total_cost'=>'分项采购金额','remark'=>'备注'];
        $out=['inbound_date'=>'进货日期','inbound_at'=>'到货时间','receipt_no'=>'到货单编号',
            'source_type'=>'来源类型','posted_stock'=>'登记方式','supplier_name'=>'默认供应商','order_id'=>'关联订单',
            'materials'=>'入库明细','receipt_total_cost'=>'整单采购金额'];
        foreach ((array)$this->input('materials',[]) as $i=>$row) {
            foreach ($labels as $key=>$label) $out["materials.$i.$key"]='明细第'.((int)$i+1).'行'.$label;
        }
        return $out;
    }
}
