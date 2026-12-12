<?php
/** Trang chủ công khai của xã. */
use XaThongMinh\ChiTieu;
use XaThongMinh\TongHop;

require __DIR__ . '/_layout.php';
public_gate();
$xa = current_xa();
$tg = ten_goi_thon(); $tgl = ten_goi_thon(true);
$short = ten_ngan($xa['ten']);

$kyCK = TongHop::kyCongKhai($xa['id']);
$m = $kyCK ? TongHop::matrix($xa['id'], $kyCK['id'], true, true) : null;
$ids = TongHop::idsByMa($xa['id']);
$tot = function ($ma) use ($m, $ids) { return ($m && isset($ids[$ma], $m['tong'][$ids[$ma]])) ? $m['tong'][$ids[$ma]] : null; };
$thonList = DB::all('SELECT * FROM ' . DB::t('thon') . ' WHERE xa_id = ? AND trang_thai = 1 AND cong_khai = 1 ORDER BY thu_tu, ten', array($xa['id']));
$soDuyet = $m ? count(array_filter($m['ho_so'], function ($h) { return (int)$h['trang_thai'] === 4; })) : 0;
$dienTich = $xa['dien_tich'] !== null ? (float)$xa['dien_tich'] : (float)DB::val('SELECT SUM(dien_tich) FROM ' . DB::t('thon') . ' WHERE xa_id = ? AND trang_thai = 1', array($xa['id']));

// Danh bạ
$people = DB::all('SELECT * FROM ' . DB::t('can_bo') . ' WHERE xa_id = ? AND cong_khai = 1 ORDER BY thu_tu, id', array($xa['id']));
$leaders = array_values(array_filter($people, function ($p) { return (int)$p['lanh_dao'] === 1; }));
$lienHe = DB::all('SELECT l.*, c.ho_ten, c.chuc_vu, c.don_vi, c.dien_thoai, c.khoi FROM ' . DB::t('lien_he') . ' l JOIN ' . DB::t('can_bo') . ' c ON c.id = l.can_bo_id AND c.cong_khai = 1 WHERE l.xa_id = ? AND l.kich_hoat = 1 AND c.dien_thoai IS NOT NULL AND c.dien_thoai <> \'\' ORDER BY l.thu_tu, l.id', array($xa['id']));
$khoi = khoi_list();

$intro = trim((string)$xa['gioi_thieu']);
$introShort = $intro !== '' ? mb_strimwidth(preg_replace('/\s+/u', ' ', $intro), 0, 330, '…', 'UTF-8') : $xa['ten'] . ' thuộc ' . ten_tinh($xa['ma_tinh']) . '. Trang thông tin giới thiệu địa phương, số liệu các ' . $tgl . ' và kết nối người dân với chính quyền xã.';

public_start($xa['ten'] . ' · Thông tin địa phương', mb_strimwidth($introShort, 0, 160, '…', 'UTF-8'), '');
?>
<section class="wrap hero">
  <div>
    <div class="eyebrow">Đất và người <?= h($xa['ten']) ?></div>
    <h1><?= $xa['khau_hieu'] ? h($xa['khau_hieu']) : 'Thông tin địa phương, <span>gần hơn với người dân</span>' ?></h1>
    <p><?= h($introShort) ?></p>
    <div class="actions"><a class="btn blue" href="#cac-thon">Tra cứu <?= h($tgl) ?> »</a><a class="btn" href="<?= h(u('gop-y')) ?>">Gửi góp ý »</a></div>
  </div>
  <figure class="hero-fig<?= $xa['anh_bia'] ? '' : ' no-img' ?>">
    <?php if ($xa['anh_bia']): ?><img src="/<?= h($xa['anh_bia']) ?>" alt="Toàn cảnh <?= h($xa['ten']) ?>" fetchpriority="high"><?php else: ?><div class="hero-pattern" aria-hidden="true"><img src="<?= h(xa_logo($xa)) ?>" alt=""></div><?php endif; ?>
    <figcaption><strong><?= h($xa['ten']) ?></strong><?= h(ten_tinh($xa['ma_tinh'])) ?></figcaption>
  </figure>
