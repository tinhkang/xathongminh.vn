<?php
/** Đăng nhập (dùng chung cho trang xã và trang nền tảng). */
if (Auth::check()) redirect('quan-tri');
$xa = current_xa();
$err = '';
if (is_post()) {
    csrf_check();
    list($ok, $res) = Auth::attempt(post('ten_dang_nhap'), (string)post('mat_khau'));
    if ($ok) {
        $to = isset($_SESSION['sau_dang_nhap']) ? $_SESSION['sau_dang_nhap'] : '';
        unset($_SESSION['sau_dang_nhap']);
        if ($to === '' || !starts_with($to, base_path() . '/quan-tri') || strpos($to, '//') !== false) $to = u('quan-tri');
        redirect($to);
    }
    $err = $res;
}
header('Content-Type: text/html; charset=utf-8');
echo head_tags('Đăng nhập · ' . ($xa ? $xa['ten'] : 'Xã Thông Minh'), '', false);
echo '<link rel="stylesheet" href="' . h(asset('css/admin.css')) . '"></head><body class="auth-page">' . staging_banner() . '<main class="auth-box">';
echo '<div class="auth-brand"><img src="' . h($xa && $xa['logo'] ? '/' . ltrim($xa['logo'], '/') : asset('img/quoc-huy.png')) . '" alt="" width="52" height="53"><div><strong>' . h($xa ? $xa['ten'] : 'Xã Thông Minh') . '</strong><small>' . h($xa ? 'Cơ sở dữ liệu ' . ten_goi_thon(true) . ' · ' . ten_tinh($xa['ma_tinh']) : 'Quản trị nền tảng') . '</small></div></div>';
echo '<h1 style="font-size:20px">Đăng nhập</h1>';
if ($err) echo '<div class="alert alert-error" role="alert">' . h($err) . '</div>';
echo flashes();
echo '<form method="post" autocomplete="on">' . csrf_field();
echo '<label>Tên đăng nhập<input name="ten_dang_nhap" required autocomplete="username" autocapitalize="none" spellcheck="false" value="' . h(post('ten_dang_nhap')) . '" autofocus></label>';
echo '<label>Mật khẩu<input type="password" name="mat_khau" required autocomplete="current-password"></label>';
echo '<button class="btn btn-primary" type="submit">Đăng nhập</button></form>';
echo '<p class="muted small" style="margin:16px 0 0">Quên mật khẩu? ' . ($xa ? 'Liên hệ cán bộ quản trị của xã để được cấp lại.' : 'Liên hệ quản trị nền tảng.') . '</p>';
echo '<p class="small" style="margin:8px 0 0"><a href="' . h(u('')) . '">← Về trang chủ</a></p>';
echo '</main></body></html>';
