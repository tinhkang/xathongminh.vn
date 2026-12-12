<?php
/** Duyệt đăng ký tham gia. */
Auth::require(array('he_thong'));
if (is_post()) {
    csrf_check();
    $id = post_int('id');
    if (post('hanh_dong') === 'tu_choi') {
        DB::update('dang_ky', array('trang_thai' => 2, 'ngay_xu_ly' => now()), 'id = ? AND trang_thai = 0', array($id));
        audit('tu_choi_dang_ky', '#' . $id);
        flash('success', 'Đã đánh dấu từ chối đăng ký.');
    }
    redirect('quan-tri/dang-ky');
}
$tt = get_int('tt', 0);
$rows = DB::all('SELECT k.*, d.ten ten_xa, t.ten tinh, x.slug FROM ' . DB::t('dang_ky') . ' k JOIN ' . DB::t('dm_xa') . ' d ON d.ma = k.ma_dvhc JOIN ' . DB::t('dm_tinh') . ' t ON t.ma = d.ma_tinh LEFT JOIN ' . DB::t('xa') . ' x ON x.ma_dvhc = k.ma_dvhc WHERE k.trang_thai = ? ORDER BY k.id DESC LIMIT 300', array($tt));
admin_start('Đăng ký tham gia');
echo '<div class="tabs">';
foreach (array(0 => 'Chờ xử lý', 1 => 'Đã khởi tạo', 2 => 'Từ chối') as $k => $v) echo '<a href="?tt=' . $k . '"' . ($tt === $k ? ' class="on"' : '') . '>' . h($v) . '</a>';
echo '</div><div class="card flush"><div class="table-wrap"><table class="tbl stack"><thead><tr><th>Xã/phường</th><th>Người đầu mối</th><th>Liên hệ</th><th>Ghi chú</th><th>Ngày gửi</th><th></th></tr></thead><tbody>';
foreach ($rows as $r) {
    echo '<tr><td data-l="Xã"><b>' . h($r['ten_xa']) . '</b><br><span class="small muted">' . h($r['tinh']) . '</span></td><td data-l="Đầu mối">' . h($r['ho_ten']) . '<br><span class="small muted">' . h($r['chuc_vu']) . '</span></td>';
    echo '<td data-l="Liên hệ"><a href="tel:' . h(tel($r['dien_thoai'])) . '">' . h($r['dien_thoai']) . '</a>' . ($r['email'] ? '<br><span class="small">' . h($r['email']) . '</span>' : '') . '</td><td data-l="Ghi chú" class="small">' . nl2br(h($r['ghi_chu'])) . '</td><td data-l="Ngày">' . h(ngay($r['ngay_tao'], true)) . '</td><td><div class="actions">';
    if ($tt === 0) {
        if ($r['slug']) echo '<span class="pill pill-green">Xã đã có trang</span>';
        else echo '<a class="btn btn-sm btn-primary" href="' . h(u('quan-tri/xa?tao=1&dang_ky=' . $r['id'])) . '">Khởi tạo</a>';
        echo '<form method="post">' . csrf_field() . '<input type="hidden" name="id" value="' . (int)$r['id'] . '"><button class="btn btn-sm btn-danger" name="hanh_dong" value="tu_choi" data-confirm="Từ chối đăng ký này?">Từ chối</button></form>';
    }
    echo '</div></td></tr>';
}
if (!$rows) echo '<tr><td colspan="6" class="empty">Không có đăng ký nào.</td></tr>';
echo '</tbody></table></div></div>';
admin_end();
