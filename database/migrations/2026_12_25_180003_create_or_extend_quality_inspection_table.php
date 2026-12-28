<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // V3 SQL already defines quality_inspection; phase-one migrations do not.
        if (!Schema::hasTable('quality_inspection')) {
            Schema::create('quality_inspection', function (Blueprint $table) {
                $table->engine='InnoDB'; $table->charset='utf8mb4';
                $table->comment('质检抽查及多样本记录');
                $table->bigIncrements('id');
                $table->string('inspection_no',60)->unique('uk_inspection_no');
                $table->unsignedBigInteger('production_id')->nullable();
                $table->unsignedBigInteger('stock_id')->nullable();
                $table->date('inspection_date');
                $table->json('bacteria_samples')->nullable();
                $table->string('bacteria_unit',30)->nullable();
                $table->json('coliform_samples')->nullable();
                $table->string('coliform_unit',30)->nullable();
                $table->decimal('moisture_pct',8,3)->nullable();
                $table->decimal('net_weight_g',18,3)->nullable();
                $table->unsignedTinyInteger('result')->default(0);
                $table->string('report_no',120)->nullable();
                $table->string('report_url',500)->nullable();
                $table->string('inspector_name',80)->nullable();
                $table->string('remark',500)->nullable();
                $table->unsignedBigInteger('operator_id')->nullable();
                $table->dateTime('created_at')->useCurrent();
                $table->index(['production_id','inspection_date'],'idx_quality_production');
                $table->index('stock_id','idx_quality_stock');
                $table->index('inspection_date','idx_quality_date');
            });
        }
        $columns=['batch_reference','microbiology_raw','moisture_unit','net_weight_basis','status','void_reason','updated_by','updated_at'];
        $missing=array_filter($columns,fn($c)=>!Schema::hasColumn('quality_inspection',$c));
        if ($missing) Schema::table('quality_inspection', function (Blueprint $table) use ($missing) {
            if(in_array('batch_reference',$missing)) $table->string('batch_reference',120)->nullable()->comment('检验实际批号原文，未知留空');
            if(in_array('microbiology_raw',$missing)) $table->text('microbiology_raw')->nullable()->comment('菌落总数/大肠菌群原始混写单元格全文');
            if(in_array('moisture_unit',$missing)) $table->string('moisture_unit',20)->nullable()->comment('报告注明的水分单位，未知不推定');
            if(in_array('net_weight_basis',$missing)) $table->unsignedTinyInteger('net_weight_basis')->default(0)->comment('0未注明 1标称 2实测');
            if(in_array('status',$missing)) $table->unsignedTinyInteger('status')->default(1)->comment('1有效 2作废');
            if(in_array('void_reason',$missing)) $table->string('void_reason',500)->nullable();
            if(in_array('updated_by',$missing)) $table->unsignedBigInteger('updated_by')->nullable();
            if(in_array('updated_at',$missing)) $table->dateTime('updated_at')->nullable();
        });
    }
    public function down(): void
    {
        throw new RuntimeException('quality_inspection 可能来自原V3 SQL或已含新数据，请备份后人工回退。');
    }
};
