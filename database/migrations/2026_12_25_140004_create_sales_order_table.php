<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales_order', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->comment('销售订单');

            $table->bigIncrements('id');
            $table->string('order_no', 60)->comment('订单号，一次录入唯一');
            $table->string('customer_name', 100)->comment('客户名称');
            $table->string('customer_phone', 30)->nullable()->comment('联系电话');
            $table->string('customer_address', 500)->nullable()->comment('收货地址');
            $table->string('channel', 40)->nullable()->comment('线下/抖店/淘宝/小红书等');
            $table->string('external_order_no', 100)->nullable()->comment('外部订单号，可空');
            $table->dateTime('ordered_at')->comment('客户下单时间');
            $table->date('due_date')->nullable()->comment('约定交期');
            $table->decimal('total_amount', 18, 2)->default(0)->comment('订单总金额，明细合计');
            $table->unsignedTinyInteger('status')->default(1)->comment('1待发货 2部分发货 3已完成 4取消');
            $table->string('remark', 500)->nullable();
            $table->unsignedBigInteger('operator_id')->nullable()->comment('录入人员ID，使用现有账号系统');
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->unique('order_no', 'uk_sales_order_no');
            $table->index('ordered_at', 'idx_order_date');
            $table->index('status', 'idx_order_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sales_order');
    }
};
