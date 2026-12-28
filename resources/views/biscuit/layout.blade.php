<!doctype html>
<html lang="zh-CN">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title','工作台') · 饼干厂溯源管理</title>
<link rel="stylesheet" href="{{ asset('biscuit/admin.css') }}?v=foundation1">
<script src="{{ asset('biscuit/admin.js') }}?v=foundation1" defer></script>
</head>
<body>
@php($modules=['customer'=>'客户档案','material'=>'物料档案','product'=>'商品SKU'])
<aside class="sidebar" id="sidebar">
    <a href="{{ route('biscuit.dashboard') }}" class="brand"><span class="brand-mark">饼</span><span>饼干厂管理<small>生产与食品溯源</small></span></a>
    <nav aria-label="后台导航">
        <a href="{{ route('biscuit.dashboard') }}" @class(['nav-link','active'=>request()->routeIs('biscuit.dashboard')])><span class="nav-icon">⌂</span>工作台</a>
        <div class="nav-label">基础资料</div>
        @foreach($modules as $key=>$label)
            <a href="{{ route('biscuit.'.$key.'.index') }}" @class(['nav-link','active'=>request()->routeIs('biscuit.'.$key.'.*')])><span class="nav-icon">{{ ['customer'=>'客','material'=>'料','product'=>'品'][$key] }}</span>{{ $label }}</a>
        @endforeach
        <div class="nav-label">后续批次</div>
        @foreach(['客户订单','原料到货','生产与包装','库存管理','发货与溯源','日常台账'] as $label)
            <span class="nav-link disabled">{{ $label }}<small>待开发</small></span>
        @endforeach
    </nav>
    <div class="sidebar-foot">第一批 · 基础资料</div>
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
