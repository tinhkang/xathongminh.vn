<?php
/** Trang chủ nền tảng xathongminh.vn */
$stats = array(
    'xa' => (int)DB::val('SELECT COUNT(*) FROM ' . DB::t('xa') . ' WHERE trang_thai = 1'),
    'tinh' => (int)DB::val('SELECT COUNT(DISTINCT ma_tinh) FROM ' . DB::t('xa') . ' WHERE trang_thai = 1'),
    'thon' => (int)DB::val('SELECT COUNT(*) FROM ' . DB::t('thon') . ' t JOIN ' . DB::t('xa') . ' x ON x.id = t.xa_id AND x.trang_thai = 1 WHERE t.trang_thai = 1'),
    'duyet' => (int)DB::val('SELECT COUNT(DISTINCT h.thon_id) FROM ' . DB::t('ho_so') . ' h JOIN ' . DB::t('xa') . ' x ON x.id = h.xa_id AND x.trang_thai = 1 WHERE h.trang_thai = 4'),
);
$recent = DB::all('SELECT x.*, t.ten AS tinh, (SELECT COUNT(*) FROM ' . DB::t('thon') . ' th WHERE th.xa_id = x.id AND th.trang_thai = 1) AS so_thon FROM ' . DB::t('xa') . ' x JOIN ' . DB::t('dm_tinh') . ' t ON t.ma = x.ma_tinh WHERE x.trang_thai = 1 AND x.cong_khai = 1 ORDER BY x.id DESC LIMIT 12');
$tinhList = DB::all('SELECT ma, ten FROM ' . DB::t('dm_tinh') . ' ORDER BY ten');

header('Content-Type: text/html; charset=utf-8');
echo head_tags('Xã Thông Minh — Nền tảng cơ sở dữ liệu thôn, tổ dân phố', 'Nền tảng số giúp xã, phường quản lý số liệu thôn, tổ dân phố; công khai thông tin và kết nối người dân. Mỗi xã một trang riêng.');
echo '<link rel="stylesheet" href="' . h(asset('css/app.css')) . '"></head><body class="pf">' . staging_banner();
?>
<header class="pf-top"><div class="wrap pf-top-in">
  <a class="pf-logo" href="/"><img src="<?= h(asset('img/quoc-huy.png')) ?>" alt="" width="40" height="41"><span><strong>Xã Thông Minh</strong><small>Nền tảng dữ liệu thôn, tổ dân phố</small></span></a>
  <nav class="pf-nav" aria-label="Điều hướng"><a href="#tim-xa">Tìm xã</a><a href="#tinh-nang">Tính năng</a><a href="#dang-ky">Đăng ký tham gia</a><a class="btn sm" href="/dang-nhap">Đăng nhập</a></nav>
</div></header>
<main>
<section class="pf-hero"><div class="wrap pf-hero-in">
  <div>
    <div class="eyebrow">Chuyển đổi số cấp cơ sở</div>
    <h1>Mỗi xã một trang số liệu. <span>Mỗi thôn một hồ sơ sống.</span></h1>
    <p>Xã Thông Minh giúp xã, phường thu thập số liệu thôn, tổ dân phố theo kỳ, duyệt tập trung, tổng hợp toàn xã chỉ trong vài phút và công khai thông tin minh bạch cho người dân.</p>
    <div class="pf-search" id="tim-xa">
      <label for="q" class="sr">Tìm xã, phường</label>
      <input id="q" type="search" placeholder="Nhập tên xã, phường… ví dụ: Thạch Hà" autocomplete="off">
      <select id="tinh" aria-label="Lọc theo tỉnh"><option value="">Mọi tỉnh/thành</option><?php foreach ($tinhList as $t) echo '<option value="' . h($t['ma']) . '">' . h($t['ten']) . '</option>'; ?></select>
      <div class="pf-results" id="kq" role="listbox" hidden></div>
    </div>
  </div>
  <div class="pf-stats">
    <div><b><?= so($stats['xa']) ?></b><span>xã, phường đang dùng</span></div>
    <div><b><?= so($stats['tinh']) ?></b><span>tỉnh, thành phố</span></div>
    <div><b><?= so($stats['thon']) ?></b><span>thôn, tổ dân phố</span></div>
    <div><b><?= so($stats['duyet']) ?></b><span>hồ sơ số liệu đã duyệt</span></div>
  </div>
</div></section>

<?php if ($recent): ?>
<section class="section wrap"><div class="section-head"><div><div class="eyebrow">Đang tham gia</div><h2>Xã, phường trên nền tảng</h2></div></div>
<div class="pf-xa-grid"><?php foreach ($recent as $x): ?>
  <a class="pf-xa" href="<?= h(xa_url($x)) ?>"><img src="<?= h($x['logo'] ? '/' . $x['logo'] : asset('img/quoc-huy.png')) ?>" alt="" width="40" height="41" loading="lazy"><span><strong><?= h($x['ten']) ?></strong><small><?= h($x['tinh']) ?> · <?= so($x['so_thon']) ?> <?= h(mb_strtolower($x['ten_goi_thon'], 'UTF-8')) ?></small></span></a>
