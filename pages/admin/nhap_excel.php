<?php
/**
 * Nhập từ Excel:
 *  A) Danh sách thôn (tên, diện tích, số tổ liên gia, nhà văn hóa).
 *  B) Số liệu theo kỳ cho cả xã: tải mẫu (điền sẵn số liệu hiện có) → điền → tải lên → xem trước → xác nhận ghi.
 */
use XaThongMinh\ChiTieu;
use XaThongMinh\HoSo;
use XaThongMinh\Xa;
use XaThongMinh\Xlsx;
use XaThongMinh\Upload;

require __DIR__ . '/_common.php';
$u = Auth::require(array('xa', 'he_thong'));
$xa = current_xa();
$ky = chon_ky($xa);
$tg = ten_goi_thon(); $tgl = ten_goi_thon(true);
$groups = ChiTieu::groups();
$tmpDir = XTM_ROOT . '/storage/tep/tmp';

/* ---------- Tải mẫu ---------- */
if (get('mau') === 'thon') {
    $rows = array(array('STT', 'Tên ' . $tgl . ' (bắt buộc)', 'Diện tích tự nhiên (ha)', 'Số tổ liên gia', 'Địa chỉ nhà văn hóa'));
    $i = 0;
    foreach (thon_active($xa) as $t) $rows[] = array(++$i, $t['ten'], $t['dien_tich'] === null ? null : 0 + $t['dien_tich'], $t['so_to_lien_gia'] === null ? null : (int)$t['so_to_lien_gia'], (string)$t['nha_van_hoa']);
    if ($i === 0) { $rows[] = array(1, $tg . ' Hồng Phú', 120.5, 4, ''); $rows[] = array(2, $tg . ' Nam Phố', null, null, ''); }
    Xlsx::send('mau-danh-sach-' . slugify($tgl) . '-' . $xa['slug'] . '.xlsx', array(array('name' => 'Danh sách', 'rows' => $rows, 'header' => 1, 'widths' => array(6, 32, 20, 14, 36))));
}
if (get('mau') === 'so_lieu') {
    $ct = ChiTieu::forXa($xa['id']);
    $thon = thon_active($xa);
    $r0 = array('', ''); $r1 = array('Mã (không sửa)', $tg); $r2 = array('#id', '#ten');
    foreach ($ct as $c) { $r0[] = $groups[$c['nhom']][0]; $r1[] = $c['ten'] . ($c['don_vi'] ? ' (' . $c['don_vi'] . ')' : '') . ($c['kieu'] === 'lua_chon' ? ' [' . implode(' / ', ChiTieu::options($c)) . ']' : ''); $r2[] = '#' . $c['ma']; }
    $rows = array($r0, $r1, $r2);
    foreach ($thon as $t) {
        $hs = HoSo::get($ky['id'], $t['id'], false);
        $vals = $hs ? HoSo::values($hs['id']) : array();
        $row = array((int)$t['id'], $t['ten']);
        foreach ($ct as $c) { $v = isset($vals[(int)$c['id']]) ? $vals[(int)$c['id']] : null; $row[] = $v ? (ChiTieu::isNumeric($c['kieu']) ? ($v['so'] === null ? null : 0 + $v['so']) : (string)$v['chu']) : null; }
        $rows[] = $row;
    }
    $widths = array(0 => 9, 1 => 24);
    for ($j = 2; $j < count($r1); $j++) $widths[$j] = 18;
    audit('xuat_excel', 'Mẫu nhập số liệu ' . ten_ky($ky));
    Xlsx::send('mau-so-lieu-' . $xa['slug'] . '-' . $ky['nam'] . '-dot' . $ky['dot'] . '.xlsx', array(array('name' => 'Số liệu ' . ($ky['dot'] == 1 ? '6T đầu ' : '6T cuối ') . $ky['nam'], 'rows' => $rows, 'header' => 3, 'freeze_cols' => 2, 'hidden_rows' => array(3), 'widths' => $widths)));
}

