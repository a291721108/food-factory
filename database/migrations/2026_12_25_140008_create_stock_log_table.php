<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_log', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->comment('不可变库存增减流水');

            $table->bigIncrements('id');
            $table->unsignedBigInteger('stock_id')->comment('stock_batch.id');
            $table->string('op_key', 120)->comment('业务操作唯一幂等键，如INPUT:明细ID:POST');
            $table->string('biz_type', 30)->comment('INBOUND/OUTPUT/REWEIGH/INPUT/PACK_TRANSFER/SHIPMENT/ADJUST/REVERSE');
            $table->unsignedBigInteger('biz_id')->nullable()->comment('关联业务明细ID：到货行/用料行/发货行/目标库存行等，手工调整可空');
            $table->decimal('change_qty', 18, 3)->comment('基础数量变化，入库正数、出库负数');
            $table->decimal('before_qty', 18, 3)->comment('变更前基础数量');
            $table->decimal('after_qty', 18, 3)->comment('变更后基础数量');
            $table->bigInteger('change_piece_count')->default(0)->comment('实际独立包装件数变化');
            $table->unsignedInteger('before_piece_count')->default(0);
            $table->unsignedInteger('after_piece_count')->default(0);
            $table->unsignedInteger('before_box_count')->nullable()->comment('变动前实际整盒数；未核实NULL');
            $table->unsignedInteger('after_box_count')->nullable()->comment('变动后实际整盒数；未核实NULL');
            $table->unsignedInteger('before_carton_count')->nullable()->comment('变动前实际整箱数；未核实NULL');
            $table->unsignedInteger('after_carton_count')->nullable()->comment('变动后实际整箱数；未核实NULL');
            $table->date('business_date')->comment('实际业务日期');
            $table->dateTime('business_at')->nullable()->comment('确知实际业务时间时填写');
            $table->string('remark', 500)->nullable()->comment('复称/调整/冲销原因或备注');
            $table->unsignedBigInteger('operator_id')->nullable();
            $table->dateTime('created_at')->useCurrent();
            $table->unique('op_key', 'uk_stock_log_op_key');
            $table->index(['stock_id', 'id'], 'idx_log_stock');
            $table->index(['biz_type', 'biz_id'], 'idx_log_biz');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_log');
    }
};
