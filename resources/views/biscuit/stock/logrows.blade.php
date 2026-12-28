<div class="table-wrap"><table>
<thead><tr><th>业务日期</th><th>批次</th><th>业务类型 / 操作标识</th><th>变动前</th><th>变动量</th><th>变动后</th><th>操作人 / 备注</th></tr></thead>
<tbody>
@forelse($logs as $log)
<tr><td>{{ $log->business_date }}</td><td>@if($log->stock)<a class="mono" href="{{ route('biscuit.stock.show',$log->stock_id) }}">{{ $log->stock->lot_no }}</a><small>{{ $log->stock->item_name??'—' }}</small>@else 历史批次 #{{ $log->stock_id }} @endif</td><td>{{ \App\Models\Biscuit\StockLog::TYPES[$log->biz_type]??$log->biz_type }}<small class="mono">{{ $log->op_key }}</small></td><td>{{ $log->before_qty }} {{ $log->stock?->base_unit??'' }}</td><td>{{ $log->change_qty }} {{ $log->stock?->base_unit??'' }}</td><td>{{ $log->after_qty }} {{ $log->stock?->base_unit??'' }}</td><td class="stock-wrap">{{ $log->actor_key??$log->operator_id??'—' }}<small>{{ $log->remark??'—' }}</small>@if($log->biz_type==='QUALITY'&&is_array($log->metadata))<small>{{ \App\Models\Biscuit\StockBatch::QUALITY[$log->metadata['from']??-1]??'未知' }} → {{ \App\Models\Biscuit\StockBatch::QUALITY[$log->metadata['to']??-1]??'未知' }}</small>@endif</td></tr>
@empty <tr><td colspan="7" class="empty">暂无库存流水</td></tr>@endforelse
</tbody></table></div>
<div class="pagination"><span>共 {{ $logs->total() }} 条</span><div>@if($logs->previousPageUrl())<a class="btn" href="{{ $logs->previousPageUrl() }}">上一页</a>@endif @if($logs->nextPageUrl())<a class="btn" href="{{ $logs->nextPageUrl() }}">下一页</a>@endif</div></div>
