@extends('biscuit.layout')
@section('title','业务汇总')
@section('content')
@php
    $q=fn($val)=>\App\Support\Biscuit\NumberDisplay::quantity($val,'pcs');
    $jin=fn($val,$missing="—")=>\App\Support\Biscuit\NumberDisplay::jin($val,$missing);
    $money=fn($val)=>\App\Support\Biscuit\NumberDisplay::decimal($val);
    $b=$report['business'];
    $p=$report['production'];
    $u=$report['used'];
    $l=$report['loss'];
    $s=$report['shipped'];
    $a=$report['available'];
    $h=$report['onHand'];
    $dates=['from'=>$filters['from'],'to'=>$filters['to']];
@endphp
<div class="page-head"><div><h1>业务汇总</h1><p class="muted">查看真实订单、到货、产量、原料消耗、发货及库存余额。</p></div><a class="btn" href="{{ route('biscuit.dashboard') }}">返回工作台</a></div>
<section class="panel summary-section summary-filter">
    <form method="get" action="{{ route('biscuit.summary.index') }}">
        <div class="summary-filter-grid">
            <label>开始日期<input type="date" name="from" value="{{ $filters['from'] }}" required></label>
            <label>结束日期<input type="date" name="to" value="{{ $filters['to'] }}" required></label>
            <label>SKU编号<input maxlength="50" name="sku" list="summary-sku-options" value="{{ $filters['sku'] }}" placeholder="全部SKU"></label>
            <label>配方编号<input maxlength="60" name="recipe" list="summary-recipe-options" value="{{ $filters['recipe'] }}" placeholder="全部配方"></label>
            <label>生产批次<input maxlength="100" name="batch" value="{{ $filters['batch'] }}" placeholder="全部批次（完整编号）"></label>
            <div class="actions summary-filter-actions"><button type="submit" class="btn primary">查询</button><a class="btn" href="{{ route('biscuit.summary.index') }}">重置</a></div>
        </div>
    <datalist id="summary-sku-options">
            @foreach($skuOptions as $code)
            <option value="{{ $code }}"></option>
            @endforeach
        </datalist>
        <datalist id="summary-recipe-options">
            @foreach($recipeOptions as $code)
            <option value="{{ $code }}"></option>
            @endforeach
        </datalist>
    </form>
    <div class="summary-shortcuts"><a href="{{ route('biscuit.summary.index',['from'=>$today,'to'=>$today,'sku'=>$filters['sku'],'recipe'=>$filters['recipe'],'batch'=>$filters['batch']]) }}">今天</a><a href="{{ route('biscuit.summary.index',['from'=>now()->startOfMonth()->toDateString(),'to'=>$today,'sku'=>$filters['sku'],'recipe'=>$filters['recipe'],'batch'=>$filters['batch']]) }}">本月</a><span class="muted">SKU、配方、批次按历史完整编号精确查找；留空为全部。</span></div>
</section>
<section class="panel summary-section">
<div class="summary-heading"><h2>全厂进销概况</h2><span class="muted">{{ $filters['from'] }} 至 {{ $filters['to'] }} · 只按日期</span></div>
<div class="summary-inline summary-metrics">
    <div><span>有效订单</span><strong>{{ $q($b['order']->orders) }} 单</strong><a href="{{ route('biscuit.order.index',$dates) }}">查看订单</a></div>
    <div><span>订单金额（非实收）</span><strong>¥{{ $money($b['order']->order_amount) }}</strong></div>
    <div><span>到货单（含期初、内部来源）</span><strong>{{ $q($b['inbound']->receipts) }} 单</strong><a href="{{ route('biscuit.inbound.index',$dates) }}">查看到货</a></div>
    <div><span>实际原料到货</span><strong>{{ $jin($b['incoming']->raw_g) }} 斤</strong></div>
    <div><span>实际包材到货</span><strong>{{ $q($b['incoming']->packaging) }} 个</strong></div>
    <div><span>采购已记录金额</span><strong>{{ $b['inbound']->purchase_amount===null?'未记录':'¥'.$money($b['inbound']->purchase_amount) }}</strong><small class="muted">已记录 {{ $q($b['inbound']->priced_receipts) }}/{{ $q($b['inbound']->purchase_receipts) }} 张采购单</small></div>
    <div><span>成品实际入库（入库日期）</span><strong>{{ $q($b['packed']) }} 块</strong></div>
    <div><span>有效发货</span><strong>{{ $q($b['out']->shipped) }} 块</strong><a href="{{ route('biscuit.shipment.index',$dates) }}">{{ $q($b['out']->shipments) }} 张发货单</a></div>
