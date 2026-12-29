<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{Schema,DB};

return new class extends Migration {
    public function up(): void
    {
        foreach(['production_batch'=>['id','snapshot_version','packed_pieces','photo_groups','process_data'],'production_input'=>['production_id','stock_id','inbound_id','stage','weigh_key'],'stock_batch'=>['id','source_id','source_type','in_piece_count'],'material_inbound'=>['id','photo_paths','manufactured_on'],'shipment_item'=>['production_id','stock_id','shipment_id','piece_count'],'quality_inspection'=>['production_id','stock_id','result']] as $table=>$cols){
            if(!Schema::hasTable($table)||!Schema::hasColumns($table,$cols))throw new \RuntimeException('Install accepted phases 1-6 first: '.$table);
        }
        $expected=[
            'product_unit'=>['id','production_id','stock_id','product_id','piece_no','current_slot','trace_code','status','replaces_id','print_count','last_printed_at','activated_at','activated_by','voided_at','voided_by','void_reason','created_by','created_at','updated_at'],
            'trace_event'=>['id','entry_key','request_hash','production_id','action','unit_ids','detail','reason','actor','created_at']
        ];
        foreach($expected as $table=>$cols)if(Schema::hasTable($table)&&!Schema::hasColumns($table,$cols))
            throw new \RuntimeException('Existing legacy '.$table.' is incompatible. Preserve records; provide SHOW CREATE TABLE before a reviewed migration.');
        if(!Schema::hasColumn('production_batch','trace_publication'))Schema::table('production_batch',fn(Blueprint $t)=>$t->json('trace_publication')->nullable());
        if(!Schema::hasTable('product_unit'))Schema::create('product_unit',function(Blueprint $t){
            $t->engine='InnoDB';$t->charset='utf8mb4';$t->bigIncrements('id');
            $t->unsignedBigInteger('production_id')->index();$t->unsignedBigInteger('stock_id')->index();$t->unsignedBigInteger('product_id')->index();
            $t->unsignedInteger('piece_no');$t->unsignedInteger('current_slot')->nullable();
            $t->string('trace_code',32)->unique();$t->unsignedTinyInteger('status')->default(0); // 0 pending, 1 active, 2 void
            $t->unsignedBigInteger('replaces_id')->nullable()->unique();$t->unsignedInteger('print_count')->default(0);
            $t->dateTime('last_printed_at')->nullable();$t->dateTime('activated_at')->nullable();$t->string('activated_by',64)->nullable();
            $t->dateTime('voided_at')->nullable();$t->string('voided_by',64)->nullable();$t->string('void_reason',500)->nullable();
            $t->string('created_by',64);$t->timestamps();
            $t->unique(['production_id','current_slot'],'uk_trace_current_slot');
            $t->index(['production_id','piece_no']);$t->index(['production_id','status']);
        });
        if(!Schema::hasTable('trace_event'))Schema::create('trace_event',function(Blueprint $t){
            $t->engine='InnoDB';$t->charset='utf8mb4';$t->bigIncrements('id');
            $t->string('entry_key',26)->unique();$t->string('request_hash',64);
            $t->unsignedBigInteger('production_id')->index();$t->string('action',20);
            $t->json('unit_ids');$t->json('detail')->nullable();$t->string('reason',500)->nullable();
            $t->string('actor',64);$t->dateTime('created_at')->useCurrent();
        });
        if(DB::connection()->getDriverName()==='mysql'){
            foreach(['product_unit'=>[['trace_code'],['production_id','current_slot'],['replaces_id']],'trace_event'=>[['entry_key']]] as $table=>$sets){
                $indexes=collect(DB::select('SHOW INDEX FROM '.DB::connection()->getQueryGrammar()->wrapTable($table)))->groupBy('Key_name');
                foreach($sets as $cols)if(!$indexes->contains(fn($g)=>(int)$g->first()->Non_unique===0&&$g->every(fn($r)=>$r->Sub_part===null)&&$g->sortBy('Seq_in_index')->pluck('Column_name')->values()->all()===$cols))
                    throw new \RuntimeException('Missing unique index '.$table.': '.implode(',',$cols));
            }
        }
    }
    public function down(): void {throw new \RuntimeException('Trace identities and audit history must not be deleted. Restore a verified backup.');}
};
