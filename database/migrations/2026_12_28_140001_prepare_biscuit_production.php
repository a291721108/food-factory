<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Only extend an already installed phase 1–4 database. Never erase historical data.
        $required=[
            'product'=>['id','sku_code','name','recipe_code','flavor','piece_weight_g','pieces_per_box','pieces_per_carton','unit_price','shelf_life_months','status'],
            'material'=>['id','type','name','code','status','base_unit'],
            'sales_order'=>['id','order_no','snapshot_version','status'],
            'sales_order_item'=>['order_id','product_id','recipe_code','piece_weight_g','pieces_per_box','pieces_per_carton'],
            'material_inbound'=>['id','material_id','snapshot_version','status','manufactured_on','expires_on','photo_paths'],
            'stock_batch'=>['id','lot_no','type','source_type','source_id','material_id','product_id','base_unit','snapshot_version','in_qty','remain_qty','in_piece_count','remain_piece_count','packed_box_count','packed_carton_count','quality_status','status','produced_on','expires_on','stocked_date','item_name','item_code','created_by','updated_by'],
            'stock_log'=>['id','stock_id','op_key','biz_type','biz_id','change_qty','before_qty','after_qty','change_piece_count','before_piece_count','after_piece_count','business_date','actor_key','metadata'],
            'baking_record'=>['id','production_id','record_date','batch_reference'],
            'quality_inspection'=>['id','production_id','stock_id','inspection_date','result','batch_reference'],
            'energy_record'=>['id','production_id','record_date','batch_reference'],
            'equipment_record'=>['id','production_id','record_date','batch_reference'],
        ];
        foreach ($required as $table=>$columns) {
            if (!Schema::hasTable($table)||!Schema::hasColumns($table,$columns))
                throw new \RuntimeException('Install/verify phases 1–4 first: '.$table);
        }
        $expected=[
            'production_batch'=>['id','batch_no','entry_key','order_id','order_no','customer_name','product_id','sku_code','product_name','recipe_code','flavor','piece_weight_g','pieces_per_box','pieces_per_carton','piece_price_snapshot','shelf_life_months','sugar_material_id','sugar_material_name','started_on','baked_on','reweighed_on','compressed_on','packed_on','stocked_on','produced_on','expires_on','baked_weight_g','reweighed_weight_g','crushed_weight_g','output_weight_g','loss_g','good_pieces','bad_pieces','packed_pieces','loose_pieces','loose_boxes','carton_count','process_data','photo_groups','quality_note','loss_reason','bad_reason','process_note','remark','status','snapshot_version','created_by','reversed_by','reversed_at','reverse_reason','created_at','updated_at'],
            'production_input'=>['id','production_id','stock_id','inbound_id','material_id','material_code','material_name','lot_no','stage','weigh_key','round_no','used_on','input_qty','input_unit','qty','base_unit','created_at'],
        ];
        // If a user still has the incompatible prototype tables, stop before creating anything.
        // No automatic mapping/renaming of historical production records.
        foreach ($expected as $table=>$columns) {
            if (Schema::hasTable($table)&&!Schema::hasColumns($table,$columns))
                throw new \RuntimeException('Existing legacy '.$table.' differs. Preserve it and provide SHOW CREATE TABLE for a reviewed compatibility migration.');
        }
        if (!Schema::hasTable('production_batch')) Schema::create('production_batch',function(Blueprint $t) {
            $t->engine='InnoDB'; $t->charset='utf8mb4';
            $t->bigIncrements('id');
            $t->string('batch_no',100)->unique();
            $t->string('entry_key',26)->unique();
            $t->unsignedBigInteger('order_id')->nullable()->index();
            $t->string('order_no',60)->nullable(); $t->string('customer_name',120)->nullable();
            $t->unsignedBigInteger('product_id')->index();
            $t->string('sku_code',50); $t->string('product_name',120); $t->string('recipe_code',60); $t->string('flavor',80)->nullable();
            $t->decimal('piece_weight_g',18,3); $t->unsignedInteger('pieces_per_box')->nullable(); $t->unsignedInteger('pieces_per_carton')->nullable();
            $t->decimal('piece_price_snapshot',18,4); $t->unsignedInteger('shelf_life_months')->nullable();
            $t->unsignedBigInteger('sugar_material_id'); $t->string('sugar_material_name',100);
            foreach (['started_on','baked_on','reweighed_on','compressed_on','packed_on','stocked_on','produced_on'] as $date) $t->date($date);
            $t->date('expires_on')->nullable();
            foreach (['baked_weight_g','reweighed_weight_g','crushed_weight_g','output_weight_g'] as $weight) $t->decimal($weight,18,3);
            $t->decimal('loss_g',18,3)->nullable();
            foreach (['good_pieces','bad_pieces','packed_pieces','loose_pieces','loose_boxes','carton_count'] as $count) $t->unsignedInteger($count);
            $t->json('process_data'); $t->json('photo_groups');
            foreach (['quality_note','loss_reason','bad_reason','process_note','remark','reverse_reason'] as $note) $t->string($note,500)->nullable();
            $t->unsignedTinyInteger('status')->default(1); $t->unsignedTinyInteger('snapshot_version')->default(1);
            $t->string('created_by',64); $t->string('reversed_by',64)->nullable(); $t->dateTime('reversed_at')->nullable();
            $t->timestamps();
            $t->index(['recipe_code','produced_on']); $t->index(['status','stocked_on']);
        });
        if (!Schema::hasTable('production_input')) Schema::create('production_input',function(Blueprint $t) {
            $t->engine='InnoDB'; $t->charset='utf8mb4';
            $t->bigIncrements('id');
            $t->unsignedBigInteger('production_id')->index(); $t->unsignedBigInteger('stock_id')->index();
            $t->unsignedBigInteger('inbound_id')->index(); $t->unsignedBigInteger('material_id')->index();
            $t->string('material_code',50); $t->string('material_name',120); $t->string('lot_no',100);
            $t->unsignedTinyInteger('stage'); // 1 initial, 2 compression raw materials, 3 packaging
            $t->string('weigh_key',30); $t->unsignedInteger('round_no'); $t->date('used_on');
            $t->decimal('input_qty',18,3); $t->string('input_unit',10);
            $t->decimal('qty',18,3); $t->string('base_unit',10); $t->dateTime('created_at')->useCurrent();
            $t->unique(['production_id','weigh_key','stock_id'],'uk_prod_weigh_stock');
        });
        if (\Illuminate\Support\Facades\DB::connection()->getDriverName()==='mysql') {
            foreach (['batch_no','entry_key'] as $col) {
                $indexes=collect(\Illuminate\Support\Facades\DB::select('SHOW INDEX FROM '.\Illuminate\Support\Facades\DB::connection()->getQueryGrammar()->wrapTable('production_batch')))->groupBy('Key_name');
                if (!$indexes->contains(fn($g)=>$g->count()===1&&(int)$g->first()->Non_unique===0&&$g->first()->Column_name===$col&&$g->first()->Sub_part===null))
                    throw new \RuntimeException('Missing unique production index: '.$col);
            }
        }
    }
    public function down(): void { throw new \RuntimeException('Production records and stock movements must not be dropped. Restore a verified backup if necessary.'); }
};
