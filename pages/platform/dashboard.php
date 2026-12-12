<?php
/** Tổng quan quản trị nền tảng. */
Auth::require(array('he_thong'));
$s = array(
    'xa' => (int)DB::val('SELECT COUNT(*) FROM ' . DB::t('xa')),
    'xa_on' => (int)DB::val('SELECT COUNT(*) FROM ' . DB::t('xa') . ' WHERE trang_thai = 1'),
    'thon' => (int)DB::val('SELECT COUNT(*) FROM ' . DB::t('thon') . ' WHERE trang_thai = 1'),
    'tk' => (int)DB::val('SELECT COUNT(*) FROM ' . DB::t('tai_khoan') . ' WHERE trang_thai = 1'),
    'dk' => (int)DB::val('SELECT COUNT(*) FROM ' . DB::t('dang_ky') . ' WHERE trang_thai = 0'),
    'duyet' => (int)DB::val('SELECT COUNT(*) FROM ' . DB::t('ho_so') . ' WHERE trang_thai = 4'),
    'gop_y' => (int)DB::val('SELECT COUNT(*) FROM ' . DB::t('gop_y')),
);
$xaList = DB::all('SELECT x.*, t.ten AS tinh,
    (SELECT COUNT(*) FROM ' . DB::t('thon') . ' th WHERE th.xa_id = x.id AND th.trang_thai = 1) so_thon,
    (SELECT COUNT(*) FROM ' . DB::t('ho_so') . ' h WHERE h.xa_id = x.id AND h.trang_thai = 4) so_duyet,
    (SELECT MAX(l.thoi_gian) FROM ' . DB::t('lich_su') . ' l WHERE l.xa_id = x.id) hoat_dong
    FROM ' . DB::t('xa') . ' x JOIN ' . DB::t('dm_tinh') . ' t ON t.ma = x.ma_tinh ORDER BY hoat_dong DESC, x.id DESC LIMIT 10');

admin_start('Tổng quan nền tảng', null, '<a class="btn btn-primary" href="' . h(u('quan-tri/xa?tao=1')) . '">' . icon('plus') . 'Thêm xã/phường</a>');
?>
<div class="grid g4 mb">
  <div class="stat red"><b><?= so($s['xa_on']) ?></b><span>xã/phường đang hoạt động (tổng <?= so($s['xa']) ?>)</span></div>
  <div class="stat"><b><?= so($s['thon']) ?></b><span>thôn, tổ dân phố</span></div>
  <div class="stat green"><b><?= so($s['duyet']) ?></b><span>hồ sơ số liệu đã duyệt</span></div>
  <div class="stat amber"><b><?= so($s['dk']) ?></b><span>đăng ký chờ xử lý</span></div>
</div>
<div class="card flush">
  <div class="card-head"><h2>Xã/phường hoạt động gần đây</h2><a href="<?= h(u('quan-tri/xa')) ?>">Xem tất cả</a></div>
  <div class="table-wrap"><table class="tbl stack">
    <thead><tr><th>Xã/phường</th><th>Tỉnh/thành</th><th class="num">Thôn/TDP</th><th class="num">Hồ sơ đã duyệt</th><th>Hoạt động gần nhất</th><th></th></tr></thead><tbody>
    <?php foreach ($xaList as $x): ?>
      <tr><td data-l="Xã/phường"><b><?= h($x['ten']) ?></b><?= (int)$x['trang_thai'] === 1 ? '' : ' <span class="pill pill-muted">Tạm dừng</span>' ?></td><td data-l="Tỉnh"><?= h($x['tinh']) ?></td><td class="num" data-l="Thôn/TDP"><?= so($x['so_thon']) ?></td><td class="num" data-l="Đã duyệt"><?= so($x['so_duyet']) ?></td><td data-l="Hoạt động"><?= h(ngay($x['hoat_dong'], true)) ?: '<span class="muted">Chưa có</span>' ?></td>
      <td><div class="actions"><a class="btn btn-sm" href="<?= h(xa_url($x)) ?>" target="_blank" rel="noopener"><?= icon('globe') ?>Mở trang</a></div></td></tr>
    <?php endforeach; if (!$xaList) echo '<tr><td colspan="6" class="empty">Chưa có xã nào. Bấm “Thêm xã/phường” để bắt đầu.</td></tr>'; ?>
  </tbody></table></div>
</div>
<?php admin_end();
