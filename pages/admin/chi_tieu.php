<?php
/** Bộ chỉ tiêu của xã: xem bộ lõi, ẩn chỉ tiêu không dùng, thêm/sửa chỉ tiêu riêng. */
use XaThongMinh\ChiTieu;

require __DIR__ . '/_common.php';
Auth::require(array('xa', 'he_thong'));
$xa = current_xa();
$groups = ChiTieu::groups();
$kieus = ChiTieu::kieuList();
$err = '';

if (is_post()) {
    csrf_check();
    $a = post('hanh_dong');
    if ($a === 'an' || $a === 'hien') {
        $id = post_int('id');
        $c = DB::one('SELECT * FROM ' . DB::t('chi_tieu') . ' WHERE id = ? AND xa_id IS NULL', array($id));
        if ($c) {
            if ($a === 'an') DB::query('INSERT IGNORE INTO ' . DB::t('chi_tieu_an') . ' (xa_id, chi_tieu_id) VALUES (?,?)', array($xa['id'], $id));
            else DB::exec('DELETE FROM ' . DB::t('chi_tieu_an') . ' WHERE xa_id = ? AND chi_tieu_id = ?', array($xa['id'], $id));
            audit('an_chi_tieu', $c['ten'], $a);
            flash('success', ($a === 'an' ? 'Đã ẩn: ' : 'Đã dùng lại: ') . $c['ten']);
        }
        redirect('quan-tri/chi-tieu#nhom-' . ($c ? $c['nhom'] : ''));
    }
    if ($a === 'luu') {
        $id = post_int('id');
        $old = $id ? DB::one('SELECT * FROM ' . DB::t('chi_tieu') . ' WHERE id = ? AND xa_id = ?', array($id, $xa['id'])) : null;
        if ($id && !$old) not_found();
        $ten = trim(post('ten'));
        $kieu = post('kieu');
        $nhom = post('nhom');
        if (mb_strlen($ten) < 3) $err = 'Tên chỉ tiêu quá ngắn.';
        elseif (!isset($kieus[$kieu])) $err = 'Kiểu dữ liệu không hợp lệ.';
        elseif (!isset($groups[$nhom])) $err = 'Nhóm không hợp lệ.';
        elseif ($kieu === 'lua_chon' && count(array_filter(array_map('trim', preg_split('/\r?\n/', post('lua_chon'))))) < 2) $err = 'Kiểu "chọn trong danh sách" cần ít nhất 2 lựa chọn (mỗi dòng một lựa chọn).';
        else {
            $row = array(
                'nhom' => $nhom, 'ten' => mb_substr($ten, 0, 255), 'don_vi' => mb_substr(trim(post('don_vi')), 0, 60) ?: null, 'kieu' => $kieu,
                'lua_chon' => $kieu === 'lua_chon' ? implode("\n", array_filter(array_map('trim', preg_split('/\r?\n/', post('lua_chon'))))) : null,
                'tong_hop' => ChiTieu::isNumeric($kieu) && in_array(post('tong_hop'), array('tong', 'tb', 'khong'), true) ? post('tong_hop') : 'khong',
                'cong_khai' => post('cong_khai') === '1' ? 1 : 0, 'bat_buoc' => post('bat_buoc') === '1' ? 1 : 0,
                'goi_y' => mb_substr(trim(post('goi_y')), 0, 255) ?: null, 'kich_hoat' => 1,
            );
            if ($old) {
                if ($old['kieu'] !== $kieu && DB::val('SELECT COUNT(*) FROM ' . DB::t('gia_tri') . ' WHERE chi_tieu_id = ?', array($old['id']))) {
                    $err = 'Chỉ tiêu đã có số liệu nên không đổi được kiểu dữ liệu. Hãy tạo chỉ tiêu mới.';
                } else {
                    DB::update('chi_tieu', $row, 'id = ?', array($old['id']));
                    audit('sua_chi_tieu', $ten);
                    flash('success', 'Đã lưu chỉ tiêu ' . $ten . '.');
                    redirect('quan-tri/chi-tieu#nhom-' . $nhom);
                }
            } else {
                $row['xa_id'] = $xa['id'];
                $row['ma'] = 'xa_' . substr(slugify($ten, '_'), 0, 40) . '_' . substr(bin2hex(random_bytes(3)), 0, 4);
                $row['thu_tu'] = 10000 + (int)DB::val('SELECT COUNT(*) FROM ' . DB::t('chi_tieu') . ' WHERE xa_id = ?', array($xa['id'])) * 10;
                DB::insert('chi_tieu', $row);
                audit('tao_chi_tieu', $ten);
                flash('success', 'Đã thêm chỉ tiêu ' . $ten . '.');
                redirect('quan-tri/chi-tieu#nhom-' . $nhom);
            }
        }
    }
    if ($a === 'tat') {
        $c = DB::one('SELECT * FROM ' . DB::t('chi_tieu') . ' WHERE id = ? AND xa_id = ?', array(post_int('id'), $xa['id']));
        if ($c) { DB::update('chi_tieu', array('kich_hoat' => 0), 'id = ?', array($c['id'])); audit('an_chi_tieu', $c['ten'], 'tắt'); flash('success', 'Đã ngừng dùng chỉ tiêu ' . $c['ten'] . ' (số liệu cũ vẫn được giữ).'); }
        redirect('quan-tri/chi-tieu');
    }
}

