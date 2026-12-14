<?php
/** Album ảnh của xã. */
require __DIR__ . '/_layout.php';
public_gate();
$xa = current_xa();
$rows = DB::all('SELECT * FROM ' . DB::t('anh') . ' WHERE xa_id = ? AND noi_dung_id IS NULL ORDER BY thu_tu, id DESC', array($xa['id']));
public_start('Album ảnh · ' . $xa['ten'], 'Hình ảnh cảnh quan, con người và hoạt động của ' . $xa['ten'] . '.', 'album');
?>
<section class="section wrap">
  <div class="section-head"><div><div class="crumbs muted"><a href="<?= h(u('')) ?>"><?= h($xa['ten']) ?></a> › Album ảnh</div><h1 class="page-title">Album ảnh</h1><p>Cảnh quan, con người và hoạt động của <?= h($xa['ten']) ?>.</p></div><span class="tag blue"><?= so(count($rows)) ?> ảnh</span></div>
  <?php if ($rows): ?><div class="gallery big" data-gallery><?php foreach ($rows as $g): ?><a href="/<?= h($g['tep']) ?>" data-cap="<?= h($g['chu_thich']) ?>"><img src="/<?= h($g['tep']) ?>" alt="<?= h($g['chu_thich'] ?: 'Ảnh ' . $xa['ten']) ?>" loading="lazy"><?= $g['chu_thich'] ? '<span>' . h($g['chu_thich']) . '</span>' : '' ?></a><?php endforeach; ?></div>
  <?php else: ?><p class="empty-note">Album đang được cập nhật.</p><?php endif; ?>
</section>
<?php
public_end();
