<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Biscuit\LedgerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\{DB,Hash,Storage};
use Illuminate\Support\Str;
use Tests\TestCase;

class BiscuitLedgerTest extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase()
    {
        $driver=config('database.default');
        $db=config("database.connections.$driver.database");
        if (!app()->environment('testing') || !(($driver==='sqlite' && $db===':memory:') || ($driver==='mysql' && $db==='biscuit_test'))) {
            throw new \RuntimeException('Use the isolated biscuit_test MySQL database or SQLite :memory: in testing.');
        }
    }

    private function loginUser(): void
    {
        $u=new User;
        $u->forceFill(['name'=>'测试人员','email'=>Str::random(16).'@example.test','password'=>Hash::make('Test-Only-Password-2026')])->save();
        $this->actingAs($u,'web');
    }
    private function entry(array $data): array { return ['entry_key'=>(string)Str::ulid()]+$data; }
    private function url(string $key): string { return '/biscuit/ledger/'.$key; }

    public function test_all_routes_and_forms_require_login_and_render(): void
    {
        $keys=['baking','quality','energy','labor','equipment','sanitation','invoice'];
        foreach ($keys as $key) {
            $this->get($this->url($key))->assertRedirect(route('biscuit.login'));
            $this->post($this->url($key),[])->assertRedirect(route('biscuit.login'));
        }
        $this->loginUser();
        foreach ($keys as $key) {
            $this->get($this->url($key))->assertOk();
            $this->get($this->url($key).'/create')->assertOk()->assertSee('保存记录');
        }
        $this->get('/biscuit/customer')->assertOk();
    }

    public function test_baking_repeats_are_saved_and_no_production_link_is_fabricated(): void
    {
        $this->loginUser();
        $payload=$this->entry(['record_date'=>'2026-09-09','batch_reference'=>'R-现场-1','roller_mold_hz'=>'13.4',
            'roller_conveyor_hz'=>'14.22','oven_conveyor_hz'=>'14.8','zones'=>[
                ['name'=>'温区1','upper_c'=>'212','lower_c'=>'125'],['name'=>'温区2','upper_c'=>'130','lower_c'=>'165'],
                ['name'=>'温区3','upper_c'=>'120','lower_c'=>null]],'production_id'=>9999]);
        $this->post($this->url('baking'),$payload)->assertRedirect();
        $this->post($this->url('baking'),$payload)->assertRedirect();
        $this->assertDatabaseCount('baking_record',1);
        $r=\App\Models\Biscuit\BakingRecord::firstOrFail();
        $this->assertNull($r->production_id);
        $this->assertCount(3,$r->zones);
        $this->get($this->url('baking').'/'.$r->id)->assertOk()->assertSee('温区3')->assertSee('未关联正式生产批次');
        $this->get($this->url('baking').'/'.$r->id.'/edit')->assertOk();
        $this->put($this->url('baking').'/'.$r->id,['record_date'=>'2026-09-09','zones'=>[['name'=>'温区1','upper_c'=>'210']]])->assertRedirect();
        $this->assertCount(1,$r->fresh()->zones);
    }

    public function test_quality_preserves_original_symbols_and_private_attachment(): void
    {
        $this->loginUser();
        Storage::fake('local');
        $raw='＜10＜10＜10＜10＜10';
        $payload=$this->entry(['inspection_date'=>'2026-09-09','bacteria_samples'=>'2200/3300/865/4150/1175',
            'coliform_samples'=>$raw,'moisture_raw'=>'5.2（原记录）','net_content_raw'=>'100g','result'=>0,
            'attachment'=>UploadedFile::fake()->create('report.pdf',10,'application/pdf')]);
        $this->post($this->url('quality'),$payload)->assertRedirect();
        $r=\App\Models\Biscuit\QualityInspection::firstOrFail();
        $this->assertSame($raw,$r->coliform_samples['raw_text']);
        $this->assertSame(0,$r->result);
        $this->assertNotNull($r->attachment_path);
        Storage::disk('local')->assertExists($r->attachment_path);
        $this->get($this->url('quality').'/'.$r->id)->assertOk()->assertSee($raw);
        $this->get($this->url('quality').'/'.$r->id.'/attachment')->assertOk();
        auth('web')->logout();
        $this->get($this->url('quality').'/'.$r->id.'/attachment')->assertRedirect(route('biscuit.login'));
    }

    public function test_energy_multiple_rows_single_reading_and_replay(): void
    {
        $this->loginUser();
        $payload=$this->entry(['record_date'=>'2026-10-17','meters'=>[
            ['meter_no'=>'读数1','start_reading'=>'4795','end_reading'=>'4825','comparable'=>1],
            ['meter_no'=>'读数2','start_reading'=>'2390','end_reading'=>'2392','comparable'=>1],
            ['meter_no'=>'单次抄表','end_reading'=>'2436','comparable'=>0],
        ]]);
        $this->post($this->url('energy'),$payload)->assertRedirect();
        $this->post($this->url('energy'),$payload)->assertRedirect();
        $this->assertDatabaseCount('energy_record',3);
        $this->assertDatabaseHas('energy_record',['meter_no'=>'读数1','reading_diff'=>30,'used_kwh'=>null]);
        $this->assertDatabaseHas('energy_record',['meter_no'=>'读数2','reading_diff'=>2,'used_kwh'=>null]);
        $this->assertDatabaseHas('energy_record',['meter_no'=>'单次抄表','reading_diff'=>null,'start_reading'=>null]);
        $this->assertSame('0.200',LedgerService::difference('10.1','10.3',1));
        $this->assertNull(LedgerService::difference('20','19',1));
        $this->get($this->url('energy').'?from=2026-10-17&to=2026-10-17')->assertOk()->assertSee('读数2');
        $this->post($this->url('energy'),$this->entry(['record_date'=>'2026-10-17','meters'=>[['meter_no'=>'空项','comparable'=>0]]]))->assertSessionHasErrors('meters.0.start_reading');
        $this->assertDatabaseCount('energy_record',3);
    }

    public function test_four_simple_ledgers_and_validation(): void
    {
        $this->loginUser();
        $cases=[
            'labor'=>['labor_record',['date_from'=>'2026-09-01','date_to'=>'2026-09-10','record_kind'=>2,'worker_names'=>'测试甲、乙','work_content'=>'清洁','person_days'=>'15','cost_amount'=>'200']],
            'equipment'=>['equipment_record',['record_date'=>'2026-09-09','equipment_name'=>'和面机','operation_note'=>'开机前检查','fault_status'=>1,'remark'=>'测试备注']],
            'sanitation'=>['sanitation_record',['date_from'=>'2026-09-10','date_to'=>'2026-09-11','area'=>'厨房','method'=>'消毒柜','duration_minutes'=>'20','result'=>0]],
            'invoice'=>['invoice_record',['invoice_date'=>'2026-09-01','business_type'=>2,'buyer_name'=>'测试客户','item_name'=>'茶叶','quantity'=>'3.5','quantity_unit'=>'斤','amount'=>'9800','status'=>1]],
        ];
        foreach ($cases as $key=>[$table,$data]) {
            $this->post($this->url($key),$this->entry($data))->assertRedirect();
            $id=DB::table($table)->value('id');
            $this->assertNotNull($id);
            $this->get($this->url($key).'/'.$id)->assertOk();
            $this->get($this->url($key).'/'.$id.'/edit')->assertOk();
            $this->put($this->url($key).'/'.$id,$data)->assertRedirect();
            $this->assertDatabaseCount($table,1);
        }
        $this->get($this->url('invoice'))->assertOk()->assertSee('茶叶')->assertSee('9800');
        $this->get($this->url('labor').'?from=2026-09-05&to=2026-09-05')->assertOk()->assertSee('清洁')->assertSee('历史期间汇总');
        $this->post($this->url('sanitation'),$this->entry(['date_from'=>'2026-09-10','date_to'=>'2026-09-01','area'=>'厨房','method'=>'消毒柜','result'=>0]))->assertSessionHasErrors('date_to');
        $this->assertDatabaseHas('equipment_record',['fault_status'=>1]);
        $this->assertDatabaseHas('invoice_record',['business_type'=>2,'order_id'=>null]);
    }
}
