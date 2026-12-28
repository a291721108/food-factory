<?php

namespace App\Http\Controllers\Biscuit;

use App\Http\Controllers\Controller;
use App\Http\Requests\Biscuit\MaterialInboundRequest;
use App\Models\Biscuit\Material;
use App\Models\Biscuit\MaterialInbound;
use App\Models\Biscuit\SalesOrder;
use App\Services\Biscuit\DocumentNumber;
use App\Services\Biscuit\MaterialInboundService;
use Illuminate\Http\Request;

class MaterialInboundController extends Controller
{
    public function __construct(private MaterialInboundService $service)
    {
    }

    public function index(Request $request)
    {
        $query = MaterialInbound::query()->with(['material','stock']);
        $search = trim((string)$request->query('q',''));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $like = '%'.$search.'%';
                $q->where('receipt_no','like',$like)->orWhere('supplier_name','like',$like)
                    ->orWhere('manufacturer_name','like',$like)->orWhere('supplier_batch_no','like',$like)
                    ->orWhere('batch_raw','like',$like)->orWhere('material_name_raw','like',$like)->orWhereHas('material',fn($m)=>$m->where('name','like',$like));
            });
        }
        $filters=$request->validate(['from'=>['nullable','date_format:Y-m-d'],'to'=>['nullable','date_format:Y-m-d'],'mode'=>['nullable','in:0,1']]);
        if (!empty($filters['from']) && !empty($filters['to']) && $filters['to']<$filters['from']) throw \Illuminate\Validation\ValidationException::withMessages(['to'=>'结束日期不能早于开始日期。']);
        if (!empty($filters['from'])) $query->where('inbound_date','>=',$filters['from']);
        if (!empty($filters['to'])) $query->where('inbound_date','<=',$filters['to']);
        if (isset($filters['mode'])) $query->where('posted_stock',(int)$filters['mode']);
        return view('biscuit.inbound.index', [
            'page'=>'inbound','title'=>'原料入库记录',
            'lines'=>$query->orderByDesc('inbound_date')->orderByDesc('id')->paginate(20)->withQueryString(),
        ]);
    }

    public function create(Request $request)
    {
        $materials = Material::where('status', 1)->orderBy('id')->get();
        $orders = SalesOrder::whereIn('status', [SalesOrder::PENDING, SalesOrder::PARTIAL])->orderByDesc('id')->get(['id','order_no','customer_name']);
        return view('biscuit.inbound.form', [
            'page' => 'inbound', 'title' => '新增原料入库记录', 'materials' => $materials, 'orders' => $orders,
            'number' => DocumentNumber::make('RK'), 'selectedOrder' => $request->query('order_id'),
            'materialCatalog' => $materials->mapWithKeys(fn($m) => [(string)$m->id => ['base_unit'=>$m->base_unit,'type'=>$m->type]])->all(),
        ]);
    }

    public function store(MaterialInboundRequest $request)
    {
        [$receipt, $created] = $this->service->create($request->validated(), $this->operator($request));
        return redirect()->route('biscuit.inbound.show', $receipt)
            ->with('biscuit_message', $created ? ((int)($request->validated()['posted_stock']??1)===1 ? '实际到货、库存批次和流水保存成功。' : '历史台账已保存，未生成库存。') : '该到货编号已保存，未重复登记。');
    }

    public function show(string $receipt)
    {
        $lines = MaterialInbound::where('receipt_no', $receipt)->with(['material','stock','order'])->orderBy('id')->get();
        abort_if($lines->isEmpty(), 404);
        return view('biscuit.inbound.show', [
            'page' => 'inbound', 'title' => '到货详情', 'lines' => $lines, 'header' => $lines->first(),
        ]);
    }

    public function reverse(Request $request, string $receipt)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']], [], ['reason' => '冲销原因']);
        $reversed = $this->service->reverse($receipt, $data['reason'], $this->operator($request));
        return redirect()->route('biscuit.inbound.show', $receipt)
            ->with('biscuit_message', $reversed ? '单据已作废或冲销，原始记录保留。' : '该单据已冲销，不重复处理。');
    }

    private function operator(Request $request): ?int
    {
        return $request->user() ? (int)$request->user()->getAuthIdentifier() : null;
    }
}
