<?php

namespace App\Models\Biscuit;

use Illuminate\Database\Eloquent\Model;

class SalesOrder extends Model
{
    protected $table = 'sales_order';

    public const PENDING = 1;
    public const PARTIAL = 2;
    public const COMPLETED = 3;
    public const CANCELLED = 4;
    public const STATUS_LABELS = [
        1 => '待发货', 2 => '部分发货', 3 => '已完成', 4 => '取消',
    ];

    protected $fillable = [
        'order_no',
        'customer_name',
        'customer_phone',
        'customer_address',
        'channel',
        'external_order_no',
        'ordered_at',
        'due_date',
        'total_amount',
        'status',
        'remark',
        'operator_id',
    ];

    protected $casts = [
        'ordered_at' => 'datetime',
        'due_date' => 'date:Y-m-d',
        'total_amount' => 'decimal:2',
        'status' => 'integer',
        'operator_id' => 'integer',
    ];

    public function items()
    {
        return $this->hasMany(SalesOrderItem::class, 'order_id');
    }

    public function inbounds()
    {
        return $this->hasMany(MaterialInbound::class, 'order_id');
    }
}
