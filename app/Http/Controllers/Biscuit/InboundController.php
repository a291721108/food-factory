<?php
namespace App\Http\Controllers\Biscuit;

use App\Http\Controllers\Controller;
use App\Models\Biscuit\{Material,MaterialInbound,SalesOrder,StockBatch};
use App\Services\Biscuit\InboundService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Storage,Validator};
use Illuminate\Support\Str;

class InboundController extends Controller
{
    public function __construct(private InboundService $service) {}

    public function index(Request $r)
    {
        $validator=Validator::make($r->query(),['q'=>'nullable|string|max:100','from'=>'nullable|date_format:Y-m-d','to'=>'nullable|date_format:Y-m-d'.($r->filled('from')?'|after_or_equal:from':''),'source'=>'nullable|in:1,2,3'],
            ['date_format'=>'日期格式错误。','after_or_equal'=>'结束日期不得早于开始日期。','max'=>'查询值过长。','in'=>'筛选项无效。']);
        if ($validator->fails()) return redirect()->route('biscuit.inbound.index')->withErrors($validator);
        $filters=$validator->validated();
        $query=MaterialInbound::query();
        // Match whole receipts rather than dropping unmatched lines from the grouped receipt.
        $matched=MaterialInbound::query()->select('receipt_no');
        if (!empty($filters['q'])) $matched->where(function($q)use($filters){
            $term='%'.$filters['q'].'%';
            foreach (['receipt_no','inbound_no','material_code','material_name','supplier_name','manufacturer_name','supplier_batch_no'] as $col) $q->orWhere($col,'like',$term);
            // Legacy rows without a historical name can also be found by current catalog name.
            $q->orWhere(fn($missing)=>$missing->where(fn($blank)=>$blank->whereNull('material_name')->orWhere('material_name',''))
                ->whereHas('material',fn($mat)=>$mat->where('name','like',$term)));
        });
        if (!empty($filters['from'])) $matched->where('inbound_date','>=',$filters['from']);
        if (!empty($filters['to'])) $matched->where('inbound_date','<=',$filters['to']);
        if (isset($filters['source'])) $matched->where('source_type',$filters['source']);
        $groups=$query->whereIn('receipt_no',$matched)->selectRaw('receipt_no, MIN(id) AS first_id, MAX(inbound_date) AS arrival, COUNT(*) AS line_count, MAX(source_type) AS source_kind, MAX(order_id) AS linked_order, CASE WHEN COUNT(receipt_total_cost)=1 THEN MAX(receipt_total_cost) ELSE NULL END AS receipt_cost, MIN(status) AS min_status, MAX(status) AS max_status')
            ->groupBy('receipt_no')->orderByDesc('arrival')->orderByDesc('first_id')->paginate(15)->withQueryString();
        // Read all detail lines for the receipts on this page in one batch.
        // Do not use the search-matched lines alone or split receipt pagination.
        $materialNames=MaterialInbound::query()
            ->whereIn('receipt_no',$groups->getCollection()->pluck('receipt_no'))
            ->with('material:id,name')
            ->orderBy('id')
            ->get(['id','receipt_no','material_id','material_name'])
            ->groupBy('receipt_no')
            ->map(function($lines) {
                return $lines->map(function($line) {
                    $name=trim((string)$line->material_name);
                    if ($name!=='') return $name;
                    $current=trim((string)($line->material?->name??''));
                    return $current!==''?$current.'（当前档案）':('物料 #'.$line->material_id.'（名称未记录）');
                })->unique()->values()->implode('、');
            });
        return view('biscuit.inbound.index',compact('groups','filters','materialNames'));
    }

    public function create()
    {
        $materials=[];
        foreach (Material::where('status',1)->orderBy('type')->orderBy('name')->get() as $m) {
            if (!in_array($m->type,[1,2],true)||$m->base_unit!==($m->type===1?'g':'pcs')) continue;
            $materials[(string)$m->id]=['id'=>(string)$m->id,'code'=>$m->code,'name'=>$m->name,'type'=>$m->type,'base_unit'=>$m->base_unit];
        }
        $orders=SalesOrder::where('snapshot_version',1)->whereIn('status',[1,2])->orderByDesc('id')->get(['id','order_no','customer_name']);
        $entryKey=strtoupper((string)Str::ulid());
        return view('biscuit.inbound.form',compact('materials','orders','entryKey'));
    }

    public function store(Request $r)
    {
        [$row,$duplicate]=$this->service->save($r);
        return redirect()->route('biscuit.inbound.show',$row->id)->with('success',$duplicate?'该到货单已保存，未重复增加库存。':'到货确认成功，各明细库存及流水已保存。');
    }

    public function show(int $id)
    {
        $target=MaterialInbound::findOrFail($id);
        $rows=MaterialInbound::where('receipt_no',$target->receipt_no)->with('stocks')->orderBy('id')->get();
        $first=$rows->first();
        $amounts=$rows->filter(fn($row)=>$row->receipt_total_cost!==null);
        $receiptCost=$amounts->count()===1?$amounts->first()->receipt_total_cost:null;
        $stocks=StockBatch::where('source_type',1)->whereIn('source_id',$rows->modelKeys())->get();
        $lockReason=$this->service->reverseReason($rows,$stocks);
        return view('biscuit.inbound.show',compact('first','rows','lockReason','receiptCost'));
    }

    public function reverse(Request $r,int $id)
    {
        $v=$r->validate(['reason'=>'required|string|max:500'],['reason.required'=>'请输入冲销原因。','reason.max'=>'冲销原因最多500字。']);
        $row=$this->service->reverse($id,$v,(string)$r->user('web')->getAuthIdentifier());
        return redirect()->route('biscuit.inbound.show',$row->id)->with('success','该到货单已冲销，保留记录及流水。');
    }

    public function photo(int $id,int $index)
    {
        $paths=MaterialInbound::findOrFail($id)->photo_paths;
        return $this->file(is_array($paths)?($paths[$index]??null):null,'photos');
    }
    public function report(int $id)
    {
        return $this->file(MaterialInbound::findOrFail($id)->report_path,'reports');
    }
    private function file($path,string $folder)
    {
        $ext=$folder==='photos'?'(?:jpg|jpeg|png|webp)':'(?:pdf|jpg|jpeg|png|webp)';
        abort_unless(is_string($path)&&preg_match('#^biscuit/inbound/'.$folder.'/[A-Za-z0-9_-]+\.' . $ext . '$#iD',$path)&&Storage::disk('local')->exists($path),404);
        return Storage::disk('local')->response($path,null,['Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff']);
    }
}
