<?php

namespace App\Services\Biscuit;

use App\Models\Biscuit\{BakingRecord, QualityInspection, EnergyRecord, LaborRecord, EquipmentRecord, SanitationRecord, InvoiceRecord};

final class LedgerCatalog
{
    private static function field(string $name, string $label, string $type, string $rules, array $extra = []): array
    {
        return array_merge(compact('name','label','type','rules'), $extra);
    }

    public static function all(): array
    {
        $f = fn(...$args) => self::field(...$args);
        $date = fn($name='record_date', $label='记录日期') => $f($name,$label,'date','required|date_format:Y-m-d',['default'=>now()->toDateString()]);
        $range = [$date('date_from','开始日期'),$f('date_to','结束日期','date','nullable|date_format:Y-m-d|after_or_equal:date_from',['hint'=>'单日记录可留空'])];
        $ref = $f('batch_reference','现场批次号（待核验）','text','nullable|string|max:80',['hint'=>'尚未关联正式生产批次；可留空']);
        $remark = $f('remark','备注','textarea','nullable|string|max:500');
        $result = [0=>'未判定',1=>'合格',2=>'不合格'];
        $fault = [0=>'未记录',1=>'无故障',2=>'有故障'];
        $kind = [1=>'实际明细',2=>'历史期间汇总'];
        $business = [1=>'压缩饼干',2=>'茶叶',3=>'其他'];
        $status = [1=>'有效',2=>'作废/取消'];
        $number = 'nullable|regex:/^\d{1,12}(\.\d{1,3})?$/';
        $money = 'nullable|regex:/^\d{1,14}(\.\d{1,2})?$/';
        $select = fn($name,$label,$options,$default=0) => $f($name,$label,'select','required|in:'.implode(',',array_keys($options)),['options'=>$options,'default'=>$default]);
        $attach = $f('attachment','附件（PDF或照片）','file','nullable|file|mimes:pdf,jpg,jpeg,png,webp|max:10240',['hint'=>'单个文件，最大10MB；仅登录后可查看']);
        return [
            'baking'=>['title'=>'烘烤温度记录','model'=>BakingRecord::class,'date'=>'record_date','search'=>['batch_reference','remark'],'columns'=>['batch_reference','roller_mold_hz','roller_conveyor_hz','oven_conveyor_hz'],'fields'=>[
                $date(),$f('measured_at','测量时间','datetime-local','nullable|date_format:Y-m-d\TH:i'),$ref,
                $f('roller_mold_hz','滚印模具频率（Hz）','number','nullable|regex:/^\d{1,7}(\.\d{1,3})?$/',['step'=>'0.001']),
                $f('roller_conveyor_hz','滚印输送频率（Hz）','number','nullable|regex:/^\d{1,7}(\.\d{1,3})?$/',['step'=>'0.001']),
                $f('oven_conveyor_hz','下炉输送频率（Hz）','number','nullable|regex:/^\d{1,7}(\.\d{1,3})?$/',['step'=>'0.001']),
                $remark]],
            'quality'=>['title'=>'质检抽查记录','model'=>QualityInspection::class,'date'=>'inspection_date','search'=>['inspection_no','batch_reference','report_no','inspector_name','remark'],'columns'=>['inspection_no','batch_reference','result','inspector_name'],'filter'=>'result','fields'=>[
                $date('inspection_date','检验日期'),$ref,
                $f('bacteria_samples','菌落总数样本','textarea','nullable|string|max:3000',['hint'=>'按原记录输入，可用换行或逗号分隔，不修改比较符号']),
                $f('bacteria_unit','菌落总数单位','text','nullable|string|max:30'),
                $f('coliform_samples','大肠菌群样本','textarea','nullable|string|max:3000',['hint'=>'例如 ＜10，按原记录填写']),
                $f('coliform_unit','大肠菌群单位','text','nullable|string|max:30'),
                $f('moisture_raw','水分（原始数值及单位）','text','nullable|string|max:80'),
                $f('net_content_raw','净含量（原始数值及单位）','text','nullable|string|max:80'),
                $select('result','检验结论',$result),$f('report_no','报告编号','text','nullable|string|max:120'),$f('inspector_name','检验人员','text','nullable|string|max:80'),$attach,$remark]],
            'energy'=>['title'=>'电量统计','model'=>EnergyRecord::class,'date'=>'record_date','search'=>['meter_no','batch_reference','remark'],'columns'=>['meter_no','start_reading','end_reading','reading_unit','reading_diff'],'fields'=>[$date(),$ref,$remark]],
            'labor'=>['title'=>'人工统计','model'=>LaborRecord::class,'date'=>'date_from','end'=>'date_to','search'=>['worker_names','work_content','remark'],'columns'=>['record_kind','worker_names','work_content','person_days','cost_amount'],'filter'=>'record_kind','fields'=>array_merge($range,[
                $select('record_kind','记录类型',$kind,1),$f('worker_names','人员或班组','text','nullable|string|max:250'),$f('work_content','实际工作内容','textarea','required|string|max:500'),
                $f('person_days','总工数（人日）','number','nullable|regex:/^\d{1,9}(\.\d{1,3})?$/',['step'=>'0.001','hint'=>'按实际记录，不自动按人数计算']),
                $f('cost_amount','实际费用（元）','number',$money,['step'=>'0.01']),$remark])],
            'equipment'=>['title'=>'设备运行与故障','model'=>EquipmentRecord::class,'date'=>'record_date','search'=>['equipment_name','operation_note','fault_note','operator_name','remark'],'columns'=>['equipment_name','fault_status','operation_note','operator_name'],'filter'=>'fault_status','fields'=>[
                $date(),$ref,$f('equipment_name','设备或设备组','text','nullable|string|max:150'),
                $f('operation_note','运行和检查情况','textarea','nullable|string|max:5000'),$select('fault_status','故障情况',$fault),
                $f('fault_note','故障描述','textarea','nullable|string|max:5000'),$f('handling_note','处理情况','textarea','nullable|string|max:5000'),$f('operator_name','实际操作人','text','nullable|string|max:80'),$remark]],
            'sanitation'=>['title'=>'消毒记录','model'=>SanitationRecord::class,'date'=>'date_from','end'=>'date_to','search'=>['area','method','executor_name','remark'],'columns'=>['area','method','duration_minutes','executor_name','result'],'filter'=>'result','fields'=>array_merge($range,[
                $f('area','消毒区域（可填写多个）','text','required|string|max:100'),$f('method','实际消毒方式','textarea','required|string|max:255'),
                $f('duration_minutes','时长（分钟）','number','nullable|regex:/^\d{1,6}(\.\d{1,2})?$/',['step'=>'0.01']),$f('executor_name','执行人员','text','nullable|string|max:80'),$select('result','检查结果',[0=>'未确认',1=>'通过',2=>'未通过']),$remark])],
            'invoice'=>['title'=>'开票记录','model'=>InvoiceRecord::class,'date'=>'invoice_date','search'=>['invoice_no','buyer_name','item_name','remark'],'columns'=>['business_type','buyer_name','item_name','amount','status'],'filter'=>'business_type','fields'=>[
                $date('invoice_date','开票日期'),$select('business_type','业务类型',$business,1),$f('invoice_no','发票编号','text','nullable|string|max:100'),
                $f('buyer_name','开票对象','text','required|string|max:180'),$f('item_name','开票商品','text','required|string|max:120'),
                $f('quantity','实际开票数量','number',$number,['step'=>'0.001']),$f('quantity_unit','数量单位','text','nullable|string|max:20'),
                $f('amount','实际开票金额（元）','number',str_replace('nullable','required',$money),['step'=>'0.01']),
                $select('status','票据状态',$status,1),$attach,$remark]],
        ];
    }

