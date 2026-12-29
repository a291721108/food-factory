@extends('biscuit.layout')
@section('title','内部生产溯源')
@section('content')
    @php
        $fmt = \App\Support\Biscuit\NumberDisplay::class;
    @endphp
    <div class="page-head">
        <div><a class="back" href="{{ route('biscuit.trace.index') }}">← 返回溯源列表</a>
            <h1>{{ $b->product_name }} · 内部溯源</h1>
            <p class="mono">{{ $b->batch_no }}</p></div>
        <div class="actions"><a class="btn"
                                href="{{ route('biscuit.production.show',$b->id) }}">完整生产及称重记录</a><a
                class="btn primary" href="{{ route('biscuit.trace.batch',$b->id) }}">单品赋码</a></div>
    </div>
    @if($selected)
        <section class="panel form-panel"><h2>查询单品</h2>
            <dl class="details">
                <div>
                    <dt>单品ID / 实物序号</dt>
                    <dd>{{ $selected->id }} / {{ $selected->piece_no }}</dd>
                </div>
                <div>
                    <dt>溯源码</dt>
                    <dd class="mono trace-break">{{ $selected->trace_code }}</dd>
                </div>
                <div>
                    <dt>编码状态</dt>
                    <dd>{{ \App\Models\Biscuit\ProductUnit::STATUS[$selected->status]??'未知' }}</dd>
                </div>
                <div>
                    <dt>实际启用 / 作废时间</dt>
                    <dd>{{ $selected->activated_at??'未启用' }} / {{ $selected->voided_at??'—' }}</dd>
                </div>
                <div>
                    <dt>作废原因</dt>
                    <dd>{{ $selected->void_reason??'—' }}</dd>
                </div>
            </dl>
            <a href="{{ route('biscuit.trace.scan',$selected->trace_code) }}" target="_blank"
               rel="noopener">查看消费者扫码页面</a></section>
    @endif
    <section class="stock-totals trace-stats">
        <div><small>生产日期</small><strong>{{ $b->produced_on }}</strong></div>
        <div><small>到期日期</small><strong>{{ $b->expires_on??'待核验' }}</strong></div>
        <div><small>包装入库</small><strong>{{ $b->packed_pieces }} 块</strong></div>
        <div><small>剩余成品</small><strong>{{ $b->stock?->remain_piece_count??'未知' }}</strong></div>
        <div><small>启用单品码</small><strong>{{ $stats['active'] }}</strong></div>
    </section>
    @if($b->snapshot_version!==1||$b->status!==1||$known['unknown'])
        <div class="alert warning">本批存在历史、已冲销或原料关联不全的记录；请核验真实来源，系统不推断缺失关系。</div>
    @endif
    <section class="panel form-panel"><h2>商品及包装</h2>
        <dl class="details">
            <div>
                <dt>SKU / 配方 / 口味</dt>
                <dd>{{ $b->sku_code }} / {{ $b->recipe_code }} / {{ $b->flavor }}</dd>
            </div>
            <div>
                <dt>实际规格</dt>
                <dd>{{ $fmt::decimal($b->piece_weight_g) }} g/块 · {{ $b->pieces_per_box??'—' }} 块/盒
                    · {{ $b->pieces_per_carton??'—' }} 块/箱
                </dd>
            </div>
            <div>
                <dt>实际包装</dt>
                <dd>{{ $b->carton_count }} 箱 + {{ $b->loose_boxes }} 盒 + {{ $b->loose_pieces }} 块</dd>
            </div>
            <div>
                <dt>合格 / 不合格</dt>
                <dd>{{ $b->good_pieces }} / {{ $b->bad_pieces }} 块</dd>
            </div>
            <div>
                <dt>额外糖物料</dt>
                <dd>{{ $b->sugar_material_name }}</dd>
            </div>
            <div>
                <dt>库存批次</dt>
                <dd>
                    @if($b->stock)
                        <a href="{{ route('biscuit.stock.show',$b->stock->id) }}">{{ $b->stock->lot_no }}</a>
                    @else
                        未确认
                    @endif
                </dd>
            </div>
        </dl>
    </section>
    <section class="panel form-panel"><h2>实际原料及包材来源</h2>
        <p class="muted">按阶段和物料汇总，展开可查每次投料真实分配到原采购批次；同名、同日期不同来源不会合并为新批。</p>
        @forelse($groups as $groupKey=>$entries)
            @php
                $first=$entries->first();
                $mix=$entries->pluck('inbound_id')->unique()->count()>1;
                $qty=$totals[$groupKey]??null;
            @endphp
            <details class="trace-source">
                <summary>
                    <span>{{ [1=>'初次投料',2=>'二次追加',3=>'包材'][$first->stage]??'未知阶段' }} · {{ $first->material_name }}</span><strong>{{ $first->base_unit==='g'?$fmt::jin($qty):$fmt::quantity($qty,$first->base_unit) }} {{ $first->base_unit==='g'?'斤':'个' }}
                        · {{ $entries->count() }} 条实际领用 {{ $mix?'· 多批来源':'' }}</strong></summary>
                <div class="table-wrap">
                    <table>
                        <thead>
                        <tr>
                            <th>实际次数 / 日期</th>
                            <th>来源库存批次</th>
                            <th>原料生产日期 / 原批号</th>
                            <th>厂家 / 供应商</th>
                            <th>实际使用</th>
                            <th>资料</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach($entries as $i)
                            @php
                                $a = ($validity[$i->id] ?? false) ? $i->inbound : null;
                            @endphp
                            <tr>
                                <td>第{{ $i->round_no }}次 · {{ $i->used_on }}</td>
                                <td>{{ $i->lot_no }}
                                    @if($i->stock)
                                        <small><a href="{{ route('biscuit.stock.show',$i->stock_id) }}">库存</a></small>
                                    @endif
                                </td>
                                <td>{{ $a?->manufactured_on??'待核验' }}
                                    <small>{{ $a?->supplier_batch_no??'未确认' }}</small></td>
                                <td>{{ $a?->manufacturer_name??'未确认' }}
                                    <small>{{ $a?->supplier_name??'未确认' }}</small></td>
                                <td>{{ $i->base_unit==='g'?$fmt::jin($i->qty):$fmt::quantity($i->qty,$i->base_unit) }} {{ $i->base_unit==='g'?'斤':'个' }}</td>
                                <td>
                                    @if($a)
                                        <a href="{{ route('biscuit.inbound.show',$a->id) }}">标签 / 报告</a> · <a
                                            href="{{ route('biscuit.trace.raw',$a->id) }}">正向溯源</a>
                                    @else
                                        来源关系缺失或不一致
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </details>
        @empty
            <p class="muted">未记录实际领用来源。</p>
        @endforelse
    </section>
    <section class="panel form-panel"><h2>原料及实际称重工作照片</h2>
        <p class="muted">按来源和称重组显示；配料重量、照片缺失原因及原记录均可在完整生产详情查看。</p>
        <div class="trace-review-grid">
            @forelse($assets as $asset)
                <figure class="trace-review"><a href="{{ route($asset['route'][0],$asset['route'][1]) }}"
                                                target="_blank" rel="noopener"><img loading="lazy"
                                                                                    src="{{ route($asset['route'][0],$asset['route'][1]) }}"
                                                                                    alt="{{ $asset['label'] }}"></a>
                    <figcaption>{{ $asset['label'] }}</figcaption>
                </figure>
            @empty
                <p>暂无照片。</p>
            @endforelse
        </div>
    </section>
    <section class="panel form-panel"><h2>质检与发货去向</h2>
        @forelse($inspections as $q)
            <p><a href="{{ route('biscuit.ledger.quality.show',$q->id) }}">质检 #{{ $q->id }}
                    · {{ $q->inspection_date }}</a> · {{ [0=>'未判定',1=>'合格',2=>'不合格'][$q->result]??'未判定' }}
            </p>
        @empty
            <p class="muted">未关联质检记录。</p>
        @endforelse
        <div class="table-wrap">
            <table>
                <thead>
                <tr>
                    <th>发货单</th>
                    <th>客户 / 订单</th>
                    <th>日期</th>
                    <th>本批块数</th>
                    <th>状态</th>
                </tr>
                </thead>
                <tbody>
                @forelse($shipments as $rows)
                    @php
                        $sh = $rows->first()->shipment;
                    @endphp
                    <tr>
                        <td>
                            @if($sh)
                                <a href="{{ route('biscuit.shipment.show',$sh->id) }}">{{ $sh->shipment_no }}</a>
                            @else
                                关联缺失
                            @endif
                        </td>
                        <td>{{ $sh?->customer_name??'待核验' }}<small>{{ $sh?->order_no??'—' }}</small></td>
                        <td>{{ $sh?->shipped_on??'—' }}</td>
                        <td>{{ $rows->sum('piece_count') }}</td>
                        <td>{{ $sh&&($shipmentValidity[$sh->id]??false)?(\App\Models\Biscuit\Shipment::STATUS[$sh->status]??'待核验'):'历史/来源待核验' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="empty">暂无本批发货记录</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <p class="muted">以上仅为生产批次级去向，不代表某一块产品已发给某个客户。</p></section>
@endsection
