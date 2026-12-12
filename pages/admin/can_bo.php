<?php
/** Danh bạ cán bộ xã + lối tắt "Liên hệ theo lĩnh vực" trên trang công khai. */
use XaThongMinh\Xlsx;
use XaThongMinh\Upload;

require __DIR__ . '/_common.php';
Auth::require(array('xa', 'he_thong'));
$xa = current_xa();
$khoi = khoi_list();
$err = '';

function khoi_tu_don_vi($s)
{
    $s = mb_strtolower((string)$s, 'UTF-8');
    if (preg_match('/quân sự|công an/u', $s)) return 'an';
    if (preg_match('/mặt trận|mttq|hội |đoàn tncs|đoàn thanh niên|công đoàn|cựu chiến binh/u', $s)) return 'mt';
    if (preg_match('/đảng|trung tâm chính trị/u', $s)) return 'dang';
    return 'cq';
}

if (get('mau') === '1') {
    $rows = array(array('Họ tên', 'Chức vụ', 'Đơn vị', 'Khối (Đảng / Chính quyền / Mặt trận / Quân sự)', 'Điện thoại', 'Lãnh đạo xã (x)', 'Lĩnh vực phụ trách'));
    foreach (DB::all('SELECT * FROM ' . DB::t('can_bo') . ' WHERE xa_id = ? ORDER BY thu_tu, id', array($xa['id'])) as $c) $rows[] = array($c['ho_ten'], $c['chuc_vu'], (string)$c['don_vi'], $khoi[$c['khoi']], (string)$c['dien_thoai'], $c['lanh_dao'] ? 'x' : '', (string)$c['linh_vuc']);
    if (count($rows) === 1) $rows[] = array('Nguyễn Văn A', 'Chủ tịch UBND xã', 'UBND xã', 'Chính quyền', '0912345678', 'x', 'Phụ trách chung');
    Xlsx::send('danh-ba-can-bo-' . $xa['slug'] . '.xlsx', array(array('name' => 'Danh bạ', 'rows' => $rows, 'header' => 1, 'widths' => array(26, 40, 30, 22, 16, 14, 34))));
}

