@extends('biscuit.layout')
@section('title','库存管理')
@section('content')
<div class="page-head"><div><h1>库存管理</h1><p class="muted">按物料/商品、基础单位查询账面和当前可用余额；批次按到期日优先排列。</p></div><div class="actions"><a class="btn" href="{{ route('biscuit.stock.logs') }}">库存流水</a><a class="btn primary" href="{{ route('biscuit.inbound.create') }}">新增到货</a></div></div>
<section class="panel stock-filter-panel"><form method="get" class="filter stock-filter">
<label>批次/物料关键词<input name="q" value="{{ $filters['q']??'' }}" placeholder="批次号、物料名称或编码"></label>
<label>库存类型<select name="type"><option value="">全部</option>@foreach(\App\Models\Biscuit\StockBatch::TYPES as $key=>$label)<option value="{{ $key }}" @selected((string)($filters['type']??'')===(string)$key)>{{ $label }}</option>@endforeach</select></label>
<label>明细范围<select name="available"><option value="">全部批次</option><option value="1" @selected(($filters['available']??'')==='1')>仅当前可用</option></select></label>
@if(isset($filters['material_id']))<input type="hidden" name="material_id" value="{{ $filters['material_id'] }}">@endif
@if(isset($filters['product_id']))<input type="hidden" name="product_id" value="{{ $filters['product_id'] }}">@endif
<button class="btn primary" type="submit">查询</button><a class="btn" href="{{ route('biscuit.stock.index') }}">重置</a>
</form></section>
<section class="panel form-panel stock-panel">
<h2>库存汇总</h2><p class="muted">不同库存类型、不同基础单位及未核验历史余额分别汇总。仅汇总有效批次；可用量不含隔离、过期或未核验批次。</p>
<div class="table-wrap"><table><thead><tr><th>物料/商品</th><th>类型</th><th>账面余额</th><th>可用余额</th><th>批次数</th><th>来源</th></tr></thead><tbody>
@forelse($summary as $s)
@php
$identity=$s->type.':'.($s->material_id??$s->product_id).':'.$s->base_unit;
$verified=(int)$s->snapshot_version===1 && in_array((int)$s->type,[1,3,4],true);
@endphp
<tr><td>{{ $s->display_name??('历史ID #'.($s->material_id??$s->product_id??'未知')) }}<small>{{ $s->display_code??'—' }}</small></td><td>{{ \App\Models\Biscuit\StockBatch::TYPES[$s->type]??'其他' }}</td><td>{{ \App\Support\Biscuit\NumberDisplay::quantity($s->physical_qty,$s->base_unit) }} {{ (int)$s->type===3&&$s->base_unit==='pcs'?'块':$s->base_unit }}</td><td>{{ $verified?\App\Support\Biscuit\NumberDisplay::quantity($usable[$identity]->usable_qty??0,$s->base_unit):'待核验' }} {{ $verified?((int)$s->type===3&&$s->base_unit==='pcs'?'块':$s->base_unit):'' }}</td><td>{{ $s->batches }}</td><td>{{ $verified?'当前方案':'历史/后续待核验' }} @if($s->material_id)<a href="{{ route('biscuit.stock.index',['material_id'=>$s->material_id,'type'=>$s->type]) }}">查看批次</a>@elseif($s->product_id)<a href="{{ route('biscuit.stock.index',['product_id'=>$s->product_id,'type'=>$s->type]) }}">查看批次</a>@endif</td></tr>
@empty <tr><td colspan="6" class="empty">暂无有效库存</td></tr>@endforelse
</tbody></table></div>
<div class="pagination"><span>共 {{ $summary->total() }} 项</span><div>@if($summary->previousPageUrl())<a class="btn" href="{{ $summary->previousPageUrl() }}">上一页</a>@endif @if($summary->nextPageUrl())<a class="btn" href="{{ $summary->nextPageUrl() }}">下一页</a>@endif</div></div>
</section>
<section class="panel stock-panel">
<div class="stock-list-head"><h2>来源批次明细</h2><p class="muted">实际可用批次优先选择临期原料，实际生产领用后自动扣减；成品按合格包装块数入库。</p></div>
<div class="table-wrap"><table><thead><tr><th>批次/物料</th><th>入库日期</th><th>生产日期</th><th>到期日期</th><th>初始数量</th><th>当前余额</th><th>库存状态</th><th>详情</th></tr></thead><tbody>
@forelse($batches as $s)
<tr><td><a class="mono" href="{{ route('biscuit.stock.show',$s->id) }}">{{ $s->lot_no }}</a><small>{{ $s->item_name??'历史名称待核验' }}</small></td><td>{{ $s->stocked_date }}</td><td>{{ $s->produced_on??'—' }}</td><td>{{ $s->expires_on??'—' }}</td><td>{{ \App\Support\Biscuit\NumberDisplay::quantity($s->type===3&&$s->snapshot_version===1?$s->in_piece_count:$s->in_qty,$s->base_unit) }} {{ $s->type===3&&$s->base_unit==='pcs'?'块':$s->base_unit }}</td><td>{{ \App\Support\Biscuit\NumberDisplay::quantity($s->type===3&&$s->snapshot_version===1?$s->remain_piece_count:$s->remain_qty,$s->base_unit) }} {{ $s->type===3&&$s->base_unit==='pcs'?'块':$s->base_unit }}</td><td>{{ \App\Services\Biscuit\StockService::state($s,$today) }}</td><td><a href="{{ route('biscuit.stock.show',$s->id) }}">详情</a></td></tr>
@empty <tr><td colspan="8" class="empty">暂无批次</td></tr>@endforelse
</tbody></table></div>
<div class="pagination"><span>共 {{ $batches->total() }} 批</span><div>@if($batches->previousPageUrl())<a class="btn" href="{{ $batches->previousPageUrl() }}">上一页</a>@endif @if($batches->nextPageUrl())<a class="btn" href="{{ $batches->nextPageUrl() }}">下一页</a>@endif</div></div>
</section>
@endsection
