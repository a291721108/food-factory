<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recipe', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->comment('配方及版本');

            $table->bigIncrements('id')->comment('配方版本ID');
            $table->string('recipe_code', 40)->comment('配方编码，如R001');
            $table->string('version', 20)->default('V01')->comment('版本号');
            $table->string('flavor', 40)->comment('口味，如绿茶；统一由后台选项管理');
            $table->string('name', 100)->comment('配方名称');
            $table->json('formula_json')->nullable()->comment('可选配方说明：两道工序及原料比例；只作参考，不代表实际用量');
            $table->unsignedTinyInteger('status')->default(1)->comment('1可用 0停用；停用不影响历史追溯');
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->unique(['recipe_code', 'flavor', 'version'], 'uk_recipe_version');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recipe');
    }
};
