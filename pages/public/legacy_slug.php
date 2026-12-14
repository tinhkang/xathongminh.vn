<?php
/** Giữ mã QR cũ dạng /thon-{ten} (hệ thống Hương Sơn) hoạt động: tìm thôn tương ứng rồi chuyển hướng 301. */
$xa = current_xa();
$old = 'thon-' . Router::$params[0];
$slug = null;
foreach (DB::all('SELECT slug, ten FROM ' . DB::t('thon') . ' WHERE xa_id = ? AND trang_thai = 1', array($xa['id'])) as $t) {
    if ($t['slug'] === Router::$params[0] || slugify($t['ten']) === $old) { $slug = $t['slug']; break; }
}
if (!$slug) not_found();
header('Location: ' . u('thon/' . $slug), true, 301);
exit;