    public static function get(string $key): array
    {
        $all = self::all();
        abort_unless(isset($all[$key]),404);
        return $all[$key];
    }

    public static function labels(array $config): array
    {
        return array_column($config['fields'],'label','name') + [
            'inspection_no'=>'检验记录编号','meter_no'=>'读数项','start_reading'=>'开始读数','end_reading'=>'结束读数',
            'reading_unit'=>'表显单位','reading_diff'=>'表显差值','start_at'=>'开始抄表时间','end_at'=>'结束抄表时间',
            'comparable'=>'可比较','zones'=>'各温区','used_kwh'=>'历史已记录电量（kWh）',
        ];
    }

    public static function options(array $config, string $field): array
    {
        foreach ($config['fields'] as $f) {
            if ($f['name']===$field) return $f['options'] ?? [];
        }
        return [];
    }

    public static function raw($value): ?string
    {
        if (is_array($value)) return $value['raw_text'] ?? json_encode($value, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
        return $value === null ? null : (string)$value;
    }

    public static function value($row, string $name)
    {
        if (!$row) return null;
        if ($name==='moisture_raw') return $row->moisture_raw ?? ($row->moisture_pct===null ? null : $row->moisture_pct.' %（历史）');
        if ($name==='net_content_raw') return $row->net_content_raw ?? ($row->net_weight_g===null ? null : $row->net_weight_g.' g（历史）');
        $v = $row->getAttribute($name);
        if (in_array($name,['measured_at','start_at','end_at'],true) && $v) return str_replace(' ','T',substr((string)$v,0,16));
        return self::raw($v);
    }

    public static function display($row,array $config,string $name): string
    {
        $v = self::value($row,$name);
        if ($v===null || $v==='') return '—';
        foreach ($config['fields'] as $field) {
            if ($field['name']===$name && $field['type']==='number') return \App\Support\Biscuit\NumberDisplay::decimal($v);
        }
        if (in_array($name,['start_reading','end_reading','reading_diff','used_kwh'],true)) return \App\Support\Biscuit\NumberDisplay::decimal($v);
        return (string)(self::options($config,$name)[$v] ?? $v);
    }

    public static function zones($row): array
    {
        if (!$row) return [];
        if ($row->zones !== null) return $row->zones;
        $result=[];
        foreach ([1,2] as $i) {
            $up=$row->{'zone'.$i.'_upper_c'}; $down=$row->{'zone'.$i.'_lower_c'};
            if ($up!==null || $down!==null) $result[]=['name'=>'温区'.$i,'upper_c'=>$up,'lower_c'=>$down];
        }
        return $result;
    }
}
