<?php
/** Khung giao diện: trang quản trị, trang công khai của xã, trang nền tảng. */

function icon($name, $cls = 'ic')
{
    static $p = array(
        'home' => '<path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V21h14V9.5"/><path d="M10 21v-6h4v6"/>',
        'village' => '<path d="M3 21h18"/><path d="M5 21V11l4-3 4 3v10"/><path d="M13 21v-7l3-2 3 2v7"/><path d="M8 21v-4h2v4"/>',
        'form' => '<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 8h8M8 12h8M8 16h5"/>',
        'check' => '<path d="m5 12 4.5 4.5L19 7"/>',
        'check-circle' => '<circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>',
        'chart' => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
        'list' => '<path d="M9 6h12M9 12h12M9 18h12"/><circle cx="4" cy="6" r="1"/><circle cx="4" cy="12" r="1"/><circle cx="4" cy="18" r="1"/>',
        'upload' => '<path d="M12 16V4M7 9l5-5 5 5"/><path d="M4 16v3a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-3"/>',
        'download' => '<path d="M12 4v12M7 11l5 5 5-5"/><path d="M4 16v3a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-3"/>',
        'users' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><path d="M16 4.5a3.5 3.5 0 0 1 0 7M18 14a6 6 0 0 1 3.5 6"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
        'phone' => '<path d="M5 3h4l2 5-2.5 1.5a11 11 0 0 0 6 6L16 13l5 2v4a2 2 0 0 1-2 2A17 17 0 0 1 3 5a2 2 0 0 1 2-2"/>',
        'mail' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
        'settings' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/>',
        'qr' => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><path d="M14 14h3v3h-3zM20 14v.01M14 20h.01M17 20h4v-3"/>',
        'history' => '<path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5M12 7v5l3 2"/>',
        'shield' => '<path d="M12 3 4 6v6c0 5 3.5 8 8 9 4.5-1 8-4 8-9V6z"/>',
        'database' => '<ellipse cx="12" cy="5" rx="8" ry="3"/><path d="M4 5v14c0 1.7 3.6 3 8 3s8-1.3 8-3V5"/><path d="M4 12c0 1.7 3.6 3 8 3s8-1.3 8-3"/>',
        'logout' => '<path d="M15 4h4a1 1 0 0 1 1 1v14a1 1 0 0 1-1 1h-4"/><path d="M10 17l5-5-5-5M15 12H3"/>',
        'key' => '<circle cx="8" cy="15" r="4"/><path d="m11 12 9-9M16 7l3 3"/>',
        'edit' => '<path d="M4 20h4L19 9l-4-4L4 16z"/><path d="m14 6 4 4"/>',
        'trash' => '<path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'search' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>',
        'eye' => '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
        'send' => '<path d="M22 2 11 13M22 2l-7 20-4-9-9-4z"/>',
        'undo' => '<path d="M9 14 4 9l5-5"/><path d="M4 9h11a5 5 0 0 1 0 10h-3"/>',
        'lock' => '<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
        'unlock' => '<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 7.5-2"/>',
        'printer' => '<path d="M6 9V3h12v6"/><rect x="3" y="9" width="18" height="8" rx="2"/><path d="M6 14h12v7H6z"/>',
        'globe' => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/>',
        'map' => '<path d="m9 4-6 2v14l6-2 6 2 6-2V4l-6 2z"/><path d="M9 4v14M15 6v14"/>',
        'clip' => '<path d="m21 11-8.5 8.5a5 5 0 0 1-7-7L14 4a3.3 3.3 0 0 1 4.7 4.7l-8.5 8.5a1.7 1.7 0 0 1-2.4-2.4L15.5 7"/>',
        'menu' => '<path d="M3 6h18M3 12h18M3 18h18"/>',
        'x' => '<path d="M6 6l12 12M18 6 6 18"/>',
        'arrow-right' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'building' => '<rect x="4" y="3" width="16" height="18" rx="1"/><path d="M9 7h2M13 7h2M9 11h2M13 11h2M9 15h2M13 15h2M10 21v-3h4v3"/>',
        'alert' => '<path d="M12 3 2 21h20z"/><path d="M12 10v5M12 18v.01"/>',
        'info' => '<circle cx="12" cy="12" r="9"/><path d="M12 11v6M12 7.5v.01"/>',
        'excel' => '<rect x="4" y="3" width="16" height="18" rx="2"/><path d="m9 8 6 8M15 8l-6 8"/>',
    );
    $d = isset($p[$name]) ? $p[$name] : $p['info'];
    return '<svg class="' . h($cls) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>';
}

