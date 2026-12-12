<?php
/** Đổi mật khẩu của chính mình. */
$u = Auth::require();
$err = '';
if (is_post()) {
    csrf_check();
    $old = (string)post('mat_khau_cu');
    $new = (string)post('mat_khau_moi');
    if (!password_verify($old, $u['mat_khau'])) $err = 'Mật khẩu hiện tại không đúng.';
    elseif ($p = password_problem($new)) $err = $p;
    elseif ($new !== post('mat_khau_moi2')) $err = 'Hai lần nhập mật khẩu mới không khớp.';
    elseif ($new === $old) $err = 'Mật khẩu mới phải khác mật khẩu cũ.';
    else {
        DB::update('tai_khoan', array('mat_khau' => password_hash($new, PASSWORD_DEFAULT), 'phai_doi_mat_khau' => 0), 'id = ?', array($u['id']));
        audit('doi_mat_khau', $u['ten_dang_nhap']);
        flash('success', 'Đã đổi mật khẩu.');
        redirect('quan-tri');
    }
}
admin_start('Đổi mật khẩu');
echo '<div class="card" style="max-width:520px">';
if ((int)$u['phai_doi_mat_khau'] === 1) echo '<div class="alert alert-info">Đây là lần đầu đăng nhập bằng mật khẩu được cấp. Vui lòng đặt mật khẩu riêng để bảo vệ dữ liệu.</div>';
if ($err) echo '<div class="alert alert-error">' . h($err) . '</div>';
echo '<form method="post">' . csrf_field();
echo '<input type="hidden" name="username" autocomplete="username" value="' . h($u['ten_dang_nhap']) . '">';
echo '<label>Mật khẩu hiện tại<input type="password" name="mat_khau_cu" required autocomplete="current-password"></label>';
echo '<label>Mật khẩu mới<span class="hint">Ít nhất 8 ký tự, có cả chữ và số.</span><input type="password" name="mat_khau_moi" required minlength="8" autocomplete="new-password"></label>';
echo '<label>Nhập lại mật khẩu mới<input type="password" name="mat_khau_moi2" required minlength="8" autocomplete="new-password"></label>';
echo '<div class="form-actions"><button class="btn btn-primary" type="submit">' . icon('key') . 'Đổi mật khẩu</button></div></form></div>';
admin_end();