</div>
<p class="muted summary-note">采购与订单属于全厂业务；不按生产批次分摊采购金额，也不推算实收、利润。</p>
<h3 class="summary-subheading">原料及包材到货数量</h3>
<div class="summary-table"><table><thead><tr><th>物料名称 / 编号</th><th>单位</th><th>实际到货</th></tr></thead><tbody>
@forelse($report['arrivals'] as $row)
<tr><td>{{ $row->material_name }}<small>{{ $row->material_code }}</small></td><td>{{ $row->base_unit==='g'?'斤':'个' }}</td><td>{{ $row->base_unit==='g'?$jin($row->total_qty):$q($row->total_qty) }}</td></tr>
@empty
<tr><td colspan="3" class="summary-empty">当前日期暂无到货记录。</td></tr>
@endforelse
</tbody></table></div>
@include('biscuit.summary.pagination',['pager'=>$report['arrivals']])
</section>
<section class="panel summary-section">
<div class="summary-heading"><h2>生产统计</h2><a class="btn" href="{{ route('biscuit.production.index',$dates) }}">生产记录</a></div>
<p class="muted summary-note">按成品标签生产日期统计；应用上方全部筛选条件。包装块数按实际入库记录，不等于合格总数。</p>
<div class="summary-inline summary-metrics">
    <div><span>有效生产批次</span><strong>{{ $q($p->batches) }} 批</strong></div>
    <div><span>实际压缩饼干产量</span><strong>{{ $jin($p->output_g) }} 斤</strong></div>
    <div><span>合格 / 不合格</span><strong>{{ $q($p->good) }} / {{ $q($p->bad) }} 块</strong></div>
    <div><span>实际包装入库</span><strong>{{ $q($p->packed) }} 块</strong></div>
    <div><span>实录损耗率</span><strong>{{ $l->rate===null?'—':$money($l->rate).'%' }}</strong><small class="muted">有有效损耗记录 {{ $q($l->measured_batches) }}/{{ $q($p->batches) }} 批</small></div>
    <div><span>实录损耗 / 对应实际食品投料</span><strong>{{ $jin($l->loss_g) }} / {{ $jin($l->food_g) }} 斤</strong></div>
</div>
<p class="muted summary-note">损耗率 = 有实际损耗记录的有效批次损耗重量之和 ÷ 这些批次两阶段外部食品实际投入重量之和 × 100%。未填写不视为零，不把中间品和重量差重复计算。</p>
<div class="summary-table"><table><thead><tr><th>生产日期 / 批次</th><th>商品 / SKU / 配方</th><th>产量（斤）</th><th>合格（块）</th><th>不合格（块）</th><th>入库（块）</th><th>实录损耗（斤）</th></tr></thead><tbody>
@forelse($report['batches'] as $row)
<tr><td>{{ $row->produced_on }}<small><a href="{{ route('biscuit.production.show',$row->id) }}">{{ $row->batch_no }}</a></small><small><a href="{{ route('biscuit.summary.index',$dates+['batch'=>$row->batch_no]) }}">查看本批汇总</a></small></td><td>{{ $row->product_name }}<small>{{ $row->sku_code }} / {{ $row->recipe_code }}</small></td><td>{{ $jin($row->output_weight_g) }}</td><td>{{ $q($row->good_pieces) }}</td><td>{{ $q($row->bad_pieces) }}</td><td>{{ $q($row->packed_pieces) }}</td><td>{{ $jin($row->loss_g,'未记录') }}</td></tr>
@empty
<tr><td colspan="7" class="summary-empty">当前条件暂无生产记录。</td></tr>
@endforelse
</tbody></table></div>
@include('biscuit.summary.pagination',['pager'=>$report['batches']])
</section>
<section class="panel summary-section">
<div class="summary-heading"><h2>原料及包材实际领用</h2><span class="muted">按实际投料 / 使用日期</span></div>
<div class="summary-inline summary-metrics">
    <div><span>食品原料合计</span><strong>{{ $jin($u->food_g) }} 斤</strong></div>
    <div><span>初次投料用糖</span><strong>{{ $jin($u->sugar_first) }} 斤</strong></div>
    <div><span>二次加工用糖</span><strong>{{ $jin($u->sugar_second) }} 斤</strong></div>
    <div><span>糖消耗合计</span><strong>{{ $jin($u->sugar_total) }} 斤</strong></div>
    <div><span>包材消耗合计</span><strong>{{ $q($u->packaging) }} 个</strong></div>
