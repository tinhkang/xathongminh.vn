<?php
/** Tổng hợp số liệu toàn xã theo kỳ: theo chỉ tiêu, bảng chi tiết từng thôn, xuất Excel, in. */
use XaThongMinh\ChiTieu;
use XaThongMinh\HoSo;
use XaThongMinh\TongHop;
use XaThongMinh\Xlsx;

require __DIR__ . '/_common.php';
Auth::require(array('xa', 'he_thong'));
$xa = current_xa();
$ky = chon_ky($xa);
$tg = ten_goi_thon(); $tgl = ten_goi_thon(true);
$chiDuyet = get('pham_vi', 'duyet') !== 'tat_ca';
$m = TongHop::matrix($xa['id'], $ky['id'], $chiDuyet);
$kyTruoc = HoSo::kyTruoc($ky);
$mt = $kyTruoc ? TongHop::matrix($xa['id'], $kyTruoc['id'], $chiDuyet) : null;
$groups = ChiTieu::groups();
$grouped = ChiTieu::grouped($m['chi_tieu']);
$c = HoSo::statusCounts($xa['id'], $ky['id']);

$cell = function ($c, $row) {
    if (!$row) return '';
    return ChiTieu::isNumeric($c['kieu']) ? ($row['so'] === null ? '' : so($row['so'])) : (string)$row['chu'];
};

/* ---------- Xuất Excel ---------- */
if (get('xuat') === 'xlsx') {
    $title = 'TỔNG HỢP SỐ LIỆU ' . mb_strtoupper($tgl, 'UTF-8') . ' — ' . mb_strtoupper($xa['ten'], 'UTF-8') . ' — ' . mb_strtoupper(ten_ky($ky), 'UTF-8');
    $s1 = array(array(array('v' => $title, 's' => 'b')), array(($chiDuyet ? 'Chỉ tính hồ sơ đã duyệt' : 'Tính cả hồ sơ chưa duyệt') . ' · Xuất lúc ' . date('d/m/Y H:i')), array());
    $s1[] = array('Nhóm', 'Chỉ tiêu', 'Đơn vị', 'Cách tổng hợp', 'Giá trị toàn xã', 'Số ' . $tgl . ' có số liệu', $kyTruoc ? 'Kỳ trước (' . ten_ky($kyTruoc) . ')' : 'Kỳ trước');
    foreach ($m['chi_tieu'] as $ct) {
        if (!ChiTieu::isNumeric($ct['kieu']) || $ct['tong_hop'] === 'khong') continue;
        $id = (int)$ct['id'];
        $s1[] = array($groups[$ct['nhom']][0], $ct['ten'], (string)$ct['don_vi'], $ct['tong_hop'] === 'tb' ? 'Bình quân' : 'Cộng', isset($m['tong'][$id]) ? round($m['tong'][$id], 2) : null, $m['dem'][$id], $mt && isset($mt['tong'][$id]) ? round($mt['tong'][$id], 2) : null);
    }
    $h1 = array('STT', $tg, 'Trạng thái');
    $h0 = array('', '', '');
    foreach ($m['chi_tieu'] as $ct) { $h1[] = $ct['ten'] . ($ct['don_vi'] ? ' (' . $ct['don_vi'] . ')' : ''); $h0[] = $groups[$ct['nhom']][0]; }
    $s2 = array($h0, $h1);
    $i = 0;
    foreach ($m['thon'] as $t) {
        $tid = (int)$t['id'];
        $tt = isset($m['ho_so'][$tid]) ? (int)$m['ho_so'][$tid]['trang_thai'] : 0;
        $row = array(++$i, $t['ten'], trang_thai_ho_so($tt)[0]);
        foreach ($m['chi_tieu'] as $ct) {
            $v = isset($m['values'][$tid][(int)$ct['id']]) ? $m['values'][$tid][(int)$ct['id']] : null;
            $row[] = $v ? (ChiTieu::isNumeric($ct['kieu']) ? ($v['so'] === null ? null : 0 + $v['so']) : (string)$v['chu']) : null;
        }
        $s2[] = $row;
    }
    $tot = array(array('v' => '', 's' => 't'), array('v' => 'TOÀN XÃ', 's' => 't'), array('v' => '', 's' => 't'));
    foreach ($m['chi_tieu'] as $ct) $tot[] = array('v' => isset($m['tong'][(int)$ct['id']]) ? round($m['tong'][(int)$ct['id']], 2) : null, 's' => 't');
    $s2[] = $tot;
    $widths = array(0 => 6, 1 => 26, 2 => 14);
    for ($j = 3; $j < count($h1); $j++) $widths[$j] = 16;
    audit('xuat_excel', 'Tổng hợp ' . ten_ky($ky));
    Xlsx::send('tong-hop-' . $xa['slug'] . '-' . $ky['nam'] . '-dot' . $ky['dot'] . '.xlsx', array(
        array('name' => 'Tổng hợp', 'rows' => $s1, 'widths' => array(22, 46, 16, 14, 18, 18, 22)),
        array('name' => 'Chi tiết theo ' . $tgl, 'rows' => $s2, 'header' => 2, 'freeze_cols' => 2, 'widths' => $widths),
    ));
}

