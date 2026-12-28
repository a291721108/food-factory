<?php
namespace App\Services\Biscuit;

use App\Models\Biscuit\{Product,Material,SalesOrder,StockBatch,StockLog,MaterialInbound,ProductionBatch,ProductionInput,BakingRecord,QualityInspection,EnergyRecord,EquipmentRecord};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Schema,Storage,Validator};
use Illuminate\Validation\ValidationException;
use Illuminate\Database\QueryException;
use InvalidArgumentException;

final class ProductionService
{
    public function __construct(private StockService $stock) {}

    private function fail(string $field,string $message): never
    { throw ValidationException::withMessages([$field=>$message]); }

    private function quantity($qty,string $unit,string $field,bool $allowZero=false): int
    {
        try { return ProductionMath::amount((string)$qty,$unit,$allowZero); }
        catch (InvalidArgumentException $e) { $this->fail($field,$e->getMessage()); }
    }
    private function sum(int $a,int $b,string $field): int
    {
        try {return ProductionMath::add($a,$b);}
        catch (InvalidArgumentException $e) {$this->fail($field,$e->getMessage());}
    }

    private function validate(Request $r): array
    {
        // All quantities are literal decimal strings; no binary floating point.
        $decimal=['required','regex:/^\d{1,7}(?:\.\d{1,3})?$/D'];
        $baseDecimal=['required','regex:/^\d{1,15}(?:\.\d{1,3})?$/D'];
        $date='required|date_format:Y-m-d|before_or_equal:'.now()->toDateString();
        $unit='required|in:克,斤,千克';
        $count='required|integer|min:0|max:'.ProductionMath::MAX_PIECES;
        $rules=[
            'entry_key'=>['required','regex:/^[0-9A-HJKMNP-TV-Z]{26}$/D'],'complete_input'=>'required|in:1',
            'order_id'=>'nullable|integer|min:1','product_id'=>'required|integer|min:1','sugar_material_id'=>'required|integer|min:1',
            'started_on'=>$date,'baked_on'=>$date,'reweighed_on'=>$date,'compressed_on'=>$date,'packed_on'=>$date,'stocked_on'=>$date,'produced_on'=>$date,
            'expires_on'=>'nullable|date_format:Y-m-d','expiry_mode'=>'nullable|in:auto,manual',
            'good_pieces'=>$count,'bad_pieces'=>$count,'packed_pieces'=>$count,'carton_count'=>$count,'loose_boxes'=>$count,'loose_pieces'=>$count,
            'quality_release'=>'nullable|in:1','source_confirm'=>'required|in:1',
            'quality_note'=>'nullable|string|max:500','bad_reason'=>'nullable|string|max:500','loss_reason'=>'nullable|string|max:500','process_note'=>'nullable|string|max:500','remark'=>'nullable|string|max:500',
            'first'=>'required|array|min:1|max:20','second'=>'required|array|min:1|max:20','crush'=>'required|array|min:1|max:20','pack'=>'nullable|array|max:20',
            'evidence'=>'required|array:baked,reweighed,output,packaging',
        ];
        $labels=['entry_key'=>'提交编号','complete_input'=>'表单完整标记','order_id'=>'关联订单','product_id'=>'商品SKU','sugar_material_id'=>'追加白糖物料','quality_release'=>'合格成品放行确认','source_confirm'=>'实际来源确认','quality_note'=>'放行依据','bad_reason'=>'不合格品说明','loss_reason'=>'损耗原因','process_note'=>'重量差异/异常说明','remark'=>'备注',
            'started_on'=>'实际开工日','baked_on'=>'小圆出炉日','reweighed_on'=>'复称日','compressed_on'=>'压缩完成日','packed_on'=>'包装完成日','stocked_on'=>'实际入库日','produced_on'=>'标签生产日期','expires_on'=>'标签到期日期','expiry_mode'=>'保质期计算方式','good_pieces'=>'合格块数','bad_pieces'=>'不合格块数','packed_pieces'=>'实际入库包装块数','carton_count'=>'整箱数','loose_boxes'=>'未装箱盒数','loose_pieces'=>'散块数'];
        foreach (['baked'=>'出炉','reweighed'=>'复称','output'=>'压缩产出','loss'=>'实际损耗'] as $key=>$label) {
            $rules[$key.'_qty']=$key==='loss'?['nullable',$decimal[1]]:$decimal;
            $rules[$key.'_unit']=$unit;
            $labels[$key.'_qty']=$label.'重量';$labels[$key.'_unit']=$label.'单位';
        }
        foreach (['first'=>'初次投料','second'=>'追加原料','pack'=>'包材使用','crush'=>'小圆碎料'] as $key=>$label) {
            $rules[$key.'.*']='array:round_no,used_on,measured_time,material_id,qty,unit,allocations,photos,photo_count,photo_reason,remark';
            $rules[$key.'.*.round_no']='required|integer|min:1|max:999';
            $rules[$key.'.*.used_on']=$date;$rules[$key.'.*.measured_time']='nullable|date_format:H:i';
            $rules[$key.'.*.qty']=$decimal;$rules[$key.'.*.unit']=$key==='pack'?'required|in:个':$unit;
            $rules[$key.'.*.remark']='nullable|string|max:500';
            foreach (['round_no'=>'投料序号','used_on'=>'实际日期','measured_time'=>'称重时间','qty'=>'称重数量','unit'=>'单位','remark'=>'说明'] as $field=>$name) $labels[$key.'.*.'.$field]=$label.$name;
            if ($key!=='crush') {
                $rules[$key.'.*.material_id']='required|integer|min:1';
                $rules[$key.'.*.allocations']='required|array|min:1|max:5';
                $rules[$key.'.*.allocations.*']='array:stock_id,qty';
                $rules[$key.'.*.allocations.*.stock_id']='required|integer|min:1';
                $rules[$key.'.*.allocations.*.qty']=$baseDecimal;
                $labels[$key.'.*.material_id']=$label.'物料';$labels[$key.'.*.allocations']=$label.'实际来源（最多5个）';$labels[$key.'.*.allocations.*.stock_id']=$label.'来源批次';$labels[$key.'.*.allocations.*.qty']=$label.'来源数量';
            }
            $this->photoRules($rules,$labels,$key.'.*',$label);
        }
        foreach (['baked'=>'出炉称重','reweighed'=>'复称','output'=>'压缩产出称重','packaging'=>'包装'] as $key=>$label) {
            $rules['evidence.'.$key]='required|array:photos,photo_count,photo_reason,measured_time';
            $rules['evidence.'.$key.'.measured_time']='nullable|date_format:H:i';
            $this->photoRules($rules,$labels,'evidence.'.$key,$label);
        }
        return Validator::make($r->all(),$rules,[
            'required'=>':attribute不能为空。','regex'=>':attribute格式不正确，最多3位小数。','integer'=>':attribute必须是整数。','in'=>':attribute选项不正确。',
            'date_format'=>':attribute日期或时间格式错误。','before_or_equal'=>':attribute不能晚于今天。','array'=>':attribute结构无效。','max'=>':attribute超出数量、长度或文件大小限制。',
            'min'=>':attribute低于允许范围。','file'=>':attribute上传失败。','mimes'=>':attribute只支持JPG、PNG、WEBP。','uploaded'=>':attribute上传失败，请检查PHP及Nginx上传限制。'
        ],$labels)->validate();
    }

