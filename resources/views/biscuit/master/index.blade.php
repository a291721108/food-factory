@extends('biscuit.layout')
@section('content')
<div class="page-head"><div><h1>{{ $title }}</h1><p>{{ $kind==='product'?'同一实物规格只建一个商品；在商品内维护多个销售单位及统一售价。':'维护实际基础资料；历史已用信息不通过删除处理。' }}</p></div><a class="btn primary" href="{{ route('biscuit.'.$kind.'.create') }}">{{ $kind==='product'?'＋ 新增商品规格及售价':'＋ 新增' }}</a></div>
<div class="card"><form class="toolbar" method="get"><input name="q" class="filter search" value="{{ request('q') }}" placeholder="编码或名称"><button class="btn primary">查询</button></form><div class="table-scroll"><table class="table"><thead><tr><th>编码</th><th>名称</th><th>{{ $kind==='product'?'配方 / 实际包装':'类型 / 规格' }}</th><th>{{ $kind==='product'?'销售单位及售价':'其他信息' }}</th><th>状态</th><th>操作</th></tr></thead><tbody>
@forelse($records as $r)<tr><td>{{ $r->{$code} }}</td><td>{{ $r->name }}</td><td>
@if($kind==='material'){{ $r->type===1?'食品原料':'包材' }} / {{ $r->spec ?? '—' }}
@elseif($kind==='recipe'){{ $r->flavor }} / {{ $r->version }}
@else
<div>{{ $r->flavor }} / {{ $r->pack_name }}</div>
<div class="product-list-spec">配方：{{ $r->recipe_code }}
@if($r->piece_unit)
<div>{{ $r->piece_weight_g }}g/{{ $r->piece_unit }}</div>
@if($r->pieces_per_box)<div>{{ $r->pieces_per_box }}{{ $r->piece_unit }}/盒</div>@endif
@if($r->pieces_per_carton)<div>{{ $r->pieces_per_carton }}{{ $r->piece_unit }}/箱</div>@endif
@endif
</div>
@endif</td><td>
@if($kind==='material'){{ $r->base_unit }} · {{ $r->category_name ?? '—' }}
@elseif($kind==='recipe'){{ $r->recipe_code }}
@else
<div class="product-list-prices">
@foreach(\App\Services\Biscuit\ProductPricing::units($r) as $option)
<div>¥{{ (str_contains((string)$option['unit_price'],'.') ? rtrim(rtrim((string)$option['unit_price'],'0'),'.') : $option['unit_price']) }} / {{ $option['sale_unit'] }} @if($loop->first)<span class="muted">（默认）</span>@endif</div>
@endforeach
</div>
@endif</td>
<td><span class="badge {{ $r->status===1?'green':'gray' }}">{{ $r->status===1?'启用':'停用' }}</span></td><td><a class="text-link" href="{{ route('biscuit.'.$kind.'.edit',$r->id) }}">{{ $kind==='product'?'编辑规格及售价':'编辑' }}</a></td></tr>
@empty<tr><td colspan="6" class="business-empty">暂无基础资料，请新增实际记录。</td></tr>@endforelse
</tbody></table></div>@include('biscuit.partials.pager',['paginator'=>$records])</div>
@endsection
