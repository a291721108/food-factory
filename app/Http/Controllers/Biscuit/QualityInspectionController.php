<?php

namespace App\Http\Controllers\Biscuit;

use App\Http\Controllers\Controller;
use App\Http\Requests\Biscuit\QualityInspectionRequest;
use App\Models\Biscuit\QualityInspection;
use App\Models\Biscuit\StockBatch;
use App\Services\Biscuit\DocumentNumber;
use App\Services\Biscuit\QualityInspectionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class QualityInspectionController extends Controller
{
    public function __construct(private QualityInspectionService $service) {}

    public function index(Request $request)
    {
        $filters=$request->validate(['from'=>['nullable','date_format:Y-m-d'],'to'=>['nullable','date_format:Y-m-d'],
            'q'=>['nullable','string','max:120'],'result'=>['nullable','in:0,1,2']]);
        if(!empty($filters['from'])&&!empty($filters['to'])&&$filters['to']<$filters['from'])
            throw ValidationException::withMessages(['to'=>'结束日期不能早于开始日期。']);
        $q=QualityInspection::query();
        if(!empty($filters['from'])) $q->where('inspection_date','>=',$filters['from']);
        if(!empty($filters['to'])) $q->where('inspection_date','<=',$filters['to']);
        if(isset($filters['result'])) $q->where('result',(int)$filters['result']);
        if(!empty($filters['q'])) {
            $like='%'.$filters['q'].'%';
            $q->where(fn($b)=>$b->where('inspection_no','like',$like)->orWhere('report_no','like',$like)->orWhere('batch_reference','like',$like));
        }
        return view('biscuit.quality.index',[
            'page'=>'quality','title'=>'质检抽查记录','results'=>QualityInspection::RESULTS,
            'records'=>$q->orderByDesc('inspection_date')->orderByDesc('id')->paginate(20)->withQueryString(),
        ]);
    }

    public function create()
    {
        $batches=Schema::hasTable('production_batch')?DB::table('production_batch')->where('status',1)->whereIn('stage',[1,2])->orderByDesc('id')->get(['id','batch_no','production_date']):collect();
        $stocks=StockBatch::whereIn('type',[StockBatch::SEMI_FINISHED,StockBatch::FINISHED])->where('status',StockBatch::VALID)->orderByDesc('id')->get(['id','lot_no']);
        return view('biscuit.quality.form',[
            'page'=>'quality','title'=>'新增质检抽查','number'=>DocumentNumber::make('QC'),
            'results'=>QualityInspection::RESULTS,'bases'=>QualityInspection::WEIGHT_BASES,'batches'=>$batches,'stocks'=>$stocks,
        ]);
    }

    public function store(QualityInspectionRequest $request)
    {
        [$record,$created]=$this->service->create($request->validated(),$this->operator($request));
        return redirect()->route('biscuit.quality.show',$record->id)->with('biscuit_message',$created?'质检抽查记录保存成功。':'该抽查编号已保存，未重复登记。');
    }

    public function show(int $id)
    {
        $record=QualityInspection::with('stock')->findOrFail($id);
        $batch=$record->production_id && Schema::hasTable('production_batch')?DB::table('production_batch')->where('id',$record->production_id)->value('batch_no'):null;
        return view('biscuit.quality.show',[
            'page'=>'quality','title'=>'质检抽查详情','record'=>$record,'batch'=>$batch,
            'results'=>QualityInspection::RESULTS,'bases'=>QualityInspection::WEIGHT_BASES,
        ]);
    }

    public function voidRecord(Request $request,int $id)
    {
        $v=$request->validate(['reason'=>['required','string','max:500']],[],['reason'=>'作废原因']);
        $this->service->voidRecord($id,$v['reason'],$this->operator($request));
        return redirect()->route('biscuit.quality.show',$id)->with('biscuit_message','质检记录已作废，原始数据保留。');
    }

    private function operator(Request $request): ?int { return $request->user()?(int)$request->user()->getAuthIdentifier():null; }
}
