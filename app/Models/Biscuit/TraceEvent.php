<?php
namespace App\Models\Biscuit;

use Illuminate\Database\Eloquent\Model;

class TraceEvent extends Model
{
    protected $table='trace_event';
    public $timestamps=false;
    protected $fillable=['entry_key','request_hash','production_id','action','unit_ids','detail','reason','actor','created_at'];
    protected $casts=['unit_ids'=>'array','detail'=>'array'];
    public const ACTIONS=['generate'=>'批量生成','print'=>'发出打印页','activate'=>'确认贴码','void'=>'作废','replace'=>'补发新码','publish'=>'更新公开内容','unpublish'=>'撤回公开内容'];
}
