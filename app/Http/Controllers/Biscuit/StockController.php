<?php
namespace App\Http\Controllers\Biscuit;

use App\Http\Controllers\Controller;
use App\Models\Biscuit\{StockBatch,StockLog};
use App\Services\Biscuit\StockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class StockController extends Controller
{
    public function __construct(private StockService $service) {}

    public function index(Request $r)
    {
        $v=Validator::make($r->query(),['q'=>'nullable|string|max:100','type'=>'nullable|in:1,3,4','available'=>'nullable|in:1','material_id'=>'nullable|integer|min:1','product_id'=>'nullable|integer|min:1'],
            ['in'=>'筛选项无效。','max'=>'搜索内容过长。','integer'=>'物料编号错误。']);
        if ($v->fails()) return redirect()->route('biscuit.stock.index')->withErrors($v);
        $filters=$v->validated();$today=now()->toDateString();
        $q=StockBatch::query()->whereIn('type',[1,3,4]);
        if (isset($filters['type'])) $q->where('type',$filters['type']);
        if (isset($filters['material_id'])) $q->where('material_id',$filters['material_id']);
        if (isset($filters['product_id'])) $q->where('product_id',$filters['product_id']);
        if (!empty($filters['q'])) $q->where(function($sub)use($filters){
            $term='%'.$filters['q'].'%';
            $sub->where('lot_no','like',$term)->orWhere('item_name','like',$term)->orWhere('item_code','like',$term);
        });
        $summary=(clone $q)->where('status',1)->selectRaw('type,material_id,product_id,base_unit,snapshot_version,MAX(item_name) AS display_name,MAX(item_code) AS display_code,SUM(remain_qty) AS physical_qty,COUNT(*) AS batches')
            ->groupBy('type','material_id','product_id','base_unit','snapshot_version')->orderBy('type')->orderBy('material_id')->paginate(15,['*'],'summary_page')->withQueryString();
        $usable=StockService::usableQuery(clone $q,$today)->selectRaw('type,material_id,product_id,base_unit,SUM(remain_qty) AS usable_qty')
            ->groupBy('type','material_id','product_id','base_unit')->get()->keyBy(fn($s)=>$s->type.':'.($s->material_id??$s->product_id).':'.$s->base_unit);
        if (!empty($filters['available'])) StockService::usableQuery($q,$today);
        $batches=$q->orderByRaw('CASE WHEN expires_on IS NULL THEN 1 ELSE 0 END')->orderBy('expires_on')->orderBy('stocked_date')->orderBy('id')->paginate(20)->withQueryString();
        return view('biscuit.stock.index',compact('summary','usable','batches','filters','today'));
    }

    public function show(int $id)
    {
        $batch=StockBatch::findOrFail($id);
        if ($batch->source_type===1) $batch->load('inbound');
        if ($batch->source_type===2&&$batch->type===3) $batch->load('production');
        $logs=$batch->logs()->with('stock')->orderByDesc('id')->paginate(20)->withQueryString();
        $reconciled=$this->service->reconcile($batch);
        $canAdjust=$batch->snapshot_version===1&&$batch->status===1&&$batch->source_type===1&&in_array($batch->type,[1,4],true)&&$reconciled===true;
        $canQuality=$canAdjust||($batch->snapshot_version===1&&$batch->status===1&&$batch->source_type===2&&$batch->type===3&&$reconciled===true);
        $adjustKey=strtoupper((string)Str::ulid());$qualityKey=strtoupper((string)Str::ulid());$today=now()->toDateString();
        return view('biscuit.stock.show',compact('batch','logs','reconciled','canAdjust','canQuality','adjustKey','qualityKey','today'));
    }

    public function logs(Request $r)
    {
        $v=Validator::make($r->query(),['q'=>'nullable|string|max:100','from'=>'nullable|date_format:Y-m-d','to'=>'nullable|date_format:Y-m-d'.($r->filled('from')?'|after_or_equal:from':''),'biz'=>'nullable|in:INBOUND,ADJUST,QUALITY,REVERSE,INPUT,OUTPUT,SHIPMENT,SHIPMENT_RESTORE,PROD_RESTORE,PROD_VOID','stock_id'=>'nullable|integer|min:1'],
            ['date_format'=>'日期格式错误。','after_or_equal'=>'结束日期不得早于开始日期。','max'=>'关键词过长。','in'=>'业务类型无效。','integer'=>'库存编号不正确。']);
        if ($v->fails()) return redirect()->route('biscuit.stock.logs')->withErrors($v);
        $filters=$v->validated();$q=StockLog::with('stock');
        if (!empty($filters['q'])) $q->where(function($sub)use($filters){
            $term='%'.$filters['q'].'%';$sub->where('op_key','like',$term)->orWhereHas('stock',fn($s)=>$s->where(fn($t)=>$t->where('lot_no','like',$term)->orWhere('item_name','like',$term)));
        });
        if (!empty($filters['from'])) $q->where('business_date','>=',$filters['from']);
        if (!empty($filters['to'])) $q->where('business_date','<=',$filters['to']);
        if (!empty($filters['biz'])) $q->where('biz_type',$filters['biz']);
        if (!empty($filters['stock_id'])) $q->where('stock_id',$filters['stock_id']);
        $logs=$q->orderByDesc('business_date')->orderByDesc('id')->paginate(20)->withQueryString();
        return view('biscuit.stock.logs',compact('logs','filters'));
    }

    public function adjust(Request $r,int $id)
    {
        $v=$r->validate(['entry_key'=>['required','regex:/^[0-9A-HJKMNP-TV-Z]{26}$/D'],'direction'=>'required|in:add,subtract',
            'quantity'=>['required','regex:/^\d{1,15}(?:\.\d{1,3})?$/D'],'business_date'=>'required|date_format:Y-m-d|before_or_equal:'.now()->toDateString(),
            'same_source'=>'nullable|in:1','reason'=>'required|string|max:500'],
            ['required'=>':attribute不能为空。','regex'=>':attribute格式不正确。','in'=>'请选择有效的调整选项。','before_or_equal'=>'实际业务日期不能晚于今天。','max'=>'原因最多500字。'],
            ['entry_key'=>'提交标识','direction'=>'调整方向','quantity'=>'调整数量','business_date'=>'实际日期','reason'=>'调整原因']);
        $this->service->adjust($id,$v,(string)$r->user('web')->getAuthIdentifier());
        return redirect()->route('biscuit.stock.show',$id)->with('success','库存更正已登记，原始来源不变。');
    }

    public function quality(Request $r,int $id)
    {
        $v=$r->validate(['entry_key'=>['required','regex:/^[0-9A-HJKMNP-TV-Z]{26}$/D'],'quality_status'=>'required|in:0,1,2','reason'=>'required|string|max:500'],
            ['required'=>':attribute不能为空。','in'=>'质量状态无效。','regex'=>'提交标识无效，请刷新。','max'=>'说明最多500字。'],
            ['entry_key'=>'提交标识','quality_status'=>'质量状态','reason'=>'核验说明']);
        $this->service->quality($id,$v,(string)$r->user('web')->getAuthIdentifier());
        return redirect()->route('biscuit.stock.show',$id)->with('success','质量状态已更新并记录零数量变动流水。');
    }
}
