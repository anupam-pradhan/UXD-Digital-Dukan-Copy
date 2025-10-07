<?php
// app/Http/Controllers/API/V1/Auth/CustomerTokenController.php

namespace App\Http\Controllers\API\V1\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Customer;
use App\Models\CustomerRefreshToken;
use App\Services\Auth\IssueCustomerTokens;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache; // ← NEW
use Carbon\CarbonImmutable;

class CustomerTokenController extends Controller
{
    public function __construct(private IssueCustomerTokens $issuer) {}

    // Keep grace and cache TTL aligned so stragglers can be served the same pair
    private const GRACE_SECONDS       = 20; // was 30; align with client window / cache TTL
    private const CACHE_TTL_SECONDS   = 20;

    public function refresh(Request $request)
    {
        $request->validate(['refresh_token' => ['required','string']]);

        $hash   = hash('sha256', $request->refresh_token);
        $nowUtc = CarbonImmutable::now('UTC');

        // Atomic rotation with clear statuses
        $result = DB::transaction(function () use ($hash, $nowUtc) {
            $probe = CustomerRefreshToken::query()
                ->useWritePdo()
                ->where('token_hash', $hash)
                ->first();

            if (!$probe) {
                Log::warning('refresh_probe_no_hash', ['hash' => $hash]);
                return ['status' => 'missing', 'row' => null];
            }

            if ($probe->used_at !== null) {
                // Grace: treat as already being refreshed by another request very recently
                $grace = $probe->used_at->copy()->utc()->addSeconds(self::GRACE_SECONDS); // ← adjusted
                if ($grace->greaterThan($nowUtc)) {
                    return ['status' => 'recently_used', 'row' => $probe];
                }
                Log::warning('refresh_probe_already_used', [
                    'id' => $probe->id, 'used_at' => $probe->used_at
                ]);
                return ['status' => 'used', 'row' => null];
            }

            if ($probe->expires_at <= $nowUtc) {
                Log::warning('refresh_probe_expired', [
                    'id' => $probe->id, 'expires_at' => $probe->expires_at, 'now' => $nowUtc
                ]);
                return ['status' => 'expired', 'row' => null];
            }

            // Lock and claim
            $tokenRow = CustomerRefreshToken::query()
                ->useWritePdo()
                ->where('id', $probe->id)
                ->whereNull('used_at')
                ->where('expires_at', '>', $nowUtc)
                ->lockForUpdate()
                ->first();

            if (!$tokenRow) {
                Log::warning('refresh_lock_miss', ['id' => $probe->id]);
                return ['status' => 'race_lost', 'row' => null];
            }

            $tokenRow->update(['used_at' => $nowUtc]);
            return ['status' => 'claimed', 'row' => $tokenRow];
        });

        Log::debug('refresh_attempt', ['hash' => $hash, 'status' => $result['status'] ?? null]);

        // Branch on status
        switch ($result['status']) {
            case 'claimed': {
                $row = $result['row'];
                $customer = Customer::find($row->customer_id);
                if (!$customer) {
                    return response()->json(['message' => 'User not found'], 404);
                }
                $pair = $this->issuer->issuePair($customer, $request); // {access_token, access_expires, refresh_token, refresh_expires, ...}
                Log::debug('refresh_issued_new_pair', ['customer_id' => $customer->id]);

                // NEW: cache the pair for this consumed refresh token id
                Cache::put("refresh:last_pair:{$row->id}", $pair, now()->addSeconds(self::CACHE_TTL_SECONDS));

                return response()
                    ->json([
                        'token'               => $pair['access_token']        ?? null,
                        'token_expires'       => $pair['access_expires']      ?? null,
                        'token_expires_iso'   => $pair['access_expires_iso']  ?? null,
                        'refresh_token'       => $pair['refresh_token']       ?? null,
                        'refresh_expires'     => $pair['refresh_expires']     ?? null,
                        'refresh_expires_iso' => $pair['refresh_expires_iso'] ?? null,
                    ])
                    ->header('Authorization', 'Bearer '.($pair['access_token'] ?? ''));
            }

            case 'recently_used': {
                // Another request just consumed this token.
                // Return the same pair (idempotent refresh) if available in cache.
                $row = $result['row'];
                $pair = $row ? Cache::get("refresh:last_pair:{$row->id}") : null;

                if ($pair) {
                    return response()
                        ->json([
                            'token'               => $pair['access_token']        ?? null,
                            'token_expires'       => $pair['access_expires']      ?? null,
                            'token_expires_iso'   => $pair['access_expires_iso']  ?? null,
                            'refresh_token'       => $pair['refresh_token']       ?? null,
                            'refresh_expires'     => $pair['refresh_expires']     ?? null,
                            'refresh_expires_iso' => $pair['refresh_expires_iso'] ?? null,
                            'note'                => 'idempotent_refresh',
                        ])
                        ->header('Authorization', 'Bearer '.($pair['access_token'] ?? ''));
                }

                // Fallback: advise a brief retry if cache missed (rare)
                return response()
                    ->json([
                        'message' => 'Refresh already used very recently',
                        'code'    => 'refresh_already_used_recently'
                    ], 409)
                    ->header('Retry-After', (string) self::GRACE_SECONDS);
            }

            case 'expired':
                return response()->json(['message' => 'Expired refresh token'], 401);

            case 'missing':
            case 'used':
            case 'race_lost':
            default:
                return response()->json(['message' => 'Invalid or already used refresh token'], 401);
        }
    }

    public function logout(Request $request)
    {
        // Revoke current PAT
        $request->user()?->currentAccessToken()?->delete();

        // Optionally revoke a specific refresh token by value
        if ($rt = $request->input('refresh_token')) {
            CustomerRefreshToken::where('token_hash', hash('sha256', $rt))->delete();
        }

        return response()->json(['ok' => true]);
    }

    public function me(Request $r)
    {
        $u = $r->user('customer');
        $u->loadMissing(['roles:id,name,guard_name']);
        $token = $u->currentAccessToken();
        Log::debug("Token", ['token_id' => $token]);

        return response()->json([
            'id'       => $u->id,
            'username' => $u->username,
            'email'    => $u->email,
            'roles'    => $u->roles->pluck('name')->values(),
            'flags'    => [
                'is_customer'  => $u->hasRole('Customer'),
                'is_admin'     => $u->hasAnyRole(['Admin', 'Super Admin']),
                'has_any_role' => $u->roles->isNotEmpty(),
            ],
            'profile'  => [
                'business_name'       => $u->business_name,
                'header_template_id'  => $u->header_template_id,
                'product_template_id' => $u->product_template_id,
                'logo'                => $u->logo,
                'banner_image'        => $u->banner_image,
                'youtube_url'         => $u->youtube_url,
                'pin_home_title'      => $u->pin_home_title,
                'descriptions_page_button_text' => $u->descriptions_page_button_text,
                'descriptions_page_button_active' => $u->descriptions_page_button_active,
            ],
            'token'    => [
                'id'         => $token?->id,
                'name'       => $token?->name,
                'abilities'  => $token?->abilities ?? [],
                // read-only metadata for the UI
                'expires_at' => optional($token?->expires_at)?->copy()?->utc()?->toIso8601String(),
            ],
            'guard'    => 'customer',
        ]);
    }
}
