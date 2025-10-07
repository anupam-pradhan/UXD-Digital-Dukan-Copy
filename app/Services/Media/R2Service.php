<?php

namespace App\Services\Media;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver as GdDriver;
use Intervention\Image\Drivers\Imagick\Driver as ImagickDriver;
use App\Services\OptimizeImageService;

class R2Service extends OptimizeImageService
{
    protected string $disk = 's3';
    protected ImageManager $im;

    public function __construct()
    {
        $this->im = extension_loaded('imagick')
        ? new ImageManager(new ImagickDriver())
        : new ImageManager(new GdDriver());
    }

    /* -------------------- Prefix / Key helpers -------------------- */

    /** Disk-level prefix (e.g., "UX-DIGITAL-DUKAAN"), without leading/trailing slashes */
    protected function diskPrefix(): string
    {
        return trim((string) config("filesystems.disks.{$this->disk}.prefix", ''), '/');
    }

    /**
     * Normalize any input (tenant key, prefixed key, or full URL) to a
     * tenant-relative key (no disk prefix, no leading slash).
     */
    protected function normalizeKey(string $key): string
    {
        // If a full URL, extract the path first.
        if (preg_match('#^https?://#i', $key)) {
            $parts = parse_url($key);
            $key = $parts['path'] ?? '';
        }

        $key = ltrim($key, '/');
        $prefix = $this->diskPrefix();

        if ($prefix !== '') {
            if ($key === $prefix) return '';
            $withSlash = $prefix . '/';
            if (str_starts_with($key, $withSlash)) {
                return substr($key, strlen($withSlash));
            }
        }
        return $key;
    }

    /** Build a tenant folder WITHOUT disk prefix (adapter adds it automatically) */
    public function buildFolder(string $username, int|string $productId, string $suffix = 'products', string $disk = 's3'): string
    {
        $parts = array_filter([$username, $suffix, $productId], fn ($v) => $v !== null && $v !== '');
        return strtolower(implode('/', array_map(fn ($p) => trim($p, '/'), $parts)));
    }

    /** Always build public URLs via Storage so disk prefix is applied */
    protected function toUrl(string $key): string
    {
        $key = $this->normalizeKey($key);
        $url = Storage::disk($this->disk)->url($key);
        // dd($url);
        return $url;
    }

    protected function objectKey(string $folder, UploadedFile $file, ?string $basename = null): string
    {
        $folder = $this->normalizeKey($folder);
        $ext  = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $name = $basename ? trim($basename) : Str::random(32);
        return trim($folder, '/') . "/{$name}.{$ext}";
    }

    protected function variantKey(string $originalKey, string $suffix, string $ext): string
    {
        $originalKey = $this->normalizeKey($originalKey);
        $dot  = strrpos($originalKey, '.');
        $base = $dot !== false ? substr($originalKey, 0, $dot) : $originalKey;
        return "{$base}.{$suffix}.{$ext}";
    }

    protected function putFile(string $key, string $localPath, ?string $contentType = null): void
    {
        $key = $this->normalizeKey($key);
        $stream = fopen($localPath, 'rb');
        $meta = [
            'CacheControl' => 'public, max-age=31536000, immutable',
        ];
        if ($contentType) $meta['ContentType'] = $contentType;
        Storage::disk($this->disk)->put($key, $stream, $meta);
        if (is_resource($stream)) fclose($stream);
    }

    /* -------------------- Variant creation (thumb, blur) -------------------- */

    protected function makeThumbTemp(string $srcPath, int $maxWidth = 600): string
    {
        $img = $this->im->read($srcPath)->scaleDown($maxWidth, $maxWidth * 2);
        $tmp = tempnam(sys_get_temp_dir(), 'uxd_thumb_') . '.jpg';
        $img->toJpeg(82)->save($tmp);
        return $tmp;
    }

