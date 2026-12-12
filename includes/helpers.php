<?php
/** Hàm tiện ích dùng chung. */

function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function now() { return date('Y-m-d H:i:s'); }
function starts_with($s, $p) { return strncmp((string)$s, (string)$p, strlen((string)$p)) === 0; }
function ends_with($s, $p) { $p = (string)$p; return $p === '' || substr((string)$s, -strlen($p)) === $p; }

/** Bỏ dấu tiếng Việt và tạo chuỗi a-z0-9 nối bằng dấu gạch. */
function slugify($s, $sep = '-')
{
    $s = mb_strtolower(trim((string)$s), 'UTF-8');
    $map = array(
        'a' => 'àáạảãâầấậẩẫăằắặẳẵ', 'e' => 'èéẹẻẽêềếệểễ', 'i' => 'ìíịỉĩ', 'o' => 'òóọỏõôồốộổỗơờớợởỡ',
        'u' => 'ùúụủũưừứựửữ', 'y' => 'ỳýỵỷỹ', 'd' => 'đ',
    );
    foreach ($map as $to => $chars) {
        $s = str_replace(preg_split('//u', $chars, -1, PREG_SPLIT_NO_EMPTY), $to, $s);
    }
    if (class_exists('Normalizer')) {
        $s = Normalizer::normalize($s, Normalizer::FORM_D);
        $s = preg_replace('/\p{Mn}+/u', '', $s);
    }
    $s = preg_replace('/[^a-z0-9]+/', $sep, $s);
    return trim($s, $sep);
}

/** Chuỗi không dấu viết thường để tìm kiếm. */
function plain($s) { return str_replace('-', ' ', slugify($s)); }

/** Bỏ tiền tố "Xã/Phường/Đặc khu" khỏi tên đơn vị hành chính. */
function ten_ngan($ten)
{
    return trim(preg_replace('/^(xã|phường|đặc khu|thị trấn)\s+/iu', '', trim((string)$ten)));
}

/* ---------- Đường dẫn ---------- */

/** Đường dẫn gốc của ngữ cảnh hiện tại ('' khi chạy theo tên miền con, '/x/slug' khi chạy theo đường dẫn). */
function base_path() { return isset($GLOBALS['XTM_BASE']) ? $GLOBALS['XTM_BASE'] : ''; }

/** Đường dẫn tương đối gốc trong ngữ cảnh hiện tại: u('quan-tri/thon') → /x/thachha/quan-tri/thon */
function u($path = '')
{
    $path = ltrim((string)$path, '/');
    return base_path() . '/' . $path;
}

/** Đường dẫn tuyệt đối của nền tảng gốc. */
function platform_url($path = '') { return rtrim(APP_URL, '/') . '/' . ltrim((string)$path, '/'); }

/** Đường dẫn tuyệt đối tới một xã (dùng cho mã QR, email...). */
function xa_url(array $xa, $path = '')
{
    $path = ltrim((string)$path, '/');
    if (!empty($xa['ten_mien_rieng'])) return 'https://' . $xa['ten_mien_rieng'] . '/' . $path;
    if (SUBDOMAIN_MODE) {
        $scheme = parse_url(APP_URL, PHP_URL_SCHEME) ?: 'https';
        $port = parse_url(APP_URL, PHP_URL_PORT);
        return $scheme . '://' . $xa['slug'] . '.' . BASE_DOMAIN . ($port ? ':' . $port : '') . '/' . $path;
    }
    return rtrim(APP_URL, '/') . '/x/' . $xa['slug'] . '/' . $path;
}

/** Đường dẫn tuyệt đối trong ngữ cảnh hiện tại. */
function abs_url($path = '')
{
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    if (isset($_SERVER['HTTP_X_FORWARDED_PROTO'])) $scheme = $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https' ? 'https' : 'http';
    $host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : parse_url(APP_URL, PHP_URL_HOST);
    return $scheme . '://' . $host . u($path);
}

