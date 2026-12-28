<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Biscuit\{Customer,Product,SalesOrder,SalesOrderItem};
use App\Services\Biscuit\{OrderPricing,OrderFulfillment};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{DB,Hash,Schema};
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class BiscuitOrderTest extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase()
    {
        $driver=config('database.default'); $db=config("database.connections.$driver.database");
        if (!app()->environment('testing') || !(($driver==='sqlite' && $db===':memory:') || ($driver==='mysql' && $db==='biscuit_test'))) {
            throw new \RuntimeException('Use isolated biscuit_test or SQLite :memory:; never refresh a business database.');
        }
    }

    private function setupData(): array
    {
        $u=new User;
        $u->forceFill(['name'=>'测试人员','email'=>Str::random(16).'@example.test','password'=>Hash::make('Test-Only-Password')])->save();
        $this->actingAs($u,'web');
        $c=Customer::create(['code'=>'CUS-TEST','name'=>'测试客户','contact'=>'测试联系人','phone'=>'12345','address'=>'测试地址','status'=>1]);
        $p=Product::create(['sku_code'=>'SKU-TEST','name'=>'测试压缩饼干','recipe_code'=>'R001','flavor'=>'绿茶','pack_name'=>'100g/块;6块/盒;60块/箱','piece_unit'=>'块','piece_weight_g'=>'100.000','pieces_per_box'=>6,'pieces_per_carton'=>60,'sale_unit'=>'块','sale_unit_pieces'=>1,'sale_unit_weight_g'=>'100.000','unit_price'=>'5.0000','shelf_life_months'=>36,'status'=>1]);
        return [$c,$p];
    }

    private function payload(Customer $c,Product $p,array $override=[]): array
    {
        return array_replace(['entry_key'=>strtoupper((string)Str::ulid()),'customer_id'=>$c->id,'customer_contact'=>$c->contact,
            'customer_phone'=>$c->phone,'customer_address'=>$c->address,'ordered_date'=>'2026-12-28','due_date'=>'2026-12-30',
            'items'=>[['product_id'=>$p->id,'sale_unit'=>'斤','quantity'=>'100','unit_price'=>'20']]],$override);
    }

    public function test_login_create_list_and_accurate_multi_line_order_replay(): void
    {
        $this->get('/biscuit/order')->assertRedirect(route('biscuit.login'));
        $this->post('/biscuit/order',[])->assertRedirect(route('biscuit.login'));
        [$c,$p]=$this->setupData();
        $this->get('/biscuit/order/create')->assertOk()->assertSee('商品明细');
        $this->get('/biscuit/ledger/baking/create')->assertOk()->assertSee('温区温度');
        $before=Schema::hasTable('stock_batch')?DB::table('stock_batch')->count():null;
        $payload=$this->payload($c,$p,['items'=>[
            ['product_id'=>$p->id,'sale_unit'=>'斤','quantity'=>'100','unit_price'=>'20','amount'=>'0'],
        ]]);
        // Additional fields in rows are rejected instead of trusted.
        $this->post('/biscuit/order',$payload)->assertSessionHasErrors('items.0');
        unset($payload['items'][0]['amount']);
        $payload['items'][]=['product_id'=>$p->id,'sale_unit'=>'盒','quantity'=>'2','unit_price'=>'30'];
        $payload['total_amount']='1'; $payload['status']=3;
        $this->post('/biscuit/order',$payload)->assertRedirect();
        $this->post('/biscuit/order',$payload)->assertRedirect();
        $this->assertDatabaseCount('sales_order',1);$this->assertDatabaseCount('sales_order_item',2);
        $o=SalesOrder::with('items')->firstOrFail();
        $this->assertSame('2060.00',$o->total_amount);
        $this->assertSame(1,$o->status);
        $this->assertSame(500,$o->items[0]->piece_count);
        $this->assertSame('50000.000',$o->items[0]->weight_g);
        $this->assertSame('25.0000',$o->items[0]->reference_unit_price);
        $this->get('/biscuit/order/'.$o->id)->assertOk()->assertSee('2060.00');
        $this->get('/biscuit/order?q=测试客户')->assertOk()->assertSee($o->order_no);
        if ($before!==null) $this->assertSame($before,DB::table('stock_batch')->count());
    }

    public function test_historical_snapshot_edit_and_cancel_with_revision(): void
    {
        [$c,$p]=$this->setupData();
        $payload=$this->payload($c,$p);
        $this->post('/biscuit/order',$payload)->assertRedirect();
        $o=SalesOrder::with('items')->firstOrFail();
        $line=$o->items->first();
        $p->update(['unit_price'=>'9.0000','name'=>'新名称']);
        $c->update(['name'=>'新客户名称']);
        $this->get('/biscuit/order/'.$o->id.'/edit')->assertOk()->assertSee('本单客户快照');
        $update=$payload;
        $update['revision']=1;
        $update['items']=[['id'=>$line->id,'product_id'=>$p->id,'sale_unit'=>'斤','quantity'=>'200','unit_price'=>'20']];
        $this->put('/biscuit/order/'.$o->id,$update)->assertRedirect();
        $this->assertSame('4000.00',$o->fresh()->total_amount);
        $this->assertSame('25.0000',$line->fresh()->reference_unit_price);
        $this->assertSame('测试压缩饼干',$line->fresh()->product_name);
        $this->assertSame('测试客户',$o->fresh()->customer_name);
        $this->put('/biscuit/order/'.$o->id,$update)->assertSessionHasErrors('revision');
        $this->patch('/biscuit/order/'.$o->id.'/cancel',['revision'=>2,'cancel_reason'=>'测试取消'])->assertRedirect();
        $this->assertSame(4,$o->fresh()->status);
        $this->assertDatabaseCount('sales_order_item',1);
        $this->put('/biscuit/order/'.$o->id,$update)->assertSessionHasErrors('revision');
    }

    public function test_invalid_units_fractional_pieces_and_inactive_product_are_rejected(): void
    {
        [$c,$p]=$this->setupData();
        $x=$this->payload($c,$p,['items'=>[['product_id'=>$p->id,'sale_unit'=>'斤','quantity'=>'0.1','unit_price'=>'20']]]);
        $this->post('/biscuit/order',$x)->assertSessionHasErrors('items.0.quantity');
        $x['items'][0]['sale_unit']='盒';$x['items'][0]['quantity']='1.5';
        $this->post('/biscuit/order',$x)->assertSessionHasErrors('items.0.quantity');
        $p->update(['status'=>0]);
        $x['items'][0]['quantity']='1';
        $this->post('/biscuit/order',$x)->assertSessionHasErrors('items.0.product_id');
        $this->assertDatabaseCount('sales_order',0);
        $this->assertDatabaseCount('sales_order_item',0);
    }

    public function test_server_math_and_future_ship_quantity_guard(): void
    {
        [$c,$p]=$this->setupData();
        $this->post('/biscuit/order',$this->payload($c,$p))->assertRedirect();
        $o=SalesOrder::with('items')->firstOrFail();
        $s=app(OrderFulfillment::class);
        $progress=$s->inspect($o);
        $this->assertSame(500,$progress['ordered']);
        $this->assertSame(0,$progress['shipped']);
        $this->assertSame(500,$progress['remaining']);
        $this->assertSame(1,OrderPricing::amountCents(200,250));
        DB::transaction(function () use ($s,$o) {
            $locked=SalesOrder::whereKey($o->id)->lockForUpdate()->firstOrFail();
            $id=$locked->items()->firstOrFail()->id;
            $s->assertAvailable($locked,$id,500);
            $this->expectException(ValidationException::class);
            $s->assertAvailable($locked,$id,501);
        });
    }
}
