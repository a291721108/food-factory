@extends('biscuit-preview.layout')
@section('content')
<div class="page-head"><div><h1>{{ $meta['title'] }}</h1><p>{{ $meta['desc'] }}</p></div>
@if($meta['create'])<a class="btn primary" href="{{ route('biscuit.preview.create',['page'=>$page]) }}">＋ {{ $meta['create'] }}</a>@endif</div>
<div class="card" data-list><div class="toolbar"><input class="filter search" data-search placeholder="搜索编号、名称或关键字">
@if(count($meta['filters']))<select class="filter" data-filter><option value="">全部状态</option>@foreach($meta['filters'] as $filter)<option>{{ $filter }}</option>@endforeach</select>@endif
<button class="btn secondary" type="button" data-reset>重置</button></div>
<div class="table-scroll"><table class="table"><thead><tr>@foreach($meta['cols'] as $heading)<th>{{ $heading }}</th>@endforeach<th>操作</th></tr></thead><tbody>
@foreach($meta['rows'] as $row)<tr>@foreach($row as $cell)<td>{{ $cell }}</td>@endforeach<td class="action-cell"><button type="button" class="text-link" data-detail>查看</button>
@if(in_array($page,['production','stock','inbound','shipment'],true)) · <a class="text-link" href="{{ route('biscuit.preview.page',['page'=>'trace']) }}">溯源</a>@endif</td></tr>@endforeach
</tbody></table></div><div class="list-foot"><span data-count>共 {{ count($meta['rows']) }} 条记录</span><span class="small muted">示例数据 · 第 1 页</span></div></div>
@endsection
