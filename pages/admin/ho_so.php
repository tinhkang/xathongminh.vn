<?php
/**
 * Hồ sơ số liệu thôn theo kỳ: nhập, lưu, gửi duyệt, duyệt / yêu cầu bổ sung / mở lại, tệp đính kèm.
 */
use XaThongMinh\ChiTieu;
use XaThongMinh\HoSo;
use XaThongMinh\Upload;

require __DIR__ . '/_common.php';
$u = Auth::require();
$xa = current_xa();
$tg = ten_goi_thon(); $tgl = ten_goi_thon(true);
$isXa = Auth::isXa();

$thonId = $u['vai_tro'] === 'thon' ? (int)$u['thon_id'] : get_int('thon', post_int('thon'));
if (!$thonId && $isXa) {
    $first = DB::val('SELECT id FROM ' . DB::t('thon') . ' WHERE xa_id = ? AND trang_thai = 1 ORDER BY thu_tu, ten LIMIT 1', array($xa['id']));
    if (!$first) { flash('info', 'Chưa có ' . $tgl . ' nào. Hãy thêm danh sách trước.'); redirect('quan-tri/thon'); }
    redirect('quan-tri/ho-so?thon=' . $first . (get_int('ky') ? '&ky=' . get_int('ky') : ''));
}
$thon = thon_by_id($xa, $thonId);
if (!$thon || !Auth::canThon($thon['id'])) not_found();
$ky = chon_ky($xa);
if (is_post() && post_int('ky')) { $k = HoSo::ky($xa['id'], post_int('ky')); if ($k) $ky = $k; }
$hs = HoSo::get($ky['id'], $thon['id']);
$ct = ChiTieu::forXa($xa['id']);
$ctById = array();
foreach ($ct as $c) $ctById[(int)$c['id']] = $c;
$self = 'quan-tri/ho-so?thon=' . $thon['id'] . '&ky=' . $ky['id'];
$errors = array();

if (is_post()) {
    csrf_check();
    $a = post('hanh_dong');
    $hs = HoSo::get($ky['id'], $thon['id']);
    $canEdit = HoSo::canEdit($hs, $ky, $u);

    if ($a === 'tai_tep') {
        if (!$canEdit && !$isXa) forbidden();
        $chk = Upload::check('tep', Upload::DOC_TYPES);
        if ($chk === null) flash('error', 'Chưa chọn tệp.');
        elseif (is_string($chk)) flash('error', $chk);
        else {
            $rel = Upload::storePrivate($chk, $xa['id']);
            DB::insert('dinh_kem', array('xa_id' => $xa['id'], 'ho_so_id' => $hs['id'], 'ten_goc' => $chk[1], 'tep' => $rel, 'mime' => $chk[3], 'kich_thuoc' => $chk[4], 'ghi_chu' => mb_substr(post('ghi_chu_tep'), 0, 255), 'tai_khoan_id' => $u['id'], 'ngay_tao' => now()));
            audit('dinh_kem', $thon['ten'] . ' · ' . $chk[1]);
            flash('success', 'Đã tải lên ' . $chk[1] . '.');
        }
        redirect($self . '#dinh-kem');
    }
    if ($a === 'xoa_tep') {
        $f = DB::one('SELECT * FROM ' . DB::t('dinh_kem') . ' WHERE id = ? AND ho_so_id = ?', array(post_int('tep_id'), $hs['id']));
        if ($f && ($isXa || ((int)$f['tai_khoan_id'] === (int)$u['id'] && $canEdit))) {
            @unlink(XTM_ROOT . '/storage/tep/' . $f['tep']);
            DB::exec('DELETE FROM ' . DB::t('dinh_kem') . ' WHERE id = ?', array($f['id']));
            audit('xoa_dinh_kem', $thon['ten'] . ' · ' . $f['ten_goc']);
            flash('success', 'Đã xóa tệp.');
        }
        redirect($self . '#dinh-kem');
    }

    // Lưu số liệu (nếu có nhập và được sửa) trước khi chuyển trạng thái
    $input = isset($_POST['v']) && is_array($_POST['v']) ? $_POST['v'] : array();
    $clean = array();
    foreach ($input as $k => $v) if (isset($ctById[(int)$k]) && is_string($v)) $clean[(int)$k] = $v;
    $changed = 0;
    if ($clean && $canEdit && in_array($a, array('luu', 'luu_gui', 'duyet'), true)) {
        list($changed, $errors) = HoSo::save($hs, $ct, $clean, $u['id']);
        if ($changed) audit('luu_so_lieu', $thon['ten'] . ' · ' . ten_ky($ky), $changed . ' chỉ tiêu');
        $hs = HoSo::get($ky['id'], $thon['id']);
    }
    if (!$errors) {
        if ($a === 'luu') {
            flash('success', $changed ? 'Đã lưu ' . $changed . ' thay đổi.' : 'Không có thay đổi nào.');
            redirect($self);
        }
        $map = array('luu_gui' => 'gui', 'duyet' => 'duyet', 'tra_lai' => 'tra_lai', 'mo_lai' => 'mo_lai');
        if (isset($map[$a])) {
            if ($map[$a] === 'gui') {
                $miss = HoSo::missingRequired($hs, $ct);
                if ($miss) { flash('error', 'Chưa nhập các chỉ tiêu bắt buộc: ' . implode(', ', array_slice($miss, 0, 8)) . (count($miss) > 8 ? '…' : '')); redirect($self); }
            }
            list($ok, $msg) = HoSo::transition($hs, $ky, $map[$a], $u, post('ghi_chu'));
            if ($ok) audit($map[$a], $thon['ten'] . ' · ' . ten_ky($ky));
            flash($ok ? 'success' : 'error', $msg);
            // Duyệt xong chuyển sang hồ sơ chờ duyệt kế tiếp cho nhanh
            if ($ok && in_array($map[$a], array('duyet', 'tra_lai'), true) && post('tiep') === '1') {
                $next = DB::val('SELECT h.thon_id FROM ' . DB::t('ho_so') . ' h JOIN ' . DB::t('thon') . ' t ON t.id = h.thon_id WHERE h.xa_id = ? AND h.ky_id = ? AND h.trang_thai = 2 ORDER BY t.thu_tu, t.ten LIMIT 1', array($xa['id'], $ky['id']));
                if ($next) redirect('quan-tri/ho-so?thon=' . $next . '&ky=' . $ky['id'] . '&tiep=1');
                flash('info', 'Đã xử lý hết hồ sơ chờ duyệt của kỳ này.');
                redirect('quan-tri/duyet?ky=' . $ky['id']);
            }
            redirect($self);
        }
    }
}

