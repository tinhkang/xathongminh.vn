<?php
/** Thêm/sửa một nội dung trang xã: thông tin chung, thuộc tính riêng theo loại, vị trí trên bản đồ, thư viện ảnh, tiến độ dự án. */
use XaThongMinh\NoiDung;
use XaThongMinh\Upload;

require __DIR__ . '/_common.php';
$u = Auth::require(array('xa', 'he_thong'));
$xa = current_xa();
$types = NoiDung::types();
$id = get_int('id', post_int('id'));
$row = $id ? NoiDung::find($xa['id'], $id) : null;
if ($id && !$row) not_found();
$loai = $row ? $row['loai'] : (string)get('loai', post('loai', 'diem_den'));
if (!isset($types[$loai])) $loai = 'diem_den';
$T = $types[$loai];
$attrs = $row ? NoiDung::attrs($row) : array();
$thonList = DB::all('SELECT id, ten FROM ' . DB::t('thon') . ' WHERE xa_id = ? AND trang_thai = 1 ORDER BY thu_tu, ten', array($xa['id']));
$err = array();
$back = 'quan-tri/noi-dung?loai=' . $loai;
$self = function ($rid) { return 'quan-tri/noi-dung/sua?id=' . (int)$rid; };

if (is_post()) {
    csrf_check();
    $act = (string)post('hanh_dong', 'luu');

    // ---- Thư viện ảnh ----
    if ($row && $act === 'them_anh') {
        $n = 0; $bad = array();
        $max = 30 - (int)DB::val('SELECT COUNT(*) FROM ' . DB::t('anh') . ' WHERE noi_dung_id = ?', array($row['id']));
        foreach (Upload::checkMany('anh_moi', Upload::IMAGE_TYPES, 8, max(0, $max)) as $f) {
            if (!is_array($f[1])) { $bad[] = $f[0] . ': ' . $f[1]; continue; }
            DB::insert('anh', array('xa_id' => $xa['id'], 'noi_dung_id' => $row['id'], 'tep' => Upload::storeImage($f[1], $xa['id']), 'chu_thich' => null, 'thu_tu' => 0, 'ngay_tao' => now()));
            $n++;
        }
        if ($n) audit('them_anh', $row['tieu_de'], $n . ' ảnh');
        flash($bad ? 'error' : 'success', ($n ? 'Đã thêm ' . $n . ' ảnh. ' : '') . ($bad ? 'Không nhận: ' . implode('; ', $bad) : ($n ? '' : 'Chưa chọn ảnh nào (tối đa 30 ảnh mỗi mục).')));
        redirect($self($row['id']) . '#thu-vien');
    }
    if ($row && in_array($act, array('xoa_anh', 'sua_anh'), true)) {
        $a = DB::one('SELECT * FROM ' . DB::t('anh') . ' WHERE id = ? AND noi_dung_id = ?', array(post_int('anh_id'), $row['id']));
        if ($a && $act === 'xoa_anh') { Upload::deleteImage($a['tep']); DB::exec('DELETE FROM ' . DB::t('anh') . ' WHERE id = ?', array($a['id'])); flash('success', 'Đã xóa ảnh.'); }
        if ($a && $act === 'sua_anh') { DB::update('anh', array('chu_thich' => mb_substr(trim(post('chu_thich')), 0, 255) ?: null), 'id = ?', array($a['id'])); flash('success', 'Đã lưu chú thích.'); }
        redirect($self($row['id']) . '#thu-vien');
    }
    // ---- Tiến độ dự án ----
    if ($row && $loai === 'du_an' && $act === 'tien_do') {
        $tt = (string)post('trang_thai');
        $pct = parse_so(post('tien_do'));
        $gn = parse_so(post('giai_ngan'));
        $ngayTd = (string)post('ngay');
        $e = array();
        if (!array_key_exists($tt, NoiDung::trangThaiDuAn())) $e[] = 'Chọn trạng thái.';
        if ($pct === false || $pct === null || $pct < 0 || $pct > 100) $e[] = 'Tiến độ phải từ 0 đến 100%.';
        if ($gn === false || ($gn !== null && $gn < 0)) $e[] = 'Giải ngân không hợp lệ.';
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $ngayTd) || $ngayTd > date('Y-m-d')) $e[] = 'Ngày cập nhật không hợp lệ (không được sau hôm nay).';
        if ($e) { flash('error', implode(' ', $e)); redirect($self($row['id']) . '#tien-do'); }
        DB::insert('du_an_tien_do', array('noi_dung_id' => $row['id'], 'ngay' => $ngayTd, 'trang_thai' => $tt, 'tien_do' => (int)round($pct), 'giai_ngan' => $gn, 'ghi_chu' => mb_substr(trim(post('ghi_chu')), 0, 2000) ?: null, 'tai_khoan_id' => $u['id'], 'ngay_tao' => now()));
        audit('tien_do_du_an', $row['tieu_de'], (int)round($pct) . '%');
        flash('success', 'Đã ghi nhận tiến độ ' . (int)round($pct) . '%.');
        redirect($self($row['id']) . '#tien-do');
    }
    if ($row && $loai === 'du_an' && $act === 'xoa_tien_do') {
        DB::exec('DELETE FROM ' . DB::t('du_an_tien_do') . ' WHERE id = ? AND noi_dung_id = ?', array(post_int('td_id'), $row['id']));
        flash('success', 'Đã xóa một lần cập nhật tiến độ.');
        redirect($self($row['id']) . '#tien-do');
    }

    // ---- Lưu thông tin chính ----
    $new = array(
        'tieu_de' => mb_substr(trim(post('tieu_de')), 0, 255),
        'tom_tat' => mb_substr(trim(post('tom_tat')), 0, 500) ?: null,
        'noi_dung' => mb_substr(trim(post('noi_dung')), 0, 30000) ?: null,
        'dia_chi' => mb_substr(trim(post('dia_chi')), 0, 255) ?: null,
        'dien_thoai' => trim(post('dien_thoai')) ?: null,
        'thu_tu' => (int)post('thu_tu'),
        'noi_bat' => post('noi_bat') === '1' ? 1 : 0,
        'cong_khai' => post('cong_khai') === '1' ? 1 : 0,
    );
    $tid = post_int('thon_id');
    $new['thon_id'] = null;
    foreach ($thonList as $t) if ((int)$t['id'] === $tid) $new['thon_id'] = $tid;
    if ($new['tieu_de'] === '') $err['tieu_de'] = 'Nhập tiêu đề';
    if ($new['dien_thoai'] && !preg_match('/^[0-9+().\s-]{6,20}$/', $new['dien_thoai'])) $err['dien_thoai'] = 'Số điện thoại không hợp lệ';
    foreach (array('vi_do' => 90, 'kinh_do' => 180) as $k => $lim) {
        $p = parse_so(str_replace(',', '.', trim((string)post($k))));
        if ($p === false || ($p !== null && abs($p) > $lim)) $err[$k] = 'Tọa độ không hợp lệ'; else $new[$k] = $p;
    }
    if (($new['vi_do'] === null) !== ($new['kinh_do'] === null)) $err['vi_do'] = 'Cần cả vĩ độ và kinh độ (hoặc để trống cả hai)';
    $na = array();
    foreach ($T['thuoc_tinh'] as $k => $def) {
        $v = trim((string)post('tt_' . $k));
        if ($v === '') continue;
        if ($def[1] === 'chon' && !in_array($v, $def[2], true)) continue;
        if ($def[1] === 'so') { $p = parse_so($v); if ($p === false || $p < 0) { $err['tt_' . $k] = 'Phải là số'; continue; } $v = $p; }
        if ($def[1] === 'url' && !preg_match('#^https://[^\s<>"]+$#i', $v)) { $err['tt_' . $k] = 'Liên kết phải bắt đầu bằng https://'; continue; }
        if ($def[1] === 'ngay' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) { $err['tt_' . $k] = 'Ngày không hợp lệ'; continue; }
        $na[$k] = is_string($v) ? mb_substr($v, 0, $def[1] === 'van_ban' ? 3000 : 255) : $v;
    }
    $new['thuoc_tinh'] = $na ? json_encode($na, JSON_UNESCAPED_UNICODE) : null;
    $img = Upload::check('anh', Upload::IMAGE_TYPES, 8);
    if (is_string($img)) $err['anh'] = $img;
    if (!$err) {
        if (is_array($img)) { $new['anh'] = Upload::storeImage($img, $xa['id']); if ($row) Upload::deleteImage($row['anh']); }
        elseif ($row && post('xoa_anh') === '1') { Upload::deleteImage($row['anh']); $new['anh'] = null; }
        $new['ngay_cap_nhat'] = now(); $new['nguoi_cap_nhat'] = $u['id'];
        if ($row) {
            DB::update('noi_dung', $new, 'id = ?', array($row['id']));
            if ($row['tieu_de'] !== $new['tieu_de'] || (string)$row['tom_tat'] !== (string)$new['tom_tat'] || (string)$row['noi_dung'] !== (string)$new['noi_dung'])
                DB::insert('lich_su', array('xa_id' => $xa['id'], 'thon_id' => $new['thon_id'], 'ho_so_id' => null, 'loai' => 'noi_dung', 'truong' => $T['ten'] . ': ' . $new['tieu_de'], 'cu' => mb_strimwidth($row['tieu_de'] . "\n" . $row['tom_tat'], 0, 400, '…', 'UTF-8'), 'moi' => mb_strimwidth($new['tieu_de'] . "\n" . $new['tom_tat'], 0, 400, '…', 'UTF-8'), 'tai_khoan_id' => $u['id'], 'thoi_gian' => now()));
            audit('sua_noi_dung', $T['ten'], $new['tieu_de']);
            $rid = $row['id'];
        } else {
            $new += array('xa_id' => $xa['id'], 'loai' => $loai, 'ngay_tao' => now());
            $rid = DB::insert('noi_dung', $new);
            audit('them_noi_dung', $T['ten'], $new['tieu_de']);
        }
        flash('success', 'Đã lưu “' . $new['tieu_de'] . '”.' . (!$row && $loai === 'du_an' ? ' Cập nhật tiến độ ở phần cuối trang.' : (!$row ? ' Có thể thêm ảnh vào thư viện ở phần cuối trang.' : '')));
        redirect($self($rid));
    }
}