    protected function makeBlurTemp(string $srcPath, int $size = 24): string
    {
        $img = $this->im->read($srcPath)->scale($size, $size)->blur(12);
        $tmp = tempnam(sys_get_temp_dir(), 'uxd_blur_') . '.webp';
        $img->toWebp(40)->save($tmp);
        return $tmp;
    }

    /* -------------------- Convenience (keys/urls) -------------------- */

    /** Return tenant-relative KEYS for original/thumb/blur from a public_id or URL */
    public function keysFor(string $publicIdOrUrl): array
    {
        $orig = $this->normalizeKey($publicIdOrUrl);
        $dot  = strrpos($orig, '.');
        $base = $dot !== false ? substr($orig, 0, $dot) : $orig;

        return [
            'original' => $orig,
            'thumb'    => "{$base}.thumb.jpg",
            'blur'     => "{$base}.blur.webp",
        ];
    }

    /** Return public URLS (with prefix) for original/thumb/blur from a public_id or URL */
    public function urlsFor(string $publicIdOrUrl): array
    {
        $keys = $this->keysFor($publicIdOrUrl);
        return [
            'original' => $this->toUrl($keys['original']),
            'thumb'    => $this->toUrl($keys['thumb']),
            'blur'     => $this->toUrl($keys['blur']),
        ];
    }

    /* -------------------- Public API (CloudinaryService-compatible) -------------------- */

    public function uploadImage(UploadedFile $file, string $folder, array $opts = []): array
    {
        if (!$file->isValid()) {
            throw new RuntimeException('Invalid upload file.');
        }

        // NOTE: you set 800x800 previously; keeping that here by design.
        $optimizedPath = $this->optimizeToTemp($file, [
            'mode'          => 'lossless',
            'max_width'     => 800,
            'max_height'    => 800,
            'jpeg_quality'  => 82,
            'webp_quality'  => 80,
            'png_quantize'  => true,
        ]);

        $publicId = $opts['public_id'] ?? null;
        $origKey  = $this->objectKey($folder, $file, $publicId);
        $thumbKey = $this->variantKey($origKey, 'thumb', 'jpg');
        $blurKey  = $this->variantKey($origKey, 'blur',  'webp');

        $this->putFile($origKey,  $optimizedPath, mime_content_type($optimizedPath) ?: null);

        $thumbTmp = $this->makeThumbTemp($optimizedPath);
        $this->putFile($thumbKey, $thumbTmp, 'image/jpeg'); @unlink($thumbTmp);

        $blurTmp  = $this->makeBlurTemp($optimizedPath);
        $this->putFile($blurKey,  $blurTmp,  'image/webp');  @unlink($blurTmp);

        if ($optimizedPath !== $file->getRealPath()) @unlink($optimizedPath);

        // Return both key and URLs so callers don’t have to recompute.
        $data = [
            'public_id'  => $origKey,                  // tenant-relative key (no prefix)
            'secure_url' => $this->toUrl($origKey),    // public URL with prefix
            'thumb_url'  => $this->toUrl($thumbKey),
            'blur_url'   => $this->toUrl($blurKey),
        ];
        // dd($data);
        return $data;
    }

    public function uploadMany(array $files, string $folder, array $opts = []): array
    {
        $out = [];
        foreach ($files as $f) {
            if ($f instanceof UploadedFile) {
                $out[] = $this->uploadImage($f, $folder, $opts);
            }
        }
        return $out;
    }

