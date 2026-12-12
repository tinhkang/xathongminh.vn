<?php
/** Tài khoản quản trị nền tảng. */
$me = Auth::require(array('he_thong'));
$created = null; $err = '';
if (is_post()) {
    csrf_check();
    $a = post('hanh_dong');
    if ($a === 'tao') {
        $user = mb_strtolower(trim(post('ten_dang_nhap')), 'UTF-8');
        if (!preg_match('/^[a-z0-9._-]{4,40}$/', $user)) $err = 'Tên đăng nhập 4–40 ký tự: chữ thường không dấu, số, dấu chấm, gạch.';
        elseif (DB::val('SELECT id FROM ' . DB::t('tai_khoan') . ' WHERE ten_dang_nhap = ?', array($user))) $err = 'Tên đăng nhập đã tồn tại.';
        elseif (trim(post('ho_ten')) === '') $err = 'Vui lòng nhập họ tên.';
        else {
            $pass = random_password(12);
            DB::insert('tai_khoan', array('vai_tro' => 'he_thong', 'ten_dang_nhap' => $user, 'mat_khau' => password_hash($pass, PASSWORD_DEFAULT), 'ho_ten' => trim(post('ho_ten')), 'email' => trim(post('email')) ?: null, 'trang_thai' => 1, 'phai_doi_mat_khau' => 1, 'ngay_tao' => now()));
            audit('tao_tk_he_thong', $user);
            $created = array($user, $pass);
        }
    } elseif (in_array($a, array('khoa', 'mo'), true)) {
        $id = post_int('id');
        if ($id === (int)$me['id']) $err = 'Không tự khóa tài khoản của mình.';
        else { DB::update('tai_khoan', array('trang_thai' => $a === 'mo' ? 1 : 0), "id = ? AND vai_tro = 'he_thong'", array($id)); audit($a === 'mo' ? 'mo_khoa_tk' : 'khoa_tk', '#' . $id); flash('success', 'Đã cập nhật.'); redirect('quan-tri/tai-khoan'); }
    }
}
$rows = DB::all('SELECT * FROM ' . DB::t('tai_khoan') . " WHERE vai_tro = 'he_thong' ORDER BY id");
admin_start('Tài khoản quản trị nền tảng');
if ($err) echo '<div class="alert alert-error">' . h($err) . '</div>';
if ($created) echo '<div class="alert alert-success" id="tk-moi">Đã tạo tài khoản <span class="secret">' . h($created[0]) . '</span> — mật khẩu tạm: <span class="secret">' . h($created[1]) . '</span> (chỉ hiển thị một lần).</div>';
echo '<div class="grid g2"><div class="card flush"><div class="table-wrap"><table class="tbl"><thead><tr><th>Họ tên</th><th>Đăng nhập gần nhất</th><th></th></tr></thead><tbody>';
foreach ($rows as $r) {
    echo '<tr><td><b>' . h($r['ho_ten']) . '</b><br><span class="small muted">' . h($r['ten_dang_nhap']) . '</span></td><td class="small">' . h(ngay($r['lan_dang_nhap'], true)) . '</td><td><div class="actions">';
    if ((int)$r['id'] !== (int)$me['id']) echo '<form method="post">' . csrf_field() . '<input type="hidden" name="id" value="' . (int)$r['id'] . '">' . ((int)$r['trang_thai'] === 1 ? '<button class="btn btn-sm btn-danger" name="hanh_dong" value="khoa" data-confirm="Khóa tài khoản này?">Khóa</button>' : '<button class="btn btn-sm" name="hanh_dong" value="mo">Mở khóa</button>') . '</form>';
    else echo '<span class="pill pill-blue">Bạn</span>';
    echo '</div></td></tr>';
}
echo '</tbody></table></div></div><div class="card"><h2>Thêm quản trị viên</h2><form method="post">' . csrf_field() . '<input type="hidden" name="hanh_dong" value="tao"><label>Họ tên<input name="ho_ten" required></label><label>Tên đăng nhập<input name="ten_dang_nhap" required pattern="[a-z0-9._-]{4,40}"></label><label>Email<input name="email" type="email"></label><button class="btn btn-primary" type="submit">' . icon('plus') . 'Tạo tài khoản</button></form></div></div>';
admin_end();
