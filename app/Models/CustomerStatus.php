<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CustomerStatus extends Model
{
    //

    protected $table = 'customer_statuses';
    protected $primaryKey = 'customer_id';
    public $incrementing = false;
    protected $keyType = 'int';
    protected $fillable = ['customer_id','disposition','remark'];
}
