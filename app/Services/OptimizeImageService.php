<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

class OptimizeImageService
{
    /**
     * Aggressively optimize to a temp file and return its absolute path.
     * Falls back to the original path if Imagick is missing or optimization fails.
     *
     * Options:
     *  - mode: 'aggressive' | 'lossless'
     *  - max_width, max_height: cap dimensions (e.g., 2048)
     *  - jpeg_quality: e.g., 82
     *  - webp_quality: e.g., 80
     *  - png_quantize: bool (palette quantization to 256 colors)
     */
    public function optimizeToTemp(UploadedFile $file, array $opts = []): string
    {
        $mode         = $opts['mode'] ?? 'aggressive';
        $maxW         = (int)($opts['max_width']  ?? 2048);
        $maxH         = (int)($opts['max_height'] ?? 2048);
        $jpegQ        = (int)($opts['jpeg_quality'] ?? 82);
        $webpQ        = (int)($opts['webp_quality'] ?? 80);
        $pngQuantize  = (bool)($opts['png_quantize'] ?? true);

        if (!extension_loaded('imagick')) {
            return $file->getRealPath();
        }

        $src = $file->getRealPath();
        $ext = strtolower($file->getClientOriginalExtension()
                ?: pathinfo($file->getClientOriginalName(), PATHINFO_EXTENSION) ?: 'jpg');

        $tmp = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR)
             . DIRECTORY_SEPARATOR . 'opt_' . Str::random(12) . '.' . $ext;

        if (!@copy($src, $tmp)) {
            return $src;
        }

        try {
            $im = new \Imagick($tmp);
            $format = strtolower($im->getImageFormat());

            // 1) Resize down if larger than cap (Lanczos, preserve aspect)
            $w = $im->getImageWidth();
            $h = $im->getImageHeight();
            if ($maxW > 0 && $maxH > 0 && ($w > $maxW || $h > $maxH)) {
                $im->resizeImage($maxW, $maxH, \Imagick::FILTER_LANCZOS, 1, true);
            }

            // 2) Strip all metadata (EXIF/ICC/comments)
            $im->stripImage();

            // 3) Format-specific aggressive tweaks
            switch ($format) {
                case 'jpeg':
                case 'jpg':
                    $im->setInterlaceScheme(\Imagick::INTERLACE_JPEG); // progressive
                    $im->setImageCompression(\Imagick::COMPRESSION_JPEG);
                    if ($mode === 'aggressive') {
                        $im->setImageCompressionQuality($jpegQ); // visually-lossy but solid
                        $im->setOption('jpeg:optimize-coding', 'true');
                        $im->setOption('jpeg:dct-method', 'float');
                        $im->setOption('jpeg:fancy-upsampling', 'off');
                    } else {
                        $im->setOption('jpeg:optimize-coding', 'true');
                    }
                    break;

                case 'png':
                    if ($mode === 'aggressive' && $pngQuantize) {
                        // Convert to PNG-8 palette (256 colors). Big wins for UI graphics.
                        $im->quantizeImage(256, \Imagick::COLORSPACE_RGB, 0, false, false);
                    }
                    $im->setImageCompression(\Imagick::COMPRESSION_ZIP);
                    $im->setOption('png:compression-level', '9');
                    $im->setOption('png:compression-filter', '5');
                    $im->setOption('png:exclude-chunk', 'all');
                    break;

                case 'webp':
                    // WebP re-encode with efficient settings
                    $im->setOption('webp:method', '6');
                    if ($mode === 'aggressive') {
                        $im->setOption('webp:quality', (string)$webpQ);
                        $im->setOption('webp:auto-filter', 'true');
                        $im->setOption('webp:alpha-quality', '80');
                    }
                    break;

                default:
                    // leave other formats as-is after strip/resize
                    break;
            }

            $im->writeImage($tmp);
            $im->destroy();

            // If savings are negligible, keep the original to avoid quality loss
            if (@filesize($tmp) >= @filesize($src) * 0.98) {
                @unlink($tmp);
                return $src;
            }

            return $tmp;

        } catch (\Throwable $e) {
            @unlink($tmp);
            return $src;
        }
    }
}
