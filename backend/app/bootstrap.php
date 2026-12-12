<?php
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));
define('STORAGE', getenv('STORAGE_PATH') ?: APP_ROOT . '/storage');

date_default_timezone_set('Asia/Kolkata');
mb_internal_encoding('UTF-8');

if (file_exists(APP_ROOT . '/vendor/autoload.php')) {
    require APP_ROOT . '/vendor/autoload.php';
}

require __DIR__ . '/config.php';
require __DIR__ . '/lib/DB.php';
require __DIR__ . '/lib/helpers.php';
require __DIR__ . '/lib/Router.php';
require __DIR__ . '/lib/Auth.php';
require __DIR__ . '/lib/I18n.php';
require __DIR__ . '/lib/Settings.php';
require __DIR__ . '/lib/WhatsApp.php';
require __DIR__ . '/lib/Warranty.php';
require __DIR__ . '/lib/WarrantyCard.php';
require __DIR__ . '/lib/Otp.php';
require __DIR__ . '/lib/Store.php';
require __DIR__ . '/lib/Uploads.php';
require __DIR__ . '/lib/Spreadsheet.php';

foreach (['uploads/videos', 'uploads/chunks', 'uploads/files', 'pdf', 'logs'] as $d) {
    if (!is_dir(STORAGE . '/' . $d)) {
        @mkdir(STORAGE . '/' . $d, 0775, true);
    }
}

set_exception_handler(function (Throwable $e) {
    error_log('[jalon] ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    @file_put_contents(STORAGE . '/logs/error.log', date('c') . ' ' . $e . "\n\n", FILE_APPEND);
    if (!headers_sent()) {
        http_response_code(500);
    }
    $isApi = str_starts_with($_SERVER['REQUEST_URI'] ?? '', '/api/');
    $msg = config('debug') ? $e->getMessage() : 'Server error';
    if ($isApi) {
        header('Content-Type: application/json');
        echo json_encode(['ok' => false, 'error' => $msg]);
    } else {
        echo '<h1>Something went wrong</h1><p>' . htmlspecialchars($msg) . '</p>';
    }
    exit;
});