/** Đọc tệp số liệu → [thay đổi theo thôn, lỗi] mà chưa ghi gì. */
function doc_so_lieu($file, array $xa, array $ky, $boQuaDaDuyet)
{
    $rows = Xlsx::read($file);
    $ct = ChiTieu::forXa($xa['id']);
    $byMa = array(); foreach ($ct as $c) $byMa['#' . $c['ma']] = $c;
    $codeRow = null; $cols = array();
    foreach ($rows as $ri => $r) { if (isset($r[0]) && trim($r[0]) === '#id') { $codeRow = $ri; foreach ($r as $ci => $code) if (isset($byMa[trim($code)])) $cols[$ci] = $byMa[trim($code)]; break; } }
    if ($codeRow === null) return array(null, array('Không nhận ra mẫu: hãy dùng đúng tệp mẫu tải từ hệ thống (dòng mã chỉ tiêu bị xóa hoặc sửa).'));
    if (!$cols) return array(null, array('Tệp không có cột chỉ tiêu nào khớp với bộ chỉ tiêu hiện tại của xã.'));
    $thonById = array(); $thonByTen = array();
    foreach (thon_active($xa) as $t) { $thonById[(int)$t['id']] = $t; $thonByTen[plain($t['ten'])] = $t; }
    $plan = array(); $errs = array();
    foreach ($rows as $ri => $r) {
        if ($ri <= $codeRow) continue;
        $idCell = isset($r[0]) ? trim($r[0]) : ''; $tenCell = isset($r[1]) ? trim($r[1]) : '';
        if ($idCell === '' && $tenCell === '') continue;
        $t = ($idCell !== '' && isset($thonById[(int)$idCell])) ? $thonById[(int)$idCell] : (isset($thonByTen[plain($tenCell)]) ? $thonByTen[plain($tenCell)] : null);
        if (!$t) { $errs[] = 'Dòng ' . ($ri + 1) . ': không tìm thấy ' . ten_goi_thon(true) . ' "' . $tenCell . '".'; continue; }
        $hs = HoSo::get($ky['id'], $t['id'], false);
        if ($hs && (int)$hs['trang_thai'] === HoSo::DA_DUYET && $boQuaDaDuyet) { $plan[$t['id']] = array('thon' => $t, 'input' => array(), 'moi' => 0, 'doi' => 0, 'bo_qua' => true); continue; }
        $old = $hs ? HoSo::values($hs['id']) : array();
        $input = array(); $moi = 0; $doi = 0;
        foreach ($cols as $ci => $c) {
            $raw = isset($r[$ci]) ? trim((string)$r[$ci]) : '';
            if ($raw === '') continue; // ô trống: giữ nguyên số liệu đang có
            if (ChiTieu::isNumeric($c['kieu']) && is_numeric($raw)) $raw = rtrim(rtrim(number_format((float)$raw, 4, ',', ''), '0'), ',');
            list($so, $chu, $e) = ChiTieu::normalize(array_merge($c, array('bat_buoc' => 0)), $raw);
            if ($e) { $errs[] = 'Dòng ' . ($ri + 1) . ' (' . $t['ten'] . ') · ' . $c['ten'] . ': ' . $e . ' — giá trị "' . mb_strimwidth($raw, 0, 40, '…', 'UTF-8') . '"'; continue; }
            $o = isset($old[(int)$c['id']]) ? ChiTieu::display($c, $old[(int)$c['id']]['so'], $old[(int)$c['id']]['chu']) : '';
            $n = ChiTieu::display($c, $so, $chu);
            if ($o === $n) continue;
            if ($o === '') $moi++; else $doi++;
            $input[(int)$c['id']] = $raw;
        }
        $plan[$t['id']] = array('thon' => $t, 'input' => $input, 'moi' => $moi, 'doi' => $doi, 'bo_qua' => false);
    }
    return array($plan, $errs);
}

