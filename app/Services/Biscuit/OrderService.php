<?php

namespace App\Services\Biscuit;

use App\Models\Biscuit\{Customer,Product,SalesOrder,SalesOrderItem};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Validator};
use Illuminate\Validation\ValidationException;
use Illuminate\Database\QueryException;
use InvalidArgumentException;

final class OrderService
{
    public function __construct(private OrderFulfillment $fulfillment) {}

    public static function snapshot($source): array
    {
        if ($source instanceof Product) {
            if (FoundationService::legacyProduct($source) || $source->piece_unit!=='块' || $source->sale_unit!=='块' || $source->sale_unit_pieces!==1 || $source->unit_price===null) throw new InvalidArgumentException('该SKU仍是旧版规格，不能用于新订单。');
            $s=['sku_code'=>$source->sku_code,'product_name'=>$source->name,'recipe_code'=>$source->recipe_code,'flavor'=>$source->flavor,
                'piece_weight_g'=>$source->piece_weight_g,'pieces_per_box'=>$source->pieces_per_box,'pieces_per_carton'=>$source->pieces_per_carton,'piece_price_snapshot'=>$source->unit_price];
        } else {
            $s=$source->only(['sku_code','product_name','recipe_code','flavor','piece_weight_g','pieces_per_box','pieces_per_carton','piece_price_snapshot']);
        }
        foreach (['sku_code','product_name','recipe_code','flavor'] as $field) {
            if (trim((string)($s[$field]??''))==='') throw new InvalidArgumentException('SKU身份或配方信息不完整。');
        }
        OrderPricing::quote($s,'块');
        return $s;
    }

