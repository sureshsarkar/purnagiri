<?php

/*
 * Lets the site open from the project folder itself (e.g. http://localhost/laravel/purnagiri/ on XAMPP, or a host whose
 * web root is the project folder instead of /public). Everything is still handled by public/index.php; the paired
 * .htaccess sends all requests here (the .env, vendor, storage, app ... folders are never served as files).
 * The recommended production setup is still: web root = the public folder.
 */
$base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
$asset = $base.'/public';                 // css / js / images are real files inside public/
$_ENV['ASSET_URL'] = $_SERVER['ASSET_URL'] = $asset;
putenv('ASSET_URL='.$asset);

require __DIR__.'/public/index.php';
