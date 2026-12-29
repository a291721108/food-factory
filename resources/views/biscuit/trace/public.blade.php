<!doctype html>
<html lang="zh-CN">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow,noarchive"><meta name="referrer" content="no-referrer">
<title>产品溯源查询</title>
<link rel="stylesheet" href="{{ asset('biscuit/trace-public.css') }}?v=phase7">
</head>
<body>
<main class="trace-public">
<header><span class="trace-brand">产品溯源</span><span>生产批次查询</span></header>
@if($state==='active')
<section class="trace-hero"><div class="trace-status">单品码已启用</div><h1>{{ $info['name'] }}</h1><p>{{ $info['flavor']??'' }} · {{ \App\Support\Biscuit\NumberDisplay::decimal($info['weight_g']) }} 克/块</p><dl><div><dt>生产日期</dt><dd>{{ $info['produced_on'] }}</dd></div><div><dt>到期日期</dt><dd>{{ $info['expires_on'] }}</dd></div></dl>
@if($expired)
<p class="trace-warning">该批次已超过登记的到期日期，请勿食用。</p>
@endif
@if($quality_warning)
<p class="trace-warning">该批次存在质量状态待核验或不可用记录，请联系购买渠道或生产方核实。</p>
@endif
</section>
<section><h2>产品批次</h2><dl class="trace-kv"><div><dt>生产批次</dt><dd>{{ $info['batch_no'] }}</dd></div><div><dt>商品编码</dt><dd>{{ $info['sku'] }}</dd></div>
@if($info['recipe'])
<div><dt>配方编号</dt><dd>{{ $info['recipe'] }}</dd></div>
@endif
<div><dt>单品溯源码</dt><dd class="trace-token">{{ $code }}</dd></div></dl></section>
<section><h2>实际原料来源</h2><p class="trace-muted">以下为本产品所属生产批次的真实来源。同一批产品共用生产及原料记录。</p>
@foreach([1=>'初次投料',2=>'二次追加原料'] as $stage=>$label)
<h3>{{ $label }}</h3>
@forelse(array_filter($info['sources'],fn($r)=>$r['stage']===$stage) as $r)
<div class="trace-material"><h4>{{ $r['name'] }}</h4><dl class="trace-kv"><div><dt>原料生产日期</dt><dd>{{ $r['manufactured_on']??'未记录 / 待核验' }}</dd></div><div><dt>厂家批号</dt><dd>{{ $r['batch_no']??'未记录 / 待核验' }}</dd></div>
@if($r['manufacturer'])
<div><dt>生产厂家</dt><dd>{{ $r['manufacturer'] }}</dd></div>
@endif
</dl></div>
@empty
<p class="trace-muted">尚无已记录来源。</p>
@endforelse
@endforeach
@if($info['unknown'])
<p class="trace-warning">部分历史来源、原料日期或批号尚未完整记录，请以实际核实资料为准。</p>
@endif
</section>
<section><h2>已公开的质检摘要</h2>
@forelse($quality as $q)
<div class="trace-quality-public"><span>{{ $q['date']??'日期未登记' }}</span><strong>{{ [0=>'未判定',1=>'合格',2=>'不合格'][$q['result']]??'未判定' }}</strong></div>
@empty
<p class="trace-muted">暂无可公开的质检摘要；不代表已检验合格。</p>
@endforelse
</section>
<section><h2>已审核公开的原料与生产照片</h2>
@if($photos)
<div class="trace-photo-grid">
@foreach($photos as $key=>$photo)
<a href="{{ route('biscuit.trace.publicPhoto',['code'=>$code,'asset'=>$key]) }}" target="_blank" rel="noopener noreferrer"><img loading="lazy" src="{{ route('biscuit.trace.publicPhoto',['code'=>$code,'asset'=>$key]) }}" alt="{{ $photo['label'] }}"><span>{{ $photo['label'] }}</span></a>
@endforeach
</div>
@else
<p class="trace-muted">暂无已审核公开的照片。</p>
@endif
</section>
<footer>本页仅展示当前二维码对应的已记录生产批次信息，不代表独立产品真伪认证，也不判断该单品是否仍在库存或已发给特定客户。</footer>
@else
<section class="trace-hero trace-empty">
@php
$messages=[
'missing'=>['未找到此单品码','请检查二维码或联系购买渠道核验。'],
'void'=>['此单品码已作废','该码不再有效，请核对实物标签。'],
'pending'=>['此单品码尚未启用','该单品未完成实际贴码确认，请联系生产方核验。'],
'unverified'=>['生产关联待核验','该码存在历史关系不完整或记录不一致，暂不能确认来源。'],
'unpublished'=>['公开资料暂未发布','请联系生产方，或等待本批溯源资料审核发布。'],
];
$msg=$messages[$state]??$messages['missing'];
@endphp
<h1>{{ $msg[0] }}</h1><p>{{ $msg[1] }}</p>
</section>
@endif
</main>
</body>
</html>
