<?php
namespace Tests\Feature;

use App\Models\User;
use App\Models\Biscuit\{Customer,Material,Product,SalesOrder,StockBatch,StockLog,ProductionBatch,Shipment};
use App\Services\Biscuit\SummaryService;
use App\Support\Biscuit\NumberDisplay;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{Hash,DB};
use Illuminate\Support\Str;
use Tests\TestCase;

class BiscuitSummaryTest extends TestCase
{
    use RefreshDatabase;
    protected function beforeRefreshingDatabase()
    {
        $driver=config('database.default');$db=config("database.connections.$driver.database");
        if (!app()->environment('testing')||!(($driver==='sqlite'&&$db===':memory:')||($driver==='mysql'&&$db==='biscuit_test')))
            throw new \RuntimeException('Only isolated biscuit_test or SQLite :memory:; never refresh a business database.');
    }

    private function token(): string {return strtoupper((string)Str::ulid());}
    private function fixtures(string $suffix="A",string $recipe="R001"): array
    {
        $u=new User;
        $u->forceFill(['name'=>'测试人员','email'=>Str::random(16).'@example.test','password'=>Hash::make('Test-Only-Password')])->save();
        $this->actingAs($u,'web');
        $customer=Customer::create(['code'=>'CUS-PROD-'.$suffix,'name'=>'测试客户','status'=>1]);
        $product=Product::create(['sku_code'=>'SKU-PROD-'.$suffix,'name'=>'测试压缩饼干','recipe_code'=>$recipe,'flavor'=>'绿茶','pack_name'=>'100g/块;6块/盒;60块/箱','piece_unit'=>'块','piece_weight_g'=>'100.000','pieces_per_box'=>6,'pieces_per_carton'=>60,'sale_unit'=>'块','sale_unit_pieces'=>1,'sale_unit_weight_g'=>'100.000','unit_price'=>'5.0000','shelf_life_months'=>36,'status'=>1]);
        $food=Material::create(['code'=>'MAT-FLOUR-'.$suffix,'name'=>'测试面粉','type'=>1,'base_unit'=>'g','status'=>1]);
        $sugar=Material::create(['code'=>'MAT-SUGAR-'.$suffix,'name'=>'测试白糖','type'=>1,'base_unit'=>'g','status'=>1]);
        $pack=Material::create(['code'=>'MAT-PACK-'.$suffix,'name'=>'测试包装袋','type'=>2,'base_unit'=>'pcs','status'=>1]);
        $d=now()->toDateString();
        $this->post('/biscuit/order',['entry_key'=>$this->token(),'customer_id'=>$customer->id,'ordered_date'=>now()->subDay()->toDateString(),'items'=>[['product_id'=>$product->id,'sale_unit'=>'块','quantity'=>'600','unit_price'=>'5']]])->assertSessionHasNoErrors();
        $order=SalesOrder::orderByDesc("id")->firstOrFail();
        $base=['manufactured_on'=>now()->subDays(5)->toDateString(),'expires_on'=>now()->addMonth()->toDateString(),'quality_status'=>1];
        $lines=[
            ['material_id'=>$food->id,'input_qty'=>'20','input_unit'=>'斤','supplier_batch_no'=>'OLD','supplier_name'=>'内部供应商-不可公开','manufacturer_name'=>'真实厂家一','manufactured_on'=>now()->subDays(10)->toDateString()]+$base,
            ['material_id'=>$food->id,'input_qty'=>'100','input_unit'=>'斤','supplier_batch_no'=>'NEW','manufacturer_name'=>'真实厂家二']+$base,
            ['material_id'=>$sugar->id,'input_qty'=>'30','input_unit'=>'斤','supplier_batch_no'=>'SUGAR']+$base,
            ['material_id'=>$pack->id,'input_qty'=>'700','input_unit'=>'个','quality_status'=>1],
        ];
        $this->post('/biscuit/inbound',['entry_key'=>$this->token(),'inbound_date'=>now()->subDay()->toDateString(),'receipt_total_cost'=>'275.50','source_type'=>1,'order_id'=>$order->id,'lines'=>$lines])->assertSessionHasNoErrors();
        $stocks=StockBatch::where('source_type',1)->whereIn('material_id',[$food->id,$sugar->id,$pack->id])->orderBy('id')->get();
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
        $y=now()->subDay()->toDateString();
        $a=fn($i,$qty)=>['stock_id'=>$s[$i]->id,'qty'=>$qty];
        $e=['photo_count'=>0,'photo_reason'=>'测试未拍摄'];
        return [
            'entry_key'=>$this->token(),'complete_input'=>1,'order_id'=>$order->id,'product_id'=>$product->id,'sugar_material_id'=>$sugar->id,
            'started_on'=>$y,'baked_on'=>$y,'reweighed_on'=>$d,'compressed_on'=>$d,'packed_on'=>$d,'stocked_on'=>$d,'produced_on'=>$d,'expires_on'=>now()->addMonths(36)->toDateString(),
            'first'=>[array_replace($this->group($food,'110','斤',[$a(0,'10000'),$a(1,'45000')]),['used_on'=>$y]),array_replace($this->group($sugar,'10','斤',[$a(2,'5000')]),['used_on'=>$y])],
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


    private function createProduction(array $f,array $overrides=[]): ProductionBatch
    {
        $this->post('/biscuit/production',array_replace($this->payload($f),$overrides))->assertSessionHasNoErrors();
        return ProductionBatch::orderByDesc('id')->firstOrFail();
    }
    private function ship(array $f,ProductionBatch $b,int $pieces): Shipment
    {
        $order=$f[1];
        $this->post('/biscuit/shipment',['entry_key'=>$this->token(),'order_id'=>$order->id,'shipped_on'=>now()->toDateString(),'recipient'=>'测试收货人',
            'lines'=>[['order_item_id'=>$order->items()->firstOrFail()->id,'stock_id'=>$b->stock->id,'sale_unit'=>'块','quantity'=>(string)$pieces]],
            'confirmed'=>1,'complete_input'=>1])->assertSessionHasNoErrors();
        return Shipment::orderByDesc('id')->firstOrFail();
    }
    private function report(array $f=[]): array
    {
        $today=now()->toDateString();
        return app(SummaryService::class)->report($f+['from'=>now()->subDay()->toDateString(),'to'=>$today,'sku'=>'','recipe'=>'','batch'=>''],$today);
    }
    public function test_real_records_feed_report_and_read_only_dashboard(): void
    {
        $f=$this->fixtures();
        $b=$this->createProduction($f);
        $this->ship($f,$b,100);
        $second=$this->ship($f,$b,50);
        $logs=StockLog::count();
        $r=$this->report();
        $this->assertSame('150.00',NumberDisplay::jin($r['business']['incoming']->raw_g));
        $this->assertEquals(700,$r['business']['incoming']->packaging);
        $this->assertEquals(1,$r['business']['inbound']->receipts); // 4 detail rows = 1 receipt.
        $this->assertSame('275.50',NumberDisplay::decimal($r['business']['inbound']->purchase_amount));
        $this->assertSame('3000.00',NumberDisplay::decimal($r['business']['order']->order_amount));
        $this->assertEquals(1,$r['production']->batches);
        $this->assertEquals(610,$r['production']->good);
        $this->assertEquals(600,$r['production']->packed);
        $this->assertSame('118.00',NumberDisplay::jin($r['production']->output_g));
        $this->assertSame('130.00',NumberDisplay::jin($r['used']->food_g));
        $this->assertSame('10.00',NumberDisplay::jin($r['used']->sugar_first));
        $this->assertSame('10.00',NumberDisplay::jin($r['used']->sugar_second));
        $this->assertSame('20.00',NumberDisplay::jin($r['used']->sugar_total));
        $this->assertSame('1.54',NumberDisplay::decimal($r['loss']->rate));
        $this->assertEquals(1,$r['loss']->measured_batches);
        $this->assertEquals(150,$r['shipped']->pieces);
        $this->assertEquals(450,$r['available']->finished);
        $this->assertSame('20.00',NumberDisplay::jin($r['available']->raw_g));
        $this->assertEquals(100,$r['available']->packaging);
        $this->assertEquals(3,$r['materials']->total()); // flour two source batches grouped once.
        $today=now()->toDateString();
        $todayOnly=$this->report(['from'=>$today,'to'=>$today]);
        $this->assertSame('0.00',NumberDisplay::jin($todayOnly['used']->sugar_first));
        $this->assertSame('10.00',NumberDisplay::jin($todayOnly['used']->sugar_second));
        $this->assertSame('1.54',NumberDisplay::decimal($todayOnly['loss']->rate)); // full-batch denominator.
        $this->assertEquals(450,$todayOnly['available']->finished);
        $this->get('/biscuit')->assertOk()->assertSee('今日成品入库')->assertSee('业务汇总')
            ->assertViewHas('stats',fn($s)=>$s['pending']===1 && (int)$s['business']['out']->shipped===150);
        $this->get('/biscuit/summary?from='.now()->subDay()->toDateString().'&to='.$today)
            ->assertOk()->assertSee('业务汇总')->assertSee('1.54%')->assertSee($b->batch_no);
        $this->assertEquals($logs,StockLog::count());
        $this->patch('/biscuit/shipment/'.$second->id.'/reverse',['revision'=>$second->revision,'reason'=>'测试登记有误','record_error'=>1])->assertSessionHasNoErrors();
        $r=$this->report();
        $this->assertEquals(100,$r['shipped']->pieces);
        $this->assertEquals(500,$r['available']->finished);
        $this->assertEquals(600,$r['production']->packed);
        // Test-only quality restriction (no changes to real data).
        DB::table('stock_batch')->where('id',$b->stock->id)->update(['quality_status'=>0]);
        $r=$this->report();
        $this->assertEquals(500,$r['onHand']->finished);
        $this->assertEquals(0,$r['available']->finished);
        $this->assertEquals(100,$r['shipped']->pieces); // Historical shipments remain valid.
    }

    public function test_history_filters_missing_loss_and_current_inventory(): void
    {
        $f=$this->fixtures('A','R001'); $a=$this->createProduction($f);
        $g=$this->fixtures('B','R002'); $b=$this->createProduction($g,['loss_qty'=>null,'loss_unit'=>null,'loss_reason'=>null]);
        $this->ship($f,$a,100);
        $r=$this->report();
        $this->assertEquals(2,$r['production']->batches);
        $this->assertEquals(1,$r['loss']->measured_batches);
        $this->assertSame('1.54',NumberDisplay::decimal($r['loss']->rate)); // missing loss not zero.
        $filtered=$this->report(['sku'=>$b->sku_code,'recipe'=>$b->recipe_code,'batch'=>$b->batch_no]);
        $this->assertEquals(1,$filtered['production']->batches);
        $this->assertEquals(0,$filtered['shipped']->pieces);
        $this->assertEquals(600,$filtered['available']->finished);
        $this->assertNull($filtered['loss']->rate);
        $this->assertEquals(2,$filtered['business']['inbound']->receipts); // all-factory.
        $this->assertSame('40.00',NumberDisplay::jin($filtered['available']->raw_g)); // common inventory.
        $empty=$this->report(['sku'=>'NO-SUCH-SKU']);
        $this->assertEquals(0,$empty['production']->batches);
        $this->assertEquals(0,$empty['available']->finished);
        $this->assertSame('40.00',NumberDisplay::jin($empty['available']->raw_g));
        // Valid recorded zero loss must count in denominator.
        DB::table('production_batch')->where('id',$b->id)->update(['loss_g'=>'0.000']);
        $r=$this->report();
        $this->assertEquals(2,$r['loss']->measured_batches);
        $this->assertSame('0.77',NumberDisplay::decimal($r['loss']->rate));
        // Date range in past: no output or shipment, but current stock remains.
        $old=now()->subDays(30)->toDateString();
        $r=$this->report(['from'=>$old,'to'=>$old]);
        $this->assertEquals(0,$r['production']->batches);
        $this->assertEquals(0,$r['shipped']->pieces);
        $this->assertEquals(1100,$r['available']->finished);
        $this->get('/biscuit/summary?from=2026-12-31&to=2026-12-01')->assertRedirect(route('biscuit.summary.index'))->assertSessionHasErrors();
        auth('web')->logout();
        $this->get('/biscuit/summary')->assertRedirect(route('biscuit.login'));
    }

    public function test_cancellations_and_reversals_do_not_inflate_reports(): void
    {
        $f=$this->fixtures(); $b=$this->createProduction($f);
        $this->post('/biscuit/order',['entry_key'=>$this->token(),'customer_id'=>$f[1]->customer_id,
            'ordered_date'=>now()->toDateString(),'items'=>[['product_id'=>$f[0]->id,'sale_unit'=>'块','quantity'=>'10','unit_price'=>'5']]])->assertSessionHasNoErrors();
        $cancel=SalesOrder::orderByDesc('id')->firstOrFail();
        $this->patch('/biscuit/order/'.$cancel->id.'/cancel',['revision'=>$cancel->revision,'cancel_reason'=>'测试取消'])->assertSessionHasNoErrors();
        $this->post('/biscuit/inbound',['entry_key'=>$this->token(),'inbound_date'=>now()->toDateString(),'source_type'=>1,
            'receipt_total_cost'=>'99.00','lines'=>[['material_id'=>$f[4]->id,'input_qty'=>'20','input_unit'=>'个','quality_status'=>1]]])->assertSessionHasNoErrors();
        $receipt=DB::table('material_inbound')->orderByDesc('id')->first();
        $this->patch('/biscuit/inbound/'.$receipt->id.'/reverse',['reason'=>'测试录入有误'])->assertSessionHasNoErrors();
        $r=$this->report();
        $this->assertEquals(1,$r['business']['order']->orders);
        $this->assertEquals(1,$r['business']['inbound']->receipts);
        $this->assertSame('275.50',NumberDisplay::decimal($r['business']['inbound']->purchase_amount));
        $this->patch('/biscuit/production/'.$b->id.'/reverse',['reason'=>'测试生产登记错误','record_error'=>1])->assertSessionHasNoErrors();
        $r=$this->report();
        $this->assertEquals(0,$r['production']->batches);
        $this->assertEquals(0,$r['business']['packed']);
        $this->assertSame('0.00',NumberDisplay::jin($r['used']->food_g));
        $this->assertEquals(0,$r['available']->finished);
        $this->assertSame('150.00',NumberDisplay::jin($r['available']->raw_g));
        $this->assertEquals(700,$r['available']->packaging);
    }
}
