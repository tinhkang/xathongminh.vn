<?php
/**
 * Xã Thông Minh — điểm vào duy nhất của website.
 * .htaccess chuyển mọi đường dẫn không phải tệp tĩnh về đây; Router chọn trang trong pages/.
 */
require __DIR__ . '/includes/bootstrap.php';

class Router
{
    public static $route = '';
    public static $params = array();

    public static function tenantRoutes()
    {
        return array(
            '' => 'public/home.php',
            'thon/([a-z0-9-]+)' => 'public/thon.php',
            'gop-y' => 'public/gop_y.php',
            'gop-y/tra-cuu' => 'public/gop_y_tra_cuu.php',
            'CongKhai/(\d+)' => 'public/legacy.php',
            'noi-dung/(\d+)' => 'public/noi_dung.php',
            'thon-([a-z0-9-]+)' => 'public/legacy_slug.php',
            '(net-rieng|ocop|du-an|co-so|tin-tuc)' => 'public/danh_muc.php',
            'ban-do' => 'public/ban_do.php',
            'album' => 'public/album.php',
            'dang-nhap' => 'shared/login.php',
            'dang-xuat' => 'shared/logout.php',
            'quan-tri/mat-khau' => 'shared/mat_khau.php',
            'tep/(\d+)' => 'admin/tep.php',
            'quan-tri' => 'admin/dashboard.php',
            'quan-tri/thon' => 'admin/thon_list.php',
            'quan-tri/thon/sua' => 'admin/thon_edit.php',
            'quan-tri/ho-so' => 'admin/ho_so.php',
            'quan-tri/duyet' => 'admin/duyet.php',
            'quan-tri/ky' => 'admin/ky.php',
            'quan-tri/chi-tieu' => 'admin/chi_tieu.php',
            'quan-tri/tong-hop' => 'admin/tong_hop.php',
            'quan-tri/nhap-excel' => 'admin/nhap_excel.php',
            'quan-tri/tai-khoan' => 'admin/tai_khoan.php',
            'quan-tri/can-bo' => 'admin/can_bo.php',
            'quan-tri/gop-y' => 'admin/gop_y.php',
            'quan-tri/cai-dat' => 'admin/cai_dat.php',
            'quan-tri/nhat-ky' => 'admin/nhat_ky.php',
            'quan-tri/lich-su' => 'admin/lich_su.php',
            'quan-tri/qr' => 'admin/qr.php',
            'quan-tri/sao-luu' => 'admin/sao_luu.php',
            'quan-tri/so-lieu-xa' => 'admin/so_lieu_xa.php',
            'quan-tri/noi-dung' => 'admin/noi_dung.php',
            'quan-tri/noi-dung/sua' => 'admin/noi_dung_sua.php',
            'quan-tri/album' => 'admin/album.php',
        );
    }

    public static function platformRoutes()
    {
        return array(
            '' => 'platform/home.php',
            'tim-xa' => 'platform/tim_xa.php',
            'dang-ky' => 'platform/dang_ky.php',
            'dang-nhap' => 'shared/login.php',
            'dang-xuat' => 'shared/logout.php',
            'quan-tri/mat-khau' => 'shared/mat_khau.php',
            'quan-tri' => 'platform/dashboard.php',
            'quan-tri/xa' => 'platform/xa.php',
            'quan-tri/dang-ky' => 'platform/dang_ky_admin.php',
            'quan-tri/tai-khoan' => 'platform/tai_khoan.php',
            'quan-tri/nhat-ky' => 'platform/nhat_ky.php',
            'quan-tri/chuyen-du-lieu' => 'platform/chuyen_du_lieu.php',
        );
    }

    public static function dispatch($path, array $routes)
    {
        $path = trim(rawurldecode($path), '/');
        foreach ($routes as $pattern => $file) {
            if (preg_match('#^' . $pattern . '$#', $path, $m)) {
                self::$route = $pattern;
                self::$params = array_slice($m, 1);
                require XTM_ROOT . '/pages/' . $file;
                return;
            }
        }
        not_found();
    }
}

try {
    if (!DB::tableExists('xa')) { header('Location: /install.php'); exit; }
    // Tự nâng cấp cấu trúc CSDL sau khi tải gói cập nhật (khóa để chỉ một yêu cầu chạy).
    if ((int)setting('schema_version', 0) < XTM_SCHEMA_VERSION && (int)DB::val("SELECT GET_LOCK('xtm_migrate', 10)") === 1) {
        try { if ((int)DB::val("SELECT gia_tri FROM " . DB::t('cai_dat') . " WHERE khoa = 'schema_version'") < XTM_SCHEMA_VERSION) xtm_migrate(); }
        finally { DB::val("SELECT RELEASE_LOCK('xtm_migrate')"); }
    }
} catch (Exception $e) {
    http_response_code(503);
    echo '<!doctype html><meta charset="utf-8"><title>Xã Thông Minh</title><p style="font:16px system-ui;max-width:640px;margin:60px auto">Website chưa kết nối được cơ sở dữ liệu. Mở <a href="/health.php">trang kiểm tra hệ thống</a> để xem nguyên nhân.</p>';
    exit;
}

$uri = isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '/';
$path = parse_url($uri, PHP_URL_PATH);
if ($path === null || $path === false) $path = '/';
list($ctx, $rest) = tenant_resolve(isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : '', $path);

if ($ctx === 'missing') {
    not_found('Xã chưa tham gia nền tảng', 'Địa chỉ này chưa được gán cho xã/phường nào trên Xã Thông Minh. Vui lòng kiểm tra lại đường dẫn hoặc về trang chủ xathongminh.vn.');
}
if ($ctx === 'paused') {
    $r = trim($rest, '/');
    if (!in_array($r, array('dang-nhap', 'dang-xuat'), true) && !(starts_with($r, 'quan-tri') && Auth::isSystem())) {
        http_response_code(503);
        render_message('Trang đang tạm dừng', current_xa()['ten'] . ' đang tạm dừng trang thông tin trên nền tảng Xã Thông Minh.');
        exit;
    }
}
Router::dispatch($rest, $ctx === 'platform' ? Router::platformRoutes() : Router::tenantRoutes());
