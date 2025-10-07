<?php

if (! function_exists('cld_cloud_name')) {
    function cld_cloud_name(): ?string
    {
        // Prefer split env var if present
        $cloud = env('CLOUDINARY_CLOUD_NAME');
        if ($cloud) return $cloud;

        // Fallback: parse from CLOUDINARY_URL (cloud name is the host part)
        $url = env('CLOUDINARY_URL');
        if ($url) {
            $host = parse_url($url, PHP_URL_HOST);
            if ($host) return $host;
        }

        return null; // not configured
    }
}

if (! function_exists('cld_optimized')) {
    /**
     * Build an optimized Cloudinary URL for a given public_id.
     *
     * @param string $publicId  e.g. 'Products/abc123' (no leading slash)
     * @param int    $maxWidth  cap large images; browser still chooses via srcset
     * @param string $quality   'auto' or 'auto:best' if you want the safest visual match
     * @return string
     */
    function cld_optimized(string $publicId, int $maxWidth = 1600, string $quality = 'auto'): string
    {
        $cloud = cld_cloud_name();
        if (! $cloud) {
            // Fail loudly in non-production; in prod you might want to return the raw id
            throw new \RuntimeException('Cloudinary cloud name is not configured.');
        }

        // IMPORTANT:
        // - f_auto -> modern format per browser (AVIF/WebP/JPEG)
        // - q_auto -> visually lossless quality at smallest size
        // - c_limit,w_... -> never upscale; cap max width
        // - dpr_auto -> serve higher density on retina displays automatically
        $transform = "f_auto,q_{$quality},c_limit,w_{$maxWidth},dpr_auto";

        // Ensure no leading slash in publicId
        $publicId = ltrim($publicId, '/');

        // You do NOT need to add an extension; Cloudinary ignores it for delivery.
        return "https://res.cloudinary.com/{$cloud}/image/upload/{$transform}/{$publicId}";
    }
}
