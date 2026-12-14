<?php
/** Trang danh mục: nét riêng, OCOP, dự án, cơ sở, tin đời sống. */
use XaThongMinh\NoiDung;

require __DIR__ . '/_layout.php';
public_gate();
$xa = current_xa();
$map = array('net-rieng' => 'diem_den', 'ocop' => 'ocop', 'du-an' => 'du_an', 'co-so' => 'co_so', 'tin-tuc' => 'tin');
$slug = Router::$params[0];
$loai = $map[$slug];
$T = NoiDung::types()[$loai];
$rows = NoiDung::listPublic($xa['id'], $loai);
$loc = trim((string)get('loai'));
$cats = array();
foreach ($rows as $r) { $a = NoiDung::attrs($r); $c = isset($a['phan_loai']) ? $a['phan_loai'] : (isset($a['so_sao']) ? $a['so_sao'] : ''); if ($c !== '') $cats[$c] = isset($cats[$c]) ? $cats[$c] + 1 : 1; }
if ($loc !== '') $rows = array_values(array_filter($rows, function ($r) use ($loc) { $a = NoiDung::attrs($r); return (isset($a['phan_loai']) && $a['phan_loai'] === $loc) || (isset($a['so_sao']) && $a['so_sao'] === $loc); }));
$intro = array(
    'diem_den' => 'Những di tích, danh thắng, làng nghề, lễ hội và món ngon làm nên bản sắc ' . $xa['ten'] . '.',
    'ocop' => 'Sản phẩm OCOP và đặc sản địa phương — mua tận gốc, ủng hộ người sản xuất.',
    'du_an' => 'Công trình, dự án trên địa bàn và tiến độ thực hiện, được xã cập nhật định kỳ.',
    'co_so' => 'Trường học, trạm y tế, chợ, nhà văn hóa và các cơ sở phục vụ người dân.',
    'tin' => 'Tin hoạt động, gương người tốt việc tốt và thông báo của xã.',
);
public_start($T['ten'] . ' · ' . $xa['ten'], $intro[$loai], $slug);
?>
<section class="section wrap">
  <div class="section-head"><div><div class="crumbs muted"><a href="<?= h(u('')) ?>"><?= h($xa['ten']) ?></a> › <?= h($T['ten']) ?></div><h1 class="page-title"><?= h($T['ten']) ?></h1><p><?= h($intro[$loai]) ?></p></div><?php if ($T['ban_do']): ?><a class="btn" href="<?= h(u('ban-do')) ?>">Xem trên bản đồ »</a><?php endif; ?></div>
  <?php if (count($cats) > 1): ?><div class="chips" role="navigation" aria-label="Lọc"><a href="<?= h(u($slug)) ?>"<?= $loc === '' ? ' class="on" aria-current="page"' : '' ?>>Tất cả</a><?php foreach ($cats as $c => $n): ?><a href="<?= h(u($slug) . '?loai=' . rawurlencode($c)) ?>"<?= $loc === $c ? ' class="on" aria-current="page"' : '' ?>><?= h($c) ?> <b><?= $n ?></b></a><?php endforeach; ?></div><?php endif; ?>
  <?php if ($rows): ?><div class="nd-grid"><?php foreach ($rows as $r) echo nd_card($r); ?></div>
  <?php else: ?><p class="empty-note">Xã đang cập nhật nội dung mục này.</p><?php endif; ?>
</section>
<?php
public_end();