$v = function ($k) use ($row) { return isset($_POST[$k]) ? (string)$_POST[$k] : ($row && $row[$k] !== null ? (string)$row[$k] : ''); };
$va = function ($k) use ($attrs) { return isset($_POST['tt_' . $k]) ? (string)$_POST['tt_' . $k] : (isset($attrs[$k]) ? (is_float($attrs[$k]) || is_int($attrs[$k]) ? so($attrs[$k]) : (string)$attrs[$k]) : ''); };
$fe = function ($k) use ($err) { return isset($err[$k]) ? '<span class="err">' . h($err[$k]) . '</span>' : ''; };

admin_start(($row ? 'Sửa ' : 'Thêm ') . $T['mot'], 'quan-tri/noi-dung?loai=' . $loai, $row && (int)$row['cong_khai'] === 1 ? '<a class="btn" href="' . h(u('noi-dung/' . $row['id'])) . '" target="_blank" rel="noopener">' . icon('globe') . 'Xem trên trang xã</a>' : '');
echo map_assets();
if ($err) echo '<div class="alert alert-error">Vui lòng kiểm tra lại các ô được đánh dấu.</div>';
echo '<form method="post" enctype="multipart/form-data" data-dirty-guard>' . csrf_field() . '<input type="hidden" name="loai" value="' . h($loai) . '">' . ($row ? '<input type="hidden" name="id" value="' . (int)$row['id'] . '">' : '');
echo '<div class="grid g2"><div class="card"><h2>' . h($T['ten']) . '</h2>';
echo '<label class="' . (isset($err['tieu_de']) ? 'has-err' : '') . '">Tiêu đề *<input name="tieu_de" maxlength="255" required value="' . h($v('tieu_de')) . '"></label>' . $fe('tieu_de');
echo '<label>Tóm tắt<span class="hint">1–2 câu, hiện trên thẻ và khi chia sẻ (tối đa 500 ký tự).</span><textarea name="tom_tat" rows="2" maxlength="500">' . h($v('tom_tat')) . '</textarea></label>';
echo '<label>Nội dung chi tiết<span class="hint">Để trống một dòng giữa các đoạn văn.</span><textarea name="noi_dung" rows="12">' . h($v('noi_dung')) . '</textarea></label></div>';
echo '<div><div class="card"><h2>Thông tin thêm</h2><div class="form-grid">';
foreach ($T['thuoc_tinh'] as $k => $def) {
    $full = in_array($def[1], array('van_ban', 'url'), true);
    echo '<label class="' . ($full ? 'full ' : '') . (isset($err['tt_' . $k]) ? 'has-err' : '') . '">' . h($def[0]);
    if ($def[1] === 'chon') { echo '<select name="tt_' . $k . '"><option value="">— Chọn —</option>'; foreach ($def[2] as $o) echo '<option' . ($va($k) === $o ? ' selected' : '') . '>' . h($o) . '</option>'; echo '</select>'; }
    elseif ($def[1] === 'van_ban') echo '<textarea name="tt_' . $k . '" rows="3">' . h($va($k)) . '</textarea>';
    elseif ($def[1] === 'ngay') echo '<input type="date" name="tt_' . $k . '" value="' . h($va($k)) . '">';
    else echo '<input name="tt_' . $k . '" value="' . h($va($k)) . '"' . ($def[1] === 'so' ? ' inputmode="decimal"' : ($def[1] === 'url' ? ' type="url" placeholder="https://"' : '')) . '>';
    echo $fe('tt_' . $k) . '</label>';
}
if ($loai !== 'tin') {
    echo '<label class="full">Địa chỉ<input name="dia_chi" maxlength="255" value="' . h($v('dia_chi')) . '"></label>';
    echo '<label class="' . (isset($err['dien_thoai']) ? 'has-err' : '') . '">Điện thoại liên hệ<input name="dien_thoai" type="tel" value="' . h($v('dien_thoai')) . '">' . $fe('dien_thoai') . '</label>';
}
echo '<label>Thuộc ' . h(ten_goi_thon(true)) . '<select name="thon_id"><option value="">— Toàn xã —</option>';
foreach ($thonList as $t) echo '<option value="' . (int)$t['id'] . '"' . ((int)$v('thon_id') === (int)$t['id'] ? ' selected' : '') . '>' . h($t['ten']) . '</option>';
echo '</select></label><label>Thứ tự<input type="number" name="thu_tu" value="' . h($v('thu_tu') ?: '0') . '"></label></div>';
echo '<label class="check"><input type="checkbox" name="noi_bat" value="1"' . ($v('noi_bat') === '1' ? ' checked' : '') . '>Nổi bật (ưu tiên hiện trên trang chủ)</label>';
echo '<label class="check"><input type="checkbox" name="cong_khai" value="1"' . (!$row && !is_post() || $v('cong_khai') === '1' ? ' checked' : '') . '>Công khai trên trang xã</label></div>';
echo '<div class="card"><h2>Ảnh đại diện</h2><label class="' . (isset($err['anh']) ? 'has-err' : '') . '">JPG, PNG, WEBP · tối đa 8 MB · ảnh ngang đẹp nhất<input type="file" name="anh" accept="image/jpeg,image/png,image/webp" data-preview="#anh-xem"></label>' . $fe('anh') . '<div class="thumbs" id="anh-xem"></div>';
if ($row && $row['anh']) echo '<p><img src="/' . h($row['anh']) . '" alt="" style="max-height:140px;border-radius:8px"><br><label class="check"><input type="checkbox" name="xoa_anh" value="1">Xóa ảnh đại diện</label></p>';
echo '</div>';
if ($T['ban_do']) {
    echo '<div class="card"><h2>Vị trí trên bản đồ</h2><p class="muted small">Bấm lên bản đồ hoặc kéo ghim để chọn vị trí; có thể dán tọa độ từ Google Maps (bấm chuột phải lên điểm → chép tọa độ).</p>';
    echo '<div class="map-box" data-map-picker data-lat="#vi_do" data-lng="#kinh_do" data-center="' . h(json_encode(xa_map_center($xa))) . '"></div>';
    echo '<div class="form-grid"><label class="' . (isset($err['vi_do']) ? 'has-err' : '') . '">Vĩ độ<input id="vi_do" name="vi_do" inputmode="decimal" value="' . h($v('vi_do')) . '">' . $fe('vi_do') . '</label><label class="' . (isset($err['kinh_do']) ? 'has-err' : '') . '">Kinh độ<input id="kinh_do" name="kinh_do" inputmode="decimal" value="' . h($v('kinh_do')) . '">' . $fe('kinh_do') . '</label></div>';
    echo '<button type="button" class="link-btn" onclick="document.getElementById(\'vi_do\').value=\'\';document.getElementById(\'kinh_do\').value=\'\'">Bỏ vị trí</button></div>';
}
echo '</div></div><div class="form-actions sticky-actions"><button class="btn btn-primary" type="submit" name="hanh_dong" value="luu">' . icon('check') . 'Lưu</button><a class="btn" href="' . h(u($back)) . '">Quay lại danh sách</a></div></form>';

