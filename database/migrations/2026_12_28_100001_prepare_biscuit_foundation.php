<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Existing V3.3 tables are reused, never renamed or dropped.
        $required = [
            'material' => ['id','code','name','type','category_name','spec','base_unit','status','created_at','updated_at'],
            'product' => ['id','sku_code','name','recipe_code','flavor','pack_name','piece_unit','piece_weight_g','pieces_per_box','pieces_per_carton','sale_unit','sale_unit_pieces','sale_unit_weight_g','unit_price','sale_options','status','created_at','updated_at'],
            'biscuit_customer' => ['id','code','name','contact','phone','address','remark','status','created_by','updated_by','created_at','updated_at'],
        ];
        foreach ($required as $name => $columns) {
            if (Schema::hasTable($name) && !Schema::hasColumns($name, $columns)) {
                throw new \RuntimeException('Existing table does not match the expected foundation schema: '.$name.'; back up and review before migration.');
            }
        }
        if (!Schema::hasTable('biscuit_customer')) {
            Schema::create('biscuit_customer', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->charset = 'utf8mb4';
                $table->comment('饼干厂客户档案');
                $table->id();
                $table->string('code', 40)->unique()->comment('客户编号');
                $table->string('name', 100)->comment('客户名称');
                $table->string('contact', 60)->nullable()->comment('联系人');
                $table->string('phone', 40)->nullable()->comment('联系电话');
                $table->string('address', 255)->nullable()->comment('收货地址');
                $table->text('remark')->nullable()->comment('备注');
                $table->unsignedTinyInteger('status')->default(1)->comment('1启用 0停用');
                $table->string('created_by', 64)->nullable();
                $table->string('updated_by', 64)->nullable();
                $table->timestamps();
            });
        }
        if (!Schema::hasTable('material')) {
            Schema::create('material', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->charset = 'utf8mb4';
                $table->comment('原料及包材档案');
    
                $table->bigIncrements('id')->comment('主键');
                $table->string('code', 40)->comment('物料编码');
                $table->string('name', 100)->comment('物料名称，如白砂糖、食用油、面粉、茶粉、包装袋');
                $table->unsignedTinyInteger('type')->default(1)->comment('1食品原料 2包材');
                $table->string('category_name', 40)->nullable()->comment('物料分类，例如糖、茶粉、奶粉、油、包材；用于台账筛选');
                $table->string('spec', 100)->nullable()->comment('型号、品牌或规格');
                $table->string('base_unit', 10)->default('g')->comment('食品原料g；包材pcs');
                $table->unsignedTinyInteger('status')->default(1)->comment('1启用 0停用');
                $table->dateTime('created_at')->useCurrent();
                $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();
                $table->unique('code', 'uk_material_code');
            });
        }
        if (!Schema::hasTable('product')) {
            Schema::create('product', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->charset = 'utf8mb4';
                $table->comment('压缩饼干商品、规格及价格');
    
                $table->bigIncrements('id');
                $table->string('sku_code', 50)->comment('商品唯一编码');
                $table->string('name', 100)->comment('商品名称，例如绿茶压缩饼干');
                $table->string('recipe_code', 40)->comment('配方编号，直接录入');
                $table->string('flavor', 40)->comment('口味，直接录入');
                $table->string('pack_name', 40)->comment('规格名称，按实际包装自动生成');
                $table->string('piece_unit', 12)->nullable()->comment('最小独立包装单位（新方案为块，兼容历史）');
                $table->decimal('piece_weight_g', 18, 3)->nullable()->comment('最小包装标称克重，历史可能为空');
                $table->unsignedInteger('pieces_per_box')->nullable()->comment('每盒含最小包装数量，可不配置');
                $table->unsignedInteger('pieces_per_carton')->nullable()->comment('每箱含最小包装总数，可不配置');
                $table->string('sale_unit', 12)->comment('默认计价单位（新方案为块，兼容历史）');
                $table->unsignedInteger('sale_unit_pieces')->nullable()->comment('计价单位含最小包装件数；按重量计价NULL');
                $table->decimal('sale_unit_weight_g', 18, 3)->comment('计价单位标称换算克数');
                $table->decimal('unit_price', 18, 4)->comment('默认计价单位的当前统一销售单价，人民币');
                $table->json('sale_options')->nullable()->comment('系统自动换算可选计价单位；兼容旧JSON结构');
                $table->unsignedTinyInteger('status')->default(1)->comment('1启用 0停用');
                $table->dateTime('created_at')->useCurrent();
                $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();
                $table->unique('sku_code', 'uk_product_sku');
                $table->unique(['recipe_code', 'flavor', 'pack_name'], 'uk_product_variant');
            });
        }
        foreach (['material','product'] as $name) {
            foreach (['remark','created_by','updated_by'] as $column) {
                if (!Schema::hasColumn($name, $column)) {
                    Schema::table($name, function (Blueprint $table) use ($column) {
                        if ($column === 'remark') $table->text($column)->nullable();
                        else $table->string($column,64)->nullable();
                    });
                }
            }
        }
        if (!Schema::hasColumn('product','shelf_life_months')) {
            Schema::table('product', fn (Blueprint $table) => $table->unsignedSmallInteger('shelf_life_months')->nullable()->comment('保质期（月），历史未确认不填'));
        }
        if (!Schema::hasColumn('product','image_path')) {
            Schema::table('product', fn (Blueprint $table) => $table->string('image_path',255)->nullable()->comment('内部商品图片存储路径'));
        }
    }

    public function down(): void
    {
        // This migration may have reused existing user-owned tables and rows.
        throw new \RuntimeException('Non-destructive foundation migration. Restore a verified backup rather than dropping reused tables.');
    }
};
