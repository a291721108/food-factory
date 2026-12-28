<?php

namespace App\Models\Biscuit;

use Illuminate\Database\Eloquent\Model;

class Recipe extends Model
{
    protected $table = 'recipe';


    protected $fillable = [
        'recipe_code',
        'version',
        'flavor',
        'name',
        'formula_json',
        'status',
    ];

    protected $casts = [
        'formula_json' => 'array',
        'status' => 'integer',
    ];
}