$view = get('xem', 'chi_tieu');
$nhomSel = get('nhom', key($grouped));
if (!isset($grouped[$nhomSel])) $nhomSel = key($grouped);
$q = array('ky' => $ky['id'], 'pham_vi' => $chiDuyet ? 'duyet' : 'tat_ca');
admin_start('Tổng hợp toàn xã', null,
    ky_select($xa, $ky, array('xem' => $view, 'pham_vi' => $q['pham_vi'])) .
    '<a class="btn" href="?' . h(http_build_query(array_merge($q, array('xuat' => 'xlsx')))) . '">' . icon('download') . 'Xuất Excel</a><button class="btn" type="button" onclick="window.print()">' . icon('printer') . 'In</button>');
echo '<div class="card no-print"><div class="toolbar" style="margin:0"><span><b>' . so($c[4]) . '/' . so($c['tong']) . '</b> ' . h($tgl) . ' đã duyệt kỳ ' . h(ten_ky($ky)) . '.</span><span class="grow"></span>';
echo '<a class="btn btn-sm' . ($chiDuyet ? ' btn-primary' : '') . '" href="?' . h(http_build_query(array('ky' => $ky['id'], 'xem' => $view, 'pham_vi' => 'duyet', 'nhom' => $nhomSel))) . '">Chỉ hồ sơ đã duyệt</a>';
echo '<a class="btn btn-sm' . (!$chiDuyet ? ' btn-primary' : '') . '" href="?' . h(http_build_query(array('ky' => $ky['id'], 'xem' => $view, 'pham_vi' => 'tat_ca', 'nhom' => $nhomSel))) . '">Tính cả chưa duyệt</a></div></div>';
echo '<h2 class="print-only" style="display:none">Tổng hợp số liệu ' . h($tgl) . ' — ' . h($xa['ten']) . ' — ' . h(ten_ky($ky)) . '</h2>';
echo '<div class="tabs no-print"><a href="?' . h(http_build_query(array_merge($q, array('xem' => 'chi_tieu')))) . '"' . ($view === 'chi_tieu' ? ' class="on"' : '') . '>Theo chỉ tiêu</a><a href="?' . h(http_build_query(array_merge($q, array('xem' => 'bang', 'nhom' => $nhomSel)))) . '"' . ($view === 'bang' ? ' class="on"' : '') . '>Bảng chi tiết từng ' . h($tgl) . '</a></div>';