/** Logo nền tảng Xã Thông Minh (không dùng Quốc huy). */
function xtm_logo($size = 40)
{
    return '<img class="xtm-logo" src="' . h(asset('img/xtm-logo.svg')) . '" alt="" width="' . (int)$size . '" height="' . (int)$size . '">';
}

/** Dấu nhận diện của xã: logo do xã tự tải lên; chưa có thì dùng chữ viết tắt tên xã. */
function xa_mark($xa, $size = 40)
{
    if ($xa && !empty($xa['logo'])) return '<img class="xa-mark" src="/' . h(ltrim($xa['logo'], '/')) . '" alt="" width="' . (int)$size . '" height="' . (int)$size . '" style="object-fit:contain">';
    if (!$xa) return xtm_logo($size);
    return '<span class="xa-mono" style="width:' . (int)$size . 'px;height:' . (int)$size . 'px;font-size:' . round($size * 0.36) . 'px" aria-hidden="true">' . h(initials(ten_ngan($xa['ten']))) . '</span>';
}

/** Thư viện bản đồ + cấu hình nguồn ô bản đồ. */
function map_assets()
{
    $cfg = array('tile' => MAP_TILE_URL, 'attr' => MAP_ATTRIBUTION, 'maxZoom' => 19);
    return '<link rel="stylesheet" href="' . h(asset('vendor/leaflet/leaflet.css')) . '"><script src="' . h(asset('vendor/leaflet/leaflet.js')) . '"></script>'
        . '<script>window.XTM_MAP=' . json_encode($cfg, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) . ';</script><script src="' . h(asset('js/map.js')) . '"></script>';
}

/** Tâm bản đồ của xã: tọa độ xã khai báo, không có thì để trống (bản đồ tự canh theo các điểm). */
function xa_map_center($xa)
{
    if ($xa && $xa['vi_do'] !== null && $xa['kinh_do'] !== null) return array((float)$xa['vi_do'], (float)$xa['kinh_do'], $xa['ban_do_zoom'] ? (int)$xa['ban_do_zoom'] : 14);
    return null;
}

function head_tags($title, $desc = '', $robots = true)
{
    $xa = current_xa();
    $favicon = $xa && !empty($xa['logo']) ? '/' . ltrim($xa['logo'], '/') : asset('img/favicon.png');
    $out = '<!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">';
    $out .= '<title>' . h($title) . '</title>';
    if ($desc !== '') $out .= '<meta name="description" content="' . h($desc) . '">';
    if (!$robots || APP_ENV === 'staging') $out .= '<meta name="robots" content="noindex,nofollow">';
    $out .= '<link rel="icon" href="' . h($favicon) . '"><link rel="apple-touch-icon" href="' . h(asset('img/icon-180.png')) . '">';
    $out .= '<link rel="preload" href="/assets/fonts/bvp-400.woff2" as="font" type="font/woff2" crossorigin>';
    return $out;
}

function staging_banner()
{
    return APP_ENV === 'staging' ? '<div class="staging">MÔI TRƯỜNG THỬ NGHIỆM — dữ liệu không phải số liệu chính thức</div>' : '';
}

/** Trang thông báo đơn giản (lỗi, không có quyền...). */
function render_message($title, $msg, $back = true)
{
    if (!headers_sent()) header('Content-Type: text/html; charset=utf-8');
    echo head_tags($title, '', false) . '<link rel="stylesheet" href="' . h(asset('css/app.css')) . '"></head><body class="msg-page">';
    echo '<main class="msg-box">' . xa_mark(current_xa(), 56) . '<h1>' . h($title) . '</h1><p>' . h($msg) . '</p>';
    if ($back) echo '<p><a class="btn" href="' . h(u('')) . '">Về trang chủ</a></p>';
    echo '</main></body></html>';
}

/* =================== QUẢN TRỊ =================== */

