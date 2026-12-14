<?php
/** Bản đồ toàn xã: thôn, điểm đến, OCOP, dự án, cơ sở (Leaflet + nguồn ô bản đồ theo cấu hình). */
use XaThongMinh\NoiDung;

require __DIR__ . '/_layout.php';
public_gate();
$xa = current_xa();
$pts = NoiDung::mapPoints($xa['id']);
$center = xa_map_center($xa);
public_start('Bản đồ ' . $xa['ten'], 'Bản đồ các ' . ten_goi_thon(true) . ', điểm đến, sản phẩm OCOP, dự án và cơ sở phục vụ người dân của ' . $xa['ten'] . '.', 'ban-do');
?>
<section class="section wrap">
  <div class="section-head"><div><div class="crumbs muted"><a href="<?= h(u('')) ?>"><?= h($xa['ten']) ?></a> › Bản đồ</div><h1 class="page-title">Bản đồ <?= h($xa['ten']) ?></h1><p>Bấm vào từng điểm để xem thông tin. Dùng nút lớp bản đồ ở góc phải để bật/tắt từng nhóm.</p></div><span class="tag blue"><?= so(count($pts)) ?> điểm</span></div>
  <div class="map-box xl" data-map-view data-legend data-points="<?= h(json_encode($pts, JSON_UNESCAPED_UNICODE)) ?>" data-center="<?= h(json_encode($center)) ?>" role="region" aria-label="Bản đồ"></div>
  <?php if (!$pts): ?><p class="empty-note">Xã đang cập nhật vị trí các điểm trên bản đồ.</p><?php endif; ?>
  <?php if ($pts):
      $labels = array('thon' => 'Các ' . ten_goi_thon(true));
      foreach (NoiDung::types() as $k => $t) $labels[$k] = $t['ten'];
      $by = array(); foreach ($pts as $p) $by[$p['loai']][] = $p; ?>
  <div class="map-list"><?php foreach ($labels as $k => $lab): if (empty($by[$k])) continue; ?>
    <div><h2 class="h3"><span class="dot d-<?= h($k) ?>"></span><?= h($lab) ?> <span class="muted"><?= count($by[$k]) ?></span></h2><ul><?php foreach ($by[$k] as $p): ?><li><a class="lnk" href="<?= h($p['url']) ?>"><?= h($p['ten']) ?></a></li><?php endforeach; ?></ul></div>
  <?php endforeach; ?></div>
  <?php endif; ?>
</section>
<?php
echo map_assets();
public_end();
