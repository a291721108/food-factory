<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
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

    public function down(): void
    {
        Schema::dropIfExists('material');
    }
};
