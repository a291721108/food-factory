<?php
namespace Tests\Feature;

use App\Models\User;
use App\Models\Biscuit\{Customer,Material,Product,SalesOrder,ProductionBatch,Shipment,StockBatch,StockLog};
use App\Services\Biscuit\{StockService,OrderFulfillment};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{DB,Hash};
use Illuminate\Support\Str;
use Tests\TestCase;

class BiscuitShipmentTest extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase()
    {
        $driver=config('database.default');$db=config("database.connections.$driver.database");
        if(!app()->environment('testing')||!(($driver==='sqlite'&&$db===':memory:')||($driver==='mysql'&&$db==='biscuit_test')))
            throw new \RuntimeException('Use only an isolated biscuit_test or SQLite :memory: database.');
    }
    private function token(): string {return strtoupper((string)Str::ulid());}
    private function fixtures(): array
    {
        $u=new User;
        $u->forceFill(['name'=>'测试人员','email'=>Str::random(20).'@example.test','password'=>Hash::make('Test-Only-Password')])->save();
        $this->actingAs($u,'web');
        $c=Customer::create(['code'=>'CUS-SHIP','name'=>'发货测试客户','status'=>1]);
        $p=Product::create(['sku_code'=>'SKU-SHIP','name'=>'测试压缩饼干','recipe_code'=>'R001','flavor'=>'绿茶','pack_name'=>'100g/块;6块/盒;60块/箱','piece_unit'=>'块','piece_weight_g'=>'100.000','pieces_per_box'=>6,'pieces_per_carton'=>60,'sale_unit'=>'块','sale_unit_pieces'=>1,'sale_unit_weight_g'=>'100.000','unit_price'=>'5.0000','shelf_life_months'=>36,'status'=>1]);
        $s=Material::create(['code'=>'MAT-SHIP-SUGAR','name'=>'测试白糖','type'=>1,'base_unit'=>'g','status'=>1]);
        $this->post('/biscuit/order',['entry_key'=>$this->token(),'customer_id'=>$c->id,'ordered_date'=>now()->toDateString(),'items'=>[['product_id'=>$p->id,'sale_unit'=>'块','quantity'=>'1000','unit_price'=>'5']]])->assertSessionHasNoErrors();
        $order=SalesOrder::firstOrFail();
        return [$u,$order,$p,$s];
    }
    // Isolated test-only batch fixture; phase 5 feature tests separately cover real production/raw material entry.
    private function lot(array $f,int $n=1000,?string $recipe=null): StockBatch
    {
        [$u,$o,$p,$s]=$f;$d=now()->toDateString();$token=$this->token();
        return DB::transaction(function()use($u,$o,$p,$s,$d,$token,$n,$recipe){
            $batch=ProductionBatch::create([
                'batch_no'=>'PR-'.$token,'entry_key'=>$token,'order_id'=>$o->id,'order_no'=>$o->order_no,'customer_name'=>$o->customer_name,
                'product_id'=>$p->id,'sku_code'=>$p->sku_code,'product_name'=>$p->name,'recipe_code'=>$recipe??$p->recipe_code,'flavor'=>$p->flavor,
                'piece_weight_g'=>'100.000','pieces_per_box'=>6,'pieces_per_carton'=>60,'piece_price_snapshot'=>'5.0000','shelf_life_months'=>36,
                'sugar_material_id'=>$s->id,'sugar_material_name'=>$s->name,'expires_on'=>now()->addYears(3)->toDateString(),
                'baked_weight_g'=>(string)($n*100),'reweighed_weight_g'=>(string)($n*100),'crushed_weight_g'=>(string)($n*100),'output_weight_g'=>(string)($n*100),
                'good_pieces'=>$n,'bad_pieces'=>0,'packed_pieces'=>$n,'loose_pieces'=>$n,'loose_boxes'=>0,'carton_count'=>0,
                'process_data'=>['released'=>true,'groups'=>[],'totals'=>[]],'photo_groups'=>[],'quality_note'=>'测试放行','status'=>1,'snapshot_version'=>1,'created_by'=>(string)$u->id,
            ]+array_fill_keys(['started_on','baked_on','reweighed_on','compressed_on','packed_on','stocked_on','produced_on'],$d));
            return app(StockService::class)->createForProduction($batch,(string)$u->id)->fresh();
        });
    }
    private function row(SalesOrder $o,StockBatch $s,string $qty,string $unit='块'): array
    {return ['order_item_id'=>$o->items()->firstOrFail()->id,'stock_id'=>$s->id,'sale_unit'=>$unit,'quantity'=>$qty];}
    private function payload(SalesOrder $o,array $rows): array
    {return ['entry_key'=>$this->token(),'order_id'=>$o->id,'shipped_on'=>now()->toDateString(),'recipient'=>'发货测试收货人','lines'=>$rows,'confirmed'=>1,'complete_input'=>1];}
    public function test_partial_completion_replay_logistics_and_reverse(): void
    {
        $f=$this->fixtures();$o=$f[1];$s=$this->lot($f);
        $this->get('/biscuit/shipment/create?order_id='.$o->id)->assertOk()->assertSee($s->production->batch_no);
        $v=$this->payload($o,[$this->row($o,$s,'10','箱')]);
        $this->post('/biscuit/shipment',$v)->assertSessionHasNoErrors();
        $this->assertSame(400,$s->fresh()->remain_piece_count);
        $this->assertSame(2,$o->fresh()->status);
        $first=Shipment::firstOrFail();
        $this->post('/biscuit/shipment',$v)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('shipment',1);
        $this->assertSame(400,$s->fresh()->remain_piece_count);
        $bad=$this->payload($o,[$this->row($o,$s,'401')]);
        $this->post('/biscuit/shipment',$bad)->assertSessionHasErrors('lines.0.quantity');
        $this->post('/biscuit/shipment',$this->payload($o,[$this->row($o,$s,'50','盒')]))->assertSessionHasNoErrors();
        $this->assertSame(100,$s->fresh()->remain_piece_count);
        $last=$this->payload($o,[$this->row($o,$s,'100')]);
        $this->post('/biscuit/shipment',$last)->assertSessionHasNoErrors();
        $this->assertSame(0,$s->fresh()->remain_piece_count);
        $this->assertSame(3,$o->fresh()->status);
        $this->post('/biscuit/shipment',$last)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('shipment',3);
        $this->assertSame(3,StockLog::where('biz_type','SHIPMENT')->count());
        $this->patch('/biscuit/shipment/'.$first->id.'/logistics',['revision'=>1,'tracking_no'=>'TEST-100','freight'=>'12.30'])->assertSessionHasNoErrors();
        $this->assertSame('TEST-100',$first->fresh()->tracking_no);
        $this->assertSame(3,StockLog::where('biz_type','SHIPMENT')->count());
        $this->get('/biscuit/shipment/'.$first->id)->assertOk()->assertSee('TEST-100');
        $this->get('/biscuit/order/'.$o->id)->assertOk()->assertSee($first->shipment_no);
        $this->get('/biscuit/stock/logs')->assertOk()->assertSee('发货详情');
        $sh=Shipment::where('entry_key',$last['entry_key'])->firstOrFail();
        $reverse=['revision'=>1,'reason'=>'测试：实际没有发出，误登记','record_error'=>1];
        $this->patch('/biscuit/shipment/'.$sh->id.'/reverse',$reverse)->assertSessionHasNoErrors();
        $this->patch('/biscuit/shipment/'.$sh->id.'/reverse',$reverse)->assertSessionHasNoErrors();
        $this->assertSame(100,$s->fresh()->remain_piece_count);
        $this->assertSame(2,$o->fresh()->status);
        $this->assertSame(1,StockLog::where('biz_type','SHIPMENT_RESTORE')->count());
        $this->assertSame(900,app(OrderFulfillment::class)->inspect($o->fresh())['shipped']);
        $this->assertTrue(app(StockService::class)->reconcile($s->fresh()));
    }
    public function test_two_orders_share_one_stock_lot(): void
    {
        $f=$this->fixtures();$a=$f[1];$s=$this->lot($f);
        $this->post('/biscuit/order',['entry_key'=>$this->token(),'customer_id'=>$a->customer_id,'ordered_date'=>now()->toDateString(),'items'=>[['product_id'=>$f[2]->id,'sale_unit'=>'块','quantity'=>'300','unit_price'=>'5']]])->assertSessionHasNoErrors();
        $b=SalesOrder::where('id','<>',$a->id)->firstOrFail();
        $this->post('/biscuit/shipment',$this->payload($a,[$this->row($a,$s,'600')]))->assertSessionHasNoErrors();
        $this->post('/biscuit/shipment',$this->payload($b,[$this->row($b,$s,'300')]))->assertSessionHasNoErrors();
        $this->assertSame(100,$s->fresh()->remain_piece_count);
        $this->assertSame(2,$a->fresh()->status);
        $this->assertSame(3,$b->fresh()->status);
        $this->assertTrue(app(StockService::class)->reconcile($s->fresh()));
    }
    public function test_multiple_lots_and_rollback(): void
    {
        $f=$this->fixtures();$o=$f[1];$a=$this->lot($f,700);$b=$this->lot($f,500);$wrong=$this->lot($f,100,'OTHER');
        $this->post('/biscuit/shipment',$this->payload($o,[$this->row($o,$wrong,'1')]))->assertSessionHasErrors('lines.0.stock_id');
        $this->post('/biscuit/shipment',$this->payload($o,[$this->row($o,$a,'400'),$this->row($o,$a,'301')]))->assertSessionHasErrors('lines.1.quantity');
        $v=$this->payload($o,[$this->row($o,$a,'600'),$this->row($o,$b,'400')]);
        $b->update(['quality_status'=>2]);
        $this->post('/biscuit/shipment',$v)->assertSessionHasErrors('stock');
        $this->assertDatabaseCount('shipment',0);
        $this->assertSame(700,$a->fresh()->remain_piece_count);
        $this->assertSame(500,$b->fresh()->remain_piece_count);
        $this->assertSame(1,$o->fresh()->status);
        $this->assertSame(0,StockLog::where('biz_type','SHIPMENT')->count());
        $b->update(['quality_status'=>1]);
        $this->post('/biscuit/shipment',$v)->assertSessionHasNoErrors();
        $this->assertSame(100,$a->fresh()->remain_piece_count);
        $this->assertSame(100,$b->fresh()->remain_piece_count);
        $this->assertSame(3,$o->fresh()->status);
        $this->assertDatabaseCount('shipment_item',2);
    }
}
