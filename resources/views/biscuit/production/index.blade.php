@extends('biscuit.layout')
@section('title','生产与包装')
@section('content')
<div class="page-head"><div><h1>生产与包装</h1><p class="muted">一个压缩饼干批次记录完整加工过程、实际用料和合格成品入库。</p></div><a href="{{ route('biscuit.production.create') }}" class="btn primary">新增生产</a></div>
<section class="panel"><form method="get" class="filter stock-filter">
<label>关键词<input name="q" value="{{ $filters['q']??'' }}" placeholder="生产批号、商品、配方、订单"></label>
<label>生产日期起<input name="from" type="date" value="{{ $filters['from']??'' }}"></label><label>生产日期止<input name="to" type="date" value="{{ $filters['to']??'' }}"></label>
<label>状态<select name="status"><option value="">全部</option><option value="1" @selected(($filters['status']??'')==='1')>已确认</option><option value="2" @selected(($filters['status']??'')==='2')>已冲销</option></select></label><button class="btn primary" type="submit">查询</button><a class="btn" href="{{ route('biscuit.production.index') }}">重置</a></form>
<div class="table-wrap"><table><thead><tr><th>生产批次 / 日期</th><th>商品与配方</th><th>关联订单</th><th>实际产出重量</th><th>合格 / 不合格块</th><th>包装入库块</th><th>当前余额</th><th>状态</th><th>操作</th></tr></thead><tbody>
@forelse($batches as $p)
<tr><td><a class="mono" href="{{ route('biscuit.production.show',$p->id) }}">{{ $p->batch_no }}</a><small>{{ $p->produced_on }}</small></td><td>{{ $p->product_name }}<small>{{ $p->recipe_code }} · {{ $p->flavor }}</small></td><td>{{ $p->order_no??'—' }}</td><td>{{ \App\Support\Biscuit\NumberDisplay::decimal($p->output_weight_g) }} g</td><td>{{ $p->good_pieces }} / {{ $p->bad_pieces }}</td><td>{{ $p->packed_pieces }}</td><td>@if($p->stock)<a href="{{ route('biscuit.stock.show',$p->stock->id) }}">{{ $p->stock->remain_piece_count }} 块</a>@else 无成品入库@endif</td><td>{{ $p->snapshot_version!==1?'历史待核验':($p->status===1?'已确认':'已冲销') }}</td><td><a href="{{ route('biscuit.production.show',$p->id) }}">详情</a></td></tr>
@empty<tr><td class="empty" colspan="9">暂无生产登记</td></tr>@endforelse
</tbody></table></div>
<div class="pagination"><span>共 {{ $batches->total() }} 条</span><div>@if($batches->previousPageUrl())<a class="btn" href="{{ $batches->previousPageUrl() }}">上一页</a>@endif @if($batches->nextPageUrl())<a class="btn" href="{{ $batches->nextPageUrl() }}">下一页</a>@endif</div></div>
</section>
@endsection