function admin_nav()
{
    $u = Auth::user();
    if (!$u) return array();
    if (is_platform()) {
        $pending = (int)DB::val('SELECT COUNT(*) FROM ' . DB::t('dang_ky') . ' WHERE trang_thai = 0');
        return array(
            array('quan-tri', 'home', 'Tổng quan'),
            array('quan-tri/xa', 'building', 'Xã/phường tham gia'),
            array('quan-tri/dang-ky', 'mail', 'Đăng ký tham gia', $pending),
            array('quan-tri/tai-khoan', 'users', 'Tài khoản quản trị'),
            array('quan-tri/nhat-ky', 'history', 'Nhật ký hệ thống'),
            array('quan-tri/chuyen-du-lieu', 'database', 'Chuyển dữ liệu hệ thống cũ'),
        );
    }
    $tg = ten_goi_thon();
    if ($u['vai_tro'] === 'thon') {
        return array(
            array('quan-tri', 'home', 'Tổng quan'),
            array('quan-tri/ho-so', 'form', 'Nhập số liệu'),
            array('quan-tri/thon/sua', 'village', 'Thông tin ' . mb_strtolower($tg, 'UTF-8')),
            array('quan-tri/lich-su', 'history', 'Lịch sử cập nhật'),
        );
    }
    $xa = current_xa();
    $choDuyet = (int)DB::val('SELECT COUNT(*) FROM ' . DB::t('ho_so') . ' WHERE xa_id = ? AND trang_thai = 2', array($xa['id']));
    $thuMoi = (int)DB::val('SELECT COUNT(*) FROM ' . DB::t('gop_y') . ' WHERE xa_id = ? AND trang_thai = 0', array($xa['id']));
    return array(
        array('quan-tri', 'home', 'Tổng quan'),
        array('-', '', 'Số liệu ' . mb_strtolower($tg, 'UTF-8')),
        array('quan-tri/thon', 'village', 'Danh sách ' . mb_strtolower($tg, 'UTF-8')),
        array('quan-tri/duyet', 'check-circle', 'Duyệt số liệu', $choDuyet),
        array('quan-tri/tong-hop', 'chart', 'Tổng hợp toàn xã'),
        array('quan-tri/nhap-excel', 'excel', 'Nhập từ Excel'),
        array('quan-tri/ky', 'calendar', 'Kỳ cập nhật'),
        array('quan-tri/chi-tieu', 'list', 'Bộ chỉ tiêu'),
        array('-', '', 'Hồ sơ xã'),
        array('quan-tri/so-lieu-xa', 'chart', 'Số liệu cấp xã'),
        array('quan-tri/noi-dung?loai=diem_den', 'map', 'Nét riêng – điểm đến'),
        array('quan-tri/noi-dung?loai=ocop', 'shield', 'Sản phẩm OCOP'),
        array('quan-tri/noi-dung?loai=du_an', 'building', 'Dự án – công trình'),
        array('quan-tri/noi-dung?loai=co_so', 'home', 'Cơ sở – thiết chế'),
        array('quan-tri/noi-dung?loai=tin', 'form', 'Tin đời sống'),
        array('quan-tri/album', 'eye', 'Album ảnh'),
        array('-', '', 'Trang công khai'),
        array('quan-tri/can-bo', 'phone', 'Danh bạ cán bộ'),
        array('quan-tri/gop-y', 'mail', 'Hòm thư góp ý', $thuMoi),
        array('quan-tri/qr', 'qr', 'Mã QR ' . mb_strtolower($tg, 'UTF-8')),
        array('quan-tri/cai-dat', 'settings', 'Thông tin trang xã'),
        array('-', '', 'Hệ thống'),
        array('quan-tri/tai-khoan', 'users', 'Tài khoản'),
        array('quan-tri/nhat-ky', 'history', 'Nhật ký thao tác'),
        array('quan-tri/sao-luu', 'database', 'Sao lưu dữ liệu'),
    );
}

