<?php

namespace App\Services\Biscuit;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Storage, Validator};
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\Database\QueryException;

final class LedgerService
{
    public function save(string $key, array $config, Request $request, ?int $id = null): array
    {
        $rules=[]; $labels=[];
        foreach ($config['fields'] as $f) {
            $rules[$f['name']]=$f['rules']; $labels[$f['name']]=$f['label'];
        }
        if ($id===null) $rules['entry_key']='required|string|regex:/^[0-9A-HJKMNP-TV-Z]{26}$/';
        if ($key==='baking') {
            $rules += ['zones'=>'nullable|array|max:20','zones.*'=>'array:name,upper_c,lower_c',
                'zones.*.name'=>'nullable|string|max:50','zones.*.upper_c'=>'nullable|regex:/^-?\d{1,5}(\.\d{1,2})?$/',
                'zones.*.lower_c'=>'nullable|regex:/^-?\d{1,5}(\.\d{1,2})?$/'];
            $labels += ['zones.*.name'=>'温区名称','zones.*.upper_c'=>'上火温度','zones.*.lower_c'=>'下火温度'];
        }
        if ($key==='energy') {
            $rules += ['meters'=>'required|array|min:1|max:'.($id===null?20:1),'meters.*'=>'array:meter_no,start_at,end_at,start_reading,end_reading,reading_unit,comparable',
                'meters.*.meter_no'=>'required|string|max:50','meters.*.start_at'=>'nullable|date_format:Y-m-d\TH:i',
                'meters.*.end_at'=>'nullable|date_format:Y-m-d\TH:i','meters.*.start_reading'=>'nullable|regex:/^\d{1,12}(\.\d{1,3})?$/',
                'meters.*.end_reading'=>'nullable|regex:/^\d{1,12}(\.\d{1,3})?$/','meters.*.reading_unit'=>'nullable|string|max:20',
                'meters.*.comparable'=>'required|in:0,1'];
            $labels += ['meters'=>'读数项','meters.*.meter_no'=>'读数项名称','meters.*.start_reading'=>'开始读数','meters.*.end_reading'=>'结束读数',
                'meters.*.start_at'=>'开始抄表时间','meters.*.end_at'=>'结束抄表时间','meters.*.reading_unit'=>'表显单位','meters.*.comparable'=>'是否可比较'];
        }
        $labels['entry_key']='提交标识';
        $v=Validator::make($request->all(),$rules,[
            'required'=>':attribute不能为空。','date_format'=>':attribute格式不正确。','after_or_equal'=>':attribute不得早于开始日期。','numeric'=>':attribute必须是有效数字。',
            'regex'=>':attribute数字精度或格式不正确。','max'=>':attribute超出允许范围或长度。','min'=>':attribute低于允许范围。','in'=>':attribute选项无效。',
            'mimes'=>':attribute仅支持 PDF、JPG、PNG、WEBP。','file'=>':attribute上传失败。','between'=>':attribute超出允许范围。','array'=>':attribute结构错误。',
        ],$labels);
        $v->after(function ($v) use ($request,$key) {
            if ($v->errors()->any()) return;
            if ($key==='baking') foreach ((array)$request->input('zones',[]) as $i=>$z) {
                if (($z['name']??null)===null && (($z['upper_c']??null)!==null || ($z['lower_c']??null)!==null))
                    $v->errors()->add("zones.$i.name",'有温度的温区必须填写名称。');
            }
            if ($key==='energy') foreach ((array)$request->input('meters',[]) as $i=>$m) {
                if (($m['start_reading']??null)===null && ($m['end_reading']??null)===null) $v->errors()->add("meters.$i.start_reading",'每个读数项至少填写一个读数。');
                if (!empty($m['start_at']) && !empty($m['end_at']) && $m['end_at'] < $m['start_at']) $v->errors()->add("meters.$i.end_at",'结束时间不可早于开始时间。');
            }
        });
        $data=$v->validate();
        $model=$config['model'];
        $entry=$data['entry_key']??null;
        unset($data['entry_key'],$data['attachment']);
        if ($entry && ($existing=$model::where('entry_key',$entry.'-0')->first())) return [$existing,true];
        if (isset($config['end'])) $data['date_to']=$data['date_to']??$data['date_from'];
        // Absent optional fields mean empty in the complete edit form, not arbitrary updates.
        foreach ($config['fields'] as $f) if ($f['name']!=='attachment' && !array_key_exists($f['name'],$data)) $data[$f['name']]=null;
        if ($key==='quality') foreach (['bacteria_samples','coliform_samples'] as $name) {
            $data[$name]=$data[$name]===null?null:['raw_text'=>$data[$name]];
        }
        if ($key==='baking') $data['zones']=array_values(array_filter($data['zones']??[],fn($z)=>!empty($z['name'])));
        $meters=$data['meters']??[];
        unset($data['meters']);
        $auth=(string)$request->user('web')->getAuthIdentifier();
        $data['updated_by']=Str::limit($auth,64,'');
        $path=null;
        try {
            if ($request->hasFile('attachment') && in_array($key,['quality','invoice'],true)) {
                $path=$request->file('attachment')->store('biscuit/ledger/'.$key,'local');
                if (!$path) throw ValidationException::withMessages(['attachment'=>'附件写入失败，请重试。']);
                $data['attachment_path']=$path;
            }
            [$saved,$duplicate]=DB::transaction(function () use ($key,$model,$entry,$id,$data,$auth,$meters) {
                if ($entry && ($existing=$model::where('entry_key',$entry.'-0')->first())) return [$existing,true];
                $row=$id===null?null:$model::whereKey($id)->lockForUpdate()->firstOrFail();
                $items=$key==='energy'?array_values($meters):[[]];
                $first=null;
                foreach ($items as $i=>$meter) {
                    $values=$data;
                    if ($key==='energy') {
                        foreach (['meter_no','start_at','end_at','start_reading','end_reading','reading_unit','comparable'] as $field) $values[$field]=$meter[$field]??null;
                        $values['reading_diff']=self::difference($values['start_reading'],$values['end_reading'],(int)$values['comparable']);
                    }
                    foreach (['measured_at','start_at','end_at'] as $time) {
                        if (!empty($values[$time])) $values[$time]=str_replace('T',' ',$values[$time]).':00';
                    }
                    if ($row) {
                        // Historical structured samples survive edits when their displayed value was not changed.
                        if ($key==='quality') foreach (['bacteria_samples','coliform_samples'] as $field) {
                            if (($values[$field]['raw_text']??null)===LedgerCatalog::raw($row->$field)) unset($values[$field]);
                        }
                        $row->fill($values)->save();
                    } else {
                        $values['entry_key']=$entry.'-'.$i;
                        $values['operator_id']=ctype_digit($auth)?$auth:null;
                        if ($key==='quality') $values['inspection_no']='QC-'.Str::ulid();
                        $row=$model::create($values);
                    }
                    $first=$first??$row;
                    $row=null;
                }
                return [$first,false];
            },3);
            if ($duplicate && $path) Storage::disk('local')->delete($path);
            return [$saved,$duplicate];
        } catch (QueryException $e) {
            if ($path) Storage::disk('local')->delete($path);
            if ($entry && ($existing=$model::where('entry_key',$entry.'-0')->first())) return [$existing,true];
            throw $e;
        } catch (\Throwable $e) {
            if ($path) Storage::disk('local')->delete($path);
            throw $e;
        }
    }
    public static function difference($start,$end,int $comparable): ?string
    {
        if (!$comparable || $start===null || $end===null || $start==='' || $end==='') return null;
        $milli=static function ($value): int {
            $parts=explode('.',(string)$value,2);
            return (int)$parts[0]*1000+(int)str_pad($parts[1]??'',3,'0');
        };
        $delta=$milli($end)-$milli($start);
        if ($delta<0) return null;
        return intdiv($delta,1000).'.'.str_pad((string)($delta%1000),3,'0',STR_PAD_LEFT);
    }
}
