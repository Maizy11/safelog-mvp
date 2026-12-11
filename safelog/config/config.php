<?php
// Auto-detects the folder the app is installed in, so it works on
// localhost (/safelog), on a subfolder, or at the root of a hosting account.
if (!defined('BASE_URL')) {
    $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
    $appRoot = realpath(__DIR__ . '/..');
    $base = '';
    if ($docRoot && $appRoot) {
        $docRoot = rtrim(str_replace('\\', '/', $docRoot), '/');
        $appRoot = str_replace('\\', '/', $appRoot);
        if (strpos($appRoot, $docRoot) === 0) {
            $base = rtrim(substr($appRoot, strlen($docRoot)), '/');
        }
    }
    define('BASE_URL', $base);
}
ini_set('display_errors', '0');   // do not show raw errors to testers
date_default_timezone_set('Asia/Kuala_Lumpur');
