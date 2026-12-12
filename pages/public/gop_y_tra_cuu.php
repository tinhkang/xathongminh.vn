<?php
/** Người dân tra cứu kết quả xử lý thư bằng mã thư. */
require __DIR__ . '/_layout.php';
public_gate();
$xa = current_xa();
$ma = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', get('ma')));
$g = null; $err = '';
if ($ma !== '') {
    if (!rate_limit('tra-cuu|' . ip_hash(), 30, 600)) $err = 'Tra cứu quá nhiều lần. Vui lòng thử lại sau ít phút.';
    else {
        $g = DB::one('SELECT * FROM ' . DB::t('gop_y') . ' WHERE ma = ? AND xa_id = ?', array($ma, $xa['id']));
        if (!$g) $err = 'Không tìm thấy thư có mã ' . $ma . '.';
    }
}
$tt = array(0 => array('Đã tiếp nhận, đang chờ xem xét', 'amber'), 1 => array('Đang xử lý', 'blue'), 2 => array('Đã xử lý', 'green'));
public_start('Tra cứu thư góp ý · ' . $xa['ten'], '', 'gop-y');
?>
<section class="wrap narrow section">
  <div class="eyebrow">Hòm thư góp ý</div><h1>Tra cứu kết quả xử lý</h1>
  <form method="get" class="panel form inline-form"><label>Mã thư<input name="ma" value="<?= h($ma) ?>" required maxlength="12" autocapitalize="characters" placeholder="Ví dụ: K7M2Q9TX"></label><button class="btn blue" type="submit">Tra cứu</button></form>
  <?php if ($err): ?><div class="alert error"><?= h($err) ?></div><?php endif; ?>
  <?php if ($g): ?>
  <div class="panel"><p class="small muted">Thư <?= h($g['ma']) ?> · gửi ngày <?= h(ngay($g['ngay_gui'], true)) ?></p><h2><?= h($g['tieu_de']) ?></h2>
    <p><span class="tag <?= $tt[(int)$g['trang_thai']][1] ?>"><?= h($tt[(int)$g['trang_thai']][0]) ?></span><?= $g['ngay_cap_nhat'] ? ' <span class="small muted">cập nhật ' . h(ngay($g['ngay_cap_nhat'], true)) . '</span>' : '' ?></p>
    <?php if ($g['phan_hoi']): ?><h3>Phản hồi của UBND xã</h3><div class="prose reply"><?= nl2br(h($g['phan_hoi'])) ?></div><?php endif; ?>
  </div>
  <?php endif; ?>
  <p><a href="<?= h(u('gop-y')) ?>">« Gửi thư mới</a></p>
</section>
<?php public_end();
