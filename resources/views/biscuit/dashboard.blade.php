@extends('biscuit.layout')
@section('content')
<div class="page-head"><div><h1>生产经营工作台</h1><p>订单、原料到货及库存由实际数据库统计。</p></div><a class="btn primary" href="{{ route('biscuit.orders.create') }}">＋ 新增订单</a></div>
<div class="metrics dashboard-cards">
    @foreach([
       ['待履约订单',$metrics['pendingOrders'],'单','待发货及部分发货','▤','biscuit.orders.index'],
       ['今日到货单',$metrics['todayReceipts'],'单','有效入库单据','↓','biscuit.inbound.index'],
       ['可用原料 / 包材',$metrics['availableLots'],'批','已核实且未过期','▣','biscuit.stock.index'],
       ['待核实库存',$metrics['pendingLots'],'批','等待质量核实','!','biscuit.stock.index']
    ] as $row)
     <a class="metric" href="{{ route($row[5]) }}"><div class="metric-top">{{ $row[0] }}<span class="metric-icon">{{ $row[4] }}</span></div><div class="metric-value">{{ number_format($row[1]) }} <small>{{ $row[2] }}</small></div><div class="metric-foot">{{ $row[3] }}</div></a>
    @endforeach
</div>
<div class="card" style="margin-bottom:18px">
 <div class="card-head"><div><h2>快速操作</h2><p>按工厂实际操作顺序录入</p></div></div>
 <div class="quick-grid">
    @foreach([
       ['01','客户下单','真实写入订单','biscuit.orders.create'],
       ['02','原料到货','自动建立批次库存','biscuit.inbound.create'],
       ['03','生产及包装','页面待接入','biscuit.production.create'],
       ['04','实际发货','页面待接入','biscuit.shipment.create']
    ] as $step)
    <a class="quick" href="{{ route($step[3]) }}"><span class="quick-num">{{ $step[0] }}</span><div class="quick-text"><strong>{{ $step[1] }}</strong><small>{{ $step[2] }}</small></div><span class="quick-arrow">›</span></a>
    @endforeach
 </div>
</div>
<div class="dashboard-columns">
 <div class="card"><div class="card-head"><div><h2>近期订单</h2><p>实际订单及履约状态</p></div><a class="text-link" href="{{ route('biscuit.orders.index') }}">全部 ›</a></div>
  <div class="table-scroll"><table class="table"><thead><tr><th>订单/客户</th><th>金额</th><th>状态</th></tr></thead><tbody>
  @forelse($recentOrders as $order)<tr><td><a class="text-link" href="{{ route('biscuit.orders.show',$order->id) }}">{{ $order->order_no }}</a><div class="row-sub">{{ $order->customer_name }}</div></td><td>¥{{ $order->total_amount }}</td><td>{{ $statuses[$order->status] ?? '未知' }}</td></tr>@empty<tr><td colspan="3" class="business-empty">暂无订单</td></tr>@endforelse
  </tbody></table></div></div>
 <div class="card" style="margin-top:0"><div class="card-head"><div><h2>近期到货明细</h2><p>实际批次及库存来源</p></div><a class="text-link" href="{{ route('biscuit.inbound.index') }}">全部 ›</a></div>
  <div class="table-scroll"><table class="table"><thead><tr><th>物料/到货单</th><th>实收</th><th>状态</th></tr></thead><tbody>
  @forelse($recentInbound as $line)<tr><td>{{ $line->material?->name ?? '—' }}<div class="row-sub"><a class="text-link" href="{{ route('biscuit.inbound.show',$line->receipt_no) }}">{{ $line->receipt_no }}</a></div></td><td>{{ $line->actual_qty }} {{ $line->material?->base_unit }}</td><td>{{ $line->status===1?'有效':'已冲销' }}</td></tr>@empty<tr><td colspan="3" class="business-empty">暂无到货</td></tr>@endforelse
  </tbody></table></div></div>
</div>
@endsection