function admin_start($title, $active = null, $actions = '')
{
    $u = Auth::user();
    $xa = current_xa();
    if ($active === null) $active = Router::$route;
    if (!headers_sent()) { header('Content-Type: text/html; charset=utf-8'); header('Cache-Control: no-store'); }
    echo head_tags($title . ' · ' . ($xa ? $xa['ten'] : 'Xã Thông Minh'), '', false);
    echo '<link rel="stylesheet" href="' . h(asset('css/admin.css')) . '"></head><body class="adm">' . staging_banner();
    echo '<div class="adm-shell"><aside class="adm-side" id="adm-side"><div class="adm-brand">' . xa_mark($xa, 36) . '<div><strong>' . h($xa ? $xa['ten'] : 'Xã Thông Minh') . '</strong><small>' . h($xa ? ten_tinh($xa['ma_tinh']) : 'Quản trị nền tảng') . '</small></div></div><nav class="adm-nav" aria-label="Chức năng quản trị">';
    foreach (admin_nav() as $it) {
        if ($it[0] === '-') { echo '<div class="adm-nav-group">' . h($it[2]) . '</div>'; continue; }
        $on = ($active === $it[0]) ? ' class="on" aria-current="page"' : '';
        $badge = !empty($it[3]) ? '<span class="badge">' . (int)$it[3] . '</span>' : '';
        echo '<a href="' . h(u($it[0])) . '"' . $on . '>' . icon($it[1]) . '<span>' . h($it[2]) . '</span>' . $badge . '</a>';
    }
    echo '</nav><div class="adm-side-foot">';
    if ($xa) echo '<a href="' . h(u('')) . '" target="_blank" rel="noopener">' . icon('globe') . '<span>Xem trang công khai</span></a>';
    echo '</div></aside><div class="adm-main"><header class="adm-top"><button class="adm-burger" type="button" aria-controls="adm-side" aria-expanded="false" aria-label="Mở danh mục">' . icon('menu') . '</button><h1>' . h($title) . '</h1><div class="adm-user">';
    if ($u) {
        echo '<details class="adm-menu"><summary><span class="av">' . h(initials($u['ho_ten'])) . '</span><span class="nm">' . h($u['ho_ten']) . '<small>' . h(Auth::roleName($u['vai_tro'])) . '</small></span></summary><div class="adm-menu-pop">';
        echo '<a href="' . h(u('quan-tri/mat-khau')) . '">' . icon('key') . 'Đổi mật khẩu</a>';
        echo '<form method="post" action="' . h(u('dang-xuat')) . '">' . csrf_field() . '<button type="submit">' . icon('logout') . 'Đăng xuất</button></form></div></details>';
    }
    echo '</div></header><main class="adm-content" id="noi-dung">';
    if ($actions !== '') echo '<div class="page-actions">' . $actions . '</div>';
    echo flashes();
}

function admin_end()
{
    echo '</main><footer class="adm-foot">Xã Thông Minh v' . h(XTM_VERSION) . ' · Nền tảng cơ sở dữ liệu thôn, tổ dân phố</footer></div></div>';
    echo '<script src="' . h(asset('js/admin.js')) . '" defer></script></body></html>';
}

/** Nhãn trạng thái hồ sơ số liệu. */
function trang_thai_ho_so($tt)
{
    $m = array(
        0 => array('Chưa cập nhật', 'muted'), 1 => array('Đang cập nhật', 'blue'), 2 => array('Chờ duyệt', 'amber'),
        3 => array('Cần bổ sung', 'red'), 4 => array('Đã duyệt', 'green'),
    );
    return isset($m[(int)$tt]) ? $m[(int)$tt] : array('Không rõ', 'muted');
}
function badge_ho_so($tt)
{
    $t = trang_thai_ho_so($tt);
    return '<span class="pill pill-' . $t[1] . '">' . h($t[0]) . '</span>';
}

function ten_ky(array $ky) { return ((int)$ky['dot'] === 1 ? '6 tháng đầu năm ' : '6 tháng cuối năm ') . $ky['nam']; }

function muc_do_ntm_list()
{
    return array(0 => 'Chưa xếp loại', 1 => 'Đạt chuẩn nông thôn mới', 2 => 'Đạt chuẩn nông thôn mới nâng cao', 3 => 'Đạt chuẩn nông thôn mới kiểu mẫu', 4 => 'Khu dân cư/tổ dân phố văn minh');
}

function khoi_list() { return array('dang' => 'Khối Đảng', 'cq' => 'Chính quyền', 'mt' => 'Mặt trận – Đoàn thể', 'an' => 'Quân sự – Công an'); }

/** Phân trang đơn giản. */
function pager($total, $per, $page, array $query = array())
{
    $pages = (int)ceil($total / max(1, $per));
    if ($pages <= 1) return '';
    $out = '<nav class="pager" aria-label="Phân trang">';
    for ($i = 1; $i <= $pages; $i++) {
        if ($pages > 9 && $i > 2 && $i < $pages - 1 && abs($i - $page) > 2) { if ($i === 3 || $i === $pages - 2) $out .= '<span>…</span>'; continue; }
        $q = http_build_query(array_merge($query, array('trang' => $i)));
        $out .= $i === $page ? '<b>' . $i . '</b>' : '<a href="?' . h($q) . '">' . $i . '</a>';
    }
    return $out . '</nav>';
}