$hs = HoSo::get($ky['id'], $thon['id']);
$tt = (int)$hs['trang_thai'];
$canEdit = HoSo::canEdit($hs, $ky, $u);
$vals = HoSo::values($hs['id']);
$prev = HoSo::previousValues($ky, $thon['id']);
$kyTruoc = HoSo::kyTruoc($ky);
$grouped = ChiTieu::grouped($ct);
$groups = ChiTieu::groups();
$files = DB::all('SELECT d.*, t.ho_ten FROM ' . DB::t('dinh_kem') . ' d LEFT JOIN ' . DB::t('tai_khoan') . ' t ON t.id = d.tai_khoan_id WHERE d.ho_so_id = ? ORDER BY d.id DESC', array($hs['id']));
$nguoiGui = $hs['nguoi_gui'] ? DB::val('SELECT ho_ten FROM ' . DB::t('tai_khoan') . ' WHERE id = ?', array($hs['nguoi_gui'])) : '';
$nguoiDuyet = $hs['nguoi_duyet'] ? DB::val('SELECT ho_ten FROM ' . DB::t('tai_khoan') . ' WHERE id = ?', array($hs['nguoi_duyet'])) : '';

// Điều hướng thôn trước/sau (cán bộ xã)
$nav = '';
if ($isXa) {
    $all = thon_active($xa);
    $ids = array_map(function ($t) { return (int)$t['id']; }, $all);
    $pos = array_search((int)$thon['id'], $ids, true);
    $nav .= '<form method="get" class="toolbar no-print" style="margin:0"><input type="hidden" name="ky" value="' . (int)$ky['id'] . '"><select name="thon" onchange="this.form.submit()" aria-label="Chọn ' . h($tgl) . '">';
    foreach ($all as $t) $nav .= '<option value="' . (int)$t['id'] . '"' . ((int)$t['id'] === (int)$thon['id'] ? ' selected' : '') . '>' . h($t['ten']) . '</option>';
    $nav .= '</select></form>';
    if ($pos !== false && $pos > 0) $nav .= '<a class="btn btn-icon" title="' . h($tg) . ' trước" aria-label="' . h($tg) . ' trước" href="' . h(u('quan-tri/ho-so?thon=' . $ids[$pos - 1] . '&ky=' . $ky['id'])) . '">‹</a>';
    if ($pos !== false && $pos < count($ids) - 1) $nav .= '<a class="btn btn-icon" title="' . h($tg) . ' sau" aria-label="' . h($tg) . ' sau" href="' . h(u('quan-tri/ho-so?thon=' . $ids[$pos + 1] . '&ky=' . $ky['id'])) . '">›</a>';
}
admin_start('Số liệu ' . $thon['ten'], $isXa ? 'quan-tri/thon' : 'quan-tri/ho-so', $nav . ky_select($xa, $ky, $isXa ? array('thon' => $thon['id']) : array()));

