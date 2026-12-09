<?php
declare(strict_types=1);

if (defined('LC_APP_LOADED')) {
    return;
}
define('LC_APP_LOADED', true);

date_default_timezone_set('Asia/Jakarta');

define('APP_NAME', 'LaundryCrafty');
define('APP_VERSION', '1.0.0');
define('APP_DEBUG', false);
define('ITEMS_PER_PAGE', 12);

// Auto-detect base URL relative to document root so the app works regardless of folder name in htdocs
if (!defined('BASE_URL')) {
    $projectRoot = str_replace('\\', '/', realpath(__DIR__ . '/..') ?: '');
    $docRoot = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '');
    $baseUrl = '';
    if ($docRoot !== '' && str_starts_with($projectRoot, $docRoot)) {
        $baseUrl = substr($projectRoot, strlen($docRoot));
    }
    $baseUrl = '/' . trim($baseUrl, '/');
    if ($baseUrl === '/') {
        $baseUrl = '';
    }
    define('BASE_URL', $baseUrl);
}

// Configure secure error logging without exposing sensitive internals to end users
ini_set('display_errors', APP_DEBUG ? '1' : '0');
ini_set('log_errors', '1');
$logDir = __DIR__ . '/../storage/logs';
if (is_dir($logDir) && is_writable($logDir)) {
    ini_set('error_log', $logDir . '/php_errors.log');
}

function app_url(string $path = ''): string
{
    $cleanPath = '/' . ltrim($path, '/');
    return BASE_URL . ($path === '' ? '/' : $cleanPath);
}
