<?php
/** Thông tin chung của thôn (không theo kỳ): diện tích, lịch sử sáp nhập, nông thôn mới, vị trí, ảnh bìa... */
use XaThongMinh\Xa;
use XaThongMinh\Upload;

require __DIR__ . '/_common.php';
$u = Auth::require();
$xa = current_xa();
$tg = ten_goi_thon(); $tgl = ten_goi_thon(true);
$id = $u['vai_tro'] === 'thon' ? (int)$u['thon_id'] : get_int('id', post_int('id'));
$thon = thon_by_id($xa, $id);
if (!$thon) not_found();
if (!Auth::canThon($thon['id'])) forbidden();
$isXa = Auth::isXa();

$fields = array(
    'ten' => array('Tên ' . $tgl, 'text'),
    'dien_tich' => array('Diện tích tự nhiên (ha)', 'num'),
    'muc_do_ntm' => array('Mức độ nông thôn mới', 'ntm'),
    'so_to_lien_gia' => array('Số tổ liên gia', 'int'),
    'nha_van_hoa' => array('Địa chỉ nhà văn hóa', 'text'),
    'vi_tri_tiep_giap' => array('Vị trí tiếp giáp', 'textarea'),
    'lich_su_sap_nhap' => array('Lịch sử hình thành, sáp nhập', 'textarea'),
    'gioi_thieu' => array('Giới thiệu ngắn (hiển thị trang công khai)', 'textarea'),
    'vi_do' => array('Vĩ độ (tọa độ nhà văn hóa)', 'coord'),
    'kinh_do' => array('Kinh độ', 'coord'),
);
$labels = array();
foreach ($fields as $k => $f) $labels[$k] = $f[0];
$err = array();

if (is_post()) {
    csrf_check();
    if (post('hanh_dong') === 'an' && $isXa) {
        DB::update('thon', array('trang_thai' => 0, 'ngay_cap_nhat' => now()), 'id = ?', array($thon['id']));
        DB::update('tai_khoan', array('trang_thai' => 0), "thon_id = ? AND vai_tro = 'thon'", array($thon['id']));
        audit('an_thon', $thon['ten']);
        flash('success', 'Đã ngừng sử dụng ' . $thon['ten'] . '. Dữ liệu cũ vẫn được giữ.');
        redirect('quan-tri/thon');
    }
    $new = array();
    foreach ($fields as $k => $f) {
        $v = trim((string)post($k));
        if ($k === 'ten' && !$isXa) continue;
        switch ($f[1]) {
            case 'num': $p = parse_so($v); if ($p === false || ($p !== null && $p < 0)) $err[$k] = 'Phải là số không âm'; else $new[$k] = $p; break;
            case 'int': $p = parse_so($v); if ($p === false || ($p !== null && ($p < 0 || floor($p) != $p))) $err[$k] = 'Phải là số nguyên'; else $new[$k] = $p === null ? null : (int)$p; break;
            case 'coord': $p = parse_so(str_replace(',', '.', $v)); if ($p === false || ($p !== null && abs($p) > 180)) $err[$k] = 'Tọa độ không hợp lệ'; else $new[$k] = $p; break;
            case 'ntm': $new[$k] = $v === '' ? null : (int)$v; if ($new[$k] !== null && !array_key_exists($new[$k], muc_do_ntm_list())) $new[$k] = null; break;
            default: $new[$k] = $v === '' ? null : mb_substr($v, 0, $f[1] === 'textarea' ? 4000 : 150);
        }
    }
    if ($isXa && empty($new['ten'])) $err['ten'] = 'Tên không được trống';
    if ($isXa && !empty($new['ten']) && $new['ten'] !== $thon['ten'] && DB::val('SELECT id FROM ' . DB::t('thon') . ' WHERE xa_id = ? AND ten = ? AND id <> ? AND trang_thai = 1', array($xa['id'], $new['ten'], $thon['id']))) $err['ten'] = 'Tên đã có trong danh sách';
    $img = Upload::check('anh_bia', Upload::IMAGE_TYPES, 8);
    if (is_string($img)) $err['anh_bia'] = $img;
    if (!$err) {
        $changes = 0;
        foreach ($new as $k => $v) {
            $old = $thon[$k];
            $oldS = $old === null ? '' : (string)$old; $newS = $v === null ? '' : (string)$v;
            if (in_array($fields[$k][1], array('num', 'coord'), true)) { $oldS = $old === null ? '' : so($old); $newS = $v === null ? '' : so($v); }
            if ($oldS === $newS) { unset($new[$k]); continue; }
            DB::insert('lich_su', array('xa_id' => $xa['id'], 'thon_id' => $thon['id'], 'ho_so_id' => null, 'loai' => 'thon', 'truong' => $labels[$k], 'cu' => $fields[$k][1] === 'ntm' ? ($old !== null && array_key_exists((int)$old, muc_do_ntm_list()) ? muc_do_ntm_list()[(int)$old] : '') : $oldS, 'moi' => $fields[$k][1] === 'ntm' ? ($v !== null ? muc_do_ntm_list()[$v] : '') : $newS, 'tai_khoan_id' => $u['id'], 'thoi_gian' => now()));
            $changes++;
        }
        if (is_array($img)) {
            $path = Upload::storeImage($img, $xa['id']);
            Upload::deleteImage($thon['anh_bia']);
            $new['anh_bia'] = $path; $changes++;
        } elseif (post('xoa_anh') === '1' && $thon['anh_bia']) {
            Upload::deleteImage($thon['anh_bia']); $new['anh_bia'] = null; $changes++;
        }
        if ($isXa) $new['cong_khai'] = post('cong_khai') === '1' ? 1 : 0;
        if (isset($new['ten'])) $new['slug'] = Xa::thonSlug($xa['id'], $new['ten'], $thon['id']);
        $new['ngay_cap_nhat'] = now(); $new['nguoi_cap_nhat'] = $u['id'];
        DB::update('thon', $new, 'id = ?', array($thon['id']));
        audit('sua_thon', $thon['ten'], $changes . ' thay đổi');
        flash('success', 'Đã lưu thông tin ' . ($new['ten'] ?? $thon['ten']) . '.');
        redirect($u['vai_tro'] === 'thon' ? 'quan-tri/thon/sua' : 'quan-tri/thon/sua?id=' . $thon['id']);
    }
}

