@extends('biscuit.layout')
@section('title','生产批次详情')
@section('content')
<div class="page-head"><div><a class="back" href="{{ route('biscuit.production.index') }}">← 返回生产列表</a><h1>{{ $batch->product_name }}</h1><p class="mono">{{ $batch->batch_no }}</p></div><div class="actions"><a class="btn primary" href="{{ route('biscuit.trace.batch',$batch->id) }}">单品赋码</a><a class="btn" href="{{ route('biscuit.trace.detail',$batch->id) }}">内部溯源</a>@if($batch->stock)<a class="btn primary" href="{{ route('biscuit.stock.show',$batch->stock->id) }}">成品库存详情</a>@endif<a class="btn" href="{{ route('biscuit.production.create') }}">新增生产</a></div></div>
@if($batch->status===2)<div class="alert warning">该生产记录已冲销，原始照片和生产数据保留。原因：{{ $batch->reverse_reason }}；时间：{{ $batch->reversed_at }}；操作人：{{ $batch->reversed_by }}</div>@endif
<section class="stock-totals">
<div><small>实际压缩产出</small><strong>{{ \App\Support\Biscuit\NumberDisplay::decimal($batch->output_weight_g) }} g</strong></div><div><small>合格 / 不合格</small><strong>{{ $batch->good_pieces }} / {{ $batch->bad_pieces }} 块</strong></div><div><small>实际合格包装入库</small><strong>{{ $batch->packed_pieces }} 块</strong></div><div><small>未包装或未入库合格数</small><strong>{{ $batch->good_pieces-$batch->packed_pieces }} 块</strong></div>
</section>
<section class="panel form-panel"><h2>生产信息</h2><dl class="details">
<div><dt>配方编号</dt><dd>{{ $batch->recipe_code }}</dd></div><div><dt>SKU / 口味</dt><dd>{{ $batch->sku_code }} / {{ $batch->flavor }}</dd></div>
<div><dt>历史规格</dt><dd>{{ \App\Support\Biscuit\NumberDisplay::decimal($batch->piece_weight_g) }}g/块，{{ $batch->pieces_per_box??'未配置' }}块/盒，{{ $batch->pieces_per_carton??'未配置' }}块/箱</dd></div>
<div><dt>关联订单</dt><dd>@if($batch->order_id)<a href="{{ route('biscuit.order.show',$batch->order_id) }}">{{ $batch->order_no }} / {{ $batch->customer_name }}</a>@else 未关联 @endif</dd></div>
<div><dt>开工 / 出炉日期</dt><dd>{{ $batch->started_on }} / {{ $batch->baked_on }}</dd></div><div><dt>复称 / 压缩完成</dt><dd>{{ $batch->reweighed_on }} / {{ $batch->compressed_on }}</dd></div>
<div><dt>包装完成 / 实际入库日</dt><dd>{{ $batch->packed_on }} / {{ $batch->stocked_on }}</dd></div><div><dt>标签生产 / 到期日期</dt><dd>{{ $batch->produced_on }} / {{ $batch->expires_on??'未登记' }}</dd></div>
<div><dt>追加白糖</dt><dd>{{ $batch->sugar_material_name }}</dd></div><div><dt>录入人 / 时间</dt><dd>{{ $batch->created_by }} / {{ $batch->created_at }}</dd></div>
</dl></section>
<section class="panel form-panel"><h2>原料及包材实际领用汇总</h2><p class="muted">食品原料按斤显示（1斤=500克），包材按个显示；汇总按原始精度计算后四舍五入。</p><div class="table-wrap"><table><thead><tr><th>物料</th><th>初次投料</th><th>二次加糖或追加原料</th><th>包装耗用</th><th>合计</th></tr></thead><tbody>
@foreach($batch->process_data['totals']??[] as $sum)
<tr><td>{{ $sum['name'] }}</td>
@foreach(['stage1','stage2','stage3','total'] as $column)
<td>{{ $sum['base_unit']==='pcs'?\App\Support\Biscuit\NumberDisplay::quantity($sum[$column]??null,'pcs'):\App\Support\Biscuit\NumberDisplay::jin($sum[$column]??null) }} {{ $sum['base_unit']==='pcs'?'个':'斤' }}</td>
@endforeach
</tr>
@endforeach
</tbody></table></div></section>
@foreach(['first'=>'第一阶段 · 初次分次投料','crush'=>'第二阶段 · 小圆碎料投料','second'=>'第二阶段 · 追加糖及其他原料','pack'=>'包装 · 实际包材领用'] as $processKind=>$processLabel)
<section class="panel form-panel"><h2>{{ $processLabel }}</h2>
@forelse($groups->get($processKind,collect()) as $g)
<article class="prod-detail-row"><div class="prod-head"><h3>第 {{ $g['round_no'] }} 次 · {{ $g['material_name']??'本批小圆饼干碎料' }}</h3><strong>{{ \App\Support\Biscuit\NumberDisplay::quantity($g['input_qty'],$g['input_unit']) }} {{ $g['input_unit'] }}（{{ \App\Support\Biscuit\NumberDisplay::quantity($g['qty'],$g['base_unit']) }} {{ $g['base_unit']==='pcs'?'个':'g' }}）</strong></div><p class="muted">{{ $g['used_on'] }} {{ $g['measured_time']??'' }} {{ $g['remark']??'' }}</p>
@if($processKind!=='crush')
<div class="table-wrap"><table><thead><tr><th>实际来源批次</th><th>厂家原批号 / 生产日期</th><th>本次使用量</th><th>原料证据</th></tr></thead><tbody>
@foreach($sources->get($g['key'],collect()) as $source)
<tr><td><a href="{{ route('biscuit.stock.show',$source->stock_id) }}">{{ $source->lot_no }}</a><small>{{ $source->material_name }}</small></td><td>{{ $source->inbound?->supplier_batch_no??'未记录' }} / {{ $source->inbound?->manufactured_on??'未记录' }}</td><td>{{ $source->base_unit==='g'?\App\Support\Biscuit\NumberDisplay::jin($source->qty):\App\Support\Biscuit\NumberDisplay::quantity($source->qty,$source->base_unit) }} {{ $source->base_unit==='g'?'斤':($source->base_unit==='pcs'?'个':$source->base_unit) }}</td><td>@if($source->inbound)<a href="{{ route('biscuit.inbound.show',$source->inbound_id) }}">原料标签、照片及报告</a>@else 来源缺失，待核验 @endif</td></tr>
@endforeach
</tbody></table></div>
@endif
@include('biscuit.production.photos',['photoKey'=>$g['key']])
</article>
@empty<p class="muted">没有登记此类领用。</p>@endforelse
@if($processKind==='first')
<div class="prod-pair">
<div class="prod-subpanel"><h3>出炉实际重量：{{ \App\Support\Biscuit\NumberDisplay::decimal($batch->baked_weight_g) }}g</h3><p class="muted">{{ $batch->baked_on }}</p>@include('biscuit.production.photos',['photoKey'=>'baked'])</div>
<div class="prod-subpanel"><h3>复称实际重量：{{ \App\Support\Biscuit\NumberDisplay::decimal($batch->reweighed_weight_g) }}g</h3><p class="muted">{{ $batch->reweighed_on }}</p>@include('biscuit.production.photos',['photoKey'=>'reweighed'])</div>
</div>
@endif
@if($processKind==='crush')<p>碎料合计：{{ \App\Support\Biscuit\NumberDisplay::decimal($batch->crushed_weight_g) }}g（本批内部中间产物，不扣库存）</p>@endif
</section>
@endforeach
<section class="panel form-panel"><h2>产出、损耗及包装</h2><dl class="details">
<div><dt>产出重量</dt><dd>{{ \App\Support\Biscuit\NumberDisplay::decimal($batch->output_weight_g) }}g</dd></div><div><dt>实测损耗</dt><dd>{{ $batch->loss_g===null?'未统计':\App\Support\Biscuit\NumberDisplay::decimal($batch->loss_g).'g' }}；{{ $batch->loss_reason??'—' }}</dd></div>
<div><dt>外部食品原料实际投入</dt><dd>{{ \App\Support\Biscuit\NumberDisplay::jin($batch->process_data['external_food_g']??null,'未记录') }} 斤</dd></div><div><dt>实际损耗率（实测损耗 / 食品原料投入）</dt><dd>{{ isset($batch->process_data['actual_loss_rate_pct'])?\App\Support\Biscuit\NumberDisplay::decimal($batch->process_data['actual_loss_rate_pct']).'%':'未统计' }}</dd></div>
<div><dt>不合格品说明</dt><dd>{{ $batch->bad_reason??'—' }}</dd></div><div><dt>工序异常或重量差异</dt><dd>{{ $batch->process_note??'—' }}</dd></div>
<div><dt>包装统计（互不重复）</dt><dd>{{ $batch->carton_count }} 箱 + {{ $batch->loose_boxes }} 未装箱盒 + {{ $batch->loose_pieces }} 散块</dd></div><div><dt>实际放行依据</dt><dd>{{ $batch->quality_note??'未登记/未入库' }}</dd></div>
<div><dt>备注</dt><dd>{{ $batch->remark??'—' }}</dd></div>
</dl>
<div class="prod-pair"><div class="prod-subpanel"><h3>压缩产出称重照片</h3>@include('biscuit.production.photos',['photoKey'=>'output'])</div><div class="prod-subpanel"><h3>包装记录照片</h3>@include('biscuit.production.photos',['photoKey'=>'packaging'])</div></div>
</section>
<section class="panel form-panel"><h2>本生产批次实际发货记录</h2><div class="table-wrap"><table><thead><tr><th>发货单号</th><th>客户</th><th>日期</th><th>本批发货块数</th><th>状态</th></tr></thead><tbody>
@forelse($shipmentRows->groupBy('shipment_id') as $rows)
@php
    $s = $rows->first()->shipment;
