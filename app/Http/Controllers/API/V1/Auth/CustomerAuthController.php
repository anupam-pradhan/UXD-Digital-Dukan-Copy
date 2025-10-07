<?php
// app/Http/Controllers/API/V1/Auth/CustomerAuthController.php
namespace App\Http\Controllers\API\V1\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Customer;
use Illuminate\Support\Facades\Hash;
use App\Services\Auth\IssueCustomerTokens;

class CustomerAuthController extends Controller
{
    public function __construct(private IssueCustomerTokens $issuer) {}

    public function login(Request $request)
    {
        $request->validate([
            'phone_number' => ['required', 'digits:10'],
            'password'     => ['required', 'min:6'],
            'slug'         => ['required'],
        ]);

        $user = Customer::where('userphone', $request->phone_number)->where('username', $request->slug)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                'status'  => false,
                'message' => 'Invalid Mobile No or password',
            ], 401);
        }

        // Issue tokens (access + refresh) — already UTC/epoch from the issuer
        $pair = $this->issuer->issuePair($user, $request);

        // Build response (Next.js will set cookies with maxAge from epoch values)
        return response()->json([
            'status'   => true,
            'message'  => 'Login successful',

            // Tokens (epoch seconds are timezone-proof)
            'token'            => $pair['access_token']        ?? null,
            'token_expires'    => $pair['access_expires']      ?? null, // epoch seconds (UTC)
            // Optional pass-through for observability (if your issuer returns these)
            'token_expires_iso'=> $pair['access_expires_iso']  ?? null, // ISO-8601 Z

            'refresh_token'    => $pair['refresh_token']       ?? null,
            'refresh_expires'  => $pair['refresh_expires']     ?? null, // epoch seconds (UTC)
            'refresh_expires_iso' => $pair['refresh_expires_iso'] ?? null, // ISO-8601 Z

            // Minimal, safe user payload
            'user' => $user->makeHidden([
                'password', 'created_at', 'updated_at', 'deleted_at', 'remember_token',
            ]),
        ])->header('Authorization', 'Bearer ' . ($pair['access_token'] ?? ''));
    }
}
