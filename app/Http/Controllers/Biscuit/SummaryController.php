<?php
namespace App\Http\Controllers\Biscuit;

use App\Http\Controllers\Controller;
use App\Services\Biscuit\{FoundationService,SummaryService};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Validator};

final class SummaryController extends Controller
{
    public function __construct(private SummaryService $service) {}

    public function dashboard()
    {
        $today=now()->toDateString();
        $stats=DB::transaction(fn()=>$this->service->dashboard($today));
        $counts=[];
        foreach(FoundationService::MODELS as $kind=>$model) {
            $counts[$kind]=['total'=>$model::count(),'enabled'=>$model::where('status',1)->count()];
        }
        return view('biscuit.foundation.dashboard',compact('today','stats','counts'));
    }

    public function index(Request $request)
    {
        $today=now()->toDateString();
        $input=$request->query();
        $input['from']=$input['from']??now()->startOfMonth()->toDateString();
        $input['to']=$input['to']??$today;
        $validator=Validator::make($input,[
            'from'=>'required|date_format:Y-m-d',
            'to'=>'required|date_format:Y-m-d|after_or_equal:from',
            'sku'=>'nullable|string|max:50','recipe'=>'nullable|string|max:60','batch'=>'nullable|string|max:100',
        ],['required'=>'请选择开始与结束日期。','date_format'=>'日期格式不正确。','after_or_equal'=>'结束日期不能早于开始日期。','max'=>'筛选内容过长。','string'=>'筛选值无效。']);
        if($validator->fails()) return redirect()->route('biscuit.summary.index')->withErrors($validator);
        $filters=$validator->validated();
        foreach(['sku','recipe','batch'] as $key) $filters[$key]=trim($filters[$key]??'');
        $report=DB::transaction(fn()=>$this->service->report($filters,$today));
        // Historical suggestions, not a restrictive catalog filter; manually enter any full code.
        $skuOptions=DB::table('production_batch')->where('snapshot_version',1)->distinct()->orderBy('sku_code')->limit(200)->pluck('sku_code');
        $recipeOptions=DB::table('production_batch')->where('snapshot_version',1)->distinct()->orderBy('recipe_code')->limit(200)->pluck('recipe_code');
        return view('biscuit.summary.index',compact('today','filters','report','skuOptions','recipeOptions'));
    }
}
