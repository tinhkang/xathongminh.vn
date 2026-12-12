<?php
/** Nhật ký thao tác của xã. */
Auth::require(array('xa', 'he_thong'));
require __DIR__ . '/_nhat_ky_table.php';
admin_start('Nhật ký thao tác');
echo '<p class="muted">Ghi lại đăng nhập, nhập/duyệt số liệu, cấp tài khoản, xuất dữ liệu… của mọi cán bộ trong xã.</p>';
nhat_ky_table((int)current_xa()['id']);
admin_end();
