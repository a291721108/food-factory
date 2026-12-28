@extends('biscuit.layout')
@section('content')
@php
$editing = $record !== null;
$mode = old('pack_mode', $editing && !$record->piece_unit ? 'bulk' : 'packaged');
$sales = old('sale_rows', $priceRows);
$sales = is_array($sales) ? array_values($sales) : $priceRows;
if (!$sales) $sales = [['sale_unit'=>'','unit_price'=>'']];
@endphp
<div class="page-head"><div><h1>{{ $title }}</h1><p>按配方、实际包装及销售单位配置商品，订单自动读取对应售价。</p></div><a class="btn secondary" href="{{ route('biscuit.product.index') }}">返回商品列表</a></div>
@if(!$bcmathAvailable)<div class="notice business-error"><strong>服务器尚未启用 PHP BCMath 扩展。</strong> 请在 PHP 容器执行 <code>php -m | grep -i bcmath</code>，启用扩展后再保存。</div>@endif
@if($recipes->isEmpty() || ($editing && !$selectedRecipe))
<div class="notice">请先<a class="text-link" href="{{ route('biscuit.recipe.create') }}">新增并启用实际配方</a>。已有商品如果找不到原配方身份，请先恢复对应配方档案。</div>
@endif
<form method="post" data-product-form data-product-edit="{{ $editing?'1':'0' }}" action="{{ $editing?route('biscuit.product.update',$record->id):route('biscuit.product.store') }}">
@csrf
@if($editing) @method('PUT') @endif
<section class="section"><div class="section-h"><span class="section-index">1</span><div><h2>基本信息</h2><p>同一实物规格只建一个商品，配方版本由后续生产批次记录。</p></div></div>
<div class="section-content"><div class="fields">
<label class="field"><span>配方及口味 *</span>
@if($editing)
<input type="hidden" name="recipe_id" value="{{ $selectedRecipe?->id }}">
<input readonly value="{{ $record->recipe_code }} · {{ $record->flavor }}">
@else
<select required name="recipe_id"><option value="">请选择已启用配方</option>@foreach($recipes as $r)<option value="{{ $r->id }}" @selected((string)old('recipe_id',$selectedRecipe?->id)===(string)$r->id)>{{ $r->name }} · {{ $r->flavor }}（{{ $r->recipe_code }} / {{ $r->version }}）</option>@endforeach</select>
@endif
@error('recipe_id')<small class="field-error">{{ $message }}</small>@enderror</label>
<label class="field"><span>商品名称 *</span><input name="name" maxlength="100" required value="{{ old('name',$record?->name) }}" placeholder="例如绿茶压缩饼干">@error('name')<small class="field-error">{{ $message }}</small>@enderror</label>
<label class="field"><span>商品编号（SKU）</span><input name="sku_code" maxlength="50" value="{{ old('sku_code',$record?->sku_code) }}" @readonly($editing) placeholder="留空自动生成">@error('sku_code')<small class="field-error">{{ $message }}</small>@enderror<small class="hint">每个实际商品规格使用一个唯一编号。</small></label>
<label class="field"><span>启用状态 *</span><select name="status"><option value="1" @selected((string)old('status',$record?->status??1)==='1')>启用（可以下单）</option><option value="0" @selected((string)old('status',$record?->status??1)==='0')>停用</option></select>@error('status')<small class="field-error">{{ $message }}</small>@enderror</label>
</div></div></section>