if ($row && $loai === 'du_an') {
    $tt = NoiDung::trangThaiDuAn();
    $hist = DB::all('SELECT d.*, t.ho_ten FROM ' . DB::t('du_an_tien_do') . ' d LEFT JOIN ' . DB::t('tai_khoan') . ' t ON t.id = d.tai_khoan_id WHERE d.noi_dung_id = ? ORDER BY d.ngay DESC, d.id DESC', array($row['id']));
    $last = $hist ? $hist[0] : null;
    echo '<div class="card" id="tien-do"><h2>Tiến độ thực hiện</h2><form method="post" class="form-grid">' . csrf_field() . '<input type="hidden" name="id" value="' . (int)$row['id'] . '">';
    echo '<label>Ngày cập nhật<input type="date" name="ngay" value="' . date('Y-m-d') . '" max="' . date('Y-m-d') . '" required></label><label>Trạng thái<select name="trang_thai">';
    foreach ($tt as $k => $n) echo '<option value="' . $k . '"' . (($last ? $last['trang_thai'] : 'dang_thuc_hien') === $k ? ' selected' : '') . '>' . h($n) . '</option>';
    echo '</select></label><label>Khối lượng hoàn thành (%)<input name="tien_do" type="number" min="0" max="100" step="1" value="' . ($last ? (int)$last['tien_do'] : 0) . '" required></label><label>Lũy kế giải ngân (đồng)<input name="giai_ngan" inputmode="decimal" value="' . ($last && $last['giai_ngan'] !== null ? h(so($last['giai_ngan'])) : '') . '"></label>';
    echo '<label class="full">Ghi chú (hạng mục đã xong, vướng mắc…)<textarea name="ghi_chu" rows="2"></textarea></label><div class="full"><button class="btn btn-primary" name="hanh_dong" value="tien_do">' . icon('plus') . 'Ghi nhận tiến độ</button></div></form>';
    if ($hist) {
        echo '<div class="table-wrap"><table class="table"><thead><tr><th>Ngày</th><th>Trạng thái</th><th>Tiến độ</th><th>Giải ngân</th><th>Ghi chú</th><th></th></tr></thead><tbody>';
        foreach ($hist as $hrow) echo '<tr><td data-l="Ngày" class="nowrap">' . h(ngay($hrow['ngay'])) . '</td><td data-l="Trạng thái">' . h($tt[$hrow['trang_thai']]) . '</td><td data-l="Tiến độ"><div class="prog"><i style="width:' . (int)$hrow['tien_do'] . '%"></i></div>' . (int)$hrow['tien_do'] . '%</td><td data-l="Giải ngân">' . ($hrow['giai_ngan'] !== null ? so($hrow['giai_ngan']) . ' đ' : '') . '</td><td data-l="Ghi chú" class="small">' . nl2br(h($hrow['ghi_chu'])) . '<br><span class="muted">' . h($hrow['ho_ten']) . '</span></td><td><form method="post">' . csrf_field() . '<input type="hidden" name="id" value="' . (int)$row['id'] . '"><input type="hidden" name="td_id" value="' . (int)$hrow['id'] . '"><button class="btn sm btn-danger" name="hanh_dong" value="xoa_tien_do" data-confirm="Xóa lần cập nhật này?">' . icon('trash') . '<span class="sr-only">Xóa</span></button></form></td></tr>';
        echo '</tbody></table></div>';
    }
    echo '</div>';
}

