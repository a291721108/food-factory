<?php
namespace App\Services\Biscuit;

use App\Models\Biscuit\{SalesOrder,StockBatch,ProductionBatch,Shipment,ShipmentItem};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Validator};
use Illuminate\Database\QueryException;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

final class ShipmentService
{
    public function __construct(private StockService $stock,private OrderFulfillment $fulfillment){}
    private function fail(string $field,string $message): never
    {throw ValidationException::withMessages([$field=>$message]);}

    private function logisticsRules(): array
    {
        return ['logistics_company'=>'nullable|string|max:100','tracking_no'=>'nullable|string|max:120',
            'freight'=>['nullable','regex:/^\d{1,14}(?:\.\d{1,2})?$/D'],'remark'=>'nullable|string|max:500'];
    }
    private function logistics(array $v): array
    {
        return ['logistics_company'=>$v['logistics_company']??null,'tracking_no'=>$v['tracking_no']??null,
            'freight'=>isset($v['freight'])?OrderPricing::format(OrderPricing::scaled((string)$v['freight'],2),2):null,'remark'=>$v['remark']??null];
    }
    private function validator(Request $r,array $rules): array
    {
        return Validator::make($r->all(),$rules,[
            'required'=>':attribute不能为空。','regex'=>':attribute格式或精度不正确。','max'=>':attribute超出范围。','min'=>':attribute不正确。',
            'integer'=>':attribute必须为整数。','in'=>':attribute选项不正确。','string'=>':attribute必须为文本。','array'=>':attribute结构不正确。',
            'date_format'=>'发货日期格式错误。','before_or_equal'=>'发货日期不能晚于今天。',
        ],[
            'entry_key'=>'提交标识','order_id'=>'大客户订单','shipped_on'=>'实际发货日期','recipient'=>'收货人','recipient_phone'=>'联系电话',
            'recipient_address'=>'收货地址','sales_channel'=>'销售渠道','logistics_company'=>'物流公司','tracking_no'=>'运单号','freight'=>'运费','remark'=>'备注',
            'lines'=>'实际发货明细','lines.*.order_item_id'=>'订单商品','lines.*.stock_id'=>'实际成品批次','lines.*.sale_unit'=>'发货单位','lines.*.quantity'=>'发货数量',
            'confirmed'=>'实际发货确认','complete_input'=>'表单完整标记','revision'=>'记录版本','reason'=>'撤销原因','record_error'=>'错误登记确认'
        ])->validate();
    }
    private function replay(Shipment $s,int $orderId,string $hash): array
    {
        if($s->snapshot_version!==1||$s->shipment_kind!==1||(int)$s->order_id!==$orderId||!hash_equals((string)$s->request_hash,$hash))
            $this->fail('entry_key','该提交标识已用于其他发货数据，请重新打开新增页。');
        return [$s,true];
    }
    /** Resolve immutable production IDs before the transaction; recheck every association after locking. */
    private function stockReferences(array $stockIds): array
    {
        $ids=array_values(array_unique(array_map('intval',$stockIds)));
        sort($ids,SORT_NUMERIC);
        $refs=StockBatch::whereIn('id',$ids)->where('type',3)->where('source_type',2)->get(['id','source_id'])->keyBy('id');
        if($refs->count()!==count($ids)) $this->fail('lines','存在不存在或非成品库存的来源。');
        return [$ids,$refs];
    }
    private function lockedSources(array $ids,$refs): array
    {
        // Lock ordering: order -> production -> stock (production reversal locks production before stock).
        $productionIds=$refs->pluck('source_id')->unique()->sort()->values()->all();
        $prods=ProductionBatch::whereIn('id',$productionIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
        $stocks=StockBatch::whereIn('id',$ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
        foreach($ids as $id){
            $s=$stocks->get($id);
            if(!$s||(int)$s->source_id!==(int)$refs->get($id)->source_id||!$prods->has($s->source_id)||
                $s->snapshot_version!==1||$s->type!==3||$s->source_type!==2||$s->base_unit!=='pcs'||$s->status!==1)
                $this->fail('lines','成品来源已变化、未核验或不可操作，请刷新。');
        }
        return [$stocks,$prods];
    }
    private function progress(SalesOrder $order,bool $allowComplete=false): array
    {
        $order->setRelation('items',$order->items()->lockForUpdate()->get());
        $progress=$this->fulfillment->inspect($order,true);
        if($order->snapshot_version!==1||!$order->revision||!in_array($order->status,$allowComplete?[1,2,3]:[1,2],true)||
            !$progress['known']||$progress['over']||$progress['mismatch']||$progress['source']!=='ready')
            $this->fail('order_id','订单已结束、取消或实际发货记录不一致，请刷新核对。');
        return $progress;
    }
    private function syncOrder(SalesOrder $order,string $actor): void
    {
        $p=$this->fulfillment->inspect($order,true);
        if(!$p['known']||$p['over']||$order->status===4) $this->fail('order_id','订单履约记录不一致，本次操作已取消。');
        $order->fill(['status'=>$p['status'],'revision'=>$order->revision+1,'updated_by'=>$actor])->save();
    }
    public function save(Request $r): array
    {
        $v=$this->validator($r,[
            'entry_key'=>['required','string','regex:/^[0-9A-HJKMNP-TV-Z]{26}$/D'],'order_id'=>'required|integer|min:1',
            'shipped_on'=>'required|date_format:Y-m-d|before_or_equal:'.now()->toDateString(),
            'recipient'=>'required|string|max:120','recipient_phone'=>'nullable|string|max:40','recipient_address'=>'nullable|string|max:500','sales_channel'=>'nullable|string|max:80',
            'lines'=>'required|array|min:1|max:100','lines.*'=>'required|array:order_item_id,stock_id,sale_unit,quantity',
            'lines.*.order_item_id'=>'required|integer|min:1','lines.*.stock_id'=>'required|integer|min:1',
            'lines.*.sale_unit'=>'required|in:斤,块,盒,箱','lines.*.quantity'=>['required','regex:/^\d{1,7}(?:\.\d{1,3})?$/D'],
            'confirmed'=>'required|in:1','complete_input'=>'required|in:1',
        ]+$this->logisticsRules());
        $actor=(string)$r->user('web')->getAuthIdentifier();$entry=$v['entry_key'];$orderId=(int)$v['order_id'];
        $hash=hash('sha256',json_encode($v,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE|JSON_THROW_ON_ERROR));
        if($old=Shipment::where('entry_key',$entry)->first()) return $this->replay($old,$orderId,$hash);
        [$ids,$refs]=$this->stockReferences(array_column($v['lines'],'stock_id'));
        try{
            return DB::transaction(function()use($v,$actor,$entry,$orderId,$hash,$ids,$refs){
                $order=SalesOrder::whereKey($orderId)->lockForUpdate()->first();
                if(!$order) $this->fail('order_id','订单不存在。');
                if($old=Shipment::where('entry_key',$entry)->lockForUpdate()->first()) return $this->replay($old,$orderId,$hash);
                $progress=$this->progress($order);
                if($v['shipped_on']<substr((string)$order->ordered_at,0,10)) $this->fail('shipped_on','实际发货日不能早于下单日期。');
                [$stocks,$prods]=$this->lockedSources($ids,$refs);
                $items=$order->items->keyBy('id');$prepared=[];$byOrder=[];$byStock=[];$total=0;
                foreach($v['lines'] as $i=>$input){
                    $field='lines.'.$i;$line=$items->get($input['order_item_id']);$s=$stocks->get($input['stock_id']);$p=$prods->get($s->source_id);
                    if(!$line) $this->fail($field.'.order_item_id','订单商品不属于本订单。');
                    if($p->snapshot_version!==1||$p->status!==1||(int)$p->product_id!==(int)$s->product_id||!ShipmentMath::matches($line,$p))
                        $this->fail($field.'.stock_id','实际成品批次的SKU、配方或包装规格与订单快照不一致。');
                    try{$calc=ShipmentMath::pieces($line->only(['piece_weight_g','pieces_per_box','pieces_per_carton']),$input['sale_unit'],(string)$input['quantity']);}
                    catch(InvalidArgumentException $e){$this->fail($field.'.quantity',$e->getMessage());}
                    $n=$calc['piece_count'];
                    $byOrder[$line->id]=($byOrder[$line->id]??0)+$n;
                    $byStock[$s->id]=($byStock[$s->id]??0)+$n;$total+=$n;
                    if($byOrder[$line->id]>($progress['lines'][$line->id]['remaining']??0)) $this->fail($field.'.quantity','本订单该商品的累计本次发货块数超过待发数量。');
                    if($byStock[$s->id]>$s->remain_piece_count) $this->fail($field.'.quantity','本次该成品库存批次累计发货量超过当前余额。');
                    $prepared[]=$calc+$line->only(['product_id','sku_code','product_name','recipe_code','flavor','piece_weight_g','pieces_per_box','pieces_per_carton'])+
                        ['order_item_id'=>$line->id,'stock_id'=>$s->id,'production_id'=>$p->id,'batch_no'=>$p->batch_no,'lot_no'=>$s->lot_no,'line_no'=>count($prepared)+1,'created_at'=>now()];
                }
                $shipment=Shipment::create([
                    'shipment_no'=>'SH-'.$entry,'entry_key'=>$entry,'request_hash'=>$hash,'shipment_kind'=>1,'order_id'=>$order->id,'order_no'=>$order->order_no,
                    'customer_id'=>$order->customer_id,'customer_name'=>$order->customer_name,'recipient'=>$v['recipient'],'recipient_phone'=>$v['recipient_phone']??null,
                    'recipient_address'=>$v['recipient_address']??null,'shipped_on'=>$v['shipped_on'],'sales_channel'=>$v['sales_channel']??null,'total_pieces'=>$total,
                    'status'=>1,'snapshot_version'=>1,'revision'=>1,'created_by'=>$actor,'updated_by'=>$actor,
                ]+$this->logistics($v));
                foreach($prepared as $line) ShipmentItem::create($line+['shipment_id'=>$shipment->id]);
                ksort($byStock,SORT_NUMERIC);
                // One movement per actual source, even when several rows reference the same stock batch.
                foreach($byStock as $stockId=>$count) $this->stock->applyFinishedLocked($stocks->get($stockId),-$count,'SHIP:'.$shipment->id.':OUT:'.$stockId,'SHIPMENT',$shipment->id,$v['shipped_on'],$actor,'大客户实际发货');
                $this->syncOrder($order,$actor);
                return [$shipment,false];
            },3);
        }catch(QueryException $e){
            if($old=Shipment::where('entry_key',$entry)->first()) return $this->replay($old,$orderId,$hash);
            throw $e;
        }
    }
    /** These are the only editable fields after posting. No stock method is called. */
    public function updateLogistics(Request $r,int $id): Shipment
    {
        $v=$this->validator($r,['revision'=>'required|integer|min:1']+$this->logisticsRules());
        $actor=(string)$r->user('web')->getAuthIdentifier();
        return DB::transaction(function()use($id,$v,$actor){
            $s=Shipment::whereKey($id)->lockForUpdate()->firstOrFail();
            if($s->snapshot_version!==1||$s->shipment_kind!==1||$s->status!==1) $this->fail('shipment','历史待核验或已撤销发货单不能修改。');
            if($s->revision!==(int)$v['revision']) $this->fail('revision','发货信息已更新，请刷新后修改。');
            $s->fill($this->logistics($v)+['revision'=>$s->revision+1,'updated_by'=>$actor])->save();
            return $s;
        },3);
    }
    /** Not a returns workflow: only recorded shipment that never physically happened. */
    public function reverse(Request $r,int $id): Shipment
    {
        $v=$this->validator($r,['revision'=>'required|integer|min:1','reason'=>'required|string|max:500','record_error'=>'required|in:1']);
        $actor=(string)$r->user('web')->getAuthIdentifier();
        $initial=Shipment::findOrFail($id);
        if($initial->snapshot_version!==1||$initial->shipment_kind!==1||!$initial->order_id) $this->fail('shipment','历史记录不允许直接撤销。');
        if($initial->status===2) return $initial;
        [$ids,$refs]=$this->stockReferences($initial->items()->pluck('stock_id')->all());
        return DB::transaction(function()use($id,$v,$actor,$initial,$ids,$refs){
            $order=SalesOrder::whereKey($initial->order_id)->lockForUpdate()->first();
            if(!$order) $this->fail('order_id','订单不存在，禁止撤销。');
            $s=Shipment::whereKey($id)->lockForUpdate()->firstOrFail();
            if((int)$s->order_id!==(int)$order->id||$s->snapshot_version!==1||$s->shipment_kind!==1) $this->fail('shipment','关联信息错误。');
            if($s->status===2) return $s;
            if($s->status!==1||$s->revision!==(int)$v['revision']) $this->fail('revision','记录已变化，请刷新核对。');
            $this->progress($order,true);
            [$stocks,$prods]=$this->lockedSources($ids,$refs);
            $totals=[];$lines=$s->items()->lockForUpdate()->get();
            foreach($lines as $line){
                $lot=$stocks->get($line->stock_id);
                if(!$lot||(int)$lot->source_id!==(int)$line->production_id||$line->piece_count<1) $this->fail('shipment','原始发货来源异常。');
                $totals[$line->stock_id]=($totals[$line->stock_id]??0)+$line->piece_count;
            }
            if(!$totals||array_sum($totals)!==$s->total_pieces) $this->fail('shipment','发货块数与明细不一致。');
            ksort($totals,SORT_NUMERIC);
            foreach($totals as $stockId=>$n) $this->stock->applyFinishedLocked($stocks->get($stockId),$n,'SHIP:'.$s->id.':RESTORE:'.$stockId,'SHIPMENT_RESTORE',$s->id,now()->toDateString(),$actor,$v['reason']);
            $s->fill(['status'=>2,'reversed_at'=>now(),'reversed_by'=>$actor,'reverse_reason'=>$v['reason'],'revision'=>$s->revision+1,'updated_by'=>$actor])->save();
            $this->syncOrder($order,$actor);
            return $s;
        },3);
    }
}