</section>

<section class="wrap">
  <div class="stats">
    <div class="stat"><strong><?= so(count($thonList)) ?></strong><div class="label"><?= h($tg) ?></div><small>đang quản lý</small></div>
    <div class="stat"><strong><?= $tot('tong_so_ho') !== null ? so($tot('tong_so_ho')) : '—' ?></strong><div class="label">Hộ gia đình</div><small><?= $kyCK ? 'kỳ ' . h(ten_ky($kyCK)) : 'chưa có số liệu duyệt' ?></small></div>
    <div class="stat"><strong><?= $tot('tong_nhan_khau') !== null ? so($tot('tong_nhan_khau')) : '—' ?></strong><div class="label">Nhân khẩu</div><small><?= $kyCK ? 'tổng hợp ' . $soDuyet . '/' . count($m['thon']) . ' ' . h($tgl) : '' ?></small></div>
    <div class="stat"><strong><?= $dienTich > 0 ? so(round($dienTich, 2)) : '—' ?></strong><div class="label">Diện tích tự nhiên</div><small>ha</small></div>
  </div>
</section>

<?php if (mb_strlen($intro) > 330): ?>
<section class="section wrap"><div class="section-head"><div><div class="eyebrow">Giới thiệu</div><h2>Về <?= h($xa['ten']) ?></h2></div></div><div class="prose"><?= nl2br(h($intro)) ?></div></section>
<?php endif; ?>

<section class="section tint" id="cac-thon"><div class="wrap">
  <div class="section-head"><div><div class="eyebrow">Địa bàn dân cư</div><h2>Các <?= h($tgl) ?> của <?= h($short) ?></h2><p>Mỗi <?= h($tgl) ?> có trang thông tin riêng: đặc điểm, số liệu đã được xã duyệt và liên hệ cán bộ <?= h($tgl) ?>.</p></div><span class="tag blue"><?= so(count($thonList)) ?> <?= h($tgl) ?></span></div>
  <?php if (count($thonList) > 6): ?><div class="searchrow single"><input type="search" id="tim-thon" placeholder="Tìm <?= h($tgl) ?>…" aria-label="Tìm <?= h($tgl) ?>"></div><?php endif; ?>
  <div class="village-grid" id="ds-thon">
  <?php foreach ($thonList as $t):
      $vals = $m && isset($m['values'][(int)$t['id']]) ? $m['values'][(int)$t['id']] : array();
      $ho = isset($ids['tong_so_ho'], $vals[$ids['tong_so_ho']]) ? $vals[$ids['tong_so_ho']]['so'] : null;
      $nk = isset($ids['tong_nhan_khau'], $vals[$ids['tong_nhan_khau']]) ? $vals[$ids['tong_nhan_khau']]['so'] : null;
  ?>
    <a class="village-card" href="<?= h(u('thon/' . $t['slug'])) ?>" data-name="<?= h(plain($t['ten'])) ?>">
      <div class="vc-pic"><?php if ($t['anh_bia']): ?><img src="/<?= h($t['anh_bia']) ?>" alt="" loading="lazy"><?php else: ?><span><?= h(initials(preg_replace('/^(thôn|tổ dân phố|tổ|xóm|bản|ấp)\s+/iu', '', $t['ten']))) ?></span><?php endif; ?></div>
      <div class="vc-body"><h3><?= h($t['ten']) ?></h3>
        <p><?= $ho !== null ? so($ho) . ' hộ' : '' ?><?= $ho !== null && $nk !== null ? ' · ' : '' ?><?= $nk !== null ? so($nk) . ' nhân khẩu' : '' ?><?= $ho === null && $nk === null ? ($t['dien_tich'] !== null ? so($t['dien_tich']) . ' ha' : 'Xem thông tin') : '' ?></p>
        <?php if ($t['muc_do_ntm'] !== null && (int)$t['muc_do_ntm'] > 0): ?><span class="tag green"><?= h(muc_do_ntm_list()[(int)$t['muc_do_ntm']]) ?></span><?php endif; ?>
      </div>
    </a>
  <?php endforeach; ?>
  </div>
  <p class="empty-note" id="thon-empty" hidden>Không tìm thấy <?= h($tgl) ?> phù hợp.</p>
  <?php if (!$thonList): ?><p class="empty-note">Xã đang cập nhật danh sách <?= h($tgl) ?>.</p><?php endif; ?>
