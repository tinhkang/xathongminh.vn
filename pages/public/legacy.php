<?php
/** Giữ mã QR cũ dạng /CongKhai/{id} (hệ thống trước) hoạt động: tìm thôn theo mã cũ rồi chuyển hướng. */
$xa = current_xa();
$id = (string)Router::$params[0];
$slug = DB::val('SELECT slug FROM ' . DB::t('thon') . ' WHERE xa_id = ? AND ma_cu = ? LIMIT 1', array($xa['id'], $id));
if (!$slug) not_found();
header('Location: ' . u('thon/' . $slug), true, 301);
exit;
