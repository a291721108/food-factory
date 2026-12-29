@extends('biscuit.layout')
@section('title','单品赋码')
@section('content')
<div class="page-head"><div><a class="back" href="{{ route('biscuit.trace.index') }}">← 返回溯源列表</a><h1>单品赋码 · {{ $b->product_name }}</h1><p class="mono">{{ $b->batch_no }}</p></div><div class="actions"><a class="btn" href="{{ route('biscuit.trace.detail',$b->id) }}">内部溯源</a><a class="btn primary" href="{{ route('biscuit.trace.publication',$b->id) }}">公开内容设置</a></div></div>
<section class="stock-totals trace-stats">
<div><small>合格包装入库</small><strong>{{ $b->packed_pieces }} 块</strong></div>
<div><small>待生成</small><strong>{{ $stats['unissued'] }}</strong></div>
<div><small>待贴码</small><strong>{{ $stats['pending'] }}</strong></div>
<div><small>已启用</small><strong>{{ $stats['active'] }}</strong></div>
<div><small>作废待补的实物序号</small><strong>{{ $stats['unfilled'] }}</strong></div>
</section>
@if(!$ready)
<div class="alert warning">本批未确认可信合格成品入库、已冲销或单品记录不一致，仅保留查询，不允许赋码。</div>
@endif
<section class="panel form-panel">
<h2>生成单品身份</h2>
<p class="muted">按实际合格包装入库总块数生成，与当前剩余库存无关。每次最多生成1000个；已生成的序号不会重复生成。历史上已发出的实物不能事后虚假确认贴码。</p>
@if($ready&&$stats['unissued']>0)
<form method="post" action="{{ route('biscuit.trace.generate',$b->id) }}" data-confirm="确认按本批合格包装总量生成下一批独立码？">
@csrf
<input type="hidden" name="entry_key" value="{{ $generateKey }}">
<label class="prod-check"><input type="checkbox" value="1" name="confirmed" required> 已核实对应实际合格包装入库数量。</label>
<button class="btn primary" type="submit">生成 {{ min($stats['unissued'],1000) }} 个单品码</button>
</form>
@elseif($ready)
<p>初始单品已全部生成。历史作废 {{ $stats['void'] }} 个；需补码时选择原作废记录。</p>
@endif
</section>
<section class="panel form-panel">
<div class="prod-head"><div><h2>单品列表与贴码操作</h2><p class="muted">打印二维码 → 实际粘贴到对应单块 → 抽查扫描并确认启用。作废后不能再次使用原码。</p></div><span class="pill {{ ($b->trace_publication['enabled']??false)?'good':'warn' }}">{{ ($b->trace_publication['enabled']??false)?'公开资料已发布':'公开资料未发布' }}</span></div>
@if($urlError)
<div class="alert warning">{{ $urlError }}</div>
@else
<p class="muted trace-break">当前扫码地址：{{ $base }}/biscuit/trace/s/…（正式打印前请确保手机可访问该域名。）</p>
@endif
<form method="get" action="{{ route('biscuit.trace.batch',$b->id) }}" class="filter trace-search">
<label>状态<select name="status"><option value="">全部</option>
@foreach(\App\Models\Biscuit\ProductUnit::STATUS as $k=>$name)
<option value="{{ $k }}" @selected((string)($v['status']??'')===(string)$k)>{{ $name }}</option>
@endforeach
</select></label><label>实物序号 / 单品码<input name="code" value="{{ $v['code']??'' }}" placeholder="序号或完整单品码"></label><label>每页<select name="size">
@foreach([50,100,200] as $n)
<option value="{{ $n }}" @selected($size===$n)>{{ $n }}</option>
@endforeach
</select></label><button type="submit" class="btn">查询</button>
</form>
<form method="post" action="{{ route('biscuit.trace.action',$b->id) }}" id="trace-action">
@csrf
<input type="hidden" name="entry_key" value="{{ old('entry_key',$entryKey) }}">
<div class="table-wrap"><table><thead><tr><th><input type="checkbox" id="trace-select-all" aria-label="选择本页全部"></th><th>实物序号 / ID</th><th>公开溯源码</th><th>状态</th><th>打印页签发次数</th><th>贴码 / 作废信息</th><th>操作</th></tr></thead><tbody>
@forelse($items as $u)
<tr><td><input type="checkbox" name="unit_ids[]" value="{{ $u->id }}" class="trace-item-select" aria-label="选择单品 {{ $u->id }}" @checked(in_array((string)$u->id,array_map('strval',(array)old('unit_ids',[])),true)) @disabled(!$ready)></td><td>{{ $u->piece_no }}<small>ID {{ $u->id }} @if($u->replaces_id)（替换 ID {{ $u->replaces_id }}） @endif</small></td><td class="mono trace-break">{{ $u->trace_code }}</td><td><span class="pill {{ $u->status===1?'good':($u->status===2?'neutral':'warn') }}">{{ \App\Models\Biscuit\ProductUnit::STATUS[$u->status]??'未知' }}</span></td><td>{{ $u->print_count }}<small>{{ $u->last_printed_at??'—' }}</small></td><td>{{ $u->activated_at??'未确认贴码' }}
@if($u->status===2)
<small>作废：{{ $u->void_reason }} · {{ $u->voided_at }}</small>
@endif
</td><td><a href="{{ route('biscuit.trace.detail',['id'=>$b->id,'unit'=>$u->id]) }}">内部查看</a> · <a href="{{ route('biscuit.trace.scan',$u->trace_code) }}" target="_blank" rel="noopener">扫码页</a></td></tr>
@empty
<tr><td colspan="7" class="empty">暂无符合条件的单品记录</td></tr>
@endforelse
</tbody></table></div>
@if($ready&&$items->count())
<div class="trace-operation">
<div class="form-grid">
<label class="field">所选操作<select name="action" required id="trace-action-type">
@foreach(['print'=>'生成打印页 / 重印','activate'=>'确认已贴码并启用','void'=>'作废原码','replace'=>'给作废码补发新码'] as $k=>$label)
<option value="{{ $k }}" @selected(old('action','print')===$k)>{{ $label }}</option>
@endforeach
</select></label>
<label class="field">原因（重印、作废、补码必填）<input name="reason" maxlength="500" value="{{ old('reason') }}" placeholder="填写实际原因"></label>
</div>
<p id="trace-action-help" class="muted">首次打印无需原因；重印须只用于相同实物，并妥善处理旧标签。</p>
<label class="prod-check"><input type="checkbox" name="confirmed" value="1" required> 已核实选中单品、实际实物及操作；不会把同一码贴给不同产品。</label>
<div class="form-actions"><span id="trace-select-count" class="muted">已选 0 个</span><button class="btn primary" type="submit" id="trace-action-submit">执行所选操作</button></div>
</div>
@endif
</form>
@include('biscuit.trace.pagination',['pager'=>$items])
</section>
<section class="panel form-panel"><h2>操作记录</h2><div class="table-wrap"><table><thead><tr><th>时间</th><th>动作</th><th>涉及数量</th><th>操作人</th><th>原因</th></tr></thead><tbody>
@forelse($events as $e)
<tr><td>{{ $e->created_at }}</td><td>{{ \App\Models\Biscuit\TraceEvent::ACTIONS[$e->action]??$e->action }}</td><td>{{ count($e->unit_ids??[]) }}</td><td>{{ $e->actor }}</td><td>{{ $e->reason??'—' }}</td></tr>
@empty
<tr><td colspan="5" class="empty">暂无操作记录</td></tr>
@endforelse
</tbody></table></div>
@include('biscuit.trace.pagination',['pager'=>$events])
</section>
@endsection
