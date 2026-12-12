<?php
/** Danh sách thôn/tổ dân phố của xã: thêm (một hoặc nhiều), sắp xếp, ngừng sử dụng. */
use XaThongMinh\Xa;

require __DIR__ . '/_common.php';
$u = Auth::require(array('xa', 'he_thong'));
$xa = current_xa();
$tg = ten_goi_thon(); $tgl = ten_goi_thon(true);
$ky = chon_ky($xa);

if (is_post()) {
    csrf_check();
    $a = post('hanh_dong');
    if ($a === 'them') {
        $names = array_filter(array_map('trim', preg_split('/\r?\n/', (string)post('ten'))));
        $ok = 0; $errs = array();
        foreach ($names as $n) {
            try { Xa::addThon($xa['id'], $n); $ok++; } catch (InvalidArgumentException $e) { $errs[] = $e->getMessage(); }
        }
        if ($ok) { audit('tao_thon', $ok . ' ' . $tgl); flash('success', 'Đã thêm ' . $ok . ' ' . $tgl . '.'); }
        foreach (array_slice($errs, 0, 5) as $e) flash('error', $e);
        if (!$names) flash('error', 'Vui lòng nhập tên ' . $tgl . '.');
    } elseif ($a === 'thu_tu') {
        foreach ((array)post('thu_tu', array()) as $id => $v) DB::update('thon', array('thu_tu' => (int)$v), 'id = ? AND xa_id = ?', array((int)$id, $xa['id']));
        flash('success', 'Đã lưu thứ tự hiển thị.');
    } elseif ($a === 'an' || $a === 'khoi_phuc') {
        $t = thon_by_id($xa, post_int('id'));
        if ($t) {
            DB::update('thon', array('trang_thai' => $a === 'an' ? 0 : 1, 'ngay_cap_nhat' => now()), 'id = ?', array($t['id']));
            if ($a === 'an') DB::update('tai_khoan', array('trang_thai' => 0), "thon_id = ? AND vai_tro = 'thon'", array($t['id']));
            audit($a === 'an' ? 'an_thon' : 'khoi_phuc_thon', $t['ten']);
            flash('success', $a === 'an' ? 'Đã ngừng sử dụng ' . $t['ten'] . ' (dữ liệu cũ vẫn được giữ, tài khoản thôn bị khóa).' : 'Đã khôi phục ' . $t['ten'] . '.');
        }
    }
    redirect('quan-tri/thon?ky=' . $ky['id']);
}

