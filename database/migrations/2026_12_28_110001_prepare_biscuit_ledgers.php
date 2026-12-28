<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Fail before changing data if unknown historical structures are encountered.
        $required = [
            'baking_record' => ['id','production_id','record_date','measured_at','roller_mold_hz','roller_conveyor_hz','oven_conveyor_hz','zone1_upper_c','zone1_lower_c','zone2_upper_c','zone2_lower_c','remark','operator_id','created_at'],
            'quality_inspection' => ['id','inspection_no','production_id','stock_id','inspection_date','bacteria_samples','bacteria_unit','coliform_samples','coliform_unit','moisture_pct','net_weight_g','result','report_no','report_url','inspector_name','remark','operator_id','created_at'],
            'energy_record' => ['id','record_date','production_id','production_record_no','meter_no','start_at','end_at','start_reading','end_reading','reading_unit','multiplier','used_kwh','remark','operator_id','created_at'],
            'labor_record' => ['id','production_id','date_from','date_to','record_kind','worker_names','work_content','person_days','cost_amount','remark','operator_id','created_at'],
            'equipment_record' => ['id','production_id','record_date','equipment_name','operation_note','fault_status','fault_note','handling_note','operator_name','operator_id','created_at'],
            'sanitation_record' => ['id','date_from','date_to','area','method','duration_minutes','executor_name','result','remark','operator_id','created_at'],
            'invoice_record' => ['id','business_type','order_id','invoice_date','invoice_no','buyer_name','item_name','quantity','quantity_unit','amount','status','remark','operator_id','created_at'],
        ];
        foreach ($required as $name => $columns) {
            if (Schema::hasTable($name) && !Schema::hasColumns($name,$columns)) {
                throw new \RuntimeException('Existing ledger structure differs: '.$name.'; back up and review before migration.');
            }
        }
        if (!Schema::hasTable('baking_record')) {
            Schema::create('baking_record', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->charset = 'utf8mb4';
                $table->bigIncrements('id');
                $table->unsignedBigInteger('production_id')->nullable()->comment('production_batch.id，通常为小圆阶段；历史只知道日期可空');
                $table->date('record_date')->comment('实际记录日期');
                $table->dateTime('measured_at')->nullable()->comment('实际测量时间，未知NULL');
                $table->decimal('roller_mold_hz',10,3)->nullable()->comment('滚印模具频率Hz');
                $table->decimal('roller_conveyor_hz',10,3)->nullable()->comment('滚印输送频率Hz');
                $table->decimal('oven_conveyor_hz',10,3)->nullable()->comment('下炉输送频率Hz');
                $table->decimal('zone1_upper_c',8,2)->nullable()->comment('温区1上火温度℃');
                $table->decimal('zone1_lower_c',8,2)->nullable()->comment('温区1下火温度℃');
                $table->decimal('zone2_upper_c',8,2)->nullable()->comment('温区2上火温度℃');
                $table->decimal('zone2_lower_c',8,2)->nullable()->comment('温区2下火温度℃');
                $table->string('remark',500)->nullable()->comment('测点或异常说明');
                $table->unsignedBigInteger('operator_id')->nullable()->comment('录入人ID');
                $table->dateTime('created_at')->useCurrent();
                $table->json('zones')->nullable();
                $table->string('batch_reference',80)->nullable();
                $table->string('entry_key',60)->nullable();
                $table->string('updated_by',64)->nullable();
                $table->dateTime('updated_at')->nullable();
                $table->index(['production_id', 'record_date'], 'idx_baking_production');
                $table->index(['record_date'], 'idx_baking_date');
                $table->unique('entry_key','uk_baking_record_entry');
            });
        }
        if (!Schema::hasTable('quality_inspection')) {
            Schema::create('quality_inspection', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->charset = 'utf8mb4';
                $table->bigIncrements('id');
                $table->string('inspection_no',60)->comment('检验记录内部编号');
                $table->unsignedBigInteger('production_id')->nullable()->comment('production_batch.id，检验实际生产批次；历史仅日期可空');
                $table->unsignedBigInteger('stock_id')->nullable()->comment('stock_batch.id，确知检验的具体库存批次时填写');
                $table->date('inspection_date')->comment('实际检验日期');
                $table->json('bacteria_samples')->nullable()->comment('菌落总数样本数组，保留序号、数值、比较符和原文');
                $table->string('bacteria_unit',30)->nullable()->comment('菌落总数实际计量单位，原表未明示时NULL');
                $table->json('coliform_samples')->nullable()->comment('大肠菌群样本数组，保留＜10等比较结果');
                $table->string('coliform_unit',30)->nullable()->comment('大肠菌群实际计量单位');
                $table->decimal('moisture_pct',8,3)->nullable()->comment('水分记录值（百分数），单位和口径需核实');
                $table->decimal('net_weight_g',18,3)->nullable()->comment('净含量记录克数（区分实测、标称见备注）');
                $table->unsignedTinyInteger('result')->default(0)->comment('0未判定 1合格 2不合格；系统不预设食品合格标准');
                $table->string('report_no',120)->nullable()->comment('报告编号，可空');
                $table->string('report_url',500)->nullable()->comment('报告/照片存储地址');
                $table->string('inspector_name',80)->nullable()->comment('实际检验人姓名');
                $table->string('remark',500)->nullable()->comment('原始指标及检验口径、异常、标准等');
                $table->unsignedBigInteger('operator_id')->nullable();
                $table->dateTime('created_at')->useCurrent();
                $table->string('moisture_raw',80)->nullable();
                $table->string('net_content_raw',80)->nullable();
                $table->string('batch_reference',80)->nullable();
                $table->string('attachment_path',255)->nullable();
                $table->string('entry_key',60)->nullable();
                $table->string('updated_by',64)->nullable();
                $table->dateTime('updated_at')->nullable();
                $table->unique(['inspection_no'], 'uk_inspection_no');
                $table->index(['production_id', 'inspection_date'], 'idx_quality_production');
                $table->index(['stock_id'], 'idx_quality_stock');
                $table->index(['inspection_date'], 'idx_quality_date');
                $table->unique('entry_key','uk_quality_inspection_entry');
            });
        }
        if (!Schema::hasTable('energy_record')) {
            Schema::create('energy_record', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->charset = 'utf8mb4';
                $table->bigIncrements('id');
                $table->date('record_date')->comment('实际记录日期');
                $table->unsignedBigInteger('production_id')->nullable()->comment('能准确归属于单生产阶段时填写');
                $table->string('production_record_no',60)->nullable()->comment('覆盖整次生产时填production_batch.record_no，不重复关联两个阶段');
                $table->string('meter_no',50)->nullable()->comment('电表编号或已核实名称，历史未知NULL');
                $table->dateTime('start_at')->nullable()->comment('实际开始抄表时间');
                $table->dateTime('end_at')->nullable()->comment('实际结束抄表时间');
                $table->decimal('start_reading',18,3)->nullable()->comment('开机前表读数，未知NULL');
                $table->decimal('end_reading',18,3)->nullable()->comment('生产完成表读数或单次查看读数');
                $table->string('reading_unit',20)->nullable()->comment('电表表显单位');
                $table->decimal('multiplier',12,4)->nullable()->comment('实际倍率，核实后填写');
                $table->decimal('used_kwh',18,3)->nullable()->comment('已核实实际用电量kWh，读数或倍率不明时NULL');
                $table->string('remark',500)->nullable()->comment('原始读数、表号不明、换表或其他用电说明');
                $table->unsignedBigInteger('operator_id')->nullable();
                $table->dateTime('created_at')->useCurrent();
                $table->unsignedTinyInteger('comparable')->nullable();
                $table->decimal('reading_diff',18,3)->nullable();
                $table->string('batch_reference',80)->nullable();
                $table->string('entry_key',60)->nullable();
                $table->string('updated_by',64)->nullable();
                $table->dateTime('updated_at')->nullable();
                $table->index(['record_date', 'meter_no'], 'idx_energy_date');
                $table->index(['production_id'], 'idx_energy_production');
                $table->index(['production_record_no'], 'idx_energy_record_no');
                $table->unique('entry_key','uk_energy_record_entry');
            });
        }
        if (!Schema::hasTable('labor_record')) {
            Schema::create('labor_record', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->charset = 'utf8mb4';
                $table->bigIncrements('id');
                $table->unsignedBigInteger('production_id')->nullable()->comment('确知对应生产批次时填写，普通厂区清洁等可空');
                $table->date('date_from')->comment('工作日期或统计期间开始日期');
                $table->date('date_to')->comment('工作日期或统计期间结束日期');
                $table->unsignedTinyInteger('record_kind')->default(1)->comment('1实际人员/班组明细 2历史期间汇总；同期间避免双计');
                $table->string('worker_names',250)->nullable()->comment('实际人员姓名或班组');
                $table->string('work_content',500)->comment('理饼、搬货、清洁、接送等实际工作');
                $table->decimal('person_days',12,3)->nullable()->comment('本条实际总工数（人日），不等于出勤人数');
                $table->decimal('cost_amount',18,2)->nullable()->comment('有明确记录的人工/作业费用');
                $table->string('remark',500)->nullable()->comment('原始期间汇总、未明确费用或其他说明');
                $table->unsignedBigInteger('operator_id')->nullable();
                $table->dateTime('created_at')->useCurrent();
                $table->string('entry_key',60)->nullable();
                $table->string('updated_by',64)->nullable();
                $table->dateTime('updated_at')->nullable();
                $table->index(['date_from', 'date_to'], 'idx_labor_date');
                $table->index(['production_id'], 'idx_labor_production');
                $table->unique('entry_key','uk_labor_record_entry');
            });
        }
        if (!Schema::hasTable('equipment_record')) {
            Schema::create('equipment_record', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->charset = 'utf8mb4';
                $table->bigIncrements('id');
                $table->unsignedBigInteger('production_id')->nullable()->comment('生产批次，可空');
                $table->date('record_date')->comment('实际记录日期');
                $table->string('equipment_name',150)->nullable()->comment('设备或设备组名称，如和面机/输送带');
                $table->text('operation_note')->nullable()->comment('开机前检查、装模具、开启烤炉闸门、运行等内容');
                $table->unsignedTinyInteger('fault_status')->default(0)->comment('0未记录 1无故障 2有故障');
                $table->text('fault_note')->nullable()->comment('故障内容');
                $table->text('handling_note')->nullable()->comment('实际处理情况');
                $table->string('operator_name',80)->nullable()->comment('实际设备操作人');
                $table->unsignedBigInteger('operator_id')->nullable()->comment('系统录入人');
                $table->dateTime('created_at')->useCurrent();
                $table->string('batch_reference',80)->nullable();
                $table->string('remark',500)->nullable();
                $table->string('entry_key',60)->nullable();
                $table->string('updated_by',64)->nullable();
                $table->dateTime('updated_at')->nullable();
                $table->index(['record_date'], 'idx_equipment_date');
                $table->index(['production_id'], 'idx_equipment_production');
                $table->unique('entry_key','uk_equipment_record_entry');
            });
        }
        if (!Schema::hasTable('sanitation_record')) {
            Schema::create('sanitation_record', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->charset = 'utf8mb4';
                $table->bigIncrements('id');
                $table->date('date_from')->comment('实际消毒日期或时段起始日期');
                $table->date('date_to')->comment('实际消毒日期或时段结束日期');
                $table->string('area',100)->comment('消毒区域，如二楼车间、厨房、一楼或三楼卫生间');
                $table->string('method',255)->comment('消毒方法、使用用品等');
                $table->decimal('duration_minutes',8,2)->nullable()->comment('实际消毒时长分钟，未知NULL');
                $table->string('executor_name',80)->nullable()->comment('实际消毒人员');
                $table->unsignedTinyInteger('result')->default(0)->comment('0未确认 1检查通过 2未通过');
                $table->string('remark',500)->nullable();
                $table->unsignedBigInteger('operator_id')->nullable();
                $table->dateTime('created_at')->useCurrent();
                $table->string('entry_key',60)->nullable();
                $table->string('updated_by',64)->nullable();
                $table->dateTime('updated_at')->nullable();
                $table->index(['date_from', 'date_to'], 'idx_sanitation_date');
                $table->index(['area', 'date_from'], 'idx_sanitation_area');
                $table->unique('entry_key','uk_sanitation_record_entry');
            });
        }
        if (!Schema::hasTable('invoice_record')) {
            Schema::create('invoice_record', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->charset = 'utf8mb4';
                $table->bigIncrements('id');
                $table->unsignedTinyInteger('business_type')->comment('1压缩饼干 2茶类 3其他');
                $table->unsignedBigInteger('order_id')->nullable()->comment('核实关联饼干订单时填sales_order.id，其他/未知可空');
                $table->date('invoice_date')->comment('原记录实际开票日期');
                $table->string('invoice_no',100)->nullable()->comment('真实票号，原表未提供时空');
                $table->string('buyer_name',180)->comment('开票对象');
                $table->string('item_name',120)->comment('开票商品名称');
                $table->decimal('quantity',18,3)->nullable()->comment('原记录开票商品数量，未知NULL');
                $table->string('quantity_unit',20)->nullable()->comment('原记录计量单位，例如斤');
                $table->decimal('amount',18,2)->comment('本条实际开票金额，非收款收入');
                $table->unsignedTinyInteger('status')->default(1)->comment('1有效 2已取消/作废');
                $table->string('remark',500)->nullable()->comment('历史范围、实际票据、原始记录说明');
                $table->unsignedBigInteger('operator_id')->nullable();
                $table->dateTime('created_at')->useCurrent();
                $table->string('attachment_path',255)->nullable();
                $table->string('entry_key',60)->nullable();
                $table->string('updated_by',64)->nullable();
                $table->dateTime('updated_at')->nullable();
                $table->index(['business_type', 'invoice_date'], 'idx_invoice_date');
                $table->index(['order_id'], 'idx_invoice_order');
                $table->index(['invoice_no'], 'idx_invoice_no');
                $table->unique('entry_key','uk_invoice_record_entry');
            });
        }
        if (!Schema::hasColumn('baking_record', 'zones')) {
            Schema::table('baking_record', function (Blueprint $table) {
                $table->json('zones')->nullable();
            });
        }
        if (!Schema::hasColumn('baking_record', 'batch_reference')) {
            Schema::table('baking_record', function (Blueprint $table) {
                $table->string('batch_reference',80)->nullable();
            });
        }
        if (!Schema::hasColumn('baking_record', 'entry_key')) {
            Schema::table('baking_record', function (Blueprint $table) {
                $table->string('entry_key',60)->nullable();
                $table->unique('entry_key','uk_baking_record_entry');
            });
        }
        if (!Schema::hasColumn('baking_record', 'updated_by')) {
            Schema::table('baking_record', function (Blueprint $table) {
                $table->string('updated_by',64)->nullable();
            });
        }
        if (!Schema::hasColumn('baking_record', 'updated_at')) {
            Schema::table('baking_record', function (Blueprint $table) {
                $table->dateTime('updated_at')->nullable();
            });
        }
        if (!Schema::hasColumn('quality_inspection', 'moisture_raw')) {
            Schema::table('quality_inspection', function (Blueprint $table) {
                $table->string('moisture_raw',80)->nullable();
            });
        }
        if (!Schema::hasColumn('quality_inspection', 'net_content_raw')) {
            Schema::table('quality_inspection', function (Blueprint $table) {
                $table->string('net_content_raw',80)->nullable();
            });
        }
        if (!Schema::hasColumn('quality_inspection', 'batch_reference')) {
            Schema::table('quality_inspection', function (Blueprint $table) {
                $table->string('batch_reference',80)->nullable();
            });
        }
        if (!Schema::hasColumn('quality_inspection', 'attachment_path')) {
            Schema::table('quality_inspection', function (Blueprint $table) {
                $table->string('attachment_path',255)->nullable();
            });
        }
        if (!Schema::hasColumn('quality_inspection', 'entry_key')) {
            Schema::table('quality_inspection', function (Blueprint $table) {
                $table->string('entry_key',60)->nullable();
                $table->unique('entry_key','uk_quality_inspection_entry');
            });
        }
        if (!Schema::hasColumn('quality_inspection', 'updated_by')) {
            Schema::table('quality_inspection', function (Blueprint $table) {
                $table->string('updated_by',64)->nullable();
            });
        }
        if (!Schema::hasColumn('quality_inspection', 'updated_at')) {
            Schema::table('quality_inspection', function (Blueprint $table) {
                $table->dateTime('updated_at')->nullable();
            });
        }
        if (!Schema::hasColumn('energy_record', 'comparable')) {
            Schema::table('energy_record', function (Blueprint $table) {
                $table->unsignedTinyInteger('comparable')->nullable();
            });
        }
        if (!Schema::hasColumn('energy_record', 'reading_diff')) {
            Schema::table('energy_record', function (Blueprint $table) {
                $table->decimal('reading_diff',18,3)->nullable();
            });
        }
        if (!Schema::hasColumn('energy_record', 'batch_reference')) {
            Schema::table('energy_record', function (Blueprint $table) {
                $table->string('batch_reference',80)->nullable();
            });
        }
        if (!Schema::hasColumn('energy_record', 'entry_key')) {
            Schema::table('energy_record', function (Blueprint $table) {
                $table->string('entry_key',60)->nullable();
                $table->unique('entry_key','uk_energy_record_entry');
            });
        }
        if (!Schema::hasColumn('energy_record', 'updated_by')) {
            Schema::table('energy_record', function (Blueprint $table) {
                $table->string('updated_by',64)->nullable();
            });
        }
        if (!Schema::hasColumn('energy_record', 'updated_at')) {
            Schema::table('energy_record', function (Blueprint $table) {
                $table->dateTime('updated_at')->nullable();
            });
        }
        if (!Schema::hasColumn('labor_record', 'entry_key')) {
            Schema::table('labor_record', function (Blueprint $table) {
                $table->string('entry_key',60)->nullable();
                $table->unique('entry_key','uk_labor_record_entry');
            });
        }
        if (!Schema::hasColumn('labor_record', 'updated_by')) {
            Schema::table('labor_record', function (Blueprint $table) {
                $table->string('updated_by',64)->nullable();
            });
        }
        if (!Schema::hasColumn('labor_record', 'updated_at')) {
            Schema::table('labor_record', function (Blueprint $table) {
                $table->dateTime('updated_at')->nullable();
            });
        }
        if (!Schema::hasColumn('equipment_record', 'remark')) {
            Schema::table('equipment_record', function (Blueprint $table) {
                $table->string('remark',500)->nullable();
            });
        }
        if (!Schema::hasColumn('equipment_record', 'batch_reference')) {
            Schema::table('equipment_record', function (Blueprint $table) {
                $table->string('batch_reference',80)->nullable();
            });
        }
        if (!Schema::hasColumn('equipment_record', 'entry_key')) {
            Schema::table('equipment_record', function (Blueprint $table) {
                $table->string('entry_key',60)->nullable();
                $table->unique('entry_key','uk_equipment_record_entry');
            });
        }
        if (!Schema::hasColumn('equipment_record', 'updated_by')) {
            Schema::table('equipment_record', function (Blueprint $table) {
                $table->string('updated_by',64)->nullable();
            });
        }
        if (!Schema::hasColumn('equipment_record', 'updated_at')) {
            Schema::table('equipment_record', function (Blueprint $table) {
                $table->dateTime('updated_at')->nullable();
            });
        }
        if (!Schema::hasColumn('sanitation_record', 'entry_key')) {
            Schema::table('sanitation_record', function (Blueprint $table) {
                $table->string('entry_key',60)->nullable();
                $table->unique('entry_key','uk_sanitation_record_entry');
            });
        }
        if (!Schema::hasColumn('sanitation_record', 'updated_by')) {
            Schema::table('sanitation_record', function (Blueprint $table) {
                $table->string('updated_by',64)->nullable();
            });
        }
        if (!Schema::hasColumn('sanitation_record', 'updated_at')) {
            Schema::table('sanitation_record', function (Blueprint $table) {
                $table->dateTime('updated_at')->nullable();
            });
        }
        if (!Schema::hasColumn('invoice_record', 'attachment_path')) {
            Schema::table('invoice_record', function (Blueprint $table) {
                $table->string('attachment_path',255)->nullable();
            });
        }
        if (!Schema::hasColumn('invoice_record', 'entry_key')) {
            Schema::table('invoice_record', function (Blueprint $table) {
                $table->string('entry_key',60)->nullable();
                $table->unique('entry_key','uk_invoice_record_entry');
            });
        }
        if (!Schema::hasColumn('invoice_record', 'updated_by')) {
            Schema::table('invoice_record', function (Blueprint $table) {
                $table->string('updated_by',64)->nullable();
            });
        }
        if (!Schema::hasColumn('invoice_record', 'updated_at')) {
            Schema::table('invoice_record', function (Blueprint $table) {
                $table->dateTime('updated_at')->nullable();
            });
        }
    }
    public function down(): void
    {
        // The migration may reuse records which predate this delivery.
        throw new \RuntimeException('Non-destructive ledger migration; restore a verified backup rather than dropping existing records.');
    }
};
