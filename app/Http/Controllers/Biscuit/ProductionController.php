<?php
namespace App\Http\Controllers\Biscuit;

use App\Http\Controllers\Controller;
use App\Models\Biscuit\{ProductionBatch,Product,Material,SalesOrder,StockBatch,ShipmentItem,BakingRecord,QualityInspection,EnergyRecord,EquipmentRecord};
use App\Services\Biscuit\ProductionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Storage,Validator};
use Illuminate\Support\Str;

class ProductionController extends Controller
{
    public function __construct(private ProductionService $service) {}

    public function index(Request $r)
    {
        $validator=Validator::make($r->query(),[
            'q'=>'nullable|string|max:100','from'=>'nullable|date_format:Y-m-d','to'=>'nullable|date_format:Y-m-d'.($r->filled('from')?'|after_or_equal:from':''),
            'status'=>'nullable|in:1,2'
        ],['max'=>'搜索内容过长。','date_format'=>'日期格式错误。','after_or_equal'=>'结束日期不能早于开始日期。','in'=>'状态无效。']);
        if ($validator->fails()) return redirect()->route('biscuit.production.index')->withErrors($validator);
        $filters=$validator->validated();$q=ProductionBatch::query()->with('stock');
        if (!empty($filters['q'])) $q->where(fn($sub)=>$sub->where('batch_no','like','%'.$filters['q'].'%')->orWhere('product_name','like','%'.$filters['q'].'%')->orWhere('recipe_code','like','%'.$filters['q'].'%')->orWhere('order_no','like','%'.$filters['q'].'%'));
        if (!empty($filters['from'])) $q->where('produced_on','>=',$filters['from']);
        if (!empty($filters['to'])) $q->where('produced_on','<=',$filters['to']);
        if (isset($filters['status'])) $q->where('status',$filters['status']);
        $batches=$q->orderByDesc('produced_on')->orderByDesc('id')->paginate(15)->withQueryString();
        return view('biscuit.production.index',compact('batches','filters'));
    }

    public function create(Request $r)
    {
        $products=Product::where('status',1)->where('piece_weight_g','>',0)->whereNotNull('recipe_code')->orderBy('name')->get(['id','sku_code','name','recipe_code','flavor','piece_weight_g','pieces_per_box','pieces_per_carton','shelf_life_months']);
        $materials=Material::where('status',1)->whereIn('type',[1,2])->orderBy('type')->orderBy('name')->get(['id','code','name','type','base_unit']);
        $orders=SalesOrder::where('snapshot_version',1)->whereIn('status',[1,2])->orderByDesc('id')->get(['id','order_no','customer_name']);
        // Keep expired-today rows available for *historical* use-date validation, not normal current-day recommendation.
        $lots=StockBatch::where('snapshot_version',1)->where('source_type',1)->whereIn('type',[1,4])->where('quality_status',1)->where('status',1)->where('remain_qty','>',0)
            ->whereIn('material_id',$materials->modelKeys())->whereHas('inbound',fn($q)=>$q->where('snapshot_version',1)->where('status',1))
            ->orderByRaw('CASE WHEN expires_on IS NULL THEN 1 ELSE 0 END')->orderBy('expires_on')->orderBy('stocked_date')->orderBy('id')
            ->get(['id','material_id','lot_no','type','base_unit','remain_qty','stocked_date','produced_on','expires_on','source_id']);
        $entryKey=strtoupper((string)Str::ulid());
        $today=now()->toDateString();
        $selectedOrder=$r->integer('order_id')?:null;
        return view('biscuit.production.form',compact('products','materials','orders','lots','entryKey','today','selectedOrder'));
    }

    public function store(Request $r)
    {
        [$batch,$duplicate]=$this->service->save($r);
        return redirect()->route('biscuit.production.show',$batch->id)->with('success',$duplicate?'此表单已经确认，未重复扣减或入库。':'生产登记完成，实际用料、来源照片及库存流水已保存。');
    }

    public function show(int $id)
    {
        $batch=ProductionBatch::with(['inputs.inbound','inputs.stock','stock','baking','inspections','energy','equipment'])->findOrFail($id);
        $groups=collect($batch->process_data['groups']??[])->groupBy('kind');
        $sources=$batch->inputs->groupBy('weigh_key');
        $reason=$this->service->reverseReason($batch,$batch->stock);
        $bakingOptions=BakingRecord::whereNull('production_id')->whereBetween('record_date',[$batch->started_on,$batch->baked_on])->orderByDesc('record_date')->orderByDesc('id')->limit(100)->get();
        $qualityOptions=QualityInspection::whereNull('production_id')->where('inspection_date','>=',$batch->started_on)->where(fn($q)=>$q->whereNull('stock_id')->orWhere('stock_id',$batch->stock?->id))->orderByDesc('inspection_date')->orderByDesc('id')->limit(100)->get();
        $energyOptions=EnergyRecord::whereNull('production_id')->whereBetween('record_date',[$batch->started_on,$batch->packed_on])->orderByDesc('record_date')->orderByDesc('id')->limit(100)->get();
        $equipmentOptions=EquipmentRecord::whereNull('production_id')->whereBetween('record_date',[$batch->started_on,$batch->packed_on])->orderByDesc('record_date')->orderByDesc('id')->limit(100)->get();
        $shipmentRows=ShipmentItem::with('shipment')->where('production_id',$batch->id)->orderByDesc('id')->get();
        return view('biscuit.production.show',compact('batch','groups','sources','reason','bakingOptions','qualityOptions','energyOptions','equipmentOptions','shipmentRows'));
    }

    public function photo(int $id,string $group,int $index)
    {
        $batch=ProductionBatch::findOrFail($id);
        $path=$batch->photo_groups[$group]['paths'][$index]??null;
        abort_unless(is_string($path)&&preg_match('#^biscuit/production/photos/[A-Za-z0-9_-]+\.(jpg|jpeg|png|webp)$#iD',$path)&&Storage::disk('local')->exists($path),404);
        return Storage::disk('local')->response($path,null,['Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff']);
    }

    public function reverse(Request $r,int $id)
    {
        $v=$r->validate(['reason'=>'required|string|max:500','record_error'=>'required|in:1'],
            ['reason.required'=>'请填写实际冲销原因。','record_error.required'=>'只可冲销误录、实际库存未发生该生产变化的单据，请确认。','record_error.in'=>'确认项不合法。']);
        $batch=$this->service->reverse($id,$v['reason'],(string)$r->user('web')->getAuthIdentifier());
        return redirect()->route('biscuit.production.show',$batch->id)->with('success','误录生产单已冲销，原记录、照片和流水继续保留。');
    }

    public function linkLedger(Request $r,int $id)
    {
        $v=$r->validate(['kind'=>'required|in:baking,quality,energy,equipment','record_id'=>'required|integer|min:1','confirmed'=>'required|in:1'],
            ['required'=>':attribute不能为空。','in'=>':attribute请选择有效值。','integer'=>'请从实际台账中选择记录。'],
            ['kind'=>'台账类型','record_id'=>'实际台账','confirmed'=>'实际批次对应确认']);
        $this->service->linkLedger($id,$v['kind'],(int)$v['record_id']);
        return redirect()->route('biscuit.production.show',$id)->with('success','已关联实际台账，不产生库存变动。');
    }
}
