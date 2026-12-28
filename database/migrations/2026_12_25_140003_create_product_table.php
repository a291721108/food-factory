<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->comment('压缩饼干商品、规格及价格');

            $table->bigIncrements('id');
            $table->string('sku_code', 50)->comment('商品唯一编码');
            $table->string('name', 100)->comment('商品名称，例如绿茶压缩饼干');
            $table->string('recipe_code', 40)->comment('配方编码，与recipe配方身份匹配（非具体历史版本）');
            $table->string('flavor', 40)->comment('口味，与配方记录一致');
            $table->string('pack_name', 40)->comment('规格名称，如100g/袋或散装');
            $table->string('piece_unit', 12)->nullable()->comment('最小独立包装单位，如块/袋；散装NULL');
            $table->decimal('piece_weight_g', 18, 3)->nullable()->comment('最小包装标称克重；散装NULL');
            $table->unsignedInteger('pieces_per_box')->nullable()->comment('每盒含最小包装数量，可不配置');
            $table->unsignedInteger('pieces_per_carton')->nullable()->comment('每箱含最小包装总数，可不配置');
            $table->string('sale_unit', 12)->comment('实际计价单位，如袋/盒/箱/克/斤/千克');
            $table->unsignedInteger('sale_unit_pieces')->nullable()->comment('计价单位含最小包装件数；按重量计价NULL');
            $table->decimal('sale_unit_weight_g', 18, 3)->comment('计价单位标称换算克数');
            $table->decimal('unit_price', 18, 4)->comment('默认计价单位的当前统一销售单价，人民币');
            $table->json('sale_options')->nullable()->comment('可选其他计价单位及标称克重、件数、统一单价；不另建价格表');
            $table->unsignedTinyInteger('status')->default(1)->comment('1启用 0停用');
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->unique('sku_code', 'uk_product_sku');
            $table->unique(['recipe_code', 'flavor', 'pack_name'], 'uk_product_variant');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product');
    }
};
