<?php
/** Gửi góp ý, kiến nghị, phản ánh (không cần đăng nhập). */
require __DIR__ . '/_layout.php';
public_gate();
$xa = current_xa();
$tgl = ten_goi_thon(true);
$thonList = DB::all('SELECT id, ten FROM ' . DB::t('thon') . ' WHERE xa_id = ? AND trang_thai = 1 ORDER BY thu_tu, ten', array($xa['id']));
$loai = array(1 => 'Góp ý', 2 => 'Kiến nghị', 3 => 'Phản ánh');
$err = array(); $ma = null;

if (is_post()) {
    csrf_check();
    xtm_start_session();
    $tok = post('ma_lan_gui');
    if (post('website') !== '') { $ma = 'OK'; }
    elseif ($tok !== '' && isset($_SESSION['gop_y_da_gui'][$tok])) { $ma = $_SESSION['gop_y_da_gui'][$tok]; }
    else {
        $l = post_int('loai'); $td = trim(preg_replace('/\s+/u', ' ', post('tieu_de'))); $nd = trim(post('noi_dung'));
        $ten = trim(post('ho_ten')); $lh = trim(post('lien_he')); $th = post_int('thon');
        if (!isset($loai[$l])) $err[] = 'Vui lòng chọn loại thư.';
        if (mb_strlen($td) < 5 || mb_strlen($td) > 160) $err[] = 'Tiêu đề cần từ 5 đến 160 ký tự.';
        if (mb_strlen($nd) < 10 || mb_strlen($nd) > 3000) $err[] = 'Nội dung cần từ 10 đến 3.000 ký tự.';
        if ($th && !DB::val('SELECT id FROM ' . DB::t('thon') . ' WHERE id = ? AND xa_id = ?', array($th, $xa['id']))) $err[] = 'Vui lòng chọn ' . $tgl . ' thuộc xã.';
        if ($lh !== '' && !filter_var($lh, FILTER_VALIDATE_EMAIL) && !preg_match('/^\+?[0-9().\s-]{8,20}$/', $lh)) $err[] = 'Thông tin liên hệ cần là số điện thoại hoặc email.';
        if (post('dong_y') !== '1') $err[] = 'Vui lòng xác nhận nội dung thư là đúng sự thật.';
        if (!$err && !rate_limit('gop-y|' . $xa['id'] . '|' . ip_hash(), 5, 3600)) $err[] = 'Thiết bị này đã gửi nhiều thư trong thời gian ngắn. Vui lòng thử lại sau.';
        if (!$err) {
            do { $ma = random_code(8); } while (DB::val('SELECT id FROM ' . DB::t('gop_y') . ' WHERE ma = ?', array($ma)));
            DB::insert('gop_y', array('xa_id' => $xa['id'], 'ma' => $ma, 'loai' => $l, 'tieu_de' => $td, 'noi_dung' => $nd, 'thon_id' => $th ?: null, 'ho_ten' => mb_substr($ten, 0, 120) ?: null, 'lien_he' => mb_substr($lh, 0, 120) ?: null, 'trang_thai' => 0, 'ip_hash' => ip_hash(), 'ngay_gui' => now()));
            if ($tok !== '') $_SESSION['gop_y_da_gui'][$tok] = $ma;
        }
    }
}
public_start('Hòm thư góp ý · ' . $xa['ten'], 'Gửi góp ý, kiến nghị, phản ánh tới UBND ' . $xa['ten'] . '.', 'gop-y');
?>
<section class="wrap narrow section">
<?php if ($ma): ?>
  <div class="panel success"><div class="eyebrow">Đã gửi thành công</div><h1>Cảm ơn anh/chị đã gửi thư</h1>
  <?php if ($ma !== 'OK'): ?><p>Mã tra cứu thư của anh/chị:</p><p class="code-big"><?= h($ma) ?></p><p>Hãy lưu lại mã này để <a href="<?= h(u('gop-y/tra-cuu?ma=' . $ma)) ?>">tra cứu kết quả xử lý</a>. UBND xã sẽ xem xét và phản hồi trong thời gian sớm nhất.</p><?php endif; ?>
  <p><a class="btn" href="<?= h(u('')) ?>">Về trang chủ</a></p></div>
<?php else: ?>
  <div class="eyebrow">Kết nối với chính quyền xã</div><h1>Hòm thư góp ý</h1>
  <p class="lead">Thư được gửi tới cán bộ tiếp nhận của UBND <?= h($xa['ten']) ?>. Anh/chị có thể gửi không cần đăng nhập và không bắt buộc để lại tên. Muốn tra cứu thư đã gửi? <a href="<?= h(u('gop-y/tra-cuu')) ?>">Tra cứu bằng mã thư</a>.</p>
  <?php if ($err) { echo '<div class="alert error" role="alert"><ul>'; foreach ($err as $e) echo '<li>' . h($e) . '</li>'; echo '</ul></div>'; } ?>
  <form method="post" class="panel form" novalidate>
    <?= csrf_field() ?><input type="hidden" name="ma_lan_gui" value="<?= h(post('ma_lan_gui', bin2hex(random_bytes(8)))) ?>">
    <div class="hp" aria-hidden="true"><label>Website<input name="website" tabindex="-1" autocomplete="off"></label></div>
    <fieldset><legend>Nội dung thư</legend>
      <div class="radio-row" role="radiogroup" aria-label="Loại thư"><?php foreach ($loai as $k => $v): ?><label class="radio"><input type="radio" name="loai" value="<?= $k ?>"<?= post_int('loai', 1) === $k ? ' checked' : '' ?>><?= h($v) ?></label><?php endforeach; ?></div>
      <label>Tiêu đề<input name="tieu_de" maxlength="160" required value="<?= h(post('tieu_de')) ?>" placeholder="Ví dụ: Đề nghị sửa đèn chiếu sáng đường liên thôn"></label>
      <label>Nội dung<textarea name="noi_dung" rows="7" maxlength="3000" required placeholder="Mô tả cụ thể sự việc, địa điểm, thời gian…"><?= h(post('noi_dung')) ?></textarea></label>
      <?php if ($thonList): ?><label>Liên quan đến <?= h($tgl) ?> (không bắt buộc)<select name="thon"><option value="">— Không chọn —</option><?php foreach ($thonList as $t) echo '<option value="' . (int)$t['id'] . '"' . (post_int('thon', get_int('thon')) === (int)$t['id'] ? ' selected' : '') . '>' . h($t['ten']) . '</option>'; ?></select></label><?php endif; ?>
    </fieldset>
    <fieldset><legend>Thông tin người gửi (không bắt buộc)</legend>
      <div class="row2"><label>Họ tên<input name="ho_ten" maxlength="120" value="<?= h(post('ho_ten')) ?>"></label><label>Số điện thoại hoặc email<input name="lien_he" maxlength="120" value="<?= h(post('lien_he')) ?>"></label></div>
      <p class="small muted">Thông tin chỉ cán bộ xã tiếp nhận thư được xem, dùng để liên hệ làm rõ khi cần.</p>
    </fieldset>
    <label class="check"><input type="checkbox" name="dong_y" value="1"<?= post('dong_y') === '1' ? ' checked' : '' ?>> Tôi xác nhận nội dung thư là đúng sự thật, không xúc phạm cá nhân, tổ chức.</label>
    <button class="btn blue" type="submit">Gửi thư đến xã</button>
  </form>
<?php endif; ?>
</section>
<?php public_end();
