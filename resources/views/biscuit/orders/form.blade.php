@extends('biscuit.layout')
@section('title',$order?'修改大客户订单':'新增大客户订单')
@section('content')
@php
    $action=$order?route('biscuit.order.update',$order->id):route('biscuit.order.store');
    $safe=function($name,$fallback=null) {
        $value=old($name,$fallback);
        return is_scalar($value)?$value:null;
    };
    $customerId=$safe('customer_id',$order?->customer_id);
    $rows=old('items',$initialRows);
    $rows=is_array($rows)&&count($rows)?array_values($rows):$initialRows;
    $data=['customers'=>(object)$customers,'products'=>(object)$catalog,'snapshots'=>(object)$snapshots,'rows'=>$rows];
@endphp
<div class="page-head"><div><a class="back" href="{{ $order?route('biscuit.order.show',$order->id):route('biscuit.order.index') }}">← 返回</a><h1>{{ $order?'修改':'新增' }}大客户订单</h1><p class="muted">{{ $order?'修改未履约订单；既有明细的原始 SKU 规格与参考价格保留。':'选择客户与商品，按实际需求填写购买单位和成交价。' }}</p></div></div>
<noscript><div class="alert error">订单动态明细需要启用浏览器 JavaScript 后操作。</div></noscript>
<form method="post" action="{{ $action }}" data-order-form data-config="{{ json_encode($data,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE|JSON_THROW_ON_ERROR) }}">
    @csrf
    @if($order)
        @method('PUT')
        <input type="hidden" name="revision" value="{{ $safe('revision',$order->revision) }}">
    @else
        <input type="hidden" name="entry_key" value="{{ $safe('entry_key',$entryKey) }}">
    @endif
    <section class="panel form-panel">
        <h2>客户及订单信息</h2>
        @if(empty($customers))
            <p class="alert warning">暂无可选客户，请先 <a href="{{ route('biscuit.customer.create') }}">新增客户档案</a>。</p>
        @endif
        <div class="form-grid">
            <label class="field">客户 <span class="required">*</span>
                <select name="customer_id" required data-customer><option value="">请选择客户</option>@foreach($customers as $c)<option value="{{ $c['id'] }}" @selected((string)$customerId===$c['id'])>{{ $c['label'] }}</option>@endforeach</select>
            </label>
            <label class="field">联系人<input name="customer_contact" maxlength="60" value="{{ $safe('customer_contact',$order?->customer_contact) }}"></label>
            <label class="field">联系电话<input name="customer_phone" maxlength="30" value="{{ $safe('customer_phone',$order?->customer_phone) }}"><small class="muted">最多30字符（兼容历史订单字段）</small></label>
            <label class="field">下单日期 <span class="required">*</span><input type="date" name="ordered_date" required value="{{ $safe('ordered_date',$order?substr((string)$order->ordered_at,0,10):now()->toDateString()) }}"></label>
            <label class="field">预计交货日期<input type="date" name="due_date" value="{{ $safe('due_date',$order?->due_date) }}"></label>
            <label class="field span-all">收货地址<input name="customer_address" maxlength="500" value="{{ $safe('customer_address',$order?->customer_address) }}"></label>
            <label class="field span-all">备注<textarea name="remark" maxlength="500" rows="3">{{ $safe('remark',$order?->remark) }}</textarea></label>
        </div>
    </section>
    <section class="panel form-panel">
        <div class="order-section-head"><h2>商品明细</h2><button type="button" class="btn" data-add-line>添加商品</button></div>
        @if(empty($catalog)&&empty($snapshots))<p class="alert warning">暂无有效商品SKU，请先 <a href="{{ route('biscuit.product.create') }}">新增商品SKU</a>。</p>@endif
        <p class="muted">支持斤、块、盒、箱。没有配置盒/箱规格的商品不能选择该单位；斤数必须折算为整块。成交单价默认等于参考单价，可修改。</p>
        <div data-order-rows></div>
        <template data-line-template>
            <div class="order-line" data-line>
                <div class="order-section-head"><h3 data-line-number>商品</h3><button type="button" class="btn" data-remove-line>移除</button></div>
                <input type="hidden" data-line-id>
                <div class="order-line-grid">
                    <label class="field order-product">商品SKU <span class="required">*</span><select required data-product></select><small class="muted" data-spec>—</small></label>
                    <label class="field">购买单位 <span class="required">*</span><select required data-unit></select></label>
                    <label class="field">购买数量 <span class="required">*</span><input type="text" inputmode="decimal" maxlength="11" required data-qty placeholder="数量"></label>
                    <label class="field">成交单价（元/购买单位） <span class="required">*</span><input type="text" inputmode="decimal" maxlength="19" required data-price><small class="muted">参考：<span data-reference>—</span>（按原始精度计算）</small><button type="button" class="text-button" data-reset-price>恢复参考价</button></label>
                </div>
                <div class="order-line-result">
                    <div><small>折算块数</small><strong data-pieces>—</strong></div>
                    <div><small>标称重量（克）</small><strong data-weight>—</strong></div>
                    <div><small>明细金额（元）</small><strong data-amount>—</strong></div>
                </div>
                <p data-line-error class="order-error" role="status"></p>
            </div>
        </template>
        <div class="order-totals" aria-live="polite">
            <div><small>总块数</small><strong data-total-pieces>—</strong></div>
            <div><small>总标称重量（克）</small><strong data-total-weight>—</strong></div>
            <div><small>订单总金额（元）</small><strong data-total-amount>—</strong></div>
        </div>
        <p class="muted">页面为计算预览；保存时由后端根据实际购买数量与成交单价重新计算。下单不产生采购、入库或库存扣减。</p>
    </section>
    <div class="form-actions"><a class="btn" href="{{ route('biscuit.order.index') }}">返回列表</a><button class="btn primary" type="submit" data-order-submit disabled>保存订单</button></div>
</form>
@endsection
