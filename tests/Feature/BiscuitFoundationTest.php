<?php
namespace Tests\Feature;

use App\Models\User;
use App\Models\Biscuit\Customer;
use App\Models\Biscuit\Material;
use App\Models\Biscuit\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class BiscuitFoundationTest extends TestCase
{
    use RefreshDatabase;

    // Never let this suite run migrate:fresh on a business database.
    protected function beforeRefreshingDatabase()
    {
        $driver=config('database.default');
        $db=config("database.connections.$driver.database");
        if (!app()->environment('testing') || !(($driver==='sqlite' && $db===':memory:') || ($driver==='mysql' && $db==='biscuit_test'))) {
            throw new \RuntimeException('Use the isolated biscuit_test MySQL database or SQLite :memory: in testing.');
        }
    }

    private function loginUser(): User
    {
        $u=new User;
        $u->forceFill(['name'=>'测试人员','email'=>Str::random(16).'@example.test','password'=>Hash::make('Test-Only-Password-2026')])->save();
        $this->actingAs($u,'web');
        return $u;
    }

    private function productPayload(array $overrides=[]): array
    {
        return array_replace([
            'sku_code'=>'SKU-TEST-001','name'=>'测试绿茶压缩饼干','flavor'=>'绿茶','recipe_code'=>'R001',
            'piece_weight_g'=>'100.000','unit_price'=>'5.0000','pieces_per_box'=>6,'carton_mode'=>'boxes','carton_count'=>10,
            'shelf_life_months'=>36,'status'=>1,'remark'=>'仅测试',
        ],$overrides);
    }

    public function test_internal_routes_require_login_and_dashboard_works(): void
    {
        $this->get('/biscuit/customer')->assertRedirect(route('biscuit.login'));
        $this->post('/biscuit/material',['name'=>'不应写入'])->assertRedirect(route('biscuit.login'));
        $this->assertDatabaseMissing('material',['name'=>'不应写入']);
        $this->loginUser();
        $this->get('/biscuit')->assertOk()->assertSee('客户档案');
        $this->get('/biscuit/customer/create')->assertOk();
        $this->get('/biscuit/material/create')->assertOk();
        $this->get('/biscuit/product/create')->assertOk();
        $this->get('/biscuit/orders')->assertNotFound();
    }

    public function test_customer_create_edit_search_disable_and_generated_code_idempotency(): void
    {
        $u=$this->loginUser();
        $payload=['name'=>'测试客户','contact'=>'测试联系人','phone'=>'010-12345678','address'=>'测试地址','status'=>1,'generated_code'=>'CUS-'.strtoupper((string)Str::ulid())];
        $this->post('/biscuit/customer',$payload)->assertRedirect();
        $c=Customer::firstOrFail();
        $this->assertSame($payload['generated_code'],$c->code);
        $this->assertSame((string)$u->id,$c->created_by);
        $this->post('/biscuit/customer',$payload)->assertSessionHasErrors('code');
        $this->assertSame(1,Customer::count());
        $this->put('/biscuit/customer/'.$c->id,array_replace($payload,['code'=>$c->code,'name'=>'更新客户']))->assertRedirect();
        $this->get('/biscuit/customer?q=更新客户')->assertOk()->assertSee('更新客户');
        $this->patch('/biscuit/customer/'.$c->id.'/status',['status'=>0])->assertRedirect();
        $this->assertDatabaseHas('biscuit_customer',['id'=>$c->id,'status'=>0,'name'=>'更新客户']);
    }

    public function test_material_types_derive_correct_stock_units_and_no_inventory_required(): void
    {
        $this->loginUser();
        $this->post('/biscuit/material',['code'=>'RM-SUGAR','name'=>'白砂糖','type'=>1,'status'=>1])->assertRedirect();
        $this->post('/biscuit/material',['code'=>'PK-BOX','name'=>'彩盒','type'=>2,'status'=>1])->assertRedirect();
        $this->assertDatabaseHas('material',['code'=>'RM-SUGAR','base_unit'=>'g']);
        $this->assertDatabaseHas('material',['code'=>'PK-BOX','base_unit'=>'pcs']);
        $m=Material::where('code','RM-SUGAR')->firstOrFail();
        $this->put('/biscuit/material/'.$m->id,['code'=>'RM-SUGAR','name'=>'白砂糖','type'=>2,'status'=>1])->assertSessionHasErrors('type');
        $this->get('/biscuit/material?type=2')->assertOk()->assertSee('彩盒')->assertDontSee('白砂糖');
    }

    public function test_product_calculates_prices_in_backend_and_update_keeps_identity(): void
    {
        $this->loginUser();
        $payload=$this->productPayload();
        $this->post('/biscuit/product',$payload)->assertRedirect();
        $p=Product::firstOrFail();
        $this->assertSame('块',$p->sale_unit);
        $this->assertSame(60,$p->pieces_per_carton);
        $this->assertSame('100.000',$p->piece_weight_g);
        $this->assertSame('5.0000',$p->unit_price);
        $byUnit=collect($p->sale_options)->keyBy('sale_unit');
        $this->assertSame('25.0000',$byUnit['斤']['unit_price']);
        $this->assertSame('30.0000',$byUnit['盒']['unit_price']);
        $this->assertSame('300.0000',$byUnit['箱']['unit_price']);
        $this->put('/biscuit/product/'.$p->id,array_replace($payload,['unit_price'=>'6']))->assertRedirect();
        $this->assertSame('6.0000',$p->refresh()->unit_price);
        $this->put('/biscuit/product/'.$p->id,array_replace($payload,['piece_weight_g'=>'200']))->assertSessionHasErrors('piece_weight_g');
        $this->assertSame('100.000',$p->refresh()->piece_weight_g);
        $this->get('/biscuit/product/'.$p->id.'/edit')->assertOk()->assertSee('单块参考售价');
        $this->get('/biscuit/product/'.$p->id)->assertOk()->assertSee('销售单位参考售价');
    }

    public function test_validation_prevents_bad_packaging_and_duplicate_product(): void
    {
        $this->loginUser();
        $this->post('/biscuit/product',$this->productPayload(['pieces_per_box'=>null]))->assertSessionHasErrors('pieces_per_box');
        $this->post('/biscuit/product',$this->productPayload(['piece_weight_g'=>'0']))->assertSessionHasErrors('piece_weight_g');
        $this->post('/biscuit/product',$this->productPayload())->assertRedirect();
        $this->post('/biscuit/product',$this->productPayload(['sku_code'=>'SKU-TEST-DUP']))->assertSessionHasErrors('piece_weight_g');
        $this->assertSame(1,Product::count());
    }

    public function test_fractional_catty_reference_is_rounded_and_not_a_whole_block(): void
    {
        $calc=\App\Services\Biscuit\FoundationPricing::calculate('120','1',null,null);
        $this->assertSame('4.1667',$calc['sale_options'][0]['unit_price']);
        $this->assertNull($calc['sale_options'][0]['sale_unit_pieces']);
    }

    public function test_product_picture_is_uploaded_privately(): void
    {
        $this->loginUser();
        Storage::fake('local');
        $png=base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aZ1sAAAAASUVORK5CYII=');
        $this->post('/biscuit/product',$this->productPayload(['image'=>UploadedFile::fake()->createWithContent('sample.png',$png)]))->assertRedirect();
        $p=Product::firstOrFail();
        $this->assertNotEmpty($p->image_path);
        Storage::disk('local')->assertExists($p->image_path);
        $this->get(route('biscuit.product.image',$p->id))->assertOk();
        auth('web')->logout();
        $this->get(route('biscuit.product.image',$p->id))->assertRedirect(route('biscuit.login'));
    }
}