    public function replaceImage(string $publicId, UploadedFile $file, array $opts = []): array
    {
        // Keep same logical key; normalize in case a prefixed key or URL was passed.
        $key = $this->normalizeKey($publicId);
        if (!preg_match('/\.[a-z0-9]+$/i', $key)) {
            $folder   = trim(dirname($key), '.');
            $basename = basename($key);
            $key      = $this->objectKey($folder, $file, $basename);
        }

        $optimizedPath = $this->optimizeToTemp($file, [
            'mode'          => 'lossless',
            'max_width'     => 800,
            'max_height'    => 800,
            'jpeg_quality'  => 82,
            'webp_quality'  => 80,
            'png_quantize'  => true,
        ]);

        $this->putFile($key, $optimizedPath, mime_content_type($optimizedPath) ?: null);

        $thumbKey = $this->variantKey($key, 'thumb', 'jpg');
        $blurKey  = $this->variantKey($key, 'blur',  'webp');

        $thumbTmp = $this->makeThumbTemp($optimizedPath);
        $this->putFile($thumbKey, $thumbTmp, 'image/jpeg'); @unlink($thumbTmp);

        $blurTmp  = $this->makeBlurTemp($optimizedPath);
        $this->putFile($blurKey,  $blurTmp,  'image/webp');  @unlink($blurTmp);

        if ($optimizedPath !== $file->getRealPath()) @unlink($optimizedPath);

        $v = time(); // cache-bust for clients/CDN
        return [
            'public_id'   => $key,
            'secure_url'  => $this->toUrl($key) . "?v={$v}",
            'thumb_url'   => $this->toUrl($thumbKey) . "?v={$v}",
            'blur_url'    => $this->toUrl($blurKey) . "?v={$v}",
        ];
    }

    public function deleteByPublicId(string $publicId): bool
    {
        $publicId = $this->normalizeKey($publicId);
        $thumbKey = $this->variantKey($publicId, 'thumb', 'jpg');
        $blurKey  = $this->variantKey($publicId, 'blur',  'webp');

        $ok = false;
        try { $ok = Storage::disk($this->disk)->delete($publicId); } catch (\Throwable $e) { \Log::warning("R2 delete original failed: {$publicId} :: ".$e->getMessage()); }
        try { Storage::disk($this->disk)->delete($thumbKey); } catch (\Throwable $e) {}
        try { Storage::disk($this->disk)->delete($blurKey);  } catch (\Throwable $e) {}

        return $ok;
    }

    public function deleteManyByPublicId(array $publicIds): void
    {
        foreach ($publicIds as $pid) {
            $this->deleteByPublicId($pid);
        }
    }

    /** Delete entire folder tree (tenant-relative, prefixed path, or full URL all accepted). */
    public function deleteFolder(string $folder): array
    {
        $folder = trim($this->normalizeKey($folder), '/');

        $files = Storage::disk($this->disk)->allFiles($folder);
        $dirs  = Storage::disk($this->disk)->allDirectories($folder);

        $deletedFiles = 0;
        if (!empty($files)) {
            $deletedFiles = Storage::disk($this->disk)->delete($files) ? count($files) : 0;
        }

        // Delete subdirectories first, then the root folder.
        foreach (array_reverse($dirs) as $d) {
            try { Storage::disk($this->disk)->deleteDirectory($d); } catch (\Throwable $e) {}
        }
        $deletedDir = Storage::disk($this->disk)->deleteDirectory($folder);

        return [
            'folder'        => $folder,
            'files_deleted' => $deletedFiles,
            'dir_deleted'   => (bool) $deletedDir,
        ];
    }

    /** No-op but kept for API parity with CloudinaryService */
    public function withDefaultOptimization(string $secureUrl, string $transform = ''): string
    {
        return $secureUrl;
    }



    /** Copy every file under $from → $to (recursive). Returns a summary. */
    public function copyFolder(string $from, string $to, bool $overwrite = false): array
    {
        $from = trim($this->normalizeKey($from), '/');
        $to   = trim($this->normalizeKey($to),   '/');

        if ($from === '' || $to === '') {
            throw new \InvalidArgumentException('Source and destination folders must be non-empty.');
        }

        $disk  = Storage::disk($this->disk);
        $files = $disk->allFiles($from);

        $copied = 0; $skipped = 0; $errors = [];
        foreach ($files as $src) {
            $rel = ltrim(substr($src, strlen($from)), '/');     // keep subpaths
            $dst = $to . ($rel !== '' ? "/{$rel}" : '');

            if (!$overwrite && $disk->exists($dst)) {
                $skipped++;
                continue;
            }

            try {
                // Server-side copy (S3 CopyObject) — fast and no bandwidth
                $disk->copy($src, $dst);
                $copied++;
            } catch (\Throwable $e) {
                $errors[] = ['src' => $src, 'dst' => $dst, 'error' => $e->getMessage()];
            }
        }

        return [
            'from'    => $from,
            'to'      => $to,
            'total'   => count($files),
            'copied'  => $copied,
            'skipped' => $skipped,
            'errors'  => $errors,
            // Handy public URLs for the folder roots
            'to_url'  => rtrim(config("filesystems.disks.{$this->disk}.url"), '/') . '/' .
                        ltrim($this->diskPrefix() !== '' ? $this->diskPrefix()."/{$to}" : $to, '/'),
        ];
    }

