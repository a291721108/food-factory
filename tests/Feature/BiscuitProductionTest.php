<?php
namespace Tests\Feature;

use App\Models\User;
use App\Models\Biscuit\{Customer,Material,Product,SalesOrder,StockBatch,StockLog,ProductionBatch,QualityInspection};
use App\Services\Biscuit\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{Hash,Storage};
use Illuminate\Support\Str;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class BiscuitProductionTest extends TestCase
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
            ['material_id'=>$food->id,'input_qty'=>'20','input_unit'=>'斤','supplier_batch_no'=>'OLD']+$base,
            ['material_id'=>$food->id,'input_qty'=>'100','input_unit'=>'斤','supplier_batch_no'=>'NEW']+$base,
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

    public function test_complete_production_replay_and_sources(): void
    {
        $this->get('/biscuit/production')->assertRedirect(route('biscuit.login'));
        $f=$this->fixtures();$v=$this->payload($f);
        $this->get('/biscuit/production/create')->assertOk()->assertSee('新增生产与包装');
        $this->post('/biscuit/production',$v)->assertSessionHasNoErrors();
        $this->post('/biscuit/production',$v)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('production_batch',1);$this->assertDatabaseCount('production_input',5);
        $this->assertDatabaseCount('stock_batch',5);$this->assertDatabaseCount('stock_log',9);
        $p=ProductionBatch::firstOrFail();$stocks=$f[5];$finished=$p->stock()->firstOrFail();
        $this->assertSame('0.000',$stocks[0]->fresh()->remain_qty);
        $this->assertSame('5000.000',$stocks[1]->fresh()->remain_qty);
        $this->assertSame('5000.000',$stocks[2]->fresh()->remain_qty);
        $this->assertSame('100.000',$stocks[3]->fresh()->remain_qty);
        $this->assertSame(600,$finished->remain_piece_count);
        $this->assertSame('600.000',$finished->remain_qty);
        $this->assertSame('65000.000',$p->process_data['external_food_g']);
        $this->assertSame('1.54',$p->process_data['actual_loss_rate_pct']);
        $this->assertTrue(StockService::usable($finished,now()->toDateString()));
        $this->assertTrue(app(StockService::class)->reconcile($finished));
        $this->assertDatabaseMissing('stock_batch',['type'=>2]);
        $this->get('/biscuit/production/'.$p->id)->assertOk()->assertSee('OLD')->assertSee('NEW')->assertSee('<td>20.00 斤</td>',false)->assertSee('<td>90.00 斤</td>',false)->assertSee('<td>600 个</td>',false)->assertSee('110.00 斤');
        $this->get('/biscuit/stock?type=3&available=1')->assertOk()->assertSee($finished->lot_no);
        $this->get('/biscuit/stock/'.$finished->id)->assertOk()->assertSee($p->batch_no);
        $this->get('/biscuit/order/'.$p->order_id)->assertOk()->assertSee('待发货');
    }

    public function test_validation_for_source_totals_expiry_and_pack_counts(): void
    {
        $f=$this->fixtures();$base=$this->payload($f);$stocks=$f[5];
        $v=$base;$v['first'][0]['allocations'][1]['qty']='44000';
        $this->post('/biscuit/production',$v)->assertSessionHasErrors('first.0.allocations');
        $v=$base;$v['loose_pieces']=1;
        $this->post('/biscuit/production',$v)->assertSessionHasErrors('packed_pieces');
        $v=$base;$v['second'][0]['material_id']=$f[2]->id;
        $this->post('/biscuit/production',$v)->assertSessionHasErrors('second');
        $v=$base;$v['first'][0]['photo_reason']=null;
        $this->post('/biscuit/production',$v)->assertSessionHasErrors('first.0.photo_reason');
        $v=$base;$v['first'][0]['photo_count']=1;
        $this->post('/biscuit/production',$v)->assertSessionHasErrors('first.0.photos');
        $stocks[0]->update(['expires_on'=>now()->subDay()->toDateString()]);
        $this->post('/biscuit/production',$base)->assertSessionHasErrors('first.0.allocations.0.stock_id');
        $this->assertDatabaseCount('production_batch',0);$this->assertDatabaseCount('production_input',0);$this->assertDatabaseCount('stock_log',4);
    }

    public function test_sku_expiry_is_calculated_and_saved_to_finished_stock(): void
    {
        $f=$this->fixtures();$v=$this->payload($f);
        $v['expiry_mode']='auto';unset($v['expires_on']);
        $expected=\App\Services\Biscuit\ProductionMath::expiryDate($v['produced_on'],36);
        $this->post('/biscuit/production',$v)->assertSessionHasNoErrors();
        $p=ProductionBatch::firstOrFail();
        $this->assertSame($expected,$p->expires_on);
        $this->assertSame($expected,$p->stock()->firstOrFail()->expires_on);
        $this->assertSame('auto',$p->process_data['expiry_mode']);
    }

    public function test_expiry_validation_and_manual_label_override(): void
    {
        $f=$this->fixtures();$base=$this->payload($f);
        $v=$base;unset($v['quality_note']);
        $this->post('/biscuit/production',$v)->assertSessionHasErrors('quality_note');
        $v=$base;unset($v['quality_release']);
        $this->post('/biscuit/production',$v)->assertSessionHasErrors('quality_release');
        $v=$base;$v['expiry_mode']='auto';$v['expires_on']=now()->addMonth()->toDateString();
        $this->post('/biscuit/production',$v)->assertSessionHasErrors('expires_on');
        $v=$base;$v['expiry_mode']='manual';$v['expires_on']=now()->subDay()->toDateString();
        $this->post('/biscuit/production',$v)->assertSessionHasErrors('expires_on');
        $this->assertDatabaseCount('production_batch',0);
        $v=$base;$v['expiry_mode']='manual';$v['expires_on']=now()->addYear()->toDateString();
        $this->post('/biscuit/production',$v)->assertSessionHasNoErrors();
        $p=ProductionBatch::firstOrFail();
        $this->assertSame($v['expires_on'],$p->expires_on);
        $this->assertSame($v['expires_on'],$p->stock()->firstOrFail()->expires_on);
        $this->assertSame('manual',$p->process_data['expiry_mode']);
    }

    public function test_expiry_calendar_month_edges(): void
    {
        $this->assertSame('2029-12-28',\App\Services\Biscuit\ProductionMath::expiryDate('2026-12-28',36));
        $this->assertSame('2026-02-28',\App\Services\Biscuit\ProductionMath::expiryDate('2026-01-31',1));
        $this->assertSame('2028-02-29',\App\Services\Biscuit\ProductionMath::expiryDate('2028-01-31',1));
        $this->assertNull(\App\Services\Biscuit\ProductionMath::expiryDate('2026-02-30',1));
        $this->assertNull(\App\Services\Biscuit\ProductionMath::expiryDate('2026-12-28',null));
    }

    public function test_late_posting_failure_rolls_back_input_and_photos(): void
    {
        Storage::fake('local');$f=$this->fixtures();$v=$this->payload($f);
        // An inconsistent last pack-material log fails AFTER other sources have been debited in the transaction.
        StockLog::where('stock_id',$f[5][3]->id)->update(['after_qty'=>'699.000']);
        $v['first'][0]['photos']=[UploadedFile::fake()->createWithContent('work.png',base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jM0sAAAAASUVORK5CYII='))];
        $v['first'][0]['photo_count']=1;
        $this->post('/biscuit/production',$v)->assertSessionHasErrors('stock');
        $this->assertDatabaseCount('production_batch',0);$this->assertDatabaseCount('production_input',0);$this->assertDatabaseCount('stock_log',4);
        $this->assertSame('10000.000',$f[5][0]->fresh()->remain_qty);
        $this->assertSame([] ,Storage::disk('local')->allFiles('biscuit/production/photos'));
    }

    public function test_wrong_record_reverse_idempotent_and_keep_photos(): void
    {
        Storage::fake('local');$f=$this->fixtures();$v=$this->payload($f);
        $v['crush'][0]['photos']=[UploadedFile::fake()->createWithContent('crush.png',base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jM0sAAAAASUVORK5CYII='))];
        $v['crush'][0]['photo_count']=1;
        $this->post('/biscuit/production',$v)->assertSessionHasNoErrors();
        $p=ProductionBatch::firstOrFail();$finished=$p->stock()->firstOrFail();
        $photo=$p->photo_groups['crush-1']['paths'][0];
        $this->get('/biscuit/production/'.$p->id.'/photo/crush-1/0')->assertOk();
        $this->patch('/biscuit/production/'.$p->id.'/reverse',['reason'=>'测试误录，实际未发生','record_error'=>1])->assertSessionHasNoErrors();
        $this->patch('/biscuit/production/'.$p->id.'/reverse',['reason'=>'重试','record_error'=>1])->assertSessionHasNoErrors();
        $this->assertSame(2,$p->fresh()->status);$this->assertSame(0,$finished->fresh()->remain_piece_count);
        $this->assertSame('10000.000',$f[5][0]->fresh()->remain_qty);$this->assertSame('50000.000',$f[5][1]->fresh()->remain_qty);
        $this->assertDatabaseCount('stock_log',14);$this->assertDatabaseCount('production_input',5);
        Storage::disk('local')->assertExists($photo);
        auth('web')->logout();
        $this->get('/biscuit/production/'.$p->id.'/photo/crush-1/0')->assertRedirect(route('biscuit.login'));
    }

    public function test_linked_nonpassing_quality_excludes_finished_stock(): void
    {
        $f=$this->fixtures();$this->post('/biscuit/production',$this->payload($f))->assertSessionHasNoErrors();
        $p=ProductionBatch::firstOrFail();$finished=$p->stock()->firstOrFail();
        $inspection=QualityInspection::create(['inspection_no'=>'CHECK-TEST','inspection_date'=>now()->toDateString(),'result'=>2]);
        $this->post('/biscuit/production/'.$p->id.'/ledger',['kind'=>'quality','record_id'=>$inspection->id,'confirmed'=>1])->assertSessionHasNoErrors();
        $this->assertFalse(StockService::usable($finished->fresh(),now()->toDateString()));
        $this->assertFalse(StockService::usableQuery(StockBatch::whereKey($finished->id),now()->toDateString())->exists());
        $this->patch('/biscuit/production/'.$p->id.'/reverse',['reason'=>'错误冲销','record_error'=>1])->assertSessionHasErrors('reverse');
        $this->get('/biscuit/production/'.$p->id)->assertOk()->assertSee('不合格');
    }
}
