<?php
/** Album ảnh chung của xã (cảnh quan, hoạt động, sự kiện) — hiển thị ở trang /album và mục ảnh trên trang chủ. */
use XaThongMinh\Upload;

require __DIR__ . '/_common.php';
Auth::require(array('xa', 'he_thong'));
$xa = current_xa();
$MAX = 200;

if (is_post()) {
    csrf_check();
    $act = post('hanh_dong');
    if ($act === 'them') {
        $con = $MAX - (int)DB::val('SELECT COUNT(*) FROM ' . DB::t('anh') . ' WHERE xa_id = ? AND noi_dung_id IS NULL', array($xa['id']));
        $cap = mb_substr(trim(post('chu_thich')), 0, 255) ?: null;
        $n = 0; $bad = array();
        foreach (Upload::checkMany('anh', Upload::IMAGE_TYPES, 8, max(0, min(20, $con))) as $f) {
            if (!is_array($f[1])) { $bad[] = $f[0] . ': ' . $f[1]; continue; }
            DB::insert('anh', array('xa_id' => $xa['id'], 'noi_dung_id' => null, 'tep' => Upload::storeImage($f[1], $xa['id']), 'chu_thich' => $cap, 'thu_tu' => 0, 'ngay_tao' => now()));
            $n++;
        }
        if ($n) audit('album', 'Thêm ảnh', $n . ' ảnh');
        flash($bad ? 'error' : 'success', ($n ? 'Đã thêm ' . $n . ' ảnh. ' : '') . ($bad ? 'Không nhận: ' . implode('; ', $bad) : ($n ? '' : ($con <= 0 ? 'Album đã đủ ' . $MAX . ' ảnh.' : 'Chưa chọn ảnh nào.'))));
    } else {
        $a = DB::one('SELECT * FROM ' . DB::t('anh') . ' WHERE id = ? AND xa_id = ? AND noi_dung_id IS NULL', array(post_int('anh_id'), $xa['id']));
        if ($a && $act === 'xoa') { Upload::deleteImage($a['tep']); DB::exec('DELETE FROM ' . DB::t('anh') . ' WHERE id = ?', array($a['id'])); audit('album', 'Xóa ảnh'); flash('success', 'Đã xóa ảnh.'); }
        if ($a && $act === 'sua') { DB::update('anh', array('chu_thich' => mb_substr(trim(post('chu_thich')), 0, 255) ?: null, 'thu_tu' => (int)post('thu_tu')), 'id = ?', array($a['id'])); flash('success', 'Đã lưu.'); }
    }
    redirect('quan-tri/album');
}

$rows = DB::all('SELECT * FROM ' . DB::t('anh') . ' WHERE xa_id = ? AND noi_dung_id IS NULL ORDER BY thu_tu, id DESC', array($xa['id']));
admin_start('Album ảnh của xã', null, '<a class="btn" href="' . h(u('album')) . '" target="_blank" rel="noopener">' . icon('globe') . 'Xem album</a>');
echo '<div class="card"><h2>Thêm ảnh</h2><p class="muted">Ảnh cảnh quan, hoạt động, sự kiện của địa phương. Chọn được nhiều ảnh một lần (tối đa 20 ảnh/lần, 8 MB/ảnh, ' . $MAX . ' ảnh toàn album). Chỉ đăng ảnh xã có quyền sử dụng; tránh ảnh chụp cận mặt người dân khi chưa được đồng ý.</p>';
echo '<form method="post" enctype="multipart/form-data" class="form-grid">' . csrf_field() . '<label>Ảnh<input type="file" name="anh[]" multiple accept="image/jpeg,image/png,image/webp" data-preview="#album-xem" required></label><label>Chú thích chung (không bắt buộc)<input name="chu_thich" maxlength="255" placeholder="Ví dụ: Lễ hội đua thuyền 2026"></label><div class="full"><div class="thumbs" id="album-xem"></div><button class="btn btn-primary" name="hanh_dong" value="them">' . icon('upload') . 'Tải ảnh lên</button></div></form></div>';
echo '<div class="card"><h2>Ảnh trong album <span class="muted">' . count($rows) . '</span></h2>';
if ($rows) {
    echo '<div class="gal-grid">';
    foreach ($rows as $a) echo '<div class="gal-item"><img src="/' . h($a['tep']) . '" alt="' . h($a['chu_thich']) . '" loading="lazy"><form method="post">' . csrf_field() . '<input type="hidden" name="anh_id" value="' . (int)$a['id'] . '"><input type="text" name="chu_thich" value="' . h($a['chu_thich']) . '" placeholder="Chú thích" aria-label="Chú thích"><input type="number" name="thu_tu" value="' . (int)$a['thu_tu'] . '" style="width:56px" aria-label="Thứ tự" title="Thứ tự (nhỏ lên trước)"><button class="btn sm" name="hanh_dong" value="sua" title="Lưu">' . icon('check') . '</button><button class="btn sm btn-danger" name="hanh_dong" value="xoa" data-confirm="Xóa ảnh này?" title="Xóa">' . icon('trash') . '</button></form></div>';
    echo '</div>';
} else echo '<p class="muted">Album chưa có ảnh.</p>';
echo '</div>';
admin_end();
