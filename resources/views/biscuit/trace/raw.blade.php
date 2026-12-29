@extends('biscuit.layout')
@section('title','原料批次正向溯源')
@section('content')
    @php($fmt=\App\Support\Biscuit\NumberDisplay::class)
    <div class="page-head">
        <div><a class="back" href="{{ route('biscuit.trace.index',['type'=>'raw']) }}">← 返回原料查询</a>
            <h1>{{ $raw->material_name??'历史物料' }} · 正向溯源</h1>
            <p class="mono">{{ $raw->inbound_no }}</p></div>
        <a class="btn primary" href="{{ route('biscuit.inbound.show',$raw->id) }}">原始到货记录 / 照片 / 报告</a></div>
    <section class="panel form-panel"><h2>真实到货来源</h2>
        <dl class="details">
            <div>
                <dt>原料生产日期 / 到期</dt>
                <dd>{{ $raw->manufactured_on??'未记录' }} / {{ $raw->expires_on??'未记录' }}</dd>
            </div>
            <div>
                <dt>厂家原批号</dt>
                <dd>{{ $raw->supplier_batch_no??'未记录' }}</dd>
            </div>
            <div>
                <dt>厂家 / 供应商</dt>
                <dd>{{ $raw->manufacturer_name??'未记录' }} / {{ $raw->supplier_name??'未记录' }}</dd>
            </div>
            <div>
                <dt>到货日期</dt>
                <dd>{{ $raw->inbound_date }}</dd>
            </div>
        </dl>
        @forelse($raw->stocks as $s)
            <p><a href="{{ route('biscuit.stock.show',$s->id) }}">{{ $s->lot_no }}</a> ·
                当前余额 {{ $s->base_unit==='g'?$fmt::jin($s->remain_qty):$fmt::quantity($s->remain_qty,$s->base_unit) }} {{ $s->base_unit==='g'?'斤':'个' }}
            </p>
        @empty
            <p class="muted">暂无可信库存关联。</p>
        @endforelse
    </section>
    @if($orphans)
        <div class="alert warning">存在 {{ $orphans }} 条引用缺失的生产记录，需要人工核验。</div>
    @endif
    <section class="panel form-panel"><h2>使用该真实来源的生产批次及实际去向</h2>
        <p class="muted">仅依据 production_input 真实来源ID关联；按生产日期搜索只用于筛选原料记录，不自动推定投料。</p>
        @forelse($batches as $b)
            <article class="trace-source trace-raw-card">
                <div class="prod-head">
                    <div><h3><a href="{{ route('biscuit.trace.detail',$b->id) }}">{{ $b->batch_no }}</a>
                            · {{ $b->product_name }}</h3>
                        <p>{{ $b->produced_on }} · {{ $b->status===1?'已确认生产':'已冲销/待核验' }}</p></div>
                    <div>成品入库 {{ $b->packed_pieces }} 块 · 剩余 {{ $b->stock?->remain_piece_count??'未知' }}块
                    </div>
                </div>
                @foreach($rows->get($b->id,collect()) as $i)
                    <p>{{ [1=>'初次投料',2=>'二次追加',3=>'包材'][$i->stage]??'未知' }} 第{{ $i->round_no }}次
                        · {{ $i->used_on }}
                        · {{ $i->base_unit==='g'?$fmt::jin($i->qty):$fmt::quantity($i->qty,$i->base_unit) }} {{ $i->base_unit==='g'?'斤':'个' }}
                        · {{ ($validity[$i->id]??false)?'已关联真实来源':'关联不一致，待核验' }}</p>
                @endforeach
                <h4>批次级发货</h4>
                @forelse($shipments->get($b->id,collect())->groupBy('shipment_id') as $items)
                    @php($sh=$items->first()->shipment)
                    <p>
                        @if($sh)
                            <a href="{{ route('biscuit.shipment.show',$sh->id) }}">{{ $sh->shipment_no }}</a>
                            · {{ $sh->customer_name }} · {{ $sh->shipped_on }} · {{ $items->sum('piece_count') }} 块
                            · {{ ($shipmentValidity[$b->id][$sh->id]??false)?(\App\Models\Biscuit\Shipment::STATUS[$sh->status]??'待核验'):'历史/来源待核验' }}
                        @else
                            发货关联缺失，待核验
                        @endif
                    </p>
                @empty
                    <p class="muted">暂无实际发货记录。</p>
                @endforelse
            </article>
        @empty
            <p class="muted">没有找到关联该原料的生产记录。不代表历史记录一定完整。</p>
        @endforelse
        @include('biscuit.trace.pagination',['pager'=>$batches])
    </section>
@endsection
