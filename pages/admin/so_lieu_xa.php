<?php
/** Số liệu cấp xã theo kỳ: dân cư, an sinh, kinh tế, giáo dục, y tế, môi trường, phục vụ người dân (TTHC). */
use XaThongMinh\ChiSoXa;
use XaThongMinh\TongHop;

require __DIR__ . '/_common.php';
$u = Auth::require(array('xa', 'he_thong'));
$xa = current_xa();
$ky = chon_ky($xa);
$cat = ChiSoXa::all();
$vals = ChiSoXa::values($xa['id'], $ky['id']);
$locked = (int)$ky['trang_thai'] === 2;

// Gợi ý tổng hợp từ số liệu thôn đã duyệt cùng kỳ
$goiY = array();
$m = TongHop::matrix($xa['id'], $ky['id'], true, false);
$ids = TongHop::idsByMa($xa['id']);
foreach ($cat as $ma => $c) {
    if ($c['tu_thon'] && isset($ids[$c['tu_thon']], $m['tong'][$ids[$c['tu_thon']]])) $goiY[$ma] = round($m['tong'][$ids[$c['tu_thon']]], 2);
}
$soDuyet = count(array_filter($m['ho_so'], function ($h) { return (int)$h['trang_thai'] === 4; }));
$err = array();

if (is_post()) {
    csrf_check();
    if ($locked) { flash('error', 'Kỳ đã khóa, không sửa được số liệu.'); redirect('quan-tri/so-lieu-xa?ky=' . $ky['id']); }
    $changes = 0;
    $rows = array();
    foreach ($cat as $ma => $c) {
        $raw = trim((string)post('so_' . $ma));
        $p = parse_so($raw);
        if ($p === false || ($p !== null && $p < 0) || ($p !== null && $c['ty_le'] && $p > 100)) { $err[$ma] = $c['ty_le'] ? 'Tỷ lệ từ 0 đến 100' : 'Phải là số không âm'; continue; }
        $rows[$ma] = array($p, mb_substr(trim((string)post('nguon_' . $ma)), 0, 255) ?: null);
    }
    $g = isset($rows['HO_SO_GIAI_QUYET'][0]) ? $rows['HO_SO_GIAI_QUYET'][0] : null;
    $parts = 0; foreach (array('HO_SO_TRUOC_HAN', 'HO_SO_DUNG_HAN', 'HO_SO_QUA_HAN') as $k) $parts += isset($rows[$k][0]) ? (float)$rows[$k][0] : 0;
    if ($g !== null && $parts > $g + 0.001) $err['HO_SO_GIAI_QUYET'] = 'Trước hạn + đúng hạn + quá hạn đang lớn hơn số hồ sơ đã giải quyết';
    if (isset($rows['HO_SO_TIEP_NHAN'][0], $rows['HO_SO_GIAI_QUYET'][0]) && $rows['HO_SO_TIEP_NHAN'][0] !== null && $g !== null && $g > $rows['HO_SO_TIEP_NHAN'][0]) $err['HO_SO_TIEP_NHAN'] = 'Số đã giải quyết lớn hơn số tiếp nhận — kiểm tra lại (nếu có hồ sơ tồn kỳ trước thì ghi rõ ở ô nguồn)';
    if (!$err) {
        DB::begin();
        foreach ($rows as $ma => $r) {
            $old = isset($vals[$ma]) ? $vals[$ma] : null;
            $oldS = $old && $old['so'] !== null ? so($old['so']) : ''; $newS = $r[0] !== null ? so($r[0]) : '';
            $oldN = $old ? (string)$old['nguon'] : '';
            if ($oldS === $newS && $oldN === (string)$r[1]) continue;
            if ($old) DB::update('xa_so_lieu', array('so' => $r[0], 'nguon' => $r[1], 'ngay_cap_nhat' => now(), 'nguoi_cap_nhat' => $u['id']), 'id = ?', array($old['id']));
            else DB::insert('xa_so_lieu', array('xa_id' => $xa['id'], 'ky_id' => $ky['id'], 'ma' => $ma, 'so' => $r[0], 'nguon' => $r[1], 'ngay_cap_nhat' => now(), 'nguoi_cap_nhat' => $u['id']));
            if ($oldS !== $newS) DB::insert('lich_su', array('xa_id' => $xa['id'], 'thon_id' => null, 'ho_so_id' => null, 'loai' => 'xa', 'truong' => $cat[$ma]['ten'] . ' (' . ten_ky($ky) . ')', 'cu' => $oldS, 'moi' => $newS, 'tai_khoan_id' => $u['id'], 'thoi_gian' => now()));
            $changes++;
        }
        DB::commit();
        audit('so_lieu_xa', ten_ky($ky), $changes . ' thay đổi');
        flash('success', $changes ? 'Đã lưu ' . $changes . ' chỉ số cấp xã kỳ ' . ten_ky($ky) . '.' : 'Không có thay đổi.');
        redirect('quan-tri/so-lieu-xa?ky=' . $ky['id']);
    }
}

