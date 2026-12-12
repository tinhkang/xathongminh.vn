<?php
/** Tài khoản cán bộ xã và cán bộ thôn: cấp hàng loạt, cấp lại mật khẩu, khóa/mở. */
use XaThongMinh\Xa;

require __DIR__ . '/_common.php';
$me = Auth::require(array('xa', 'he_thong'));
$xa = current_xa();
$tg = ten_goi_thon(); $tgl = ten_goi_thon(true);
$issued = array(); $err = '';

if (is_post()) {
    csrf_check();
    $a = post('hanh_dong');
    if ($a === 'cap_thon') {
        $ids = array_map('intval', (array)post('thon', array()));
        foreach ($ids as $tid) {
            $t = thon_by_id($xa, $tid);
            if (!$t || (int)$t['trang_thai'] !== 1) continue;
            list($user, $pass) = Xa::createThonAccount($xa, $t);
            $issued[] = array($t['ten'], $user, $pass);
        }
        if ($issued) audit('tao_tk', count($issued) . ' tài khoản ' . $tgl); else $err = 'Chưa chọn ' . $tgl . ' nào.';
    } elseif ($a === 'tao_xa') {
        $name = trim(post('ho_ten'));
        $user = mb_strtolower(trim(post('ten_dang_nhap')), 'UTF-8');
        if ($name === '') $err = 'Vui lòng nhập họ tên.';
        elseif ($user !== '' && !preg_match('/^[a-z0-9._-]{4,60}$/', $user)) $err = 'Tên đăng nhập 4–60 ký tự: chữ thường không dấu, số, dấu chấm, gạch.';
        else {
            $user = $user !== '' ? $user : $xa['slug'] . '.' . slugify($name, '');
            if (DB::val('SELECT id FROM ' . DB::t('tai_khoan') . ' WHERE ten_dang_nhap = ?', array($user))) $user = Xa::uniqueUsername($user);
            $pass = random_password(10);
            DB::insert('tai_khoan', array('xa_id' => $xa['id'], 'vai_tro' => 'xa', 'ten_dang_nhap' => $user, 'mat_khau' => password_hash($pass, PASSWORD_DEFAULT), 'ho_ten' => mb_substr($name, 0, 150), 'chuc_vu' => mb_substr(trim(post('chuc_vu')), 0, 150) ?: null, 'dien_thoai' => trim(post('dien_thoai')) ?: null, 'trang_thai' => 1, 'phai_doi_mat_khau' => 1, 'ngay_tao' => now()));
            audit('tao_tk', $user);
            $issued[] = array('Cán bộ xã: ' . $name, $user, $pass);
        }
    } else {
        $t = DB::one('SELECT * FROM ' . DB::t('tai_khoan') . " WHERE id = ? AND xa_id = ? AND vai_tro IN ('xa','thon')", array(post_int('id'), $xa['id']));
        if (!$t) not_found();
        if ($a === 'cap_lai') {
            $pass = random_password(10);
            DB::update('tai_khoan', array('mat_khau' => password_hash($pass, PASSWORD_DEFAULT), 'phai_doi_mat_khau' => 1), 'id = ?', array($t['id']));
            rate_reset('login|' . ip_hash() . '|' . $t['ten_dang_nhap']);
            audit('cap_lai_mk', $t['ten_dang_nhap']);
            $issued[] = array($t['ho_ten'], $t['ten_dang_nhap'], $pass);
        } elseif ($a === 'khoa' || $a === 'mo') {
            if ((int)$t['id'] === (int)$me['id']) $err = 'Không tự khóa tài khoản của mình.';
            else { DB::update('tai_khoan', array('trang_thai' => $a === 'mo' ? 1 : 0), 'id = ?', array($t['id'])); audit($a === 'mo' ? 'mo_khoa_tk' : 'khoa_tk', $t['ten_dang_nhap']); flash('success', 'Đã ' . ($a === 'mo' ? 'mở khóa ' : 'khóa ') . $t['ten_dang_nhap'] . '.'); redirect('quan-tri/tai-khoan'); }
        } elseif ($a === 'sua') {
            DB::update('tai_khoan', array('ho_ten' => mb_substr(trim(post('ho_ten')), 0, 150) ?: $t['ho_ten'], 'dien_thoai' => trim(post('dien_thoai')) ?: null, 'chuc_vu' => mb_substr(trim(post('chuc_vu')), 0, 150) ?: null), 'id = ?', array($t['id']));
            flash('success', 'Đã lưu thông tin tài khoản.');
            redirect('quan-tri/tai-khoan');
        }
    }
}

