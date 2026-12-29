@extends('biscuit.layout')
@section('title','发货详情')
@section('content')
    @php($fmt=\App\Support\Biscuit\NumberDisplay::class)
    <div class="page-head">
        <div><a class="back" href="{{ route('biscuit.shipment.index') }}">← 返回发货列表</a>
            <h1>发货详情</h1>
            <p class="mono muted">{{ $shipment->shipment_no }}</p></div>
        <div class="actions">@if($shipment->order_id)
                <a class="btn" href="{{ route('biscuit.order.show',$shipment->order_id) }}">查看客户订单</a>
            @endif @if($shipment->order&&in_array($shipment->order->status,[1,2],true))
                <a class="btn primary" href="{{ route('biscuit.shipment.create',['order_id'=>$shipment->order_id]) }}">继续发货</a>
            @endif</div>
    </div>
    @if($shipment->status===2)
        <div class="alert warning">错误发货记录已撤销，原单与恢复流水保留。原因：{{ $shipment->reverse_reason }}
            · {{ $shipment->reversed_at }} · 操作人：{{ $shipment->reversed_by }}</div>
    @endif
    <section class="stock-totals">
        <div><small>实际发货块数</small><strong>{{ $shipment->total_pieces }} 块</strong></div>
        <div><small>发货日期</small><strong>{{ $shipment->shipped_on }}</strong></div>
        <div>
            <small>状态</small><strong>{{ $shipment->snapshot_version!==1?'历史待核验':(\App\Models\Biscuit\Shipment::STATUS[$shipment->status]??'未知') }}</strong>
        </div>
    </section>
    <section class="panel form-panel"><h2>客户及收货信息</h2>
        <dl class="details">
            <div>
                <dt>大客户</dt>
                <dd>{{ $shipment->customer_name }}</dd>
            </div>
            <div>
                <dt>关联订单</dt>
                <dd>{{ $shipment->order_no??'—' }}</dd>
            </div>
            <div>
                <dt>收货人</dt>
                <dd>{{ $shipment->recipient }}</dd>
            </div>
            <div>
                <dt>联系电话</dt>
                <dd>{{ $shipment->recipient_phone??'—' }}</dd>
            </div>
            <div>
                <dt>收货地址</dt>
                <dd>{{ $shipment->recipient_address??'—' }}</dd>
            </div>
            <div>
                <dt>销售渠道</dt>
                <dd>{{ $shipment->sales_channel??'—' }}</dd>
            </div>
            <div>
                <dt>登记人 / 时间</dt>
                <dd>{{ $shipment->created_by }} / {{ $shipment->created_at }}</dd>
            </div>
        </dl>
    </section>
    <section class="panel form-panel"><h2>实际发货明细及生产来源</h2>
        <div class="table-wrap">
            <table>
                <thead>
                <tr>
                    <th>商品 / 配方</th>
                    <th>实际记录数量</th>
                    <th>折算块数</th>
                    <th>标称重量（斤）</th>
                    <th>生产批次</th>
                    <th>成品库存批次</th>
                </tr>
                </thead>
                <tbody>
                @foreach($shipment->items as $i)
                    <tr>
                        <td>{{ $i->product_name }}<small>{{ $i->sku_code }} · {{ $i->recipe_code }}
                                · {{ $i->flavor }}</small></td>
                        <td>{{ $fmt::quantity($i->quantity,$i->sale_unit) }} {{ $i->sale_unit }}</td>
                        <td>{{ $i->piece_count }} 块</td>
                        <td>{{ $fmt::jin($i->weight_g) }}</td>
                        <td><a class="mono"
                               href="{{ route('biscuit.production.show',$i->production_id) }}">{{ $i->batch_no }}</a>
                        </td>
                        <td><a class="mono" href="{{ route('biscuit.stock.show',$i->stock_id) }}">{{ $i->lot_no }}</a>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <p class="muted">记录批次级真实发货来源，不代表已记录每一块产品的客户去向。</p></section>
    <section class="panel form-panel"><h2>物流信息</h2>
        @if($shipment->snapshot_version===1&&$shipment->status===1)
            <form method="post" action="{{ route('biscuit.shipment.logistics',$shipment->id) }}">@csrf @method('PATCH')
                <input type="hidden" name="revision" value="{{ $shipment->revision }}">
                <div class="form-grid">
                    <label class="field">物流公司<input name="logistics_company" maxlength="100"
                                                        value="{{ old('logistics_company',$shipment->logistics_company) }}"></label>
                    <label class="field">运单号<input name="tracking_no" maxlength="120"
                                                      value="{{ old('tracking_no',$shipment->tracking_no) }}"></label>
                    <label class="field">运费（元）<input name="freight" inputmode="decimal" maxlength="17"
                                                        value="{{ $fmt::input(old('freight',$shipment->freight)) }}"></label>
                    <label class="field span-all">备注<textarea name="remark" maxlength="500"
                                                                rows="2">{{ old('remark',$shipment->remark) }}</textarea></label>
                </div>
                <div class="form-actions">
                    <button class="btn primary">保存物流信息</button>
                </div>
            </form><p class="muted">物流补录只修改上述信息，不会再次扣减库存。</p>
        @else
            <dl class="details">
                <div>
                    <dt>物流公司</dt>
                    <dd>{{ $shipment->logistics_company??'—' }}</dd>
                </div>
                <div>
                    <dt>运单号</dt>
                    <dd>{{ $shipment->tracking_no??'—' }}</dd>
                </div>
                <div>
                    <dt>运费</dt>
                    <dd>{{ $fmt::decimal($shipment->freight) }}</dd>
                </div>
                <div>
                    <dt>备注</dt>
                    <dd>{{ $shipment->remark??'—' }}</dd>
                </div>
            </dl>
        @endif
    </section>
    @if($shipment->snapshot_version===1&&$shipment->status===1)
        <section class="panel form-panel"><h2>撤销错误记录</h2>
            <p class="muted">仅限误录、实际并未发生发货且原批次实物仍在库的情况。已实际发货后退货不使用此入口。</p>
            <form method="post" action="{{ route('biscuit.shipment.reverse',$shipment->id) }}"
                  data-confirm="确认该发货从未实际发生？撤销将恢复原成品批次的账面数量。">@csrf @method('PATCH')
                <input type="hidden" name="revision" value="{{ $shipment->revision }}">
                <label class="field">错误登记原因 <span class="required">*</span><textarea name="reason" required
                                                                                           maxlength="500"
                                                                                           rows="2">{{ old('reason') }}</textarea></label>
                <label class="prod-check"><input type="checkbox" name="record_error" value="1" required>
                    已核对该笔实际未发货，原批次对应实物仍在库。</label>
                <button class="btn danger" type="submit">撤销错误发货</button>
            </form>
        </section>
    @endif
@endsection
