<?php
/** Đăng ký tham gia nền tảng (trang công khai). */
$err = array();
$ok = false;
$ma = preg_replace('/\D/', '', get('ma', post('ma_dvhc')));
$chon = $ma ? DB::one('SELECT d.*, t.ten AS tinh, x.id AS da_co FROM ' . DB::t('dm_xa') . ' d JOIN ' . DB::t('dm_tinh') . ' t ON t.ma = d.ma_tinh LEFT JOIN ' . DB::t('xa') . ' x ON x.ma_dvhc = d.ma WHERE d.ma = ?', array($ma)) : null;

if (is_post()) {
    csrf_check();
    if (post('website') !== '') { $ok = true; } // bẫy máy gửi tự động
    else {
        if (!$chon) $err[] = 'Vui lòng chọn xã/phường trong danh sách.';
        elseif ($chon['da_co']) $err[] = $chon['ten'] . ' đã có trang trên nền tảng.';
        $hoTen = trim(post('ho_ten')); $dt = trim(post('dien_thoai')); $email = trim(post('email'));
        if (mb_strlen($hoTen) < 3) $err[] = 'Vui lòng nhập họ tên người đầu mối.';
        if (!preg_match('/^[0-9+().\s-]{8,20}$/', $dt)) $err[] = 'Số điện thoại không hợp lệ.';
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $err[] = 'Email không hợp lệ.';
        if (!$err && !rate_limit('dang-ky|' . ip_hash(), 5, 3600)) $err[] = 'Đã gửi nhiều đăng ký trong thời gian ngắn. Vui lòng thử lại sau.';
        if (!$err) {
            DB::insert('dang_ky', array(
                'ma_dvhc' => $chon['ma'], 'ho_ten' => mb_substr($hoTen, 0, 150), 'chuc_vu' => mb_substr(trim(post('chuc_vu')), 0, 150),
                'dien_thoai' => $dt, 'email' => $email ?: null, 'ghi_chu' => mb_substr(trim(post('ghi_chu')), 0, 2000),
                'trang_thai' => 0, 'ip_hash' => ip_hash(), 'ngay_tao' => now(),
            ));
            $ok = true;
        }
    }
}
$tinhList = DB::all('SELECT ma, ten FROM ' . DB::t('dm_tinh') . ' ORDER BY ten');
header('Content-Type: text/html; charset=utf-8');
echo head_tags('Đăng ký tham gia · Xã Thông Minh', 'Đăng ký đưa xã, phường lên nền tảng Xã Thông Minh.');
echo '<link rel="stylesheet" href="' . h(asset('css/app.css')) . '"></head><body class="pf">' . staging_banner();
?>
<header class="pf-top"><div class="wrap pf-top-in"><a class="pf-logo" href="/"><img src="<?= h(asset('img/quoc-huy.png')) ?>" alt="" width="40" height="41"><span><strong>Xã Thông Minh</strong><small>Nền tảng dữ liệu thôn, tổ dân phố</small></span></a><nav class="pf-nav"><a href="/">Trang chủ</a></nav></div></header>
<main class="wrap narrow section">
<?php if ($ok): ?>
  <div class="panel success"><h1>Đã nhận đăng ký</h1><p>Cảm ơn anh/chị. Quản trị nền tảng sẽ liên hệ qua số điện thoại đã cung cấp để xác nhận và khởi tạo trang cho xã.</p><p><a class="btn" href="/">Về trang chủ</a></p></div>
<?php else: ?>
  <div class="eyebrow">Tham gia nền tảng</div><h1>Đăng ký trang cho xã, phường</h1>
  <p class="lead">Điền thông tin người đầu mối của xã. Sau khi xác minh, xã được cấp địa chỉ riêng dạng <b>tenxa.<?= h(BASE_DOMAIN) ?></b> và tài khoản quản trị.</p>
  <?php if ($err) { echo '<div class="alert error"><ul>'; foreach ($err as $e) echo '<li>' . h($e) . '</li>'; echo '</ul></div>'; } ?>
  <form method="post" class="panel form">
    <?= csrf_field() ?>
    <div class="hp" aria-hidden="true"><label>Website<input name="website" tabindex="-1" autocomplete="off"></label></div>
    <fieldset><legend>Xã, phường đăng ký</legend>
      <?php if ($chon && !$chon['da_co']): ?>
        <p class="chosen"><b><?= h($chon['ten']) ?></b>, <?= h($chon['tinh']) ?> <a href="/dang-ky">Chọn lại</a></p>
        <input type="hidden" name="ma_dvhc" value="<?= h($chon['ma']) ?>">
      <?php else: ?>
        <?php if ($chon && $chon['da_co']) echo '<p class="alert info">' . h($chon['ten']) . ' đã có trang trên nền tảng.</p>'; ?>
        <div class="row2">
          <label>Tỉnh/thành phố<select id="dk-tinh"><option value="">— Chọn tỉnh —</option><?php foreach ($tinhList as $t) echo '<option value="' . h($t['ma']) . '">' . h($t['ten']) . '</option>'; ?></select></label>
          <label>Xã/phường<select name="ma_dvhc" id="dk-xa" required disabled><option value="">— Chọn tỉnh trước —</option></select></label>
        </div>
      <?php endif; ?>
    </fieldset>
    <fieldset><legend>Người đầu mối</legend>
      <div class="row2">
        <label>Họ tên<input name="ho_ten" required maxlength="150" value="<?= h(post('ho_ten')) ?>"></label>
        <label>Chức vụ<input name="chuc_vu" maxlength="150" value="<?= h(post('chuc_vu')) ?>" placeholder="Ví dụ: Công chức Văn hóa – Xã hội"></label>
        <label>Số điện thoại<input name="dien_thoai" type="tel" required value="<?= h(post('dien_thoai')) ?>"></label>
        <label>Email (không bắt buộc)<input name="email" type="email" value="<?= h(post('email')) ?>"></label>
      </div>
      <label>Ghi chú<textarea name="ghi_chu" rows="3" maxlength="2000" placeholder="Số thôn/tổ dân phố, nhu cầu, thời gian mong muốn triển khai…"><?= h(post('ghi_chu')) ?></textarea></label>
    </fieldset>
    <button class="btn blue" type="submit">Gửi đăng ký</button>
  </form>
<?php endif; ?>
</main>
<script>
(function(){var t=document.getElementById('dk-tinh'),x=document.getElementById('dk-xa');if(!t)return;
t.addEventListener('change',function(){x.disabled=true;x.innerHTML='<option value="">Đang tải…</option>';if(!t.value){x.innerHTML='<option value="">— Chọn tỉnh trước —</option>';return;}
fetch('/tim-xa?tinh='+t.value).then(function(r){return r.json();}).then(function(d){
var items=(d.ket_qua||[]).slice();
x.innerHTML='<option value="">— Chọn xã/phường —</option>'+items.map(function(i){return '<option value="'+i.ma+'"'+(i.tham_gia?' disabled':'')+'>'+i.ten.replace(/</g,'&lt;')+(i.tham_gia?' (đã tham gia)':'')+'</option>';}).join('');x.disabled=false;});});})();
</script>
</body></html>