if ($row) {
    $gal = NoiDung::gallery($row['id']);
    echo '<div class="card" id="thu-vien"><h2>Thư viện ảnh <span class="muted">' . count($gal) . '/30</span></h2>';
    echo '<form method="post" enctype="multipart/form-data" class="toolbar">' . csrf_field() . '<input type="hidden" name="id" value="' . (int)$row['id'] . '"><input type="file" name="anh_moi[]" multiple accept="image/jpeg,image/png,image/webp" data-preview="#gal-xem" aria-label="Chọn ảnh"><button class="btn btn-primary" name="hanh_dong" value="them_anh">' . icon('upload') . 'Tải ảnh lên</button></form><div class="thumbs" id="gal-xem"></div>';
    if ($gal) {
        echo '<div class="gal-grid">';
        foreach ($gal as $a) echo '<div class="gal-item"><img src="/' . h($a['tep']) . '" alt="' . h($a['chu_thich']) . '" loading="lazy"><form method="post">' . csrf_field() . '<input type="hidden" name="id" value="' . (int)$row['id'] . '"><input type="hidden" name="anh_id" value="' . (int)$a['id'] . '"><input type="text" name="chu_thich" value="' . h($a['chu_thich']) . '" placeholder="Chú thích" aria-label="Chú thích ảnh"><button class="btn sm" name="hanh_dong" value="sua_anh" title="Lưu chú thích">' . icon('check') . '</button><button class="btn sm btn-danger" name="hanh_dong" value="xoa_anh" data-confirm="Xóa ảnh này?" title="Xóa">' . icon('trash') . '</button></form></div>';
        echo '</div>';
    } else echo '<p class="muted">Chưa có ảnh. Có thể chọn nhiều ảnh một lần (tối đa 8 MB mỗi ảnh).</p>';
    echo '</div>';
}
admin_end();
