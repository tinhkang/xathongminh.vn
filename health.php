<?php
/** Kiểm tra môi trường máy chủ (không hiện bí mật cấu hình). */
error_reporting(0);
$rows = array();
$ok = function ($name, $pass, $note = '') use (&$rows) { $rows[] = array($name, $pass, $note); };

$ok('Phiên bản PHP ≥ 7.4', version_compare(PHP_VERSION, '7.4.0', '>='), PHP_VERSION);
foreach (array('pdo_mysql' => 'Kết nối MySQL', 'mbstring' => 'Xử lý tiếng Việt', 'zip' => 'Đọc/ghi Excel (.xlsx)', 'json' => 'JSON', 'fileinfo' => 'Kiểm tra loại tệp tải lên', 'gd' => 'Xử lý ảnh (logo, ảnh bìa)') as $ext => $label) {
    $ok($label . ' (' . $ext . ')', extension_loaded($ext), extension_loaded($ext) ? 'Có' : 'Thiếu — nhờ nhà cung cấp hosting bật');
}
$cfg = is_file(__DIR__ . '/config.php');
$ok('Tệp config.php', $cfg, $cfg ? 'Có' : 'Chưa có — sao chép từ config.example.php');
foreach (array('storage/tep' => 'Thư mục tệp đính kèm', 'uploads' => 'Thư mục ảnh công khai') as $d => $label) {
    $ok($label . ' (' . $d . ') ghi được', is_dir(__DIR__ . '/' . $d) && is_writable(__DIR__ . '/' . $d), '');
}
$db = false; $schema = '';
if ($cfg) {
    try {
        require __DIR__ . '/config.php';
        $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, array(PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION));
        $db = true;
        try {
            $v = $pdo->query("SELECT gia_tri FROM " . DB_PREFIX . "cai_dat WHERE khoa = 'schema_version'");
            $schema = $v ? (string)$v->fetchColumn() : '';
        } catch (Exception $e) { $schema = ''; }
    } catch (Exception $e) { $db = false; }
}
$ok('Kết nối cơ sở dữ liệu', $db, $db ? 'Thành công' : 'Không kết nối được — kiểm tra DB_HOST/DB_NAME/DB_USER/DB_PASS');
$ok('Đã cài đặt cấu trúc CSDL', $schema !== '', $schema !== '' ? 'Phiên bản ' . $schema : 'Chưa — mở /install.php');

header('Content-Type: text/html; charset=utf-8');
header('X-Robots-Tag: noindex');
echo '<!doctype html><html lang="vi"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Kiểm tra hệ thống · Xã Thông Minh</title>';
echo '<style>body{font:15px/1.5 system-ui,sans-serif;max-width:760px;margin:40px auto;padding:0 16px;color:#24313a}table{width:100%;border-collapse:collapse}td{padding:9px 10px;border-bottom:1px solid #e8dfcf}td:nth-child(2){font-weight:700;width:90px}.y{color:#1d7a43}.n{color:#b12a32}small{color:#62717a}</style>';
echo '<h1>Kiểm tra hệ thống</h1><table>';
foreach ($rows as $r) echo '<tr><td>' . htmlspecialchars($r[0]) . '</td><td class="' . ($r[1] ? 'y">Đạt' : 'n">Chưa đạt') . '</td><td><small>' . htmlspecialchars($r[2]) . '</small></td></tr>';
echo '</table></html>';
