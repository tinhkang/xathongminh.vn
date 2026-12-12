<?php
/** Trang công khai của một thôn (mở từ mã QR). */
use XaThongMinh\ChiTieu;
use XaThongMinh\TongHop;

require __DIR__ . '/_layout.php';
public_gate();
$xa = current_xa();
$tg = ten_goi_thon(); $tgl = ten_goi_thon(true);
$thon = DB::one('SELECT * FROM ' . DB::t('thon') . ' WHERE xa_id = ? AND slug = ? LIMIT 1', array($xa['id'], Router::$params[0]));
if (!$thon || ((int)$thon['cong_khai'] !== 1 && !Auth::check())) not_found($tg . ' không tồn tại', 'Không tìm thấy ' . $tgl . ' này trên trang của ' . $xa['ten'] . '.');
list($hs, $vals) = TongHop::thonCongKhai($thon['id']);
$ct = array_values(array_filter(ChiTieu::forXa($xa['id']), function ($c) { return (int)$c['cong_khai'] === 1; }));
$byMa = array(); foreach ($ct as $c) $byMa[$c['ma']] = $c;
$v = function ($ma) use ($byMa, $vals) { if (!isset($byMa[$ma], $vals[(int)$byMa[$ma]['id']])) return null; $r = $vals[(int)$byMa[$ma]['id']]; return ChiTieu::isNumeric($byMa[$ma]['kieu']) ? $r['so'] : $r['chu']; };
$groups = ChiTieu::groups();
$canBo = array();
foreach (array(array('truong_thon', 'truong_thon_sdt', 'Trưởng ' . $tgl), array('bi_thu_chi_bo', 'bi_thu_chi_bo_sdt', 'Bí thư chi bộ'), array('truong_ban_mat_tran', null, 'Trưởng ban công tác Mặt trận')) as $cb) {
    $name = $v($cb[0]);
    if ($name) $canBo[] = array($name, $cb[1] ? $v($cb[1]) : null, $cb[2]);
}
$ntm = $thon['muc_do_ntm'] !== null ? muc_do_ntm_list()[(int)$thon['muc_do_ntm']] : null;
$desc = $thon['ten'] . ', ' . $xa['ten'] . ', ' . ten_tinh($xa['ma_tinh']) . '. ' . ($v('tong_so_ho') !== null ? so($v('tong_so_ho')) . ' hộ, ' : '') . ($v('tong_nhan_khau') !== null ? so($v('tong_nhan_khau')) . ' nhân khẩu.' : '');

public_start($thon['ten'] . ' · ' . $xa['ten'], $desc, '#cac-thon');
?>
<section class="wrap thon-hero<?= $thon['anh_bia'] ? ' has-img' : '' ?>">
  <?php if ($thon['anh_bia']): ?><img class="thon-cover" src="/<?= h($thon['anh_bia']) ?>" alt="<?= h($thon['ten']) ?>"><?php endif; ?>
  <div class="thon-hero-text">
    <nav class="crumbs" aria-label="Đường dẫn"><a href="<?= h(u('')) ?>"><?= h($xa['ten']) ?></a> › <a href="<?= h(u('')) ?>#cac-thon">Các <?= h($tgl) ?></a></nav>
    <h1><?= h($thon['ten']) ?></h1>
    <p><?= h($xa['ten']) ?>, <?= h(ten_tinh($xa['ma_tinh'])) ?></p>
    <?php if ($ntm && (int)$thon['muc_do_ntm'] > 0): ?><span class="tag green"><?= h($ntm) ?></span><?php endif; ?>
  </div>
</section>

<section class="wrap">
  <div class="stats">
    <div class="stat"><strong><?= $v('tong_so_ho') !== null ? so($v('tong_so_ho')) : '—' ?></strong><div class="label">Hộ gia đình</div></div>
    <div class="stat"><strong><?= $v('tong_nhan_khau') !== null ? so($v('tong_nhan_khau')) : '—' ?></strong><div class="label">Nhân khẩu</div></div>
    <div class="stat"><strong><?= $thon['dien_tich'] !== null ? so($thon['dien_tich']) : '—' ?></strong><div class="label">Diện tích tự nhiên</div><small>ha</small></div>
    <div class="stat"><strong><?= $thon['so_to_lien_gia'] !== null ? so($thon['so_to_lien_gia']) : '—' ?></strong><div class="label">Tổ liên gia</div></div>
  </div>
