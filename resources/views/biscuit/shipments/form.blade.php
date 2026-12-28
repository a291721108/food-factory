@extends('biscuit.layout')
@section('title','新增大客户发货')
@section('content')
@php($fmt=\App\Support\Biscuit\NumberDisplay::class)
<div class="page-head"><div><a class="back" href="{{ route('biscuit.shipment.index') }}">← 返回发货列表</a><h1>新增大客户发货</h1><p class="muted">实际发货后一次录入。一个订单可分多次、多个成品批次发货。</p></div><a class="btn" target="_blank" rel="noopener" href="{{ route('biscuit.stock.index',['type'=>3,'available'=>1]) }}">查看可用成品库存</a></div>
<section class="panel form-panel">
<h2>选择大客户订单</h2>
<form method="get" action="{{ route('biscuit.shipment.create') }}" class="prod-link-form">
<label class="field">订单<select name="order_id" required><option value="">请选择待发货或部分发货订单</option>
@foreach($orders as $o)<option value="{{ $o->id }}" @selected((string)$selected===(string)$o->id)>{{ $o->order_no }} · {{ $o->customer_name }} · {{ \App\Models\Biscuit\SalesOrder::STATUS[$o->status] }}</option>@endforeach
</select></label><button type="submit" class="btn primary">选择订单</button>
</form>
@if($reason)<div class="alert warning">{{ $reason }}</div>@elseif(!$order)<p class="muted">先选择订单，然后登记实际发货。</p>@endif
</section>
@if($order&&!$reason)
<section class="stock-totals"><div><small>客户</small><strong>{{ $order->customer_name }}</strong></div><div><small>订单总块数</small><strong>{{ $progress['ordered'] }}</strong></div><div><small>已发货块数</small><strong>{{ $progress['shipped'] }}</strong></div><div><small>待发货块数</small><strong>{{ $progress['remaining'] }}</strong></div></section>
<form method="post" action="{{ route('biscuit.shipment.store') }}" id="shipment-form">
@csrf
<input type="hidden" name="entry_key" value="{{ old('entry_key',$entryKey) }}"><input type="hidden" name="order_id" value="{{ $order->id }}">
<section class="panel form-panel"><h2>实际发货信息</h2><div class="form-grid">
<label class="field">发货日期 <span class="required">*</span><input type="date" required name="shipped_on" min="{{ substr((string)$order->ordered_at,0,10) }}" max="{{ $today }}" value="{{ old('shipped_on',$today) }}"></label>
<label class="field">收货人 <span class="required">*</span><input required name="recipient" maxlength="120" value="{{ old('recipient',$order->customer_contact?:$order->customer_name) }}"></label>
<label class="field">联系电话<input name="recipient_phone" maxlength="40" value="{{ old('recipient_phone',$order->customer_phone) }}"></label>
<label class="field">销售渠道（可选）<input name="sales_channel" maxlength="80" value="{{ old('sales_channel') }}" placeholder="按实际填写"></label>
<label class="field span-all">实际收货地址<input name="recipient_address" maxlength="500" value="{{ old('recipient_address',$order->customer_address) }}"></label>
</div></section>
<section class="panel form-panel">
<div class="prod-head"><div><h2>订单商品及实际成品来源</h2><p class="muted">每行选择一个实际成品批次；同一商品使用多个批次时，继续添加一行。数量按独立包装块数核算，不需要扫每块二维码。</p></div><button class="btn" type="button" id="ship-add">＋ 添加发货明细</button></div>
@if(!$lots)<div class="alert warning">没有符合本订单SKU及包装快照的已确认成品批次。请先核对生产入库、库存和质检。</div>@endif
<div id="ship-rows" class="prod-rows"></div>
<div id="ship-summary" class="prod-summary" aria-live="polite"></div>
</section>
<section class="panel form-panel"><h2>物流信息（可后补）</h2><div class="form-grid">
<label class="field">物流公司<input name="logistics_company" maxlength="100" value="{{ old('logistics_company') }}"></label>
<label class="field">运单号<input name="tracking_no" maxlength="120" value="{{ old('tracking_no') }}"></label>
<label class="field">运费（元）<input name="freight" inputmode="decimal" maxlength="17" value="{{ $fmt::input(old('freight')) }}"></label>
<label class="field span-all">备注<textarea name="remark" maxlength="500" rows="2">{{ old('remark') }}</textarea></label>
</div></section>
<section class="panel form-panel"><label class="prod-check"><input type="checkbox" name="confirmed" value="1" required @checked((string)old('confirmed')==='1')> 已确认实际发货发生、商品批次和数量与现场一致。</label>
<div class="form-actions"><a class="btn" href="{{ route('biscuit.order.show',$order->id) }}">返回订单</a><button type="submit" id="ship-submit" class="btn primary">确认发货并扣库存</button></div></section>
<input type="hidden" name="complete_input" value="1">
</form>
<script type="application/json" id="ship-config">{!! json_encode(['lines'=>$lines,'lots'=>$lots,'old'=>old('lines',[]),'today'=>$today],JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE) !!}</script>
@endif
@endsection
