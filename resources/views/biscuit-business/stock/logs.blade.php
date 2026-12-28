@extends('biscuit-business.layout')
@section('content')
<div class="page-head"><div><h1>库存流水</h1><p>记录真实业务引起的库存变化；原始流水不可修改。</p></div><a class="btn secondary" href="{{ route('biscuit.business.stock.index') }}">返回库存</a></div>
<div class="card"><form class="toolbar" method="get">@if(request('stock_id'))<input type="hidden" name="stock_id" value="{{ request('stock_id') }}">@endif<input name="q" class="filter search" value="{{ request('q') }}" placeholder="业务流水键或库存批次"><button class="btn primary">查询</button><a class="btn secondary" href="{{ route('biscuit.business.stock.logs') }}">全部流水</a></form>
<div class="table-scroll"><table class="table"><thead><tr><th>业务日期</th><th>库存批次</th><th>业务</th><th>变更前</th><th>变更数量</th><th>变更后</th><th>凭证</th></tr></thead><tbody>
@forelse($logs as $log)<tr><td>{{ $log->business_date?->format('Y-m-d') }}</td><td>{{ $log->stock?->lot_no }}</td><td>{{ $log->biz_type==='INBOUND'?'原料到货':($log->biz_type==='REVERSE'?'冲销':$log->biz_type) }}</td><td>{{ $log->before_qty }} {{ $log->stock?->base_unit }}</td><td>{{ $log->change_qty }}</td><td>{{ $log->after_qty }}</td><td>{{ $log->op_key }}<div class="row-sub">{{ $log->remark }}</div></td></tr>@empty<tr><td colspan="7" class="business-empty">暂无库存流水。</td></tr>@endforelse</tbody></table></div>@include('biscuit-business.partials.pager',['paginator'=>$logs])</div>
@endsection