if ($view === 'bang') {
    echo '<div class="toolbar no-print">';
    foreach ($grouped as $g => $list) echo '<a class="btn btn-sm' . ($g === $nhomSel ? ' btn-primary' : '') . '" href="?' . h(http_build_query(array_merge($q, array('xem' => 'bang', 'nhom' => $g)))) . '">' . h($groups[$g][0]) . '</a>';
    echo '</div><div class="card flush"><div class="table-wrap"><table class="tbl"><thead><tr><th>' . h($tg) . '</th><th>Trạng thái</th>';
    foreach ($grouped[$nhomSel] as $ct) echo '<th class="' . (ChiTieu::isNumeric($ct['kieu']) ? 'num' : '') . '" style="white-space:normal;min-width:110px">' . h($ct['ten']) . ($ct['don_vi'] ? '<br><span style="font-weight:400">(' . h($ct['don_vi']) . ')</span>' : '') . '</th>';
    echo '</tr></thead><tbody>';
    foreach ($m['thon'] as $t) {
        $tid = (int)$t['id'];
        $tt = isset($m['ho_so'][$tid]) ? (int)$m['ho_so'][$tid]['trang_thai'] : 0;
        echo '<tr><td><a href="' . h(u('quan-tri/ho-so?thon=' . $tid . '&ky=' . $ky['id'])) . '"><b>' . h($t['ten']) . '</b></a></td><td>' . badge_ho_so($tt) . '</td>';
        foreach ($grouped[$nhomSel] as $ct) { $v = isset($m['values'][$tid][(int)$ct['id']]) ? $m['values'][$tid][(int)$ct['id']] : null; echo '<td class="' . (ChiTieu::isNumeric($ct['kieu']) ? 'num' : 'small') . '">' . h($cell($ct, $v)) . '</td>'; }
        echo '</tr>';
    }
    echo '</tbody><tfoot><tr><td>Toàn xã</td><td></td>';
    foreach ($grouped[$nhomSel] as $ct) echo '<td class="num">' . (isset($m['tong'][(int)$ct['id']]) ? so(round($m['tong'][(int)$ct['id']], 2)) . ($ct['tong_hop'] === 'tb' ? '<br><span class="small muted" style="font-weight:400">bình quân</span>' : '') : '') . '</td>';
    echo '</tr></tfoot></table></div></div>';
} else {
    foreach ($grouped as $g => $list) {
        $nums = array_filter($list, function ($ct) { return ChiTieu::isNumeric($ct['kieu']) && $ct['tong_hop'] !== 'khong'; });
        if (!$nums) continue;
        echo '<div class="card flush"><div class="card-head"><h2>' . h($groups[$g][0]) . '</h2></div><div class="table-wrap"><table class="tbl stack"><thead><tr><th>Chỉ tiêu</th><th class="num" style="width:18%">Toàn xã</th><th class="num" style="width:16%">Số ' . h($tgl) . ' có số liệu</th>' . ($kyTruoc ? '<th class="num" style="width:14%">Kỳ trước</th><th class="num" style="width:12%">Thay đổi</th>' : '') . '</tr></thead><tbody>';
        foreach ($nums as $ct) {
            $id = (int)$ct['id'];
            $now = isset($m['tong'][$id]) ? $m['tong'][$id] : null;
            $pv = $mt && isset($mt['tong'][$id]) ? $mt['tong'][$id] : null;
            $chg = '';
            if ($now !== null && $pv !== null && $pv != 0) { $pct = ($now - $pv) / abs($pv) * 100; $chg = '<span style="color:' . ($pct >= 0 ? 'var(--green)' : 'var(--red)') . '">' . ($pct >= 0 ? '+' : '') . so(round($pct, 1)) . '%</span>'; }
            echo '<tr><td data-l="Chỉ tiêu">' . h($ct['ten']) . ($ct['tong_hop'] === 'tb' ? ' <span class="small muted">(bình quân)</span>' : '') . '</td><td class="num" data-l="Toàn xã"><b>' . ($now !== null ? so(round($now, 2)) . ($ct['don_vi'] ? ' ' . h($ct['don_vi']) : '') : '<span class="muted">—</span>') . '</b></td><td class="num" data-l="Có số liệu">' . (int)$m['dem'][$id] . '/' . count($m['thon']) . '</td>';
            if ($kyTruoc) echo '<td class="num" data-l="Kỳ trước">' . ($pv !== null ? so(round($pv, 2)) : '—') . '</td><td class="num" data-l="Thay đổi">' . $chg . '</td>';
            echo '</tr>';
        }
        echo '</tbody></table></div></div>';
    }
}
echo '<style>@media print{.print-only{display:block!important}}</style>';
admin_end();
