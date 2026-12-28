<?php

namespace App\Models\Biscuit;

use Illuminate\Database\Eloquent\Model;

class Material extends Model
{
    protected $table = 'material';

    public const FOOD = 1;
    public const PACKAGING = 2;
    public const ENABLED = 1;

    protected $fillable = [
        'code',
        'name',
        'type',
        'category_name',
        'spec',
        'base_unit',
        'status',
        'remark',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'type' => 'integer',
        'status' => 'integer',
    ];

    public function inbounds()
    {
        return $this->hasMany(MaterialInbound::class, 'material_id');
    }

    public function stocks()
    {
        return $this->hasMany(StockBatch::class, 'material_id');
    }
}
