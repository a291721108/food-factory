<?php

namespace App\Services\Biscuit;

use App\Models\Biscuit\QualityInspection;
use App\Models\Biscuit\StockBatch;
use Illuminate\Database\QueryException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class QualityInspectionService
{
    /**
     * Convert the actual sample string, not an average. Accept Excel separators
     * and contiguous comparator values such as "＜10＜10＜10". Preserve each raw token.
     */
    public static function parseSamples(?string $raw,string $field): ?array
    {
        if ($raw===null||trim($raw)==='') return null;
        $raw=preg_replace('/[\x{3000}\x{00A0}]/u',' ',trim($raw));
        $raw=preg_replace('/(?<=\d)(?=[<>≤≥＜＞＝=])/u',' ',$raw);
        // Do not split an operator from its following number even when the source has a space.
        $raw=preg_replace('/([<>＜＞][=＝]?|[=＝≤≥])\s+(?=\d)/u','$1',$raw);
        $tokens=preg_split('/[\s\/／,，、;；]+/u',$raw,-1,PREG_SPLIT_NO_EMPTY);
        $label=$field==='bacteria_text'?'菌落总数样本':'大肠菌群样本';
        if (!$tokens || count($tokens)>100) throw ValidationException::withMessages([$field=>$label.'请录入1至100个实际样本。']);
        $samples=[];
        foreach($tokens as $i=>$token) {
            $normalized=strtr($token,['＜'=>'<','＞'=>'>','＝'=>'=','≤'=>'<=','≥'=>'>=']);
            if(!preg_match('/^(<=|>=|<|>|=)?(\d{1,15}(?:\.\d{1,3})?)$/D',$normalized,$m)) {
                throw ValidationException::withMessages([$field=>$label.'第'.($i+1).'个格式不正确：'.$token.'。多个样本用 / 或换行分隔；不明确的原文请填原文栏。']);
            }
            $samples[]=['sample_no'=>$i+1,'operator'=>$m[1]?:'=','value'=>$m[2],'raw'=>$token];
        }
        return $samples;
    }

    public function create(array $data,?int $operator): array
    {
        $bacteria=self::parseSamples($data['bacteria_text']??null,'bacteria_text');
        $coliform=self::parseSamples($data['coliform_text']??null,'coliform_text');
        if (!$bacteria && !$coliform && !isset($data['moisture_pct']) && !isset($data['net_weight_g']) && empty($data['microbiology_raw']) && empty($data['report_no']) && empty($data['report_url'])) {
            throw ValidationException::withMessages(['bacteria_text'=>'请至少填写实际抽检样本、水分、净含量或原始检验报告。']);
        }
        if (isset($data['moisture_pct']) && in_array(trim($data['moisture_unit']??''),['%','％','百分比'],true) && (float)$data['moisture_pct']>100) {
            throw ValidationException::withMessages(['moisture_pct'=>'单位确认为百分数时，水分不能超过100。']);
        }
        if (!isset($data['net_weight_g']) && (int)$data['net_weight_basis']!==0) {
            throw ValidationException::withMessages(['net_weight_g'=>'已选择净含量口径，请填写实际记录值。']);
        }
        // Existing production module may not yet be installed. Never fabricate a relation.
        if (!empty($data['production_id'])) {
            if (!Schema::hasTable('production_batch') || !DB::table('production_batch')->where('id',$data['production_id'])->where('status',1)->whereIn('stage',[1,2])->exists()) {
                throw ValidationException::withMessages(['production_id'=>'实际生产批次不存在或无效。']);
            }
        }
        if (!empty($data['stock_id'])) {
            $stock=StockBatch::whereKey($data['stock_id'])->whereIn('type',[StockBatch::SEMI_FINISHED,StockBatch::FINISHED])->where('status',StockBatch::VALID)->first();
            if (!$stock) throw ValidationException::withMessages(['stock_id'=>'实际饼干库存批次不存在或无效。']);
            if (!empty($data['production_id']) && ((int)$stock->source_type!==StockBatch::SOURCE_PRODUCTION || (int)$stock->source_id!==(int)$data['production_id'])) {
                throw ValidationException::withMessages(['stock_id'=>'所选库存与生产批次无法直接核实为同一来源，请检查或仅选择已确认的一项。']);
            }
        }
        if ($old=QualityInspection::where('inspection_no',$data['inspection_no'])->first()) return [$old,false];
        $values=Arr::except($data,['bacteria_text','coliform_text'])+[
            'bacteria_samples'=>$bacteria,'coliform_samples'=>$coliform,'operator_id'=>$operator,'status'=>1,
        ];
        // Only save actual inspection facts and manual judgment; no automatic stock release.
        try { return [QualityInspection::create($values),true]; }
        catch (QueryException $e) {
            if ((int)($e->errorInfo[1]??0)===1062 && ($old=QualityInspection::where('inspection_no',$data['inspection_no'])->first())) return [$old,false];
            throw $e;
        }
    }

    public function voidRecord(int $id,string $reason,?int $operator): void
    {
        DB::transaction(function()use($id,$reason,$operator) {
            $record=QualityInspection::whereKey($id)->lockForUpdate()->firstOrFail();
            if ($record->status===1) $record->update(['status'=>2,'void_reason'=>$reason,'updated_by'=>$operator]);
        },3);
    }
}
