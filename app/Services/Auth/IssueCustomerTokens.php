<?php
// app/Services/Auth/IssueCustomerTokens.php
namespace App\Services\Auth;

use App\Models\Customer;
use App\Models\CustomerRefreshToken;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Carbon\CarbonImmutable;   // ⬅ use immutable UTC times
use Carbon\CarbonInterface;

class IssueCustomerTokens
{
    /**
     * Issue a short-lived access token (Sanctum PAT) and a rotating refresh token.
     * All timestamps are computed from a single UTC "now" to avoid drift.
     *
     * Returns:
     *  - access_token        string
     *  - access_expires      int    (epoch seconds, UTC)
     *  - access_expires_iso  string (ISO8601 Z, optional for debugging)
     *  - refresh_token       string (raw, unhashed)
     *  - refresh_expires     int    (epoch seconds, UTC)
     *  - refresh_expires_iso string (ISO8601 Z, optional)
     */
    public function issuePair(Customer $customer, Request $request): array
    {
        // ---- Configurable TTLs ----
        $accessTtlMinutes  = 43200;  // 15 minutes access
        $refreshTtlDays    = 30;  // 30 days refresh

        // Single UTC "now" to keep everything consistent
        $nowUtc            = CarbonImmutable::now('UTC');

        // Compute expiries once from the same "now"
        $accessExpiresAt   = $nowUtc->addMinutes($accessTtlMinutes); // CarbonImmutable UTC
        $refreshExpiresAt  = $nowUtc->addDays($refreshTtlDays);      // CarbonImmutable UTC

        // Sanctum createToken accepts CarbonInterface for expiresAt
        $accessToken = $customer->createToken(
            name: 'customer-access',
            abilities: ['*'],
            expiresAt: $accessExpiresAt // UTC CarbonImmutable (implements CarbonInterface)
        )->plainTextToken;

        // Rotating refresh token (store only the hash)
        $refreshRaw  = Str::random(64);
        $refreshHash = hash('sha256', $refreshRaw);

        CustomerRefreshToken::create([
            'customer_id' => $customer->id,
            'token_hash'  => $refreshHash,
            'user_agent'  => substr((string) $request->userAgent(), 0, 255),
            'ip'          => (string) $request->ip(),
            'expires_at'  => $refreshExpiresAt, // store in UTC
            // optionally add a jti/uuid column if you want stricter rotation tracking
        ]);

        // Return epoch seconds (timezone-proof). ISO fields are optional/debug.
        return [
            'access_token'        => $accessToken,
            'access_expires'      => $accessExpiresAt->timestamp,
            'access_expires_iso'  => $accessExpiresAt->toIso8601String(), // optional

            'refresh_token'       => $refreshRaw,
            'refresh_expires'     => $refreshExpiresAt->timestamp,
            'refresh_expires_iso' => $refreshExpiresAt->toIso8601String(), // optional
        ];
    }
}