    /**
     * Clone all media for one product → another product (possibly different customer).
     * Optionally purge destination first; returns the copy summary.
     */
    public function cloneProductMedia(
        string $fromUsername,
        int|string $fromProductId,
        string $toUsername,
        int|string $toProductId,
        string $suffix = 'products',
        bool $purgeDest = false,
        bool $overwrite = false
    ): array {
        $src = $this->buildFolder($fromUsername, $fromProductId, $suffix);
        $dst = $this->buildFolder($toUsername,   $toProductId,   $suffix);

        if ($purgeDest) {
            $this->deleteFolder($dst);
        }
        return $this->copyFolder($src, $dst, $overwrite);
    }

    /**
     * Copy a single asset set (original + thumb + blur) into $destFolder.
     * You can keep the same filename or pass $newBasename (without extension).
     */
    public function copyAssetSet(
        string $publicIdOrUrl,
        string $destFolder,
        ?string $newBasename = null,
        bool $overwrite = false
    ): array {
        $keys = $this->keysFor($publicIdOrUrl);                 // original/thumb/blur (tenant-relative)
        $destFolder = trim($this->normalizeKey($destFolder), '/');

        // Derive source filename pieces
        $orig = $keys['original'];
        $dot  = strrpos($orig, '.');
        $ext  = $dot !== false ? substr($orig, $dot + 1) : 'jpg';
        $base = $dot !== false ? substr($orig, 0, $dot) : $orig;
        $srcBasename = basename($base);

        // Decide destination basename
        $basename = $newBasename ? trim($newBasename) : $srcBasename;

        // Build destination keys
        $dest = [
            'original' => "{$destFolder}/{$basename}.{$ext}",
            'thumb'    => "{$destFolder}/{$basename}.thumb.jpg",
            'blur'     => "{$destFolder}/{$basename}.blur.webp",
        ];

        $disk = Storage::disk($this->disk);

        // Copy each, respecting overwrite
        $stats = ['copied' => 0, 'skipped' => 0, 'errors' => []];
        foreach (['original','thumb','blur'] as $k) {
            $src = $this->normalizeKey($keys[$k]);
            $dst = $this->normalizeKey($dest[$k]);

            if (!$overwrite && $disk->exists($dst)) { $stats['skipped']++; continue; }

            try {
                $disk->copy($src, $dst);
                $stats['copied']++;
            } catch (\Throwable $e) {
                $stats['errors'][] = ['src'=>$src, 'dst'=>$dst, 'error'=>$e->getMessage()];
            }
        }

        // Return keys + URLs of the destination set
        return array_merge($stats, [
            'dest_keys' => $dest,
            'dest_urls' => [
                'original' => $this->toUrl($dest['original']),
                'thumb'    => $this->toUrl($dest['thumb']),
                'blur'     => $this->toUrl($dest['blur']),
            ],
        ]);
    }

    /**
     * Ownership guard: ensure a public_id belongs to the given username.
     * Accepts tenant-relative keys or full URLs.
     */
    public function isOwnedBy(string $username, ?string $publicId): bool
    {
        if (!$publicId) return false;
        $pid = $this->normalizeKey($publicId);     // tenant-relative
        $u   = trim($username, '/').'/';
        return str_starts_with($pid, $u);
    }

}
