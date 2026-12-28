@extends('biscuit-business.layout')
@section('content')
    <div class="page-head">
        <div><h1>新增到货</h1>
            <p>实际到货录入后，库存批次与库存流水在同一事务中生成。</p></div>
        <a class="btn secondary" href="{{ route('biscuit.business.inbound.index') }}">返回列表</a></div>
    @if($materials->isEmpty())
        <div class="notice">尚无启用物料。请先<a class="text-link"
                                                href="{{ route('biscuit.business.material.create') }}">新增物料档案</a>，白砂糖须独立建档。
        </div>
    @endif
    <form method="post" action="{{ route('biscuit.business.inbound.store') }}" data-business-inbound>
        @csrf
        <input type="hidden" name="receipt_no" value="{{ old('receipt_no',$number) }}">
        <section class="section">
            <div class="section-h"><span class="section-index">1</span>
                <div><h2>到货信息</h2>
                    <p>{{ old('receipt_no',$number) }}</p></div>
            </div>
            <div class="section-content">
                <div class="fields">
                    <label class="field"><span>关联订单（可选）</span><select name="order_id">
                            <option value="">不关联订单</option>@foreach($orders as $order)
                                <option
                                    value="{{ $order->id }}" @selected((string)old('order_id',$selectedOrder)===(string)$order->id)>{{ $order->order_no }}
                                    · {{ $order->customer_name }}</option>
                            @endforeach</select></label>
                    <label class="field"><span>实际到货日期 *</span><input type="date" name="inbound_date" required
                                                                           value="{{ old('inbound_date',now()->toDateString()) }}"></label>
                    <label class="field"><span>到货时间（确知才填）</span><input type="datetime-local" name="inbound_at"
                                                                               value="{{ old('inbound_at') }}"></label>
                    <label class="field"><span>来源类型 *</span><select
                            name="source_type">@foreach([1=>'采购到货',2=>'核实期初',3=>'内部来源'] as $key=>$label)
                                <option
                                    value="{{ $key }}" @selected((string)old('source_type',1)===(string)$key)>{{ $label }}</option>
                            @endforeach</select></label>
                    <label class="field"><span>供应商</span><input name="supplier_name" maxlength="150"
                                                                   value="{{ old('supplier_name') }}"
                                                                   placeholder="采购到货必填"></label>
                    <label class="field"><span>整单采购金额（元）</span><input type="number" name="receipt_total_cost"
                                                                             min="0" step="0.01"
                                                                             value="{{ old('receipt_total_cost') }}"><small
                            class="hint">与各行采购金额二选一，不重复统计。</small></label>
                </div>
            </div>
        </section>
        <section class="section">
            <div class="section-h"><span class="section-index">2</span>
                <div><h2>实际到货明细</h2>
                    <p>不同原料或厂家原始批号分别增加明细。</p></div>
            </div>
            <div class="section-content">
                <div class="notice">食品按 g 入库，包材按 pcs
                    入库。计划需求及多备量填写基础单位；实际可用状态必须核实批号、保质期和验收信息。
                </div>
                <div data-business-rows>@foreach(old('materials',[[]]) as $i=>$row)
                        @include('biscuit-business.inbound.item',['i'=>$i,'row'=>$row])
                    @endforeach</div>
                <template
                    data-business-template>@include('biscuit-business.inbound.item',['i'=>'__INDEX__','row'=>[]])</template>
                <button type="button" class="btn ghost" data-business-add>＋ 新增到货批次</button>
            </div>
        </section>
        <div class="form-footer"><span class="muted small">确认后正式入库。错误记录需冲销，不直接修改库存。</span>
            <button class="btn primary" type="submit" @disabled($materials->isEmpty())>确认到货入库</button>
        </div>
    </form>
    <script id="business-material-catalog" type="application/json">@json($materialCatalog)</script>
@endsection