    private function photoRules(array &$rules,array &$labels,string $prefix,string $label): void
    {
        $rules[$prefix.'.photos']='nullable|array|max:5';
        $rules[$prefix.'.photos.*']='file|mimes:jpg,jpeg,png,webp|max:5120';
        $rules[$prefix.'.photo_count']='required|integer|min:0|max:5';
        $rules[$prefix.'.photo_reason']='nullable|string|max:500';
        $labels[$prefix.'.photos']=$label.'照片';$labels[$prefix.'.photos.*']=$label.'照片';
        $labels[$prefix.'.photo_count']=$label.'照片数量';$labels[$prefix.'.photo_reason']=$label.'照片缺失原因';
    }

    private function checkEvidence(array $row,string $field,bool $required,int &$total): void
    {
        $n=count($row['photos']??[]);
        if ($n!==(int)$row['photo_count']) $this->fail($field.'.photos','照片数量与实际上传不一致，可能超过服务器上传限制，请重新选择照片。');
        if ($required&&$n===0&&empty($row['photo_reason'])) $this->fail($field.'.photo_reason','未上传该次照片，请填写实际缺失原因（不能伪造）。');
        $total+=$n;
    }

    private function storeEvidence(array $row,array &$paths): array
    {
        $photos=[];
        foreach ($row['photos']??[] as $file) {
            $path=$file->store('biscuit/production/photos','local');
            if (!$path) $this->fail('photos','工作照保存失败，请重试。');
            $paths[]=$path;$photos[]=$path;
        }
        return ['paths'=>$photos,'missing_reason'=>$photos?null:($row['photo_reason']??null),'measured_time'=>$row['measured_time']??null];
    }

