<?php

declare(strict_types=1);

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/exam_service.php';

date_default_timezone_set(APP_TIMEZONE);
ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
ini_set('session.use_trans_sid', '0');
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Strict');

$isHttps = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
    || ((int) ($_SERVER['SERVER_PORT'] ?? 80) === 443);

session_name(SESSION_NAME);
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => $isHttps,
    'httponly' => true,
    'samesite' => 'Strict',
]);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
if (basename((string) ($_SERVER['SCRIPT_NAME'] ?? '')) !== 'api.php') {
    header('Content-Type: text/html; charset=utf-8');
}
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' data:; form-action 'self'; frame-ancestors 'none'; base-uri 'self'");

set_exception_handler(static function (Throwable $exception): void {
    error_log((string) $exception);
    http_response_code(500);

    if (basename((string) ($_SERVER['SCRIPT_NAME'] ?? '')) === 'api.php') {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'message' => 'Sunucu hatası oluştu.'], JSON_UNESCAPED_UNICODE);
        return;
    }

    if (!headers_sent()) {
        header('Content-Type: text/html; charset=utf-8');
    }

    echo '<!doctype html><html lang="tr"><meta charset="utf-8"><title>Sunucu hatası</title>';
    echo '<body><main><h1>Bir hata oluştu</h1><p>Veritabanı bağlantısını ve XAMPP MySQL servisini kontrol edin.</p>';
    echo '<p><a href="index.php">Giriş sayfasına dön</a></p></main></body></html>';
});

// Tarayıcı kapalıyken süresi dolan denemeler, bir sonraki yetkili istekte
// sunucuda saklanan cevaplarla otomatik olarak tamamlanır ve puanlanır.
if (current_user() !== null) {
    finalize_expired_attempts();
}