</div></section>

<section class="section wrap" id="so-lieu">
  <div class="section-head"><div><div class="eyebrow">Số liệu công khai</div><h2>Bức tranh toàn xã</h2><p><?= $kyCK ? 'Tổng hợp từ ' . $soDuyet . '/' . count($m['thon']) . ' ' . h($tgl) . ' đã được xã duyệt, kỳ ' . h(ten_ky($kyCK)) . '.' : 'Số liệu sẽ hiển thị khi có ' . h($tgl) . ' được xã duyệt.' ?></p></div></div>
  <?php if ($m):
      $groups = ChiTieu::groups();
      foreach (ChiTieu::grouped($m['chi_tieu']) as $g => $list):
          $nums = array_values(array_filter($list, function ($c) use ($m) { return ChiTieu::isNumeric($c['kieu']) && $c['tong_hop'] !== 'khong' && isset($m['tong'][(int)$c['id']]); }));
          if (!$nums) continue; ?>
    <div class="metric-group"><h3><?= h($groups[$g][0]) ?></h3><div class="metric-grid">
      <?php foreach ($nums as $c): ?><div class="metric"><b><?= so(round($m['tong'][(int)$c['id']], 2)) ?><?= $c['don_vi'] ? ' <small>' . h($c['don_vi']) . '</small>' : '' ?></b><span><?= h($c['ten']) ?><?= $c['tong_hop'] === 'tb' ? ' (bình quân)' : '' ?></span></div><?php endforeach; ?>
    </div></div>
  <?php endforeach; endif; ?>
</section>