function asset($path)
{
    $file = XTM_ROOT . '/assets/' . ltrim($path, '/');
    $v = is_file($file) ? substr(md5((string)filemtime($file)), 0, 8) : XTM_VERSION;
    return '/assets/' . ltrim($path, '/') . '?v=' . $v;
}

function redirect($path)
{
    if (!preg_match('#^https?://#', $path) && !starts_with($path, '/')) $path = u($path);
    header('Location: ' . $path, true, 303);
    exit;
}

/* ---------- Yêu cầu ---------- */

function is_post() { return isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST'; }
function post($k, $d = '') { return isset($_POST[$k]) ? (is_string($_POST[$k]) ? trim($_POST[$k]) : $_POST[$k]) : $d; }
function get($k, $d = '') { return isset($_GET[$k]) && is_string($_GET[$k]) ? trim($_GET[$k]) : $d; }
function post_int($k, $d = 0) { return isset($_POST[$k]) && is_numeric($_POST[$k]) ? (int)$_POST[$k] : $d; }
function get_int($k, $d = 0) { return isset($_GET[$k]) && is_numeric($_GET[$k]) ? (int)$_GET[$k] : $d; }

function client_ip()
{
    return isset($_SERVER['REMOTE_ADDR']) ? (string)$_SERVER['REMOTE_ADDR'] : '0.0.0.0';
}
/** Băm IP (không lưu IP thô) để chống gửi tràn. */
function ip_hash() { return substr(hash_hmac('sha256', client_ip(), APP_SECRET), 0, 40); }

/* ---------- CSRF & thông báo ---------- */

function csrf_token()
{
    xtm_start_session();
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(24));
    return $_SESSION['csrf'];
}
function csrf_field() { return '<input type="hidden" name="_csrf" value="' . h(csrf_token()) . '">'; }
function csrf_check()
{
    xtm_start_session();
    $t = isset($_POST['_csrf']) ? (string)$_POST['_csrf'] : '';
    if ($t === '' || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $t)) {
        http_response_code(400);
        render_message('Phiên làm việc đã hết hạn', 'Trang đã mở quá lâu hoặc bị gửi lại. Vui lòng quay lại, tải lại trang và thao tác lại.');
        exit;
    }
}

function flash($type, $msg) { xtm_start_session(); $_SESSION['flash'][] = array($type, $msg); }
function flashes()
{
    xtm_start_session();
    $f = isset($_SESSION['flash']) ? $_SESSION['flash'] : array();
    unset($_SESSION['flash']);
    $out = '';
    foreach ($f as $m) $out .= '<div class="alert alert-' . h($m[0]) . '" role="status">' . h($m[1]) . '</div>';
    return $out;
}

/* ---------- Định dạng ---------- */

function so($v, $dec = null)
{
    if ($v === null || $v === '') return '';
    $v = (float)$v;
    if ($dec === null) $dec = (floor($v) == $v) ? 0 : 2;
    $s = number_format($v, $dec, ',', '.');
    if ($dec > 0) $s = rtrim(rtrim($s, '0'), ',');
    return $s;
}
function ngay($d, $time = false)
{
    if (!$d) return '';
    $t = strtotime($d);
    return $t ? date($time ? 'd/m/Y H:i' : 'd/m/Y', $t) : '';
}
/** Đọc số người dùng nhập theo kiểu Việt Nam: "1.234,5" hoặc "1234.5". */
function parse_so($s)
{
    $s = trim(str_replace(array(' ', "\xc2\xa0"), '', (string)$s));
    if ($s === '') return null;
    if (preg_match('/^-?\d{1,3}(\.\d{3})+(,\d+)?$/', $s)) $s = str_replace(array('.', ','), array('', '.'), $s);
    elseif (strpos($s, ',') !== false && strpos($s, '.') === false) $s = str_replace(',', '.', $s);
    elseif (strpos($s, ',') !== false && strpos($s, '.') !== false) $s = str_replace(',', '', $s);
    if (!is_numeric($s)) return false;
    return (float)$s;
}
function tel($s) { return preg_replace('/[^0-9+]/', '', (string)$s); }

