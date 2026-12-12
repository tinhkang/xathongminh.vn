<?php
/** In mã QR dẫn tới trang công khai của từng thôn (dán tại nhà văn hóa, bảng tin). */
require __DIR__ . '/_common.php';
Auth::require(array('xa', 'he_thong'));
$xa = current_xa();
$tg = ten_goi_thon(); $tgl = ten_goi_thon(true);
$list = DB::all('SELECT * FROM ' . DB::t('thon') . ' WHERE xa_id = ? AND trang_thai = 1 AND cong_khai = 1 ORDER BY thu_tu, ten', array($xa['id']));
$co = get('co', 'vua');
admin_start('Mã QR ' . $tgl, null, '<a class="btn' . ($co === 'vua' ? ' btn-primary' : '') . '" href="?co=vua">6 mã/trang A4</a><a class="btn' . ($co === 'lon' ? ' btn-primary' : '') . '" href="?co=lon">1 mã/trang A4</a><button class="btn" type="button" onclick="window.print()">' . icon('printer') . 'In</button>');
echo '<p class="muted no-print">Mỗi mã dẫn tới trang công khai của ' . h($tgl) . ' (thông tin chung, số liệu đã duyệt, cán bộ ' . h($tgl) . '). Người dân dùng camera điện thoại hoặc Zalo để quét.</p>';
if (!$list) echo '<div class="card empty">Chưa có ' . h($tgl) . ' nào đang công khai.</div>';
echo '<div class="qr-grid qr-' . h($co) . '">';
foreach ($list as $t) {
    $url = xa_url($xa, 'thon/' . $t['slug']);
    echo '<div class="qr-card"><div class="qr-head"><img src="' . h($xa['logo'] ? '/' . $xa['logo'] : asset('img/quoc-huy.png')) . '" alt=""><div><b>' . h($xa['ten']) . '</b><small>' . h(ten_tinh($xa['ma_tinh'])) . '</small></div></div><div class="qr" data-url="' . h($url) . '" role="img" aria-label="Mã QR ' . h($t['ten']) . '"></div><h3>' . h($t['ten']) . '</h3><p>Quét mã để xem thông tin, số liệu và liên hệ cán bộ ' . h($tgl) . '</p><small class="qr-url">' . h(preg_replace('#^https?://#', '', $url)) . '</small></div>';
}
echo '</div>';
?>
<style>
.qr-grid{display:grid;gap:14px}.qr-vua{grid-template-columns:repeat(3,1fr)}.qr-lon{grid-template-columns:1fr;max-width:560px}
.qr-card{background:#fff;border:2px solid #ae242c;border-radius:14px;padding:16px;text-align:center;break-inside:avoid}
.qr-head{display:flex;gap:8px;align-items:center;justify-content:center;margin-bottom:8px}.qr-head img{width:32px;height:33px;object-fit:contain}.qr-head b{display:block;color:#ae242c;font-size:13px;text-transform:uppercase}.qr-head small{color:#62717a;font-size:11px}
.qr{display:flex;justify-content:center;margin:6px auto}.qr svg{width:100%;max-width:200px;height:auto}.qr-lon .qr svg{max-width:380px}
.qr-card h3{font-size:20px;margin:6px 0 2px;color:#24313a}.qr-lon .qr-card h3{font-size:30px}.qr-card p{font-size:12px;color:#62717a;margin:0 0 4px}.qr-url{font-size:10px;color:#98a1a8;word-break:break-all}
@media (max-width:860px){.qr-vua{grid-template-columns:1fr 1fr}}
@media print{.qr-vua{grid-template-columns:repeat(2,1fr);gap:8mm}.qr-lon .qr-card{page-break-after:always;border-width:3px;padding:20mm 10mm;margin:0}.qr-vua .qr-card:nth-child(6n){page-break-after:always}}
</style>
<script src="<?= h(asset('js/qrcode.js')) ?>"></script>
<script>
document.querySelectorAll('.qr[data-url]').forEach(function (el) {
  var q = qrcode(0, 'M'); q.addData(el.getAttribute('data-url')); q.make();
  el.innerHTML = q.createSvgTag({ cellSize: 6, margin: 2, scalable: true });
});
</script>
<?php admin_end();