echo '<div class="card"><div class="hs-head"><div><h2 class="mb0">' . h($thon['ten']) . ' · ' . h(ten_ky($ky)) . '</h2><div class="hs-meta">';
if ($hs['ngay_gui']) echo '<span>Gửi: ' . h(ngay($hs['ngay_gui'], true)) . ($nguoiGui ? ' · ' . h($nguoiGui) : '') . '</span>';
if ($hs['ngay_duyet']) echo '<span>Duyệt: ' . h(ngay($hs['ngay_duyet'], true)) . ($nguoiDuyet ? ' · ' . h($nguoiDuyet) : '') . '</span>';
if ($ky['han_nop']) echo '<span>Hạn gửi: ' . h(ngay($ky['han_nop'])) . '</span>';
if ((int)$ky['trang_thai'] !== 1) echo '<span class="pill pill-muted">Kỳ đã khóa</span>';
echo '<a href="' . h(u('quan-tri/lich-su?ho_so=' . $hs['id'])) . '">' . icon('history', 'ic') . ' Lịch sử</a></div></div>' . badge_ho_so($tt) . '</div>';
if ($tt === HoSo::BO_SUNG && $hs['ghi_chu_xu_ly']) echo '<div class="alert alert-warning mt mb0"><b>Nội dung cần bổ sung:</b> ' . nl2br(h($hs['ghi_chu_xu_ly'])) . '</div>';
if ($tt === HoSo::DA_DUYET && $hs['ghi_chu_xu_ly']) echo '<div class="alert alert-success mt mb0"><b>Ghi chú khi duyệt:</b> ' . nl2br(h($hs['ghi_chu_xu_ly'])) . '</div>';
if ($tt === HoSo::CHO_DUYET && !$isXa) echo '<div class="alert alert-info mt mb0">Đã gửi xã, đang chờ duyệt. Nếu cần sửa, đề nghị cán bộ xã trả lại hồ sơ.</div>';
if (get('tiep') === '1') echo '<div class="alert alert-info mt mb0">Đang duyệt lần lượt các hồ sơ chờ duyệt.</div>';
echo '</div>';
if ($errors) echo '<div class="alert alert-error">Có ' . count($errors) . ' ô chưa hợp lệ (đánh dấu đỏ bên dưới). Các ô hợp lệ khác đã được lưu.</div>';

echo '<form method="post" data-dirty-guard>' . csrf_field() . '<input type="hidden" name="thon" value="' . (int)$thon['id'] . '"><input type="hidden" name="ky" value="' . (int)$ky['id'] . '">';
echo '<div class="hs-layout"><nav class="hs-toc no-print" aria-label="Nhóm chỉ tiêu">';
foreach ($grouped as $g => $list) {
    $filled = 0;
    foreach ($list as $c) if (isset($vals[(int)$c['id']])) $filled++;
    echo '<a href="#nhom-' . h($g) . '"><span>' . h($groups[$g][0]) . '</span><small>' . $filled . '/' . count($list) . '</small></a>';
}
echo '<a href="#dinh-kem"><span>Tệp đính kèm</span><small>' . count($files) . '</small></a></nav><div class="card">';

