<?php
/** Tổng quan quản trị cấp xã / cấp thôn. */
use XaThongMinh\HoSo;

require __DIR__ . '/_common.php';
$u = Auth::require();
$xa = current_xa();
$ky = chon_ky($xa);
$tg = ten_goi_thon(); $tgl = ten_goi_thon(true);

/* ---------- Cán bộ thôn ---------- */
if ($u['vai_tro'] === 'thon') {
    $thon = thon_by_id($xa, $u['thon_id']);
    if (!$thon) forbidden('Tài khoản chưa được gán ' . $tgl . '. Liên hệ cán bộ xã.');
    $hs = HoSo::get($ky['id'], $thon['id'], false);
    $tt = $hs ? (int)$hs['trang_thai'] : 0;
    $list = DB::all('SELECT h.*, k.nam, k.dot FROM ' . DB::t('ho_so') . ' h JOIN ' . DB::t('ky') . ' k ON k.id = h.ky_id WHERE h.thon_id = ? ORDER BY k.nam DESC, k.dot DESC', array($thon['id']));
    admin_start('Xin chào, ' . $u['ho_ten']);
    echo '<div class="card"><div class="hs-head"><div><h2 class="mb0">' . h($thon['ten']) . '</h2><div class="hs-meta"><span>Kỳ ' . h(ten_ky($ky)) . '</span>' . ($ky['han_nop'] ? '<span>Hạn gửi: <b>' . h(ngay($ky['han_nop'])) . '</b></span>' : '') . '</div></div>' . badge_ho_so($tt) . '</div>';
    if ($tt === 3 && $hs['ghi_chu_xu_ly']) echo '<div class="alert alert-warning mt"><b>Xã yêu cầu bổ sung:</b> ' . nl2br(h($hs['ghi_chu_xu_ly'])) . '</div>';
    $msg = array(0 => 'Chưa nhập số liệu kỳ này. Bấm “Nhập số liệu” để bắt đầu.', 1 => 'Đang nhập dở. Khi nhập xong, bấm “Gửi xã duyệt”.', 2 => 'Đã gửi, đang chờ xã duyệt. Trong lúc chờ không sửa được số liệu.', 3 => 'Xã yêu cầu bổ sung. Sửa theo ghi chú rồi gửi lại.', 4 => 'Số liệu kỳ này đã được xã duyệt. Cảm ơn anh/chị!');
    echo '<p class="mt">' . h($msg[$tt]) . '</p><div class="form-actions"><a class="btn btn-primary" href="' . h(u('quan-tri/ho-so?ky=' . $ky['id'])) . '">' . icon('form') . ($tt >= 2 && $tt !== 3 ? 'Xem số liệu' : 'Nhập số liệu') . '</a><a class="btn" href="' . h(u('quan-tri/thon/sua')) . '">' . icon('village') . 'Thông tin ' . h($tgl) . '</a><a class="btn" href="' . h(u('thon/' . $thon['slug'])) . '" target="_blank" rel="noopener">' . icon('globe') . 'Trang công khai</a></div></div>';
    echo '<div class="card flush"><div class="card-head"><h2>Các kỳ đã cập nhật</h2></div><table class="tbl"><thead><tr><th>Kỳ</th><th>Trạng thái</th><th>Cập nhật</th><th></th></tr></thead><tbody>';
    foreach ($list as $r) echo '<tr><td>' . h(ten_ky($r)) . '</td><td>' . badge_ho_so($r['trang_thai']) . '</td><td class="small muted">' . h(ngay($r['ngay_cap_nhat'], true)) . '</td><td class="right"><a href="' . h(u('quan-tri/ho-so?ky=' . $r['ky_id'])) . '">Xem</a></td></tr>';
    if (!$list) echo '<tr><td colspan="4" class="empty">Chưa có kỳ nào.</td></tr>';
    echo '</tbody></table></div>';
    admin_end();
    exit;
}

