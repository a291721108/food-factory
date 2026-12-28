<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('daily_management_record', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->comment('日常管理Excel四段台账；独立记录，不重复生成生产或库存事务');
            $table->bigIncrements('id');
            $table->string('record_no',60)->unique();
            $table->unsignedTinyInteger('record_type')->comment('1日常管理 2配料称重 3生产批次 4成品入库');
            $table->date('record_date')->comment('本记录日期；四类各自独立');
            $table->text('purchase_record')->nullable()->comment('进货记录含数量金额等原文');
            $table->text('production_record')->nullable()->comment('生产记录、投料过程及异常原文');
            foreach (['round_completed','compressed_completed','warehouse_entered','packing_completed'] as $stage) {
                $table->date($stage.'_on')->nullable()->comment('实际日期，未知留空');
                $table->time($stage.'_time')->nullable()->comment('实际时间，只有日期时不补造时间');
            }
            $table->text('finished_record')->nullable()->comment('日常成品或生产批次成品原文');
            $table->text('weighing_record')->nullable()->comment('配料称重原文');
            $table->text('loss_record')->nullable()->comment('损耗原文，保留实际批次/预处理等口径');
            $table->json('weighing_items')->nullable()->comment('已核实的原料称重明细：物料、原数量单位、克重、范围说明');
            $table->json('loss_items')->nullable()->comment('已核实的损耗明细：物料、原数量单位、克重、范围说明');
            $table->string('batch_reference',120)->nullable()->comment('Excel生产批次栏，有时为日期，不推定为生产批号');
            $table->text('finished_inbound_record')->nullable()->comment('成品入库原文');
            $table->string('inventory_record',500)->nullable()->comment('成品库存原文/快照，非实时库存');
            $table->unsignedInteger('good_pieces')->nullable();
            $table->unsignedInteger('bad_pieces')->nullable();
            $table->decimal('piece_weight_g',18,3)->nullable()->comment('经确认的单块标称净重，未知留空');
            $table->string('remark',1000)->nullable();
            $table->unsignedTinyInteger('status')->default(1)->comment('1有效 2作废');
            $table->string('void_reason',500)->nullable();
            $table->unsignedBigInteger('operator_id')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->index(['record_type','record_date'],'idx_daily_type_date');
        });
    }
    public function down(): void
    {
        throw new RuntimeException('日常管理台账含业务数据，请备份后人工回退，防止误删。');
    }
};