</div>
<p class="muted summary-note">糖按生产时选择的白糖物料ID识别，实际领用来源批次相加；只统计外部原料，不重复计入打碎的小圆饼干。投入与产出可能跨天。</p>
<div class="summary-table"><table><thead><tr><th>物料名称 / 编号</th><th>单位</th><th>初次投料</th><th>二次投入</th><th>包材领用</th><th>合计</th></tr></thead><tbody>
@forelse($report['materials'] as $row)
<tr><td>{{ $row->material_name }}<small>{{ $row->material_code }}</small></td><td>{{ $row->base_unit==='g'?'斤':'个' }}</td><td>{{ $row->base_unit==='g'?$jin($row->first_qty):'—' }}</td><td>{{ $row->base_unit==='g'?$jin($row->second_qty):'—' }}</td><td>{{ $row->base_unit==='pcs'?$q($row->pack_qty):'—' }}</td><td><strong>{{ $row->base_unit==='g'?$jin($row->total_qty):$q($row->total_qty) }}</strong></td></tr>
@empty
<tr><td colspan="6" class="summary-empty">当前条件暂无实际领用记录。</td></tr>
@endforelse
</tbody></table></div>
@include('biscuit.summary.pagination',['pager'=>$report['materials']])
</section>
<section class="panel summary-section">
<div class="summary-heading"><h2>实际发货统计</h2><a class="btn" href="{{ route('biscuit.shipment.index',$dates) }}">发货记录</a></div>
<p class="muted summary-note">按实际发货日期、实际来源生产批次及历史SKU/配方统计；已冲销的发货不计入。</p>
<div class="summary-inline"><div><span>有效发货单</span><strong>{{ $q($s->shipments) }} 单</strong></div><div><span>发货数量</span><strong>{{ $q($s->pieces) }} 块</strong></div><div><span>发货规格重量</span><strong>{{ $jin($s->weight_g) }} 斤</strong></div></div>
<div class="summary-table"><table><thead><tr><th>实际生产批次</th><th>商品 / SKU / 配方</th><th>发货单数</th><th>发货（块）</th><th>规格重量（斤）</th></tr></thead><tbody>
@forelse($report['dispatches'] as $row)
<tr><td><a href="{{ route('biscuit.production.show',$row->production_id) }}">{{ $row->batch_no }}</a></td><td>{{ $row->product_name }}<small>{{ $row->sku_code }} / {{ $row->recipe_code }}</small></td><td>{{ $q($row->shipments) }}</td><td>{{ $q($row->pieces) }}</td><td>{{ $jin($row->weight_g) }}</td></tr>
@empty
<tr><td colspan="5" class="summary-empty">当前条件暂无有效发货记录。</td></tr>
@endforelse
</tbody></table></div>
@include('biscuit.summary.pagination',['pager'=>$report['dispatches']])
</section>
<section class="panel summary-section">
<div class="summary-heading"><h2>当前库存余额</h2><a class="btn" href="{{ route('biscuit.stock.index') }}">库存管理</a></div>
<p class="muted summary-note">截至 {{ $today }}，不是查询日期的历史余额。成品应用SKU/配方/批次筛选；共用原料和包材始终显示全厂余额。</p>
<div class="summary-inline"><div><span>原料可用 / 在库（斤）</span><strong>{{ $jin($a->raw_g) }} / {{ $jin($h->raw_g) }}</strong></div><div><span>包材可用 / 在库（个）</span><strong>{{ $q($a->packaging) }} / {{ $q($h->packaging) }}</strong></div><div><span>成品可用 / 在库（块）</span><strong>{{ $q($a->finished) }} / {{ $q($h->finished) }}</strong></div></div>
<h3 class="summary-subheading">成品批次库存</h3>
<div class="summary-table"><table><thead><tr><th>生产批次 / 库存批次</th><th>商品 / SKU / 配方</th><th>到期日期</th><th>在库（块）</th><th>可用（块）</th></tr></thead><tbody>
@forelse($report['finished'] as $row)
<tr><td><a href="{{ route('biscuit.production.show',$row->source_id) }}">{{ $row->production?->batch_no }}</a><small><a href="{{ route('biscuit.stock.show',$row->id) }}">{{ $row->lot_no }}</a></small></td><td>{{ $row->production?->product_name }}<small>{{ $row->production?->sku_code }} / {{ $row->production?->recipe_code }}</small></td><td>{{ $row->expires_on??'待核验' }}</td><td>{{ $q($row->remain_piece_count) }}</td><td>{{ $q($row->available_now?$row->remain_piece_count:0) }}</td></tr>
@empty
<tr><td colspan="5" class="summary-empty">当前条件暂无成品在库记录。</td></tr>
@endforelse
</tbody></table></div>
@include('biscuit.summary.pagination',['pager'=>$report['finished']])
<h3 class="summary-subheading">全厂原料及包材库存</h3>
<div class="summary-table"><table><thead><tr><th>物料名称 / 编号</th><th>单位</th><th>在库</th><th>可用</th></tr></thead><tbody>
@forelse($report['raw'] as $row)
<tr><td>{{ $row->item_name }}<small>{{ $row->item_code }}</small></td><td>{{ $row->base_unit==='g'?'斤':'个' }}</td><td>{{ $row->base_unit==='g'?$jin($row->on_hand):$q($row->on_hand) }}</td><td>{{ $row->base_unit==='g'?$jin($row->available_now):$q($row->available_now) }}</td></tr>
@empty
<tr><td colspan="4" class="summary-empty">暂无原料及包材在库记录。</td></tr>
@endforelse
</tbody></table></div>
@include('biscuit.summary.pagination',['pager'=>$report['raw']])
<p class="muted summary-note">可用库存沿用原有库存可用规则。过期、隔离或待确认的有效批次可仍在库但不可用。未核验的旧版记录、已冲销记录不计入本汇总，历史资料仍可在原业务模块查看。</p>
</section>
@endsection
