<?php
/** Hòm thư góp ý: tiếp nhận, xử lý, phản hồi người dân. */
require __DIR__ . '/_common.php';
$u = Auth::require(array('xa', 'he_thong'));
$xa = current_xa();
$loai = array(1 => 'Góp ý', 2 => 'Kiến nghị', 3 => 'Phản ánh');
$ttList = array(0 => array('Mới tiếp nhận', 'amber'), 1 => array('Đang xử lý', 'blue'), 2 => array('Đã xử lý', 'green'));

$id = get_int('id', post_int('id'));
if ($id) {
    $g = DB::one('SELECT g.*, t.ten ten_thon FROM ' . DB::t('gop_y') . ' g LEFT JOIN ' . DB::t('thon') . ' t ON t.id = g.thon_id WHERE g.id = ? AND g.xa_id = ?', array($id, $xa['id']));
    if (!$g) not_found();
    if (is_post()) {
        csrf_check();
        $tt = post_int('trang_thai', (int)$g['trang_thai']);
        if (!isset($ttList[$tt])) $tt = (int)$g['trang_thai'];
        $ph = mb_substr(trim(post('phan_hoi')), 0, 3000);
        $note = mb_substr(trim(post('ghi_chu')), 0, 2000);
        if ($tt === 2 && $ph === '' && trim((string)$g['phan_hoi']) === '') { flash('error', 'Khi chuyển sang “Đã xử lý”, vui lòng nhập nội dung phản hồi cho người dân.'); redirect('quan-tri/gop-y?id=' . $g['id']); }
        DB::update('gop_y', array('trang_thai' => $tt, 'phan_hoi' => $ph !== '' ? $ph : $g['phan_hoi'], 'ngay_cap_nhat' => now()), 'id = ?', array($g['id']));
        DB::insert('gop_y_xu_ly', array('gop_y_id' => $g['id'], 'tai_khoan_id' => $u['id'], 'trang_thai_truoc' => (int)$g['trang_thai'], 'trang_thai_sau' => $tt, 'ghi_chu' => trim(($note !== '' ? $note : '') . ($ph !== '' && $ph !== $g['phan_hoi'] ? "\n[Phản hồi công khai] " . $ph : '')) ?: null, 'thoi_gian' => now()));
        audit('xu_ly_gop_y', $g['ma'], $ttList[$tt][0]);
        flash('success', 'Đã cập nhật thư ' . $g['ma'] . '.');
        redirect('quan-tri/gop-y?id=' . $g['id']);
    }
    $hist = DB::all('SELECT x.*, t.ho_ten FROM ' . DB::t('gop_y_xu_ly') . ' x LEFT JOIN ' . DB::t('tai_khoan') . ' t ON t.id = x.tai_khoan_id WHERE x.gop_y_id = ? ORDER BY x.id DESC', array($g['id']));
    admin_start('Thư ' . $g['ma'], 'quan-tri/gop-y', '<a class="btn" href="' . h(u('quan-tri/gop-y')) . '">← Danh sách thư</a>');
    echo '<div class="grid g2"><div class="card"><div class="hs-head"><div><h2 class="mb0">' . h($g['tieu_de']) . '</h2><div class="hs-meta"><span>' . h($loai[(int)$g['loai']]) . '</span><span>' . h(ngay($g['ngay_gui'], true)) . '</span>' . ($g['ten_thon'] ? '<span>' . h($g['ten_thon']) . '</span>' : '') . '</div></div><span class="pill pill-' . $ttList[(int)$g['trang_thai']][1] . '">' . h($ttList[(int)$g['trang_thai']][0]) . '</span></div>';
    echo '<div style="white-space:pre-wrap;margin:16px 0;padding:14px;background:#fbf9f4;border-radius:8px;border:1px solid var(--line)">' . h($g['noi_dung']) . '</div>';
    echo '<dl class="kv"><dt>Người gửi</dt><dd>' . h($g['ho_ten'] ?: 'Không để tên') . '</dd><dt>Liên hệ</dt><dd>' . ($g['lien_he'] ? (preg_match('/^[0-9+().\s-]+$/', $g['lien_he']) ? '<a href="tel:' . h(tel($g['lien_he'])) . '">' . h($g['lien_he']) . '</a>' : h($g['lien_he'])) : '—') . '</dd><dt>Mã tra cứu</dt><dd><span class="secret">' . h($g['ma']) . '</span></dd></dl></div>';
    echo '<div><form method="post" class="card">' . csrf_field() . '<input type="hidden" name="id" value="' . (int)$g['id'] . '"><h2>Xử lý</h2><label>Trạng thái<select name="trang_thai">';
    foreach ($ttList as $k => $v) echo '<option value="' . $k . '"' . ((int)$g['trang_thai'] === $k ? ' selected' : '') . '>' . h($v[0]) . '</option>';
    echo '</select></label><label>Phản hồi cho người dân<span class="hint">Người gửi xem được khi tra cứu bằng mã thư. Không ghi thông tin cá nhân của người khác.</span><textarea name="phan_hoi" rows="4">' . h($g['phan_hoi']) . '</textarea></label><label>Ghi chú nội bộ (chỉ cán bộ xã thấy)<textarea name="ghi_chu" rows="2"></textarea></label><button class="btn btn-primary" type="submit">Lưu xử lý</button></form>';
    echo '<div class="card"><h2>Quá trình xử lý</h2><ul class="timeline">';
    foreach ($hist as $hx) echo '<li class="' . ((int)$hx['trang_thai_sau'] === 2 ? 'ok' : 'send') . '"><b>' . h($ttList[(int)$hx['trang_thai_sau']][0]) . '</b>' . ($hx['ghi_chu'] ? '<div style="white-space:pre-wrap">' . h($hx['ghi_chu']) . '</div>' : '') . '<small>' . h($hx['ho_ten']) . ' · ' . h(ngay($hx['thoi_gian'], true)) . '</small></li>';
    echo '<li><b>Người dân gửi thư</b><small>' . h(ngay($g['ngay_gui'], true)) . '</small></li></ul></div></div></div>';
    admin_end();
    exit;
}

