<?php
/** Danh sách nội dung trang xã theo loại: nét riêng – điểm đến, OCOP, dự án, cơ sở, tin đời sống. */
use XaThongMinh\NoiDung;
use XaThongMinh\Upload;

require __DIR__ . '/_common.php';
$u = Auth::require(array('xa', 'he_thong'));
$xa = current_xa();
$types = NoiDung::types();
$loai = get('loai', post('loai', 'diem_den'));
if (!isset($types[$loai])) $loai = 'diem_den';
$T = $types[$loai];

if (is_post()) {
    csrf_check();
    $id = post_int('id');
    $row = $id ? NoiDung::find($xa['id'], $id) : null;
    if ($row && post('hanh_dong') === 'xoa') {
        foreach (NoiDung::gallery($row['id']) as $a) Upload::deleteImage($a['tep']);
        DB::exec('DELETE FROM ' . DB::t('anh') . ' WHERE noi_dung_id = ?', array($row['id']));
        DB::exec('DELETE FROM ' . DB::t('du_an_tien_do') . ' WHERE noi_dung_id = ?', array($row['id']));
        Upload::deleteImage($row['anh']);
        DB::exec('DELETE FROM ' . DB::t('noi_dung') . ' WHERE id = ?', array($row['id']));
        audit('xoa_noi_dung', $T['ten'], $row['tieu_de']);
        flash('success', 'Đã xóa “' . $row['tieu_de'] . '”.');
    } elseif ($row && post('hanh_dong') === 'cong_khai') {
        DB::update('noi_dung', array('cong_khai' => (int)$row['cong_khai'] === 1 ? 0 : 1, 'ngay_cap_nhat' => now()), 'id = ?', array($row['id']));
        flash('success', ((int)$row['cong_khai'] === 1 ? 'Đã ẩn “' : 'Đã công khai “') . $row['tieu_de'] . '”.');
    }
    redirect('quan-tri/noi-dung?loai=' . $loai);
}

$q = trim((string)get('q'));
$where = 'xa_id = ? AND loai = ?'; $params = array($xa['id'], $loai);
if ($q !== '') { $where .= ' AND tieu_de LIKE ?'; $params[] = '%' . $q . '%'; }
$rows = DB::all('SELECT * FROM ' . DB::t('noi_dung') . ' WHERE ' . $where . ' ORDER BY ' . ($loai === 'tin' ? 'ngay_tao DESC' : 'noi_bat DESC, thu_tu, id'), $params);
$counts = array();
foreach (DB::all('SELECT loai, COUNT(*) n FROM ' . DB::t('noi_dung') . ' WHERE xa_id = ? GROUP BY loai', array($xa['id'])) as $r) $counts[$r['loai']] = (int)$r['n'];

