<?php

namespace App\Services;

use Cloudinary\Api\Admin\AdminApi;
use Illuminate\Support\Facades\Log;

class CloudinaryCleanupService
{
    /** Same prefix resolution strategy, kept local so we don't change your existing service */
    protected function resolvePrefix(string $disk = 'cloudinary'): string
    {
        $candidates = [
            "filesystems.disks.{$disk}.prefix",
            "filesystems.disks.{$disk}.path_prefix",
            "services.cloudinary.prefix",
        ];
        foreach ($candidates as $key) {
            $val = (string) config($key, '');
            if ($val !== '') return trim($val, '/');
        }
        return '';
    }

    /** Build customer root: e.g. "media/{username}" */
    public function buildCustomerRoot(string $username, string $disk = 'cloudinary'): string
    {
        $prefix = $this->resolvePrefix($disk);
        $user   = trim(strtolower($username), '/');
        return $prefix !== '' ? "{$prefix}/{$user}" : $user;
    }

    /** Batch delete by public IDs via Admin API, chunked for stability */
    public function deleteManyByPublicId(array $publicIds): void
    {
        $publicIds = array_values(array_filter(array_unique($publicIds)));
        if (empty($publicIds)) return;

        $api = new AdminApi();
        foreach (array_chunk($publicIds, 100) as $chunk) {
            try {
                $api->deleteAssets($chunk, ["invalidate" => true, "resource_type" => "image"]);
            } catch (\Throwable $e) {
                Log::warning('Cloudinary deleteAssets batch failed: '.$e->getMessage(), ['count' => count($chunk)]);
                // Best-effort fallback: single deletes
                foreach ($chunk as $pid) {
                    try { $api->deleteAssets([$pid], ["invalidate" => true, "resource_type" => "image"]); }
                    catch (\Throwable $e2) { Log::warning("Delete asset failed: {$pid} :: ".$e2->getMessage()); }
                }
            }
        }
    }

    /** Delete assets by a prefix (recursive) */
    public function deleteByPrefix(string $prefix): void
    {
        $api = new AdminApi();
        $nextCursor = null;
        do {
            try {
                $res = $api->deleteAssetsByPrefix($prefix, ["next_cursor" => $nextCursor, "invalidate" => true]);
                $nextCursor = $res['next_cursor'] ?? null;
            } catch (\Throwable $e) {
                Log::warning('Cloudinary deleteByPrefix failed: '.$e->getMessage(), ['prefix' => $prefix]);
                break;
            }
        } while ($nextCursor);
    }

    /** Delete folder tree after clearing assets */
    public function deleteFolderTree(string $folder): void
    {
        $api = new AdminApi();
        $this->deleteSubfoldersRecursive($api, $folder);
        try { $api->deleteFolder($folder); } catch (\Throwable $e) {}
    }

    private function deleteSubfoldersRecursive(AdminApi $api, string $parent): void
    {
        try {
            $res = $api->subfolders($parent);
            $folders = $res['folders'] ?? [];
            foreach ($folders as $f) {
                $path = $f['path'] ?? null;
                if (! $path) continue;
                $this->deleteByPrefix($path);
                $this->deleteSubfoldersRecursive($api, $path);
                try { $api->deleteFolder($path); } catch (\Throwable $e) {}
            }
        } catch (\Throwable $e) {
            // parent may not exist; ignore
        }
    }
}