$preview = null; $previewErr = array(); $token = '';
if (is_post()) {
    csrf_check();
    $a = post('hanh_dong');
    if ($a === 'thon') {
        $chk = Upload::check('tep', array('xlsx' => Upload::DOC_TYPES['xlsx']));
        if (!is_array($chk)) { flash('error', $chk ?: 'Chưa chọn tệp.'); redirect('quan-tri/nhap-excel'); }
        try {
            $rows = Xlsx::read($chk[0]);
            $them = 0; $sua = 0; $loi = array();
            foreach ($rows as $ri => $r) {
                if ($ri === 0) continue;
                $ten = isset($r[1]) ? trim(preg_replace('/\s+/u', ' ', $r[1])) : '';
                if ($ten === '') continue;
                $extra = array();
                $dt = isset($r[2]) ? parse_so((string)$r[2]) : null; if ($dt !== false && $dt !== null) $extra['dien_tich'] = $dt;
                $tlg = isset($r[3]) ? parse_so((string)$r[3]) : null; if ($tlg !== false && $tlg !== null) $extra['so_to_lien_gia'] = (int)$tlg;
                if (!empty($r[4])) $extra['nha_van_hoa'] = mb_substr(trim($r[4]), 0, 255);
                $exist = DB::one('SELECT * FROM ' . DB::t('thon') . ' WHERE xa_id = ? AND ten = ? AND trang_thai = 1', array($xa['id'], $ten));
                if ($exist) { if ($extra) { DB::update('thon', $extra + array('ngay_cap_nhat' => now()), 'id = ?', array($exist['id'])); $sua++; } }
                else { try { Xa::addThon($xa['id'], $ten, $extra); $them++; } catch (InvalidArgumentException $e) { $loi[] = $e->getMessage(); } }
            }
            audit('nhap_excel', 'Danh sách ' . $tgl, "thêm $them, cập nhật $sua");
            flash('success', 'Đã thêm ' . $them . ' và cập nhật ' . $sua . ' ' . $tgl . '.');
            foreach (array_slice($loi, 0, 5) as $e) flash('error', $e);
        } catch (RuntimeException $e) { flash('error', $e->getMessage()); }
        redirect('quan-tri/thon');
    }
    if ($a === 'xem_truoc') {
        $chk = Upload::check('tep', array('xlsx' => Upload::DOC_TYPES['xlsx']));
        if (!is_array($chk)) { flash('error', $chk ?: 'Chưa chọn tệp.'); redirect('quan-tri/nhap-excel?ky=' . $ky['id']); }
        if (!is_dir($tmpDir)) mkdir($tmpDir, 0755, true);
        foreach (glob($tmpDir . '/*.xlsx') ?: array() as $old) if (filemtime($old) < time() - 7200) @unlink($old);
        $token = bin2hex(random_bytes(12));
        move_uploaded_file($chk[0], $tmpDir . '/' . $token . '.xlsx');
        $_SESSION['nhap_excel'][$token] = array('xa' => $xa['id'], 'ky' => $ky['id'], 'ten' => $chk[1]);
        try { list($preview, $previewErr) = doc_so_lieu($tmpDir . '/' . $token . '.xlsx', $xa, $ky, post('bo_qua_duyet', '1') === '1'); }
        catch (RuntimeException $e) { $previewErr = array($e->getMessage()); }
    }
    if ($a === 'ghi') {
        $token = preg_replace('/[^a-f0-9]/', '', post('token'));
        $meta = isset($_SESSION['nhap_excel'][$token]) ? $_SESSION['nhap_excel'][$token] : null;
        $file = $tmpDir . '/' . $token . '.xlsx';
        if (!$meta || (int)$meta['xa'] !== (int)$xa['id'] || !is_file($file)) { flash('error', 'Phiên nhập đã hết hạn. Vui lòng tải tệp lên lại.'); redirect('quan-tri/nhap-excel'); }
        $ky = HoSo::ky($xa['id'], $meta['ky']);
        if ((int)$ky['trang_thai'] !== 1) { flash('error', 'Kỳ đã khóa.'); redirect('quan-tri/nhap-excel'); }
        list($plan, $errs) = doc_so_lieu($file, $xa, $ky, post('bo_qua_duyet') === '1');
        $ct = ChiTieu::forXa($xa['id']);
        $tongO = 0; $soThon = 0; $duyet = 0;
        foreach ((array)$plan as $p) {
            if ($p['bo_qua'] || !$p['input']) continue;
            $hs = HoSo::get($ky['id'], $p['thon']['id']);
            if ((int)$hs['trang_thai'] === HoSo::DA_DUYET) {
                list($ok) = HoSo::transition($hs, $ky, 'mo_lai', $u); $hs = HoSo::get($ky['id'], $p['thon']['id']);
            }
            list($changed) = HoSo::save($hs, $ct, $p['input'], $u['id']);
            $tongO += $changed; $soThon++;
            if (post('duyet_luon') === '1') { $hs = HoSo::get($ky['id'], $p['thon']['id']); list($ok) = HoSo::transition($hs, $ky, 'duyet', $u, 'Nhập từ Excel: ' . $meta['ten']); if ($ok) $duyet++; }
        }
        @unlink($file); unset($_SESSION['nhap_excel'][$token]);
        audit('nhap_excel', 'Số liệu ' . ten_ky($ky) . ' · ' . $meta['ten'], "$soThon thôn, $tongO ô, duyệt $duyet");
        flash('success', 'Đã ghi ' . $tongO . ' ô số liệu cho ' . $soThon . ' ' . $tgl . ($duyet ? ', duyệt ' . $duyet . ' hồ sơ' : '') . '.');
        redirect('quan-tri/tong-hop?ky=' . $ky['id'] . '&pham_vi=tat_ca');
    }
}

