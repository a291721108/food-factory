<?php

namespace App\Services\Biscuit;

use App\Models\Biscuit\DailyManagementRecord as Record;
use App\Models\Biscuit\Material;
use Illuminate\Database\QueryException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DailyManagementService
{
    public function create(array $data,?int $operator): array
    {
        $type=(int)$data['record_type'];
        $allowed=Record::TYPE_FIELDS[$type]??[];
        $fields=Arr::only($data,$allowed);
        if ($type===2) {
            $fields['weighing_items']=$this->weightItems($fields['weighing_items']??[],'weighing_items');
            $fields['loss_items']=$this->weightItems($fields['loss_items']??[],'loss_items');
        }
        if (!collect($fields)->contains(fn($v)=>$v!==null && $v!=='' && $v!==[])) {
            throw ValidationException::withMessages([($allowed[0]??'record_type')=>'请至少填写本类型的一项实际记录。']);
        }
        if ($type===1) {
            foreach(Record::STAGES as $stage=>$label) {
                if (!empty($fields[$stage.'_time']) && empty($fields[$stage.'_on']))
                    throw ValidationException::withMessages([$stage.'_on'=>$label.'已有时分，请填写实际日期。']);
            }
        }
        // Neither daily production notes nor finished-stock snapshots generate any stock movements.
        $values=$fields+Arr::only($data,['record_no','record_type','record_date','remark'])+['status'=>1,'operator_id'=>$operator];
        if ($old=Record::where('record_no',$data['record_no'])->first()) return [$old,false];
        try { return [Record::create($values),true]; }
        catch(QueryException $e) {
            if ((int)($e->errorInfo[1]??0)===1062 && ($old=Record::where('record_no',$data['record_no'])->first())) return [$old,false];
            throw $e;
        }
    }

    private function weightItems(array $rows,string $key): ?array
    {
        $result=[];
        foreach($rows as $i=>$row) {
            if (!isset($row['material_id']) && !isset($row['input_qty']) && empty($row['note'])) continue;
            $path="$key.$i";
            $material=Material::where('id',$row['material_id']??null)->where('type',Material::FOOD)->first();
            if (!$material || $material->base_unit!=='g') throw ValidationException::withMessages([$path.'.material_id'=>'请选择真实食品原料档案。']);
            if (!isset($row['input_qty']) || !isset($row['input_unit'])) throw ValidationException::withMessages([$path.'.input_qty'=>'请填写已核实的重量和单位；未知数据可以只记录原文。']);
            $factor=['g'=>'1','kg'=>'1000','斤'=>'500'][$row['input_unit']]??null;
            if (!$factor) throw ValidationException::withMessages([$path.'.input_unit'=>'请选择克、千克或斤。']);
            $qty=Decimal::number((string)$row['input_qty'],3,$path.'.input_qty',$key==='weighing_items');
            $grams=Decimal::check(bcmul($qty,$factor,3),3,$path.'.input_qty',$key==='weighing_items');
            $result[]=['material_id'=>$material->id,'material_name'=>$material->name,'input_qty'=>$qty,'input_unit'=>$row['input_unit'],
                'weight_g'=>$grams,'note'=>$row['note']??null];
        }
        return $result?:null;
    }

    public function voidRecord(int $id,string $reason,?int $operator): void
    {
        DB::transaction(function() use($id,$reason,$operator) {
            $record=Record::whereKey($id)->lockForUpdate()->firstOrFail();
            if ($record->status===1) $record->update(['status'=>2,'void_reason'=>$reason,'updated_by'=>$operator]);
        },3);
    }
}
