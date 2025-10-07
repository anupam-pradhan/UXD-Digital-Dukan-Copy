<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Illuminate\Cache\TaggableStore;
use Illuminate\Cache\RedisStore;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;

class CacheApiResponse
{
    protected int $ttl = 300;

    protected static function supportsTags(): bool
    {
        return Cache::getStore() instanceof TaggableStore;
    }

    protected static function resolveSlug(Request $request): ?string
    {
        $route = $request->route();
        if (!$route) return null;
        $params = is_array($route) ? [] : $route->parameters();
        foreach (['slug','username','customer','customer_slug'] as $k) {
            if (!empty($params[$k])) return (string) $params[$k];
        }
        return null;
    }

    /** NEW: build a host-agnostic, stable key (path + sorted query) */
    /** Build a host-agnostic, stable key (path + sorted/cleaned query) */
    protected static function buildStableKey(Request $request, ?string $slug): string
    {
        // Path only (no scheme/host/port); normalized without trailing slash noise
        $path = '/'.ltrim($request->decodedPath(), '/');

        // Start with query array
        $q = $request->query();

        // Remove non-content & marketing params that vary by client
        unset($q['cache_clear'], $q['_'], $q['cb'], $q['ts'], $q['v'], $q['ver']);
        foreach (array_keys($q) as $k) {
            if (stripos($k, 'utm_') === 0) unset($q[$k]);
            if (in_array($k, ['fbclid','gclid','msclkid','yclid'], true)) unset($q[$k]);
        }

        // Recursively ksort for deterministic encoding
        $sort = function (&$arr) use (&$sort) {
            if (!is_array($arr)) return;
            ksort($arr);
            foreach ($arr as &$v) $sort($v);
        };
        $sort($q);

        // RFC3986 encoding for stable string
        $queryString = http_build_query($q, '', '&', PHP_QUERY_RFC3986);

        $fingerprint = $path . ($queryString !== '' ? '?' . $queryString : '');
        $hash = sha1($fingerprint);

        $ns = $slug ? "customer:{$slug}" : "customer:global";
        return "{$ns}:api_cache:{$hash}";
    }


    /** Per-customer clear (unchanged from your last version) */
    public static function clearForSlug(string $slug): void
    {
        $tag = "customer:{$slug}";
        $namespacedRaw = "customer:{$slug}:api_cache:";

        $store = Cache::getStore();
        if ($store instanceof TaggableStore) {
            Cache::tags([$tag])->flush();
            return;
        }

        // DB table clear by pattern, if cache table exists
        if (Schema::hasTable('cache')) {
            $prefix = (string) config('cache.prefix', config('app.name', 'laravel'));
            $base   = rtrim($prefix, ':');
            $cands  = array_unique([$base, "{$base}:", '']);

            DB::table('cache')
              ->where(function ($q) use ($cands, $namespacedRaw) {
                  foreach ($cands as $p) {
                      $q->orWhere('key', 'like', "{$p}{$namespacedRaw}%");
                  }
              })
              ->delete();
            return;
        }

        // Redis (no tags): SCAN + DEL
        if ($store instanceof RedisStore) {
            $prefix = (function () use ($store) {
                try {
                    $ref = new \ReflectionClass($store);
                    if ($ref->hasProperty('prefix')) {
                        $p = $ref->getProperty('prefix'); $p->setAccessible(true);
                        return (string) $p->getValue($store) ?: '';
                    }
                } catch (\Throwable $e) {}
                return (string) config('cache.prefix', config('app.name', 'laravel'));
            })();

            $base = rtrim($prefix, ':');
            $cands = array_unique([$base, "{$base}:", '']);

            try {
                foreach ($cands as $p) {
                    $cursor = null;
                    $pattern = "{$p}{$namespacedRaw}*";
                    do {
                        [$cursor, $keys] = Redis::scan($cursor ?? 0, 'MATCH', $pattern, 'COUNT', 1000);
                        if (!empty($keys)) Redis::del($keys);
                    } while ($cursor !== 0 && $cursor !== '0');
                }
            } catch (\Throwable $e) {
                // optional log
            }
        }
    }

    public function handle(Request $request, Closure $next): Response
    {
        if (strtoupper($request->method()) !== 'GET') {
            return $next($request);
        }

        $slug = self::resolveSlug($request);

        if ($slug && $request->boolean('cache_clear')) {
            self::clearForSlug($slug);
        }

        // Use normalized key + capture diagnostics
        $norm = self::normalizeForKey($request, $slug);
        $key  = $norm['key'];
        $tag  = $slug ? "customer:{$slug}" : null;

        $payload = $tag && self::supportsTags()
            ? Cache::tags([$tag])->get($key)
            : Cache::get($key);

        if (is_array($payload) && array_key_exists('content', $payload)) {
            $status  = $payload['status']  ?? 200;
            $headers = $payload['headers'] ?? [];
            $headers['X-Cache-Hit'] = 'true';
            $response = new Response($payload['content'], $status, $headers);
            self::attachDebug($response, $norm, 'HIT');
            return $response;
        }

        /** @var \Symfony\Component\HttpFoundation\Response $response */
        $response = $next($request);

        if ($response->isSuccessful()) {
            $storePayload = [
                'status'  => $response->getStatusCode(),
                'headers' => $response->headers->all(),
                'content' => $response->getContent(),
            ];

            if ($tag && self::supportsTags()) {
                Cache::tags([$tag])->put($key, $storePayload, $this->ttl);
            } else {
                Cache::put($key, $storePayload, $this->ttl);
            }
        }

        self::attachDebug($response, $norm, 'MISS');
        return $response;
    }















