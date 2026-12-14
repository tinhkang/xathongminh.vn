<?php
/** Lịch sử thay đổi của một hồ sơ kỳ hoặc của một thôn. */
require __DIR__ . '/_common.php';
$u = Auth::require();
$xa = current_xa();
$hsId = get_int('ho_so');
$thonId = $u['vai_tro'] === 'thon' ? (int)$u['thon_id'] : get_int('thon');
$title = 'Lịch sử cập nhật';
$where = 'l.xa_id = ?'; $params = array($xa['id']);
if ($hsId) {
    $hs = DB::one('SELECT h.*, t.ten, k.nam, k.dot FROM ' . DB::t('ho_so') . ' h JOIN ' . DB::t('thon') . ' t ON t.id = h.thon_id JOIN ' . DB::t('ky') . ' k ON k.id = h.ky_id WHERE h.id = ? AND h.xa_id = ?', array($hsId, $xa['id']));
    if (!$hs || !Auth::canThon($hs['thon_id'])) not_found();
    $where .= ' AND l.ho_so_id = ?'; $params[] = $hsId;
    $title = 'Lịch sử · ' . $hs['ten'] . ' · ' . ten_ky($hs);
} elseif ($thonId) {
    $t = thon_by_id($xa, $thonId);
    if (!$t || !Auth::canThon($t['id'])) not_found();
    $where .= ' AND l.thon_id = ?'; $params[] = $thonId;
    $title = 'Lịch sử · ' . $t['ten'];
} elseif (!Auth::isXa()) forbidden();
$per = 100; $page = max(1, get_int('trang', 1));
$total = (int)DB::val('SELECT COUNT(*) FROM ' . DB::t('lich_su') . ' l WHERE ' . $where, $params);
$rows = DB::all('SELECT l.*, t.ho_ten, th.ten ten_thon, k.nam, k.dot FROM ' . DB::t('lich_su') . ' l LEFT JOIN ' . DB::t('tai_khoan') . ' t ON t.id = l.tai_khoan_id LEFT JOIN ' . DB::t('thon') . ' th ON th.id = l.thon_id LEFT JOIN ' . DB::t('ho_so') . ' h ON h.id = l.ho_so_id LEFT JOIN ' . DB::t('ky') . ' k ON k.id = h.ky_id WHERE ' . $where . ' ORDER BY l.id DESC LIMIT ' . $per . ' OFFSET ' . (($page - 1) * $per), $params);
admin_start($title, $u['vai_tro'] === 'thon' ? 'quan-tri/lich-su' : 'quan-tri/thon');
echo '<div class="card flush"><div class="table-wrap"><table class="tbl stack"><thead><tr><th>Thời gian</th><th>Người cập nhật</th><th>' . h(ten_goi_thon()) . ' · kỳ</th><th>Nội dung</th><th>Giá trị cũ</th><th>Giá trị mới</th></tr></thead><tbody>';
foreach ($rows as $r) {
    $cu = $r['cu']; $moi = $r['moi'];
    if ($r['loai'] === 'trang_thai') {
        $parts = explode('|', (string)$moi, 2);
        $cu = trang_thai_ho_so((int)$cu)[0];
        $moi = trang_thai_ho_so((int)$parts[0])[0] . (isset($parts[1]) ? ' — ' . $parts[1] : '');
    }
    echo '<tr><td data-l="Thời gian" class="nowrap">' . h(ngay($r['thoi_gian'], true)) . '</td><td data-l="Người">' . h($r['ho_ten']) . '</td><td data-l="Thôn · kỳ" class="small">' . h($r['loai'] === 'xa' ? 'Cấp xã' : ($r['loai'] === 'noi_dung' ? 'Trang xã' : $r['ten_thon'])) . ($r['nam'] ? '<br><span class="muted">' . h(ten_ky($r)) . '</span>' : '<br><span class="muted">Thông tin chung</span>') . '</td>';
    echo '<td data-l="Nội dung">' . ($r['loai'] === 'trang_thai' ? '<b>' . h($r['truong']) . '</b>' : h($r['truong'])) . '</td><td data-l="Cũ"><span class="diff-old">' . nl2br(h(mb_strimwidth((string)$cu, 0, 200, '…', 'UTF-8'))) . '</span></td><td data-l="Mới"><span class="diff-new">' . nl2br(h(mb_strimwidth((string)$moi, 0, 300, '…', 'UTF-8'))) . '</span></td></tr>';
}
if (!$rows) echo '<tr><td colspan="6" class="empty">Chưa có thay đổi nào.</td></tr>';
echo '</tbody></table></div></div>' . pager($total, $per, $page, array_filter(array('ho_so' => $hsId ?: null, 'thon' => get_int('thon') ?: null)));
admin_end();
