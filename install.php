<?php
/**
 * Cài đặt lần đầu & nâng cấp cấu trúc CSDL.
 * - Lần đầu: tạo bảng, nạp danh mục hành chính, bộ chỉ tiêu lõi và tài khoản quản trị nền tảng.
 * - Về sau: chỉ quản trị nền tảng (đã đăng nhập) mới chạy được nâng cấp; chạy lại nhiều lần vẫn an toàn.
 */
require __DIR__ . '/includes/bootstrap.php';
class Router { public static $route = 'install'; }

$err = '';
$done = array();
$installed = false;
try {
    $installed = DB::tableExists('tai_khoan') && (int)DB::val('SELECT COUNT(*) FROM ' . DB::t('tai_khoan') . " WHERE vai_tro = 'he_thong'") > 0;
} catch (Exception $e) {
    $err = 'Không kết nối được CSDL: ' . $e->getMessage();
}

if (!$err && is_post()) {
    csrf_check();
    if ($installed) {
        if (!Auth::isSystem()) { $err = 'Chỉ quản trị nền tảng đã đăng nhập mới chạy được nâng cấp.'; }
        else { try { $done = xtm_migrate(); audit('nang_cap_csdl', 'install.php', implode('; ', $done)); } catch (Exception $e) { $err = 'Lỗi nâng cấp: ' . $e->getMessage(); } }
    } else {
        $user = mb_strtolower(trim(post('ten_dang_nhap')), 'UTF-8');
        $pass = (string)post('mat_khau');
        $name = trim(post('ho_ten'));
        if (!preg_match('/^[a-z0-9._-]{4,40}$/', $user)) $err = 'Tên đăng nhập 4–40 ký tự, chỉ gồm chữ thường không dấu, số, dấu chấm, gạch.';
        elseif ($p = password_problem($pass)) $err = $p;
        elseif ($pass !== post('mat_khau2')) $err = 'Hai lần nhập mật khẩu không khớp.';
        elseif ($name === '') $err = 'Vui lòng nhập họ tên.';
        else {
            try {
                $done = xtm_migrate();
                DB::insert('tai_khoan', array(
                    'vai_tro' => 'he_thong', 'ten_dang_nhap' => $user, 'mat_khau' => password_hash($pass, PASSWORD_DEFAULT),
                    'ho_ten' => $name, 'trang_thai' => 1, 'phai_doi_mat_khau' => 0, 'ngay_tao' => now(),
                ));
                $done[] = 'Tạo tài khoản quản trị nền tảng: ' . $user;
                $installed = true;
            } catch (Exception $e) { $err = 'Lỗi cài đặt: ' . $e->getMessage(); }
        }
    }
}

header('Content-Type: text/html; charset=utf-8');
echo head_tags('Cài đặt Xã Thông Minh', '', false) . '<link rel="stylesheet" href="' . h(asset('css/admin.css')) . '"></head><body class="auth-page"><main class="auth-box wide">';
echo '<div class="auth-brand"><img src="' . h(asset('img/quoc-huy.png')) . '" alt="" width="52" height="53"><div><strong>Xã Thông Minh</strong><small>Cài đặt và nâng cấp hệ thống · v' . h(XTM_VERSION) . '</small></div></div>';
if ($err) echo '<div class="alert alert-error">' . h($err) . '</div>';
if ($done) { echo '<div class="alert alert-success"><b>Hoàn tất.</b><ul>'; foreach ($done as $d) echo '<li>' . h($d) . '</li>'; echo '</ul></div>'; }

if ($installed) {
    echo '<p>Hệ thống đã được cài đặt. Phiên bản cấu trúc CSDL: <b>' . (int)setting('schema_version', 0) . '</b>.</p>';
    if (Auth::isSystem()) {
        echo '<form method="post">' . csrf_field() . '<button class="btn btn-primary" type="submit">' . icon('database') . 'Kiểm tra & nâng cấp cấu trúc CSDL</button></form>';
    } else {
        echo '<p class="muted">Để chạy nâng cấp CSDL sau khi cập nhật mã nguồn, hãy <a href="/dang-nhap">đăng nhập quản trị nền tảng</a> rồi mở lại trang này.</p>';
    }
    echo '<p><a class="btn" href="/">Về trang chủ</a> <a class="btn" href="/quan-tri">Vào trang quản trị</a></p>';
    echo '<p class="muted small">Sau khi cài đặt xong, có thể xóa tệp install.php khỏi máy chủ; khi cần nâng cấp CSDL thì tải lên lại.</p>';
} else {
    echo '<p>Tạo tài khoản <b>quản trị nền tảng</b> đầu tiên. Hệ thống sẽ tự tạo các bảng, nạp danh mục 34 tỉnh/thành và 3.321 xã/phường cùng bộ chỉ tiêu lõi.</p>';
    echo '<form method="post" class="form-grid">' . csrf_field();
    echo '<label>Họ tên<input name="ho_ten" required value="' . h(post('ho_ten')) . '"></label>';
    echo '<label>Tên đăng nhập<input name="ten_dang_nhap" required pattern="[a-z0-9._-]{4,40}" autocomplete="username" value="' . h(post('ten_dang_nhap', 'quantri')) . '"></label>';
    echo '<label>Mật khẩu<input type="password" name="mat_khau" required minlength="8" autocomplete="new-password"></label>';
    echo '<label>Nhập lại mật khẩu<input type="password" name="mat_khau2" required minlength="8" autocomplete="new-password"></label>';
    echo '<button class="btn btn-primary" type="submit">Cài đặt hệ thống</button></form>';
}
echo '</main></body></html>';
