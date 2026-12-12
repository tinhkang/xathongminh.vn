<?php
/** Xã tự tải bản sao lưu toàn bộ dữ liệu của mình (Excel nhiều trang). */
use XaThongMinh\ChiTieu;
use XaThongMinh\Xlsx;

require __DIR__ . '/_common.php';
Auth::require(array('xa', 'he_thong'));
$xa = current_xa();
$tg = ten_goi_thon();
if (is_post()) {
    csrf_check();
    $groups = ChiTieu::groups();
    $sheets = array();
    $t = array(array('ID', 'Tên', 'Đường dẫn', 'Diện tích (ha)', 'Mức độ NTM', 'Số tổ liên gia', 'Nhà văn hóa', 'Vị trí tiếp giáp', 'Lịch sử sáp nhập', 'Vĩ độ', 'Kinh độ', 'Đang sử dụng'));
    foreach (DB::all('SELECT * FROM ' . DB::t('thon') . ' WHERE xa_id = ? ORDER BY thu_tu, id', array($xa['id'])) as $r) {
        $ntm = muc_do_ntm_list();
        $t[] = array((int)$r['id'], $r['ten'], $r['slug'], $r['dien_tich'] === null ? null : 0 + $r['dien_tich'], $r['muc_do_ntm'] !== null && isset($ntm[(int)$r['muc_do_ntm']]) ? $ntm[(int)$r['muc_do_ntm']] : '', $r['so_to_lien_gia'] === null ? null : (int)$r['so_to_lien_gia'], (string)$r['nha_van_hoa'], (string)$r['vi_tri_tiep_giap'], (string)$r['lich_su_sap_nhap'], $r['vi_do'] === null ? null : 0 + $r['vi_do'], $r['kinh_do'] === null ? null : 0 + $r['kinh_do'], (int)$r['trang_thai'] === 1 ? 'Có' : 'Không');
    }
    $sheets[] = array('name' => 'Danh sách ' . $tg, 'rows' => $t, 'header' => 1, 'widths' => array(7, 26, 18, 12, 24, 10, 26, 30, 40, 12, 12, 10));
    $ct = ChiTieu::forXa($xa['id'], true);
    $rows = array(array('Kỳ', $tg, 'Trạng thái', 'Nhóm', 'Chỉ tiêu', 'Đơn vị', 'Giá trị', 'Cập nhật lúc'));
    $ctById = array(); foreach ($ct as $c) $ctById[(int)$c['id']] = $c;
    $all = DB::all('SELECT k.nam, k.dot, t.ten, h.trang_thai, g.chi_tieu_id, g.so, g.chu, g.ngay_cap_nhat FROM ' . DB::t('gia_tri') . ' g JOIN ' . DB::t('ho_so') . ' h ON h.id = g.ho_so_id JOIN ' . DB::t('ky') . ' k ON k.id = h.ky_id JOIN ' . DB::t('thon') . ' t ON t.id = h.thon_id WHERE h.xa_id = ? ORDER BY k.nam, k.dot, t.thu_tu, t.ten, g.chi_tieu_id', array($xa['id']));
    foreach ($all as $r) {
        $c = isset($ctById[(int)$r['chi_tieu_id']]) ? $ctById[(int)$r['chi_tieu_id']] : null;
        if (!$c) $c = DB::one('SELECT * FROM ' . DB::t('chi_tieu') . ' WHERE id = ?', array($r['chi_tieu_id']));
        if (!$c) continue;
        $rows[] = array(ten_ky($r), $r['ten'], trang_thai_ho_so($r['trang_thai'])[0], isset($groups[$c['nhom']]) ? $groups[$c['nhom']][0] : $c['nhom'], $c['ten'], (string)$c['don_vi'], ChiTieu::isNumeric($c['kieu']) ? ($r['so'] === null ? null : 0 + $r['so']) : (string)$r['chu'], ngay($r['ngay_cap_nhat'], true));
    }
    $sheets[] = array('name' => 'Số liệu các kỳ', 'rows' => $rows, 'header' => 1, 'widths' => array(24, 24, 14, 22, 46, 14, 20, 17));
    $cb = array(array('Họ tên', 'Chức vụ', 'Đơn vị', 'Khối', 'Điện thoại', 'Email', 'Lãnh đạo', 'Lĩnh vực', 'Công khai'));
    foreach (DB::all('SELECT * FROM ' . DB::t('can_bo') . ' WHERE xa_id = ? ORDER BY thu_tu, id', array($xa['id'])) as $r) $cb[] = array($r['ho_ten'], $r['chuc_vu'], (string)$r['don_vi'], khoi_list()[$r['khoi']], (string)$r['dien_thoai'], (string)$r['email'], $r['lanh_dao'] ? 'x' : '', (string)$r['linh_vuc'], $r['cong_khai'] ? 'Có' : 'Không');
    $sheets[] = array('name' => 'Danh bạ cán bộ', 'rows' => $cb, 'header' => 1, 'widths' => array(24, 36, 28, 18, 14, 24, 9, 30, 9));
    $gy = array(array('Mã', 'Ngày gửi', 'Loại', 'Tiêu đề', 'Nội dung', $tg, 'Người gửi', 'Liên hệ', 'Trạng thái', 'Phản hồi'));
    foreach (DB::all('SELECT g.*, t.ten ten_thon FROM ' . DB::t('gop_y') . ' g LEFT JOIN ' . DB::t('thon') . ' t ON t.id = g.thon_id WHERE g.xa_id = ? ORDER BY g.id', array($xa['id'])) as $r) $gy[] = array($r['ma'], ngay($r['ngay_gui'], true), array(1 => 'Góp ý', 2 => 'Kiến nghị', 3 => 'Phản ánh')[(int)$r['loai']], $r['tieu_de'], $r['noi_dung'], (string)$r['ten_thon'], (string)$r['ho_ten'], (string)$r['lien_he'], array('Mới', 'Đang xử lý', 'Đã xử lý')[(int)$r['trang_thai']], (string)$r['phan_hoi']);
    $sheets[] = array('name' => 'Hòm thư góp ý', 'rows' => $gy, 'header' => 1, 'widths' => array(11, 16, 11, 30, 60, 18, 18, 18, 12, 50));
    audit('sao_luu', 'Tải bản sao lưu dữ liệu');
    Xlsx::send('sao-luu-' . $xa['slug'] . '-' . date('Ymd-His') . '.xlsx', $sheets);
}
admin_start('Sao lưu dữ liệu');
echo '<div class="card" style="max-width:720px"><h2>Tải bản sao lưu dữ liệu của xã</h2><p>Tệp Excel gồm: danh sách ' . h(ten_goi_thon(true)) . ' và thông tin chung, toàn bộ số liệu các kỳ (kèm trạng thái duyệt), danh bạ cán bộ, hòm thư góp ý.</p><p class="muted small">Nên tải định kỳ (ví dụ cuối mỗi kỳ) và lưu tại máy của xã. Tệp chứa thông tin liên hệ của người dân — chỉ lưu nơi an toàn, không chia sẻ công khai. Mỗi lần tải được ghi vào nhật ký.</p>';
echo '<form method="post">' . csrf_field() . '<button class="btn btn-primary" type="submit">' . icon('download') . 'Tải bản sao lưu (.xlsx)</button></form></div>';
admin_end();
