<?php

namespace App\Http\Controllers\Biscuit;

use App\Http\Controllers\Controller;
use App\Services\Biscuit\{LedgerCatalog,LedgerService};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class LedgerController extends Controller
{
    public function __construct(private LedgerService $service) {}

    private function context(Request $request): array
    {
        $key=(string)$request->route('ledger');
        $config=LedgerCatalog::get($key);
        return ['key'=>$key,'config'=>$config,'title'=>$config['title'],'labels'=>LedgerCatalog::labels($config)];
    }

    public function index(Request $request)
    {
        $ctx=$this->context($request);
        $config=$ctx['config']; $key=$ctx['key']; $model=$config['model'];
        $filterValidator=\Illuminate\Support\Facades\Validator::make($request->query(),['q'=>'nullable|string|max:100','from'=>'nullable|date_format:Y-m-d',
            'to'=>'nullable|date_format:Y-m-d'.($request->filled('from')?'|after_or_equal:from':''),'filter'=>'nullable|string|max:10'],
            ['date_format'=>'日期格式错误。','after_or_equal'=>'结束日期不得早于开始日期。','max'=>'查询内容太长。','string'=>'查询格式错误。']);
        if ($filterValidator->fails()) return redirect()->route('biscuit.ledger.'.$key.'.index')->withErrors($filterValidator);
        $filters=$filterValidator->validated();
        // End-only search is valid; validate ordering only when both endpoints provided.
        $query=$model::query();
        if (!empty($filters['q'])) $query->where(function ($sub) use ($config,$filters) {
            foreach ($config['search'] as $column) $sub->orWhere($column,'like','%'.$filters['q'].'%');
        });
        if (!empty($filters['from'])) $query->where($config['end']??$config['date'],'>=',$filters['from']);
        if (!empty($filters['to'])) $query->where($config['date'],'<=',$filters['to']);
        $options=isset($config['filter'])?LedgerCatalog::options($config,$config['filter']):[];
        $value=$filters['filter']??'';
        if ($value!=='' && array_key_exists($value,$options)) $query->where($config['filter'],$value);
        $summary=[];
        if ($key==='labor') {
            foreach ((clone $query)->selectRaw('record_kind, SUM(person_days) as days, SUM(cost_amount) as cost, COUNT(*) as rows_count')->groupBy('record_kind')->get() as $r)
                $summary[]=['label'=>$options[$r->record_kind]??'未知类型','value'=>'工数 '.\App\Support\Biscuit\NumberDisplay::decimal($r->days,'未记录').' 人日 / 费用 '.\App\Support\Biscuit\NumberDisplay::decimal($r->cost,'未记录').' 元','count'=>$r->rows_count];
        }
        if ($key==='invoice') {
            foreach ((clone $query)->where('status',1)->selectRaw('business_type, SUM(amount) as total, COUNT(*) as rows_count')->groupBy('business_type')->get() as $r)
                $summary[]=['label'=>$options[$r->business_type]??'未知类型','value'=>\App\Support\Biscuit\NumberDisplay::decimal($r->total).' 元','count'=>$r->rows_count];
        }
        $records=$query->orderByDesc($config['date'])->orderByDesc('id')->paginate(15)->withQueryString();
        return view('biscuit.ledger.index',$ctx+compact('records','filters','summary','options'));
    }

    public function create(Request $request)
    {
        return view('biscuit.ledger.form',$this->context($request)+['record'=>null,'entryKey'=>(string)Str::ulid()]);
    }

    public function show(Request $request)
    {
        $ctx=$this->context($request); $model=$ctx['config']['model'];
        return view('biscuit.ledger.show',$ctx+['record'=>$model::findOrFail((int)$request->route('id'))]);
    }

    public function edit(Request $request)
    {
        $ctx=$this->context($request); $model=$ctx['config']['model'];
        return view('biscuit.ledger.form',$ctx+['record'=>$model::findOrFail((int)$request->route('id')),'entryKey'=>null]);
    }

    public function store(Request $request)
    {
        $ctx=$this->context($request);
        [$record,$duplicate]=$this->service->save($ctx['key'],$ctx['config'],$request);
        if ($ctx['key']==='energy') {
            $message=$duplicate?'此表单已提交，无需重复录入。':'登记成功，所有读数项已保存。';
            return redirect()->route('biscuit.ledger.energy.index',['from'=>$record->record_date,'to'=>$record->record_date])->with('success',$message);
        }
        return redirect()->route('biscuit.ledger.'.$ctx['key'].'.show',$record->id)->with('success',$duplicate?'此表单已提交，无需重复录入。':'登记成功。');
    }

    public function update(Request $request)
    {
        $ctx=$this->context($request);
        [$record]=$this->service->save($ctx['key'],$ctx['config'],$request,(int)$request->route('id'));
        return redirect()->route('biscuit.ledger.'.$ctx['key'].'.show',$record->id)->with('success','修改成功。');
    }

    public function attachment(Request $request)
    {
        $ctx=$this->context($request); $key=$ctx['key'];
        abort_unless(in_array($key,['quality','invoice'],true),404);
        $model=$ctx['config']['model'];
        $path=$model::findOrFail((int)$request->route('id'))->attachment_path;
        abort_unless(is_string($path) && preg_match('~^biscuit/ledger/'.$key.'/[A-Za-z0-9]+\.(pdf|jpg|jpeg|png|webp)$~i',$path),404);
        abort_unless(Storage::disk('local')->exists($path),404);
        return Storage::disk('local')->response($path,null,['X-Content-Type-Options'=>'nosniff','Cache-Control'=>'private, no-store']);
    }
}