@endphp
<tr><td>@if($s)<a class="mono" href="{{ route('biscuit.shipment.show',$s->id) }}">{{ $s->shipment_no }}</a>@else 关联缺失 @endif</td><td>{{ $s?->customer_name??'待核验' }}</td><td>{{ $s?->shipped_on??'—' }}</td><td>{{ $rows->sum('piece_count') }} 块</td><td>{{ $s?(\App\Models\Biscuit\Shipment::STATUS[$s->status]??'待核验'):'待核验' }}</td></tr>
@empty<tr><td colspan="5" class="empty">暂无本批次发货记录</td></tr>@endforelse
</tbody></table></div></section>
<section class="panel form-panel"><h2>关联日常台账</h2><p class="muted">按确切记录ID关联，不根据日期自动推断。仅列出符合日期范围的最近100条未关联记录；关联质检若未判定或不合格，成品不会计入可用余额。</p>
@foreach([
    'baking' => ['label' => '烘烤温度', 'records' => $batch->baking, 'options' => $bakingOptions],
    'quality' => ['label' => '质检抽查', 'records' => $batch->inspections, 'options' => $qualityOptions],
    'energy' => ['label' => '用电记录', 'records' => $batch->energy, 'options' => $energyOptions],
    'equipment' => ['label' => '设备记录', 'records' => $batch->equipment, 'options' => $equipmentOptions],
] as $ledgerKind => $ledger)
<div class="prod-head"><h3>{{ $ledger['label'] }}</h3><a class="btn" href="{{ route('biscuit.ledger.'.$ledgerKind.'.create') }}" target="_blank" rel="noopener">新增{{ $ledger['label'] }}记录</a></div>
@forelse($ledger['records'] as $r)
<p><a href="{{ route('biscuit.ledger.'.$ledgerKind.'.show',$r->id) }}">记录 #{{ $r->id }} · {{ $ledgerKind==='quality'?$r->inspection_date:$r->record_date }}</a> @if($ledgerKind==='quality')（{{ [0=>'未判定',1=>'合格',2=>'不合格'][$r->result]??'未知' }}）@endif</p>
@empty <p class="muted">尚未关联，不代表已进行检验或温度记录。</p>@endforelse
@if($batch->status===1&&$ledger['options']->isNotEmpty())
<form class="prod-link-form" method="post" action="{{ route('biscuit.production.ledger',$batch->id) }}" data-confirm="确认该台账真实属于此生产批次？">@csrf<input name="kind" type="hidden" value="{{ $ledgerKind }}">
<label class="field">选择真实记录<select name="record_id" required><option value="">请选择</option>@foreach($ledger['options'] as $r)<option value="{{ $r->id }}">#{{ $r->id }} · {{ $ledgerKind==='quality'?$r->inspection_date:$r->record_date }} · {{ $r->batch_reference??'无现场编号' }} @if($ledgerKind==='quality') {{ [0=>'未判定',1=>'合格',2=>'不合格'][$r->result]??'未知' }} @endif</option>@endforeach</select></label><label class="prod-check"><input type="checkbox" name="confirmed" value="1" required> 已核实实际对应</label><button class="btn" type="submit">关联台账</button>
</form>
@endif
@endforeach
</section>
<section class="panel form-panel">
<h2>记录更正</h2>
@if($reason)<p class="muted">{{ $reason }}</p>@else
<p class="muted">仅限错误登记、且实际未发生该笔库存变动或确认已按原来源恢复实物的情况。不能把实际耗用的原料通过冲销当成仍在库。冲销保留原始记录，并恢复各原来源、冲减本批成品。</p>
<form method="post" action="{{ route('biscuit.production.reverse',$batch->id) }}" data-confirm="确认冲销错误生产记录并按原来源恢复账面库存？">@csrf @method('PATCH')
<label class="field">真实冲销原因<textarea required name="reason" maxlength="500" rows="2"></textarea></label><label class="prod-check"><input type="checkbox" name="record_error" value="1" required> 已核对实际实物及来源，冲销后账面与实际一致。</label><button class="btn" type="submit">冲销误录生产单</button></form>
@endif
</section>
@endsection
