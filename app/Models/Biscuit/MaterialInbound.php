<?php

namespace App\Models\Biscuit;

use Illuminate\Database\Eloquent\Model;

class MaterialInbound extends Model
{
    protected $table = 'material_inbound';
    public const UPDATED_AT = null;

    public const VALID = 1;
    public const REVERSED = 2;
    public const SOURCE_PURCHASE = 1;
    public const SOURCE_OPENING = 2;
    public const SOURCE_INTERNAL = 3;

    protected $fillable = [
        'inbound_no',
        'receipt_no',
        'order_id',
        'material_id',
        'supplier_name',
        'manufacturer_name',
        'supplier_batch_no',
        'batch_raw',
        'manufactured_on',
        'expires_on',
        'shelf_life_text',
        'inbound_date',
        'inbound_at',
        'source_type',
        'input_qty',
        'input_unit',
        'required_qty',
        'extra_qty',
        'actual_qty',
        'total_cost',
        'receipt_total_cost',
        'quality_note',
        'report_no',
        'report_url',
        'status',
        'remark',
        'posted_stock', 'material_name_raw', 'quantity_raw', 'stock_snapshot_text', 'stock_snapshot_on', 'report_text', 'void_reason',
        'operator_id',
    ];

    protected $casts = [
        'order_id' => 'integer',
        'material_id' => 'integer',
        'manufactured_on' => 'date:Y-m-d',
        'expires_on' => 'date:Y-m-d',
        'inbound_date' => 'date:Y-m-d',
        'inbound_at' => 'datetime',
        'source_type' => 'integer',
        'input_qty' => 'decimal:3',
        'required_qty' => 'decimal:3',
        'extra_qty' => 'decimal:3',
        'actual_qty' => 'decimal:3',
        'total_cost' => 'decimal:2',
        'receipt_total_cost' => 'decimal:2',
        'status' => 'integer',
        'operator_id' => 'integer',
        'posted_stock' => 'integer',
        'stock_snapshot_on' => 'date:Y-m-d',
    ];

    public function material()
    {
        return $this->belongsTo(Material::class, 'material_id');
    }

    public function order()
    {
        return $this->belongsTo(SalesOrder::class, 'order_id');
    }

    public function stock()
    {
        return $this->hasOne(StockBatch::class, 'source_id')->where('source_type', 1);
    }
}
