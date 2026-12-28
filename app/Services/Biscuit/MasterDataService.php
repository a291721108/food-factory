<?php

namespace App\Services\Biscuit;

use App\Models\Biscuit\Material;
use App\Models\Biscuit\Product;
use App\Models\Biscuit\Recipe;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class MasterDataService
{
    public const MODELS = ['material' => Material::class, 'recipe' => Recipe::class, 'product' => Product::class];
    public const TITLES = ['material' => '物料管理', 'recipe' => '配方管理', 'product' => '商品规格'];

    public function save(string $kind, array $data, ?int $id = null)
    {
        abort_unless(isset(self::MODELS[$kind]), 404);
        return DB::transaction(function () use ($kind, $data, $id) {
            $model = self::MODELS[$kind];
            $record = $id ? $model::whereKey($id)->lockForUpdate()->firstOrFail() : new $model;
            $status = ['required','integer','in:0,1'];
            if ($kind === 'material') {
                $rules = [
                    'code' => ['required','string','max:40',Rule::unique('material','code')->ignore($id)],
                    'name' => ['required','string','max:100'], 'type' => ['required','integer','in:1,2'],
                    'category_name' => ['nullable','string','max:40'], 'spec' => ['nullable','string','max:100'],
                    'status' => $status,
                ];
                $values = Validator::make($data, $rules, [
                    'required'=>':attribute不能为空。', 'unique'=>':attribute已存在。', 'max'=>':attribute超出允许长度。', 'in'=>':attribute请选择有效选项。',
                ], ['code'=>'物料编码','name'=>'物料名称','type'=>'类型','category_name'=>'类别','spec'=>'规格/型号','status'=>'状态'])->validate();
                $values['base_unit'] = (int)$values['type'] === Material::FOOD ? 'g' : 'pcs';
                if ($record->exists && ($record->code !== $values['code'] || (int)$record->type !== (int)$values['type'])) {
                    throw ValidationException::withMessages(['code' => '已有物料的编码和类型不可修改；如需变化请新增物料。']);
                }
            } elseif ($kind === 'recipe') {
                $values = Validator::make($data, [
                    'recipe_code' => ['required','string','max:40'], 'version' => ['required','string','max:20'],
                    'flavor' => ['required','string','max:40'], 'name' => ['required','string','max:100'],
                    'formula_text' => ['nullable','string','json','max:20000'], 'status' => $status,
                ], ['required'=>':attribute不能为空。','json'=>':attribute格式有误，也可以暂时留空。','max'=>':attribute超出允许长度。'], [
                    'recipe_code'=>'配方编码','version'=>'版本','flavor'=>'口味','name'=>'配方名称','formula_text'=>'配方说明','status'=>'状态',
                ])->validate();
                $formula = empty($values['formula_text']) ? null : json_decode($values['formula_text'], true);
                if ($formula !== null && !is_array($formula)) {
                    throw ValidationException::withMessages(['formula_text' => '配方说明应为 JSON 对象或数组。']);
                }
                unset($values['formula_text']);
                $values['formula_json'] = $formula;
                if ($record->exists && ($record->recipe_code !== $values['recipe_code'] || $record->version !== $values['version']
                        || $record->flavor !== $values['flavor'] || $record->formula_json != $formula)) {
                    throw ValidationException::withMessages(['formula_text' => '配方身份、版本或配比变化请创建新版本。']);
                }
                if (Recipe::where('recipe_code',$values['recipe_code'])->where('flavor',$values['flavor'])->where('version',$values['version'])
                        ->when($id,fn($q)=>$q->where('id','<>',$id))->exists()) {
                    throw ValidationException::withMessages(['version' => '此配方、口味和版本已存在。']);
                }
            } else {
                $values = (new ProductSpecificationService())->build($data, $record);
            }

            // When nullable inputs are omitted, form sends null explicitly; no implicit defaults added.
            $record->fill($values)->save();
            return $record;
        }, 3);
    }

}
