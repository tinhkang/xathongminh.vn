<?php
/** Trang chi tiết một nội dung: điểm đến, sản phẩm OCOP, dự án (kèm tiến độ), cơ sở, tin. */
use XaThongMinh\NoiDung;

require __DIR__ . '/_layout.php';
public_gate();
$xa = current_xa();
$r = NoiDung::find($xa['id'], (int)Router::$params[0]);
if (!$r || ((int)$r['cong_khai'] !== 1 && !Auth::isXa())) not_found('Không tìm thấy nội dung', 'Nội dung này không tồn tại hoặc đã được ẩn.');
$types = NoiDung::types();
$T = $types[$r['loai']];
$a = NoiDung::attrs($r);
$gal = NoiDung::gallery($r['id']);
$thon = $r['thon_id'] ? DB::one('SELECT ten, slug, cong_khai FROM ' . DB::t('thon') . ' WHERE id = ? AND xa_id = ?', array($r['thon_id'], $xa['id'])) : null;
$desc = $r['tom_tat'] ?: mb_strimwidth(preg_replace('/\s+/u', ' ', (string)$r['noi_dung']), 0, 160, '…', 'UTF-8');

$GLOBALS['XTM_OG_IMAGE'] = $r['anh'];
public_start($r['tieu_de'] . ' · ' . $xa['ten'], $desc, nd_list_path($r['loai']));
?>
<section class="wrap">
  <div class="thon-hero<?= $r['anh'] ? ' has-img' : '' ?>">
    <?php if ($r['anh']): ?><img class="thon-cover" src="/<?= h($r['anh']) ?>" alt="" fetchpriority="high"><?php endif; ?>
    <div class="thon-hero-text">
      <div class="crumbs"><a href="<?= h(u('')) ?>"><?= h($xa['ten']) ?></a> › <a href="<?= h(u(nd_list_path($r['loai']))) ?>"><?= h($T['ten']) ?></a></div>
      <h1><?= h($r['tieu_de']) ?></h1>
      <?php if ($r['tom_tat']): ?><p><?= h($r['tom_tat']) ?></p><?php endif; ?>
      <?php if ((int)$r['cong_khai'] !== 1): ?><span class="tag amber">Đang ẩn — chỉ cán bộ xã thấy</span><?php endif; ?>
    </div>
  </div>
