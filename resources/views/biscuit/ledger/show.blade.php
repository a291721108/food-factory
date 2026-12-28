@extends('biscuit.layout')
@section('title',$title.'详情')
@section('content')
@php($catalog=\App\Services\Biscuit\LedgerCatalog::class)
<div class="page-head">
    <div><a class="back" href="{{ route('biscuit.ledger.'.$key.'.index') }}">← 返回列表</a><h1>{{ $title }}详情</h1></div>
    <div class="actions"><a class="btn" href="{{ route('biscuit.ledger.'.$key.'.create') }}">继续新增</a><a class="btn primary" href="{{ route('biscuit.ledger.'.$key.'.edit',$record->id) }}">修改</a></div>
</div>
<section class="panel form-panel">
    <h2>记录信息</h2>
    <dl class="details">
    @if($key==='quality')<div><dt>检验记录编号</dt><dd>{{ $record->inspection_no }}</dd></div>@endif
    @foreach($config['fields'] as $f)
        @if($f['type']!=='file')
            <div @class(['span-all'=>$f['type']==='textarea'])><dt>{{ $f['label'] }}</dt><dd class="preserve">{{ $catalog::display($record,$config,$f['name']) }}</dd></div>
        @endif
    @endforeach
    @if(in_array($key,['quality','invoice'],true))
        <div class="span-all"><dt>附件</dt><dd>
            @if($record->attachment_path)
                <a class="btn" href="{{ route('biscuit.ledger.'.$key.'.attachment',$record->id) }}" target="_blank" rel="noopener">打开附件</a>
            @elseif($key==='quality' && $record->report_url)
                历史报告地址需人工核验，未作为公开链接展示。
            @else 未上传 @endif
        </dd></div>
    @endif
    @if(in_array($key,['baking','quality','energy','equipment','labor'],true))
        <div class="span-all"><dt>生产关联状态</dt><dd>{{ $record->production_id?'历史关联 ID：'.$record->production_id.'（尚未核验）':'未关联正式生产批次' }}</dd></div>
    @endif
    @if($key==='invoice')<div><dt>订单关联</dt><dd>{{ $record->order_id?'历史订单 ID：'.$record->order_id.'（尚未核验）':'未关联订单' }}</dd></div>@endif
    </dl>
    @if($key==='baking')
        <h2>温区温度（℃）</h2>
        <div class="table-wrap"><table><thead><tr><th>温区</th><th>上火</th><th>下火</th></tr></thead><tbody>
        @forelse($catalog::zones($record) as $z)
            <tr><td>{{ $z['name']??'—' }}</td><td>{{ \App\Support\Biscuit\NumberDisplay::decimal($z['upper_c']??null) }}</td><td>{{ \App\Support\Biscuit\NumberDisplay::decimal($z['lower_c']??null) }}</td></tr>
        @empty <tr><td colspan="3">未记录</td></tr> @endforelse
        </tbody></table></div>
    @endif
    @if($key==='energy')
        <h2>电表读数</h2><dl class="details">
        @foreach(['meter_no','reading_unit','start_at','end_at','start_reading','end_reading','reading_diff'] as $col)
            <div><dt>{{ $labels[$col] }}</dt><dd>{{ $catalog::display($record,$config,$col) }}</dd></div>
        @endforeach
        <div><dt>是否确认可比较</dt><dd>{{ $record->comparable===1?'是':'否 / 未确认' }}</dd></div>
        @if($record->used_kwh!==null)<div><dt>历史记录电量（未重新核验）</dt><dd>{{ \App\Support\Biscuit\NumberDisplay::decimal($record->used_kwh) }} kWh</dd></div>@endif
        </dl><p class="muted">表显差值不是已核实的实际耗电量。无差值时保留原读数。</p>
    @endif
    <div class="metadata muted">录入时间：{{ $record->created_at??'—' }} · 最后修改：{{ $record->updated_at??'—' }} · 录入人ID：{{ $record->operator_id??'—' }} · 最后操作人ID：{{ $record->updated_by??'—' }}</div>
</section>
@endsection
