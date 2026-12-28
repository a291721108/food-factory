@extends('biscuit.layout')
@section('title',($record->exists?'编辑':'新增').$title)
@section('content')
@php($editing=$record->exists)
<div class="page-head"><div><a class="back" href="{{ route('biscuit.'.$kind.'.index') }}">‹ 返回{{ $title }}列表</a><h1>{{ $editing?'编辑':'新增' }}{{ ['customer'=>'客户','material'=>'物料','product'=>'商品SKU'][$kind] }}</h1></div></div>
<form class="edit-form" method="post" enctype="multipart/form-data" action="{{ $editing?route('biscuit.'.$kind.'.update',$record->id):route('biscuit.'.$kind.'.store') }}" data-foundation-form>
@csrf @if($editing) @method('PUT') @else <input type="hidden" name="generated_code" value="{{ old('generated_code',$generatedCode) }}"> @endif
<section class="panel form-panel">
<h2>基础信息</h2>
<div class="form-grid">
@if($kind==='customer')
@include('biscuit.foundation.partials.input',['name'=>'code','label'=>'客户编号','value'=>$record->code,'readonly'=>$editing,'placeholder'=>'留空自动生成','maxLength'=>40])
@include('biscuit.foundation.partials.input',['name'=>'name','label'=>'客户名称','value'=>$record->name,'required'=>true,'maxLength'=>100])
@include('biscuit.foundation.partials.input',['name'=>'contact','label'=>'联系人','value'=>$record->contact,'maxLength'=>60])
@include('biscuit.foundation.partials.input',['name'=>'phone','label'=>'联系电话','value'=>$record->phone,'maxLength'=>40,'inputType'=>'tel'])
<div class="span-all">@include('biscuit.foundation.partials.input',['name'=>'address','label'=>'收货地址','value'=>$record->address,'maxLength'=>255])</div>
@elseif($kind==='material')
@include('biscuit.foundation.partials.input',['name'=>'code','label'=>'物料编号','value'=>$record->code,'readonly'=>$editing,'placeholder'=>'留空自动生成','maxLength'=>40])
@include('biscuit.foundation.partials.input',['name'=>'name','label'=>'物料名称','value'=>$record->name,'required'=>true,'maxLength'=>100,'placeholder'=>'例如：白砂糖'])
<label class="field"><span>物料类型 <span class="required">*</span></span>
<select id="material-type" @if($editing)disabled @else name="type" @endif required><option value="1" @selected((int)old('type',$record->type??1)===1)>食品原料</option><option value="2" @selected((int)old('type',$record->type??1)===2)>包装材料</option></select>
@if($editing)<input type="hidden" name="type" value="{{ $record->type }}">@endif
@error('type')<span class="field-error">{{ $message }}</span>@enderror
</label>
<label class="field"><span>库存单位（自动确定）</span><output class="field-display" id="material-unit">克 (g)</output><small class="muted">实际采购数量在后续到货页面录入。</small></label>
@include('biscuit.foundation.partials.input',['name'=>'category_name','label'=>'物料分类','value'=>$record->category_name,'maxLength'=>40,'placeholder'=>'例如：糖、茶粉、包材'])
@include('biscuit.foundation.partials.input',['name'=>'spec','label'=>'型号及规格','value'=>$record->spec,'maxLength'=>100,'placeholder'=>'例如：品牌、型号、包装规格'])
@else
@include('biscuit.foundation.partials.input',['name'=>'sku_code','label'=>'商品编号（SKU）','value'=>$record->sku_code,'readonly'=>$editing,'maxLength'=>50,'placeholder'=>'留空自动生成'])
@include('biscuit.foundation.partials.input',['name'=>'name','label'=>'商品名称','value'=>$record->name,'required'=>true,'maxLength'=>100])
@include('biscuit.foundation.partials.input',['name'=>'flavor','label'=>'口味','value'=>$record->flavor,'required'=>true,'readonly'=>$editing,'maxLength'=>40])
@include('biscuit.foundation.partials.input',['name'=>'recipe_code','label'=>'配方编号','value'=>$record->recipe_code,'required'=>true,'readonly'=>$editing,'maxLength'=>40,'placeholder'=>'例如 R001'])
@include('biscuit.foundation.partials.input',['name'=>'shelf_life_months','label'=>'保质期（月）','value'=>$record->shelf_life_months??($editing?'':36),'required'=>true,'inputType'=>'number','min'=>1,'max'=>120,'step'=>1,'hint'=>'以工厂实际确认的商品保质期为准'])
@endif
<label class="field"><span>状态 <span class="required">*</span></span><select name="status"><option value="1" @selected((int)old('status',$record->status??1)===1)>启用</option><option value="0" @selected((int)old('status',$record->status??1)===0)>停用</option></select>@error('status')<span class="field-error">{{ $message }}</span>@enderror</label>
</div>
</section>
@if($kind==='product')
<section class="panel form-panel" id="product-config">
<h2>实物包装及售价</h2>
<p class="muted">单块指一个独立包装。盒、箱不需要另建SKU，未使用的外包装数量留空即可。</p>
@if($editing)<div class="alert warning">已有商品的配方、口味及实物规格保持不变；价格、保质期、名称等允许修改。如果规格不同，请新增SKU。</div>@endif
@if($editing && $record->sale_unit!=='块')<div class="alert warning">历史成交配置为 ¥{{ \App\Support\Biscuit\NumberDisplay::decimal($record->unit_price) }}/{{ $record->sale_unit }}，请手动填写确认后的单块价。保存后自动按新单块参考价换算，不修改历史订单。</div>@endif
<div class="form-grid">
@include('biscuit.foundation.partials.input',['name'=>'piece_weight_g','label'=>'单块净重（克）','value'=>$record->piece_weight_g,'required'=>true,'readonly'=>$editing,'inputType'=>'number','min'=>'0.001','max'=>1000000,'step'=>'0.001','placeholder'=>'例如 100'])
@include('biscuit.foundation.partials.input',['name'=>'unit_price','label'=>'单块参考售价（元）','value'=>$editing&&$record->sale_unit!=='块'?'':$record->unit_price,'required'=>true,'inputType'=>'number','min'=>0,'max'=>1000000,'step'=>'0.0001','placeholder'=>'例如 5.00'])
@include('biscuit.foundation.partials.input',['name'=>'pieces_per_box','label'=>'每盒块数（可选）','value'=>$record->pieces_per_box,'readonly'=>$editing,'inputType'=>'number','min'=>1,'max'=>10000,'step'=>1,'placeholder'=>'没有盒装则留空'])
<label class="field"><span>装箱方式</span><select id="carton_mode" @if($editing)disabled @else name="carton_mode" @endif><option value="pieces" @selected($editing||old('carton_mode','pieces')==='pieces')>每箱直接填块数</option>@if(!$editing)<option value="boxes" @selected(old('carton_mode')==='boxes')>每箱填盒数</option>@endif</select>@if($editing)<input type="hidden" name="carton_mode" value="pieces">@endif</label>
@include('biscuit.foundation.partials.input',['name'=>'carton_count','label'=>'装箱数量（可选）','value'=>$record->pieces_per_carton,'readonly'=>$editing,'inputType'=>'number','min'=>1,'max'=>100000,'step'=>1,'placeholder'=>'没有箱装则留空'])
</div>
<div class="preview"><h3>参考换算</h3><table><thead><tr><th>计价单位</th><th>包含块数</th><th>标称重量 (g)</th><th>参考售价（元）</th></tr></thead><tbody id="price-preview"><tr><td colspan="4">请输入单块净重和售价</td></tr></tbody></table><p class="muted" id="price-hint">订单允许调整实际成交价；最终由后端校验并计算。</p></div>
<label class="field photo-field"><span>商品实物照片（可选）</span><input name="image" id="product-image" type="file" accept="image/jpeg,image/png,image/webp"><small class="muted">JPG、PNG、WebP，最大5MB。仅内部登录可查看。</small>@error('image')<span class="field-error">{{ $message }}</span>@enderror
</label>
<div class="photo"><img id="image-preview" @if($record->image_path)src="{{ route('biscuit.product.image',$record->id) }}" @else hidden @endif alt="商品实物照片"></div>
</section>
@endif
<section class="panel form-panel">
<h2>备注</h2>
<label class="field"><span class="sr-only">备注</span><textarea name="remark" rows="3" maxlength="2000" placeholder="其他需要记录的信息（可选）">{{ old('remark',$record->remark) }}</textarea>@error('remark')<span class="field-error">{{ $message }}</span>@enderror</label>
</section>
<div class="form-actions"><a class="btn" href="{{ route('biscuit.'.$kind.'.index') }}">取消</a><button class="btn primary" type="submit">保存{{ $title }}</button></div>
</form>
@endsection
