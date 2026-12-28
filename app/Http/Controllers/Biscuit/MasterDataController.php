<?php

namespace App\Http\Controllers\Biscuit;

use App\Http\Controllers\Controller;
use App\Models\Biscuit\Recipe;
use App\Services\Biscuit\MasterDataService;
use App\Services\Biscuit\ProductPricing;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class MasterDataController extends Controller
{
    public function __construct(private MasterDataService $service)
    {
    }

    public function index(Request $request)
    {
        $kind = $this->kind($request);
        $class = $this->model($kind);
        $q = $class::query();
        $search = trim((string)$request->query('q', ''));
        $code = ['material'=>'code','recipe'=>'recipe_code','product'=>'sku_code'][$kind];
        if ($search !== '') {
            $q->where(fn($b) => $b->where($code,'like','%'.$search.'%')->orWhere('name','like','%'.$search.'%'));
        }
        return view('biscuit.master.index', [
            'page' => $kind, 'title' => MasterDataService::TITLES[$kind], 'kind' => $kind,
            'records' => $q->orderByDesc('id')->paginate(20)->withQueryString(), 'code' => $code,
        ]);
    }

    public function create(Request $request)
    {
        $kind = $this->kind($request);
        return $this->form($kind, null);
    }

    public function store(Request $request)
    {
        $kind = $this->kind($request);
        return $this->persist($request, $kind, null);
    }

    public function edit(Request $request, int $id)
    {
        $kind = $this->kind($request);
        $class = $this->model($kind);
        return $this->form($kind, $class::findOrFail($id));
    }

    public function update(Request $request, int $id)
    {
        $kind = $this->kind($request);
        return $this->persist($request, $kind, $id);
    }

    private function persist(Request $request, string $kind, ?int $id)
    {
        try {
            $this->service->save($kind, $request->all(), $id);
        } catch (QueryException $e) {
            if ((int)($e->errorInfo[1] ?? 0) === 1062) {
                $message = $e->getMessage();
                if ($kind === 'product') {
                    $field = str_contains($message,'uk_product_variant') ? 'pack_name' : 'sku_code';
                    throw ValidationException::withMessages([$field => $field === 'pack_name'
                        ? '该配方、口味和规格名称已存在，请编辑原商品。'
                        : '商品编号（SKU）已存在，请修改编号后重试。']);
                }
                throw ValidationException::withMessages([$kind === 'recipe' ? 'version' : 'code' =>
                    $kind === 'recipe' ? '该配方及口味的版本已存在。' : '物料编码已存在。']);
            }
            throw $e;
        }
        return redirect()->route('biscuit.' . $kind . '.index')->with('biscuit_message', '基础资料保存成功。');
    }

    private function kind(Request $request): string
    {
        $parts = explode('.', (string)$request->route()->getName());
        $kind = $parts[1] ?? '';
        abort_unless(isset(MasterDataService::MODELS[$kind]), 404);
        return $kind;
    }

    private function model(string $kind): string
    {
        abort_unless(isset(MasterDataService::MODELS[$kind]), 404);
        return MasterDataService::MODELS[$kind];
    }

    private function form(string $kind, $record)
    {
        $this->model($kind);
        if ($kind !== 'product') {
            return view('biscuit.master.form', [
                'page' => $kind, 'title' => ($record ? '修改' : '新增') . MasterDataService::TITLES[$kind],
                'kind' => $kind, 'record' => $record,
            ]);
        }

        // Product stores the recipe identity, not a fixed production recipe version.
        // On new records display the latest enabled version per recipe code + flavor.
        // An existing product can still adjust its price if its historical identity was disabled.
        $recipes = Recipe::where(function ($q) use ($record) {
            $q->where('status',1);
            if ($record) {
                $q->orWhere(fn($b) => $b->where('recipe_code',$record->recipe_code)->where('flavor',$record->flavor));
            }
        })->orderByDesc('status')->orderByDesc('id')->get()
            ->unique(fn($r) => json_encode([$r->recipe_code,$r->flavor],JSON_UNESCAPED_UNICODE))->values();
        $selectedRecipe = $record
            ? $recipes->first(fn($r)=>$r->recipe_code===$record->recipe_code&&$r->flavor===$record->flavor)
            : ($recipes->count()===1 ? $recipes->first() : null);
        $priceRows = $record ? array_map(fn($option)=>[
            'sale_unit'=>$option['sale_unit'],
            'unit_price'=>$option['unit_price'],
            'custom_pieces'=>$option['sale_unit_pieces']??null,
            'custom_weight_g'=>$option['sale_unit_weight_g']??null,
        ],ProductPricing::units($record)) : [['sale_unit'=>'','unit_price'=>'']];

        return view('biscuit.master.product-form', [
            'page'=>'product','title'=>$record?'编辑商品及售价':'新增商品规格及售价',
            'kind'=>'product','record'=>$record,'recipes'=>$recipes,'selectedRecipe'=>$selectedRecipe,
            'priceRows'=>$priceRows,'bcmathAvailable'=>function_exists('bcadd'),
        ]);
    }
}