/* ---------- Cán bộ xã ---------- */
Auth::require(array('xa', 'he_thong'));
$c = HoSo::statusCounts($xa['id'], $ky['id']);
$tong = max(1, $c['tong']);
$thonList = DB::all('SELECT t.*, h.trang_thai tt, h.ngay_cap_nhat cap_nhat, h.ngay_gui FROM ' . DB::t('thon') . ' t LEFT JOIN ' . DB::t('ho_so') . ' h ON h.thon_id = t.id AND h.ky_id = ? WHERE t.xa_id = ? AND t.trang_thai = 1 ORDER BY t.thu_tu, t.ten', array($ky['id'], $xa['id']));
$recent = DB::all('SELECT l.*, t.ho_ten, th.ten ten_thon FROM ' . DB::t('lich_su') . " l LEFT JOIN " . DB::t('tai_khoan') . ' t ON t.id = l.tai_khoan_id LEFT JOIN ' . DB::t('thon') . " th ON th.id = l.thon_id WHERE l.xa_id = ? AND l.loai = 'trang_thai' ORDER BY l.id DESC LIMIT 8", array($xa['id']));
$setup = array(
    array('Thêm danh sách ' . $tgl, (int)$c['tong'] > 0, 'quan-tri/thon'),
    array('Cấp tài khoản cho cán bộ ' . $tgl, (int)DB::val('SELECT COUNT(*) FROM ' . DB::t('tai_khoan') . " WHERE xa_id = ? AND vai_tro = 'thon'", array($xa['id'])) > 0, 'quan-tri/tai-khoan'),
    array('Nhập giới thiệu, liên hệ của xã', trim((string)$xa['gioi_thieu']) !== '' && trim((string)$xa['dien_thoai']) !== '', 'quan-tri/cai-dat'),
    array('Cập nhật danh bạ cán bộ xã', (int)DB::val('SELECT COUNT(*) FROM ' . DB::t('can_bo') . ' WHERE xa_id = ?', array($xa['id'])) > 0, 'quan-tri/can-bo'),
);
$setupDone = count(array_filter($setup, function ($s) { return $s[1]; }));

admin_start('Tổng quan', null, ky_select($xa, $ky));
if ($setupDone < count($setup)) {
    echo '<div class="card"><div class="card-head"><h2>Bắt đầu sử dụng</h2><span class="muted small">' . $setupDone . '/' . count($setup) . ' bước</span></div><ol style="margin:0;padding-left:20px">';
    foreach ($setup as $s) echo '<li style="margin:5px 0">' . ($s[1] ? '<s class="muted">' . h($s[0]) . '</s> ' . icon('check', 'ic') : '<a href="' . h(u($s[2])) . '">' . h($s[0]) . '</a>') . '</li>';
    echo '</ol></div>';
}
echo '<div class="grid g4 mb">';
echo '<div class="stat"><b>' . so($c['tong']) . '</b><span>' . h($tgl) . ' đang quản lý</span></div>';
echo '<div class="stat green"><b>' . so($c[4]) . '</b><span>đã duyệt kỳ ' . h(ten_ky($ky)) . '</span></div>';
echo '<div class="stat amber"><b>' . so($c[2]) . '</b><span>chờ duyệt' . ($c[2] ? ' · <a href="' . h(u('quan-tri/duyet?ky=' . $ky['id'])) . '">Duyệt ngay</a>' : '') . '</span></div>';
echo '<div class="stat red"><b>' . so($c[0] + $c[1] + $c[3]) . '</b><span>chưa gửi / cần bổ sung</span></div></div>';
echo '<div class="card"><div class="card-head"><h2>Tiến độ kỳ ' . h(ten_ky($ky)) . '</h2><span class="muted small">' . round($c[4] / $tong * 100) . '% đã duyệt' . ($ky['han_nop'] ? ' · hạn gửi ' . h(ngay($ky['han_nop'])) : '') . '</span></div><div class="progress"><i style="width:' . round($c[4] / $tong * 100) . '%"></i></div></div>';
echo '<div class="grid g2"><div class="card flush"><div class="card-head"><h2>Tình trạng từng ' . h($tgl) . '</h2><a href="' . h(u('quan-tri/thon?ky=' . $ky['id'])) . '">Quản lý</a></div><div class="table-wrap"><table class="tbl"><tbody>';
foreach ($thonList as $t) echo '<tr><td><a href="' . h(u('quan-tri/ho-so?thon=' . $t['id'] . '&ky=' . $ky['id'])) . '"><b>' . h($t['ten']) . '</b></a></td><td>' . badge_ho_so($t['tt'] === null ? 0 : $t['tt']) . '</td><td class="small muted right">' . h(ngay($t['cap_nhat'], true)) . '</td></tr>';
if (!$thonList) echo '<tr><td class="empty">Chưa có ' . h($tgl) . ' nào. <a href="' . h(u('quan-tri/thon')) . '">Thêm ngay</a></td></tr>';
echo '</tbody></table></div></div><div class="card"><h2>Hoạt động gần đây</h2><ul class="timeline">';
foreach ($recent as $r) {
    $cls = strpos($r['moi'], '4') === 0 ? 'ok' : (strpos($r['moi'], '3') === 0 ? 'bad' : 'send');
    echo '<li class="' . $cls . '"><b>' . h($r['ten_thon']) . '</b>: ' . h($r['truong']) . '<small>' . h($r['ho_ten']) . ' · ' . h(ngay($r['thoi_gian'], true)) . '</small></li>';
}
if (!$recent) echo '<li>Chưa có hoạt động.</li>';
echo '</ul></div></div>';
admin_end();
