<?php

namespace App\Services\Biscuit;

use App\Models\Biscuit\Product;
use App\Models\Biscuit\Recipe;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Product configuration. Physical packaging and sales pricing are separate.
 * Physical weights and quantities are calculated server-side, never trusted from a preview.
 */
final class ProductSpecificationService
{
    public const WEIGHT_UNITS = ['克'=>'1', 'g'=>'1', '斤'=>'500', '千克'=>'1000', 'kg'=>'1000'];
    private const UINT_MAX = 4294967295;

    public function build(array $data, Product $record): array
    {
        if (!function_exists('bcadd')) {
            throw ValidationException::withMessages(['sale_rows' => '服务器未启用 PHP BCMath 扩展，暂时无法保存商品规格及售价。请在运行 Laravel 的 PHP 容器中启用 bcmath 后重试。']);
        }
        $id = $record->exists ? $record->id : null;
        // Empty SKU is an explicit convenience for new records; never regenerate existing codes.
        if (!$id && empty($data['sku_code'])) {
            $data['sku_code'] = DocumentNumber::make('SKU');
        }
        $decimal3 = 'regex:/^\d+(?:\.\d{1,3})?$/D';
        $decimal4 = 'regex:/^\d+(?:\.\d{1,4})?$/D';
        $uint = ['nullable','integer','min:1','max:' . self::UINT_MAX];
        $rules = [
            'sku_code' => ['required','string','max:50',Rule::unique('product','sku_code')->ignore($id)],
            'name' => ['required','string','max:100'],
            'recipe_id' => ['required','integer','min:1'],
            'pack_mode' => ['required','in:packaged,bulk'],
            'pack_name' => ['nullable','string','max:40'],
            'piece_unit' => ['nullable','required_if:pack_mode,packaged','string','max:12'],
            'piece_weight_g' => ['nullable','required_if:pack_mode,packaged',$decimal3],
            'pieces_per_box' => $uint,
            'carton_mode' => ['nullable','in:pieces,boxes'],
            'carton_count' => $uint,
            'sale_rows' => ['required','array','min:1','max:11'],
            'sale_rows.*.sale_unit' => ['required','string','max:12'],
            'sale_rows.*.unit_price' => ['required',$decimal4],
            'sale_rows.*.custom_pieces' => $uint,
            'sale_rows.*.custom_weight_g' => ['nullable',$decimal3],
            'status' => ['required','integer','in:0,1'],
        ];
        // Normalize sparse row keys. Field names in messages are in the same visible order as Blade.
        if (isset($data['sale_rows']) && is_array($data['sale_rows'])) {
            $data['sale_rows'] = array_values($data['sale_rows']);
        }
        $attributes = [
            'sku_code'=>'商品编号（SKU）','name'=>'商品名称','recipe_id'=>'配方及口味',
            'pack_mode'=>'包装方式','pack_name'=>'规格名称','piece_unit'=>'最小独立包装单位',
            'piece_weight_g'=>'每个最小包装净重（克）','pieces_per_box'=>'每盒含最小包装数量',
            'carton_mode'=>'装箱方式','carton_count'=>'每箱数量','sale_rows'=>'销售单位及售价','status'=>'启用状态',
        ];
        for ($i=0; $i<11; $i++) {
            $label = '售价第' . ($i+1) . '行';
            $attributes["sale_rows.$i.sale_unit"] = $label . '销售单位';
            $attributes["sale_rows.$i.unit_price"] = $label . '单价（元）';
            $attributes["sale_rows.$i.custom_pieces"] = $label . '自定义包装数量';
            $attributes["sale_rows.$i.custom_weight_g"] = $label . '自定义标称净重（克）';
        }
        $messages = [
            'required'=>':attribute不能为空。',
            'required_if'=>'当前包装方式要求填写:attribute。',
            'string'=>':attribute必须为文本。',
            'integer'=>':attribute必须为整数。',
            'min'=>':attribute不能小于:min。',
            'max.numeric'=>':attribute不能超过:max。',
            'max.string'=>':attribute不能超过:max个字符。',
            'max.array'=>':attribute最多允许:max行。',
            'min.array'=>':attribute至少需要:min行。',
            'in'=>':attribute请选择有效选项。',
            'regex'=>':attribute必须填写有效的非负数，最多3位小数。',
            'sale_rows.*.unit_price.regex'=>':attribute必须填写有效的非负数，最多4位小数。',
            'gt'=>':attribute必须大于0。',
            'sku_code.unique'=>'商品编号（SKU）已存在，请换一个编号或编辑已有商品。',
        ];
        if (($data['pack_mode'] ?? null) === 'bulk') {
            foreach (['piece_unit','piece_weight_g','pieces_per_box','carton_mode','carton_count'] as $field) {
                unset($data[$field]);
            }
        }
        $v = Validator::make($data, $rules, $messages, $attributes)->validate();
        $recipe = Recipe::whereKey((int)$v['recipe_id'])->lockForUpdate()->first();
        if (!$recipe) {
            $this->fail('recipe_id','所选配方已不存在，请先新增或恢复正确的配方档案。');
        }
        if (!$id && (int)$recipe->status !== 1) {
            $this->fail('recipe_id','新增商品必须选择启用的配方及口味。');
        }

        $packaged = $v['pack_mode'] === 'packaged';
        $pieceUnit = $packaged ? trim((string)$v['piece_unit']) : null;
        if ($packaged && ($pieceUnit === '' || array_key_exists($pieceUnit,self::WEIGHT_UNITS))) {
            $this->fail('piece_unit','最小独立包装单位应为块、袋、包、件等，不是克、斤或千克。按重量销售的散装商品请选择散装。');
        }
        $pieceWeight = $packaged ? $this->decimal($v['piece_weight_g'],3,'piece_weight_g','每个最小包装净重（克）',true) : null;
        $boxPieces = $packaged && isset($v['pieces_per_box']) ? (int)$v['pieces_per_box'] : null;
        $cartonPieces = null;
        if ($packaged && isset($v['carton_count'])) {
            if (($v['carton_mode'] ?? 'pieces') === 'boxes') {
                if (!$boxPieces) {
                    $this->fail('pieces_per_box','按每箱多少盒计算，必须先填写每盒含最小包装数量。');
                }
                $cartonPieces = bcmul((string)$boxPieces,(string)$v['carton_count'],0);
                if (bccomp($cartonPieces,(string)self::UINT_MAX,0) === 1) {
                    $this->fail('carton_count','每箱换算出的最小包装总数超出允许范围。');
                }
                $cartonPieces = (int)$cartonPieces;
            } else {
                $cartonPieces = (int)$v['carton_count'];
            }
        }
        // A SKU whose smallest unit is a box/carton has no ambiguous duplicate outer unit.
        if ($pieceUnit === '盒' && $boxPieces !== null && $boxPieces !== 1) {
            $this->fail('pieces_per_box','最小独立包装本身就是盒，每盒数量应留空或为1。');
        }
        if ($pieceUnit === '箱' && $cartonPieces !== null && $cartonPieces !== 1) {
            $this->fail('carton_count','最小独立包装本身就是箱，每箱数量应留空或为1。');
        }

        $packName = trim((string)($v['pack_name'] ?? ''));
        if ($packName === '') {
            $packName = $packaged ? $this->shortDecimal($pieceWeight) . 'g/' . $pieceUnit : '散装';
        }
        if (mb_strlen($packName) > 40) {
            $this->fail('pack_name','规格名称不能超过40个字符。');
        }
        $physical = [
            'sku_code'=>$v['sku_code'], 'recipe_code'=>$recipe->recipe_code, 'flavor'=>$recipe->flavor,
            'pack_name'=>$packName, 'piece_unit'=>$pieceUnit, 'piece_weight_g'=>$pieceWeight,
            'pieces_per_box'=>$boxPieces, 'pieces_per_carton'=>$cartonPieces,
        ];
        if ($record->exists) {
            $labels=['sku_code'=>'商品编号（SKU）','recipe_code'=>'配方及口味','flavor'=>'配方及口味',
                'pack_name'=>'规格名称','piece_unit'=>'最小独立包装单位','piece_weight_g'=>'每个最小包装净重（克）',
                'pieces_per_box'=>'每盒含最小包装数量','pieces_per_carton'=>'每箱数量'];
            foreach ($physical as $key=>$value) {
                if ((string)($record->{$key} ?? '') !== (string)($value ?? '')) {
                    $field = in_array($key,['recipe_code','flavor'],true) ? 'recipe_id' : ($key==='pieces_per_carton'?'carton_count':$key);
                    $this->fail($field, $labels[$key].'属于商品实物身份，修改包装规格或配方请新增商品；已有订单快照不受影响。');
                }
            }
        }
        $sameIdentity = Product::where('recipe_code',$recipe->recipe_code)->where('flavor',$recipe->flavor);
        if ((clone $sameIdentity)->where('pack_name',$packName)->when($id,fn($q)=>$q->where('id','<>',$id))->exists()) {
            $this->fail('pack_name','该配方、口味和规格名称已存在。如果只是增加销售单位或调整价格，请编辑原商品。');
        }
        // Detect accidental duplicate physical SKUs even when a different display name is entered.
        if (!$id) {
            $dupe = clone $sameIdentity;
            foreach (['piece_unit','piece_weight_g','pieces_per_box','pieces_per_carton'] as $field) {
                $physical[$field]===null ? $dupe->whereNull($field) : $dupe->where($field,$physical[$field]);
            }
            if ($dupe->exists()) {
                $this->fail('pack_name','相同配方、口味及实际包装参数已存在，请在原商品中维护售价，不要重复建库存SKU。');
            }
        }

        $units=[];
        $seen=[];
        foreach ($v['sale_rows'] as $i=>$row) {
            $field = "sale_rows.$i.sale_unit";
            $prefix = '售价第' . ($i+1) . '行';
            $unit = trim($row['sale_unit']);
            if ($unit === '') $this->fail($field,$prefix.'请选择销售单位。');
            $key = $this->unitKey($unit);
            if (isset($seen[$key])) {
                $this->fail($field,$prefix.'销售单位与前面重复（克/g、千克/kg视为同一单位）。');
            }
            $seen[$key]=true;
            $pieces=null;
            if (isset(self::WEIGHT_UNITS[$unit])) {
                $weight = $this->decimal(self::WEIGHT_UNITS[$unit],3,$field,$prefix.'单位克重',true);
            } elseif ($packaged && $unit===$pieceUnit) {
                $pieces=1;
                $weight=$pieceWeight;
            } elseif ($packaged && in_array($unit,['盒','箱'],true)) {
                $pieces = $unit==='盒' ? $boxPieces : $cartonPieces;
                if (!$pieces) {
                    $this->fail($field,$prefix.'选择'.$unit.'，请先填写对应实际包装数量。');
                }
                $weight=$this->multiplyWeight($pieceWeight,$pieces,$field,$prefix);
            } elseif (!$packaged && in_array($unit,['块','袋','包','件','盒','箱'],true)) {
                // Do not allow false package semantics, e.g. 100g/bag sold as a block.
                $this->fail($field,$prefix.'销售单位与实物包装配置不符，请选择已配置的包装单位或重量单位。');
            } elseif ($packaged) {
                if (!isset($row['custom_pieces'])) {
                    $this->fail("sale_rows.$i.custom_pieces",$prefix.'自定义销售单位必须填写其中最小包装数量。');
                }
                $pieces = (int)$row['custom_pieces'];
                $weight=$this->multiplyWeight($pieceWeight,$pieces,$field,$prefix);
            } else {
                if (!isset($row['custom_weight_g'])) {
                    $this->fail("sale_rows.$i.custom_weight_g",$prefix.'自定义散装销售单位必须填写标称净重（克）。');
                }
                $weight=$this->decimal($row['custom_weight_g'],3,"sale_rows.$i.custom_weight_g",$prefix.'自定义标称净重（克）',true);
            }
            $price=$this->decimal($row['unit_price'],4,"sale_rows.$i.unit_price",$prefix.'单价（元）');
            $units[]=['sale_unit'=>$unit,'sale_unit_pieces'=>$pieces,'sale_unit_weight_g'=>$weight,'unit_price'=>$price];
        }

        // The first row is default. Every unit stores its own unified unit price, not a batch price.
        $default=array_shift($units);
        return $physical + $default + [
            'name'=>$v['name'], 'sale_options'=>$units ?: null, 'status'=>(int)$v['status'],
        ];
    }

    private function unitKey(string $unit): string
    {
        return ['g'=>'克','kg'=>'千克'][$unit] ?? $unit;
    }

    private function shortDecimal(string $value): string
    {
        return rtrim(rtrim($value,'0'),'.');
    }

    private function decimal($value,int $scale,string $field,string $label,bool $positive=false): string
    {
        try {
            return Decimal::number((string)$value,$scale,$field,$positive);
        } catch (ValidationException $e) {
            $this->fail($field,$label.'数值格式或范围不正确，最多'.$scale.'位小数'.($positive?'且必须大于0':'且不能为负数').'。');
        }
    }

    private function multiplyWeight(string $pieceWeight,int $pieces,string $field,string $label): string
    {
        try {
            return Decimal::check(bcmul($pieceWeight,(string)$pieces,3),3,$field,true);
        } catch (ValidationException $e) {
            $this->fail($field,$label.'计算后的单位克重超出数据库范围，请检查包装数量。');
        }
    }

    private function fail(string $field,string $message): void
    {
        throw ValidationException::withMessages([$field=>$message]);
    }
}
