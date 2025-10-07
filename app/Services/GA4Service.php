<?php

namespace App\Services;

use Exception;
use Illuminate\Support\Facades\Cache;

class GA4Service
{
    private array $creds;
    private ?string $accessToken = null;
    private int $tokenExpiry = 0;
    private string $propertyId;

    public function __construct(string $credentialsFilePath, string $propertyId)
    {
        if (!file_exists($credentialsFilePath)) {
            throw new Exception("Credentials file not found: $credentialsFilePath");
        }

        $this->creds = json_decode(file_get_contents($credentialsFilePath), true);
        if (!isset($this->creds['client_email'], $this->creds['private_key'])) {
            throw new Exception("Invalid service account credentials.");
        }

        $this->propertyId = $propertyId;
    }

    private function base64UrlEncode(string $data): string
    {
        $b64 = base64_encode($data);
        return str_replace(['+', '/', '='], ['-', '_', ''], $b64);
    }

    private function getAccessToken(): string
    {
        $cacheKey = 'ga4_access_token';
        if ($token = Cache::get($cacheKey)) {
            return $token;
        }

        $now = time();
        $header = ['alg' => 'RS256', 'typ' => 'JWT'];
        $payload = [
            'iss'   => $this->creds['client_email'],
            'scope' => 'https://www.googleapis.com/auth/analytics.readonly',
            'aud'   => 'https://oauth2.googleapis.com/token',
            'iat'   => $now,
            'exp'   => $now + 3600
        ];

        $headerEnc = $this->base64UrlEncode(json_encode($header));
        $payloadEnc = $this->base64UrlEncode(json_encode($payload));
        $unsigned = $headerEnc . '.' . $payloadEnc;

        openssl_sign($unsigned, $signature, $this->creds['private_key'], OPENSSL_ALGO_SHA256);
        $sigEnc = $this->base64UrlEncode($signature);
        $jwt = $unsigned . '.' . $sigEnc;

        $post = [
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion'  => $jwt
        ];

        $ch = curl_init('https://oauth2.googleapis.com/token');
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $resp = curl_exec($ch);
        if ($resp === false) {
            throw new Exception('Error fetching access token: ' . curl_error($ch));
        }
        curl_close($ch);

        $data = json_decode($resp, true);
        if (!isset($data['access_token'])) {
            throw new Exception("Invalid token response: $resp");
        }

        Cache::put($cacheKey, $data['access_token'], $data['expires_in'] - 30);

        return $data['access_token'];
    }

    public function runReport(
        string $startDate = '7daysAgo',
        string $endDate = 'today',
        array $metrics = ['activeUsers'],
        array $dimensions = ['date']
    ): array {
        $token = $this->getAccessToken();
        $url = "https://analyticsdata.googleapis.com/v1beta/properties/{$this->propertyId}:runReport";

        $body = [
            'dateRanges' => [['startDate' => $startDate, 'endDate' => $endDate]],
            'metrics'    => array_map(fn($m) => ['name' => $m], $metrics),
            'dimensions' => array_map(fn($d) => ['name' => $d], $dimensions),
        ];

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            "Authorization: Bearer $token",
            "Content-Type: application/json"
        ]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $resp = curl_exec($ch);
        if ($resp === false) {
            throw new Exception('Error calling runReport: ' . curl_error($ch));
        }
        curl_close($ch);

        $data = json_decode($resp, true);
        if (isset($data['error'])) {
            throw new Exception("GA4 API error: " . json_encode($data['error']));
        }

        return $data;
    }
}