$val = function ($k) use ($thon, $fields) {
    if (isset($_POST[$k])) return (string)$_POST[$k];
    $v = $thon[$k];
    if ($v === null) return '';
    return in_array($fields[$k][1], array('num'), true) ? so($v) : (string)$v;
};
admin_start('Thông tin ' . $thon['ten'], $u['vai_tro'] === 'thon' ? 'quan-tri/thon/sua' : 'quan-tri/thon');
if ($err) echo '<div class="alert alert-error">Vui lòng kiểm tra lại các ô được đánh dấu.</div>';
echo '<form method="post" enctype="multipart/form-data" class="card" data-dirty-guard>' . csrf_field() . '<input type="hidden" name="id" value="' . (int)$thon['id'] . '"><div class="form-grid">';
foreach ($fields as $k => $f) {
    if ($k === 'ten' && !$isXa) { echo '<label class="full">' . h($f[0]) . '<input value="' . h($thon['ten']) . '" readonly></label>'; continue; }
    $full = in_array($f[1], array('textarea'), true) || $k === 'ten';
    echo '<label class="' . ($full ? 'full ' : '') . (isset($err[$k]) ? 'has-err' : '') . '">' . h($f[0]);
    if ($f[1] === 'textarea') echo '<textarea name="' . $k . '" rows="3">' . h($val($k)) . '</textarea>';
    elseif ($f[1] === 'ntm') { echo '<select name="' . $k . '"><option value="">— Chưa nhập —</option>'; foreach (muc_do_ntm_list() as $i => $n) echo '<option value="' . $i . '"' . ($val($k) !== '' && (int)$val($k) === $i ? ' selected' : '') . '>' . h($n) . '</option>'; echo '</select>'; }
    else echo '<input name="' . $k . '" value="' . h($val($k)) . '"' . (in_array($f[1], array('num', 'int', 'coord'), true) ? ' inputmode="decimal"' : '') . '>';
    if (isset($err[$k])) echo '<span class="err">' . h($err[$k]) . '</span>';
    echo '</label>';
}
echo '<div class="full"><label class="' . (isset($err['anh_bia']) ? 'has-err' : '') . '">Ảnh bìa (hiển thị trang công khai)<span class="hint">JPG, PNG, WEBP · tối đa 8 MB · ảnh ngang đẹp nhất.</span><input type="file" name="anh_bia" accept="image/jpeg,image/png,image/webp"></label>';
if (isset($err['anh_bia'])) echo '<span class="err">' . h($err['anh_bia']) . '</span>';
if ($thon['anh_bia']) echo '<p><img src="/' . h($thon['anh_bia']) . '" alt="" style="max-height:140px;border-radius:8px"><br><label class="check"><input type="checkbox" name="xoa_anh" value="1">Xóa ảnh bìa</label></p>';
echo '</div>';
if ($isXa) echo '<label class="check full"><input type="checkbox" name="cong_khai" value="1"' . ((int)$thon['cong_khai'] === 1 ? ' checked' : '') . '>Hiển thị ' . h($tgl) . ' này trên trang công khai</label>';
echo '</div><div class="form-actions"><button class="btn btn-primary" type="submit">Lưu thông tin</button>';
if ($isXa) echo '<a class="btn" href="' . h(u('quan-tri/thon')) . '">Quay lại</a>';
echo '<a class="btn" href="' . h(u('quan-tri/lich-su?thon=' . $thon['id'])) . '">' . icon('history') . 'Lịch sử thay đổi</a></div></form>';
if ($isXa) echo '<form method="post" class="card"><h2>Ngừng sử dụng ' . h($tgl) . '</h2><p class="muted">Dùng khi ' . h($tgl) . ' được sáp nhập hoặc giải thể. Số liệu các kỳ cũ vẫn được giữ, tài khoản cán bộ ' . h($tgl) . ' sẽ bị khóa. Có thể khôi phục lại.</p>' . csrf_field() . '<input type="hidden" name="id" value="' . (int)$thon['id'] . '"><button class="btn btn-danger" name="hanh_dong" value="an" data-confirm="Ngừng sử dụng ' . h($thon['ten']) . '?">' . icon('lock') . 'Ngừng sử dụng</button></form>';
admin_end();
