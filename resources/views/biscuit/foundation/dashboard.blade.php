@extends('biscuit.layout')
@section('title','工作台')
@section('content')
<div class="page-head"><div><h1>工作台</h1><p class="muted">维护基础资料，为后续订单、入库和生产准备数据。</p></div></div>
<section class="cards">
@foreach(['customer'=>['客户档案','维护大客户及联系方式'],'material'=>['物料档案','管理面粉、糖、茶粉及包装材料'],'product'=>['商品SKU','配置口味、配方编号、规格及售价']] as $kind=>$info)
<article class="panel stat"><div class="stat-top"><span>{{ $info[0] }}</span><span class="pill neutral">已启用 {{ $counts[$kind]['enabled'] }}</span></div><strong>{{ $counts[$kind]['total'] }}</strong><p>{{ $info[1] }}</p><div class="stat-actions"><a class="btn primary" href="{{ route('biscuit.'.$kind.'.create') }}">新增</a><a class="btn" href="{{ route('biscuit.'.$kind.'.index') }}">查看列表</a></div></article>
@endforeach
</section>
<section class="panel phase"><h2>首次使用顺序</h2><ol><li>新增客户档案：客户名称、联系人和收货信息。</li><li>新增物料档案：食品原料统一按克，包材按个，不填写采购入库数量。</li><li>新增商品SKU：单块克重、单块售价及实际包装规格。</li></ol><p class="muted">本批次仅保存基础资料，不产生订单、入库或库存变化。下一批通过验收后再接入。</p></section>
@endsection
