<?php
namespace App\Http\Controllers\Biscuit;

use App\Http\Controllers\Controller;
use App\Services\Biscuit\FoundationService;
use App\Models\Biscuit\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class FoundationController extends Controller
{
    public function __construct(private FoundationService $service) {}

    private function kind(Request $request): string
    {
        $kind=(string)$request->route('kind');
        abort_unless(isset(FoundationService::MODELS[$kind]),404);
        return $kind;
    }
    private function row(Request $request)
    {
        $model=FoundationService::model($this->kind($request));
        return $model::findOrFail((int)$request->route('id'));
    }
    public function dashboard()
    {
        $counts=[];
        foreach (FoundationService::MODELS as $kind=>$model) {
            $counts[$kind]=['total'=>$model::count(),'enabled'=>$model::where('status',1)->count()];
        }
        return view('biscuit.foundation.dashboard',compact('counts'));
    }
    public function index(Request $request)
    {
        $kind=$this->kind($request);
        $model=FoundationService::model($kind);
        $q=is_string($request->query('q'))?trim(mb_substr($request->query('q'),0,100)):'';
        $status=$request->query('status');
        $type=$request->query('type');
        $query=$model::query();
        if ($q!=='') {
            $query->where(function ($sub) use ($q,$kind) {
                $sub->where('name','like','%'.$q.'%')->orWhere($kind==='product'?'sku_code':'code','like','%'.$q.'%');
                if ($kind==='customer') $sub->orWhere('contact','like','%'.$q.'%')->orWhere('phone','like','%'.$q.'%');
                if ($kind==='material') $sub->orWhere('spec','like','%'.$q.'%')->orWhere('category_name','like','%'.$q.'%');
                if ($kind==='product') $sub->orWhere('flavor','like','%'.$q.'%')->orWhere('recipe_code','like','%'.$q.'%');
            });
        }
        if (in_array($status,['0','1'],true)) $query->where('status',(int)$status);
        if ($kind==='material' && in_array($type,['1','2'],true)) $query->where('type',(int)$type);
        $records=$query->orderByDesc('id')->paginate(15)->withQueryString();
        $title=FoundationService::LABELS[$kind];
        return view('biscuit.foundation.index',compact('kind','records','q','status','type','title'));
    }
    public function create(Request $request)
    {
        $kind=$this->kind($request);
        $model=FoundationService::model($kind);
        $record=new $model;
        $generatedCode=['customer'=>'CUS','material'=>'MAT','product'=>'SKU'][$kind].'-'.strtoupper((string)Str::ulid());
        return view('biscuit.foundation.form',['kind'=>$kind,'record'=>$record,'title'=>FoundationService::LABELS[$kind],'generatedCode'=>$generatedCode]);
    }
    public function store(Request $request)
    {
        $kind=$this->kind($request);
        $record=$this->service->save($kind,$request);
        return redirect()->route('biscuit.'.$kind.'.show',$record->id)->with('success','新增成功，数据已保存。');
    }
    public function edit(Request $request)
    {
        $kind=$this->kind($request);
        $record=$this->row($request);
        if ($kind==='product' && FoundationService::legacyProduct($record)) {
            return redirect()->route('biscuit.product.show',$record->id)->with('warning','此旧版商品不是有效的按块规格，请保留历史并新增正确SKU。');
        }
        return view('biscuit.foundation.form',['kind'=>$kind,'record'=>$record,'title'=>FoundationService::LABELS[$kind]]);
    }
    public function update(Request $request)
    {
        $kind=$this->kind($request);
        $record=$this->service->save($kind,$request,(int)$request->route('id'));
        return redirect()->route('biscuit.'.$kind.'.show',$record->id)->with('success','修改成功，数据已保存。');
    }
    public function show(Request $request)
    {
        $kind=$this->kind($request);
        return view('biscuit.foundation.show',['kind'=>$kind,'record'=>$this->row($request),'title'=>FoundationService::LABELS[$kind]]);
    }
    public function status(Request $request)
    {
        $kind=$this->kind($request);
        $v=$request->validate(['status'=>'required|integer|in:0,1'],['status.in'=>'请选择有效状态。','status.required'=>'请选择状态。']);
        $this->service->setStatus($kind,(int)$request->route('id'),(int)$v['status'],(string)$request->user('web')->getAuthIdentifier());
        return back()->with('success',(int)$v['status']===1?'已启用。':'已停用，历史数据保留。');
    }
    public function image(int $id)
    {
        $p=Product::findOrFail($id);
        $path=$p->image_path;
        abort_unless(is_string($path) && preg_match('#^biscuit/products/[A-Za-z0-9_-]+\.(?:jpe?g|png|webp)$#iD',$path) && Storage::disk('local')->exists($path),404);
        return Storage::disk('local')->response($path,null,['Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff']);
    }
}
