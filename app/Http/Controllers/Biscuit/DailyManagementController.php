<?php

namespace App\Http\Controllers\Biscuit;

use App\Http\Controllers\Controller;
use App\Http\Requests\Biscuit\DailyManagementRequest;
use App\Models\Biscuit\DailyManagementRecord as Record;
use App\Models\Biscuit\Material;
use App\Services\Biscuit\DailyManagementService;
use App\Services\Biscuit\DocumentNumber;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class DailyManagementController extends Controller
{
    public function __construct(private DailyManagementService $service) {}

    public function index(Request $request)
    {
        $type=$this->type($request);
        $filters=$request->validate(['from'=>['nullable','date_format:Y-m-d'],'to'=>['nullable','date_format:Y-m-d'],'q'=>['nullable','string','max:100']]);
        if (!empty($filters['from'])&&!empty($filters['to'])&&$filters['to']<$filters['from'])
            throw ValidationException::withMessages(['to'=>'结束日期不能早于开始日期。']);
        $q=Record::where('record_type',$type);
        if (!empty($filters['from'])) $q->where('record_date','>=',$filters['from']);
        if (!empty($filters['to'])) $q->where('record_date','<=',$filters['to']);
        if (!empty($filters['q'])) {
            $q->where(function($b)use($filters,$type) {
                $like='%'.$filters['q'].'%';
                $b->where('record_no','like',$like)->orWhere('remark','like',$like);
                foreach(Record::TYPE_FIELDS[$type] as $field) $b->orWhere($field,'like',$like);
            });
        }
        return view('biscuit.daily.index',$this->context($type)+['records'=>$q->orderByDesc('record_date')->orderByDesc('id')->paginate(20)->withQueryString()]);
    }

    public function create(Request $request)
    {
        $type=$this->type($request);
        $materials=$type===2?Material::where('type',Material::FOOD)->orderBy('name')->get(['id','name','status']):collect();
        return view('biscuit.daily.form',$this->context($type)+['number'=>DocumentNumber::make('DM'),'materials'=>$materials]);
    }

    public function store(DailyManagementRequest $request)
    {
        [$record,$created]=$this->service->create($request->validated(),$this->operator($request));
        return redirect()->route('biscuit.daily.show',$record->id)->with('biscuit_message',$created?'日常台账保存成功。':'该编号已保存，未重复登记。');
    }

    public function show(int $id)
    {
        $record=Record::findOrFail($id);
        return view('biscuit.daily.show',$this->context($record->record_type)+['record'=>$record]);
    }

    public function voidRecord(Request $request,int $id)
    {
        $v=$request->validate(['reason'=>['required','string','max:500']],[],['reason'=>'作废原因']);
        $this->service->voidRecord($id,$v['reason'],$this->operator($request));
        return redirect()->route('biscuit.daily.show',$id)->with('biscuit_message','记录已作废，原文保留。');
    }

    private function type(Request $request): int
    {
        $type=(int)$request->query('type',1);
        abort_unless(isset(Record::TYPES[$type]),404);
        return $type;
    }

    private function context(int $type): array
    {
        $columns=match($type) {
            1=>['purchase_record'=>'进货记录','production_record'=>'生产记录']+Record::STAGES+['finished_record'=>'成品'],
            2=>['weighing_record'=>'配料称重','loss_record'=>'损耗'],
            3=>['batch_reference'=>'生产批次','finished_record'=>'成品'],
            4=>['finished_inbound_record'=>'成品入库','inventory_record'=>'库存'],
        };
        return ['page'=>'daily','title'=>'日常管理记录','type'=>$type,'types'=>Record::TYPES,'columns'=>$columns,'stages'=>Record::STAGES];
    }
    private function operator(Request $request): ?int { return $request->user()?(int)$request->user()->getAuthIdentifier():null; }
}
