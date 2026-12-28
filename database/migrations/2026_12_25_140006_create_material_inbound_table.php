<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('material_inbound', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->comment('原料和包材实际到货记录');

            $table->bigIncrements('id');
            $table->string('inbound_no', 60)->comment('到货明细内部唯一编号');
            $table->string('receipt_no', 60)->comment('同次到货的公共编号，页面一次录入多条明细');
            $table->unsignedBigInteger('order_id')->nullable()->comment('原计划服务的订单ID，可空；真实用途按投料追溯');
            $table->unsignedBigInteger('material_id')->comment('material.id');
            $table->string('supplier_name', 150)->nullable()->comment('供应商名称；内部供水/核实期初可空');
            $table->string('manufacturer_name', 150)->nullable()->comment('生产厂家');
            $table->string('supplier_batch_no', 100)->nullable()->comment('供应商/厂家原始批号，不是内部库存批号');
            $table->string('batch_raw', 250)->nullable()->comment('原始批次日期原文，历史批号日期混写待核实');
            $table->date('manufactured_on')->nullable()->comment('原料生产日期');
            $table->date('expires_on')->nullable()->comment('核实后的到期日期；要求保质期的物料不可未知放行');
            $table->string('shelf_life_text', 50)->nullable()->comment('标签原始保质期，如4个月，批准到期日另存');
            $table->date('inbound_date')->comment('实际到货业务日期');
            $table->dateTime('inbound_at')->nullable()->comment('实际到货时间，只有日期则为NULL');
            $table->unsignedTinyInteger('source_type')->default(1)->comment('1采购到货 2核实期初 3内部来源，如用水');
            $table->decimal('input_qty', 18, 3)->nullable()->comment('原始记录数量，如150斤或3袋');
            $table->string('input_unit', 15)->nullable()->comment('原始记录单位；袋/件换算须人工核实');
            $table->decimal('required_qty', 18, 3)->nullable()->comment('原计划需求基础量，g或pcs');
            $table->decimal('extra_qty', 18, 3)->nullable()->comment('计划多备基础量，正值；不是实际余量');
            $table->decimal('actual_qty', 18, 3)->comment('实际核实入库量，食品g、包材pcs');
            $table->decimal('total_cost', 18, 2)->nullable()->comment('实付/采购金额，可空');
            $table->decimal('receipt_total_cost', 18, 2)->nullable()->comment('仅当同次到货只有总体金额时记在该组首行，不重复记入各材料金额');
            $table->string('quality_note', 500)->nullable()->comment('检验结论、报告号或备注');
            $table->string('report_no', 250)->nullable()->comment('检验报告/证书编号原文');
            $table->string('report_url', 500)->nullable()->comment('检验报告存储地址，可空');
            $table->unsignedTinyInteger('status')->default(1)->comment('1有效入库 2已冲销');
            $table->string('remark', 500)->nullable()->comment('多备原因/缺失批号的说明等');
            $table->unsignedBigInteger('operator_id')->nullable()->comment('录入人员ID');
            $table->dateTime('created_at')->useCurrent();
            $table->unique('inbound_no', 'uk_inbound_no');
            $table->index(['material_id', 'inbound_date'], 'idx_inbound_material_date');
            $table->index('receipt_no', 'idx_inbound_receipt');
            $table->index('order_id', 'idx_inbound_order');
            $table->index('supplier_batch_no', 'idx_inbound_supplier_batch');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('material_inbound');
    }
};