function random_password($len = 10)
{
    $chars = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $p = '';
    for ($i = 0; $i < $len; $i++) $p .= $chars[random_int(0, strlen($chars) - 1)];
    return $p;
}
function random_code($len = 8)
{
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $p = '';
    for ($i = 0; $i < $len; $i++) $p .= $chars[random_int(0, strlen($chars) - 1)];
    return $p;
}

function initials($name)
{
    $parts = preg_split('/\s+/u', trim((string)$name), -1, PREG_SPLIT_NO_EMPTY);
    $parts = array_slice($parts, -2);
    $s = '';
    foreach ($parts as $p) $s .= mb_substr($p, 0, 1, 'UTF-8');
    return mb_strtoupper($s, 'UTF-8');
}

function json_out($data, $code = 200)
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/** Ghi nhật ký thao tác. */
function audit($hanh_dong, $doi_tuong = '', $chi_tiet = '')
{
    try {
        $xa = current_xa();
        $u = Auth::user();
        DB::insert('nhat_ky', array(
            'xa_id' => $xa ? (int)$xa['id'] : null,
            'tai_khoan_id' => $u ? (int)$u['id'] : null,
            'hanh_dong' => mb_substr($hanh_dong, 0, 60),
            'doi_tuong' => mb_substr((string)$doi_tuong, 0, 160),
            'chi_tiet' => is_array($chi_tiet) ? json_encode($chi_tiet, JSON_UNESCAPED_UNICODE) : (string)$chi_tiet,
            'ip' => substr(ip_hash(), 0, 16),
            'thoi_gian' => now(),
        ));
    } catch (Exception $e) { /* không để lỗi ghi nhật ký làm hỏng thao tác chính */ }
}

/** Giới hạn tần suất: trả về false nếu vượt $max lần trong $giay giây. */
function rate_limit($khoa, $max, $giay)
{
    $k = substr(hash('sha256', $khoa), 0, 64);
    DB::exec('DELETE FROM ' . DB::t('gioi_han') . ' WHERE thoi_gian < ?', array(date('Y-m-d H:i:s', time() - 86400)));
    $n = (int)DB::val('SELECT COUNT(*) FROM ' . DB::t('gioi_han') . ' WHERE khoa = ? AND thoi_gian >= ?', array($k, date('Y-m-d H:i:s', time() - $giay)));
    if ($n >= $max) return false;
    DB::insert('gioi_han', array('khoa' => $k, 'thoi_gian' => now()));
    return true;
}
function rate_reset($khoa)
{
    DB::exec('DELETE FROM ' . DB::t('gioi_han') . ' WHERE khoa = ?', array(substr(hash('sha256', $khoa), 0, 64)));
}

$GLOBALS['XTM_SETTINGS'] = null;
function setting($k, $default = null)
{
    $cache = &$GLOBALS['XTM_SETTINGS'];
    if ($cache === null) {
        $cache = array();
        try { foreach (DB::all('SELECT khoa, gia_tri FROM ' . DB::t('cai_dat')) as $r) $cache[$r['khoa']] = $r['gia_tri']; } catch (Exception $e) {}
    }
    return array_key_exists($k, $cache) ? $cache[$k] : $default;
}
function setting_set($k, $v)
{
    DB::query('INSERT INTO ' . DB::t('cai_dat') . ' (khoa, gia_tri) VALUES (?, ?) ON DUPLICATE KEY UPDATE gia_tri = VALUES(gia_tri)', array($k, (string)$v));
    if (is_array($GLOBALS['XTM_SETTINGS'])) $GLOBALS['XTM_SETTINGS'][$k] = (string)$v;
}

function not_found($title = 'Không tìm thấy trang', $msg = 'Đường dẫn không tồn tại hoặc đã được thay đổi.')
{
    http_response_code(404);
    render_message($title, $msg);
    exit;
}
function forbidden($msg = 'Tài khoản của anh/chị không có quyền thực hiện thao tác này.')
{
    http_response_code(403);
    render_message('Không có quyền truy cập', $msg);
    exit;
}