    private function replay(string $entry): ?ProductionBatch
    {
        $p=ProductionBatch::where('entry_key',$entry)->first();
        if ($p&&$p->snapshot_version!==1) $this->fail('entry_key','提交标识与旧记录冲突，请重新打开表单。');
        return $p;
    }

    public function save(Request $r): array
    {
        $v=$this->validate($r);$entry=$v['entry_key'];
        if ($existing=$this->replay($entry)) return [$existing,true];
        foreach (['baked_on'=>'started_on','reweighed_on'=>'baked_on','compressed_on'=>'reweighed_on','packed_on'=>'compressed_on','stocked_on'=>'packed_on'] as $end=>$start)
            if ($v[$end]<$v[$start]) $this->fail($end,'实际日期顺序不正确，请按开工、出炉、复称、压缩、包装、入库顺序核对。');
        if ($v['produced_on']<$v['started_on']||$v['produced_on']>$v['packed_on']) $this->fail('produced_on','标签生产日期应在本批开工至包装日期之间，请核实。');
        $good=(int)$v['good_pieces'];$bad=(int)$v['bad_pieces'];$packed=(int)$v['packed_pieces'];
        if ($good+$bad>ProductionMath::MAX_PIECES||$packed>$good) $this->fail('packed_pieces','包装入库块数不能超过合格块数，合格+不合格总数不得超过100000000。');
        if ($bad>0&&empty($v['bad_reason'])) $this->fail('bad_reason','请说明实际不合格品的情况。');
        if ($packed>0&&trim((string)($v['quality_note']??''))==='') $this->fail('quality_note','请在「包装及成品入库数量 → 成品保质期及入库确认」填写实际质量放行依据。');
        if ($packed>0&&(int)($v['quality_release']??0)!==1) $this->fail('quality_release','请在「成品保质期及入库确认」核实并勾选成品可入库。');
        if ($packed>0&&empty($v['pack'])) $this->fail('pack','有包装入库时必须记录实际包材领用。');

        $weights=[];
        foreach (['baked','reweighed','output'] as $key) $weights[$key]=$this->quantity($v[$key.'_qty'],$v[$key.'_unit'],$key.'_qty',$key==='output'&&($good+$bad===0));
        $weights['loss']=isset($v['loss_qty'])?$this->quantity($v['loss_qty'],$v['loss_unit'],'loss_qty',true):null;
        if ($weights['loss']!==null&&$weights['loss']>0&&empty($v['loss_reason'])) $this->fail('loss_reason','实际损耗大于零时请填写原因。');

        $totalFiles=0;$groups=[];$allocations=[];$crushed=0;$crushRounds=[];$sugarRounds=[];
        $ranges=['first'=>[$v['started_on'],$v['baked_on']], 'crush'=>[$v['reweighed_on'],$v['compressed_on']], 'second'=>[$v['reweighed_on'],$v['compressed_on']], 'pack'=>[$v['compressed_on'],$v['packed_on']]];
        $stageMap=['first'=>1,'second'=>2,'pack'=>3];
        foreach ($ranges as $kind=>[$minDate,$maxDate]) {
            $sequence=0;
            foreach ($v[$kind]??[] as $index=>$row) {
                $field=$kind.'.'.$index;$key=$kind.'-'.(++$sequence);
                $this->checkEvidence($row,$field,$kind!=='pack',$totalFiles);
                if ($row['used_on']<$minDate||$row['used_on']>$maxDate) $this->fail($field.'.used_on','本次称重日期超出对应工序的实际日期范围。');
                $milli=$this->quantity($row['qty'],$row['unit'],$field.'.qty');
                $round=(int)$row['round_no'];
                $group=['key'=>$key,'kind'=>$kind,'round_no'=>$round,'used_on'=>$row['used_on'],'measured_time'=>$row['measured_time']??null,'input_qty'=>StockMath::format(StockMath::scaled((string)$row['qty'])),'input_unit'=>$row['unit'],'qty'=>StockMath::format($milli),'base_unit'=>$kind==='pack'?'pcs':'g','remark'=>$row['remark']??null];
                if ($kind==='crush') {
                    if (isset($crushRounds[$round])) $this->fail($field.'.round_no','同一压缩投料序号只录一行碎料重量；多次投料请使用不同序号。');
                    $crushRounds[$round]=$row['used_on'];$crushed=$this->sum($crushed,$milli,$field.'.qty');
                } else {
                    $group['material_id']=(int)$row['material_id'];$sum=0;$seen=[];
                    foreach ($row['allocations'] as $a=>$allocation) {
                        $stockId=(int)$allocation['stock_id'];$qty=StockMath::scaled((string)$allocation['qty']);
                        if ($qty<=0||($kind==='pack'&&$qty%1000!==0)) $this->fail($field.'.allocations.'.$a.'.qty','来源数量必须为正数，包材必须是整数个。');
                        if (isset($seen[$stockId])) $this->fail($field.'.allocations','同次称重的同一来源批次请合并为一行。');
                        $seen[$stockId]=true;$sum=$this->sum($sum,$qty,$field.'.allocations');
                        $allocations[]=['stock_id'=>$stockId,'material_id'=>(int)$row['material_id'],'stage'=>$stageMap[$kind],'weigh_key'=>$key,'round_no'=>$round,'used_on'=>$row['used_on'],'qty'=>StockMath::format($qty),'base_unit'=>$group['base_unit'],'input_qty'=>$group['input_qty'],'input_unit'=>$group['input_unit'],'field'=>$field.'.allocations.'.$a];
                    }
                    if ($sum!==$milli) $this->fail($field.'.allocations','各个来源分配量之和必须等于本次实际称重量（克或个）。');
                    if ($kind==='second'&&(int)$row['material_id']===(int)$v['sugar_material_id']) $sugarRounds[$round]=true;
                }
                $groups[$key]=['data'=>$group,'row'=>$row];
            }
        }
        foreach ($groups as $g) {
            $d=$g['data'];
            if ($d['kind']==='second'&&(!isset($crushRounds[$d['round_no']])||$crushRounds[$d['round_no']]!==$d['used_on'])) $this->fail('second','每次追加原料必须对应同一投料序号、同一日期的小圆碎料记录。');
        }
        foreach ($crushRounds as $round=>$date) if (!isset($sugarRounds[$round])) $this->fail('second','第'.$round.'次压缩投料缺少所选白糖物料的实际来源与重量。');
        if ($crushed!==$weights['reweighed']&&empty($v['process_note'])) $this->fail('process_note','碎料总称重与复称重量有差异，请填写实际原因；系统不自动认定为损耗。');
        foreach (['baked','reweighed','output','packaging'] as $kind) $this->checkEvidence($v['evidence'][$kind],'evidence.'.$kind,$kind!=='packaging'||$packed>0,$totalFiles);
        if ($totalFiles>60) $this->fail('photos','单次生产最多60张照片（每次称重最多5张）。');

        $actor=(string)$r->user('web')->getAuthIdentifier();$paths=[];$photos=[];
        try {
            foreach ($groups as $key=>$g) $photos[$key]=$this->storeEvidence($g['row'],$paths);
            foreach ($v['evidence'] as $key=>$row) $photos[$key]=$this->storeEvidence($row,$paths);
            [$saved,$duplicate]=DB::transaction(function()use($v,$entry,$actor,$weights,$crushed,$good,$bad,$packed,$groups,$allocations,$photos) {
                if ($existing=$this->replay($entry)) return [$existing,true];
                $order=null;
                if (!empty($v['order_id'])) {
                    $order=SalesOrder::whereKey($v['order_id'])->lockForUpdate()->first();
                    if (!$order||$order->snapshot_version!==1||!in_array($order->status,[1,2],true)) $this->fail('order_id','请选择真实有效且未完成的大客户订单，或不关联订单。');
                }
                $product=Product::whereKey($v['product_id'])->lockForUpdate()->first();
                if (!$product||$product->status!==1||empty($product->recipe_code)||StockMath::scaled((string)$product->piece_weight_g)<=0) $this->fail('product_id','商品SKU须启用且已配置实际配方编号和克重。');
                // Recalculate with the locked SKU, not a client-supplied shelf life or date.
                $expectedExpiry=ProductionMath::expiryDate($v['produced_on'],$product->shelf_life_months);
                $expiryMode=$v['expiry_mode']??(!empty($v['expires_on'])?'manual':'auto');
                if ($expiryMode==='auto') {
                    if ($expectedExpiry!==null&&!empty($v['expires_on'])&&$v['expires_on']!==$expectedExpiry)
                        $this->fail('expires_on','当前SKU计算到期日为 '.$expectedExpiry.'，请核对刷新后的日期再提交。');
                    $v['expires_on']=$expectedExpiry;
                }
                if ($packed>0&&empty($v['expires_on'])) $this->fail('expires_on','请检查商品SKU的保质期配置及标签生产日期，或录入核实的实际标签到期日期。');
                if (!empty($v['expires_on'])&&$v['expires_on']<$v['stocked_on']) $this->fail('expires_on','标签到期日不能早于实际入库日期，请在成品保质期区域核实。');
                if ($order&&!$order->items()->where('product_id',$product->id)->where('recipe_code',$product->recipe_code)->where('piece_weight_g',$product->piece_weight_g)->where('pieces_per_box',$product->pieces_per_box)->where('pieces_per_carton',$product->pieces_per_carton)->exists())
                    $this->fail('product_id','订单中没有相同SKU、配方及包装快照；不要将不同配方的产量关联到该订单。');
                try {$packTotal=ProductionMath::packed((int)$v['carton_count'],(int)$v['loose_boxes'],(int)$v['loose_pieces'],$product->pieces_per_carton,$product->pieces_per_box);}
                catch(InvalidArgumentException $e){$this->fail('packed_pieces',$e->getMessage());}
                if ($packTotal!==$packed) $this->fail('packed_pieces','整箱内块数 + 未装箱盒内块数 + 散块数，必须等于实际包装入库块数。');

                $materialIds=array_unique(array_merge(array_column($allocations,'material_id'),[(int)$v['sugar_material_id']]));
                $materials=Material::whereIn('id',$materialIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
                $sugar=$materials->get($v['sugar_material_id']);
                if (!$sugar||$sugar->status!==1||$sugar->type!==1||$sugar->base_unit!=='g') $this->fail('sugar_material_id','请选择真实且启用的食品白糖物料。');
                $ids=array_values(array_unique(array_column($allocations,'stock_id')));
                $stocks=StockBatch::whereIn('id',$ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
                $rows=[];$byStock=[];$byMaterial=[];$process=[];$foodTotal=0;
                foreach ($groups as $key=>$g) {
                    $d=$g['data'];if (isset($d['material_id'])) {
                        $mat=$materials->get($d['material_id']);
                        if (!$mat||$mat->status!==1||$mat->type!==($d['kind']==='pack'?2:1)||$mat->base_unit!==$d['base_unit']) $this->fail('material','实际称重物料已停用或类型/单位不匹配。');
                        $d['material_name']=$mat->name;$d['material_code']=$mat->code;
                    }
                    $process[$key]=$d;
                }
                foreach ($allocations as $a) {
                    $s=$stocks->get($a['stock_id']);$m=$materials->get($a['material_id']);$field=$a['field'];
                    if (!$s||!$m||(int)$s->material_id!==$a['material_id']||$s->type!==($a['stage']===3?4:1)||$s->base_unit!==$a['base_unit']||!StockService::usable($s,$a['used_on']))
                        $this->fail($field.'.stock_id','来源批次与物料不符、在实际使用日期未入库/过期、已隔离或无可用余额。');
                    $source=MaterialInbound::find($s->source_id);
                    if (!$source||$source->snapshot_version!==1||$source->status!==1||(int)$source->material_id!==$a['material_id']) $this->fail($field.'.stock_id','原始到货来源不存在或已冲销。');
                    $q=StockMath::scaled($a['qty']);
                    if ($a['stage']!==3) $foodTotal=$this->sum($foodTotal,$q,$field.'.qty');
                    $byStock[$s->id]['qty']=$this->sum($byStock[$s->id]['qty']??0,$q,$field.'.qty');
                    $byStock[$s->id]['date']=max($byStock[$s->id]['date']??$a['used_on'],$a['used_on']);
                    if ($byStock[$s->id]['qty']>StockMath::scaled($s->remain_qty,true)) $this->fail($field.'.qty','同一库存批次在全部投料中的累计使用量超过剩余库存：'.$s->lot_no);
                    $mid=$m->id;
                    $byMaterial[$mid]['material_id']=$mid;$byMaterial[$mid]['name']=$m->name;$byMaterial[$mid]['base_unit']=$m->base_unit;
                    $byMaterial[$mid]['stage'.$a['stage']]=$this->sum($byMaterial[$mid]['stage'.$a['stage']]??0,$q,$field.'.qty');
                    unset($a['field']);
                    $rows[]=$a+['inbound_id'=>$source->id,'material_code'=>$m->code,'material_name'=>$m->name,'lot_no'=>$s->lot_no,'created_at'=>now()];
                }
                foreach ($byMaterial as &$sums) {
                    $total=0;
                    foreach ([1,2,3] as $stage) { $n=$sums['stage'.$stage]??0;$total=$this->sum($total,$n,'stock');$sums['stage'.$stage]=StockMath::format($n); }
                    $sums['total']=StockMath::format($total);
                }
                unset($sums);
                try {$lossRate=ProductionMath::lossRate($weights['loss'],$foodTotal);}
                catch(InvalidArgumentException $e){$this->fail('loss_qty',$e->getMessage());}
                $recipePrefix=substr(preg_replace('/[^A-Za-z0-9_-]/','',(string)$product->recipe_code)?:'R',0,30);
                $batchNo='YS-'.$recipePrefix.'-'.str_replace('-','',$v['produced_on']).'-'.$entry;
                $batch=ProductionBatch::create(array_intersect_key($v,array_flip(['started_on','baked_on','reweighed_on','compressed_on','packed_on','stocked_on','produced_on','expires_on','quality_note','loss_reason','bad_reason','process_note','remark']))+[
                    'batch_no'=>$batchNo,'entry_key'=>$entry,'order_id'=>$order?->id,'order_no'=>$order?->order_no,'customer_name'=>$order?->customer_name,'product_id'=>$product->id,
                    'sku_code'=>$product->sku_code,'product_name'=>$product->name,'recipe_code'=>$product->recipe_code,'flavor'=>$product->flavor,
                    'piece_weight_g'=>$product->piece_weight_g,'pieces_per_box'=>$product->pieces_per_box,'pieces_per_carton'=>$product->pieces_per_carton,'piece_price_snapshot'=>$product->unit_price,'shelf_life_months'=>$product->shelf_life_months,
                    'sugar_material_id'=>$sugar->id,'sugar_material_name'=>$sugar->name,
                    'baked_weight_g'=>StockMath::format($weights['baked']),'reweighed_weight_g'=>StockMath::format($weights['reweighed']),'crushed_weight_g'=>StockMath::format($crushed),
                    'output_weight_g'=>StockMath::format($weights['output']),'loss_g'=>$weights['loss']===null?null:StockMath::format($weights['loss']),
                    'good_pieces'=>$good,'bad_pieces'=>$bad,'packed_pieces'=>$packed,'carton_count'=>(int)$v['carton_count'],'loose_boxes'=>(int)$v['loose_boxes'],'loose_pieces'=>(int)$v['loose_pieces'],
                    'process_data'=>['groups'=>array_values($process),'totals'=>array_values($byMaterial),'external_food_g'=>StockMath::format($foodTotal),'actual_loss_rate_pct'=>$lossRate,'weights'=>array_combine(['baked','reweighed','output','loss'],array_map(fn($k)=>['qty'=>$v[$k.'_qty']??null,'unit'=>$v[$k.'_unit']],['baked','reweighed','output','loss'])),'released'=>$packed>0,'expiry_mode'=>$expiryMode,'sku_calculated_expires_on'=>$expectedExpiry],
                    'photo_groups'=>$photos,'status'=>1,'snapshot_version'=>1,'created_by'=>$actor,
                ]);
                // Each actual source allocation is persisted before the aggregate movement.
                foreach ($rows as $row) ProductionInput::create($row+['production_id'=>$batch->id]);
                ksort($byStock,SORT_NUMERIC);
                foreach ($byStock as $id=>$use) $this->stock->applyLocked($stocks->get($id),-$use['qty'],'PROD:'.$batch->id.':INPUT:'.$id,'INPUT',$batch->id,$use['date'],$actor,'实际生产领用（含全部投料及包材）');
                if ($packed>0) $this->stock->createForProduction($batch,$actor);
                return [$batch,false];
            },3);
            if ($duplicate&&$paths) Storage::disk('local')->delete($paths);
            return [$saved,$duplicate];
        } catch (QueryException $e) {
            if ($paths) Storage::disk('local')->delete($paths);
            if ($existing=$this->replay($entry)) return [$existing,true];
            throw $e;
        } catch (\Throwable $e) {
            if ($paths) Storage::disk('local')->delete($paths);
            throw $e;
        }
    }

    public function reverseReason(ProductionBatch $batch, $finished=null): ?string
    {
        if ($batch->snapshot_version!==1||$batch->status!==1) return '历史待核验或已冲销记录不能直接更改。';
        if ($batch->baking()->exists()||$batch->inspections()->exists()||$batch->energy()->exists()||$batch->equipment()->exists()||($finished&&QualityInspection::where('stock_id',$finished->id)->exists())) return '已关联日常台账，需要人工核验后更正，不直接冲销。';
        // Existing prototype tables vary. Do not bypass unknown downstream structures.
        foreach (['product_unit','product_trace_code','trace_code','product_piece','trace_item','product_single','product_item','product_instance','shipment_item'] as $table) {
            if (!Schema::hasTable($table)) continue;
            $checks=[];
            if (Schema::hasColumn($table,'production_id')) $checks['production_id']=$batch->id;
            if (Schema::hasColumn($table,'production_batch_id')) $checks['production_batch_id']=$batch->id;
            if (Schema::hasColumn($table,'stock_id')&&$finished) $checks['stock_id']=$finished->id;
            if (!$checks) return '存在未确认的后续单品或出库结构，不能安全冲销。';
            foreach ($checks as $column=>$id) if (DB::table($table)->where($column,$id)->exists()) return '已有单品或发货记录引用该批次，禁止直接冲销。';
        }
        if ($batch->packed_pieces>0&&(!$finished||$finished->snapshot_version!==1||$finished->status!==1||$finished->remain_piece_count!==$batch->packed_pieces||
            $finished->logs()->count()!==1||!$finished->logs()->where('biz_type','OUTPUT')->exists()||!$this->stock->reconcile($finished))) return '成品批次缺失或已有后续库存变化，禁止直接冲销。';
        if ($batch->packed_pieces===0&&$finished) return '成品库存关联异常，禁止直接冲销。';
        return null;
    }

    public function reverse(int $id,string $reason,string $actor): ProductionBatch
    {
        return DB::transaction(function()use($id,$reason,$actor){
            $batch=ProductionBatch::whereKey($id)->lockForUpdate()->firstOrFail();
            if ($batch->status===2&&$batch->snapshot_version===1) return $batch;
            $inputs=$batch->inputs()->get();
            $totals=[];
            foreach ($inputs as $input) $totals[$input->stock_id]=$this->sum($totals[$input->stock_id]??0,StockMath::scaled($input->qty),'reverse');
            if (!$totals) $this->fail('reverse','缺少实际来源明细，禁止冲销。');
            $keys=array_keys($totals);
            $finishedId=$batch->stock()->value('id');
            if ($finishedId) $keys[]=$finishedId;
            $locked=StockBatch::whereIn('id',$keys)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $finished=$finishedId?$locked->get($finishedId):null;
            if ($why=$this->reverseReason($batch,$finished)) $this->fail('reverse',$why);
            foreach ($totals as $stockId=>$qty) {
                $s=$locked->get($stockId);
                $original=StockLog::where('op_key','PROD:'.$batch->id.':INPUT:'.$stockId)->first();
                if (!$s||!$original||$original->biz_type!=='INPUT'||(int)$original->stock_id!==(int)$stockId||(int)$original->biz_id!==(int)$batch->id||StockMath::scaled($original->change_qty,true)!==-$qty)
                    $this->fail('reverse','原始投料流水异常，不能恢复库存。');
            }
            // Physically mistaken record only: restore exact original sources; never treat consumed food as returned.
            foreach ($totals as $stockId=>$qty) $this->stock->applyLocked($locked->get($stockId),$qty,'PROD:'.$id.':RESTORE:'.$stockId,'PROD_RESTORE',$id,now()->toDateString(),$actor,$reason);
            if ($finished) {
                $this->stock->applyFinishedLocked($finished,-$batch->packed_pieces,'PROD:'.$id.':VOID','PROD_VOID',$id,now()->toDateString(),$actor,$reason);
                $finished->fill(['status'=>2,'updated_by'=>$actor])->save();
            }
            $batch->fill(['status'=>2,'reverse_reason'=>$reason,'reversed_at'=>now(),'reversed_by'=>$actor])->save();
            return $batch;
        },3);
    }

    public function linkLedger(int $id,string $kind,int $recordId): void
    {
        DB::transaction(function()use($id,$kind,$recordId){
            $batch=ProductionBatch::whereKey($id)->lockForUpdate()->firstOrFail();
            if ($batch->snapshot_version!==1||$batch->status!==1) $this->fail('ledger','只允许关联有效生产批次。');
            $model=match($kind){'baking'=>BakingRecord::class,'quality'=>QualityInspection::class,'energy'=>EnergyRecord::class,'equipment'=>EquipmentRecord::class,default=>throw new \InvalidArgumentException('Unknown ledger type.')};
            $row=$model::whereKey($recordId)->lockForUpdate()->firstOrFail();
            if ($row->production_id&&(int)$row->production_id!==$id) $this->fail('ledger','该台账已关联其他生产批次，禁止重新分配。');
            if ($kind==='quality'&&$row->stock_id&& (int)$row->stock_id!==(int)$batch->stock()->value('id')) $this->fail('ledger','该质检已关联其他库存，不能作为本批成品质检。');
            $date=$kind==='quality'?$row->inspection_date:$row->record_date;
            if ($date<$batch->started_on||($kind==='baking'&&$date>$batch->baked_on)||(in_array($kind,['energy','equipment'],true)&&$date>$batch->packed_on)) $this->fail('ledger','台账日期与实际生产阶段不匹配，请核对。');
            $row->production_id=$id;$row->save();
        },3);
    }
}