admin_start($T['ten'], 'quan-tri/noi-dung?loai=' . $loai, '<a class="btn btn-primary" href="' . h(u('quan-tri/noi-dung/sua?loai=' . $loai)) . '">' . icon('plus') . 'Thêm ' . h($T['mot']) . '</a>');
echo '<nav class="tabs" aria-label="Loại nội dung">';
foreach ($types as $k => $t) echo '<a href="' . h(u('quan-tri/noi-dung?loai=' . $k)) . '"' . ($k === $loai ? ' class="on" aria-current="page"' : '') . '>' . h($t['ten']) . ' <span class="muted">' . (isset($counts[$k]) ? $counts[$k] : 0) . '</span></a>';
echo '</nav><p class="muted">' . h($T['mo_ta']) . ($T['ban_do'] ? ' Mục có tọa độ sẽ hiện trên <a href="' . h(u('ban-do')) . '" target="_blank" rel="noopener">bản đồ xã</a>.' : '') . '</p>';
echo '<form method="get" class="toolbar"><input type="hidden" name="loai" value="' . h($loai) . '"><input type="search" name="q" value="' . h($q) . '" placeholder="Tìm theo tiêu đề…" aria-label="Tìm"><button class="btn" type="submit">' . icon('search') . 'Tìm</button></form>';
echo '<div class="card"><div class="table-wrap"><table class="table"><thead><tr><th style="width:76px">Ảnh</th><th>Tiêu đề</th><th>' . ($loai === 'du_an' ? 'Tiến độ' : ($loai === 'ocop' ? 'Hạng' : 'Phân loại')) . '</th><th>Bản đồ</th><th>Trạng thái</th><th></th></tr></thead><tbody>';
$tt = NoiDung::trangThaiDuAn();
foreach ($rows as $r) {
    $a = NoiDung::attrs($r);
    if ($loai === 'du_an') { $p = NoiDung::tienDo($r['id']); $col = $p ? '<div class="prog" title="' . (int)$p['tien_do'] . '%"><i style="width:' . (int)$p['tien_do'] . '%"></i></div><small>' . h($tt[$p['trang_thai']]) . ' · ' . (int)$p['tien_do'] . '%</small>' : '<span class="muted">Chưa cập nhật</span>'; }
    elseif ($loai === 'ocop') $col = h(isset($a['so_sao']) ? $a['so_sao'] : '');
    elseif ($loai === 'tin') $col = h(ngay(isset($a['ngay']) && $a['ngay'] ? $a['ngay'] : $r['ngay_tao']));
    else $col = h(isset($a['phan_loai']) ? $a['phan_loai'] : '');
    echo '<tr data-id="' . (int)$r['id'] . '"><td>' . ($r['anh'] ? '<img class="nd-thumb" src="/' . h($r['anh']) . '" alt="">' : '<span class="nd-thumb"></span>') . '</td>';
    echo '<td data-l="Tiêu đề"><a href="' . h(u('quan-tri/noi-dung/sua?id=' . $r['id'])) . '"><b>' . h($r['tieu_de']) . '</b></a>' . ((int)$r['noi_bat'] ? ' <span class="tag">Nổi bật</span>' : '') . '<br><small class="muted">' . h(mb_strimwidth((string)$r['tom_tat'], 0, 110, '…', 'UTF-8')) . '</small></td>';
    echo '<td data-l="">' . $col . '</td><td data-l="Bản đồ">' . ($r['vi_do'] !== null ? icon('map') . '<span class="sr-only">Có tọa độ</span>' : '<span class="muted">—</span>') . '</td>';
    echo '<td data-l="Trạng thái">' . ((int)$r['cong_khai'] === 1 ? '<span class="tag green">Công khai</span>' : '<span class="tag">Đang ẩn</span>') . '</td><td class="nowrap"><a class="btn sm" href="' . h(u('quan-tri/noi-dung/sua?id=' . $r['id'])) . '">' . icon('edit') . 'Sửa</a> ';
    echo '<form method="post" style="display:inline">' . csrf_field() . '<input type="hidden" name="loai" value="' . h($loai) . '"><input type="hidden" name="id" value="' . (int)$r['id'] . '"><button class="btn sm" name="hanh_dong" value="cong_khai">' . icon((int)$r['cong_khai'] === 1 ? 'lock' : 'eye') . ((int)$r['cong_khai'] === 1 ? 'Ẩn' : 'Hiện') . '</button> <button class="btn sm btn-danger" name="hanh_dong" value="xoa" data-confirm="Xóa “' . h($r['tieu_de']) . '” cùng toàn bộ ảnh và tiến độ? Không khôi phục được.">' . icon('trash') . '<span class="sr-only">Xóa</span></button></form></td></tr>';
}
if (!$rows) echo '<tr><td colspan="6" class="empty">' . ($q ? 'Không tìm thấy.' : 'Chưa có ' . h($T['mot']) . ' nào. Bấm “Thêm ' . h($T['mot']) . '” để bắt đầu.') . '</td></tr>';
echo '</tbody></table></div>';
if ($loai !== 'tin' && count($rows) > 1) echo '<p class="muted small" style="padding:0 4px">Thứ tự hiển thị: mục “nổi bật” lên trước, sau đó theo ô “Thứ tự” trong trang sửa.</p>';
echo '</div>';
admin_end();
