@extends('biscuit.layout')
@section('title',$title.'详情')
@section('content')
<div class="page-head"><div><a class="back" href="{{ route('biscuit.'.$kind.'.index') }}">‹ 返回{{ $title }}列表</a><h1>{{ $record->name }}</h1><span class="mono muted">{{ $kind==='product'?$record->sku_code:$record->code }}</span> <span @class(['pill','on'=>$record->status===1,'off'=>$record->status!==1])>{{ $record->status===1?'启用':'停用' }}</span></div>
<div class="actions">@if($kind!=='product' || !\App\Services\Biscuit\FoundationService::legacyProduct($record))<a class="btn primary" href="{{ route('biscuit.'.$kind.'.edit',$record->id) }}">编辑</a>@endif
<form method="post" action="{{ route('biscuit.'.$kind.'.status',$record->id) }}" data-confirm="{{ $record->status===1?'停用后历史记录仍保留，确定停用？':'确定启用？' }}">@csrf @method('PATCH')<input type="hidden" name="status" value="{{ $record->status===1?0:1 }}"><button class="btn" type="submit">{{ $record->status===1?'停用':'启用' }}</button></form></div></div>
<section class="panel form-panel"><h2>基本资料</h2>
@if($kind==='customer')
@php($fields=['客户名称'=>$record->name,'联系人'=>$record->contact,'联系电话'=>$record->phone,'收货地址'=>$record->address])
@elseif($kind==='material')
@php($fields=['物料名称'=>$record->name,'物料类型'=>$record->type===1?'食品原料':'包装材料','分类'=>$record->category_name,'型号及规格'=>$record->spec,'库存单位'=>$record->base_unit==='g'?'克 (g)':($record->base_unit==='pcs'?'个 (pcs)':$record->base_unit)])
@else
@php($fields=['商品名称'=>$record->name,'口味'=>$record->flavor,'配方编号'=>$record->recipe_code,'包装规格'=>$record->pack_name,'单块净重（克）'=>\App\Support\Biscuit\NumberDisplay::decimal($record->piece_weight_g),'每盒块数'=>$record->pieces_per_box,'每箱总块数'=>$record->pieces_per_carton,'保质期（月）'=>$record->shelf_life_months])
@endif
<dl class="details">@foreach($fields as $label=>$value)<div><dt>{{ $label }}</dt><dd>{{ $value!==null&&$value!==''?$value:'—' }}</dd></div>@endforeach</dl>
@if($kind==='product')
@if(\App\Services\Biscuit\FoundationService::legacyProduct($record) || $record->sale_unit!=='块')
<div class="alert warning">保留的旧版商品配置，未自动转换实际价格或包装。旧参考售价 ¥{{ \App\Support\Biscuit\NumberDisplay::decimal($record->unit_price) }}/{{ $record->sale_unit }}。请确认规格后维护新单块价或新增SKU。</div>
@else
<h2>销售单位参考售价</h2>
<div class="table-wrap"><table><thead><tr><th>单位</th><th>包含块数</th><th>标称重量 (g)</th><th>参考售价（元）</th></tr></thead><tbody>
<tr><td>块</td><td>1</td><td>{{ \App\Support\Biscuit\NumberDisplay::decimal($record->piece_weight_g) }}</td><td>{{ \App\Support\Biscuit\NumberDisplay::decimal($record->unit_price) }}</td></tr>
@foreach($record->sale_options??[] as $o)<tr><td>{{ $o['sale_unit']??'—' }}</td><td>{{ \App\Support\Biscuit\NumberDisplay::quantity($o['sale_unit_pieces']??null,'块','非整块换算') }}</td><td>{{ \App\Support\Biscuit\NumberDisplay::decimal($o['sale_unit_weight_g']??null) }}</td><td>{{ \App\Support\Biscuit\NumberDisplay::decimal($o['unit_price']??null) }}</td></tr>@endforeach
</tbody></table></div>
@endif
@if($record->image_path)<h2>实物照片</h2><div class="photo"><a href="{{ route('biscuit.product.image',$record->id) }}" target="_blank" rel="noopener"><img src="{{ route('biscuit.product.image',$record->id) }}" alt="商品实物照片"></a></div>@endif
@endif
<h2>备注</h2><div class="preserve">{{ $record->remark ?: '—' }}</div>
<dl class="details muted metadata"><div><dt>创建时间</dt><dd>{{ $record->created_at }}</dd></div><div><dt>更新时间</dt><dd>{{ $record->updated_at }}</dd></div><div><dt>录入人员ID</dt><dd>{{ $record->created_by??'—' }}</dd></div><div><dt>更新人员ID</dt><dd>{{ $record->updated_by??'—' }}</dd></div></dl>
</section>
@endsection
