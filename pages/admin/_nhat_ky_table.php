<?php
/** Bảng nhật ký thao tác dùng chung (xã / nền tảng). */
function nhat_ky_label($a)
{
    $m = array(
        'dang_nhap' => 'Đăng nhập', 'dang_xuat' => 'Đăng xuất', 'doi_mat_khau' => 'Đổi mật khẩu', 'tao_xa' => 'Khởi tạo xã', 'sua_xa' => 'Sửa cấu hình xã',
        'cap_tai_khoan_xa' => 'Cấp tài khoản xã', 'tao_thon' => 'Thêm thôn', 'sua_thon' => 'Sửa thông tin thôn', 'an_thon' => 'Ngừng sử dụng thôn', 'khoi_phuc_thon' => 'Khôi phục thôn',
        'luu_so_lieu' => 'Lưu số liệu', 'gui' => 'Gửi duyệt', 'duyet' => 'Duyệt số liệu', 'tra_lai' => 'Yêu cầu bổ sung', 'mo_lai' => 'Mở lại hồ sơ',
        'tao_ky' => 'Tạo kỳ', 'khoa_ky' => 'Khóa kỳ', 'mo_ky' => 'Mở kỳ', 'tao_chi_tieu' => 'Thêm chỉ tiêu', 'sua_chi_tieu' => 'Sửa chỉ tiêu', 'an_chi_tieu' => 'Ẩn/hiện chỉ tiêu',
        'nhap_excel' => 'Nhập Excel', 'xuat_excel' => 'Xuất Excel', 'tao_tk' => 'Tạo tài khoản', 'cap_lai_mk' => 'Cấp lại mật khẩu', 'khoa_tk' => 'Khóa tài khoản', 'mo_khoa_tk' => 'Mở khóa tài khoản',
        'can_bo' => 'Cập nhật danh bạ', 'lien_he' => 'Cập nhật liên hệ lĩnh vực', 'xu_ly_gop_y' => 'Xử lý góp ý', 'cai_dat' => 'Cập nhật trang xã', 'sao_luu' => 'Tải bản sao lưu',
        'dinh_kem' => 'Tải tệp đính kèm', 'xoa_dinh_kem' => 'Xóa tệp đính kèm', 'nang_cap_csdl' => 'Nâng cấp CSDL', 'tu_choi_dang_ky' => 'Từ chối đăng ký', 'tao_tk_he_thong' => 'Tạo quản trị viên',
    );
    return isset($m[$a]) ? $m[$a] : $a;
}

function nhat_ky_table($xaId)
{
    $per = 50;
    $page = max(1, get_int('trang', 1));
    $where = $xaId === null ? '1=1' : 'n.xa_id = ' . (int)$xaId;
    $total = (int)DB::val('SELECT COUNT(*) FROM ' . DB::t('nhat_ky') . ' n WHERE ' . $where);
    $rows = DB::all('SELECT n.*, t.ho_ten, t.ten_dang_nhap, x.ten ten_xa FROM ' . DB::t('nhat_ky') . ' n LEFT JOIN ' . DB::t('tai_khoan') . ' t ON t.id = n.tai_khoan_id LEFT JOIN ' . DB::t('xa') . ' x ON x.id = n.xa_id WHERE ' . $where . ' ORDER BY n.id DESC LIMIT ' . $per . ' OFFSET ' . (($page - 1) * $per));
    echo '<div class="card flush"><div class="table-wrap"><table class="tbl stack"><thead><tr><th>Thời gian</th><th>Người thực hiện</th>' . ($xaId === null ? '<th>Xã</th>' : '') . '<th>Thao tác</th><th>Đối tượng</th></tr></thead><tbody>';
    foreach ($rows as $r) {
        echo '<tr><td data-l="Thời gian" class="nowrap">' . h(ngay($r['thoi_gian'], true)) . '</td><td data-l="Người">' . h($r['ho_ten'] ?: '—') . '<br><span class="small muted">' . h($r['ten_dang_nhap']) . '</span></td>';
        if ($xaId === null) echo '<td data-l="Xã">' . h($r['ten_xa'] ?: 'Nền tảng') . '</td>';
        echo '<td data-l="Thao tác">' . h(nhat_ky_label($r['hanh_dong'])) . '</td><td data-l="Đối tượng" class="small">' . h($r['doi_tuong']) . '</td></tr>';
    }
    if (!$rows) echo '<tr><td colspan="5" class="empty">Chưa có thao tác nào.</td></tr>';
    echo '</tbody></table></div></div>' . pager($total, $per, $page);
}
