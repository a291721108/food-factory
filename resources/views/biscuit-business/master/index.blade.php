@extends('biscuit-business.layout')
@section('content')
<div class="page-head"><div><h1>{{ $title }}</h1><p>维护实际基础资料；历史已用信息不通过删除处理。</p></div><a class="btn primary" href="{{ route('biscuit.business.'.$kind.'.create') }}">＋ 新增</a></div>
<div class="card"><form class="toolbar" method="get"><input name="q" class="filter search" value="{{ request('q') }}" placeholder="编码或名称"><button class="btn primary">查询</button></form><div class="table-scroll"><table class="table"><thead><tr><th>编码</th><th>名称</th><th>类型 / 规格</th><th>其他信息</th><th>状态</th><th>操作</th></tr></thead><tbody>
@forelse($records as $r)<tr><td>{{ $r->{$code} }}</td><td>{{ $r->name }}</td><td>
@if($kind==='material'){{ $r->type===1?'食品原料':'包材' }} / {{ $r->spec ?? '—' }}
@elseif($kind==='recipe'){{ $r->flavor }} / {{ $r->version }}
@else{{ $r->flavor }} / {{ $r->pack_name }}@endif</td><td>
@if($kind==='material'){{ $r->base_unit }} · {{ $r->category_name ?? '—' }}
@elseif($kind==='recipe'){{ $r->recipe_code }}
@else¥{{ $r->unit_price }} / {{ $r->sale_unit }}@endif</td>
<td><span class="badge {{ $r->status===1?'green':'gray' }}">{{ $r->status===1?'启用':'停用' }}</span></td><td><a class="text-link" href="{{ route('biscuit.business.'.$kind.'.edit',$r->id) }}">编辑</a></td></tr>
@empty<tr><td colspan="6" class="business-empty">暂无基础资料，请新增实际记录。</td></tr>@endforelse
</tbody></table></div>@include('biscuit-business.partials.pager',['paginator'=>$records])</div>
@endsection
