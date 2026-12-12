<?php
/**
 * Nhận diện xã đang truy cập.
 *   thachha.xathongminh.vn/...     → xã có slug "thachha"
 *   xathongminh.vn/x/thachha/...   → như trên (khi chưa có DNS wildcard)
 *   ten-mien-rieng.gov.vn/...      → xã khai báo tên miền riêng
 *   xathongminh.vn/...             → trang nền tảng gốc
 */

$GLOBALS['XTM_XA'] = null;
$GLOBALS['XTM_BASE'] = '';

function current_xa() { return $GLOBALS['XTM_XA']; }
function is_platform() { return $GLOBALS['XTM_XA'] === null; }

/** Trả về [ngữ cảnh, đường dẫn còn lại]. ngữ cảnh: 'platform' | 'xa' | 'missing' */
function tenant_resolve($host, $path)
{
    $host = strtolower(preg_replace('/:\d+$/', '', (string)$host));
    $base = strtolower(BASE_DOMAIN);
    $xa = null;
    $slug = null;

    if (preg_match('#^/x/([a-z0-9-]{2,80})(/.*)?$#', $path, $m)) {
        $slug = $m[1];
        $path = isset($m[2]) && $m[2] !== '' ? $m[2] : '/';
        $GLOBALS['XTM_BASE'] = '/x/' . $slug;
    } elseif ($host !== $base && $host !== 'www.' . $base && ends_with($host, '.' . $base)) {
        $slug = substr($host, 0, -strlen('.' . $base));
        if (strpos($slug, '.') !== false) $slug = null;
    } elseif ($host !== $base && $host !== 'www.' . $base && $host !== 'localhost' && $host !== '127.0.0.1') {
        $xa = DB::one('SELECT * FROM ' . DB::t('xa') . ' WHERE ten_mien_rieng = ? LIMIT 1', array($host));
        if (!$xa) return array('platform', $path);
    }

    if ($slug !== null) {
        $xa = DB::one('SELECT * FROM ' . DB::t('xa') . ' WHERE slug = ? LIMIT 1', array($slug));
        if (!$xa) return array('missing', $path);
    }
    if ($xa) {
        $GLOBALS['XTM_XA'] = $xa;
        return array((int)$xa['trang_thai'] === 1 ? 'xa' : 'paused', $path);
    }
    return array('platform', $path);
}

/** Tên gọi đơn vị dưới xã (Thôn / Tổ dân phố / Bản / Ấp...). */
function ten_goi_thon($lower = false)
{
    $xa = current_xa();
    $t = $xa && !empty($xa['ten_goi_thon']) ? $xa['ten_goi_thon'] : 'Thôn';
    return $lower ? mb_strtolower($t, 'UTF-8') : $t;
}

function ten_tinh($ma)
{
    static $cache = array();
    if (!isset($cache[$ma])) $cache[$ma] = (string)DB::val('SELECT ten FROM ' . DB::t('dm_tinh') . ' WHERE ma = ?', array($ma));
    return $cache[$ma];
}

/** Tạo slug tên miền con không trùng cho một xã trong danh mục (thêm tên tỉnh khi trùng). */
function xa_slug_moi($maDvhc)
{
    $x = DB::one('SELECT d.*, t.slug AS tinh_slug FROM ' . DB::t('dm_xa') . ' d JOIN ' . DB::t('dm_tinh') . ' t ON t.ma = d.ma_tinh WHERE d.ma = ?', array($maDvhc));
    if (!$x) return null;
    $cands = array($x['slug'], $x['slug'] . '-' . str_replace('-', '', $x['tinh_slug']), $x['slug'] . '-' . $x['ma']);
    $dupInCatalog = (int)DB::val('SELECT COUNT(*) FROM ' . DB::t('dm_xa') . ' WHERE slug = ?', array($x['slug'])) > 1;
    if ($dupInCatalog) array_shift($cands); // tên trùng ở nhiều tỉnh: luôn kèm tên tỉnh để khỏi tranh chấp về sau
    foreach ($cands as $c) {
        if (in_array($c, reserved_slugs(), true)) continue;
        if (!DB::val('SELECT id FROM ' . DB::t('xa') . ' WHERE slug = ?', array($c))) return $c;
    }
    return null;
}

function reserved_slugs()
{
    return array('www', 'mail', 'api', 'admin', 'quan-tri', 'quantri', 'static', 'assets', 'cdn', 'ftp', 'test', 'demo', 'x', 'app', 'nongnghiep', 'quangbinh', 'csdlthon');
}