$tt = get('tt', '0');
$where = 'g.xa_id = ?'; $params = array($xa['id']);
if ($tt !== 'all') { $where .= ' AND g.trang_thai = ?'; $params[] = (int)$tt; }
$counts = array();
foreach (DB::all('SELECT trang_thai, COUNT(*) n FROM ' . DB::t('gop_y') . ' WHERE xa_id = ? GROUP BY trang_thai', array($xa['id'])) as $r) $counts[(int)$r['trang_thai']] = (int)$r['n'];
$per = 30; $page = max(1, get_int('trang', 1));
$total = (int)DB::val('SELECT COUNT(*) FROM ' . DB::t('gop_y') . ' g WHERE ' . $where, $params);
$rows = DB::all('SELECT g.*, t.ten ten_thon FROM ' . DB::t('gop_y') . ' g LEFT JOIN ' . DB::t('thon') . ' t ON t.id = g.thon_id WHERE ' . $where . ' ORDER BY g.id DESC LIMIT ' . $per . ' OFFSET ' . (($page - 1) * $per), $params);
admin_start('Hòm thư góp ý', null, '<a class="btn" href="' . h(u('gop-y')) . '" target="_blank" rel="noopener">' . icon('globe') . 'Trang gửi góp ý</a>');
echo '<div class="tabs">';
foreach (array('0' => 'Mới', '1' => 'Đang xử lý', '2' => 'Đã xử lý', 'all' => 'Tất cả') as $k => $v) echo '<a href="?tt=' . $k . '"' . ((string)$tt === (string)$k ? ' class="on"' : '') . '>' . h($v) . ($k !== 'all' ? ' (' . (isset($counts[(int)$k]) ? $counts[(int)$k] : 0) . ')' : '') . '</a>';
echo '</div><div class="card flush"><div class="table-wrap"><table class="tbl stack"><thead><tr><th>Mã</th><th>Tiêu đề</th><th>Loại</th><th>' . h(ten_goi_thon()) . '</th><th>Ngày gửi</th><th>Trạng thái</th></tr></thead><tbody>';
foreach ($rows as $g) echo '<tr><td data-l="Mã"><a href="?id=' . (int)$g['id'] . '"><b>' . h($g['ma']) . '</b></a></td><td data-l="Tiêu đề"><a href="?id=' . (int)$g['id'] . '">' . h($g['tieu_de']) . '</a></td><td data-l="Loại">' . h($loai[(int)$g['loai']]) . '</td><td data-l="Nơi">' . h($g['ten_thon']) . '</td><td data-l="Ngày gửi" class="small">' . h(ngay($g['ngay_gui'], true)) . '</td><td data-l="Trạng thái"><span class="pill pill-' . $ttList[(int)$g['trang_thai']][1] . '">' . h($ttList[(int)$g['trang_thai']][0]) . '</span></td></tr>';
if (!$rows) echo '<tr><td colspan="6" class="empty">Không có thư nào.</td></tr>';
echo '</tbody></table></div></div>' . pager($total, $per, $page, array('tt' => $tt));
admin_end();