$val = function ($ma) use ($vals) {
    if (isset($_POST['so_' . $ma])) return (string)$_POST['so_' . $ma];
    return isset($vals[$ma]) && $vals[$ma]['so'] !== null ? so($vals[$ma]['so']) : '';
};
$nguon = function ($ma) use ($vals) {
    if (isset($_POST['nguon_' . $ma])) return (string)$_POST['nguon_' . $ma];
    return isset($vals[$ma]) ? (string)$vals[$ma]['nguon'] : '';
};

admin_start('Số liệu cấp xã', null, ky_select($xa, $ky));
echo '<p class="muted">Các chỉ số chung của toàn xã — hiển thị ở mục “Bức tranh toàn xã” và “Phục vụ người dân” trên trang công khai. Chỉ số có thể tổng hợp từ ' . h(ten_goi_thon(true)) . ' sẽ có <b>gợi ý</b> (từ ' . $soDuyet . '/' . count($m['thon']) . ' ' . h(ten_goi_thon(true)) . ' đã duyệt kỳ này); xã kiểm tra rồi bấm để dùng hoặc nhập số chính thức của mình.</p>';
if ($locked) echo '<div class="alert alert-info">Kỳ ' . h(ten_ky($ky)) . ' đã khóa — chỉ xem.</div>';
if ($err) echo '<div class="alert alert-error">Vui lòng kiểm tra lại các ô được đánh dấu.</div>';
$tl = ChiSoXa::tyLeDungHan($vals);
echo '<form method="post" data-dirty-guard>' . csrf_field();
foreach (ChiSoXa::groups() as $g => $gname) {
    echo '<div class="card"><h2>' . h($gname) . '</h2>';
    if ($g === 'phuc_vu') echo '<p class="muted">Lấy từ báo cáo của Bộ phận một cửa / Hệ thống thông tin giải quyết TTHC của tỉnh.' . ($tl !== null ? ' Tỷ lệ giải quyết trước và đúng hạn hiện tại: <b>' . so($tl) . '%</b>.' : '') . '</p>';
    echo '<div class="table-wrap"><table class="table"><thead><tr><th style="width:38%">Chỉ số</th><th style="width:22%">Giá trị</th><th>Nguồn, ghi chú</th></tr></thead><tbody>';
    foreach ($cat as $ma => $c) {
        if ($c['nhom'] !== $g) continue;
        echo '<tr class="' . (isset($err[$ma]) ? 'has-err' : '') . '"><td><b>' . h($c['ten']) . '</b><br><small class="muted">' . h($c['don_vi']) . '</small></td><td><input name="so_' . $ma . '" id="so_' . $ma . '" inputmode="decimal" value="' . h($val($ma)) . '"' . ($locked ? ' readonly' : '') . ' aria-label="' . h($c['ten']) . '">';
        if (isset($goiY[$ma])) echo '<button type="button" class="link-btn" data-fill="#so_' . $ma . '" data-value="' . h(so($goiY[$ma])) . '"' . ($locked ? ' disabled' : '') . '>Gợi ý từ ' . h(ten_goi_thon(true)) . ': ' . so($goiY[$ma]) . '</button>';
        if (isset($err[$ma])) echo '<span class="err">' . h($err[$ma]) . '</span>';
        echo '</td><td><input name="nguon_' . $ma . '" value="' . h($nguon($ma)) . '" maxlength="255" placeholder="Ví dụ: Báo cáo KT-XH 6 tháng"' . ($locked ? ' readonly' : '') . '></td></tr>';
    }
    echo '</tbody></table></div></div>';
}
if (!$locked) echo '<div class="form-actions sticky-actions"><button class="btn btn-primary" type="submit">' . icon('check') . 'Lưu số liệu cấp xã</button></div>';
echo '</form>';
admin_end();
