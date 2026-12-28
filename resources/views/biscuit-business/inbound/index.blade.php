@extends('biscuit-business.layout')
@section('content')
<div class="page-head"><div><h1>原料到货</h1><p>按实际到货单分组，逐物料及供应批次自动建立库存。</p></div><a class="btn primary" href="{{ route('biscuit.business.inbound.create') }}">＋ 新增到货</a></div>
<div class="card"><form class="toolbar" method="get"><input name="q" class="filter search" value="{{ request('q') }}" placeholder="到货单、供应商、批号、物料"><button class="btn primary">查询</button><a class="btn secondary" href="{{ route('biscuit.business.inbound.index') }}">重置</a></form>
<div class="table-scroll"><table class="table"><thead><tr><th>到货单编号</th><th>实际到货日期</th><th>供应商</th><th>批次明细数</th><th>状态</th><th>操作</th></tr></thead><tbody>
@forelse($receipts as $r)<tr><td><a class="text-link" href="{{ route('biscuit.business.inbound.show',$r->receipt_no) }}">{{ $r->receipt_no }}</a></td><td>{{ $r->inbound_date?->format('Y-m-d') }}</td><td>{{ $r->supplier_name ?? '—' }}</td><td>{{ $r->line_count }}</td><td><span class="badge {{ (int)$r->receipt_status===1?'green':'gray' }}">{{ (int)$r->receipt_status===1?'有效入库':'已冲销' }}</span></td><td><a class="text-link" href="{{ route('biscuit.business.inbound.show',$r->receipt_no) }}">详情</a></td></tr>
@empty<tr><td colspan="6" class="business-empty">暂无原料到货记录。</td></tr>@endforelse
</tbody></table></div>@include('biscuit-business.partials.pager',['paginator'=>$receipts])</div>
@endsection
