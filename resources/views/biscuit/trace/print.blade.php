<!doctype html>
<html lang="zh-CN">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>单品二维码打印 · {{ $b->batch_no }}</title>
<link rel="stylesheet" href="{{ asset('biscuit/trace-print.css') }}?v=phase7">
<script defer src="{{ asset('biscuit/qr-local.js') }}?v=phase7"></script>
<script defer src="{{ asset('biscuit/trace-print.js') }}?v=phase7"></script>
</head>
<body>
<div class="print-toolbar"><div><h1>单品二维码打印</h1><p>{{ $b->batch_no }} · {{ count($labels) }} 个 · 打印页记录 #{{ $e->id }}</p><p>默认 A4 三列标签，每张约 60×44mm；请先试印并用手机抽查扫码。打印页生成不代表实物已贴码。</p><p id="qr-status" role="status">正在本地生成二维码...</p></div><button id="print-button" type="button" disabled>打印 / 保存 PDF</button><a href="{{ route('biscuit.trace.batch',$b->id) }}">返回赋码</a></div>
<main id="qr-labels" class="qr-labels">
@foreach($labels as $l)
<article class="qr-label"><div class="qr-matrix" data-url="{{ $l['url'] }}"></div><div class="qr-meta"><strong>{{ $b->product_name }}</strong><span>实物序号 {{ $l['piece_no'] }}</span><span>批次 {{ $b->batch_no }}</span><span class="qr-code-text">{{ $l['code'] }}</span></div></article>
@endforeach
</main>
<noscript>浏览器必须启用 JavaScript 才能离线生成二维码并打印。</noscript>
</body></html>
