<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB,Schema};

return new class extends Migration
{
    public function up(): void
    {
        $required=[
            'sales_order'=>['id','order_no','customer_id','status','snapshot_version','revision','ordered_at'],
            'sales_order_item'=>['id','order_id','product_id','piece_count','recipe_code','sku_code','piece_weight_g','pieces_per_box','pieces_per_carton'],
            'production_batch'=>['id','batch_no','product_id','recipe_code','piece_weight_g','packed_pieces','snapshot_version','status','process_data'],
            'stock_batch'=>['id','source_type','source_id','type','base_unit','snapshot_version','product_id','in_qty','remain_qty','in_piece_count','remain_piece_count','quality_status','stocked_date','produced_on','expires_on','status'],
            'stock_log'=>['id','stock_id','op_key','biz_type','biz_id','change_piece_count','before_piece_count','after_piece_count','business_date','actor_key'],
            'quality_inspection'=>['id','production_id','stock_id','result'],
        ];
        foreach($required as $table=>$cols) {
            if(!Schema::hasTable($table)||!Schema::hasColumns($table,$cols)) throw new \RuntimeException('Install/verify phases 1–5 first: '.$table);
        }
        $expected=[
            'shipment'=>['id','shipment_no','entry_key','request_hash','shipment_kind','order_id','order_no','customer_id','customer_name','recipient','recipient_phone','recipient_address','shipped_on','sales_channel','logistics_company','tracking_no','freight','remark','total_pieces','status','snapshot_version','revision','created_by','updated_by','reversed_by','reversed_at','reverse_reason','created_at','updated_at'],
            'shipment_item'=>['id','shipment_id','order_item_id','product_id','stock_id','production_id','batch_no','lot_no','sku_code','product_name','recipe_code','flavor','piece_weight_g','pieces_per_box','pieces_per_carton','sale_unit','quantity','piece_count','weight_g','line_no','created_at'],
        ];
        // Never infer or rewrite records from earlier prototypes.
        foreach($expected as $table=>$cols) {
            if(Schema::hasTable($table)&&!Schema::hasColumns($table,$cols))
                throw new \RuntimeException('Existing legacy '.$table.' differs. Preserve it and provide SHOW CREATE TABLE for a reviewed migration.');
        }
        if(!Schema::hasTable('shipment')) Schema::create('shipment',function(Blueprint $t){
            $t->engine='InnoDB';$t->charset='utf8mb4';$t->bigIncrements('id');
            $t->string('shipment_no',60)->unique();$t->string('entry_key',26)->unique();$t->string('request_hash',64);
            $t->unsignedTinyInteger('shipment_kind')->default(1); // 1 large customer; future direct shipment reserved.
            $t->unsignedBigInteger('order_id')->nullable()->index();$t->string('order_no',60)->nullable();
            $t->unsignedBigInteger('customer_id')->nullable()->index();$t->string('customer_name',120);
            $t->string('recipient',120);$t->string('recipient_phone',40)->nullable();$t->string('recipient_address',500)->nullable();
            $t->date('shipped_on')->index();$t->string('sales_channel',80)->nullable();
            $t->string('logistics_company',100)->nullable();$t->string('tracking_no',120)->nullable()->index();
            $t->decimal('freight',16,2)->nullable();$t->string('remark',500)->nullable();
            $t->unsignedBigInteger('total_pieces');$t->unsignedTinyInteger('status')->default(1);
            $t->unsignedTinyInteger('snapshot_version')->default(1);$t->unsignedInteger('revision')->default(1);
            $t->string('created_by',64);$t->string('updated_by',64);$t->string('reversed_by',64)->nullable();
            $t->dateTime('reversed_at')->nullable();$t->string('reverse_reason',500)->nullable();$t->timestamps();
            $t->index(['order_id','status']);$t->index(['status','shipped_on']);
        });
        if(!Schema::hasTable('shipment_item')) Schema::create('shipment_item',function(Blueprint $t){
            $t->engine='InnoDB';$t->charset='utf8mb4';$t->bigIncrements('id');
            $t->unsignedBigInteger('shipment_id')->index();$t->unsignedBigInteger('order_item_id')->nullable()->index();
            $t->unsignedBigInteger('product_id')->index();$t->unsignedBigInteger('stock_id')->index();$t->unsignedBigInteger('production_id')->index();
            $t->string('batch_no',100);$t->string('lot_no',120);
            $t->string('sku_code',50);$t->string('product_name',120);$t->string('recipe_code',60);$t->string('flavor',80)->nullable();
            $t->decimal('piece_weight_g',18,3);$t->unsignedInteger('pieces_per_box')->nullable();$t->unsignedInteger('pieces_per_carton')->nullable();
            $t->string('sale_unit',10);$t->decimal('quantity',18,3);$t->unsignedInteger('piece_count');$t->decimal('weight_g',18,3);
            $t->unsignedInteger('line_no');$t->dateTime('created_at')->useCurrent();
            $t->unique(['shipment_id','line_no'],'uk_shipment_line');
        });
        if(DB::connection()->getDriverName()==='mysql'){
            $indexes=collect(DB::select('SHOW INDEX FROM '.DB::connection()->getQueryGrammar()->wrapTable('shipment')))->groupBy('Key_name');
            foreach(['shipment_no','entry_key'] as $col) if(!$indexes->contains(fn($g)=>$g->count()===1&&(int)$g->first()->Non_unique===0&&$g->first()->Column_name===$col&&$g->first()->Sub_part===null))
                throw new \RuntimeException('Missing unique shipment index: '.$col);
        }
    }
    public function down(): void {throw new \RuntimeException('Shipment records and inventory movements must not be dropped. Restore a verified backup.');}
};