$accounts = DB::all('SELECT a.*, t.ten ten_thon FROM ' . DB::t('tai_khoan') . ' a LEFT JOIN ' . DB::t('thon') . " t ON t.id = a.thon_id WHERE a.xa_id = ? ORDER BY a.vai_tro = 'thon', t.thu_tu, a.id", array($xa['id']));
$noAcc = DB::all('SELECT t.* FROM ' . DB::t('thon') . ' t WHERE t.xa_id = ? AND t.trang_thai = 1 AND NOT EXISTS (SELECT 1 FROM ' . DB::t('tai_khoan') . " a WHERE a.thon_id = t.id AND a.vai_tro = 'thon' AND a.trang_thai = 1) ORDER BY t.thu_tu, t.ten", array($xa['id']));

admin_start('Tài khoản');
if ($err) echo '<div class="alert alert-error">' . h($err) . '</div>';
if ($issued) {
    echo '<div class="card"><div class="alert alert-success mb">Mật khẩu chỉ hiển thị <b>một lần</b>. Hãy in hoặc sao chép gửi cho từng người (Zalo, giấy). Lần đầu đăng nhập, hệ thống yêu cầu đổi mật khẩu.</div><div id="tk-cap"><p class="mb0"><b>Trang đăng nhập:</b> ' . h(xa_url($xa, 'dang-nhap')) . '</p><table class="tbl mt"><thead><tr><th>Người dùng</th><th>Tên đăng nhập</th><th>Mật khẩu tạm</th></tr></thead><tbody>';
    foreach ($issued as $i) echo '<tr><td>' . h($i[0]) . '</td><td><span class="secret">' . h($i[1]) . '</span></td><td><span class="secret">' . h($i[2]) . '</span></td></tr>';
    echo '</tbody></table></div><div class="form-actions mt"><button class="btn" type="button" data-copy="#tk-cap">Sao chép tất cả</button><button class="btn" type="button" onclick="window.print()">' . icon('printer') . 'In danh sách</button></div></div>';
}
echo '<div class="grid" style="grid-template-columns:minmax(0,1fr) 340px;align-items:start"><div class="card flush"><div class="card-head"><h2>' . count($accounts) . ' tài khoản</h2><input type="search" data-filter="#bang-tk" placeholder="Lọc nhanh…" style="width:200px;margin:0"></div><div class="table-wrap"><table class="tbl stack" id="bang-tk"><thead><tr><th>Người dùng</th><th>Vai trò</th><th>Đăng nhập gần nhất</th><th>Trạng thái</th><th></th></tr></thead><tbody>';
foreach ($accounts as $a) {
    echo '<tr><td data-l="Người dùng"><b>' . h($a['ho_ten']) . '</b><br><span class="small muted">' . h($a['ten_dang_nhap']) . ($a['dien_thoai'] ? ' · ' . h($a['dien_thoai']) : '') . '</span></td>';
    echo '<td data-l="Vai trò">' . ($a['vai_tro'] === 'xa' ? 'Cán bộ xã' . ($a['chuc_vu'] ? '<br><span class="small muted">' . h($a['chuc_vu']) . '</span>' : '') : h($a['ten_thon'] ?: '—')) . '</td><td data-l="Đăng nhập" class="small">' . (h(ngay($a['lan_dang_nhap'], true)) ?: '<span class="muted">Chưa đăng nhập</span>') . '</td>';
    echo '<td data-l="Trạng thái">' . ((int)$a['trang_thai'] === 1 ? ((int)$a['phai_doi_mat_khau'] === 1 ? '<span class="pill pill-amber">Chưa đổi MK</span>' : '<span class="pill pill-green">Hoạt động</span>') : '<span class="pill pill-muted">Đã khóa</span>') . '</td><td><div class="actions">';
    echo '<details class="adm-menu"><summary class="btn btn-sm">Sửa</summary><div class="adm-menu-pop" style="min-width:260px"><form method="post" style="padding:6px">' . csrf_field() . '<input type="hidden" name="id" value="' . (int)$a['id'] . '"><input type="hidden" name="hanh_dong" value="sua"><label>Họ tên<input name="ho_ten" value="' . h($a['ho_ten']) . '"></label><label>Chức vụ<input name="chuc_vu" value="' . h($a['chuc_vu']) . '"></label><label>Điện thoại<input name="dien_thoai" value="' . h($a['dien_thoai']) . '"></label><button class="btn btn-sm btn-primary" type="submit">Lưu</button></form></div></details>';
    echo '<form method="post">' . csrf_field() . '<input type="hidden" name="id" value="' . (int)$a['id'] . '"><button class="btn btn-sm" name="hanh_dong" value="cap_lai" data-confirm="Cấp lại mật khẩu mới cho ' . h($a['ten_dang_nhap']) . '?">' . icon('key') . 'Cấp lại MK</button>';
    if ((int)$a['id'] !== (int)$me['id']) echo (int)$a['trang_thai'] === 1 ? '<button class="btn btn-sm btn-icon btn-danger" name="hanh_dong" value="khoa" title="Khóa" aria-label="Khóa" data-confirm="Khóa tài khoản ' . h($a['ten_dang_nhap']) . '?">' . icon('lock') . '</button>' : '<button class="btn btn-sm btn-icon" name="hanh_dong" value="mo" title="Mở khóa" aria-label="Mở khóa">' . icon('unlock') . '</button>';
    echo '</form></div></td></tr>';
}
if (!$accounts) echo '<tr><td colspan="5" class="empty">Chưa có tài khoản.</td></tr>';
echo '</tbody></table></div></div><div>';
echo '<div class="card"><h2>Cấp tài khoản cho ' . h($tgl) . '</h2>';
if ($noAcc) {
    echo '<p class="small muted">' . count($noAcc) . ' ' . h($tgl) . ' chưa có tài khoản đang hoạt động.</p><form method="post">' . csrf_field() . '<input type="hidden" name="hanh_dong" value="cap_thon"><label class="check"><input type="checkbox" data-check-all="thon[]" checked>Chọn tất cả</label><div style="max-height:260px;overflow:auto;border:1px solid var(--line);border-radius:8px;padding:6px 10px;margin-bottom:10px">';
    foreach ($noAcc as $t) echo '<label class="check" style="margin:5px 0"><input type="checkbox" name="thon[]" value="' . (int)$t['id'] . '" checked>' . h($t['ten']) . '</label>';
    echo '</div><button class="btn btn-primary" type="submit">' . icon('key') . 'Cấp tài khoản</button></form>';
} else echo '<p class="muted mb0">Mọi ' . h($tgl) . ' đã có tài khoản.</p>';
echo '</div><div class="card"><h2>Thêm cán bộ xã</h2><form method="post">' . csrf_field() . '<input type="hidden" name="hanh_dong" value="tao_xa"><label>Họ tên<input name="ho_ten" required></label><label>Chức vụ<input name="chuc_vu"></label><label>Điện thoại<input name="dien_thoai" type="tel"></label><label>Tên đăng nhập (để trống để tự tạo)<input name="ten_dang_nhap" pattern="[a-z0-9._-]{4,60}"></label><button class="btn" type="submit">' . icon('plus') . 'Tạo tài khoản</button></form></div></div></div>';
admin_end();