<?php endforeach; ?></div></section>
<?php endif; ?>

<section class="section tint" id="tinh-nang"><div class="wrap">
  <div class="section-head"><div><div class="eyebrow">Nghiệp vụ chuẩn từ thực tiễn</div><h2>Đủ công cụ để xã vận hành cơ sở dữ liệu thôn</h2><p>Xây dựng từ nghiệp vụ CSDL thôn đã vận hành tại xã Hương Sơn (Hà Tĩnh), chuẩn hóa để mọi xã, phường dùng được ngay.</p></div></div>
  <div class="pf-features">
    <article><?= icon('form') ?><h3>Thôn nhập – xã duyệt</h3><p>Cán bộ thôn nhập số liệu theo kỳ trên điện thoại; xã duyệt hoặc yêu cầu bổ sung kèm ghi chú, lưu lịch sử từng thay đổi.</p></article>
    <article><?= icon('list') ?><h3>Bộ chỉ tiêu linh hoạt</h3><p>49 chỉ tiêu lõi về dân số, đất đai, hạ tầng, kinh tế, văn hóa – xã hội; xã tự thêm chỉ tiêu riêng, ẩn chỉ tiêu không dùng.</p></article>
    <article><?= icon('chart') ?><h3>Tổng hợp tức thì</h3><p>Bảng tổng hợp toàn xã theo kỳ, xuất Excel, in báo cáo; so sánh với kỳ trước để phát hiện số liệu bất thường.</p></article>
    <article><?= icon('excel') ?><h3>Nhập từ Excel</h3><p>Số hóa nhanh biểu mẫu giấy: tải mẫu Excel cả xã, điền một lần, tải lên hệ thống tự kiểm tra và ghi nhận.</p></article>
    <article><?= icon('globe') ?><h3>Trang công khai riêng</h3><p>Mỗi xã một địa chỉ riêng: giới thiệu địa phương, số liệu từng thôn, mã QR dán tại nhà văn hóa, danh bạ cán bộ.</p></article>
    <article><?= icon('mail') ?><h3>Hòm thư góp ý</h3><p>Người dân gửi góp ý, kiến nghị không cần đăng nhập, tra cứu tiến độ bằng mã thư; xã xử lý và phản hồi tập trung.</p></article>
  </div>
</div></section>

<section class="section wrap" id="dang-ky">
  <div class="pf-join">
    <div><div class="eyebrow">Tham gia nền tảng</div><h2>Đưa xã, phường của bạn lên Xã Thông Minh</h2><p>Gửi thông tin đầu mối, quản trị nền tảng sẽ khởi tạo trang riêng cho xã và cấp tài khoản quản trị. Xã chủ động tạo danh sách thôn, tài khoản cán bộ thôn và bắt đầu nhập số liệu ngay.</p></div>
    <a class="btn blue" href="/dang-ky">Đăng ký tham gia <?= icon('arrow-right') ?></a>
  </div>
</section>
</main>
<footer class="footer"><div class="wrap footergrid"><div><h3>Xã Thông Minh</h3><p>Nền tảng cơ sở dữ liệu thôn, tổ dân phố dành cho xã, phường trên toàn quốc.</p></div><div><h3>Liên kết</h3><a href="/dang-ky">Đăng ký tham gia</a><a href="/dang-nhap">Đăng nhập quản trị</a></div><div><h3>Vận hành</h3><p>HTX Nông nghiệp Số</p></div></div><div class="wrap footnote">Danh mục đơn vị hành chính theo sắp xếp năm 2025 (34 tỉnh, thành phố).</div></footer>
<script>
(function(){
  var q=document.getElementById('q'),t=document.getElementById('tinh'),box=document.getElementById('kq'),timer;
  function esc(s){return String(s).replace(/[&<>"]/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c];});}
  function run(){
    var v=q.value.trim();
    if(v.length<2&&!t.value){box.hidden=true;return;}
    fetch('/tim-xa?q='+encodeURIComponent(v)+'&tinh='+encodeURIComponent(t.value)).then(function(r){return r.json();}).then(function(d){
      var items=d.ket_qua||[];
      if(!items.length){box.innerHTML='<p class="pf-none">Không tìm thấy xã, phường phù hợp.</p>';box.hidden=false;return;}
      box.innerHTML=items.map(function(x){
        return x.tham_gia?'<a class="pf-r on" href="'+esc(x.url)+'"><b>'+esc(x.ten)+'</b><small>'+esc(x.tinh)+'</small><span>Xem trang »</span></a>'
          :'<a class="pf-r" href="/dang-ky?ma='+esc(x.ma)+'"><b>'+esc(x.ten)+'</b><small>'+esc(x.tinh)+'</small><span>Chưa tham gia · Đăng ký</span></a>';
      }).join('');box.hidden=false;
    }).catch(function(){});
  }
  q.addEventListener('input',function(){clearTimeout(timer);timer=setTimeout(run,220);});
  t.addEventListener('change',run);
  document.addEventListener('click',function(e){if(!e.target.closest('.pf-search'))box.hidden=true;});
})();
</script>
</body></html>
