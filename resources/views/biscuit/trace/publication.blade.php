@extends('biscuit.layout')
@section('title','消费者公开内容设置')
@section('content')
<div class="page-head"><div><a class="back" href="{{ route('biscuit.trace.batch',$b->id) }}">← 返回单品赋码</a><h1>消费者公开内容设置</h1><p>{{ $b->product_name }} · {{ $b->batch_no }}</p></div><span class="pill {{ ($pub['enabled']??false)?'good':'warn' }}">{{ ($pub['enabled']??false)?'已发布':'未发布' }}</span></div>
<section class="panel form-panel"><h2>默认公开的基础资料（确认发布后生效）</h2>
<dl class="details"><div><dt>商品</dt><dd>{{ $data['name'] }} · {{ $data['sku'] }}</dd></div><div><dt>规格</dt><dd>{{ \App\Support\Biscuit\NumberDisplay::decimal($data['weight_g']) }} 克/块</dd></div><div><dt>生产批次</dt><dd>{{ $data['batch_no'] }}</dd></div><div><dt>生产 / 到期</dt><dd>{{ $data['produced_on'] }} / {{ $data['expires_on'] }}</dd></div></dl>
<div class="table-wrap"><table><thead><tr><th>实际阶段</th><th>原料</th><th>原料生产日期</th><th>厂家批号</th><th>生产厂家（可选公开）</th></tr></thead><tbody>
@forelse($data['sources'] as $row)
<tr><td>{{ $row['stage']===1?'初次投料':'二次追加' }}</td><td>{{ $row['name'] }}</td><td>{{ $row['manufactured_on']??'未记录/待核验' }}</td><td>{{ $row['batch_no']??'未记录/待核验' }}</td><td>{{ $row['manufacturer']??'未登记' }}</td></tr>
@empty
<tr><td colspan="5" class="empty">暂无可信来源，不能凭日期补造关系</td></tr>
@endforelse
</tbody></table></div>
@if($data['unknown'])
<p class="alert warning">部分原料批号、日期或实际来源记录不完整。公开页面会明确提示待核验。</p>
@endif
<p class="muted">公开内容不包含实际投料重量、配方比例、客户、订单、售价、库存余额、内部人员及报告原件。</p>
</section>
<form method="post" action="{{ route('biscuit.trace.publish',$b->id) }}">
@csrf
<input type="hidden" name="entry_key" value="{{ old('entry_key',$entryKey) }}"><input type="hidden" name="revision" value="{{ $pub['revision']??0 }}"><input type="hidden" name="action" value="publish"><input type="hidden" name="review_data_hash" value="{{ $reviewDataHash }}">
<section class="panel form-panel"><h2>可选公开信息</h2>
<label class="prod-check"><input type="checkbox" name="recipe" value="1" @checked($pub['recipe']??false)> 公开配方编号（不包含配方组成比例）：{{ $b->recipe_code }}</label>
<label class="prod-check"><input type="checkbox" name="manufacturer" value="1" @checked($pub['manufacturer']??false)> 公开实际原料厂家名称（不提供供应商联系方式）</label>
<h3>选择允许公开的原料标签与工作照片</h3>
<p class="muted">请放大逐张检查。包含个人信息、客户、商业秘密、配方重量或不宜公开的工作场景不要勾选。原图仅内部可见，公开时重新编码图片并移除原始文件元数据。</p>
@if(!$imageReady)
<div class="alert warning">服务器 PHP 未启用 GD 扩展。可以先发布文字及质检摘要；公开图片前请启用 GD。</div>
@endif
<div class="trace-review-grid">
@forelse($assets as $key=>$asset)
<label class="trace-review">
<a href="{{ route($asset['route'][0],$asset['route'][1]) }}" target="_blank" rel="noopener"><img loading="lazy" src="{{ route($asset['route'][0],$asset['route'][1]) }}" alt="{{ $asset['label'] }}"></a>
<span>{{ $asset['label'] }}</span><span><input type="checkbox" name="photos[]" value="{{ $key }}:{{ $assetHashes[$key]??'' }}" @checked(isset($pub['photos'][$key])&&($assetHashes[$key]??null)===$pub['photos'][$key]&&$imageReady) @disabled(!$imageReady||empty($assetHashes[$key]))> 允许公开此张</span>
</label>
@empty
<p class="muted">本批暂无原料标签或工作照片。</p>
@endforelse
</div>
<h3>允许公开的质检摘要</h3>
@forelse($inspections as $q)
<div class="trace-quality"><label class="prod-check"><input type="checkbox" name="quality[]" value="{{ $q->id }}:{{ $qualityHashes[$q->id]??'' }}" @checked(isset($pub['quality'][$q->id])&&($qualityHashes[$q->id]??null)===$pub['quality'][$q->id]) @disabled(empty($qualityHashes[$q->id]))> {{ $q->inspection_date }} · {{ [0=>'未判定',1=>'合格',2=>'不合格'][$q->result]??'未判定' }} · 记录 #{{ $q->id }}</label><a href="{{ route('biscuit.ledger.quality.show',$q->id) }}" target="_blank" rel="noopener">内部查看详情</a></div>
@empty
<p class="muted">尚未关联质检。不会对消费者显示虚构合格结论。</p>
@endforelse
</section>
<section class="panel form-panel">
<label class="prod-check"><input type="checkbox" name="confirmed" value="1" required> 已逐项核实允许对消费者公开的资料与图片，未勾选的文件及内部信息不得公开。</label>
<div class="form-actions"><button class="btn primary" type="submit">确认并发布</button></div>
</section>
</form>
@if($pub['enabled']??false)
<section class="panel form-panel"><h2>撤回公开资料</h2><form method="post" action="{{ route('biscuit.trace.publish',$b->id) }}" data-confirm="确认撤回消费者可见资料？已启用的码不作废，公开内容将暂停展示。">
@csrf
<input type="hidden" name="entry_key" value="{{ $withdrawKey }}"><input type="hidden" name="revision" value="{{ $pub['revision']??0 }}"><input type="hidden" name="action" value="unpublish">
<label class="prod-check"><input type="checkbox" name="confirmed" value="1" required> 确认撤回本批公开内容（不改变库存、单品记录及审计历史）。</label><button class="btn danger" type="submit">撤回公开资料</button>
</form></section>
@endif
@endsection
