@extends('biscuit.layout')
@section('title',$title)
@section('content')
@php($catalog=\App\Services\Biscuit\LedgerCatalog::class)
<div class="page-head"><div><h1>{{ $title }}</h1><p class="muted">按实际记录登记、查询及补录。</p></div><a class="btn primary" href="{{ route('biscuit.ledger.'.$key.'.create') }}">新增记录</a></div>
<section class="panel">
    <form method="get" class="filter ledger-filter">
        <label>关键字<input name="q" placeholder="搜索记录" value="{{ $filters['q']??'' }}"></label>
        <label>开始日期<input name="from" type="date" value="{{ $filters['from']??'' }}"></label>
        <label>结束日期<input name="to" type="date" value="{{ $filters['to']??'' }}"></label>
        @if(isset($config['filter']))
        <label>{{ $labels[$config['filter']] }}<select name="filter"><option value="">全部</option>@foreach($options as $v=>$label)<option value="{{ $v }}" @selected((string)($filters['filter']??'')===(string)$v)>{{ $label }}</option>@endforeach</select></label>
        @endif
        <button class="btn primary" type="submit">查询</button><a class="btn" href="{{ route('biscuit.ledger.'.$key.'.index') }}">重置</a>
    </form>
    @if(count($summary))
    <div class="ledger-summary">
        @foreach($summary as $item)<div><strong>{{ $item['label'] }}</strong><p>{{ $item['value'] }}（{{ $item['count'] }} 条）</p></div>@endforeach
    </div>
    <p class="ledger-note muted">{{ $key==='labor'?'按筛选范围内相交的完整记录汇总，不按日期拆分；实际明细和历史汇总分别统计，避免重复合计。':'仅汇总有效票据、按业务分组，不代表收款或销售额。' }}</p>
    @endif
    <div class="table-wrap">
        <table>
            <thead><tr><th>日期</th>@foreach($config['columns'] as $col)<th>{{ $labels[$col]??$col }}</th>@endforeach<th>操作</th></tr></thead>
            <tbody>
            @forelse($records as $r)
                <tr>
                    <td>{{ $r->{$config['date']} }} @if(isset($config['end']) && $r->{$config['end']}!==$r->{$config['date']})<small>至 {{ $r->{$config['end']} }}</small>@endif</td>
                    @foreach($config['columns'] as $col)
                        <td class="ledger-cell">{{ $catalog::display($r,$config,$col) }}</td>
                    @endforeach
                    <td><a href="{{ route('biscuit.ledger.'.$key.'.show',$r->id) }}">详情</a> · <a href="{{ route('biscuit.ledger.'.$key.'.edit',$r->id) }}">修改</a></td>
                </tr>
            @empty
                <tr><td colspan="{{ count($config['columns'])+2 }}" class="empty">暂无记录 <p>可以新增记录或调整查询条件。</p></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination"><span>共 {{ $records->total() }} 条 · 第 {{ $records->currentPage() }} / {{ $records->lastPage() }} 页</span><div>
        @if($records->previousPageUrl())<a class="btn" href="{{ $records->previousPageUrl() }}">上一页</a>@endif
        @if($records->nextPageUrl())<a class="btn" href="{{ $records->nextPageUrl() }}">下一页</a>@endif
    </div></div>
</section>
@endsection
