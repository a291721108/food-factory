<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Check the previously accepted foundation and orders before changing any structure.
        $required=[
            'material'=>['id','code','name','type','base_unit','status'],
            'sales_order'=>['id','order_no','status','snapshot_version','customer_name'],
            'material_inbound'=>['id','inbound_no','receipt_no','order_id','material_id','supplier_name','manufacturer_name','supplier_batch_no','batch_raw','manufactured_on','expires_on','shelf_life_text','inbound_date','inbound_at','source_type','input_qty','input_unit','required_qty','extra_qty','actual_qty','total_cost','receipt_total_cost','quality_note','report_no','report_url','status','remark','operator_id','created_at'],
            'stock_batch'=>['id','lot_no','type','source_type','source_id','material_id','product_id','recipe_id','produced_on','expires_on','base_unit','in_qty','remain_qty','in_piece_count','remain_piece_count','packed_box_count','remain_box_count','packed_carton_count','remain_carton_count','quality_status','status','stocked_date','stocked_at','remark','created_at','updated_at'],
            'stock_log'=>['id','stock_id','op_key','biz_type','biz_id','change_qty','before_qty','after_qty','change_piece_count','before_piece_count','after_piece_count','before_box_count','after_box_count','before_carton_count','after_carton_count','business_date','business_at','remark','operator_id','created_at'],
        ];
        foreach ($required as $table=>$columns) {
            if (in_array($table,['material','sales_order'],true) && !Schema::hasTable($table))
                throw new \RuntimeException('Install phase 1 and phase 3 first: '.$table);
            if (Schema::hasTable($table) && !Schema::hasColumns($table,$columns))
                throw new \RuntimeException('Existing schema differs: '.$table.'; review SHOW CREATE TABLE before proceeding.');
        }
        // All permanent idempotency keys in reused MySQL tables must be unique.
        if (DB::connection()->getDriverName()==='mysql') {
            foreach (['material_inbound'=>'inbound_no','stock_batch'=>'lot_no','stock_log'=>'op_key'] as $table=>$column) {
                if (!Schema::hasTable($table)) continue;
                $name=DB::connection()->getQueryGrammar()->wrapTable($table);
                $indexes=collect(DB::select('SHOW INDEX FROM '.$name))->groupBy('Key_name');
                if (!$indexes->contains(fn($g)=>$g->count()===1 && (int)$g->first()->Non_unique===0 && $g->first()->Column_name===$column && $g->first()->Sub_part===null))
                    throw new \RuntimeException('Missing unique index: '.$table.'.'.$column.'; verify old data before migration.');
            }
        }
        if (!Schema::hasTable('material_inbound')) {
            Schema::create('material_inbound',function(Blueprint $t) {
                $t->engine='InnoDB'; $t->charset='utf8mb4';
                $t->bigIncrements('id');
                $t->string('inbound_no',60);
                $t->string('receipt_no',60);
                $t->unsignedBigInteger('order_id')->nullable();
                $t->unsignedBigInteger('material_id');
                $t->string('supplier_name',150)->nullable();
                $t->string('manufacturer_name',150)->nullable();
                $t->string('supplier_batch_no',100)->nullable();
                $t->string('batch_raw',250)->nullable();
                $t->date('manufactured_on')->nullable();
                $t->date('expires_on')->nullable();
                $t->string('shelf_life_text',50)->nullable();
                $t->date('inbound_date');
                $t->dateTime('inbound_at')->nullable();
                $t->unsignedTinyInteger('source_type')->default(1);
                $t->decimal('input_qty',18,3)->nullable();
                $t->string('input_unit',15)->nullable();
                $t->decimal('required_qty',18,3)->nullable();
                $t->decimal('extra_qty',18,3)->nullable();
                $t->decimal('actual_qty',18,3);
                $t->decimal('total_cost',18,2)->nullable();
                $t->decimal('receipt_total_cost',18,2)->nullable();
                $t->string('quality_note',500)->nullable();
                $t->string('report_no',250)->nullable();
                $t->string('report_url',500)->nullable();
                $t->unsignedTinyInteger('status')->default(1);
                $t->string('remark',500)->nullable();
                $t->unsignedBigInteger('operator_id')->nullable();
                $t->dateTime('created_at')->useCurrent();
                $t->unique(['inbound_no'],'uk_inbound_no');
                $t->index(['material_id','inbound_date'],'idx_inbound_material_date');
                $t->index(['receipt_no'],'idx_inbound_receipt');
                $t->index(['order_id'],'idx_inbound_order');
                $t->index(['supplier_batch_no'],'idx_inbound_supplier_batch');
                $t->string('material_code',40)->nullable();
                $t->string('material_name',100)->nullable();
                $t->unsignedTinyInteger('material_type')->nullable();
                $t->string('base_unit',10)->nullable();
                $t->decimal('unit_content',18,3)->nullable();
                $t->json('photo_paths')->nullable();
                $t->string('report_path',255)->nullable();
                $t->string('receipt_remark',500)->nullable();
                $t->unsignedTinyInteger('initial_quality_status')->nullable();
                $t->unsignedTinyInteger('snapshot_version')->nullable();
                $t->string('created_by',64)->nullable();
                $t->string('reverse_reason',500)->nullable();
                $t->dateTime('reversed_at')->nullable();
                $t->string('reversed_by',64)->nullable();
            });
        }
        if (!Schema::hasTable('stock_batch')) {
            Schema::create('stock_batch',function(Blueprint $t) {
                $t->engine='InnoDB'; $t->charset='utf8mb4';
                $t->bigIncrements('id');
                $t->string('lot_no',100);
                $t->unsignedTinyInteger('type');
                $t->unsignedTinyInteger('source_type');
                $t->unsignedBigInteger('source_id');
                $t->unsignedBigInteger('material_id')->nullable();
                $t->unsignedBigInteger('product_id')->nullable();
                $t->unsignedBigInteger('recipe_id')->nullable();
                $t->date('produced_on')->nullable();
                $t->date('expires_on')->nullable();
                $t->string('base_unit',10);
                $t->decimal('in_qty',18,3);
                $t->decimal('remain_qty',18,3);
                $t->unsignedInteger('in_piece_count')->default(0);
                $t->unsignedInteger('remain_piece_count')->default(0);
                $t->unsignedInteger('packed_box_count')->nullable();
                $t->unsignedInteger('remain_box_count')->nullable();
                $t->unsignedInteger('packed_carton_count')->nullable();
                $t->unsignedInteger('remain_carton_count')->nullable();
                $t->unsignedTinyInteger('quality_status')->default(0);
                $t->unsignedTinyInteger('status')->default(1);
                $t->date('stocked_date');
                $t->dateTime('stocked_at')->nullable();
                $t->string('remark',500)->nullable();
                $t->dateTime('created_at')->useCurrent();
                $t->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();
                $t->unique(['lot_no'],'uk_stock_lot_no');
                $t->index(['source_type','source_id'],'idx_stock_source');
                $t->index(['material_id','quality_status','expires_on'],'idx_stock_material');
                $t->index(['product_id','quality_status','expires_on'],'idx_stock_product');
                $t->index(['recipe_id','type','expires_on'],'idx_stock_recipe');
                $t->string('item_code',50)->nullable();
                $t->string('item_name',120)->nullable();
                $t->unsignedTinyInteger('snapshot_version')->nullable();
                $t->string('created_by',64)->nullable();
                $t->string('updated_by',64)->nullable();
            });
        }
        if (!Schema::hasTable('stock_log')) {
            Schema::create('stock_log',function(Blueprint $t) {
                $t->engine='InnoDB'; $t->charset='utf8mb4';
                $t->bigIncrements('id');
                $t->unsignedBigInteger('stock_id');
                $t->string('op_key',120);
                $t->string('biz_type',30);
                $t->unsignedBigInteger('biz_id')->nullable();
                $t->decimal('change_qty',18,3);
                $t->decimal('before_qty',18,3);
                $t->decimal('after_qty',18,3);
                $t->bigInteger('change_piece_count')->default(0);
                $t->unsignedInteger('before_piece_count')->default(0);
                $t->unsignedInteger('after_piece_count')->default(0);
                $t->unsignedInteger('before_box_count')->nullable();
                $t->unsignedInteger('after_box_count')->nullable();
                $t->unsignedInteger('before_carton_count')->nullable();
                $t->unsignedInteger('after_carton_count')->nullable();
                $t->date('business_date');
                $t->dateTime('business_at')->nullable();
                $t->string('remark',500)->nullable();
                $t->unsignedBigInteger('operator_id')->nullable();
                $t->dateTime('created_at')->useCurrent();
                $t->unique(['op_key'],'uk_stock_log_op_key');
                $t->index(['stock_id','id'],'idx_log_stock');
                $t->index(['biz_type','biz_id'],'idx_log_biz');
                $t->string('actor_key',64)->nullable();
                $t->json('metadata')->nullable();
            });
        }
        // No backfill: historic data and missing source facts are not invented.
        $extras=[
            'material_inbound'=>[
                'material_code'=>fn(Blueprint $t)=>$t->string('material_code',40)->nullable(),
                'material_name'=>fn(Blueprint $t)=>$t->string('material_name',100)->nullable(),
                'material_type'=>fn(Blueprint $t)=>$t->unsignedTinyInteger('material_type')->nullable(),
                'base_unit'=>fn(Blueprint $t)=>$t->string('base_unit',10)->nullable(),
                'unit_content'=>fn(Blueprint $t)=>$t->decimal('unit_content',18,3)->nullable(),
                'photo_paths'=>fn(Blueprint $t)=>$t->json('photo_paths')->nullable(),
                'report_path'=>fn(Blueprint $t)=>$t->string('report_path',255)->nullable(),
                'receipt_remark'=>fn(Blueprint $t)=>$t->string('receipt_remark',500)->nullable(),
                'initial_quality_status'=>fn(Blueprint $t)=>$t->unsignedTinyInteger('initial_quality_status')->nullable(),
                'snapshot_version'=>fn(Blueprint $t)=>$t->unsignedTinyInteger('snapshot_version')->nullable(),
                'created_by'=>fn(Blueprint $t)=>$t->string('created_by',64)->nullable(),
                'reverse_reason'=>fn(Blueprint $t)=>$t->string('reverse_reason',500)->nullable(),
                'reversed_at'=>fn(Blueprint $t)=>$t->dateTime('reversed_at')->nullable(),
                'reversed_by'=>fn(Blueprint $t)=>$t->string('reversed_by',64)->nullable(),
            ],
            'stock_batch'=>[
                'item_code'=>fn(Blueprint $t)=>$t->string('item_code',50)->nullable(),
                'item_name'=>fn(Blueprint $t)=>$t->string('item_name',120)->nullable(),
                'snapshot_version'=>fn(Blueprint $t)=>$t->unsignedTinyInteger('snapshot_version')->nullable(),
                'created_by'=>fn(Blueprint $t)=>$t->string('created_by',64)->nullable(),
                'updated_by'=>fn(Blueprint $t)=>$t->string('updated_by',64)->nullable(),
            ],
            'stock_log'=>[
                'actor_key'=>fn(Blueprint $t)=>$t->string('actor_key',64)->nullable(),
                'metadata'=>fn(Blueprint $t)=>$t->json('metadata')->nullable(),
            ],
        ];
        foreach ($extras as $table=>$columns) foreach ($columns as $name=>$add) {
            if (!Schema::hasColumn($table,$name)) Schema::table($table,$add);
        }
    }
    public function down(): void
    {
        throw new \RuntimeException('Non-destructive stock migration; use a verified backup, never drop inventory history.');
    }
};
