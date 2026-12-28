<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_batch', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->comment('统一批次库存及余额');

            $table->bigIncrements('id');
            $table->string('lot_no', 100)->comment('系统唯一库存批次号');
            $table->unsignedTinyInteger('type')->comment('1原料 2小圆半成品 3压缩成品 4包材');
            $table->unsignedTinyInteger('source_type')->comment('1实际到货 2生产产出 3散装转包装');
            $table->unsignedBigInteger('source_id')->comment('source_type=1为material_inbound.id；2为production_batch.id；3为原stock_batch.id');
            $table->unsignedBigInteger('material_id')->nullable()->comment('原料/包材关联material.id；半成品/成品NULL');
            $table->unsignedBigInteger('product_id')->nullable()->comment('成品规格关联product.id；未包装剩余成品可NULL');
            $table->unsignedBigInteger('recipe_id')->nullable()->comment('半成品/成品实际配方版本recipe.id；原料/包材NULL');
            $table->date('produced_on')->nullable()->comment('来源生产日期，包装不得重新起算');
            $table->date('expires_on')->nullable()->comment('实际批准到期日；包材无需保质期可空');
            $table->string('base_unit', 10)->comment('g或pcs');
            $table->decimal('in_qty', 18, 3)->comment('批次初始实收/产出量，g或pcs，不随库存变化');
            $table->decimal('remain_qty', 18, 3)->comment('当前实际库存，g或pcs');
            $table->unsignedInteger('in_piece_count')->default(0)->comment('初始实际最小独立包装总数，成品且已包装时有值');
            $table->unsignedInteger('remain_piece_count')->default(0)->comment('当前实际最小独立包装件数');
            $table->unsignedInteger('packed_box_count')->nullable()->comment('本批初始实际装盒总数，含箱内盒数，可空');
            $table->unsignedInteger('remain_box_count')->nullable()->comment('当前实际整盒库存；未核实NULL，不由件数倒推');
            $table->unsignedInteger('packed_carton_count')->nullable()->comment('本批初始实际装箱总数，可空');
            $table->unsignedInteger('remain_carton_count')->nullable()->comment('当前实际整箱库存；未核实NULL，不由件数倒推');
            $table->unsignedTinyInteger('quality_status')->default(0)->comment('0待核实/隔离 1可用 2不可用；过期另动态判断');
            $table->unsignedTinyInteger('status')->default(1)->comment('1有效批次 2来源已冲销（保留历史）');
            $table->date('stocked_date')->comment('实际入库/产出日期');
            $table->dateTime('stocked_at')->nullable()->comment('确知实际入库时间时填写');
            $table->string('remark', 500)->nullable()->comment('质量、存放位置、余量说明等');
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->unique('lot_no', 'uk_stock_lot_no');
            $table->index(['source_type', 'source_id'], 'idx_stock_source');
            $table->index(['material_id', 'quality_status', 'expires_on'], 'idx_stock_material');
            $table->index(['product_id', 'quality_status', 'expires_on'], 'idx_stock_product');
            $table->index(['recipe_id', 'type', 'expires_on'], 'idx_stock_recipe');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_batch');
    }
};
