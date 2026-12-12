<?php
/** Đăng xuất (chỉ nhận POST có mã CSRF để tránh bị đăng xuất qua liên kết lạ). */
if (is_post()) {
    csrf_check();
    if (Auth::check()) audit('dang_xuat', Auth::user()['ten_dang_nhap']);
    Auth::logout();
    xtm_start_session();
    flash('success', 'Đã đăng xuất.');
}
redirect('dang-nhap');