foreach ($grouped as $g => $list) {
    echo '<section class="hs-group" id="nhom-' . h($g) . '"><h2>' . h($groups[$g][0]) . ' <small>' . h($groups[$g][1]) . '</small></h2><div class="fields">';
    foreach ($list as $c) {
        $cid = (int)$c['id'];
        $cur = isset($vals[$cid]) ? $vals[$cid] : null;
        $curVal = $cur ? ChiTieu::inputValue($c, $cur['so'], $cur['chu']) : '';
        if (isset($_POST['v'][$cid]) && is_string($_POST['v'][$cid]) && isset($errors[$cid])) $curVal = $_POST['v'][$cid];
        $p = isset($prev[$cid]) ? ChiTieu::display($c, $prev[$cid]['so'], $prev[$cid]['chu']) : '';
        $now = $cur ? ChiTieu::display($c, $cur['so'], $cur['chu']) : '';
        $wide = in_array($c['kieu'], array('van_ban_dai'), true);
        $idAttr = 'f' . $cid;
        echo '<div class="field' . ($wide ? ' wide' : '') . (isset($errors[$cid]) ? ' has-err' : '') . '"><label for="' . $idAttr . '">' . h($c['ten']) . ($c['don_vi'] ? ' <span class="unit">(' . h($c['don_vi']) . ')</span>' : '') . ($c['bat_buoc'] ? ' <span class="err" style="display:inline">*</span>' : '') . '</label>';
        if ($canEdit) {
            $name = 'v[' . $cid . ']';
            if ($c['kieu'] === 'van_ban_dai') echo '<textarea id="' . $idAttr . '" name="' . $name . '" rows="3">' . h($curVal) . '</textarea>';
            elseif ($c['kieu'] === 'lua_chon') { echo '<select id="' . $idAttr . '" name="' . $name . '"><option value="">— Chưa chọn —</option>'; foreach (ChiTieu::options($c) as $o) echo '<option' . ($curVal === $o ? ' selected' : '') . '>' . h($o) . '</option>'; echo '</select>'; }
            else {
                $mode = ChiTieu::isNumeric($c['kieu']) ? ' inputmode="decimal" autocomplete="off"' : ($c['kieu'] === 'dien_thoai' ? ' type="tel" inputmode="tel"' : '');
                $land = $g === 'dat_dai' && $c['xa_id'] === null && in_array($c['ma'], array('dat_nong_nghiep', 'dat_phi_nong_nghiep', 'dat_chua_su_dung'), true) ? ' data-land' : '';
                echo '<input id="' . $idAttr . '" name="' . $name . '" value="' . h($curVal) . '"' . $mode . $land . ($c['goi_y'] ? ' placeholder="' . h($c['goi_y']) . '"' : '') . '>';
                if ($land) echo '<span class="calc" id="' . $idAttr . '-pct"></span>';
            }
        } else {
            echo '<div class="ro">' . ($now !== '' ? nl2br(h($now)) : '<span class="muted">—</span>') . '</div>';
        }
        if (isset($errors[$cid])) echo '<span class="err">' . h($errors[$cid]) . '</span>';
        if ($kyTruoc && $p !== '') echo '<span class="prev' . ($now !== '' && $now !== $p ? ' changed' : '') . '">Kỳ trước: ' . h(mb_strimwidth($p, 0, 90, '…', 'UTF-8')) . '</span>';
        echo '</div>';
    }
    echo '</div></section>';
}