</section>
<section class="section wrap thon-layout">
  <div>
    <?php if ($r['loai'] === 'du_an'):
        $tt = NoiDung::trangThaiDuAn();
        $hist = DB::all('SELECT * FROM ' . DB::t('du_an_tien_do') . ' WHERE noi_dung_id = ? ORDER BY ngay DESC, id DESC', array($r['id']));
        $p = $hist ? $hist[0] : null; ?>
    <div class="panel"><h2>Tiến độ thực hiện</h2>
      <?php if ($p): ?>
        <div class="prog big" role="img" aria-label="Hoàn thành <?= (int)$p['tien_do'] ?>%"><i style="width:<?= (int)$p['tien_do'] ?>%"></i></div>
        <p><b><?= (int)$p['tien_do'] ?>%</b> khối lượng · <?= h($tt[$p['trang_thai']]) ?> · cập nhật <?= h(ngay($p['ngay'])) ?><?= $p['giai_ngan'] !== null ? ' · đã giải ngân ' . so($p['giai_ngan']) . ' đồng' . (!empty($a['tong_muc_dau_tu']) ? ' (' . so(round($p['giai_ngan'] / $a['tong_muc_dau_tu'] * 100, 1)) . '% tổng mức đầu tư)' : '') : '' ?></p>
        <ol class="timeline"><?php foreach ($hist as $hrow): ?><li><time><?= h(ngay($hrow['ngay'])) ?></time><b><?= (int)$hrow['tien_do'] ?>% · <?= h($tt[$hrow['trang_thai']]) ?></b><?= $hrow['ghi_chu'] ? '<p>' . nl2br(h($hrow['ghi_chu'])) . '</p>' : '' ?></li><?php endforeach; ?></ol>
      <?php else: ?><p class="muted">Chưa có cập nhật tiến độ.</p><?php endif; ?>
    </div>
    <?php endif; ?>
    <?php if ($r['noi_dung']): ?><div class="panel prose"><?= NoiDung::paragraphs($r['noi_dung']) ?></div><?php endif; ?>
    <?php if ($gal): ?>
    <div class="panel"><h2>Hình ảnh</h2><div class="gallery" data-gallery>
      <?php foreach ($gal as $g): ?><a href="/<?= h($g['tep']) ?>" data-cap="<?= h($g['chu_thich']) ?>"><img src="/<?= h($g['tep']) ?>" alt="<?= h($g['chu_thich'] ?: $r['tieu_de']) ?>" loading="lazy"></a><?php endforeach; ?>
    </div></div>
    <?php endif; ?>
  </div>
  <aside>
    <div class="panel"><h2>Thông tin</h2><dl class="facts">
      <?php foreach ($T['thuoc_tinh'] as $k => $def): if (!isset($a[$k]) || $a[$k] === '') continue;
          $val = $a[$k];
          if ($def[1] === 'url') { echo '<dt>' . h($def[0] === 'Liên kết mua hàng (https://…)' ? 'Mua hàng' : $def[0]) . '</dt><dd><a class="lnk" href="' . h($val) . '" target="_blank" rel="noopener nofollow">Mở liên kết ↗</a></dd>'; continue; }
          if ($def[1] === 'so') $val = so($val) . ($k === 'tong_muc_dau_tu' ? ' đồng' : '');
          if ($def[1] === 'ngay') $val = ngay($val);
          echo '<dt>' . h($def[0]) . '</dt><dd>' . nl2br(h($val)) . '</dd>';
      endforeach; ?>
      <?php if ($thon): ?><dt><?= h(ten_goi_thon()) ?></dt><dd><?= (int)$thon['cong_khai'] === 1 ? '<a class="lnk" href="' . h(u('thon/' . $thon['slug'])) . '">' . h($thon['ten']) . '</a>' : h($thon['ten']) ?></dd><?php endif; ?>
      <?php if ($r['dia_chi']): ?><dt>Địa chỉ</dt><dd><?= h($r['dia_chi']) ?></dd><?php endif; ?>
      <?php if ($r['dien_thoai']): ?><dt>Điện thoại</dt><dd><a class="lnk" href="tel:<?= h(tel($r['dien_thoai'])) ?>"><?= h($r['dien_thoai']) ?></a></dd><?php endif; ?>
    </dl></div>
    <?php if ($r['vi_do'] !== null && $T['ban_do']):
        $pt = array(array('loai' => $r['loai'], 'ten' => $r['tieu_de'], 'mo_ta' => '', 'lat' => (float)$r['vi_do'], 'lng' => (float)$r['kinh_do'], 'url' => null)); ?>
    <div class="panel"><h2>Vị trí</h2><div class="map-box" data-map-view data-points="<?= h(json_encode($pt, JSON_UNESCAPED_UNICODE)) ?>" data-center="<?= h(json_encode(array((float)$r['vi_do'], (float)$r['kinh_do'], 15))) ?>"></div>
      <p class="small"><a class="lnk" href="https://www.google.com/maps/dir/?api=1&amp;destination=<?= h($r['vi_do'] . ',' . $r['kinh_do']) ?>" target="_blank" rel="noopener">Chỉ đường ↗</a> · <a class="lnk" href="<?= h(u('ban-do')) ?>">Bản đồ toàn xã</a></p></div>
    <?php echo map_assets(); endif; ?>
  </aside>
</section>
<?php
$more = DB::all('SELECT * FROM ' . DB::t('noi_dung') . ' WHERE xa_id = ? AND loai = ? AND cong_khai = 1 AND id <> ? ORDER BY noi_bat DESC, RAND() LIMIT 3', array($xa['id'], $r['loai'], $r['id']));
if ($more): ?>
<section class="section tint"><div class="wrap"><div class="section-head"><div><div class="eyebrow">Xem thêm</div><h2><?= h($T['ten']) ?> khác</h2></div><a class="btn" href="<?= h(u(nd_list_path($r['loai']))) ?>">Tất cả »</a></div>
<div class="nd-grid"><?php foreach ($more as $m) echo nd_card($m); ?></div></div></section>
<?php endif;
public_end();
