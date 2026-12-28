@extends('biscuit.layout')
@section('title',$title)
@section('content')
<div class="page-head"><div><h1>{{ $title }}</h1><p class="muted">{{ ['customer'=>'维护大客户基本信息，不需要复杂客户等级。','material'=>'原料与包材共用档案；实际到货数量在后续入库页面填写。','product'=>'一个实际商品、一个SKU；按斤、块、盒、箱的参考售价自动换算。'][$kind] }}</p></div><a class="btn primary" href="{{ route('biscuit.'.$kind.'.create') }}">＋ 新增{{ ['customer'=>'客户','material'=>'物料','product'=>'商品'][$kind] }}</a></div>
<section class="panel">
<form method="get" class="filter" action="{{ route('biscuit.'.$kind.'.index') }}">
    <label class="sr-only" for="q">搜索</label><input id="q" name="q" placeholder="{{ ['customer'=>'编号、名称、联系人或电话','material'=>'编号、名称、分类或规格','product'=>'编号、名称、口味或配方'][$kind] }}" value="{{ $q }}" maxlength="100">
    @if($kind==='material')<label class="sr-only" for="type">类型</label><select id="type" name="type"><option value="">全部类型</option><option value="1" @selected($type==='1')>食品原料</option><option value="2" @selected($type==='2')>包装材料</option></select>@endif
    <label class="sr-only" for="status">状态</label><select id="status" name="status"><option value="">全部状态</option><option value="1" @selected($status==='1')>启用</option><option value="0" @selected($status==='0')>停用</option></select>
    <button class="btn primary" type="submit">查询</button><a class="btn" href="{{ route('biscuit.'.$kind.'.index') }}">重置</a>
</form>
<div class="table-wrap"><table>
<thead><tr>
@if($kind==='customer')<th>客户编号</th><th>客户名称</th><th>联系人</th><th>电话</th><th>收货地址</th>
@elseif($kind==='material')<th>物料编号</th><th>名称</th><th>类型</th><th>分类 / 规格</th><th>库存单位</th>
@else<th>商品编号</th><th>商品</th><th>口味 / 配方</th><th>实际包装</th><th>单块售价</th>
@endif
<th>状态</th><th>操作</th></tr></thead>
<tbody>
@forelse($records as $record)
<tr>
@if($kind==='customer')
<td class="mono">{{ $record->code }}</td><td class="name-cell">{{ $record->name }}</td><td>{{ $record->contact ?? '—' }}</td><td>{{ $record->phone ?? '—' }}</td><td class="address-cell">{{ $record->address ?? '—' }}</td>
@elseif($kind==='material')
<td class="mono">{{ $record->code }}</td><td class="name-cell">{{ $record->name }}</td><td>{{ $record->type===1?'食品原料':'包装材料' }}</td><td>{{ $record->category_name ?: '—' }}<small>{{ $record->spec }}</small></td><td>{{ $record->base_unit==='g'?'克 (g)':($record->base_unit==='pcs'?'个 (pcs)':$record->base_unit) }}</td>
@else
<td class="mono">{{ $record->sku_code }}</td><td class="name-cell">{{ $record->name }}@if(\App\Services\Biscuit\FoundationService::legacyProduct($record) || $record->sale_unit!=='块')<small class="warning-text">旧规格/计价待核验</small>@endif</td><td>{{ $record->flavor }}<small>{{ $record->recipe_code }}</small></td><td>{{ $record->pack_name }}</td><td>@if($record->sale_unit==='块')¥{{ \App\Support\Biscuit\NumberDisplay::decimal($record->unit_price) }}@else旧价 ¥{{ \App\Support\Biscuit\NumberDisplay::decimal($record->unit_price) }}/{{ $record->sale_unit }}@endif</td>
@endif
<td><span @class(['pill','on'=>$record->status===1,'off'=>$record->status!==1])>{{ $record->status===1?'启用':'停用' }}</span></td>
<td><div class="actions"><a href="{{ route('biscuit.'.$kind.'.show',$record->id) }}">详情</a>@if($kind!=='product' || !\App\Services\Biscuit\FoundationService::legacyProduct($record))<a href="{{ route('biscuit.'.$kind.'.edit',$record->id) }}">编辑</a>@endif</div></td>
</tr>
@empty
<tr><td colspan="7"><div class="empty"><strong>暂无相关数据</strong><p>请新增基础资料，或调整筛选条件。</p><a class="btn primary" href="{{ route('biscuit.'.$kind.'.create') }}">新增记录</a></div></td></tr>
@endforelse
</tbody></table></div>
<div class="pagination"><span>共 {{ $records->total() }} 条 · 第 {{ $records->currentPage() }} / {{ $records->lastPage() }} 页</span><div>
@if($records->previousPageUrl())<a class="btn" href="{{ $records->previousPageUrl() }}">上一页</a>@endif
@if($records->nextPageUrl())<a class="btn" href="{{ $records->nextPageUrl() }}">下一页</a>@endif
</div></div>
</section>
@endsection
