<?php
/** Kỳ cập nhật số liệu: tạo kỳ, đặt hạn gửi, khóa/mở kỳ. */
use XaThongMinh\HoSo;

require __DIR__ . '/_common.php';
Auth::require(array('xa', 'he_thong'));
$xa = current_xa();
if (is_post()) {
    csrf_check();
    $a = post('hanh_dong');
    if ($a === 'tao') {
        $nam = post_int('nam'); $dot = post_int('dot');
        $han = preg_match('/^\d{4}-\d{2}-\d{2}$/', post('han_nop')) ? post('han_nop') : null;
        if ($nam < 2000 || $nam > 2100 || !in_array($dot, array(1, 2), true)) flash('error', 'Năm hoặc đợt không hợp lệ.');
        elseif (DB::val('SELECT id FROM ' . DB::t('ky') . ' WHERE xa_id = ? AND nam = ? AND dot = ?', array($xa['id'], $nam, $dot))) flash('error', 'Kỳ này đã có.');
        else { $k = HoSo::taoKy($xa['id'], $nam, $dot, $han); audit('tao_ky', ten_ky($k)); flash('success', 'Đã tạo kỳ ' . ten_ky($k) . '.'); }
    } else {
        $k = HoSo::ky($xa['id'], post_int('id'));
        if ($k) {
            if ($a === 'han') { $han = preg_match('/^\d{4}-\d{2}-\d{2}$/', post('han_nop')) ? post('han_nop') : null; DB::update('ky', array('han_nop' => $han), 'id = ?', array($k['id'])); flash('success', 'Đã cập nhật hạn gửi.'); }
            if ($a === 'khoa' || $a === 'mo') { DB::update('ky', array('trang_thai' => $a === 'khoa' ? 2 : 1), 'id = ?', array($k['id'])); audit($a === 'khoa' ? 'khoa_ky' : 'mo_ky', ten_ky($k)); flash('success', ($a === 'khoa' ? 'Đã khóa ' : 'Đã mở lại ') . 'kỳ ' . ten_ky($k) . '.'); }
        }
    }
    redirect('quan-tri/ky');
}
$rows = DB::all('SELECT k.*, (SELECT COUNT(*) FROM ' . DB::t('ho_so') . ' h WHERE h.ky_id = k.id AND h.trang_thai = 4) da_duyet, (SELECT COUNT(*) FROM ' . DB::t('ho_so') . ' h WHERE h.ky_id = k.id AND h.trang_thai = 2) cho FROM ' . DB::t('ky') . ' k WHERE k.xa_id = ? ORDER BY k.nam DESC, k.dot DESC', array($xa['id']));
$tong = (int)DB::val('SELECT COUNT(*) FROM ' . DB::t('thon') . ' WHERE xa_id = ? AND trang_thai = 1', array($xa['id']));
$y = (int)date('Y');
admin_start('Kỳ cập nhật số liệu');
echo '<div class="grid" style="grid-template-columns:minmax(0,1fr) 320px;align-items:start"><div class="card flush"><div class="table-wrap"><table class="tbl stack"><thead><tr><th>Kỳ</th><th>Hạn gửi</th><th class="num">Đã duyệt</th><th class="num">Chờ duyệt</th><th>Trạng thái</th><th></th></tr></thead><tbody>';
foreach ($rows as $k) {
    echo '<tr><td data-l="Kỳ"><b>' . h(ten_ky($k)) . '</b></td><td data-l="Hạn gửi"><form method="post" class="toolbar" style="margin:0">' . csrf_field() . '<input type="hidden" name="id" value="' . (int)$k['id'] . '"><input type="date" name="han_nop" value="' . h($k['han_nop']) . '" style="min-width:0;width:150px"><button class="btn btn-sm" name="hanh_dong" value="han">Lưu</button></form></td>';
    echo '<td class="num" data-l="Đã duyệt">' . so($k['da_duyet']) . '/' . $tong . '</td><td class="num" data-l="Chờ duyệt">' . so($k['cho']) . '</td><td data-l="Trạng thái">' . ((int)$k['trang_thai'] === 1 ? '<span class="pill pill-green">Đang mở</span>' : '<span class="pill pill-muted">Đã khóa</span>') . '</td>';
    echo '<td><div class="actions"><form method="post">' . csrf_field() . '<input type="hidden" name="id" value="' . (int)$k['id'] . '">' . ((int)$k['trang_thai'] === 1 ? '<button class="btn btn-sm" name="hanh_dong" value="khoa" data-confirm="Khóa kỳ ' . h(ten_ky($k)) . '? Sau khi khóa, không ai sửa được số liệu kỳ này.">' . icon('lock') . 'Khóa kỳ</button>' : '<button class="btn btn-sm" name="hanh_dong" value="mo">' . icon('unlock') . 'Mở lại</button>') . '</form></div></td></tr>';
}
echo '</tbody></table></div></div><div class="card"><h2>Tạo kỳ mới</h2><form method="post">' . csrf_field() . '<input type="hidden" name="hanh_dong" value="tao">';
echo '<label>Năm<select name="nam">'; for ($i = $y + 1; $i >= $y - 5; $i--) echo '<option' . ($i === $y ? ' selected' : '') . '>' . $i . '</option>'; echo '</select></label>';
echo '<label>Đợt<select name="dot"><option value="1">6 tháng đầu năm</option><option value="2"' . ((int)date('n') > 6 ? ' selected' : '') . '>6 tháng cuối năm</option></select></label>';
echo '<label>Hạn gửi (không bắt buộc)<input type="date" name="han_nop"></label><button class="btn btn-primary" type="submit">' . icon('plus') . 'Tạo kỳ</button></form>';
echo '<p class="small muted mt mb0">Khóa kỳ khi đã chốt số liệu để giữ nguyên báo cáo. Có thể mở lại khi cần điều chỉnh.</p></div></div>';
admin_end();