if (is_post()) {
    csrf_check();
    $a = post('hanh_dong');
    if ($a === 'luu') {
        $id = post_int('id');
        $row = array(
            'ho_ten' => mb_substr(trim(post('ho_ten')), 0, 150), 'chuc_vu' => mb_substr(trim(post('chuc_vu')), 0, 255), 'don_vi' => mb_substr(trim(post('don_vi')), 0, 190) ?: null,
            'khoi' => isset($khoi[post('khoi')]) ? post('khoi') : 'cq', 'dien_thoai' => trim(post('dien_thoai')) ?: null, 'email' => trim(post('email')) ?: null,
            'linh_vuc' => mb_substr(trim(post('linh_vuc')), 0, 255) ?: null, 'lanh_dao' => post('lanh_dao') === '1' ? 1 : 0, 'cong_khai' => post('cong_khai', '0') === '1' ? 1 : 0,
            'thu_tu' => post_int('thu_tu', 0),
        );
        if ($row['ho_ten'] === '' || $row['chuc_vu'] === '') $err = 'Vui lòng nhập họ tên và chức vụ.';
        elseif ($row['dien_thoai'] && !preg_match('/^[0-9+().\s-]{6,20}$/', $row['dien_thoai'])) $err = 'Số điện thoại không hợp lệ.';
        elseif ($row['email'] && !filter_var($row['email'], FILTER_VALIDATE_EMAIL)) $err = 'Email không hợp lệ.';
        else {
            if ($id) DB::update('can_bo', $row, 'id = ? AND xa_id = ?', array($id, $xa['id']));
            else { $row += array('xa_id' => $xa['id'], 'ngay_tao' => now()); if (!$row['thu_tu']) $row['thu_tu'] = 10 + (int)DB::val('SELECT COALESCE(MAX(thu_tu),0) FROM ' . DB::t('can_bo') . ' WHERE xa_id = ?', array($xa['id'])); DB::insert('can_bo', $row); }
            audit('can_bo', $row['ho_ten']);
            flash('success', 'Đã lưu ' . $row['ho_ten'] . '.');
            redirect('quan-tri/can-bo');
        }
    } elseif ($a === 'xoa') {
        $c = DB::one('SELECT * FROM ' . DB::t('can_bo') . ' WHERE id = ? AND xa_id = ?', array(post_int('id'), $xa['id']));
        if ($c) { DB::exec('DELETE FROM ' . DB::t('can_bo') . ' WHERE id = ?', array($c['id'])); DB::update('lien_he', array('can_bo_id' => null), 'can_bo_id = ?', array($c['id'])); audit('can_bo', $c['ho_ten'], 'xóa'); flash('success', 'Đã xóa ' . $c['ho_ten'] . '.'); }
        redirect('quan-tri/can-bo');
    } elseif ($a === 'lien_he') {
        foreach ((array)post('lh', array()) as $id => $r) {
            if (!is_array($r)) continue;
            $nhan = mb_substr(trim(isset($r['nhan']) ? $r['nhan'] : ''), 0, 120);
            $cb = isset($r['can_bo']) ? (int)$r['can_bo'] : 0;
            if ($cb && !DB::val('SELECT id FROM ' . DB::t('can_bo') . ' WHERE id = ? AND xa_id = ?', array($cb, $xa['id']))) $cb = 0;
            if ($id === 'moi') { if ($nhan !== '') DB::insert('lien_he', array('xa_id' => $xa['id'], 'nhan' => $nhan, 'can_bo_id' => $cb ?: null, 'thu_tu' => 1000, 'kich_hoat' => 1)); continue; }
            if ($nhan === '') { DB::exec('DELETE FROM ' . DB::t('lien_he') . ' WHERE id = ? AND xa_id = ?', array((int)$id, $xa['id'])); continue; }
            DB::update('lien_he', array('nhan' => $nhan, 'can_bo_id' => $cb ?: null, 'thu_tu' => isset($r['thu_tu']) ? (int)$r['thu_tu'] : 0), 'id = ? AND xa_id = ?', array((int)$id, $xa['id']));
        }
        audit('lien_he', 'Liên hệ theo lĩnh vực');
        flash('success', 'Đã lưu “Liên hệ theo lĩnh vực”.');
        redirect('quan-tri/can-bo#lien-he');
    } elseif ($a === 'nhap') {
        $chk = Upload::check('tep', array('xlsx' => Upload::DOC_TYPES['xlsx']));
        if (!is_array($chk)) { flash('error', $chk ?: 'Chưa chọn tệp.'); redirect('quan-tri/can-bo'); }
        try {
            $rows = Xlsx::read($chk[0]);
            $n = 0; $order = 10 + (int)DB::val('SELECT COALESCE(MAX(thu_tu),0) FROM ' . DB::t('can_bo') . ' WHERE xa_id = ?', array($xa['id']));
            $replace = post('thay_the') === '1';
            if ($replace) { DB::exec('DELETE FROM ' . DB::t('can_bo') . ' WHERE xa_id = ?', array($xa['id'])); DB::exec('UPDATE ' . DB::t('lien_he') . ' SET can_bo_id = NULL WHERE xa_id = ?', array($xa['id'])); $order = 10; }
            $kmap = array('dang' => 'dang', 'chinh quyen' => 'cq', 'mat tran' => 'mt', 'doan the' => 'mt', 'quan su' => 'an', 'cong an' => 'an');
            foreach ($rows as $ri => $r) {
                if ($ri === 0) continue;
                $ten = trim(isset($r[0]) ? $r[0] : ''); $cv = trim(isset($r[1]) ? $r[1] : '');
                if ($ten === '' || $cv === '') continue;
                $k = null; $kp = plain(isset($r[3]) ? $r[3] : '');
                foreach ($kmap as $kw => $code) if ($kp !== '' && strpos($kp, $kw) !== false) { $k = $code; break; }
                if (!$k) $k = khoi_tu_don_vi((isset($r[2]) ? $r[2] : '') . ' ' . $cv);
                $phone = trim(isset($r[4]) ? $r[4] : '');
                if (preg_match('/^\d{9}$/', $phone)) $phone = '0' . $phone; // Excel làm mất số 0 đầu
                DB::insert('can_bo', array('xa_id' => $xa['id'], 'ho_ten' => mb_substr($ten, 0, 150), 'chuc_vu' => mb_substr($cv, 0, 255), 'don_vi' => mb_substr(trim(isset($r[2]) ? $r[2] : ''), 0, 190) ?: null, 'khoi' => $k,
                    'dien_thoai' => $phone ?: null, 'lanh_dao' => trim(isset($r[5]) ? $r[5] : '') !== '' ? 1 : 0, 'linh_vuc' => mb_substr(trim(isset($r[6]) ? $r[6] : ''), 0, 255) ?: null, 'thu_tu' => $order, 'cong_khai' => 1, 'ngay_tao' => now()));
                $order += 10; $n++;
            }
            audit('can_bo', 'Nhập Excel', $n . ' cán bộ');
            flash('success', 'Đã nhập ' . $n . ' cán bộ.');
        } catch (RuntimeException $e) { flash('error', $e->getMessage()); }
        redirect('quan-tri/can-bo');
    }
}

