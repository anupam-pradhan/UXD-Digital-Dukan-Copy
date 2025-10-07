<?php
// app/Support/CloudinaryUrl.php
namespace App\Support;

final class CloudinaryUrl
{
    /**
     * Insert a Cloudinary transformation into a delivered URL.
     * Example: add "q_auto,f_auto,c_limit,w_1600" after ".../upload/".
     */
    public static function withOptimization(string $url, string $transform = 'q_auto,f_auto,c_limit,w_1600'): string
    {
        // only replace the first /upload/
        return preg_replace('#/upload/#', '/upload/' . $transform . '/', $url, 1);
    }
}
