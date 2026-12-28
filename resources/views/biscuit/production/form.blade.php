@extends('biscuit.layout')
@section('title','新增生产与包装')
@section('content')
@php
$dates=['started_on'=>'开工日期','baked_on'=>'小圆出炉日期','reweighed_on'=>'复称日期','compressed_on'=>'压缩完成日期','packed_on'=>'包装完成日期','stocked_on'=>'成品入库日期'];
@endphp
<div class="page-head"><div><a class="back" href="{{ route('biscuit.production.index') }}">← 返回生产列表</a><h1>新增生产与包装</h1><p class="muted">加工完成后一次录入；确认之前不扣库存。实际来源与包装数量以现场记录为准。</p></div><a href="{{ route('biscuit.stock.index') }}" class="btn" target="_blank" rel="noopener">查看库存</a></div>
@if($products->isEmpty()||$materials->isEmpty())
<div class="alert warning">请先在商品SKU、物料档案中建立并启用实际商品和物料。</div>
@endif
@if($errors->has('produced_on')||$errors->has('expires_on')||$errors->has('quality_note')||$errors->has('quality_release'))
<div class="alert warning">成品保质期或放行信息需要核对。<a href="#prod-release">前往填写位置 ↓</a></div>
@endif
<noscript><div class="alert error">此集中录入表单需要启用 JavaScript，以添加实际来源明细。</div></noscript>
<form action="{{ route('biscuit.production.store') }}" method="post" enctype="multipart/form-data" id="production-form">
@csrf
<input type="hidden" name="entry_key" value="{{ old('entry_key',$entryKey) }}">
<section class="panel form-panel">
<h2>基本信息</h2>
<div class="form-grid">
<label class="field">关联大客户订单（可选）<select name="order_id"><option value="">不关联订单</option>@foreach($orders as $o)<option value="{{ $o->id }}" @selected((string)old('order_id',$selectedOrder)===(string)$o->id)>{{ $o->order_no }} · {{ $o->customer_name }}</option>@endforeach</select></label>
<label class="field">商品SKU <span class="required">*</span><select required name="product_id" id="prod-product"><option value="">请选择实际商品</option>@foreach($products as $p)<option value="{{ $p->id }}" @selected((string)old('product_id')===(string)$p->id)>{{ $p->name }} / {{ $p->recipe_code }} / {{ \App\Support\Biscuit\NumberDisplay::decimal($p->piece_weight_g) }}g/块</option>@endforeach</select></label>
<div class="span-all prod-sku" id="prod-spec">选择商品后显示当前规格和配方。</div>
<label class="field">本批使用的追加白糖物料 <span class="required">*</span><select name="sugar_material_id" required><option value="">请选择真实白糖档案</option>@foreach($materials->where('type',1) as $m)<option value="{{ $m->id }}" @selected((string)old('sugar_material_id')===(string)$m->id)>{{ $m->name }} · {{ $m->code }}</option>@endforeach</select><small class="muted">二次加工每次均须记录此糖的实际用量与来源；初次投糖另行记录。</small></label>
@foreach($dates as $name=>$label)
<label class="field">{{ $label }} <span class="required">*</span><input type="date" name="{{ $name }}" value="{{ old($name,$today) }}" required max="{{ $today }}"></label>
@endforeach
</div>
</section>
<section class="panel form-panel">
<div class="prod-head"><div><h2>第一阶段：分次投料</h2><p class="muted">同一投料序号可登记面粉、油、白糖等各次真实称重，每次可选择多个采购来源。</p></div><button class="btn" type="button" data-add="first">＋ 添加称重</button></div>
<div id="rows-first" class="prod-rows"></div>
<div class="prod-head"><h3>小圆出炉及复称</h3></div>
<div class="prod-pair">
@foreach(['baked'=>'出炉实际重量','reweighed'=>'再次称重'] as $name=>$label)
<div class="prod-subpanel">
<h3>{{ $label }}</h3>
<div class="prod-inline"><label class="field">实际重量<input name="{{ $name }}_qty" inputmode="decimal" required value="{{ \App\Support\Biscuit\NumberDisplay::input(old($name.'_qty')) }}"></label><label class="field">单位<select name="{{ $name }}_unit">@foreach(['克','斤','千克'] as $unit)<option @selected(old($name.'_unit','斤')===$unit)>{{ $unit }}</option>@endforeach</select></label></div>
@include('biscuit.production.evidence',['key'=>$name,'label'=>$label])
</div>
@endforeach
</div>
</section>
<section class="panel form-panel">
<div class="prod-head"><div><h2>第二阶段：打碎及追加糖</h2><p class="muted">每次碎料称重与追加糖使用相同投料序号、实际日期。碎料不从库存再扣一次。</p></div><button class="btn" type="button" data-add="crush">＋ 添加碎料称重</button></div>
<div id="rows-crush" class="prod-rows"></div>
<div class="prod-head"><h3>本次追加糖及其他真实原料</h3><button class="btn" type="button" data-add="second">＋ 添加追加称重</button></div>
<div id="rows-second" class="prod-rows"></div>
</section>
<section class="panel form-panel">
<h2>实际产出与损耗</h2>
<div class="form-grid">
<label class="field">压缩产出实际总重量 <span class="required">*</span><div class="prod-inline"><input name="output_qty" required inputmode="decimal" value="{{ \App\Support\Biscuit\NumberDisplay::input(old('output_qty')) }}"><select name="output_unit">@foreach(['克','斤','千克'] as $u)<option @selected(old('output_unit','斤')===$u)>{{ $u }}</option>@endforeach</select></div></label>
<label class="field">实际损耗重量（未统计可空）<div class="prod-inline"><input name="loss_qty" inputmode="decimal" value="{{ \App\Support\Biscuit\NumberDisplay::input(old('loss_qty')) }}"><select name="loss_unit">@foreach(['克','斤','千克'] as $u)<option @selected(old('loss_unit','克')===$u)>{{ $u }}</option>@endforeach</select></div></label>
<label class="field">合格块数 <span class="required">*</span><input type="number" min="0" max="100000000" step="1" name="good_pieces" required value="{{ old('good_pieces') }}"></label>
<label class="field">不合格块数 <span class="required">*</span><input type="number" min="0" max="100000000" step="1" name="bad_pieces" required value="{{ old('bad_pieces',0) }}"></label>
<label class="field">实际损耗及原因<textarea name="loss_reason" rows="2" maxlength="500">{{ old('loss_reason') }}</textarea></label>
<label class="field">不合格品情况<textarea name="bad_reason" rows="2" maxlength="500">{{ old('bad_reason') }}</textarea></label>
<label class="field span-all">工序差异或异常说明（如复称与碎料合计不同）<textarea name="process_note" rows="2" maxlength="500">{{ old('process_note') }}</textarea><small class="muted">重量差额仅提示，系统不会自动当作实际损耗。</small></label>
</div>
@include('biscuit.production.evidence',['key'=>'output','label'=>'压缩产出称重'])
</section>
<section class="panel form-panel">
<h2>包装及成品入库数量</h2><p class="muted">整箱、未装箱的盒、未装盒/未装箱的独立包装散块互不重复。只有实际独立包装、已合格的块数入库。</p>
<div class="form-grid">
<label class="field">整箱数<input type="number" name="carton_count" min="0" max="100000000" step="1" required value="{{ old('carton_count',0) }}"></label>
<label class="field">未装箱盒数<input type="number" name="loose_boxes" min="0" max="100000000" step="1" required value="{{ old('loose_boxes',0) }}"></label>
<label class="field">独立包装散块数<input type="number" name="loose_pieces" min="0" max="100000000" step="1" required value="{{ old('loose_pieces',0) }}"></label>
<label class="field">本次实际合格包装入库块数 <span class="required">*</span><div class="prod-inline"><input type="number" name="packed_pieces" min="0" max="100000000" step="1" required value="{{ old('packed_pieces') }}"><button class="btn" type="button" id="use-pack-total">按包装合计填入</button></div></label>
<div class="span-all prod-sku" id="prod-pack-total">包装换算：待选择商品及填写数量。</div>
<div class="span-all prod-subpanel" id="prod-release">
<h3>成品保质期及入库确认</h3>
<p class="muted">选择商品SKU后，按实际标签生产日期自动计算到期日期；如与核实的实际标签不一致，可手动修改。</p>
<div class="form-grid">
<label class="field">标签生产日期 <span class="required">*</span><input type="date" id="prod-produced-on" name="produced_on" value="{{ old('produced_on',$today) }}" required max="{{ $today }}">@error('produced_on')<small class="required">{{ $message }}</small>@enderror</label>
<label class="field">标签到期日期（自动计算）<input type="date" id="prod-expires-on" name="expires_on" value="{{ old('expires_on') }}"><small class="muted">默认按SKU保质期计算，可核实后修改。更换SKU或生产日期时重新计算。</small>@error('expires_on')<small class="required">{{ $message }}</small>@enderror</label>
<input type="hidden" name="expiry_mode" value="{{ old('expiry_mode',old('expires_on')?'manual':'auto') }}">
<div class="span-all prod-sku" id="prod-expiry-summary" aria-live="polite">请先选择商品SKU，系统将展示保质期和到期日期。</div>
<div class="span-all"><button type="button" class="btn" id="prod-reset-expiry" hidden style="display:none">恢复按SKU自动计算</button></div>
<label class="field span-all">实际质量放行依据（有成品入库时必填）<textarea rows="2" maxlength="500" name="quality_note" placeholder="填写实际检验结论、报告编号或确认人员等依据">{{ old('quality_note') }}</textarea>@error('quality_note')<small class="required">{{ $message }}</small>@enderror</label>
<label class="prod-check span-all"><input type="checkbox" name="quality_release" value="1" @checked((string)old('quality_release')==='1')> 已核实实际标签及本次入库成品合格、已独立包装，可以入库（无入库数量可不选）</label>
@error('quality_release')<small class="required span-all">{{ $message }}</small>@enderror
</div>
</div>
</div>
@include('biscuit.production.evidence',['key'=>'packaging','label'=>'包装工作记录'])
<div class="prod-head"><h3>实际使用包材</h3><button class="btn" type="button" data-add="pack">＋ 添加包材</button></div>
<p class="muted">实际使用的包装袋、盒、纸箱等均按个记录，与成品数量不是强制一一推算关系。</p>
<div id="rows-pack" class="prod-rows"></div>
</section>
<section class="panel form-panel">
<h2>确认本次领用与入库</h2>
<p class="muted">食品原料汇总以斤显示，包材以个显示；小数显示两位，实际称重及库存仍按原始精度计算。</p>
<div id="prod-summary" class="prod-summary" aria-live="polite">填写明细后将自动汇总。</div>
<label class="field">备注<textarea name="remark" rows="2" maxlength="500">{{ old('remark') }}</textarea></label>
<p class="muted">工作照每组最多5张、每张5MB、每单最多60张；未拍摄须按实际填写缺失原因。校验失败后请重新选择附件。</p>
<label class="prod-check"><input name="source_confirm" type="checkbox" required value="1" @checked(old('source_confirm')==='1')> 已核实所有称重的实际来源、数量、工序日期及质量确认，不是仅按推荐批次猜测。</label>
<div class="form-actions"><a href="{{ route('biscuit.production.index') }}" class="btn">返回</a><button type="submit" class="btn primary" id="prod-submit">确认完工并过账</button></div>
</section>
{{-- Sentinel must be after the fields; a truncated multipart form cannot pass server validation. --}}
<input type="hidden" name="complete_input" value="1">
</form>
<script id="prod-config" type="application/json">{!! json_encode([
'products'=>$products->values(),'materials'=>$materials->values(),'lots'=>$lots->values(),'today'=>$today,
'old'=>['first'=>old('first'),'second'=>old('second'),'crush'=>old('crush'),'pack'=>old('pack')],
],JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE) !!}</script>
<template id="prod-evidence-template">
<div class="prod-evidence">
<label class="field">实际称重/工作照片（最多5张）<input data-f="photos" type="file" multiple accept=".jpg,.jpeg,.png,.webp"></label><input type="hidden" data-f="photo_count" value="0">
<div class="prod-photo-preview" data-preview></div>
<label class="field">未拍摄原因（有照片可不填）<input data-f="photo_reason" maxlength="500" placeholder="如现场未拍摄，按实际说明"></label>
</div>
</template>
@endsection