$list = DB::all('SELECT * FROM ' . DB::t('can_bo') . ' WHERE xa_id = ? ORDER BY thu_tu, id', array($xa['id']));
$lh = DB::all('SELECT * FROM ' . DB::t('lien_he') . ' WHERE xa_id = ? ORDER BY thu_tu, id', array($xa['id']));
$edit = get_int('sua') ? DB::one('SELECT * FROM ' . DB::t('can_bo') . ' WHERE id = ? AND xa_id = ?', array(get_int('sua'), $xa['id'])) : null;
$f = function ($k, $d = '') use ($edit) { return isset($_POST[$k]) ? (string)$_POST[$k] : ($edit ? (string)$edit[$k] : $d); };

admin_start('Danh bạ cán bộ', null, '<a class="btn" href="?mau=1">' . icon('download') . 'Tải danh bạ (Excel)</a>');
if ($err) echo '<div class="alert alert-error">' . h($err) . '</div>';
echo '<div class="grid" style="grid-template-columns:minmax(0,1fr) 340px;align-items:start"><div>';
echo '<div class="card flush"><div class="card-head"><h2>' . count($list) . ' cán bộ</h2><span class="small muted">Cán bộ đánh dấu <b>Lãnh đạo</b> hiện ở đầu mục danh bạ trang công khai.</span></div><div class="table-wrap"><table class="tbl stack"><thead><tr><th>#</th><th>Cán bộ</th><th>Khối</th><th>Điện thoại</th><th></th></tr></thead><tbody>';
foreach ($list as $c) {
    echo '<tr' . (!$c['cong_khai'] ? ' style="opacity:.55"' : '') . '><td data-l="Thứ tự" class="small muted">' . (int)$c['thu_tu'] . '</td><td data-l="Cán bộ"><b>' . h($c['ho_ten']) . '</b>' . ($c['lanh_dao'] ? ' <span class="pill pill-red">Lãnh đạo</span>' : '') . '<br><span class="small">' . h($c['chuc_vu']) . '</span>' . ($c['don_vi'] ? '<br><span class="small muted">' . h($c['don_vi']) . '</span>' : '') . '</td>';
    echo '<td data-l="Khối" class="small">' . h($khoi[$c['khoi']]) . '</td><td data-l="Điện thoại">' . h($c['dien_thoai']) . '</td><td><div class="actions"><a class="btn btn-sm btn-icon" href="?sua=' . (int)$c['id'] . '" title="Sửa" aria-label="Sửa">' . icon('edit') . '</a><form method="post">' . csrf_field() . '<input type="hidden" name="id" value="' . (int)$c['id'] . '"><button class="btn btn-sm btn-icon btn-danger" name="hanh_dong" value="xoa" title="Xóa" aria-label="Xóa" data-confirm="Xóa ' . h($c['ho_ten']) . ' khỏi danh bạ?">' . icon('trash') . '</button></form></div></td></tr>';
}
if (!$list) echo '<tr><td colspan="5" class="empty">Chưa có cán bộ. Thêm ở khung bên phải hoặc nhập từ Excel.</td></tr>';
echo '</tbody></table></div></div>';

