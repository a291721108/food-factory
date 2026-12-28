<?php
namespace App\Services\Biscuit;

use App\Models\Biscuit\{Material,MaterialInbound,SalesOrder,StockBatch};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Schema,Storage,Validator};
use Illuminate\Validation\ValidationException;
use Illuminate\Database\QueryException;
use InvalidArgumentException;

final class InboundService
{
    public function __construct(private StockService $stock) {}

    private function replay(string $receipt): ?MaterialInbound
    {
        $row=MaterialInbound::where('receipt_no',$receipt)->orderBy('id')->first();
        if ($row&&$row->snapshot_version!==1) StockService::reject('提交编号与历史记录冲突，请刷新。','entry_key');
        return $row;
    }

    public function save(Request $r): array
    {
        $rules=[
            'entry_key'=>['required','string','regex:/^[0-9A-HJKMNP-TV-Z]{26}$/D'],
            'inbound_date'=>'required|date_format:Y-m-d|before_or_equal:'.now()->toDateString(),
            'order_id'=>'nullable|integer|min:1','source_type'=>'required|in:1,2,3',
            'receipt_total_cost'=>['nullable','regex:/^\d{1,14}(?:\.\d{1,2})?$/D'],'receipt_remark'=>'nullable|string|max:500',
            'lines'=>'required|array|min:1|max:30',
            'lines.*'=>'array:material_id,input_qty,input_unit,unit_content,supplier_name,manufacturer_name,supplier_batch_no,batch_raw,manufactured_on,expires_on,shelf_life_text,quality_status,quality_note,report_no,report,photos,remark',
            'lines.*.material_id'=>'required|integer|min:1','lines.*.input_qty'=>['required','regex:/^\d{1,7}(?:\.\d{1,3})?$/D'],
            'lines.*.input_unit'=>'required|in:克,斤,千克,袋,件,个,盒,箱','lines.*.unit_content'=>['nullable','regex:/^\d{1,7}(?:\.\d{1,3})?$/D'],
            'lines.*.supplier_name'=>'nullable|string|max:150','lines.*.manufacturer_name'=>'nullable|string|max:150',
            'lines.*.supplier_batch_no'=>'nullable|string|max:100','lines.*.batch_raw'=>'nullable|string|max:250',
            'lines.*.manufactured_on'=>'nullable|date_format:Y-m-d','lines.*.expires_on'=>'nullable|date_format:Y-m-d',
            'lines.*.shelf_life_text'=>'nullable|string|max:50','lines.*.quality_status'=>'required|in:0,1,2',
            'lines.*.quality_note'=>'nullable|string|max:500','lines.*.report_no'=>'nullable|string|max:250','lines.*.remark'=>'nullable|string|max:500',
            'lines.*.report'=>'nullable|file|mimes:pdf,jpg,jpeg,png,webp|max:10240',
            'lines.*.photos'=>'nullable|array|max:5','lines.*.photos.*'=>'file|mimes:jpg,jpeg,png,webp|max:5120',
        ];
        $v=Validator::make($r->all(),$rules,[
            'required'=>':attribute不能为空。','date_format'=>':attribute日期格式不正确。','before_or_equal'=>'到货日期不能晚于今天。',
            'in'=>':attribute选项无效。','regex'=>':attribute格式或精度错误。','integer'=>':attribute必须为正整数。',
            'string'=>':attribute必须为文本。','array'=>':attribute结构错误。','file'=>':attribute上传失败。',
            'max'=>':attribute超出长度或大小限制。','min'=>':attribute数量或值不正确。','mimes'=>':attribute文件类型不支持。','uploaded'=>':attribute上传失败，请检查服务器大小限制。'
        ],[
            'entry_key'=>'提交标识','inbound_date'=>'实际到货日期','order_id'=>'关联订单','source_type'=>'来源类别','receipt_total_cost'=>'采购总金额',
            'receipt_remark'=>'单据备注','lines'=>'到货明细（最多30行）','lines.*.material_id'=>'物料','lines.*.input_qty'=>'实收数量','lines.*.input_unit'=>'录入单位','lines.*.unit_content'=>'单位换算量',
            'lines.*.supplier_name'=>'供应商','lines.*.manufacturer_name'=>'生产厂家','lines.*.supplier_batch_no'=>'厂家批号','lines.*.batch_raw'=>'标签原文',
            'lines.*.manufactured_on'=>'生产日期','lines.*.expires_on'=>'到期日期','lines.*.shelf_life_text'=>'保质期标签','lines.*.quality_status'=>'质量状态','lines.*.quality_note'=>'质量备注','lines.*.report_no'=>'报告编号',
            'lines.*.report'=>'检验报告','lines.*.photos'=>'原料照片','lines.*.photos.*'=>'原料照片','lines.*.remark'=>'明细备注',
        ])->validate();
        $receipt='RCV-'.$v['entry_key'];
        if ($existing=$this->replay($receipt)) return [$existing,true];
        if ((int)$v['source_type']!==1 && !empty($v['order_id'])) StockService::reject('期初和内部来源不得关联订单。','order_id');
        $count=0;
        foreach ($v['lines'] as $line) $count+=count($line['photos']??[])+(isset($line['report'])?1:0);
        if ($count>15) StockService::reject('一次最多上传15个文件，请分单登记。','lines');
        $actor=(string)$r->user('web')->getAuthIdentifier();$paths=[];$stored=[];
        try {
            // Save only validated files to a private location. Cleanup on every unsuccessful transaction.
            foreach ($v['lines'] as $index=>$line) {
                $photos=[];
                foreach ($line['photos']??[] as $file) {
                    $path=$file->store('biscuit/inbound/photos','local');
                    if (!$path) StockService::reject('照片写入失败，请重试。',"lines.$index.photos");
                    $paths[]=$path;$photos[]=$path;
                }
                $report=null;
                if (!empty($line['report'])) {
                    $report=$line['report']->store('biscuit/inbound/reports','local');
                    if (!$report) StockService::reject('报告写入失败，请重试。',"lines.$index.report");
                    $paths[]=$report;
                }
                $stored[$index]=['photo_paths'=>$photos?:null,'report_path'=>$report];
            }
            [$row,$duplicate]=DB::transaction(function()use($v,$receipt,$actor,$stored){
                if ($existing=$this->replay($receipt)) return [$existing,true];
                if (!empty($v['order_id'])) {
                    $order=SalesOrder::whereKey($v['order_id'])->lockForUpdate()->first();
                    if (!$order||$order->snapshot_version!==1||!in_array($order->status,[1,2],true)) StockService::reject('请选择有效、未完成的大客户订单，或不关联订单。','order_id');
                }
                $materials=Material::whereIn('id',array_column($v['lines'],'material_id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
                $first=null;$lineNo=0;
                foreach ($v['lines'] as $index=>$line) {
                    $mat=$materials->get($line['material_id']);
                    if (!$mat||$mat->status!==1||!in_array($mat->type,[1,2],true)||$mat->base_unit!==($mat->type===1?'g':'pcs')) StockService::reject('请选择启用且单位有效的物料。',"lines.$index.material_id");
                    try {$calc=StockMath::inbound($mat->type,$line['input_unit'],(string)$line['input_qty'],isset($line['unit_content'])?(string)$line['unit_content']:null);}
                    catch(InvalidArgumentException $e){StockService::reject($e->getMessage(),"lines.$index.input_qty");}
                    $made=$line['manufactured_on']??null;$expiry=$line['expires_on']??null;$arrival=$v['inbound_date'];$quality=(int)$line['quality_status'];
                    if ($made&&$made>$arrival) StockService::reject('生产日期不可晚于到货日期。',"lines.$index.manufactured_on");
                    if ($made&&$expiry&&$expiry<$made) StockService::reject('到期日期不可早于生产日期。',"lines.$index.expires_on");
                    if ($quality===1&&(($mat->type===1&&(!$made||!$expiry))||($expiry&&$expiry<$arrival))) StockService::reject('食品原料需核实生产及到期日期；到货时已过期也不能确认为可用，请选隔离或不可用。',"lines.$index.quality_status");
                    if ((int)$v['source_type']===2&&empty($line['remark'])&&empty($v['receipt_remark'])) StockService::reject('期初库存需说明实际核实依据。',"lines.$index.remark");
                    $data=array_intersect_key($line,array_flip(['supplier_name','manufacturer_name','supplier_batch_no','batch_raw','manufactured_on','expires_on','shelf_life_text','quality_note','report_no','remark']));
                    $lineNo++;
                    $row=MaterialInbound::create($data+$calc+$stored[$index]+[
                        'inbound_no'=>$receipt.'-'.str_pad((string)$lineNo,3,'0',STR_PAD_LEFT),'receipt_no'=>$receipt,'order_id'=>$v['order_id']??null,
                        'material_id'=>$mat->id,'material_code'=>$mat->code,'material_name'=>$mat->name,'material_type'=>$mat->type,
                        'source_type'=>(int)$v['source_type'],'inbound_date'=>$arrival,'initial_quality_status'=>$quality,
                        'receipt_total_cost'=>$lineNo===1?($v['receipt_total_cost']??null):null,'receipt_remark'=>$lineNo===1?($v['receipt_remark']??null):null,
                        'status'=>1,'snapshot_version'=>1,'created_by'=>$actor,'operator_id'=>ctype_digit($actor)?$actor:null,'created_at'=>now(),
                    ]);
                    $this->stock->createForInbound($row,$actor);
                    $first=$first??$row;
                }
                return [$first,false];
            },3);
            if ($duplicate&&$paths) Storage::disk('local')->delete($paths);
            return [$row,$duplicate];
        } catch(QueryException $e) {
            if ($paths) Storage::disk('local')->delete($paths);
            if ($existing=$this->replay($receipt)) return [$existing,true];
            throw $e;
        } catch(\Throwable $e) {
            if ($paths) Storage::disk('local')->delete($paths);
            throw $e;
        }
    }

    public function reverseReason($rows,$stocks): ?string
    {
        if ($rows->isEmpty()||$rows->contains(fn($r)=>$r->snapshot_version!==1||$r->status!==1)) return '旧版、已冲销或来源未核验的到货单不能直接冲销。';
        if ($stocks->count()!==$rows->count()) return '库存与到货行对应异常，需先核验。';
        foreach ($rows as $row) {
            $s=$stocks->where('source_id',$row->id)->first();
            if (!$s||$s->snapshot_version!==1||$s->status!==1||$s->remain_qty!==$s->in_qty||$s->logs()->count()!==1||
                !$s->logs()->where('biz_type','INBOUND')->exists()) return '已有领用、库存更正、质量变更或余额异常，不能整单冲销；请核验并按原批次调整。';
            foreach (['production_input','shipment_item','quality_inspection'] as $table) {
                if (Schema::hasTable($table)) {
                    if (!Schema::hasColumn($table,'stock_id')) return '下游库存引用结构未核验，不能直接冲销。';
                    if (DB::table($table)->where('stock_id',$s->id)->exists()) return '已有下游记录引用该库存批次，不允许直接冲销。';
                }
            }
        }
        return null;
    }

    public function reverse(int $id,array $v,string $actor): MaterialInbound
    {
        return DB::transaction(function()use($id,$v,$actor){
            $target=MaterialInbound::findOrFail($id);
            $rows=MaterialInbound::where('receipt_no',$target->receipt_no)->orderBy('id')->lockForUpdate()->get();
            if ($rows->every(fn($row)=>$row->status===2 && $row->snapshot_version===1)) return $rows->first();
            $stocks=StockBatch::where('source_type',1)->whereIn('source_id',$rows->modelKeys())->orderBy('id')->lockForUpdate()->get();
            if ($reason=$this->reverseReason($rows,$stocks)) StockService::reject($reason,'reverse');
            foreach ($rows as $row) {
                $s=$stocks->where('source_id',$row->id)->first();
                $this->stock->applyLocked($s,-StockMath::scaled($s->remain_qty),'REV:'.$row->id,'REVERSE',$row->id,now()->toDateString(),$actor,$v['reason']);
                $s->fill(['status'=>2,'updated_by'=>$actor])->save();
                $row->fill(['status'=>2,'reverse_reason'=>$v['reason'],'reversed_at'=>now(),'reversed_by'=>$actor])->save();
            }
            return $rows->first();
        },3);
    }
}