admin_start('Nhập từ Excel', null, ky_select($xa, $ky));
if ($preview !== null || $previewErr) {
    echo '<div class="card"><h2>Xem trước dữ liệu sẽ nhập · kỳ ' . h(ten_ky($ky)) . '</h2>';
    if ($previewErr) { echo '<div class="alert alert-warning"><b>' . count($previewErr) . ' ô/dòng có vấn đề sẽ bị bỏ qua:</b><ul>'; foreach (array_slice($previewErr, 0, 30) as $e) echo '<li>' . h($e) . '</li>'; if (count($previewErr) > 30) echo '<li>… và ' . (count($previewErr) - 30) . ' lỗi khác</li>'; echo '</ul></div>'; }
    if ($preview) {
        $sum = 0; foreach ($preview as $p) $sum += $p['moi'] + $p['doi'];
        echo '<table class="tbl stack"><thead><tr><th>' . h($tg) . '</th><th class="num">Ô mới</th><th class="num">Ô thay đổi</th><th>Ghi chú</th></tr></thead><tbody>';
        foreach ($preview as $p) echo '<tr><td data-l="' . h($tg) . '">' . h($p['thon']['ten']) . '</td><td class="num" data-l="Ô mới">' . (int)$p['moi'] . '</td><td class="num" data-l="Thay đổi">' . ($p['doi'] ? '<b style="color:var(--amber)">' . (int)$p['doi'] . '</b>' : 0) . '</td><td data-l="Ghi chú" class="small">' . ($p['bo_qua'] ? 'Đã duyệt — bỏ qua' : (!$p['input'] ? 'Không có thay đổi' : '')) . '</td></tr>';
        echo '</tbody></table>';
        if ($sum) {
            echo '<form method="post" class="mt">' . csrf_field() . '<input type="hidden" name="hanh_dong" value="ghi"><input type="hidden" name="token" value="' . h($token) . '"><input type="hidden" name="bo_qua_duyet" value="' . (post('bo_qua_duyet', '1') === '1' ? '1' : '0') . '">';
            echo '<label class="check"><input type="checkbox" name="duyet_luon" value="1">Duyệt luôn các hồ sơ sau khi nhập (dùng khi số liệu đã được xã kiểm tra trên biểu mẫu giấy)</label>';
            echo '<div class="form-actions"><button class="btn btn-primary" type="submit">' . icon('check') . 'Xác nhận ghi ' . so($sum) . ' ô số liệu</button><a class="btn" href="' . h(u('quan-tri/nhap-excel?ky=' . $ky['id'])) . '">Hủy</a></div></form>';
        } else echo '<p class="mt"><b>Không có ô nào cần ghi.</b> <a href="' . h(u('quan-tri/nhap-excel?ky=' . $ky['id'])) . '">Chọn tệp khác</a></p>';
    }
    echo '</div>';
    admin_end();
    exit;
}
?>
<div class="grid g2">
  <div class="card">
    <h2><?= icon('form') ?> Số liệu theo kỳ cho cả xã</h2>
    <p class="muted">Dùng để số hóa nhanh biểu mẫu giấy: mỗi dòng một <?= h($tgl) ?>, mỗi cột một chỉ tiêu. Tệp mẫu đã điền sẵn số liệu hiện có của kỳ <b><?= h(ten_ky($ky)) ?></b>; ô để trống sẽ giữ nguyên số liệu.</p>
    <ol class="small" style="padding-left:18px">
      <li>Tải tệp mẫu của kỳ.</li><li>Điền số liệu (không sửa cột Mã và dòng mã ẩn).</li><li>Tải lên, xem trước, xác nhận ghi.</li>
    </ol>
    <p><a class="btn" href="?ky=<?= (int)$ky['id'] ?>&amp;mau=so_lieu"><?= icon('download') ?>Tải mẫu số liệu kỳ <?= h(ten_ky($ky)) ?></a></p>
    <form method="post" enctype="multipart/form-data"><?= csrf_field() ?><input type="hidden" name="hanh_dong" value="xem_truoc">
      <label>Tệp Excel đã điền (.xlsx)<input type="file" name="tep" accept=".xlsx" required></label>
      <label class="check"><input type="checkbox" name="bo_qua_duyet" value="1" checked>Bỏ qua <?= h($tgl) ?> đã được duyệt (không ghi đè)</label>
      <button class="btn btn-primary" type="submit"><?= icon('upload') ?>Tải lên & xem trước</button>
    </form>
  </div>
  <div class="card">
    <h2><?= icon('village') ?> Danh sách <?= h($tgl) ?></h2>
    <p class="muted">Thêm hàng loạt <?= h($tgl) ?> (cột Tên bắt buộc) và cập nhật diện tích, số tổ liên gia, nhà văn hóa. <?= h($tg) ?> đã có (trùng tên) sẽ được cập nhật thông tin.</p>
    <p><a class="btn" href="?mau=thon"><?= icon('download') ?>Tải mẫu danh sách</a></p>
    <form method="post" enctype="multipart/form-data"><?= csrf_field() ?><input type="hidden" name="hanh_dong" value="thon">
      <label>Tệp Excel (.xlsx)<input type="file" name="tep" accept=".xlsx" required></label>
      <button class="btn btn-primary" type="submit"><?= icon('upload') ?>Nhập danh sách</button>
    </form>
  </div>
</div>
<?php admin_end();
