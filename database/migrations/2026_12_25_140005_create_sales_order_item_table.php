<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales_order_item', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->comment('销售订单明细');

            $table->bigIncrements('id');
            $table->unsignedBigInteger('order_id')->comment('sales_order.id');
            $table->unsignedBigInteger('product_id')->comment('product.id');
            $table->decimal('quantity', 18, 3)->comment('实际订购数量，按计价单位');
            $table->string('sale_unit', 12)->comment('下单时计价单位快照');
            $table->decimal('unit_price', 18, 4)->comment('下单时单价快照');
            $table->decimal('unit_weight_g', 18, 3)->comment('下单时每计价单位标称克重');
            $table->unsignedInteger('sale_unit_pieces')->nullable()->comment('下单时每计价单位的最小包装件数快照');
            $table->decimal('amount', 18, 2)->comment('订购数量乘单价，按金额精度舍入');
            $table->dateTime('created_at')->useCurrent();
            $table->index('order_id', 'idx_order_item_order');
            $table->index('product_id', 'idx_order_item_product');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sales_order_item');
    }
};