$all = ChiTieu::forXa($xa['id'], true);
$grouped = ChiTieu::grouped($all);
$edit = get_int('sua') ? DB::one('SELECT * FROM ' . DB::t('chi_tieu') . ' WHERE id = ? AND xa_id = ?', array(get_int('sua'), $xa['id'])) : null;
$f = function ($k, $d = '') use ($edit) { return isset($_POST[$k]) ? (string)$_POST[$k] : ($edit ? (string)$edit[$k] : $d); };
$hien = count(array_filter($all, function ($c) { return !$c['bi_an']; }));

admin_start('Bộ chỉ tiêu');
if ($err) echo '<div class="alert alert-error">' . h($err) . '</div>';
echo '<div class="grid" style="grid-template-columns:minmax(0,1fr) 360px;align-items:start"><div>';
echo '<div class="alert alert-info">Đang dùng <b>' . $hien . '</b> chỉ tiêu. Bộ lõi dùng chung toàn quốc để số liệu các xã so sánh được với nhau; xã có thể <b>ẩn</b> chỉ tiêu lõi không phù hợp và <b>thêm chỉ tiêu riêng</b>. Thông tin chung của ' . h(ten_goi_thon(true)) . ' (diện tích, lịch sử sáp nhập, nông thôn mới…) nằm ở trang thông tin ' . h(ten_goi_thon(true)) . '.</div>';
foreach ($grouped as $g => $list) {
    echo '<div class="card flush" id="nhom-' . h($g) . '"><div class="card-head"><h2>' . h($groups[$g][0]) . '</h2><span class="small muted">' . count($list) . ' chỉ tiêu</span></div><div class="table-wrap"><table class="tbl stack"><thead><tr><th>Chỉ tiêu</th><th>Kiểu</th><th>Tổng hợp</th><th>Công khai</th><th></th></tr></thead><tbody>';
    foreach ($list as $c) {
        $core = $c['xa_id'] === null;
        echo '<tr' . ($c['bi_an'] ? ' style="opacity:.55"' : '') . '><td data-l="Chỉ tiêu"><b>' . h($c['ten']) . '</b>' . ($c['don_vi'] ? ' <span class="muted">(' . h($c['don_vi']) . ')</span>' : '') . ($c['bat_buoc'] ? ' <span class="pill pill-red">Bắt buộc</span>' : '') . '<br><span class="small muted">' . ($core ? 'Bộ lõi' : 'Chỉ tiêu riêng của xã') . ($c['bi_an'] ? ' · đang ẩn' : '') . '</span></td>';
        echo '<td data-l="Kiểu" class="small">' . h($kieus[$c['kieu']]) . '</td><td data-l="Tổng hợp" class="small">' . h(array('tong' => 'Cộng', 'tb' => 'Bình quân', 'khong' => '—')[$c['tong_hop']]) . '</td><td data-l="Công khai">' . ($c['cong_khai'] ? '<span class="pill pill-green">Có</span>' : '<span class="pill pill-muted">Không</span>') . '</td><td><div class="actions">';
        if ($core) echo '<form method="post">' . csrf_field() . '<input type="hidden" name="id" value="' . (int)$c['id'] . '"><button class="btn btn-sm" name="hanh_dong" value="' . ($c['bi_an'] ? 'hien' : 'an') . '">' . ($c['bi_an'] ? 'Dùng lại' : 'Ẩn') . '</button></form>';
        else echo '<a class="btn btn-sm btn-icon" href="?sua=' . (int)$c['id'] . '" title="Sửa" aria-label="Sửa ' . h($c['ten']) . '">' . icon('edit') . '</a><form method="post">' . csrf_field() . '<input type="hidden" name="id" value="' . (int)$c['id'] . '"><button class="btn btn-sm btn-icon btn-danger" name="hanh_dong" value="tat" title="Ngừng dùng" aria-label="Ngừng dùng ' . h($c['ten']) . '" data-confirm="Ngừng dùng chỉ tiêu này? Số liệu cũ vẫn được giữ.">' . icon('trash') . '</button></form>';
        echo '</div></td></tr>';
    }
    echo '</tbody></table></div></div>';
}
echo '</div><div class="card" style="position:sticky;top:76px"><h2>' . ($edit ? 'Sửa chỉ tiêu riêng' : 'Thêm chỉ tiêu riêng') . '</h2><form method="post">' . csrf_field() . '<input type="hidden" name="hanh_dong" value="luu"><input type="hidden" name="id" value="' . ($edit ? (int)$edit['id'] : 0) . '">';
echo '<label>Tên chỉ tiêu<input name="ten" required maxlength="255" value="' . h($f('ten')) . '" placeholder="Ví dụ: Số hộ dùng nước sạch"></label>';
echo '<label>Nhóm<select name="nhom">'; foreach ($groups as $k => $g) echo '<option value="' . $k . '"' . ($f('nhom', 'bo_sung') === $k ? ' selected' : '') . '>' . h($g[0]) . '</option>'; echo '</select></label>';
echo '<div class="form-grid"><label>Kiểu dữ liệu<select name="kieu" id="kieu">'; foreach ($kieus as $k => $v) echo '<option value="' . $k . '"' . ($f('kieu', 'so_nguyen') === $k ? ' selected' : '') . '>' . h($v) . '</option>'; echo '</select></label>';
echo '<label>Đơn vị tính<input name="don_vi" maxlength="60" value="' . h($f('don_vi')) . '" placeholder="hộ, người, ha…"></label></div>';
echo '<label id="lc-wrap">Các lựa chọn (mỗi dòng một lựa chọn)<textarea name="lua_chon" rows="3">' . h($f('lua_chon')) . '</textarea></label>';
echo '<label>Cách tổng hợp toàn xã<select name="tong_hop"><option value="tong"' . ($f('tong_hop', 'tong') === 'tong' ? ' selected' : '') . '>Cộng các ' . h(ten_goi_thon(true)) . '</option><option value="tb"' . ($f('tong_hop') === 'tb' ? ' selected' : '') . '>Bình quân các ' . h(ten_goi_thon(true)) . '</option><option value="khong"' . ($f('tong_hop') === 'khong' ? ' selected' : '') . '>Không tổng hợp</option></select></label>';
echo '<label>Gợi ý khi nhập (không bắt buộc)<input name="goi_y" maxlength="255" value="' . h($f('goi_y')) . '"></label>';
echo '<label class="check"><input type="checkbox" name="cong_khai" value="1"' . ($f('cong_khai', '1') === '1' ? ' checked' : '') . '>Hiển thị trên trang công khai</label>';
echo '<label class="check"><input type="checkbox" name="bat_buoc" value="1"' . ($f('bat_buoc') === '1' ? ' checked' : '') . '>Bắt buộc nhập trước khi gửi duyệt</label>';
echo '<div class="form-actions"><button class="btn btn-primary" type="submit">' . ($edit ? 'Lưu thay đổi' : icon('plus') . 'Thêm chỉ tiêu') . '</button>' . ($edit ? '<a class="btn" href="' . h(u('quan-tri/chi-tieu')) . '">Hủy</a>' : '') . '</div></form></div></div>';
echo '<script>(function(){var k=document.getElementById("kieu"),w=document.getElementById("lc-wrap");function s(){w.hidden=k.value!=="lua_chon";}k.addEventListener("change",s);s();})();</script>';
admin_end();
