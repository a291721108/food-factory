@extends('biscuit.layout')
@section('title','单品赋码与溯源')
@section('content')
<div class="page-head"><div><h1>单品赋码与溯源</h1><p class="muted">按生产批次赋码，按单品码或原料实际来源查询。</p></div></div>
<section class="panel form-panel">
<form method="get" class="filter trace-search" action="{{ route('biscuit.trace.index') }}">
<label>查询方式<select name="type">
@foreach(['production'=>'生产批次 / 商品','raw'=>'原料来源 / 生产日期','code'=>'单品码 / 扫码链接'] as $k=>$name)
<option value="{{ $k }}" @selected($type===$k)>{{ $name }}</option>
@endforeach
</select></label>
<label>关键词<input name="q" maxlength="300" value="{{ $q }}" placeholder="生产批次号、原料批号、生产日期或单品码"></label>
<button class="btn primary" type="submit">查询</button><a class="btn" href="{{ route('biscuit.trace.index') }}">重置</a>
</form>
@if($message)
<p class="alert warning">{{ $message }}</p>
@endif
</section>
@if($batches)
<section class="panel"><div class="table-wrap"><table>
<thead><tr><th>生产批次 / 日期</th><th>商品 / 配方</th><th>合格包装入库（块）</th><th>当前码 / 已启用（个）</th><th>公开状态</th><th>操作</th></tr></thead><tbody>
@forelse($batches as $b)
<tr><td><a class="mono" href="{{ route('biscuit.trace.detail',$b->id) }}">{{ $b->batch_no }}</a><small>{{ $b->produced_on }}</small></td><td>{{ $b->product_name }}<small>{{ $b->sku_code }} · {{ $b->recipe_code }}</small></td><td>{{ $b->packed_pieces }}</td><td>{{ $b->current_codes }} / {{ $b->active_codes }}</td><td>{{ ($b->trace_publication['enabled']??false)?'已发布':'未发布' }}</td><td><a href="{{ route('biscuit.trace.batch',$b->id) }}">单品赋码</a> · <a href="{{ route('biscuit.trace.detail',$b->id) }}">溯源详情</a></td></tr>
@empty
<tr><td colspan="6" class="empty">暂无生产批次</td></tr>
@endforelse
</tbody></table></div>
@include('biscuit.trace.pagination',['pager'=>$batches])
</section>
@endif
@if($raw)
<section class="panel"><div class="table-wrap"><table>
<thead><tr><th>原料名称 / 到货单</th><th>原始厂家批号</th><th>原料生产日期</th><th>供应商 / 厂家</th><th>到货日期</th><th>操作</th></tr></thead><tbody>
@forelse($raw as $a)
<tr><td>{{ $a->material_name??'历史名称待核验' }}<small class="mono">{{ $a->inbound_no }}</small></td><td>{{ $a->supplier_batch_no??'未登记' }}</td><td>{{ $a->manufactured_on??'未登记' }}</td><td>{{ $a->supplier_name??'未登记' }}<small>{{ $a->manufacturer_name??'未登记' }}</small></td><td>{{ $a->inbound_date }}</td><td><a href="{{ route('biscuit.trace.raw',$a->id) }}">正向溯源</a></td></tr>
@empty
<tr><td colspan="6" class="empty">未找到真实到货记录</td></tr>
@endforelse
</tbody></table></div>
@include('biscuit.trace.pagination',['pager'=>$raw])
</section>
@endif
@endsection
