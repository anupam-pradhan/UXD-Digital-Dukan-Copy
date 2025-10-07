<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class ProductDetails extends Model
{
    //

    protected $fillable = [
        'product_id',
        'image',      // optimized URL (q_auto,f_auto)
        'public_id',  // Cloudinary public_id for delete/replace
        'sort_order',
        'is_primary',
    ];

    protected $casts = [
        'is_primary' => 'boolean',
        'sort_order' => 'integer',
    ];

    protected $appends = ['thumb_url', 'blur_url'];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    // public function getThumbUrlAttribute()
    // {
    //     if (!$this->image) {
    //         return null;
    //     }

    //     // Extract Cloudinary base + version + public_id
    //     // Example: https://res.cloudinary.com/.../upload/q_auto,f_auto,c_limit,w_1600/v1755780638/UXD-DIGITAL-DUKAAN/...jpg
    //     $url = $this->image;
    //     $parts = explode('/upload/', $url);
    //     if (count($parts) !== 2) return $url;

    //     $base = $parts[0] . '/upload';  // https://res.cloudinary.com/.../upload
    //     $rest = $parts[1];              // q_auto,f_auto,c_limit,w_1600/vXXXX/...

    //     // Strip old transforms (before /v...)
    //     $segments = explode('/', $rest, 2);
    //     $publicPart = $segments[1] ?? $rest; // vXXXX/...public_id...

    //     // New thumb version (300x300, cropped fill)
    //     return $base . '/c_fill,w_300,h_300,q_auto,f_auto/' . $publicPart;
    // }

    // public function getBlurUrlAttribute()
    // {
    //     if (!$this->image) {
    //         return null;
    //     }

    //     $url = $this->image;
    //     $parts = explode('/upload/', $url);
    //     if (count($parts) !== 2) return $url;

    //     $base = $parts[0] . '/upload';
    //     $segments = explode('/', $parts[1], 2);
    //     $publicPart = $segments[1] ?? $parts[1];

    //     // Very small, blurred version for LQIP
    //     return $base . '/w_20,e_blur:2000,q_auto,f_auto/' . $publicPart;
    // }






    public function getThumbUrlAttribute(): ?string
    {
        $img = (string)($this->image ?? '');

        // 1) If it's picsum.photos, generate a thumbnail variant (e.g. 300x300).
        if ($img !== '') {
            $u = @parse_url($img);
            $host = strtolower($u['host'] ?? '');

            if ($host === 'picsum.photos') {
                // Keep seed/id path, force dims 300x300 for a thumb
                $path = trim((string)($u['path'] ?? ''), '/');
                $parts = $path === '' ? [] : explode('/', $path);
                $n = count($parts);

                if ($n >= 2 && ctype_digit($parts[$n - 1]) && ctype_digit($parts[$n - 2])) {
                    $parts[$n - 2] = '300';
                    $parts[$n - 1] = '300';
                } else {
                    $parts[] = '300';
                    $parts[] = '300';
                }

                // Preserve query params if any
                $qs = $u['query'] ?? '';
                return 'https://picsum.photos/' . implode('/', $parts) . ($qs ? ('?' . $qs) : '');
            }
        }

        // 2) Otherwise, S3 logic (same as blur).
        $key = $this->public_id ?: null;

        if (!$key && $img !== '') {
            $p = @parse_url($img);
            $key = isset($p['path']) ? ltrim($p['path'], '/') : null;

            $prefix = strtolower((string)config('filesystems.disks.s3.prefix', ''));
            if ($prefix && $key && str_starts_with(strtolower($key), $prefix . '/')) {
                $key = substr($key, strlen($prefix) + 1);
            }
        }

        if (!$key) return null;

        $dot  = strrpos($key, '.');
        $base = $dot !== false ? substr($key, 0, $dot) : $key;

        // Normalize accidental backslashes
        $base = preg_replace('/[\\\\]+/', '/', $base);

        return Storage::disk('s3')->url($base . '.thumb.jpg');
    }


    public function getBlurUrlAttribute(): ?string
    {
        $img = (string)($this->image ?? '');

        // 1) If it's picsum.photos, build a tiny blurred placeholder and return.
        if ($img !== '') {
            $u = @parse_url($img);
            $host = strtolower($u['host'] ?? '');

            if ($host === 'picsum.photos') {
                // Keep seed/id path, force tiny dims 24x24, ensure blur
                $path = trim((string)($u['path'] ?? ''), '/');
                $parts = $path === '' ? [] : explode('/', $path);
                $n = count($parts);

                // If path already ends with /{w}/{h}, replace them; else append.
                if ($n >= 2 && ctype_digit($parts[$n - 1]) && ctype_digit($parts[$n - 2])) {
                    $parts[$n - 2] = '24';
                    $parts[$n - 1] = '24';
                } else {
                    $parts[] = '24';
                    $parts[] = '24';
                }

                // Preserve existing query; ensure a strong blur
                $q = [];
                if (!empty($u['query'])) {
                    parse_str($u['query'], $q);
                }
                $q['blur'] = max((int)($q['blur'] ?? 0), 2);

                $qs = http_build_query($q);
                return 'https://picsum.photos/' . implode('/', $parts) . ($qs ? ('?' . $qs) : '');
            }
        }

        // 2) Otherwise, your original S3 logic — untouched.
        $key = $this->public_id ?: null;

        if (!$key && $img !== '') {
            $p = @parse_url($img);
            $key = isset($p['path']) ? ltrim($p['path'], '/') : null;

            $prefix = strtolower((string)config('filesystems.disks.s3.prefix', ''));
            if ($prefix && $key && str_starts_with(strtolower($key), $prefix . '/')) {
                $key = substr($key, strlen($prefix) + 1);
            }
        }

        if (!$key) return null;

        $dot  = strrpos($key, '.');
        $base = $dot !== false ? substr($key, 0, $dot) : $key;

        // Normalize any accidental backslashes before composing the URL
        $base = preg_replace('/[\\\\]+/', '/', $base);

        return Storage::disk('s3')->url($base . '.blur.webp');
    }

}
