@extends('biscuit-business.layout')
@section('content')
    <div class="page-head">
        <div><h1>{{ $title }}</h1>
            <p>选择已配置的商品和销售单位，订单金额由系统计算。</p></div>
        <a class="btn secondary"
           href="{{ $order?route('biscuit.business.orders.show',$order->id):route('biscuit.business.orders.index') }}">返回</a>
    </div>
    @if($products->isEmpty())
        <div class="notice">尚无可用商品。请先<a class="text-link" href="{{ route('biscuit.business.recipe.create') }}">配置配方</a>，再<a
                class="text-link" href="{{ route('biscuit.business.product.create') }}">新增商品规格及售价</a>。
        </div>
    @endif
    <form method="post"
          action="{{ $order ? route('biscuit.business.orders.update',$order->id) : route('biscuit.business.orders.store') }}"
          data-business-order>
        @csrf
        @if($order)
            @method('PUT')
        @endif
        <input type="hidden" name="order_no" value="{{ old('order_no',$number) }}">
        <section class="section">
            <div class="section-h"><span class="section-index">1</span>
                <div><h2>订单信息</h2>
                    <p>订单号 {{ old('order_no',$number) }}</p></div>
            </div>
            <div class="section-content">
                <div class="fields">
                    <label class="field"><span>客户名称 *</span><input name="customer_name" required maxlength="100"
                                                                       value="{{ old('customer_name',$order?->customer_name) }}"></label>
                    <label class="field"><span>联系电话</span><input name="customer_phone" maxlength="30"
                                                                     value="{{ old('customer_phone',$order?->customer_phone) }}"></label>
                    <label class="field"><span>渠道</span><input name="channel" maxlength="40" placeholder="线下/抖店/淘宝等"
                                                                 value="{{ old('channel',$order?->channel) }}"></label>
                    <label class="field"><span>下单时间 *</span><input type="datetime-local" name="ordered_at" required
                                                                       value="{{ old('ordered_at',$order?->ordered_at?->format('Y-m-d\TH:i') ?? now()->format('Y-m-d\TH:i')) }}"></label>
                    <label class="field"><span>要求交付日期</span><input type="date" name="due_date"
                                                                         value="{{ old('due_date',$order?->due_date?->format('Y-m-d')) }}"></label>
                    <label class="field"><span>外部订单号</span><input name="external_order_no" maxlength="100"
                                                                       value="{{ old('external_order_no',$order?->external_order_no) }}"></label>
                    <label class="field full"><span>收货地址</span><input name="customer_address" maxlength="500"
                                                                          value="{{ old('customer_address',$order?->customer_address) }}"></label>
                    <label class="field full"><span>备注</span><textarea name="remark"
                                                                         maxlength="500">{{ old('remark',$order?->remark) }}</textarea></label>
                </div>
            </div>
        </section>
        <section class="section">
            <div class="section-h"><span class="section-index">2</span>
                <div><h2>商品明细</h2>
                    <p>订单保存单价与包装规格快照；前端金额仅供核对。</p></div>
            </div>
            <div class="section-content">
                <div data-business-rows>@foreach(old('items',$rows) as $i=>$row)
                        @include('biscuit-business.orders.item',['i'=>$i,'row'=>$row])
                    @endforeach</div>
                <template
                    data-business-template>@include('biscuit-business.orders.item',['i'=>'__INDEX__','row'=>[]])</template>
                <button type="button" class="btn ghost" data-business-add>＋ 添加商品</button>
                <div class="summary-strip"><span>预计订单金额</span><strong data-business-total>¥0.00</strong><span>标称净重：<b
                            data-business-weight>0 g</b></span></div>
            </div>
        </section>
        <div class="form-footer"><span class="muted small">下单不增加或扣减库存。</span>
            <button class="btn primary" type="submit" @disabled($products->isEmpty())>确认保存订单</button>
        </div>
    </form>
    <script id="business-order-catalog" type="application/json">@json($catalog)</script>
    <script id="business-order-snapshots" type="application/json">@json($snapshots)</script>
@endsection
