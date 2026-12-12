<?php
/** Tìm xã/phường theo tên (JSON) — dùng cho ô tìm kiếm trang chủ và biểu mẫu đăng ký. */
$q = plain(get('q'));
$tinh = preg_replace('/\D/', '', get('tinh'));
$chiThamGia = get('tham_gia') === '1';
if (mb_strlen($q) < 2 && $tinh === '') json_out(array('ket_qua' => array()));
if (!rate_limit('tim-xa|' . ip_hash(), 120, 60)) json_out(array('ket_qua' => array(), 'loi' => 'Tìm quá nhanh, vui lòng thử lại sau ít giây.'), 429);

$where = array();
$params = array();
if ($q !== '') {
    foreach (preg_split('/\s+/', $q) as $w) { if ($w === '') continue; $where[] = 'd.tim_kiem LIKE ?'; $params[] = '%' . $w . '%'; }
}
if ($tinh !== '') { $where[] = 'd.ma_tinh = ?'; $params[] = $tinh; }
if ($chiThamGia) $where[] = 'x.id IS NOT NULL AND x.trang_thai = 1';
$sql = 'SELECT d.ma, d.ten, d.loai, t.ten AS tinh, x.slug, x.trang_thai, x.ten_mien_rieng FROM ' . DB::t('dm_xa') . ' d
        JOIN ' . DB::t('dm_tinh') . ' t ON t.ma = d.ma_tinh
        LEFT JOIN ' . DB::t('xa') . ' x ON x.ma_dvhc = d.ma
        ' . ($where ? 'WHERE ' . implode(' AND ', $where) : '') . '
        ORDER BY ' . ($q === '' ? 'd.ten LIMIT 400' : '(x.id IS NULL), (d.tim_kiem = ?) DESC, d.ten LIMIT 30');
if ($q !== '') $params[] = $q;
$out = array();
foreach (DB::all($sql, $params) as $r) {
    $item = array('ma' => $r['ma'], 'ten' => $r['ten'], 'tinh' => $r['tinh'], 'tham_gia' => $r['slug'] && (int)$r['trang_thai'] === 1);
    if ($item['tham_gia']) $item['url'] = xa_url($r);
    $out[] = $item;
}
json_out(array('ket_qua' => $out));
