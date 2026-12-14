<?php
/**
 * Xã Thông Minh — khởi động chung cho mọi yêu cầu.
 * Tương thích PHP 7.4 / 8.x trên hosting dùng chung (LiteSpeed/Apache).
 */
error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE);
ini_set('display_errors', '0');

define('XTM_ROOT', dirname(__DIR__));
define('XTM_VERSION', '1.1.0');

$xtmConfig = XTM_ROOT . '/config.php';
if (!is_file($xtmConfig)) {
    http_response_code(500);
    echo '<!doctype html><meta charset="utf-8"><title>Xã Thông Minh</title><p style="font:16px system-ui;max-width:640px;margin:60px auto">Thiếu tệp <b>config.php</b>. Hãy sao chép <code>config.example.php</code> thành <code>config.php</code> và điền thông tin cơ sở dữ liệu.</p>';
    exit;
}
require_once $xtmConfig;
foreach (array('APP_URL', 'BASE_DOMAIN', 'APP_TIMEZONE', 'DB_HOST', 'DB_NAME', 'DB_USER', 'DB_PASS', 'DB_PREFIX', 'APP_SECRET') as $k) {
    if (!defined($k)) { http_response_code(500); exit('config.php thiếu cấu hình bắt buộc: ' . $k); }
}
if (!defined('DB_CHARSET')) define('DB_CHARSET', 'utf8mb4');
if (!defined('SUBDOMAIN_MODE')) define('SUBDOMAIN_MODE', false);
if (!defined('UPLOAD_MAX_MB')) define('UPLOAD_MAX_MB', 10);
if (!defined('APP_ENV')) define('APP_ENV', 'production');
if (!defined('MAP_TILE_URL')) define('MAP_TILE_URL', 'https://tile.openstreetmap.org/{z}/{x}/{y}.png');
if (!defined('MAP_ATTRIBUTION')) define('MAP_ATTRIBUTION', '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>');
date_default_timezone_set(APP_TIMEZONE);
mb_internal_encoding('UTF-8');

spl_autoload_register(function ($class) {
    $prefix = 'XaThongMinh\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) return;
    $file = XTM_ROOT . '/lib/XaThongMinh/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) require_once $file;
});

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/schema.php';
require_once __DIR__ . '/tenant.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/layout.php';

if (PHP_SAPI !== 'cli' && !headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('X-Frame-Options: SAMEORIGIN');
    header("Permissions-Policy: camera=(), microphone=(), geolocation=()");
    if (APP_ENV === 'staging') header('X-Robots-Tag: noindex, nofollow');
}

function xtm_start_session()
{
    if (session_status() !== PHP_SESSION_NONE || PHP_SAPI === 'cli') return;
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');
    session_name('xtm_sid');
    // Phiên gắn với đúng tên miền đang truy cập: đăng nhập xã này không dùng được ở xã khác.
    session_set_cookie_params(array('lifetime' => 0, 'path' => '/', 'secure' => $secure, 'httponly' => true, 'samesite' => 'Lax'));
    session_start();
}
