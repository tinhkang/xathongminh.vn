<?php
/** Tải tệp đính kèm (kiểm tra quyền; tệp lưu ngoài vùng truy cập web). */
$u = Auth::require();
$xa = current_xa();
$f = DB::one('SELECT d.*, h.thon_id FROM ' . DB::t('dinh_kem') . ' d JOIN ' . DB::t('ho_so') . ' h ON h.id = d.ho_so_id WHERE d.id = ? AND d.xa_id = ?', array((int)Router::$params[0], $xa['id']));
if (!$f || !Auth::canThon($f['thon_id'])) not_found();
$path = XTM_ROOT . '/storage/tep/' . $f['tep'];
if (!is_file($path)) not_found('Không tìm thấy tệp', 'Tệp đã bị xóa khỏi máy chủ.');
$inline = in_array($f['mime'], array('application/pdf', 'image/jpeg', 'image/png', 'image/webp'), true);
header('Content-Type: ' . $f['mime']);
header('Content-Length: ' . filesize($path));
header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . '; filename="' . preg_replace('/[^A-Za-z0-9._-]/', '_', $f['ten_goc']) . '"; filename*=UTF-8\'\'' . rawurlencode($f['ten_goc']));
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; sandbox");
readfile($path);
exit;
