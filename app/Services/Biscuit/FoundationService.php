<?php
namespace App\Services\Biscuit;

use App\Models\Biscuit\Customer;
use App\Models\Biscuit\Material;
use App\Models\Biscuit\Product;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class FoundationService
{
    public const MODELS=['customer'=>Customer::class,'material'=>Material::class,'product'=>Product::class];
    public const LABELS=['customer'=>'客户档案','material'=>'物料档案','product'=>'商品SKU'];

    public static function model(string $kind): string
    {
        abort_unless(isset(self::MODELS[$kind]),404);
        return self::MODELS[$kind];
    }

    public static function legacyProduct(Product $p): bool
    {
        return $p->exists && ($p->piece_unit!=='块' || (float)$p->piece_weight_g<=0 ||
            (float)$p->piece_weight_g>1000000 || ($p->pieces_per_box!==null && ($p->pieces_per_box<1 || $p->pieces_per_box>10000)) ||
            ($p->pieces_per_carton!==null && ($p->pieces_per_carton<1 || $p->pieces_per_carton>100000)));
    }

    public function save(string $kind, Request $request, ?int $id=null)
    {
        $model=self::model($kind);
        $actor=(string)$request->user('web')->getAuthIdentifier();
        $newImage=null;
        $oldImage=null;
        try {
            // File upload rollback mirrors the transaction for new files.
            $row=DB::transaction(function () use ($kind,$request,$id,$model,$actor,&$newImage,&$oldImage) {
                $record=$id ? $model::whereKey($id)->lockForUpdate()->firstOrFail() : new $model;
                $data=$request->all();
                $isProduct=$kind==='product';
                $codeField=$isProduct?'sku_code':'code';
                if (!$record->exists && empty($data[$codeField])) {
                    $prefix=['customer'=>'CUS','material'=>'MAT','product'=>'SKU'][$kind];
                    $suggestion=$data['generated_code']??'';
                    $data[$codeField]=is_string($suggestion) && preg_match('/^'.$prefix.'-[0-9A-HJKMNP-TV-Z]{26}$/D',$suggestion)
                        ? $suggestion : $prefix.'-'.strtoupper((string)Str::ulid());
                }
                $unique=Rule::unique($record->getTable(),$codeField);
                if ($record->exists) $unique->ignore($record->id);
                $rules=[
                    $codeField=>['required','string','max:40',$unique],
                    'name'=>['required','string','max:100'],
                    'status'=>['required','integer','in:0,1'],
                    'remark'=>['nullable','string','max:2000'],
                ];
                $labels=[$codeField=>['customer'=>'客户编号','material'=>'物料编号','product'=>'商品编号'][$kind],'name'=>['customer'=>'客户名称','material'=>'物料名称','product'=>'商品名称'][$kind],'status'=>'状态','remark'=>'备注'];
                if ($kind==='customer') {
                    $rules+=['contact'=>'nullable|string|max:60','phone'=>'nullable|string|max:40','address'=>'nullable|string|max:255'];
                    $labels+=['contact'=>'联系人','phone'=>'联系电话','address'=>'收货地址'];
                } elseif ($kind==='material') {
                    $rules+=['type'=>'required|integer|in:1,2','category_name'=>'nullable|string|max:40','spec'=>'nullable|string|max:100'];
                    $labels+=['type'=>'物料类型','category_name'=>'物料分类','spec'=>'型号及规格'];
                } else {
                    if (self::legacyProduct($record)) throw ValidationException::withMessages(['name'=>'旧版商品规格不符合本阶段的按块管理规则。请保留旧商品历史，新增正确的SKU；可在列表停用旧商品。']);
                    // Older codes could be 50 characters long; keep exact immutable identity when editing.
                    $rules[$codeField]=['required','string','max:50',$unique];
                    $rules+=[
                        'recipe_code'=>'required|string|max:40',
                        'flavor'=>'required|string|max:40',
                        'piece_weight_g'=>['required','regex:/^\d{1,7}(?:\.\d{1,3})?$/D','numeric','gt:0','max:1000000'],
                        'unit_price'=>['required','regex:/^\d{1,7}(?:\.\d{1,4})?$/D','numeric','min:0','max:1000000'],
                        'pieces_per_box'=>'nullable|integer|min:1|max:10000',
                        'carton_mode'=>'required|in:pieces,boxes',
                        'carton_count'=>'nullable|integer|min:1|max:100000',
                        'shelf_life_months'=>'required|integer|min:1|max:120',
                        'image'=>['nullable','file','mimes:jpg,jpeg,png,webp','mimetypes:image/jpeg,image/png,image/webp','max:5120'],
                    ];
                    $labels+=['recipe_code'=>'配方编号','flavor'=>'口味','piece_weight_g'=>'单块净重（克）','unit_price'=>'单块售价（元）','pieces_per_box'=>'每盒块数','carton_mode'=>'装箱方式','carton_count'=>'每箱数量','shelf_life_months'=>'保质期（月）','image'=>'商品图片'];
                }
                if (!$record->exists) $rules[$codeField][]='regex:/^[A-Za-z0-9_-]+$/D';
                $messages=[
                    'required'=>':attribute不能为空。','string'=>':attribute必须是文本。','max.string'=>':attribute最多:max个字符。',
                    'unique'=>':attribute已存在，请检查编号。','regex'=>':attribute格式错误，请按页面提示填写。',
                    'min.numeric'=>':attribute不能小于:min。','max.numeric'=>':attribute不能超过:max。',
                    'gt.numeric'=>':attribute必须大于:value。','integer'=>':attribute必须是整数。','numeric'=>':attribute必须是有效数字。',
                    'in'=>':attribute请选择有效选项。','mimes'=>':attribute只支持JPG、PNG和WebP。','mimetypes'=>':attribute格式不正确。','max.file'=>':attribute不能超过5MB。','uploaded'=>':attribute上传失败，请检查文件及服务器上传限制。',
                ];
                $v=Validator::make($data,$rules,$messages,$labels)->validate();
                if ($record->exists && (string)$record->{$codeField} !== (string)$v[$codeField]) {
                    throw ValidationException::withMessages([$codeField=>'已保存的编号不可修改。']);
                }
                if ($kind==='material') {
                    if ($record->exists && (int)$record->type!==(int)$v['type']) throw ValidationException::withMessages(['type'=>'已保存物料的类型不可改变，避免已有库存单位不一致。请新增正确物料。']);
                    $v['base_unit']=(int)$v['type']===Material::FOOD?'g':'pcs';
                } elseif ($isProduct) {
                    $box=isset($v['pieces_per_box'])?(int)$v['pieces_per_box']:null;
                    $carton=isset($v['carton_count'])?(int)$v['carton_count']:null;
                    if ($carton!==null && $v['carton_mode']==='boxes') {
                        if ($box===null) throw ValidationException::withMessages(['pieces_per_box'=>'按盒装箱前请填写每盒块数。']);
                        $carton*=$box;
                        if ($carton>100000) throw ValidationException::withMessages(['carton_count'=>'每箱总块数不能超过100000块。']);
                    }
                    try {
                        $calc=FoundationPricing::calculate((string)$v['piece_weight_g'],(string)$v['unit_price'],$box,$carton);
                    } catch (InvalidArgumentException $e) {
                        throw ValidationException::withMessages(['unit_price'=>$e->getMessage()]);
                    }
                    $pieceWeight=$calc['piece_weight_g'];
                    if ($record->exists) {
                        $identity=['recipe_code'=>(string)$v['recipe_code'],'flavor'=>(string)$v['flavor'],'piece_weight_g'=>$pieceWeight,'pieces_per_box'=>$box,'pieces_per_carton'=>$carton];
                        foreach ($identity as $field=>$value) {
                            $current=$record->{$field};
                            if ((string)($current??'')!==(string)($value??'')) {
                                $errorField=$field==='pieces_per_carton'?'carton_count':$field;
                                throw ValidationException::withMessages([$errorField=>'实物规格、口味及配方编号已固定；如确需改变，请新增SKU，避免历史订单和库存被改写。']);
                            }
                        }
                    }
                    $packName=rtrim(rtrim($pieceWeight,'0'),'.').'g/块'.($box!==null?';'.$box.'块/盒':'').($carton!==null?';'.$carton.'块/箱':'');
                    if (!$record->exists) {
                        $q=Product::where('recipe_code',$v['recipe_code'])->where('flavor',$v['flavor'])->where('piece_unit','块')->where('piece_weight_g',$pieceWeight);
                        $box===null?$q->whereNull('pieces_per_box'):$q->where('pieces_per_box',$box);
                        $carton===null?$q->whereNull('pieces_per_carton'):$q->where('pieces_per_carton',$carton);
                        if ($q->exists()) throw ValidationException::withMessages(['piece_weight_g'=>'该配方、口味及包装规格已存在，请编辑原商品。']);
                    }
                    unset($v['carton_mode'],$v['carton_count'],$v['image']);
                    $v=array_merge($v,$calc,[
                        'pack_name'=>$record->exists?$record->pack_name:$packName,
                        'piece_unit'=>'块','pieces_per_box'=>$box,'pieces_per_carton'=>$carton,
                        'sale_unit'=>'块','sale_unit_pieces'=>1,'sale_unit_weight_g'=>$pieceWeight,
                    ]);
                    if ($request->hasFile('image')) {
                        $newImage=$request->file('image')->store('biscuit/products','local');
                        if (!$newImage) throw ValidationException::withMessages(['image'=>'商品图片保存失败，请检查文件存储配置。']);
                        $oldImage=$record->image_path;
                        $v['image_path']=$newImage;
                    }
                }
                if (!$record->exists) $v['created_by']=$actor;
                $v['updated_by']=$actor;
                $record->fill($v)->save();
                return $record;
            });
        } catch (\Throwable $e) {
            if (is_string($newImage)) Storage::disk('local')->delete($newImage);
            if ($e instanceof QueryException && in_array((string)$e->getCode(),['23000','23505'],true)
                && (str_contains(strtolower($e->getMessage()),'duplicate') || str_contains(strtolower($e->getMessage()),'unique'))) {
                $isVariant=str_contains($e->getMessage(),'uk_product_variant') || str_contains($e->getMessage(),'product.recipe_code');
                throw ValidationException::withMessages([$kind==='product'?($isVariant?'piece_weight_g':'sku_code'):'code'=>$isVariant?'此配方、口味和规格已存在，请选择已有商品。':'编号已存在，请检查后重新提交。']);
            }
            throw $e;
        }
        // The file is now replaced. Cleanup is best effort, never rollback a committed DB record.
        if (is_string($oldImage) && preg_match('#^biscuit/products/[A-Za-z0-9_-]+\.(?:jpe?g|png|webp)$#iD',$oldImage) && $newImage!==$oldImage) {
            try { Storage::disk('local')->delete($oldImage); } catch (\Throwable $e) { report($e); }
        }
        return $row;
    }

    public function setStatus(string $kind, int $id, int $status, string $actor)
    {
        $model=self::model($kind);
        return DB::transaction(function () use ($model,$id,$kind,$status,$actor) {
            $row=$model::whereKey($id)->lockForUpdate()->firstOrFail();
            if ($status===1 && $kind==='product' && (self::legacyProduct($row) || $row->sale_unit!=='块' || !$row->shelf_life_months)) {
                throw ValidationException::withMessages(['status'=>'旧商品未确认单块售价及包装规格，不能直接重新启用。']);
            }
            $row->fill(['status'=>$status,'updated_by'=>$actor])->save();
            return $row;
        });
    }
}