    // inside the class:

    /** Central place to normalize path+query and build the key */
    protected static function normalizeForKey(Request $request, ?string $slug): array
    {
        // 1) PATH: host-agnostic, collapse multiple slashes, drop trailing slash (except '/')
        $path = '/'.ltrim($request->decodedPath(), '/');
        $path = preg_replace('#/+#', '/', $path);        // collapse // to /
        if ($path !== '/') $path = rtrim($path, '/');    // remove trailing slash

        // 2) QUERY: copy, drop noise, canonicalize
        $excluded = ['cache_clear','_','cb','ts','t','_t','_ts','v','ver','nocache','noCache'];
        $excludedPrefixes = ['utm_'];
        $excludedExact = ['fbclid','gclid','msclkid','yclid'];

        $q = $request->query();

        foreach (array_keys($q) as $k) {
            if (in_array($k, $excluded, true)) { unset($q[$k]); continue; }
            if (in_array($k, $excludedExact, true)) { unset($q[$k]); continue; }
            foreach ($excludedPrefixes as $p) {
                if (stripos($k, $p) === 0) { unset($q[$k]); continue 2; }
            }
            // Drop empty values ('' or null) to avoid '?foo=' vs no 'foo'
            if ($q[$k] === '' || $q[$k] === null) { unset($q[$k]); }
        }

        // Canonical booleans: 'true'/'false' -> '1'/'0'
        $canon = function (&$v) use (&$canon) {
            if (is_array($v)) { ksort($v); foreach ($v as &$vv) $canon($vv); return; }
            if (is_bool($v)) { $v = $v ? '1' : '0'; return; }
            if (is_string($v)) {
                $lv = strtolower($v);
                if ($lv === 'true')  { $v = '1'; return; }
                if ($lv === 'false') { $v = '0'; return; }
            }
        };
        ksort($q);
        foreach ($q as &$v) $canon($v);

        // RFC3986 encoding for deterministic string
        $queryString = http_build_query($q, '', '&', PHP_QUERY_RFC3986);

        $fingerprint = $path . ($queryString !== '' ? '?' . $queryString : '');
        $hash = sha1($fingerprint);

        $ns = $slug ? "customer:{$slug}" : "customer:global";
        $key = "{$ns}:api_cache:{$hash}";

        return [
            'path'         => $path,
            'query_raw'    => $request->getQueryString() ?? '',
            'query_norm'   => $q,
            'query_string' => $queryString,
            'fingerprint'  => $fingerprint,
            'key'          => $key,
            'ns'           => $ns,
            'slug'         => $slug,
            'excluded'     => array_merge($excluded, $excludedExact),
            'debug_id'     => Str::uuid()->toString(),
        ];
    }

    /** Attach debug headers (and optional logs) so you can compare across clients */
    protected static function attachDebug(Response $response, array $norm, string $stage): void
    {
        // Toggle headers/logging with env flags
        $sendHeaders = (bool) env('API_CACHE_DEBUG_HEADERS', true);
        $writeLogs   = (bool) env('API_CACHE_DEBUG_LOG', false);

        if ($sendHeaders) {
            $response->headers->set('X-Cache-Key', $norm['key']);
            $response->headers->set('X-Cache-Debug-Id', $norm['debug_id']);
            $response->headers->set('X-Cache-Stage', $stage); // "HIT" or "MISS"
            $response->headers->set('X-Cache-Path', $norm['path']);
            $response->headers->set('X-Cache-Query-String', $norm['query_string']);
            // keep these shorter; comment out if too verbose:
            // $response->headers->set('X-Cache-Fingerprint', $norm['fingerprint']);
            // $response->headers->set('X-Cache-Excluded', implode(',', $norm['excluded']));
        }

        if ($writeLogs) {
            Log::info('api_cache_debug', [
                'id'          => $norm['debug_id'],
                'stage'       => $stage, // HIT/MISS
                'slug'        => $norm['slug'],
                'ns'          => $norm['ns'],
                'key'         => $norm['key'],
                'path'        => $norm['path'],
                'query_raw'   => $norm['query_raw'],
                'query_norm'  => $norm['query_norm'],
                'query_str'   => $norm['query_string'],
                'fingerprint' => $norm['fingerprint'],
                'agent'       => request()->header('User-Agent'),
            ]);
        }
    }

}
