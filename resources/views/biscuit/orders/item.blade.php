<div class="business-line" data-order-row>
<input type="hidden" name="items[{{ $i }}][id]" value="{{ $row['id'] ?? '' }}" data-original-id>
<div class="business-line-grid order-line">
    <label class="field"><span>商品规格 *</span><select name="items[{{ $i }}][product_id]" required data-product-id><option value="">请选择商品</option>@foreach($products as $p)<option value="{{ $p->id }}" @selected((string)($row['product_id'] ?? '') === (string)$p->id)>{{ $p->name }} / {{ $p->flavor }} / {{ $p->pack_name }}（{{ $p->sku_code }}）{{ $p->status===1?'':'（停用）' }}</option>@endforeach</select></label>
    <label class="field"><span>销售单位 *</span><select name="items[{{ $i }}][sale_unit]" required data-sale-unit data-selected="{{ $row['sale_unit'] ?? '' }}"><option value="">请选择</option></select></label>
    <label class="field"><span>数量 *</span><input name="items[{{ $i }}][quantity]" type="number" min="0.001" step="0.001" required value="{{ $row['quantity'] ?? '1' }}" data-order-qty></label>
    <label class="field"><span>单价（元）</span><input readonly data-order-price placeholder="自动取价"></label>
    <label class="field"><span>金额（元）</span><input readonly data-order-amount></label>
    <button class="btn danger sm" type="button" data-business-remove>删除</button>
</div>
<div class="small muted" data-order-line-hint></div>
</div>
