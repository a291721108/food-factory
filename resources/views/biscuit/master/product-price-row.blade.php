<div class="product-price-row" data-price-row>
  <div class="product-price-row-head"><strong data-price-row-title>默认销售单位</strong><button type="button" class="btn danger sm" data-price-remove>删除</button></div>
  <div class="product-price-grid">
    <label class="field"><span>销售单位 *</span><input data-price-unit list="product-sale-units" name="sale_rows[{{ $i }}][sale_unit]" maxlength="12" required value="{{ $row['sale_unit']??'' }}" placeholder="例如块、袋、盒、箱、斤">
      @error("sale_rows.$i.sale_unit")<small class="field-error">{{ $message }}</small>@enderror</label>
    <label class="field"><span>单价（元）*</span><input data-price-value name="sale_rows[{{ $i }}][unit_price]" type="number" min="0" step="0.0001" required value="{{ $row['unit_price']??'' }}" placeholder="填写该销售单位的实际售价">
      @error("sale_rows.$i.unit_price")<small class="field-error">{{ $message }}</small>@enderror</label>
    <div class="product-calculated"><span>包装数量 / 单位克重</span><strong data-price-conversion>根据包装和销售单位自动计算</strong></div>
  </div>
  <div class="product-custom-grid">
    <label class="field" data-custom-pieces hidden><span>自定义销售单位包含最小包装数量 *</span><input name="sale_rows[{{ $i }}][custom_pieces]" data-custom-pieces-input type="number" min="1" max="4294967295" step="1" value="{{ $row['custom_pieces']??'' }}" placeholder="每销售单位含多少个最小包装">@error("sale_rows.$i.custom_pieces")<small class="field-error">{{ $message }}</small>@enderror</label>
    <label class="field" data-custom-weight hidden><span>自定义标称净重（克）*</span><input name="sale_rows[{{ $i }}][custom_weight_g]" data-custom-weight-input type="number" min="0.001" step="0.001" value="{{ $row['custom_weight_g']??'' }}" placeholder="每销售单位实物标称克重">@error("sale_rows.$i.custom_weight_g")<small class="field-error">{{ $message }}</small>@enderror</label>
  </div>
  <div class="small" data-price-hint></div>
</div>
