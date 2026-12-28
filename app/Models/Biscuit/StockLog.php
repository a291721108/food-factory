<?php

namespace App\Models\Biscuit;

use Illuminate\Database\Eloquent\Model;

class StockLog extends Model
{
    protected $table = 'stock_log';
    public const UPDATED_AT = null;


    protected $fillable = [
        'stock_id',
        'op_key',
        'biz_type',
        'biz_id',
        'change_qty',
        'before_qty',
        'after_qty',
        'change_piece_count',
        'before_piece_count',
        'after_piece_count',
        'before_box_count',
        'after_box_count',
        'before_carton_count',
        'after_carton_count',
        'business_date',
        'business_at',
        'remark',
        'operator_id',
    ];

    protected $casts = [
        'stock_id' => 'integer',
        'biz_id' => 'integer',
        'change_qty' => 'decimal:3',
        'before_qty' => 'decimal:3',
        'after_qty' => 'decimal:3',
        'change_piece_count' => 'integer',
        'before_piece_count' => 'integer',
        'after_piece_count' => 'integer',
        'before_box_count' => 'integer',
        'after_box_count' => 'integer',
        'before_carton_count' => 'integer',
        'after_carton_count' => 'integer',
        'business_date' => 'date:Y-m-d',
        'business_at' => 'datetime',
        'operator_id' => 'integer',
    ];

    public function stock()
    {
        return $this->belongsTo(StockBatch::class, 'stock_id');
    }
}
