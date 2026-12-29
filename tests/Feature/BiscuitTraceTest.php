<?php
namespace Tests\Feature;

use App\Models\User;
use App\Models\Biscuit\{Customer,Material,Product,SalesOrder,StockBatch,StockLog,ProductionBatch,QualityInspection,ProductUnit,TraceEvent,MaterialInbound,Shipment};
use App\Services\Biscuit\{StockService,TraceSources};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{Hash,Storage};
use Illuminate\Support\Str;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class BiscuitTraceTest extends TestCase
{
    use RefreshDatabase;
    protected function beforeRefreshingDatabase()
    {
        $driver=config('database.default');$db=config("database.connections.$driver.database");
        if (!app()->environment('testing')||!(($driver==='sqlite'&&$db===':memory:')||($driver==='mysql'&&$db==='biscuit_test')))
            throw new \RuntimeException('Only isolated biscuit_test or SQLite :memory:; never refresh a business database.');
    }

    private function token(): string {return strtoupper((string)Str::ulid());}
    private function fixtures(): array
    {
        $u=new User;
        $u->forceFill(['name'=>'测试人员','email'=>Str::random(16).'@example.test','password'=>Hash::make('Test-Only-Password')])->save();
        $this->actingAs($u,'web');
        $customer=Customer::create(['code'=>'CUS-PROD','name'=>'测试客户','status'=>1]);
        $product=Product::create(['sku_code'=>'SKU-PROD','name'=>'测试压缩饼干','recipe_code'=>'R001','flavor'=>'绿茶','pack_name'=>'100g/块;6块/盒;60块/箱','piece_unit'=>'块','piece_weight_g'=>'100.000','pieces_per_box'=>6,'pieces_per_carton'=>60,'sale_unit'=>'块','sale_unit_pieces'=>1,'sale_unit_weight_g'=>'100.000','unit_price'=>'5.0000','shelf_life_months'=>36,'status'=>1]);
        $food=Material::create(['code'=>'MAT-FLOUR','name'=>'测试面粉','type'=>1,'base_unit'=>'g','status'=>1]);
        $sugar=Material::create(['code'=>'MAT-SUGAR','name'=>'测试白糖','type'=>1,'base_unit'=>'g','status'=>1]);
        $pack=Material::create(['code'=>'MAT-PACK','name'=>'测试包装袋','type'=>2,'base_unit'=>'pcs','status'=>1]);
        $d=now()->toDateString();
        $this->post('/biscuit/order',['entry_key'=>$this->token(),'customer_id'=>$customer->id,'ordered_date'=>$d,'items'=>[['product_id'=>$product->id,'sale_unit'=>'块','quantity'=>'600','unit_price'=>'5']]])->assertSessionHasNoErrors();
        $order=SalesOrder::firstOrFail();
        $base=['manufactured_on'=>now()->subDays(5)->toDateString(),'expires_on'=>now()->addMonth()->toDateString(),'quality_status'=>1];
        $lines=[
            ['material_id'=>$food->id,'input_qty'=>'20','input_unit'=>'斤','supplier_batch_no'=>'OLD','supplier_name'=>'内部供应商-不可公开','manufacturer_name'=>'真实厂家一','manufactured_on'=>now()->subDays(10)->toDateString()]+$base,
            ['material_id'=>$food->id,'input_qty'=>'100','input_unit'=>'斤','supplier_batch_no'=>'NEW','manufacturer_name'=>'真实厂家二']+$base,
            ['material_id'=>$sugar->id,'input_qty'=>'30','input_unit'=>'斤','supplier_batch_no'=>'SUGAR']+$base,
            ['material_id'=>$pack->id,'input_qty'=>'700','input_unit'=>'个','quality_status'=>1],
        ];
        $this->post('/biscuit/inbound',['entry_key'=>$this->token(),'inbound_date'=>$d,'source_type'=>1,'order_id'=>$order->id,'lines'=>$lines])->assertSessionHasNoErrors();
        $stocks=StockBatch::where('source_type',1)->orderBy('id')->get();
        $this->assertCount(4,$stocks);
        return [$product,$order,$food,$sugar,$pack,$stocks];
    }
    private function group($material,string $qty,string $unit,array $alloc,int $round=1): array
    {
        return ['round_no'=>$round,'used_on'=>now()->toDateString(),'qty'=>$qty,'unit'=>$unit,'material_id'=>$material->id,'photo_count'=>0,'photo_reason'=>'测试未拍摄','allocations'=>$alloc];
    }
    private function payload(array $f): array
    {
        [$product,$order,$food,$sugar,$pack,$s]=$f;$d=now()->toDateString();
        $a=fn($i,$qty)=>['stock_id'=>$s[$i]->id,'qty'=>$qty];
        $e=['photo_count'=>0,'photo_reason'=>'测试未拍摄'];
        return [
            'entry_key'=>$this->token(),'complete_input'=>1,'order_id'=>$order->id,'product_id'=>$product->id,'sugar_material_id'=>$sugar->id,
            'started_on'=>$d,'baked_on'=>$d,'reweighed_on'=>$d,'compressed_on'=>$d,'packed_on'=>$d,'stocked_on'=>$d,'produced_on'=>$d,'expires_on'=>now()->addMonths(36)->toDateString(),
            'first'=>[$this->group($food,'110','斤',[$a(0,'10000'),$a(1,'45000')]),$this->group($sugar,'10','斤',[$a(2,'5000')])],
            'crush'=>[['round_no'=>1,'used_on'=>$d,'qty'=>'54','unit'=>'千克']+$e],
            'second'=>[$this->group($sugar,'10','斤',[$a(2,'5000')])],
            'pack'=>[$this->group($pack,'600','个',[$a(3,'600')])],
            'baked_qty'=>'55','baked_unit'=>'千克','reweighed_qty'=>'54','reweighed_unit'=>'千克','output_qty'=>'59','output_unit'=>'千克',
            'loss_qty'=>'1','loss_unit'=>'千克','loss_reason'=>'实际记录的损耗',
            'good_pieces'=>610,'bad_pieces'=>2,'bad_reason'=>'实测不合格品','packed_pieces'=>600,'carton_count'=>10,'loose_boxes'=>0,'loose_pieces'=>0,
            'quality_release'=>1,'quality_note'=>'测试现场人工核验','source_confirm'=>1,
            'evidence'=>array_fill_keys(['baked','reweighed','output','packaging'],$e),
        ];
    }


    private function createBatch(): ProductionBatch
    {
        config(['biscuit_trace.public_base_url'=>'https://trace.example.test']);
        $f=$this->fixtures();$this->post('/biscuit/production',$this->payload($f))->assertSessionHasNoErrors();
        return ProductionBatch::firstOrFail();
    }
    private function generate(ProductionBatch $b): array
    {
        $v=['entry_key'=>$this->token(),'confirmed'=>1];
        $this->post('/biscuit/trace/batch/'.$b->id.'/generate',$v)->assertSessionHasNoErrors();
        return $v;
    }
    private function act(ProductionBatch $b,string $action,array $ids,?string $reason=null): array
    {
        $v=['entry_key'=>$this->token(),'confirmed'=>1,'action'=>$action,'unit_ids'=>$ids,'reason'=>$reason];
        $this->post('/biscuit/trace/batch/'.$b->id.'/action',$v)->assertSessionHasNoErrors();
        return $v;
    }
    private function publish(ProductionBatch $b,array $extra=[]): array
    {
        $sources=app(TraceSources::class);
        $b=$b->fresh();
        $data=$sources->publicData($b,true,true);
        $v=['entry_key'=>$this->token(),'confirmed'=>1,'action'=>'publish','revision'=>$b->trace_publication['revision']??0,
            'review_data_hash'=>TraceSources::fingerprint($data)]+$extra;
        $this->post('/biscuit/trace/batch/'.$b->id.'/publication',$v)->assertSessionHasNoErrors();
        return $v;
    }
    public function test_codes_use_pack_count_not_remaining_stock_and_public_state(): void
    {
        $b=$this->createBatch();$stock=$b->stock;$order=SalesOrder::firstOrFail();
        $this->post('/biscuit/shipment',['entry_key'=>$this->token(),'order_id'=>$order->id,'shipped_on'=>now()->toDateString(),'recipient'=>'私有收货人-不得公开','recipient_phone'=>'13912345678',
            'lines'=>[['order_item_id'=>$order->items()->firstOrFail()->id,'stock_id'=>$stock->id,'sale_unit'=>'块','quantity'=>'100']],'confirmed'=>1,'complete_input'=>1])->assertSessionHasNoErrors();
        $this->assertSame(500,$stock->fresh()->remain_piece_count);
        $logCount=StockLog::count();
        $gen=$this->generate($b);
        $this->post('/biscuit/trace/batch/'.$b->id.'/generate',$gen)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('product_unit',600);
        $this->assertSame(600,ProductUnit::distinct()->count('trace_code'));
        $this->assertSame(600,ProductUnit::whereNotNull('current_slot')->count());
        $this->assertDatabaseCount('trace_event',1);
        $this->get('/biscuit/trace')->assertOk()->assertSee($b->batch_no);
        $this->get('/biscuit/trace/batch/'.$b->id)->assertOk()->assertSee('待贴码');
        $this->get('/biscuit/trace/production/'.$b->id)->assertOk()->assertSee('OLD')->assertSee('NEW')->assertSee('SUGAR')->assertSee('测试客户');
        $a=MaterialInbound::where('supplier_batch_no','OLD')->firstOrFail();
        $this->get('/biscuit/trace/raw/'.$a->id)->assertOk()->assertSee($b->batch_no)->assertSee('测试客户')->assertSee('100 块');
        $u=ProductUnit::orderBy('id')->firstOrFail();$scan='/biscuit/trace/s/'.$u->trace_code;
        $this->get($scan)->assertOk()->assertSee('尚未启用')->assertDontSee($b->product_name);
        $bad=['entry_key'=>$this->token(),'confirmed'=>1,'action'=>'activate','unit_ids'=>[$u->id]];
        $this->post('/biscuit/trace/batch/'.$b->id.'/action',$bad)->assertSessionHasErrors('trace');
        $p=$this->act($b,'print',[$u->id]);
        $e=TraceEvent::where('entry_key',$p['entry_key'])->firstOrFail();
        $this->get('/biscuit/trace/batch/'.$b->id.'/print/'.$e->id)->assertOk()->assertSee('https://trace.example.test/biscuit/trace/s/'.$u->trace_code);
        $this->post('/biscuit/trace/batch/'.$b->id.'/action',$p)->assertSessionHasNoErrors();
        $this->assertSame(1,$u->fresh()->print_count);
        $this->post('/biscuit/trace/batch/'.$b->id.'/action',['entry_key'=>$this->token(),'confirmed'=>1,'action'=>'print','unit_ids'=>[$u->id]])->assertSessionHasErrors('reason');
        $q=QualityInspection::create(['inspection_no'=>'TEST-Q','production_id'=>$b->id,'stock_id'=>$stock->id,'inspection_date'=>now()->toDateString(),'result'=>1,'remark'=>'内部隐秘质检备注','inspector_name'=>'内部检验员']);
        $this->get('/biscuit/trace/batch/'.$b->id.'/publication')->assertOk()->assertSee('真实厂家一')->assertSee('审核');
        $this->publish($b,['quality'=>[$q->id.':'.TraceSources::fingerprint(app(TraceSources::class)->qualityData($q))]]);
        $this->act($b,'activate',[$u->id]);
        $this->get('/biscuit/trace?type=code&q='.$u->trace_code)->assertRedirect(route('biscuit.trace.detail',['id'=>$b->id,'unit'=>$u->id]));
        $this->get($scan)->assertOk()->assertSee('OLD')->assertSee('NEW')->assertSee('SUGAR')->assertSee('二次追加原料')->assertSee('合格')
            ->assertDontSee('私有收货人')->assertDontSee('13912345678')->assertDontSee('内部供应商')->assertDontSee('真实厂家一')->assertDontSee('内部隐秘质检备注')->assertDontSee('内部检验员')->assertDontSee($order->order_no);
        $this->get($scan.'/photo/p-baked-0')->assertNotFound();
        $this->act($b,'void',[$u->id],'测试：误贴标签，已撤下');
        $this->get($scan)->assertStatus(410)->assertSee('已作废');
        $this->act($b,'replace',[$u->id],'测试：原标签已作废，补发');
        $new=ProductUnit::where('replaces_id',$u->id)->firstOrFail();
        $this->assertNotSame($new->trace_code,$u->trace_code);
        $this->assertSame($u->piece_no,$new->piece_no);
        $this->assertSame(0,$new->status);
        $this->assertSame(600,ProductUnit::whereNotNull('current_slot')->count());
        $this->assertDatabaseCount('product_unit',601);
        $this->get('/biscuit/trace/s/'.$new->trace_code)->assertOk()->assertSee('尚未启用');
        $this->assertSame(500,$stock->fresh()->remain_piece_count);
        $this->assertSame($logCount,StockLog::count());
        auth('web')->logout();
        $this->get('/biscuit/trace/production/'.$b->id)->assertRedirect(route('biscuit.login'));
        $this->get($scan)->assertStatus(410);
        $this->get('/biscuit/trace/s/'.str_repeat('0',32))->assertNotFound();
    }
    public function test_public_photo_requires_individual_review_and_can_be_withdrawn(): void
    {
        if(!TraceSources::imageReady())$this->markTestSkipped('Enable PHP GD for public image test.');
        Storage::fake('local');
        $b=$this->createBatch();
        // Fixture-only images. The deployed service accepts only already stored actual image references.
        $im=imagecreatetruecolor(8,8);ob_start();imagepng($im);$bytes=ob_get_clean();imagedestroy($im);
        Storage::disk('local')->put('biscuit/production/photos/test-baked.png',$bytes);
        Storage::disk('local')->put('biscuit/production/photos/test-output.png',$bytes);
        $photos=$b->photo_groups;$photos['baked']['paths']=['biscuit/production/photos/test-baked.png'];$photos['output']['paths']=['biscuit/production/photos/test-output.png'];
        $b->photo_groups=$photos;$b->save();
        $a=MaterialInbound::where('supplier_batch_no','OLD')->firstOrFail();
        Storage::disk('local')->put('biscuit/inbound/photos/test-old.png',$bytes);
        $a->photo_paths=['biscuit/inbound/photos/test-old.png'];$a->save();
        $this->generate($b);
        $u=ProductUnit::firstOrFail();$this->act($b,'print',[$u->id]);
        $hash=hash('sha256',$bytes);$rawKey='i-'.$a->id.'-0';
        $this->publish($b,['photos'=>['p-baked-0:'.$hash,$rawKey.':'.$hash]]);
        $this->act($b,'activate',[$u->id]);
        $scan='/biscuit/trace/s/'.$u->trace_code;
        $this->get($scan)->assertOk()->assertSee('小圆饼干出炉')->assertSee('原料生产日期')->assertDontSee('test-baked.png');
        $this->get($scan.'/photo/p-baked-0')->assertOk()->assertHeader('Content-Type','image/jpeg');
        $this->get($scan.'/photo/'.$rawKey)->assertOk();
        $this->get($scan.'/photo/p-output-0')->assertNotFound();
        Storage::disk('local')->put('biscuit/production/photos/test-baked.png',$bytes.'changed');
        $this->get($scan.'/photo/p-baked-0')->assertNotFound();
        $b=$b->fresh();
        $this->post('/biscuit/trace/batch/'.$b->id.'/publication',['entry_key'=>$this->token(),'confirmed'=>1,'action'=>'unpublish','revision'=>$b->trace_publication['revision']])->assertSessionHasNoErrors();
        $this->get($scan)->assertOk()->assertSee('公开资料暂未发布')->assertDontSee($b->product_name);
        $this->get($scan.'/photo/'.$rawKey)->assertNotFound();
    }
}
