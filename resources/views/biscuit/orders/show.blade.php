@extends('biscuit.layout')
@section('title','订单详情')
@section('content')
<div class="page-head">
    <div><a class="back" href="{{ route('biscuit.order.index') }}">← 返回订单列表</a><h1>订单详情</h1><p class="muted mono">{{ $order->order_no }}</p></div>
    <div class="actions">@if($order->snapshot_version===1&&in_array($order->status,[1,2],true)&&$progress['known']&&!$progress['mismatch']&&!$progress['over']&&$progress['remaining']>0)<a class="btn primary" href="{{ route('biscuit.shipment.create',['order_id'=>$order->id]) }}">新增发货</a>@endif<a class="btn" href="{{ route('biscuit.order.create') }}">新增订单</a>@unless($lockReason)<a class="btn primary" href="{{ route('biscuit.order.edit',$order->id) }}">修改订单</a>@endunless</div>
</div>
@if($lockReason)<div class="alert warning">{{ $lockReason }}</div>@endif
@if($progress['mismatch']||$progress['over'])<div class="alert warning">有效发货明细与单据状态不一致或数量超出，请先核验，不可继续发货。</div>@endif
<section class="order-totals order-detail-totals">
    <div><small>订单金额（元）</small><strong>{{ \App\Support\Biscuit\NumberDisplay::decimal($order->total_amount) }}</strong></div>
    <div><small>订购块数</small><strong>{{ $progress['ordered']??'待核验' }}</strong></div>
    <div><small>已发货块数</small><strong>{{ $progress['shipped']??'待核验' }}</strong></div>
    <div><small>待发货块数</small><strong>{{ $order->status===4?'—（已取消）':($progress['remaining']??'待核验') }}</strong></div>
</section>
<section class="panel form-panel">
    <h2>客户及订单信息</h2>
    <dl class="details">
        <div><dt>单据状态</dt><dd>{{ \App\Models\Biscuit\SalesOrder::STATUS[$order->status]??'未知' }}</dd></div>
        <div><dt>按有效发货明细计算</dt><dd>{{ $progress['known']?(\App\Models\Biscuit\SalesOrder::STATUS[$progress['status']]??'未知'):'待核验' }}</dd></div>
        <div><dt>客户名称（快照）</dt><dd>{{ $order->customer_name }}</dd></div>
        <div><dt>联系人</dt><dd>{{ $order->customer_contact??'—' }}</dd></div>
        <div><dt>联系电话</dt><dd>{{ $order->customer_phone??'—' }}</dd></div>
        <div><dt>下单日期</dt><dd>{{ substr((string)$order->ordered_at,0,10) }}</dd></div>
        <div><dt>预计交货日期</dt><dd>{{ $order->due_date??'—' }}</dd></div>
        <div><dt>收货地址</dt><dd class="preserve">{{ $order->customer_address??'—' }}</dd></div>
        <div class="span-all"><dt>备注</dt><dd class="preserve">{{ $order->remark??'—' }}</dd></div>
        @if($order->status===4)<div><dt>取消时间</dt><dd>{{ $order->cancelled_at??'—' }}</dd></div><div><dt>取消原因</dt><dd class="preserve">{{ $order->cancel_reason??'—' }}</dd></div>@endif
    </dl>
</section>
<section class="panel form-panel">
    <h2>商品明细（下单时快照）</h2>
    <div class="table-wrap"><table>
        <thead><tr><th>SKU / 规格</th><th>购买数量</th><th>参考单价</th><th>实际单价</th><th>块数</th><th>标称重量(g)</th><th>金额(元)</th><th>已发 / 待发（块）</th></tr></thead>
        <tbody>
        @forelse($order->items as $item)
            @php
                $p=$progress['lines'][$item->id]??[];
            @endphp
            <tr>
                <td class="order-wrap"><strong>{{ $item->product_name??('历史SKU #'.$item->product_id) }}</strong><small>{{ $item->sku_code??'未知编码' }} · 配方 {{ $item->recipe_code??'未知' }} · {{ $item->flavor??'未知口味' }}</small>
                    @if($item->piece_weight_g!==null)<small>{{ \App\Support\Biscuit\NumberDisplay::decimal($item->piece_weight_g) }}g/块 @if($item->pieces_per_box) · {{ $item->pieces_per_box }}块/盒 @endif @if($item->pieces_per_carton) · {{ $item->pieces_per_carton }}块/箱 @endif</small>@endif
                </td>
                <td>{{ \App\Support\Biscuit\NumberDisplay::quantity($item->quantity,$item->sale_unit) }} {{ $item->sale_unit }}</td>
                <td>{{ \App\Support\Biscuit\NumberDisplay::decimal($item->reference_unit_price,'待核验') }}</td><td>{{ \App\Support\Biscuit\NumberDisplay::decimal($item->unit_price) }}</td>
                <td>{{ $item->piece_count??'待核验' }}</td><td>{{ \App\Support\Biscuit\NumberDisplay::decimal($item->weight_g,'待核验') }}</td><td>{{ \App\Support\Biscuit\NumberDisplay::decimal($item->amount) }}</td>
                <td>{{ $p['shipped']??'待核验' }} / {{ $order->status===4?'—':($p['remaining']??'待核验') }}</td>
            </tr>
        @empty
            <tr><td colspan="8" class="empty">无历史明细</td></tr>
        @endforelse
        </tbody>
    </table></div>
    <p class="muted">参考单价、实付约定单价及规格保存为订单快照，不随商品档案修改。这里的金额为订单金额，不是实际收款。</p>
    <div class="metadata muted">录入：{{ $order->created_at??'—' }} · 修改：{{ $order->updated_at??'—' }} · 最后操作人ID：{{ $order->updated_by??'—' }}</div>
</section>
<section class="panel form-panel"><div class="prod-head"><h2>实际发货记录</h2><a class="btn" href="{{ route('biscuit.shipment.index',['order_id'=>$order->id]) }}">发货列表</a></div>
<div class="table-wrap"><table><thead><tr><th>发货单号</th><th>实际发货日期</th><th>发货块数</th><th>物流 / 运单</th><th>状态</th></tr></thead><tbody>
@forelse($shipments as $s)
<tr><td><a class="mono" href="{{ route('biscuit.shipment.show',$s->id) }}">{{ $s->shipment_no }}</a></td><td>{{ $s->shipped_on }}</td><td>{{ $s->total_pieces }}</td><td>{{ $s->logistics_company??'未录入' }}<small>{{ $s->tracking_no??'—' }}</small></td><td>{{ \App\Models\Biscuit\Shipment::STATUS[$s->status]??'待核验' }}</td></tr>
@empty<tr><td colspan="5" class="empty">暂无实际发货记录</td></tr>@endforelse
</tbody></table></div></section>
@unless($lockReason)
<section class="panel form-panel">
    <h2>取消订单</h2><p class="muted">取消后保留订单与商品明细，不产生库存变化；不可重新激活。</p>
    <form method="post" action="{{ route('biscuit.order.cancel',$order->id) }}" data-confirm="确认取消订单？历史明细将保留。">
        @csrf @method('PATCH')
        <input type="hidden" name="revision" value="{{ $order->revision }}">
        <div class="field"><label for="cancel_reason">取消原因 <span class="required">*</span></label><textarea id="cancel_reason" name="cancel_reason" required maxlength="500" rows="2">{{ is_string(old('cancel_reason'))?old('cancel_reason'):'' }}</textarea></div>
        <div class="form-actions"><button type="submit" class="btn danger">确认取消</button></div>
    </form>
</section>
@endunless
@endsection
