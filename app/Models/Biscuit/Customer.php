<?php
namespace App\Models\Biscuit;
use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    protected $table = 'biscuit_customer';
    protected $fillable = ['code','name','contact','phone','address','remark','status','created_by','updated_by'];
    protected $casts = ['status'=>'integer'];
}
