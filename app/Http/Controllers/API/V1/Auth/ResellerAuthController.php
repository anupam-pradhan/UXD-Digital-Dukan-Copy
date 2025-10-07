<?php

namespace App\Http\Controllers\API\V1\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Spatie\Permission\Traits\HasRoles;

class ResellerAuthController extends Authenticatable
{
    use HasRoles;

    protected $guard_name = 'reseller';
    protected $fillable = ['name', 'email', 'password'];

    //
    public function login(Request $request)
    {
        $reseller = Reseller::where('email', $request->email)->first();

        if (!$reseller || !Hash::check($request->password, $reseller->password)) {
            return response()->json(['error' => 'Invalid credentials'], 401);
        }

        $token = $reseller->createToken('reseller-token')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => $reseller
        ]);
    }

}
