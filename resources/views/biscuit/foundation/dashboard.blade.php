@extends('biscuit.layout')
@section('title','工作台')
@section('content')
@php
    $b=$stats['business'];
    $a=$stats['available'];
    $cards=[
        ['今日订单',$b['order']->orders,'单','order.index'],
        ['今日到货',$b['inbound']->receipts,'单','inbound.index'],
        ['今日成品入库',$b['packed'],'块','summary.index'],
        ['今日发货',$b['out']->shipped,'块','shipment.index'],
        ['待发货及部分发货订单',$stats['pending'],'单','order.index'],
        ['当前可用成品',$a->finished,'块','stock.index'],
    ];
    $flows=[
        ['客户订单','登记大客户需求','order','新增订单'],
        ['原料及包材到货','登记实际到货、批次及照片','inbound','新增到货'],
        ['生产与包装','登记分次投料、追加糖及实际入库','production','新增生产'],
        ['大客户发货','登记真实批次与实际出库数量','shipment','新增发货'],
    ];
@endphp
<div class="page-head"><div><h1>工作台</h1><p class="muted">业务日期：{{ $today }}</p></div><a class="btn primary" href="{{ route('biscuit.summary.index') }}">查看业务汇总</a></div>
<section class="summary-grid">
@foreach($cards as $card)
<article class="panel summary-stat"><span>{{ $card[0] }}</span><strong>{{ \App\Support\Biscuit\NumberDisplay::quantity($card[1],'pcs') }} <small>{{ $card[2] }}</small></strong>
<a href="{{ route('biscuit.'.$card[3],str_starts_with($card[0],'今日') ? ['from'=>$today,'to'=>$today] : []) }}">查看记录 →</a></article>
@endforeach
</section>
<section class="panel summary-section">
    <div class="summary-heading"><h2>常用录入</h2></div>
    <div class="summary-flow">
    @foreach($flows as $flow)
        <div class="summary-entry"><h3>{{ $flow[0] }}</h3><p class="muted">{{ $flow[1] }}</p><div class="actions"><a class="btn primary" href="{{ route('biscuit.'.$flow[2].'.create') }}">{{ $flow[3] }}</a><a class="btn" href="{{ route('biscuit.'.$flow[2].'.index') }}">列表</a></div></div>
    @endforeach
    </div>
</section>
<section class="panel summary-section"><div class="summary-heading"><h2>当前库存与溯源</h2><div class="actions"><a class="btn" href="{{ route('biscuit.stock.index') }}">库存管理</a><a class="btn" href="{{ route('biscuit.stock.logs') }}">库存流水</a><a class="btn primary" href="{{ route('biscuit.trace.index') }}">单品赋码与溯源</a></div></div>
<div class="summary-inline"><div><span>可用原料</span><strong>{{ \App\Support\Biscuit\NumberDisplay::jin($a->raw_g) }} 斤</strong></div><div><span>可用包材</span><strong>{{ \App\Support\Biscuit\NumberDisplay::quantity($a->packaging,'pcs') }} 个</strong></div><div><span>可用成品</span><strong>{{ \App\Support\Biscuit\NumberDisplay::quantity($a->finished,'pcs') }} 块</strong></div></div>
<p class="muted summary-note">按当前已核验可用批次余额统计；过期、待核验、隔离和已冲销库存不计入可用数量。</p></section>
<section class="panel summary-section"><div class="summary-heading"><h2>基础资料</h2></div>
<div class="summary-foundation">
@foreach(['customer'=>['客户档案','客户及联系信息'],'material'=>['物料档案','原料、糖及包材'],'product'=>['商品SKU','口味、配方、规格及售价']] as $kind=>$info)
<div class="summary-entry"><h3>{{ $info[0] }}</h3><p class="muted">{{ $info[1] }} · 已启用 {{ $counts[$kind]['enabled'] }}/{{ $counts[$kind]['total'] }}</p><div class="actions"><a class="btn" href="{{ route('biscuit.'.$kind.'.index') }}">查看</a><a class="btn" href="{{ route('biscuit.'.$kind.'.create') }}">新增</a></div></div>
@endforeach
</div></section>
<section class="panel summary-section"><div class="summary-heading"><h2>日常台账</h2></div><div class="ledger-links">
@foreach(['baking'=>'烘烤温度','quality'=>'质检抽查','energy'=>'电量统计','labor'=>'人工统计','equipment'=>'设备运行与故障','sanitation'=>'消毒记录','invoice'=>'开票记录'] as $key=>$label)
<a class="btn" href="{{ route('biscuit.ledger.'.$key.'.index') }}">{{ $label }}</a>
@endforeach
</div></section>
@endsection
