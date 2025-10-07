<?php

namespace App\Http\Controllers\Web\Admin\Product;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

// use CloudinaryLabs\CloudinaryLaravel\Facades\Cloudinary;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\File;
use App\Services\Media\R2Service;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;

class ProductController extends Controller
{
    //


    public function uploadFromPublic(Request $request, \App\Services\Media\R2Service $media)
    {
        //$summary = $media->cloneProductMedia('cakeshop', 177, 'customer2', 177, 'products', purgeDest: false, overwrite: false);

        $relativePath = 'assets/images/products/product.jpg';
        $fullPath = public_path($relativePath);
        if (! file_exists($fullPath)) {
            abort(404, 'File not found: '.$relativePath);
        }

        $username  = 'cakeshop';
        $productId = 177;
        $suffix    = 'products';

        $folder = $media->buildFolder($username, $productId, $suffix);
        $uploaded = new \Illuminate\Http\UploadedFile(
            $fullPath,
            'product.jpg',
            mime_content_type($fullPath) ?: 'image/jpeg',
            null,
            true
        );

        $action = $request->query('action', 'upload');

        $cacheKey = 'r2_test_public_id_'.$username.'_'.$productId;
        $lastPublicId = \Illuminate\Support\Facades\Cache::get($cacheKey);

        $result = [
            'action'       => $action,
            'folder'       => $folder,
            'lastPublicId' => $lastPublicId,
            'messages'     => [],
            'files'        => [],
            'urls'         => [],
        ];

        try {
            switch ($action) {
                case 'upload': {
                    // Upload original + variants (service returns all URLs correctly)
                    $res = $media->uploadImage($uploaded, $folder);
                    $publicId = $res['public_id']; // tenant-relative key (no prefix)
                    \Illuminate\Support\Facades\Cache::put($cacheKey, $publicId, now()->addHour());

                    $keys = $media->keysFor($publicId);
                    $urls = $media->urlsFor($publicId);

                    $result['messages'][] = 'Upload completed.';
                    $result['files'] = $keys;
                    $result['urls']  = array_merge($urls, [
                        'secure_url_returned' => $res['secure_url'],
                        'thumb_url_returned'  => $res['thumb_url'],
                        'blur_url_returned'   => $res['blur_url'],
                    ]);
                    break;
                }

                case 'replace': {
                    if (!$lastPublicId) {
                        $result['messages'][] = 'No previous public_id found. Run "upload" first.';
                        break;
                    }
                    $rep  = $media->replaceImage($lastPublicId, $uploaded); // returns versioned URLs
                    $keys = $media->keysFor($lastPublicId);
                    $urls = $media->urlsFor($lastPublicId);

                    $result['messages'][] = 'Replace completed (cache-busted).';
                    $result['files'] = $keys;
                    // Prefer the versioned URLs returned by replace; also show steady urlsFor()
                    $result['urls']  = array_merge($urls, [
                        'replace_secure_url' => $rep['secure_url'],
                        'replace_thumb_url'  => $rep['thumb_url'],
                        'replace_blur_url'   => $rep['blur_url'],
                    ]);
                    break;
                }

                case 'delete': {
                    if (!$lastPublicId) {
                        $result['messages'][] = 'No previous public_id found. Run "upload" first.';
                        break;
                    }
                    $ok = $media->deleteByPublicId($lastPublicId);
                    \Illuminate\Support\Facades\Cache::forget($cacheKey);
                    $result['messages'][] = $ok ? 'Delete successful.' : 'Delete attempted, check logs.';
                    $result['files'] = ['original' => $lastPublicId];
                    break;
                }

                case 'check':
                default: {
                    if (!$lastPublicId) {
                        $result['messages'][] = 'No previous public_id found. Run "upload" first.';
                        break;
                    }
                    $keys   = $media->keysFor($lastPublicId);
                    $urls   = $media->urlsFor($lastPublicId);
                    $exists = [
                        'original' => \Storage::disk('s3')->exists($keys['original']),
                        'thumb'    => \Storage::disk('s3')->exists($keys['thumb']),
                        'blur'     => \Storage::disk('s3')->exists($keys['blur']),
                    ];

                    $result['messages'][] = 'Existence check complete.';
                    $result['files']  = $keys;
                    $result['exists'] = $exists;
                    $result['urls']   = $urls;
                    break;
                }
            }
        } catch (\Throwable $e) {
            $result['messages'][] = 'Error: '.$e->getMessage();
        }

        return view('admin.products.upload-test', [
            'pageTitle' => 'R2 Upload Test',
            'result'    => $result,
            'routes'    => [
                'upload'  => url('/admin/products/upload-test?action=upload'),
                'replace' => url('/admin/products/upload-test?action=replace'),
                'check'   => url('/admin/products/upload-test?action=check'),
                'delete'  => url('/admin/products/upload-test?action=delete'),
            ],
        ]);
    }


}
