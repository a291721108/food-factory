@extends('biscuit.layout')
@section('content')
<div class="page-head"><div><h1>{{ $title }}</h1><p>填写工厂实际资料，不初始化演示值。</p></div><a class="btn secondary" href="{{ route('biscuit.'.$kind.'.index') }}">返回</a></div>
<form method="post" action="{{ $record ? route('biscuit.'.$kind.'.update',$record->id) : route('biscuit.'.$kind.'.store') }}">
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
<label class="field full"><span>配方说明（选填，可暂时留空）</span><textarea name="formula_text" @readonly($record)>{{ old('formula_text',$record && $record->formula_json!==null?json_encode($record->formula_json,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT):'') }}</textarea><small class="hint">本阶段只需建立配方编码、名称、口味和版本即可创建商品。需要维护具体生产配比时再配置 JSON 说明；配比变化新增版本。</small></label>
@endif
<label class="field"><span>状态 *</span><select name="status">@foreach([1=>'启用',0=>'停用'] as $k=>$label)<option value="{{ $k }}" @selected((string)old('status',$record?->status??1)===(string)$k)>{{ $label }}</option>@endforeach</select></label>
</div></div></section><div class="form-footer"><button class="btn primary">确认保存</button></div></form>
@endsection
