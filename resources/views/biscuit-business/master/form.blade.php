@extends('biscuit-business.layout')
@section('content')
<div class="page-head"><div><h1>{{ $title }}</h1><p>填写工厂实际资料，不初始化演示值。</p></div><a class="btn secondary" href="{{ route('biscuit.business.'.$kind.'.index') }}">返回</a></div>
@if($kind==='product' && $recipes->isEmpty())<div class="notice">请先<a class="text-link" href="{{ route('biscuit.business.recipe.create') }}">新增可用配方版本</a>。</div>@endif
<form method="post" action="{{ $record ? route('biscuit.business.'.$kind.'.update',$record->id) : route('biscuit.business.'.$kind.'.store') }}">
@csrf
@if($record) @method('PUT') @endif
<section class="section"><div class="section-h"><span class="section-index">1</span><div><h2>基础资料</h2><p>身份及实际包装规格变更应新增记录，启停状态可调整。</p></div></div><div class="section-content"><div class="fields">
@if($kind==='material')
<label class="field"><span>物料编码 *</span><input name="code" required maxlength="40" value="{{ old('code',$record?->code) }}" @readonly($record)></label>
<label class="field"><span>物料名称 *</span><input name="name" required maxlength="100" value="{{ old('name',$record?->name) }}" placeholder="例如白砂糖"></label>
<label class="field"><span>类型（食品 g / 包材 pcs）*</span>
@if($record)<input type="hidden" name="type" value="{{ $record->type }}">@endif
<select name="{{ $record?'display_type':'type' }}" @disabled($record)>@foreach([1=>'食品原料（g）',2=>'包材（pcs）'] as $k=>$label)<option value="{{ $k }}" @selected((string)old('type',$record?->type??1)===(string)$k)>{{ $label }}</option>@endforeach</select></label>
<label class="field"><span>类别</span><input name="category_name" maxlength="40" value="{{ old('category_name',$record?->category_name) }}"></label>
<label class="field"><span>规格/型号</span><input name="spec" maxlength="100" value="{{ old('spec',$record?->spec) }}"></label>
@elseif($kind==='recipe')
<label class="field"><span>配方编码 *</span><input name="recipe_code" required maxlength="40" value="{{ old('recipe_code',$record?->recipe_code) }}" @readonly($record)></label>
<label class="field"><span>配方名称 *</span><input name="name" required maxlength="100" value="{{ old('name',$record?->name) }}"></label>
<label class="field"><span>口味 *</span><input name="flavor" required maxlength="40" value="{{ old('flavor',$record?->flavor) }}" @readonly($record)></label>
<label class="field"><span>版本 *</span><input name="version" required maxlength="20" value="{{ old('version',$record?->version??'V01') }}" @readonly($record)></label>
<label class="field full"><span>配方说明 JSON（选填）</span><textarea name="formula_text" @readonly($record)>{{ old('formula_text',$record && $record->formula_json!==null?json_encode($record->formula_json,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT):'') }}</textarea><small class="hint">示例格式：<code>{"round":[],"compress":[]}</code>；配比变化请新建版本。</small></label>
@else
<label class="field"><span>SKU编码 *</span><input name="sku_code" required maxlength="50" value="{{ old('sku_code',$record?->sku_code) }}" @readonly($record)></label>
<label class="field"><span>商品名称 *</span><input name="name" required maxlength="100" value="{{ old('name',$record?->name) }}"></label>
<label class="field"><span>配方身份 *</span><select name="recipe_id" required><option value="">请选择</option>@foreach($recipes as $r)<option value="{{ $r->id }}" @selected((string)old('recipe_id',$selectedRecipe)===(string)$r->id)>{{ $r->recipe_code }} · {{ $r->flavor }} · {{ $r->version }}</option>@endforeach</select></label>
<label class="field"><span>实际包装规格名称 *</span><input name="pack_name" required maxlength="40" value="{{ old('pack_name',$record?->pack_name) }}" @readonly($record) placeholder="例如100g/袋或散装"></label>
<label class="field"><span>最小独立包装单位</span><input name="piece_unit" maxlength="12" value="{{ old('piece_unit',$record?->piece_unit) }}" @readonly($record) placeholder="块/袋，散装为空"></label>
<label class="field"><span>每件标称净重(g)</span><input type="number" name="piece_weight_g" step="0.001" min="0.001" value="{{ old('piece_weight_g',$record?->piece_weight_g) }}" @readonly($record)></label>
<label class="field"><span>每盒最小包装件数</span><input type="number" name="pieces_per_box" min="1" step="1" value="{{ old('pieces_per_box',$record?->pieces_per_box) }}" @readonly($record)></label>
<label class="field"><span>每箱最小包装总件数</span><input type="number" name="pieces_per_carton" min="1" step="1" value="{{ old('pieces_per_carton',$record?->pieces_per_carton) }}" @readonly($record)></label>
<label class="field"><span>默认销售单位 *</span><input name="sale_unit" maxlength="12" required value="{{ old('sale_unit',$record?->sale_unit) }}" placeholder="块/袋/盒/箱/斤"></label>
<label class="field"><span>每销售单位的包装件数</span><input name="sale_unit_pieces" type="number" step="1" min="1" value="{{ old('sale_unit_pieces',$record?->sale_unit_pieces) }}" placeholder="按重量卖则留空"></label>
<label class="field"><span>每销售单位标称克重 *</span><input name="sale_unit_weight_g" type="number" min="0.001" step="0.001" required value="{{ old('sale_unit_weight_g',$record?->sale_unit_weight_g) }}"></label>
<label class="field"><span>当前统一单价（元）*</span><input name="unit_price" type="number" step="0.0001" min="0" required value="{{ old('unit_price',$record?->unit_price) }}"></label>
<label class="field full"><span>其他销售单位及价格 JSON（选填）</span><textarea name="sale_options_text">{{ old('sale_options_text',$record && $record->sale_options?json_encode($record->sale_options,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT):'') }}</textarea><small class="hint">格式：[{"sale_unit":"盒","sale_unit_pieces":10,"sale_unit_weight_g":"1000","unit_price":"66.00"}]。按实际价格、件数配置；金额和重量用字符串保存精度。</small></label>
@endif
<label class="field"><span>状态 *</span><select name="status">@foreach([1=>'启用',0=>'停用'] as $k=>$label)<option value="{{ $k }}" @selected((string)old('status',$record?->status??1)===(string)$k)>{{ $label }}</option>@endforeach</select></label>
</div></div></section><div class="form-footer"><button class="btn primary" @disabled($kind==='product'&&$recipes->isEmpty())>确认保存</button></div></form>
@endsection