<?php if ($people): ?>
<section class="section directory" id="danh-ba"><div class="wrap">
  <div class="section-head"><div><div class="eyebrow">Chính quyền gần người dân</div><h2>Cần hỗ trợ? Tìm đúng người phụ trách</h2><p>Gọi trực tiếp lãnh đạo xã, cán bộ theo lĩnh vực, hoặc tra cứu toàn bộ danh bạ.</p></div><span class="tag blue"><?= so(count($people)) ?> cán bộ</span></div>
  <?php if ($leaders): ?>
  <h3 class="hsd-title">Lãnh đạo xã</h3>
  <div class="hsd-leaders"><?php foreach ($leaders as $p): $tl = tel($p['dien_thoai']); ?>
    <article class="hsd-card"><div class="hsd-av g-<?= h($p['khoi']) ?>" aria-hidden="true"><?= h(initials($p['ho_ten'])) ?></div><div class="hsd-info"><span class="hsd-name"><?= h($p['ho_ten']) ?></span><span class="hsd-role"><?= h($p['chuc_vu']) ?></span></div><?php if ($tl): ?><a class="hsd-call" href="tel:<?= h($tl) ?>" aria-label="Gọi <?= h($p['ho_ten']) ?>">☎<span><?= h($p['dien_thoai']) ?></span></a><?php endif; ?></article>
  <?php endforeach; ?></div>
  <?php endif; ?>
  <?php if ($lienHe): ?>
  <h3 class="hsd-title">Liên hệ theo lĩnh vực</h3>
  <div class="hsd-needs"><?php foreach ($lienHe as $l): ?>
    <a class="hsd-need g-<?= h($l['khoi']) ?>" href="tel:<?= h(tel($l['dien_thoai'])) ?>"><span class="hsd-need-label"><?= h($l['nhan']) ?></span><span class="hsd-need-who"><?= h($l['don_vi'] ?: $l['chuc_vu']) ?> · <?= h($l['ho_ten']) ?></span><span class="hsd-need-call">☎ <?= h($l['dien_thoai']) ?></span></a>
  <?php endforeach; ?>
    <a class="hsd-need g-dang" href="<?= h(u('gop-y')) ?>"><span class="hsd-need-label">Góp ý, kiến nghị</span><span class="hsd-need-who">Hòm thư góp ý của xã</span><span class="hsd-need-call">Gửi góp ý »</span></a>
  </div>
  <?php endif; ?>
  <details class="hsd-all" id="danh-ba-day-du"><summary>Xem đầy đủ danh bạ <?= so(count($people)) ?> cán bộ</summary>
    <div class="hsd-tools"><input id="hsd-q" type="search" placeholder="Tìm tên, chức vụ, đơn vị hoặc lĩnh vực…" aria-label="Tìm cán bộ">
      <div class="hsd-chips" role="group" aria-label="Lọc theo khối"><button type="button" class="on" data-g="all" aria-pressed="true">Tất cả <b><?= count($people) ?></b></button>
      <?php foreach ($khoi as $k => $name): $n = count(array_filter($people, function ($p) use ($k) { return $p['khoi'] === $k; })); if (!$n) continue; ?><button type="button" class="g-<?= $k ?>" data-g="<?= $k ?>" aria-pressed="false"><?= h($name) ?> <b><?= $n ?></b></button><?php endforeach; ?></div></div>
    <ul class="hsd-list"><?php foreach ($people as $p): $tl = tel($p['dien_thoai']); $unit = ten_ngan_don_vi($p['don_vi'], $xa); ?>
      <li data-g="<?= h($p['khoi']) ?>" data-s="<?= h($p['ho_ten'] . ' ' . $p['chuc_vu'] . ' ' . $p['don_vi'] . ' ' . $p['linh_vuc']) ?>"><div class="hsd-av sm g-<?= h($p['khoi']) ?>" aria-hidden="true"><?= h(initials($p['ho_ten'])) ?></div><div class="hsd-info"><span class="hsd-name"><?= h($p['ho_ten']) ?></span><span class="hsd-role"><?= h($p['chuc_vu']) ?><?= $unit !== '' && mb_stripos($p['chuc_vu'], $unit) === false ? ' · ' . h($unit) : '' ?></span></div><?php if ($tl): ?><a class="hsd-call" href="tel:<?= h($tl) ?>" aria-label="Gọi <?= h($p['ho_ten']) ?>">☎<span><?= h($p['dien_thoai']) ?></span></a><?php endif; ?></li>
    <?php endforeach; ?></ul>
    <p class="hsd-empty" id="hsd-empty" hidden>Không tìm thấy cán bộ phù hợp.</p>
  </details>
</div></section>
<?php endif; ?>

<section class="wrap"><div class="mailbox-cta"><div><div class="eyebrow">Kết nối với chính quyền xã</div><h2>Hòm thư góp ý</h2><p>Gửi góp ý, kiến nghị, phản ánh về đời sống địa phương. Không cần đăng nhập; theo dõi kết quả xử lý bằng mã thư.</p></div><a class="btn blue" href="<?= h(u('gop-y')) ?>">Gửi góp ý »</a></div></section>
<?php
public_end();

function ten_ngan_don_vi($dv, array $xa)
{
    $dv = trim(explode(';', (string)$dv)[0]);
    return trim(preg_replace('/\s+(xã|phường|đặc khu)\s+' . preg_quote(ten_ngan($xa['ten']), '/') . '$/u', '', $dv));
}
