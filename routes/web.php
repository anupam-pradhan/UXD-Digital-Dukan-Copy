<?php

use Illuminate\Support\Facades\Route;

Route::get('/', fn() => response()->json(['message' => 'Silence is golden']));
// Route::get('/api', fn() => response()->json(['message' => 'Silence is golden']));
// routes/web.php (temporary)
Route::get('/debug/php-limits', function () {
    return response()->json([
        'php_ini'            => php_ini_loaded_file(),
        'upload_max_filesize'=> ini_get('upload_max_filesize'),
        'post_max_size'      => ini_get('post_max_size'),
        'max_file_uploads'   => ini_get('max_file_uploads'),
        'memory_limit'       => ini_get('memory_limit'),
        'imagick'             => extension_loaded('imagick') ? 'enabled' : 'disabled',
        'gd'                  => extension_loaded('gd') ? 'enabled' : 'disabled', // extra useful check
    ]);
});
