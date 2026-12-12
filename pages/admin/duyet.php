<?php
/** Hàng đợi duyệt số liệu theo kỳ. */
use XaThongMinh\HoSo;

require __DIR__ . '/_common.php';
Auth::require(array('xa', 'he_thong'));
$xa = current_xa();
$ky = chon_ky($xa);
$tg = ten_goi_thon(); $tgl = ten_goi_thon(true);
$loc = get('loc', 'cho');
$c = HoSo::statusCounts($xa['id'], $ky['id']);
$cond = array('cho' => 'h.trang_thai = 2', 'bo_sung' => 'h.trang_thai = 3', 'da_duyet' => 'h.trang_thai = 4', 'chua' => '(h.id IS NULL OR h.trang_thai IN (0,1))', 'tat_ca' => '1=1');
if (!isset($cond[$loc])) $loc = 'cho';
$rows = DB::all('SELECT t.id thon_id, t.ten, h.*, tg.ho_ten nguoi_gui_ten,
    (SELECT COUNT(*) FROM ' . DB::t('gia_tri') . ' g WHERE g.ho_so_id = h.id) so_o,
    (SELECT COUNT(*) FROM ' . DB::t('dinh_kem') . ' d WHERE d.ho_so_id = h.id) so_tep
    FROM ' . DB::t('thon') . ' t LEFT JOIN ' . DB::t('ho_so') . ' h ON h.thon_id = t.id AND h.ky_id = ?
    LEFT JOIN ' . DB::t('tai_khoan') . ' tg ON tg.id = h.nguoi_gui
    WHERE t.xa_id = ? AND t.trang_thai = 1 AND ' . $cond[$loc] . ' ORDER BY h.ngay_gui IS NULL, h.ngay_gui, t.thu_tu, t.ten', array($ky['id'], $xa['id']));
$soCt = count(\XaThongMinh\ChiTieu::forXa($xa['id']));

admin_start('Duyệt số liệu', null, ky_select($xa, $ky, array('loc' => $loc)));
echo '<div class="tabs">';
foreach (array('cho' => array('Chờ duyệt', $c[2]), 'bo_sung' => array('Cần bổ sung', $c[3]), 'chua' => array('Chưa gửi', $c[0] + $c[1]), 'da_duyet' => array('Đã duyệt', $c[4]), 'tat_ca' => array('Tất cả', $c['tong'])) as $k => $v) {
    echo '<a href="?ky=' . (int)$ky['id'] . '&loc=' . $k . '"' . ($loc === $k ? ' class="on"' : '') . '>' . h($v[0]) . ' (' . (int)$v[1] . ')</a>';
}
echo '</div>';
if ($loc === 'cho' && $rows) echo '<div class="page-actions" style="justify-content:flex-start;margin:0 0 12px"><a class="btn btn-green" href="' . h(u('quan-tri/ho-so?thon=' . $rows[0]['thon_id'] . '&ky=' . $ky['id'] . '&tiep=1')) . '">' . icon('check') . 'Duyệt lần lượt ' . count($rows) . ' hồ sơ</a></div>';
echo '<div class="card flush"><div class="table-wrap"><table class="tbl stack"><thead><tr><th>' . h($tg) . '</th><th>Trạng thái</th><th class="num">Số ô đã nhập</th><th class="num">Tệp</th><th>Gửi lúc</th><th>Ghi chú</th><th></th></tr></thead><tbody>';
foreach ($rows as $r) {
    $tt = $r['id'] === null ? 0 : (int)$r['trang_thai'];
    echo '<tr><td data-l="' . h($tg) . '"><b>' . h($r['ten']) . '</b></td><td data-l="Trạng thái">' . badge_ho_so($tt) . '</td><td class="num" data-l="Đã nhập">' . so($r['so_o']) . '/' . $soCt . '</td><td class="num" data-l="Tệp">' . so($r['so_tep']) . '</td>';
    echo '<td data-l="Gửi lúc" class="small">' . h(ngay($r['ngay_gui'], true)) . ($r['nguoi_gui_ten'] ? '<br><span class="muted">' . h($r['nguoi_gui_ten']) . '</span>' : '') . '</td><td data-l="Ghi chú" class="small">' . h(mb_strimwidth((string)$r['ghi_chu_xu_ly'], 0, 80, '…', 'UTF-8')) . '</td>';
    echo '<td><div class="actions"><a class="btn btn-sm ' . ($tt === 2 ? 'btn-green' : '') . '" href="' . h(u('quan-tri/ho-so?thon=' . $r['thon_id'] . '&ky=' . $ky['id'])) . '">' . ($tt === 2 ? 'Xem & duyệt' : 'Mở') . '</a></div></td></tr>';
}
if (!$rows) echo '<tr><td colspan="7" class="empty">Không có hồ sơ nào trong mục này.</td></tr>';
echo '</tbody></table></div></div>';
admin_end();
