<!doctype html>
<html lang="zh-CN">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title','工作台') · 饼干厂溯源管理</title>
<link rel="stylesheet" href="{{ asset('biscuit/admin.css') }}?v=foundation1">
<script src="{{ asset('biscuit/number-display.js') }}?v=two-decimals1" defer></script>
<script src="{{ asset('biscuit/admin.js') }}?v=two-decimals1" defer></script>
<link rel="stylesheet" href="{{ asset('biscuit/ledger.css') }}?v=phase2">
<script src="{{ asset('biscuit/ledger.js') }}?v=two-decimals1" defer></script>
<link rel="stylesheet" href="{{ asset('biscuit/orders.css') }}?v=phase3">
<script src="{{ asset('biscuit/orders.js') }}?v=two-decimals1" defer></script>
<link rel="stylesheet" href="{{ asset('biscuit/inbound.css') }}?v=phase4">
<script src="{{ asset('biscuit/inbound.js') }}?v=two-decimals1" defer></script>
<link rel="stylesheet" href="{{ asset('biscuit/production.css') }}?v=phase5">
<script src="{{ asset('biscuit/production.js') }}?v=two-decimals1" defer></script>
<link rel="stylesheet" href="{{ asset('biscuit/shipment.css') }}?v=phase6">
<script src="{{ asset('biscuit/shipment.js') }}?v=phase6" defer></script>
<link rel="stylesheet" href="{{ asset('biscuit/trace.css') }}?v=phase7">
<script src="{{ asset('biscuit/trace.js') }}?v=phase7" defer></script>
<link rel="stylesheet" href="{{ asset('biscuit/summary.css') }}?v=phase8">
</head>
<body>
@php
$modules=['customer'=>'客户档案','material'=>'物料档案','product'=>'商品SKU'];
@endphp
<aside class="sidebar" id="sidebar">
    <a href="{{ route('biscuit.dashboard') }}" class="brand"><span class="brand-mark">饼</span><span>饼干厂管理<small>生产与食品溯源</small></span></a>
    <nav aria-label="后台导航">
        <a href="{{ route('biscuit.dashboard') }}" @class(['nav-link','active'=>request()->routeIs('biscuit.dashboard')])><span class="nav-icon">⌂</span>工作台</a>
        <a href="{{ route('biscuit.summary.index') }}" @class(['nav-link','active'=>request()->routeIs('biscuit.summary.*')])><span class="nav-icon">统</span>业务汇总</a>
        <div class="nav-label">基础资料</div>
        @foreach($modules as $key=>$label)
            <a href="{{ route('biscuit.'.$key.'.index') }}" @class(['nav-link','active'=>request()->routeIs('biscuit.'.$key.'.*')])><span class="nav-icon">{{ ['customer'=>'客','material'=>'料','product'=>'品'][$key] }}</span>{{ $label }}</a>
        @endforeach
        <div class="nav-label">订单管理</div>
        <a href="{{ route('biscuit.order.index') }}" @class(['nav-link','active'=>request()->routeIs('biscuit.order.*')])><span class="nav-icon">单</span>大客户订单</a>
        <a href="{{ route('biscuit.shipment.index') }}" @class(['nav-link','active'=>request()->routeIs('biscuit.shipment.*')])><span class="nav-icon">发</span>大客户发货</a>
        <div class="nav-label">到货及库存</div>
        <a href="{{ route('biscuit.inbound.index') }}" @class(['nav-link','active'=>request()->routeIs('biscuit.inbound.*')])><span class="nav-icon">进</span>原料及包材到货</a>
        <a href="{{ route('biscuit.stock.index') }}" @class(['nav-link','active'=>request()->routeIs('biscuit.stock.index','biscuit.stock.show')])><span class="nav-icon">存</span>库存管理</a>
        <a href="{{ route('biscuit.stock.logs') }}" @class(['nav-link','active'=>request()->routeIs('biscuit.stock.logs')])><span class="nav-icon">流</span>库存流水</a>
        <div class="nav-label">日常台账</div>
        @foreach(['baking'=>'烘烤温度','quality'=>'质检抽查','energy'=>'电量统计','labor'=>'人工统计','equipment'=>'设备运行与故障','sanitation'=>'消毒记录','invoice'=>'开票记录'] as $key=>$label)
            <a href="{{ route('biscuit.ledger.'.$key.'.index') }}" @class(['nav-link','active'=>request()->routeIs('biscuit.ledger.'.$key.'.*')])>{{ $label }}</a>
        @endforeach
        <div class="nav-label">制造管理</div>
        <a href="{{ route('biscuit.production.index') }}" @class(['nav-link','active'=>request()->routeIs('biscuit.production.*')])><span class="nav-icon">产</span>生产与包装</a>
        <div class="nav-label">产品溯源</div>
        <a href="{{ route('biscuit.trace.index') }}" @class(['nav-link','active'=>request()->routeIs('biscuit.trace.*')])><span class="nav-icon">溯</span>单品赋码与溯源</a>
    </nav>
    <div class="sidebar-foot">第八批 · 业务汇总</div>
</aside>
<div class="main">
<header class="topbar">
    <button type="button" class="mobile-menu" id="menu-toggle" aria-controls="sidebar" aria-expanded="false">菜单</button>
    <span class="top-context">管理后台 / @yield('title','工作台')</span>
    <div class="account">{{ auth('web')->user()->name ?? '当前用户' }}
        <form method="post" action="{{ route('biscuit.logout') }}">@csrf<button class="text-button" type="submit">退出</button></form>
    </div>
</header>
<main class="content">
    @include('biscuit.foundation.partials.messages')
    @yield('content')
</main>
</div>
</body>
</html>