$rows = DB::all('SELECT t.*, h.trang_thai tt, h.ngay_cap_nhat cap_nhat,
    (SELECT COUNT(*) FROM ' . DB::t('tai_khoan') . " tk WHERE tk.thon_id = t.id AND tk.vai_tro = 'thon' AND tk.trang_thai = 1) so_tk
    FROM " . DB::t('thon') . ' t LEFT JOIN ' . DB::t('ho_so') . ' h ON h.thon_id = t.id AND h.ky_id = ? WHERE t.xa_id = ? ORDER BY t.trang_thai DESC, t.thu_tu, t.ten', array($ky['id'], $xa['id']));
$active = array_filter($rows, function ($r) { return (int)$r['trang_thai'] === 1; });
$inactive = array_filter($rows, function ($r) { return (int)$r['trang_thai'] !== 1; });

admin_start('Danh sách ' . $tgl, 'quan-tri/thon', ky_select($xa, $ky) . '<a class="btn" href="' . h(u('quan-tri/nhap-excel')) . '">' . icon('excel') . 'Nhập từ Excel</a>');
?>
<div class="grid" style="grid-template-columns:minmax(0,1fr) 320px;align-items:start">
<div>
<form method="post"><?= csrf_field() ?><input type="hidden" name="hanh_dong" value="thu_tu">
<div class="card flush">
  <div class="card-head"><h2><?= so(count($active)) ?> <?= h($tgl) ?> đang quản lý</h2><input type="search" data-filter="#bang-thon" placeholder="Lọc nhanh…" style="width:200px;margin:0"></div>
  <div class="table-wrap"><table class="tbl stack" id="bang-thon">
    <thead><tr><th style="width:70px">Thứ tự</th><th><?= h($tg) ?></th><th>Kỳ <?= h(ten_ky($ky)) ?></th><th class="num">Tài khoản</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($active as $t): ?>
      <tr>
        <td data-l="Thứ tự"><input type="number" name="thu_tu[<?= (int)$t['id'] ?>]" value="<?= (int)$t['thu_tu'] ?>" style="width:70px;margin:0;min-height:32px;padding:4px 6px" aria-label="Thứ tự <?= h($t['ten']) ?>"></td>
        <td data-l="<?= h($tg) ?>"><b><?= h($t['ten']) ?></b><br><span class="small muted">/thon/<?= h($t['slug']) ?></span></td>
        <td data-l="Trạng thái"><?= badge_ho_so($t['tt'] === null ? 0 : $t['tt']) ?></td>
        <td class="num" data-l="Tài khoản"><?= (int)$t['so_tk'] ? so($t['so_tk']) : '<a href="' . h(u('quan-tri/tai-khoan')) . '">Cấp</a>' ?></td>
        <td><div class="actions">
          <a class="btn btn-sm btn-primary" href="<?= h(u('quan-tri/ho-so?thon=' . $t['id'] . '&ky=' . $ky['id'])) ?>"><?= icon('form') ?>Số liệu</a>
          <a class="btn btn-sm btn-icon" href="<?= h(u('quan-tri/thon/sua?id=' . $t['id'])) ?>" title="Sửa thông tin" aria-label="Sửa thông tin <?= h($t['ten']) ?>"><?= icon('edit') ?></a>
          <a class="btn btn-sm btn-icon" href="<?= h(u('thon/' . $t['slug'])) ?>" target="_blank" rel="noopener" title="Trang công khai" aria-label="Trang công khai <?= h($t['ten']) ?>"><?= icon('globe') ?></a>
        </div></td>
      </tr>
    <?php endforeach; if (!$active) echo '<tr><td colspan="5" class="empty">Chưa có ' . h($tgl) . ' nào. Thêm ở khung bên phải hoặc nhập từ Excel.</td></tr>'; ?>
    </tbody>
  </table></div>
  <?php if ($active): ?><div style="padding:12px 18px"><button class="btn btn-sm" type="submit">Lưu thứ tự</button> <span class="small muted">Số nhỏ hiển thị trước.</span></div><?php endif; ?>
</div>
</form>
<?php if ($inactive): ?>
<details class="card"><summary><b>Đã ngừng sử dụng (<?= count($inactive) ?>)</b> <span class="small muted">— ví dụ sau sáp nhập; dữ liệu cũ vẫn được giữ</span></summary>
  <table class="tbl mt"><tbody><?php foreach ($inactive as $t): ?>
    <tr><td><?= h($t['ten']) ?></td><td class="right"><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$t['id'] ?>"><button class="btn btn-sm" name="hanh_dong" value="khoi_phuc">Khôi phục</button></form></td></tr>
  <?php endforeach; ?></tbody></table>
</details>
<?php endif; ?>
</div>
<div class="card">
  <h2>Thêm <?= h($tgl) ?></h2>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="hanh_dong" value="them">
    <label>Tên <?= h($tgl) ?><span class="hint">Mỗi dòng một tên — dán được cả danh sách.</span><textarea name="ten" rows="8" placeholder="<?= h($tg) ?> Hồng Phú&#10;<?= h($tg) ?> Nam Phố&#10;<?= h($tg) ?> Trung Hà"></textarea></label>
    <button class="btn btn-primary" type="submit"><?= icon('plus') ?>Thêm vào danh sách</button>
  </form>
  <hr style="border:0;border-top:1px solid var(--line);margin:18px 0">
  <p class="small muted mb0">Muốn ngừng sử dụng một <?= h($tgl) ?> (ví dụ sau sáp nhập): mở <b>Sửa thông tin</b> → “Ngừng sử dụng”.</p>
</div>
</div>
<?php admin_end();
