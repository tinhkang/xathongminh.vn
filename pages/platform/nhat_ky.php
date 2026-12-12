<?php
/** Nhật ký thao tác toàn nền tảng. */
Auth::require(array('he_thong'));
require XTM_ROOT . '/pages/admin/_nhat_ky_table.php';
admin_start('Nhật ký hệ thống');
nhat_ky_table(null);
admin_end();
