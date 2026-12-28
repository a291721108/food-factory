<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Phase 1 must be present; V3 order tables may or may not exist.
        $required = [
            'biscuit_customer'=>['id','name','contact','phone','address','status'],
            'product'=>['id','sku_code','name','flavor','recipe_code','piece_unit','piece_weight_g','pieces_per_box','pieces_per_carton','sale_unit','sale_unit_pieces','unit_price','status'],
            'sales_order'=>['id','order_no','customer_name','customer_phone','customer_address','channel','external_order_no','ordered_at','due_date','total_amount','status','remark','operator_id','created_at','updated_at'],
            'sales_order_item'=>['id','order_id','product_id','quantity','sale_unit','unit_price','unit_weight_g','sale_unit_pieces','amount','created_at'],
        ];
        foreach ($required as $table=>$columns) {
            if (!Schema::hasTable($table) && in_array($table,['biscuit_customer','product'],true)) {
                throw new \RuntimeException('Install the phase 1 foundation first: '.$table);
            }
            if (Schema::hasTable($table) && !Schema::hasColumns($table,$columns)) {
                throw new \RuntimeException('Existing order schema differs: '.$table.'; review SHOW CREATE TABLE before continuing.');
            }
        }
        // Existing MySQL order_no must be a single-column unique index (idempotency).
        if (Schema::hasTable('sales_order') && DB::connection()->getDriverName()==='mysql') {
            $indexes=collect(DB::select('SHOW INDEX FROM '.DB::connection()->getQueryGrammar()->wrapTable('sales_order')))->groupBy('Key_name');
            if (!$indexes->contains(fn($group)=>$group->count()===1 && (int)$group->first()->Non_unique===0 && $group->first()->Column_name==='order_no' && $group->first()->Sub_part===null)) {
                throw new \RuntimeException('Existing sales_order.order_no needs a full unique index; review duplicate historical codes first.');
            }
        }
        if (!Schema::hasTable('sales_order')) {
            Schema::create('sales_order', function (Blueprint $t) {
                $t->engine='InnoDB'; $t->charset='utf8mb4';
                $t->bigIncrements('id');
                $t->string('order_no',60)->unique('uk_sales_order_no');
                $t->string('customer_name',100);
                $t->string('customer_phone',30)->nullable();
                $t->string('customer_address',500)->nullable();
                $t->string('channel',40)->nullable();
                $t->string('external_order_no',100)->nullable();
                $t->dateTime('ordered_at');
                $t->date('due_date')->nullable();
                $t->decimal('total_amount',18,2)->default(0);
                $t->unsignedTinyInteger('status')->default(1)->comment('1待发货 2部分发货 3已完成 4取消');
                $t->string('remark',500)->nullable();
                $t->unsignedBigInteger('operator_id')->nullable();
                $t->dateTime('created_at')->useCurrent();
                $t->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();
                $t->index('ordered_at','idx_order_date');
                $t->index('status','idx_order_status');
            });
        }
        if (!Schema::hasTable('sales_order_item')) {
            Schema::create('sales_order_item', function (Blueprint $t) {
                $t->engine='InnoDB'; $t->charset='utf8mb4';
                $t->bigIncrements('id');
                $t->unsignedBigInteger('order_id');
                $t->unsignedBigInteger('product_id');
                $t->decimal('quantity',18,3);
                $t->string('sale_unit',12);
                $t->decimal('unit_price',18,4);
                $t->decimal('unit_weight_g',18,3);
                $t->unsignedInteger('sale_unit_pieces')->nullable();
                $t->decimal('amount',18,2);
                $t->dateTime('created_at')->useCurrent();
                $t->index('order_id','idx_order_item_order');
                $t->index('product_id','idx_order_item_product');
            });
        }
        // Nullable extras keep old rows intact; no fabricated snapshots/backfill.
        $header=[
            'customer_id'=>fn(Blueprint $t)=>$t->unsignedBigInteger('customer_id')->nullable()->index('idx_order_customer'),
            'customer_contact'=>fn(Blueprint $t)=>$t->string('customer_contact',60)->nullable(),
            'snapshot_version'=>fn(Blueprint $t)=>$t->unsignedTinyInteger('snapshot_version')->nullable(),
            'revision'=>fn(Blueprint $t)=>$t->unsignedInteger('revision')->nullable(),
            'created_by'=>fn(Blueprint $t)=>$t->string('created_by',64)->nullable(),
            'updated_by'=>fn(Blueprint $t)=>$t->string('updated_by',64)->nullable(),
            'cancelled_at'=>fn(Blueprint $t)=>$t->dateTime('cancelled_at')->nullable(),
            'cancel_reason'=>fn(Blueprint $t)=>$t->string('cancel_reason',500)->nullable(),
        ];
        $item=[
            'sku_code'=>fn(Blueprint $t)=>$t->string('sku_code',50)->nullable(),
            'product_name'=>fn(Blueprint $t)=>$t->string('product_name',100)->nullable(),
            'recipe_code'=>fn(Blueprint $t)=>$t->string('recipe_code',40)->nullable(),
            'flavor'=>fn(Blueprint $t)=>$t->string('flavor',40)->nullable(),
            'piece_weight_g'=>fn(Blueprint $t)=>$t->decimal('piece_weight_g',18,3)->nullable(),
            'pieces_per_box'=>fn(Blueprint $t)=>$t->unsignedInteger('pieces_per_box')->nullable(),
            'pieces_per_carton'=>fn(Blueprint $t)=>$t->unsignedInteger('pieces_per_carton')->nullable(),
            'piece_price_snapshot'=>fn(Blueprint $t)=>$t->decimal('piece_price_snapshot',18,4)->nullable(),
            'reference_unit_price'=>fn(Blueprint $t)=>$t->decimal('reference_unit_price',18,4)->nullable(),
            'piece_count'=>fn(Blueprint $t)=>$t->unsignedInteger('piece_count')->nullable(),
            'weight_g'=>fn(Blueprint $t)=>$t->decimal('weight_g',18,3)->nullable(),
            'line_no'=>fn(Blueprint $t)=>$t->unsignedSmallInteger('line_no')->nullable(),
        ];
        foreach (['sales_order'=>$header,'sales_order_item'=>$item] as $table=>$columns) {
            foreach ($columns as $name=>$add) {
                if (!Schema::hasColumn($table,$name)) Schema::table($table,$add);
            }
        }
    }

    public function down(): void
    {
        throw new \RuntimeException('Non-destructive order migration; use a verified backup to recover, never drop existing orders.');
    }
};