// Thanh thao tác
echo '<div class="sticky-bar">';
if ($isXa && in_array($tt, array(HoSo::CHO_DUYET, HoSo::DA_DUYET, HoSo::DANG, HoSo::BO_SUNG), true) && (int)$ky['trang_thai'] === 1) {
    echo '<input name="ghi_chu" placeholder="Ghi chú cho ' . h($tgl) . ' (bắt buộc khi yêu cầu bổ sung)" style="flex:1 1 260px;margin:0">';
}
echo '<span class="grow"></span>';
if ($canEdit) echo '<button class="btn" type="submit" name="hanh_dong" value="luu">Lưu</button>';
if ($canEdit && in_array($tt, array(HoSo::CHUA, HoSo::DANG, HoSo::BO_SUNG), true) && !$isXa) echo '<button class="btn btn-primary" type="submit" name="hanh_dong" value="luu_gui" data-confirm="Gửi số liệu cho xã duyệt? Sau khi gửi sẽ không sửa được cho đến khi xã trả lại.">' . icon('send') . 'Lưu và gửi xã duyệt</button>';
if ($isXa && (int)$ky['trang_thai'] === 1) {
    if (in_array($tt, array(HoSo::CHO_DUYET, HoSo::DANG, HoSo::BO_SUNG), true)) {
        if ($tt === HoSo::CHO_DUYET) echo '<input type="hidden" name="tiep" value="' . (get('tiep') === '1' ? '1' : '0') . '">';
        if ($tt === HoSo::CHO_DUYET) echo '<button class="btn btn-danger" type="submit" name="hanh_dong" value="tra_lai">' . icon('undo') . 'Yêu cầu bổ sung</button>';
        echo '<button class="btn btn-green" type="submit" name="hanh_dong" value="duyet" data-confirm="Duyệt số liệu ' . h($thon['ten']) . ' kỳ ' . h(ten_ky($ky)) . '?">' . icon('check') . ($tt === HoSo::CHO_DUYET ? 'Duyệt' : 'Lưu và duyệt') . '</button>';
    }
    if ($tt === HoSo::DA_DUYET) {
        echo '<button class="btn btn-danger" type="submit" name="hanh_dong" value="tra_lai">' . icon('undo') . 'Trả lại ' . h($tgl) . '</button>';
        echo '<button class="btn" type="submit" name="hanh_dong" value="mo_lai" data-confirm="Mở lại hồ sơ đã duyệt để chỉnh sửa?">' . icon('unlock') . 'Mở lại để sửa</button>';
    }
}
echo '</div></div></div></form>';

// Tệp đính kèm
echo '<div class="card" id="dinh-kem"><div class="card-head"><h2>Tệp đính kèm</h2><span class="small muted">Biểu mẫu giấy đã ký, ảnh chụp, báo cáo… (PDF, Word, Excel, ảnh; tối đa ' . (int)UPLOAD_MAX_MB . ' MB)</span></div>';
if ($files) {
    echo '<table class="tbl"><tbody>';
    foreach ($files as $f) {
        echo '<tr><td>' . icon('clip', 'ic') . ' <a href="' . h(u('tep/' . $f['id'])) . '">' . h($f['ten_goc']) . '</a>' . ($f['ghi_chu'] ? '<br><span class="small muted">' . h($f['ghi_chu']) . '</span>' : '') . '</td><td class="small muted">' . so(round($f['kich_thuoc'] / 1024)) . ' KB</td><td class="small muted">' . h($f['ho_ten']) . ' · ' . h(ngay($f['ngay_tao'], true)) . '</td><td class="right">';
        if ($isXa || ((int)$f['tai_khoan_id'] === (int)$u['id'] && $canEdit)) echo '<form method="post">' . csrf_field() . '<input type="hidden" name="thon" value="' . (int)$thon['id'] . '"><input type="hidden" name="ky" value="' . (int)$ky['id'] . '"><input type="hidden" name="tep_id" value="' . (int)$f['id'] . '"><button class="btn btn-sm btn-icon btn-danger" name="hanh_dong" value="xoa_tep" title="Xóa" aria-label="Xóa tệp" data-confirm="Xóa tệp ' . h($f['ten_goc']) . '?">' . icon('trash') . '</button></form>';
        echo '</td></tr>';
    }
    echo '</tbody></table>';
} else echo '<p class="muted">Chưa có tệp nào.</p>';
if ($canEdit || $isXa) {
    echo '<form method="post" enctype="multipart/form-data" class="toolbar mt">' . csrf_field() . '<input type="hidden" name="thon" value="' . (int)$thon['id'] . '"><input type="hidden" name="ky" value="' . (int)$ky['id'] . '"><input type="hidden" name="hanh_dong" value="tai_tep">';
    echo '<input type="file" name="tep" required accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png,.webp"><input name="ghi_chu_tep" placeholder="Ghi chú (không bắt buộc)" class="grow"><button class="btn" type="submit">' . icon('upload') . 'Tải lên</button></form>';
}
echo '</div>';
?>
<script>
(function(){
  var note=document.querySelector('input[name="ghi_chu"]');
  var bar=document.querySelector('.sticky-bar');
  if(bar&&note){bar.addEventListener('click',function(e){var b=e.target.closest('button[value="tra_lai"]');if(b&&note.value.trim()===''){e.preventDefault();note.focus();note.setAttribute('placeholder','Nhập nội dung cần bổ sung trước khi trả lại');}});}
})();
</script>
<?php admin_end();
