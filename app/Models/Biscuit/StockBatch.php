<?php

namespace App\Models\Biscuit;

use Illuminate\Database\Eloquent\Model;

class StockBatch extends Model
{
    protected $table = 'stock_batch';

    public const RAW = 1;
    public const SEMI_FINISHED = 2;
    public const FINISHED = 3;
    public const PACKAGING = 4;
    public const SOURCE_INBOUND = 1;
    public const SOURCE_PRODUCTION = 2;
    public const SOURCE_TRANSFER = 3;
    public const PENDING_QUALITY = 0;
    public const AVAILABLE = 1;
    public const UNAVAILABLE = 2;
    public const VALID = 1;
    public const REVERSED = 2;
    public const QUALITY_LABELS = [0 => '待核实/隔离', 1 => '可用', 2 => '不可用'];

    protected $fillable = [
        'lot_no',
        'type',
        'source_type',
        'source_id',
        'material_id',
        'product_id',
        'recipe_id',
        'produced_on',
        'expires_on',
        'base_unit',
        'in_qty',
        'remain_qty',
        'in_piece_count',
        'remain_piece_count',
        'packed_box_count',
        'remain_box_count',
        'packed_carton_count',
        'remain_carton_count',
        'quality_status',
        'status',
        'stocked_date',
        'stocked_at',
        'remark',
    ];

    protected $casts = [
        'type' => 'integer',
        'source_type' => 'integer',
        'source_id' => 'integer',
        'material_id' => 'integer',
        'product_id' => 'integer',
        'recipe_id' => 'integer',
        'produced_on' => 'date:Y-m-d',
        'expires_on' => 'date:Y-m-d',
        'in_qty' => 'decimal:3',
        'remain_qty' => 'decimal:3',
        'in_piece_count' => 'integer',
        'remain_piece_count' => 'integer',
        'packed_box_count' => 'integer',
        'remain_box_count' => 'integer',
        'packed_carton_count' => 'integer',
        'remain_carton_count' => 'integer',
        'quality_status' => 'integer',
        'status' => 'integer',
        'stocked_date' => 'date:Y-m-d',
        'stocked_at' => 'datetime',
    ];

    public function material()
    {
        return $this->belongsTo(Material::class, 'material_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function recipe()
    {
        return $this->belongsTo(Recipe::class, 'recipe_id');
    }

    public function logs()
    {
        return $this->hasMany(StockLog::class, 'stock_id');
    }
}
