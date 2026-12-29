@extends('biscuit.layout')
@section('title','工作台')
@section('content')
<div class="page-head"><div><h1>工作台</h1><p class="muted">维护基础资料、客户订单、到货、生产、发货、库存及日常记录。</p></div></div>
<section class="cards">
@foreach(['customer'=>['客户档案','维护大客户及联系方式'],'material'=>['物料档案','管理面粉、糖、茶粉及包装材料'],'product'=>['商品SKU','配置口味、配方编号、规格及售价']] as $kind=>$info)
<article class="panel stat"><div class="stat-top"><span>{{ $info[0] }}</span><span class="pill neutral">已启用 {{ $counts[$kind]['enabled'] }}</span></div><strong>{{ $counts[$kind]['total'] }}</strong><p>{{ $info[1] }}</p><div class="stat-actions"><a class="btn primary" href="{{ route('biscuit.'.$kind.'.create') }}">新增</a><a class="btn" href="{{ route('biscuit.'.$kind.'.index') }}">查看列表</a></div></article>
@endforeach
</section>
<section class="panel phase"><h2>首次使用顺序</h2><ol><li>新增客户档案：客户名称、联系人和收货信息。</li><li>新增物料档案：食品原料统一按克，包材按个，不填写采购入库数量。</li><li>新增商品SKU：单块克重、单块售价及实际包装规格。</li></ol><p class="muted">完成客户和商品SKU基础配置后即可录入订单。基础资料及订单录入均不扣减库存。</p></section>
<section class="panel phase"><div class="order-section-head"><div><h2>大客户订单</h2><p class="muted">选择客户和SKU，登记采购需求；实际到货后独立登记库存。</p></div><div class="actions"><a class="btn primary" href="{{ route('biscuit.order.create') }}">新增订单</a><a class="btn" href="{{ route('biscuit.order.index') }}">查看订单</a></div></div></section>
<section class="panel phase"><div class="stock-section-head"><div><h2>原料及包材库存</h2><p class="muted">按实际到货录入原料批次、照片和有效期，查看库存余额及流水。</p></div><div class="actions"><a class="btn primary" href="{{ route('biscuit.inbound.create') }}">新增到货</a><a class="btn" href="{{ route('biscuit.stock.index') }}">查看库存</a><a class="btn" href="{{ route('biscuit.stock.logs') }}">查看流水</a></div></div></section>
<section class="panel phase"><div class="stock-section-head"><div><h2>生产与包装</h2><p class="muted">加工完工后一次录入实际投料、复称、追加糖及包装数量，确认后扣减原料和包材，增加合格成品库存。</p></div><div class="actions"><a class="btn primary" href="{{ route('biscuit.production.create') }}">新增生产</a><a class="btn" href="{{ route('biscuit.production.index') }}">查看生产</a></div></div></section>
<section class="panel phase"><div class="stock-section-head"><div><h2>大客户发货</h2><p class="muted">选定订单及真实成品批次，登记实际发货，自动更新库存及履约。</p></div><div class="actions"><a class="btn primary" href="{{ route('biscuit.shipment.create') }}">新增发货</a><a class="btn" href="{{ route('biscuit.shipment.index') }}">查看发货</a></div></div></section>
<section class="panel phase"><div class="stock-section-head"><div><h2>单品赋码与溯源</h2><p class="muted">按实际成品包装生成单品码；按生产、原料批次或单品码查询。</p></div><div class="actions"><a class="btn primary" href="{{ route('biscuit.trace.index') }}">进入溯源</a></div></div></section>
<section class="panel phase"><h2>日常台账</h2><div class="ledger-links">
@foreach(['baking'=>'烘烤温度','quality'=>'质检抽查','energy'=>'电量统计','labor'=>'人工统计','equipment'=>'设备运行与故障','sanitation'=>'消毒记录','invoice'=>'开票记录'] as $key=>$label)
    <a class="btn" href="{{ route('biscuit.ledger.'.$key.'.index') }}">{{ $label }}</a>
@endforeach
</div></section>
@endsection
