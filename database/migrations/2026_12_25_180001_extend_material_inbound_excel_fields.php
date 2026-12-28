<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // V3.3 already has material_inbound. Keep every existing record and its stock linkage.
        if (!Schema::hasTable('material_inbound')) {
            throw new RuntimeException('请先完成 V3.3 的 material_inbound 基础迁移。');
        }
        $columns = ['posted_stock','material_name_raw','quantity_raw','stock_snapshot_text','stock_snapshot_on','report_text','void_reason'];
        $missing = array_filter($columns, fn($c) => !Schema::hasColumn('material_inbound',$c));
        Schema::table('material_inbound', function (Blueprint $table) use ($missing) {
            if (in_array('posted_stock',$missing)) $table->unsignedTinyInteger('posted_stock')->default(1)->comment('1正式入库，0仅历史台账不生成库存');
            if (in_array('material_name_raw',$missing)) $table->string('material_name_raw',150)->nullable()->comment('Excel原品类名称/别名，不重复建物料');
            if (in_array('quantity_raw',$missing)) $table->string('quantity_raw',100)->nullable()->comment('Excel原始数量文本，单位未知也保留');
            if (in_array('stock_snapshot_text',$missing)) $table->string('stock_snapshot_text',150)->nullable()->comment('Excel库存原文，历史快照，不改变实时余额');
            if (in_array('stock_snapshot_on',$missing)) $table->date('stock_snapshot_on')->nullable()->comment('明确的库存观察日期，未知留空');
            if (in_array('report_text',$missing)) $table->text('report_text')->nullable()->comment('检验报告、证书、已打印等完整原文');
            if (in_array('void_reason',$missing)) $table->string('void_reason',500)->nullable()->comment('作废/冲销原因');
        });
        // MySQL8: avoid doctrine/dbal dependency in Laravel 9 for this incremental change.
        DB::statement("ALTER TABLE material_inbound MODIFY COLUMN actual_qty DECIMAL(18,3) NULL COMMENT '正式入库基础量；仅历史台账为NULL'");
    }

    public function down(): void
    {
        throw new RuntimeException('为避免删除历史记录/未知数量，请先备份并人工制定回退方案，不自动回滚本迁移。');
    }
};
