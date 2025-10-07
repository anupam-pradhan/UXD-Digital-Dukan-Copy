<?php

namespace App\Services;

use CloudinaryLabs\CloudinaryLaravel\Facades\Cloudinary;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use App\Services\OptimizeImageService;
use RuntimeException;

class CloudinaryService extends OptimizeImageService
{

    protected function resolvePrefix(string $disk = 'cloudinary'): string
    {
        // Try common keys; first non-empty wins
        $candidates = [
            "filesystems.disks.{$disk}.prefix",
            "filesystems.disks.{$disk}.path_prefix",   // if you used a different name
            "services.cloudinary.prefix",              // optional secondary source
        ];

        foreach ($candidates as $key) {
            $val = (string) config($key, '');
            if ($val !== '') return trim($val, '/');
        }
        return '';
    }

    /**
     * Build a normalized Cloudinary folder path (no leading slash).
     * Example: "john/products/123"
     */
   public function buildFolder(string $username, int|string $productId, string $suffix = 'products', string $disk = 'cloudinary'): string
    {
        $prefix = $this->resolvePrefix($disk);

        $parts = array_map(
            fn ($p) => trim(strtolower((string) $p), '/'),
            array_filter([$username, $suffix, $productId], fn ($v) => $v !== null && $v !== '')
        );
        // dd($prefix);

        return $prefix."/".implode('/', $parts); // e.g. "media/john/products/123"
    }


    /**
     * Upload a single image into a folder.
     *
     * @param  UploadedFile $file
     * @param  string       $folder     e.g. "john/products/123"
     * @param  array        $opts       Cloudinary uploader options
     * @return array{public_id:string, secure_url:string, width:int|null, height:int|null, format:string|null}
     */
    public function uploadImage(UploadedFile $file, string $folder, array $opts = []): array
    {
        if (! $file->isValid()) {
            throw new RuntimeException('Invalid upload file.');
        }

        // Cloudinary public_id should NOT include file extension
        $basename = $opts['public_id'] ?? Str::random(32);

        $options = array_merge([
            'folder'           => $folder,
            'public_id'        => $basename,
            'resource_type'    => 'image', // use 'auto' if you expect videos/pdfs too
            'unique_filename'  => false,   // we control the name
            'overwrite'        => true,    // same public_id will replace
            'invalidate'       => true,    // purge cached CDN version on replace
        ], $opts);
        $optimizedPath = $this->optimizeToTemp($file,[
            'mode'          => 'lossless',
            'max_width'     => 2048,
            'max_height'    => 2048,
            'jpeg_quality'  => 82,
            'webp_quality'  => 80,
            'png_quantize'  => true,
        ]);

        $upload = Cloudinary::uploadApi()->upload($optimizedPath, $options);
        $data   = $upload->getArrayCopy();
        if ($optimizedPath !== $file->getRealPath()) {
            @unlink($optimizedPath);
        }
        // dd($upload);

        return [
            'public_id'  => $data['public_id'],     // e.g. john/products/123/abc123
            'secure_url' => $data['secure_url'],   // https delivery URL
            // 'width'      => method_exists($upload, 'getWidth')  ? $upload->getWidth()  : null,
            // 'height'     => method_exists($upload, 'getHeight') ? $upload->getHeight() : null,
            // 'format'     => method_exists($upload, 'getFileType') ? $upload->getFileType() : null,
        ];
    }

    /**
     * Upload multiple images and return an array of normalized results.
     *
     * @param  array<int,UploadedFile> $files
     * @return array<int,array{public_id:string, secure_url:string}>
     */
    public function uploadMany(array $files, string $folder, array $opts = []): array
    {
        $out = [];
        foreach ($files as $file) {
            if (! $file instanceof UploadedFile) continue;
            $out[] = $this->uploadImage($file, $folder, $opts);
        }
        return $out;
    }

    /**
     * Replace an existing public_id with a new file (same public_id).
     *
     * @return array{public_id:string, secure_url:string}
     */
    public function replaceImage(string $publicId, UploadedFile $file, array $opts = []): array
    {
        // Derive folder from existing public_id for safety
        $dir = trim(dirname($publicId), '.');
        $name = basename($publicId);

        $res = $this->uploadImage($file, $dir === '.' ? '' : $dir, array_merge($opts, [
            'public_id'  => $name,
            'overwrite'  => true,
            'invalidate' => true,
        ]));

        return [
            'public_id'  => $res['public_id'],
            'secure_url' => $res['secure_url'],
        ];
    }

    /**
     * Delete an asset by public_id.
     */
    public function deleteByPublicId(string $publicId): bool
    {
        $res = Cloudinary::uploadApi()->destroy($publicId, ['invalidate' => true, 'resource_type' => 'image']);
        // Cloudinary returns ['result' => 'ok'] on success
        return isset($res['result']) && $res['result'] === 'ok';
    }

    public function deleteManyByPublicId(array $publicIds): void
    {
        foreach ($publicIds as $pid) {
            try {
                Cloudinary::uploadApi()->destroy($pid, ['invalidate' => true, 'resource_type' => 'image']);
            } catch (\Throwable $e) {
                Log::warning("Cloudinary destroy failed: {$pid} :: ".$e->getMessage());
            }
        }
    }

    /**
     * Generate an optimized delivery URL by injecting a transformation after /upload/.
     * Example transform: q_auto,f_auto,c_limit,w_1600
     */
    public function withDefaultOptimization(string $secureUrl, string $transform = 'q_auto,f_auto,c_limit,w_1600'): string
    {
        return preg_replace('#/upload/#', "/upload/{$transform}/", $secureUrl, 1) ?? $secureUrl;
    }
}
