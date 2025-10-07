<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Spatie\Permission\Traits\HasRoles;
use Laravel\Sanctum\HasApiTokens;

class Reseller extends Authenticatable
{
    use HasRoles, HasApiTokens;

    protected $guard_name = 'reseller';
    protected $fillable = ['name', 'email', 'password'];
}
