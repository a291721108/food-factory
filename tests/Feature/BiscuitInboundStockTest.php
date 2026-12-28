<?php
namespace Tests\Feature;

use App\Models\User;
use App\Models\Biscuit\{Material,MaterialInbound,StockBatch,StockLog};
use App\Services\Biscuit\{StockService,StockMath};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{DB,Hash,Storage};
use Illuminate\Support\Str;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class BiscuitInboundStockTest extends TestCase
{
    use RefreshDatabase;
    protected function beforeRefreshingDatabase()
    {
        $driver=config('database.default');$db=config("database.connections.$driver.database");
        if (!app()->environment('testing')||!(($driver==='sqlite'&&$db===':memory:')||($driver==='mysql'&&$db==='biscuit_test'))) {
            throw new \RuntimeException('Only isolated biscuit_test or SQLite :memory:; never refresh a business database.');
        }
    }

    private function fixtures(): array
    {
        $u=new User;
        $u->forceFill(['name'=>'测试人员','email'=>Str::random(16).'@example.test','password'=>Hash::make('Test-Only-Password')])->save();
        $this->actingAs($u,'web');
        $food=Material::create(['code'=>'MAT-TEST-FOOD','name'=>'测试面粉','type'=>1,'base_unit'=>'g','status'=>1]);
        $pack=Material::create(['code'=>'MAT-TEST-PACK','name'=>'测试包装袋','type'=>2,'base_unit'=>'pcs','status'=>1]);
        return [$food,$pack];
    }
    private function token(): string {return strtoupper((string)Str::ulid());}
    private function payload(Material $m,array $lineOverride=[],array $headerOverride=[]): array
    {
        return array_replace(['entry_key'=>$this->token(),'source_type'=>1,'inbound_date'=>now()->toDateString(),'lines'=>[array_replace([
            'material_id'=>$m->id,'input_qty'=>'150','input_unit'=>'斤','supplier_batch_no'=>'TEST-A','supplier_name'=>'测试供应商',
            'manufacturer_name'=>'测试厂家','manufactured_on'=>now()->subDay()->toDateString(),'expires_on'=>now()->addMonth()->toDateString(),'quality_status'=>1
        ],$lineOverride)]],$headerOverride);
    }

    public function test_authenticated_multi_line_receipt_and_idempotent_inventory(): void
    {
        $this->get('/biscuit/inbound')->assertRedirect(route('biscuit.login'));
        $this->get('/biscuit/stock')->assertRedirect(route('biscuit.login'));
        [$food,$pack]=$this->fixtures();
        $payload=$this->payload($food);
        $payload['lines'][]=['material_id'=>$pack->id,'input_qty'=>'3','input_unit'=>'箱','unit_content'=>'100','quality_status'=>1];
        $this->get('/biscuit/inbound/create')->assertOk();
        $this->post('/biscuit/inbound',$payload)->assertRedirect();
        $this->post('/biscuit/inbound',$payload)->assertRedirect();
        $this->assertDatabaseCount('material_inbound',2);$this->assertDatabaseCount('stock_batch',2);$this->assertDatabaseCount('stock_log',2);
        $this->assertDatabaseHas('stock_batch',['material_id'=>$food->id,'remain_qty'=>75000,'base_unit'=>'g']);
        $this->assertDatabaseHas('stock_batch',['material_id'=>$pack->id,'remain_qty'=>300,'base_unit'=>'pcs']);
        $row=MaterialInbound::firstOrFail();$stock=StockBatch::firstOrFail();
        $this->get('/biscuit/inbound')->assertOk()->assertSee($row->receipt_no);
        $this->get('/biscuit/inbound/'.$row->id)->assertOk()->assertSee('测试面粉');
        $this->get('/biscuit/stock')->assertOk()->assertSee('测试面粉');
        $this->get('/biscuit/stock/'.$stock->id)->assertOk()->assertSee('一致');
        $this->get('/biscuit/stock/logs')->assertOk()->assertSee('到货入库');
    }

    public function test_invalid_second_line_rolls_back_all_and_unknown_expiry_is_isolated(): void
    {
        [$food,$pack]=$this->fixtures();
        $payload=$this->payload($food);
        $payload['lines'][]=['material_id'=>$pack->id,'input_qty'=>'1.5','input_unit'=>'个','quality_status'=>1];
        $this->post('/biscuit/inbound',$payload)->assertSessionHasErrors('lines.1.input_qty');
        $this->assertDatabaseCount('material_inbound',0);$this->assertDatabaseCount('stock_batch',0);$this->assertDatabaseCount('stock_log',0);
        $bad=$this->payload($food,['expires_on'=>null]);
        $this->post('/biscuit/inbound',$bad)->assertSessionHasErrors('lines.0.quality_status');
        $bad['lines'][0]['quality_status']=0;
        $this->post('/biscuit/inbound',$bad)->assertRedirect();
        $s=StockBatch::firstOrFail();$this->assertFalse(StockService::usable($s,now()->toDateString()));
        $this->patch('/biscuit/stock/'.$s->id.'/quality',['entry_key'=>$this->token(),'quality_status'=>1,'reason'=>'检查标签'])->assertSessionHasErrors('quality_status');
    }

    public function test_attachment_permissions_and_reverse_preserves_evidence(): void
    {
        [$food]=$this->fixtures();
        Storage::fake('local');
        $payload=$this->payload($food,['photos'=>[UploadedFile::fake()->create('label.jpg',10,'image/jpeg')],'report'=>UploadedFile::fake()->create('report.pdf',10,'application/pdf')]);
        $this->post('/biscuit/inbound',$payload)->assertRedirect();
        $row=MaterialInbound::firstOrFail();$s=StockBatch::firstOrFail();
        Storage::disk('local')->assertExists($row->photo_paths[0]);Storage::disk('local')->assertExists($row->report_path);
        $this->get('/biscuit/inbound/'.$row->id.'/photo/0')->assertOk();
        $this->get('/biscuit/inbound/'.$row->id.'/report')->assertOk();
        $this->patch('/biscuit/inbound/'.$row->id.'/reverse',['reason'=>'测试录错'])->assertRedirect();
        $this->patch('/biscuit/inbound/'.$row->id.'/reverse',['reason'=>'测试重复'])->assertRedirect();
        $this->assertSame('0.000',$s->fresh()->remain_qty);$this->assertSame(2,$row->fresh()->status);
        $this->assertDatabaseCount('stock_log',2);
        Storage::disk('local')->assertExists($row->photo_paths[0]);
        auth('web')->logout();
        $this->get('/biscuit/inbound/'.$row->id.'/photo/0')->assertRedirect(route('biscuit.login'));
    }

    public function test_stock_adjustments_and_future_input_guard_keep_source_separate(): void
    {
        [$food]=$this->fixtures();
        $a=$this->payload($food,['input_qty'=>'20','supplier_batch_no'=>'OLD']);
        $b=$this->payload($food,['input_qty'=>'100','supplier_batch_no'=>'NEW']);
        $this->post('/biscuit/inbound',$a)->assertRedirect();$this->post('/biscuit/inbound',$b)->assertRedirect();
        $stocks=StockBatch::orderBy('id')->get();$old=$stocks[0];$new=$stocks[1];$service=app(StockService::class);
        $this->assertNotSame($old->lot_no,$new->lot_no);
        $date=now()->toDateString();
        DB::transaction(function()use($service,$old,$new,$date){
            $old=StockBatch::whereKey($old->id)->lockForUpdate()->firstOrFail();
            $new=StockBatch::whereKey($new->id)->lockForUpdate()->firstOrFail();
            // Only isolated test of the future INPUT primitive, not actual phase-4 production.
            $service->applyLocked($old,-StockMath::scaled('10000'),'TEST:INPUT:OLD','INPUT',1,$date,'test');
            $service->applyLocked($new,-StockMath::scaled('45000'),'TEST:INPUT:NEW','INPUT',2,$date,'test');
            $service->applyLocked($new,-StockMath::scaled('45000'),'TEST:INPUT:NEW','INPUT',2,$date,'test');
        });
        $this->assertSame('0.000',$old->fresh()->remain_qty);$this->assertSame('5000.000',$new->fresh()->remain_qty);
        $this->assertDatabaseCount('stock_log',4);
        $this->patch('/biscuit/inbound/'.$new->source_id.'/reverse',['reason'=>'尝试错误冲销'])->assertSessionHasErrors('reverse');
        $this->post('/biscuit/stock/'.$new->id.'/adjust',['entry_key'=>$this->token(),'direction'=>'subtract','quantity'=>'5001','business_date'=>$date,'reason'=>'测试负库存'])->assertSessionHasErrors('stock');
        $adjust=['entry_key'=>$this->token(),'direction'=>'subtract','quantity'=>'100','business_date'=>$date,'reason'=>'实际盘点差异'];
        $this->post('/biscuit/stock/'.$new->id.'/adjust',$adjust)->assertRedirect();
        $this->post('/biscuit/stock/'.$new->id.'/adjust',$adjust)->assertRedirect();
        $this->assertSame('4900.000',$new->fresh()->remain_qty);
        $this->assertTrue($service->reconcile($new->fresh()));
    }
}