echo '<form method="post" class="card" id="lien-he">' . csrf_field() . '<input type="hidden" name="hanh_dong" value="lien_he"><h2>Liên hệ theo lĩnh vực</h2><p class="small muted">Lối tắt trên trang công khai: người dân bấm vào là gọi đúng người phụ trách. Chỉ hiện các mục đã chọn cán bộ có số điện thoại. Xóa nhãn để bỏ mục.</p><table class="tbl"><thead><tr><th style="width:70px">Thứ tự</th><th>Nhãn hiển thị</th><th>Cán bộ phụ trách</th></tr></thead><tbody>';
$opts = function ($sel) use ($list) { $o = '<option value="">— Chưa chọn —</option>'; foreach ($list as $c) $o .= '<option value="' . (int)$c['id'] . '"' . ((int)$sel === (int)$c['id'] ? ' selected' : '') . '>' . h($c['ho_ten'] . ' — ' . $c['chuc_vu']) . ($c['dien_thoai'] ? '' : ' (chưa có SĐT)') . '</option>'; return $o; };
foreach ($lh as $l) echo '<tr><td><input type="number" name="lh[' . (int)$l['id'] . '][thu_tu]" value="' . (int)$l['thu_tu'] . '" style="margin:0;width:70px"></td><td><input name="lh[' . (int)$l['id'] . '][nhan]" value="' . h($l['nhan']) . '" style="margin:0"></td><td><select name="lh[' . (int)$l['id'] . '][can_bo]" style="margin:0">' . $opts($l['can_bo_id']) . '</select></td></tr>';
echo '<tr><td></td><td><input name="lh[moi][nhan]" placeholder="Thêm mục mới…" style="margin:0"></td><td><select name="lh[moi][can_bo]" style="margin:0">' . $opts(0) . '</select></td></tr></tbody></table><div class="form-actions mt"><button class="btn btn-primary" type="submit">Lưu liên hệ theo lĩnh vực</button></div></form></div>';

echo '<div><div class="card" style="position:sticky;top:76px"><h2>' . ($edit ? 'Sửa cán bộ' : 'Thêm cán bộ') . '</h2><form method="post">' . csrf_field() . '<input type="hidden" name="hanh_dong" value="luu"><input type="hidden" name="id" value="' . ($edit ? (int)$edit['id'] : 0) . '">';
echo '<label>Họ tên<input name="ho_ten" required value="' . h($f('ho_ten')) . '"></label><label>Chức vụ<input name="chuc_vu" required value="' . h($f('chuc_vu')) . '" placeholder="Ví dụ: Phó Chủ tịch UBND xã"></label><label>Đơn vị<input name="don_vi" value="' . h($f('don_vi')) . '" placeholder="Ví dụ: UBND xã"></label>';
echo '<div class="form-grid"><label>Khối<select name="khoi">'; foreach ($khoi as $k => $v) echo '<option value="' . $k . '"' . ($f('khoi', 'cq') === $k ? ' selected' : '') . '>' . h($v) . '</option>'; echo '</select></label><label>Thứ tự<input type="number" name="thu_tu" value="' . h($f('thu_tu', '0')) . '"></label></div>';
echo '<div class="form-grid"><label>Điện thoại<input name="dien_thoai" type="tel" value="' . h($f('dien_thoai')) . '"></label><label>Email<input name="email" type="email" value="' . h($f('email')) . '"></label></div>';
echo '<label>Lĩnh vực phụ trách<span class="hint">Giúp người dân tìm theo nhu cầu, ví dụ: đất đai, hộ tịch.</span><input name="linh_vuc" value="' . h($f('linh_vuc')) . '"></label>';
echo '<label class="check"><input type="checkbox" name="lanh_dao" value="1"' . ($f('lanh_dao') === '1' ? ' checked' : '') . '>Lãnh đạo xã (hiện ở đầu danh bạ)</label><label class="check"><input type="hidden" name="cong_khai" value="0"><input type="checkbox" name="cong_khai" value="1"' . ($f('cong_khai', '1') === '1' ? ' checked' : '') . '>Hiển thị trên trang công khai</label>';
echo '<div class="form-actions"><button class="btn btn-primary" type="submit">' . ($edit ? 'Lưu' : icon('plus') . 'Thêm') . '</button>' . ($edit ? '<a class="btn" href="' . h(u('quan-tri/can-bo')) . '">Hủy</a>' : '') . '</div></form>';
echo '<hr style="border:0;border-top:1px solid var(--line);margin:18px 0"><h3>Nhập từ Excel</h3><form method="post" enctype="multipart/form-data">' . csrf_field() . '<input type="hidden" name="hanh_dong" value="nhap"><p class="small muted">Dùng tệp “Tải danh bạ (Excel)” làm mẫu: Họ tên, Chức vụ, Đơn vị, Khối, Điện thoại, Lãnh đạo (x), Lĩnh vực.</p><input type="file" name="tep" accept=".xlsx" required><label class="check mt"><input type="checkbox" name="thay_the" value="1">Thay thế toàn bộ danh bạ hiện tại</label><button class="btn" type="submit">' . icon('upload') . 'Nhập danh bạ</button></form></div></div></div>';
admin_end();