</section>

<div class="wrap thon-layout">
  <div>
    <?php if ($thon['gioi_thieu'] || $thon['lich_su_sap_nhap'] || $thon['vi_tri_tiep_giap']): ?>
    <section class="panel"><h2>Đặc điểm <?= h($tgl) ?></h2>
      <?php if ($thon['gioi_thieu']): ?><div class="prose"><?= nl2br(h($thon['gioi_thieu'])) ?></div><?php endif; ?>
      <dl class="facts">
        <?php if ($thon['vi_tri_tiep_giap']): ?><dt>Vị trí tiếp giáp</dt><dd><?= nl2br(h($thon['vi_tri_tiep_giap'])) ?></dd><?php endif; ?>
        <?php if ($thon['lich_su_sap_nhap']): ?><dt>Lịch sử hình thành, sáp nhập</dt><dd><?= nl2br(h($thon['lich_su_sap_nhap'])) ?></dd><?php endif; ?>
        <?php if ($thon['nha_van_hoa']): ?><dt>Nhà văn hóa</dt><dd><?= h($thon['nha_van_hoa']) ?></dd><?php endif; ?>
      </dl>
    </section>
    <?php endif; ?>

    <section class="panel"><h2>Số liệu <?= h($tgl) ?></h2>
      <?php if (!$hs): ?><p class="muted">Chưa có số liệu được xã duyệt.</p>
      <?php else: ?><p class="muted small">Kỳ <?= h(ten_ky($hs)) ?> · đã được xã duyệt ngày <?= h(ngay($hs['ngay_duyet'])) ?></p>
        <?php foreach (ChiTieu::grouped($ct) as $g => $list):
            if ($g === 'can_bo') continue;
            $rows = array();
            foreach ($list as $c) { if (!isset($vals[(int)$c['id']])) continue; $d = ChiTieu::display($c, $vals[(int)$c['id']]['so'], $vals[(int)$c['id']]['chu']); if ($d !== '') $rows[] = array($c['ten'], $d); }
            if (!$rows) continue; ?>
          <h3 class="data-h"><?= h($groups[$g][0]) ?></h3>
          <table class="data"><tbody><?php foreach ($rows as $r): ?><tr><th><?= h($r[0]) ?></th><td><?= nl2br(h($r[1])) ?></td></tr><?php endforeach; ?></tbody></table>
        <?php endforeach; ?>
      <?php endif; ?>
    </section>
  </div>
  <aside>
    <?php if ($canBo): ?><section class="panel"><h2>Cán bộ <?= h($tgl) ?></h2>
      <?php foreach ($canBo as $c): ?><div class="person-row"><div class="hsd-av g-cq" aria-hidden="true"><?= h(initials($c[0])) ?></div><div><b><?= h($c[0]) ?></b><small><?= h($c[2]) ?></small></div><?php if ($c[1]): ?><a class="hsd-call" href="tel:<?= h(tel($c[1])) ?>" aria-label="Gọi <?= h($c[0]) ?>">☎<span><?= h($c[1]) ?></span></a><?php endif; ?></div><?php endforeach; ?>
    </section><?php endif; ?>
    <?php if ($thon['vi_do'] !== null && $thon['kinh_do'] !== null): ?><section class="panel"><h2>Vị trí</h2><p class="small muted">Nhà văn hóa <?= h($tgl) ?></p><a class="btn" target="_blank" rel="noopener" href="https://www.openstreetmap.org/?mlat=<?= h($thon['vi_do']) ?>&amp;mlon=<?= h($thon['kinh_do']) ?>#map=17/<?= h($thon['vi_do']) ?>/<?= h($thon['kinh_do']) ?>">Xem trên bản đồ »</a></section><?php endif; ?>
    <section class="panel"><h2>Góp ý cho xã</h2><p class="small">Có ý kiến về đời sống tại <?= h($thon['ten']) ?>? Gửi góp ý, kiến nghị tới UBND xã.</p><a class="btn blue" href="<?= h(u('gop-y?thon=' . $thon['id'])) ?>">Gửi góp ý »</a></section>
  </aside>
</div>
<?php public_end();