<section class="section"><div class="section-h"><span class="section-index">2</span><div><h2>实际包装规格</h2><p>填写实际包装参数，不再重复填写销售单位克重。</p></div></div>
<div class="section-content">
@if($editing)<div class="notice">已存在商品的配方身份及实物包装规格不可覆盖。可以修改商品名称、销售单位与售价、启用状态；如包装变化，请新建规格。</div>@endif
<div class="fields">
<label class="field"><span>包装方式 *</span>
@if($editing)<input type="hidden" name="pack_mode" value="{{ $record->piece_unit?'packaged':'bulk' }}">@endif
<select data-pack-mode name="{{ $editing?'display_pack_mode':'pack_mode' }}" @disabled($editing)><option value="packaged" @selected($mode==='packaged')>独立包装（块 / 袋 / 包等）</option><option value="bulk" @selected($mode==='bulk')>散装（按重量）</option></select>
@error('pack_mode')<small class="field-error">{{ $message }}</small>@enderror</label>
<label class="field"><span>规格名称</span><input data-pack-name name="pack_name" maxlength="40" value="{{ old('pack_name',$record?->pack_name) }}" @readonly($editing) placeholder="留空自动生成">@error('pack_name')<small class="field-error">{{ $message }}</small>@enderror<small class="hint" data-pack-name-hint>例如100g/块或散装。</small></label>
</div>
<div class="fields product-pack-details" data-pack-details @if($mode==='bulk') hidden @endif>
<label class="field"><span>最小独立包装单位 *</span><input name="piece_unit" data-piece-unit maxlength="12" list="product-piece-units" value="{{ old('piece_unit',$record?->piece_unit) }}" @readonly($editing) placeholder="例如块、袋">@error('piece_unit')<small class="field-error">{{ $message }}</small>@enderror<small class="hint">实际可单独计数的最小包装。</small></label>
<datalist id="product-piece-units"><option value="块"><option value="袋"><option value="包"><option value="件"><option value="盒"><option value="箱"></datalist>
<label class="field"><span>每个最小包装净重（克）*</span><input name="piece_weight_g" data-piece-weight type="number" min="0.001" step="0.001" value="{{ old('piece_weight_g',$record?->piece_weight_g) }}" @readonly($editing) placeholder="例如100或10000">@error('piece_weight_g')<small class="field-error">{{ $message }}</small>@enderror<small class="hint">1千克=1000克，1斤=500克。</small></label>
<label class="field"><span>每盒含最小包装数量</span><input name="pieces_per_box" data-box-pieces type="number" min="1" step="1" max="4294967295" value="{{ old('pieces_per_box',$record?->pieces_per_box) }}" @readonly($editing) placeholder="不使用盒装则留空">@error('pieces_per_box')<small class="field-error">{{ $message }}</small>@enderror</label>
<label class="field"><span>装箱方式</span>@if($editing)<input type="hidden" name="carton_mode" value="pieces">@endif<select data-carton-mode name="{{ $editing?'display_carton_mode':'carton_mode' }}" @disabled($editing)><option value="pieces" @selected(old('carton_mode','pieces')==='pieces')>按最小包装个数装箱</option><option value="boxes" @selected(old('carton_mode','pieces')==='boxes')>按盒装箱（每箱几盒）</option></select>@error('carton_mode')<small class="field-error">{{ $message }}</small>@enderror</label>
<label class="field"><span data-carton-label>每箱数量（最小包装个数）</span><input name="carton_count" data-carton-count type="number" min="1" step="1" max="4294967295" value="{{ old('carton_count',$record?->pieces_per_carton) }}" @readonly($editing) placeholder="不使用箱装则留空">@error('carton_count')<small class="field-error">{{ $message }}</small>@enderror</label>
<div class="product-calculated"><span>实际每箱最小包装总数</span><strong data-carton-result>—</strong><small>自动换算，数据库仍保存最小包装总数。</small></div>
</div>
<div class="product-pack-summary" data-pack-summary>请填写最小包装单位和净重。</div>
</div></section>

<section class="section"><div class="section-h"><span class="section-index">3</span><div><h2>销售单位及售价</h2><p>第一行是默认销售单位。其他销售单位按需增加，不再手写 JSON。</p></div></div>
<div class="section-content">
<div class="notice">售价填写的是每个所选销售单位的人民币价格，例如“元/块”或“元/盒”。同一商品同一销售单位始终取此处配置的当前统一价，已创建订单保留历史单价。</div>
<datalist id="product-sale-units"><option value="克"><option value="斤"><option value="千克"></datalist>
<div data-price-rows>@foreach($sales as $i=>$row) @include('biscuit.master.product-price-row',['i'=>$i,'row'=>$row]) @endforeach</div>
<template data-price-template>@include('biscuit.master.product-price-row',['i'=>'__INDEX__','row'=>[]])</template>
<div class="actions" style="justify-content:flex-start"><button class="btn ghost" type="button" data-price-add>＋ 添加其他销售单位</button></div>
<div class="small muted" style="margin-top:8px">选择已配置的块/袋/盒/箱或克/斤/千克，也支持实际其他销售单位；重量及包装件数由后端校验重算。</div>
@error('sale_rows')<small class="field-error">{{ $message }}</small>@enderror
</div></section>
<div class="form-footer"><span class="muted small">保存规格及售价不会产生库存。</span><button class="btn primary" type="submit" @disabled(!$bcmathAvailable||$recipes->isEmpty()||($editing&&!$selectedRecipe))>确认保存商品</button></div>
</form>
@endsection