    public function save(Request $r, ?int $id=null): array
    {
        $rules=[
            'customer_id'=>'required|integer|min:1',
            'customer_contact'=>'nullable|string|max:60','customer_phone'=>'nullable|string|max:30','customer_address'=>'nullable|string|max:500',
            'ordered_date'=>'required|date_format:Y-m-d','due_date'=>'nullable|date_format:Y-m-d|after_or_equal:ordered_date',
            'remark'=>'nullable|string|max:500',
            'items'=>'required|array|min:1|max:50',
            'items.*'=>'required|array:id,product_id,sale_unit,quantity,unit_price',
            'items.*.id'=>'nullable|integer|min:1|distinct',
            'items.*.product_id'=>'required|integer|min:1',
            'items.*.sale_unit'=>'required|in:斤,块,盒,箱',
            'items.*.quantity'=>['required','regex:/^\d{1,7}(?:\.\d{1,3})?$/D'],
            'items.*.unit_price'=>['required','regex:/^\d{1,14}(?:\.\d{1,4})?$/D'],
        ];
        if ($id===null) $rules['entry_key']=['required','string','regex:/^[0-9A-HJKMNP-TV-Z]{26}$/D'];
        else $rules['revision']='required|integer|min:1';
        $v=Validator::make($r->all(),$rules,[
            'required'=>':attribute不能为空。','min'=>':attribute数量或值不正确。','max'=>':attribute超出允许范围或长度。',
            'integer'=>':attribute必须为整数。','string'=>':attribute必须为文本。','in'=>':attribute选项无效。',
            'date_format'=>':attribute日期格式不正确。','after_or_equal'=>'预计交货日期不得早于下单日期。',
            'regex'=>':attribute格式或小数精度不正确。','array'=>':attribute结构有误。','distinct'=>'不能重复提交同一条明细。'
        ],[
            'customer_id'=>'客户','customer_contact'=>'联系人','customer_phone'=>'联系电话（最多30字符）','customer_address'=>'收货地址',
            'ordered_date'=>'下单日期','due_date'=>'预计交货日期','remark'=>'备注','items'=>'商品明细（1–50行）',
            'items.*.id'=>'明细ID','items.*.product_id'=>'商品SKU','items.*.sale_unit'=>'购买单位','items.*.quantity'=>'购买数量','items.*.unit_price'=>'成交单价',
            'entry_key'=>'提交标识','revision'=>'记录版本',
        ])->validate();
        $actor=(string)$r->user('web')->getAuthIdentifier();
        $code=$id===null?'SO-'.$v['entry_key']:null;
        if ($code && ($existing=SalesOrder::where('order_no',$code)->first())) return $this->replay($existing);
        try {
            return DB::transaction(function () use ($id,$v,$actor,$code) {
                if ($code && ($existing=SalesOrder::where('order_no',$code)->first())) return $this->replay($existing);
                $order=$id===null?new SalesOrder:SalesOrder::whereKey($id)->lockForUpdate()->firstOrFail();
                $old=collect();
                if ($order->exists) {
                    $this->assertEditable($order,(int)$v['revision']);
                    $old=$order->items()->lockForUpdate()->get()->keyBy('id');
                }
                $customer=Customer::whereKey($v['customer_id'])->lockForUpdate()->first();
                $sameCustomer=$order->exists && (string)$order->customer_id===(string)$v['customer_id'];
                if (!$sameCustomer && (!$customer || $customer->status!==1)) throw ValidationException::withMessages(['customer_id'=>'请选择已启用的客户档案。']);
                // Same customer: retain historical name; contact/address are explicitly editable order snapshots.
                $header=[
                    'customer_id'=>$v['customer_id'],'customer_name'=>$sameCustomer?$order->customer_name:$customer->name,
                    'customer_contact'=>$v['customer_contact']??null,'customer_phone'=>$v['customer_phone']??null,'customer_address'=>$v['customer_address']??null,
                    'ordered_at'=>$v['ordered_date'].' 00:00:00','due_date'=>$v['due_date']??null,'remark'=>$v['remark']??null,'updated_by'=>$actor,
                ];
                $products=Product::whereIn('id',array_column($v['items'],'product_id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
                $prepared=[]; $total=0;
                foreach ($v['items'] as $index=>$input) {
                    $prefix="items.$index";
                    $lineId=$input['id']??null;
                    $prev=$lineId?$old->get($lineId):null;
                    if ($lineId && !$prev) throw ValidationException::withMessages([$prefix.'.id'=>'明细不是当前订单的记录，请刷新。']);
                    $same=$prev && (string)$prev->product_id===(string)$input['product_id'];
                    $p=$products->get($input['product_id']);
                    if (!$same && (!$p || $p->status!==1)) throw ValidationException::withMessages([$prefix.'.product_id'=>'请选择已启用的有效商品SKU。']);
                    try {
                        $snap=self::snapshot($same?$prev:$p);
                    } catch (InvalidArgumentException $e) {
                        throw ValidationException::withMessages([$prefix.'.product_id'=>$e->getMessage()]);
                    }
                    try {
                        $calc=OrderPricing::calculate($snap,$input['sale_unit'],(string)$input['quantity'],(string)$input['unit_price']);
                        $cents=OrderPricing::scaled($calc['amount'],2,16);
                        if ($total>OrderPricing::MAX_CENTS-$cents) throw new InvalidArgumentException('订单总金额超出允许范围。');
                        $total+=$cents;
                    } catch (InvalidArgumentException $e) {
                        throw ValidationException::withMessages([$prefix.'.quantity'=>$e->getMessage()]);
                    }
                    $prepared[]=['prev'=>$prev,'values'=>$snap+$calc+['product_id'=>$input['product_id'],'line_no'=>count($prepared)+1]];
                }
                $header['total_amount']=OrderPricing::format($total,2);
                if (!$order->exists) $header+=['order_no'=>$code,'status'=>1,'snapshot_version'=>1,'revision'=>1,'created_by'=>$actor,'operator_id'=>ctype_digit($actor)?$actor:null];
                else $header['revision']=$order->revision+1;
                $order->fill($header)->save();
                $keep=[];
                foreach ($prepared as $entry) {
                    $line=$entry['prev']??new SalesOrderItem;
                    $line->fill($entry['values']+['order_id'=>$order->id]);
                    if (!$line->exists) $line->created_at=now();
                    $line->save(); $keep[]=$line->id;
                }
                // Only unfulfilled orders without downstream references can get here.
                // No hard deletion of order headers; removed, uncommitted demand lines may be removed.
                SalesOrderItem::where('order_id',$order->id)->whereNotIn('id',$keep)->delete();
                return [$order,false];
            },3);
        } catch (QueryException $e) {
            if ($code && ($existing=SalesOrder::where('order_no',$code)->first())) return $this->replay($existing);
            throw $e;
        }
    }

    private function replay(SalesOrder $order): array
    {
        if ($order->snapshot_version!==1) throw ValidationException::withMessages(['entry_key'=>'订单编号与旧记录冲突，请重新打开新增页。']);
        return [$order,true];
    }

    private function assertEditable(SalesOrder $order,int $revision): void
    {
        if ($order->revision!==$revision) throw ValidationException::withMessages(['revision'=>'订单已被修改，请刷新后重新操作。']);
        if ($reason=$this->fulfillment->lockReason($order)) throw ValidationException::withMessages(['order'=>$reason]);
    }

    public function cancel(Request $r,int $id): SalesOrder
    {
        $v=$r->validate(['revision'=>'required|integer|min:1','cancel_reason'=>'required|string|max:500'],
            ['cancel_reason.required'=>'请填写取消原因。','cancel_reason.max'=>'取消原因最多500字。','revision.required'=>'缺少记录版本，请刷新。']);
        $actor=(string)$r->user('web')->getAuthIdentifier();
        return DB::transaction(function () use ($v,$actor,$id) {
            $order=SalesOrder::whereKey($id)->lockForUpdate()->firstOrFail();
            // Repeating a completed cancellation is a no-op; original reason stays.
            if ($order->status===4 && $order->snapshot_version===1) return $order;
            $this->assertEditable($order,(int)$v['revision']);
            $order->fill(['status'=>4,'cancel_reason'=>$v['cancel_reason'],'cancelled_at'=>now(),'revision'=>$order->revision+1,'updated_by'=>$actor])->save();
            return $order;
        },3);
    }
}
