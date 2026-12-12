<?php
namespace XaThongMinh;

use DB;

/**
 * Bộ chỉ tiêu số liệu thôn.
 * Bộ lõi lấy từ nghiệp vụ CSDL thôn xã Hương Sơn (Hà Tĩnh) — 7 nhóm số liệu theo kỳ.
 * Nhóm "Thông tin chung" của thôn (diện tích, lịch sử sáp nhập, nông thôn mới...) lưu trong hồ sơ thôn, không theo kỳ.
 * Mỗi xã ẩn được chỉ tiêu lõi không dùng và thêm chỉ tiêu riêng.
 *
 * kieu: so_nguyen | so_thap_phan | ty_le (%) | van_ban | van_ban_dai | lua_chon | dien_thoai
 * tong_hop: tong (cộng các thôn) | tb (bình quân các thôn có số liệu) | khong (không tổng hợp)
 */
class ChiTieu
{
    public static function groups()
    {
        return array(
            'can_bo' => array('Cán bộ thôn', 'Trưởng thôn, bí thư chi bộ và số điện thoại liên hệ'),
            'dan_so' => array('Dân số – lao động', 'Hộ, nhân khẩu, cơ cấu dân số và lao động'),
            'dat_dai' => array('Cơ cấu sử dụng đất', 'Diện tích theo loại đất'),
            'ha_tang' => array('Hạ tầng', 'Giao thông, thủy lợi, điện, chiếu sáng'),
            'kinh_te' => array('Kinh tế – thu nhập', 'Thu nhập và phân loại hộ'),
            'sxkd' => array('Sản xuất – kinh doanh', 'OCOP, hợp tác xã, doanh nghiệp, hộ kinh doanh'),
            'vhxh' => array('Văn hóa – xã hội', 'Văn hóa, an sinh, y tế, chuyển đổi số'),
            'bo_sung' => array('Chỉ tiêu bổ sung của xã', 'Chỉ tiêu riêng do xã định nghĩa'),
        );
    }

    public static function kieuList()
    {
        return array(
            'so_nguyen' => 'Số nguyên', 'so_thap_phan' => 'Số thập phân', 'ty_le' => 'Tỷ lệ (%)',
            'van_ban' => 'Chữ ngắn', 'van_ban_dai' => 'Đoạn văn', 'lua_chon' => 'Chọn trong danh sách', 'dien_thoai' => 'Số điện thoại',
        );
    }

    public static function isNumeric($kieu) { return in_array($kieu, array('so_nguyen', 'so_thap_phan', 'ty_le'), true); }

    public static function core()
    {
        $c = array();
        $add = function ($nhom, $ma, $ten, $kieu, $don_vi = null, $tong_hop = 'tong', $extra = array()) use (&$c) {
            $c[] = array_merge(array('nhom' => $nhom, 'ma' => $ma, 'ten' => $ten, 'kieu' => $kieu, 'don_vi' => $don_vi, 'tong_hop' => $tong_hop), $extra);
        };
        // Cán bộ thôn
        $add('can_bo', 'truong_thon', 'Trưởng thôn', 'van_ban', null, 'khong');
        $add('can_bo', 'truong_thon_sdt', 'Điện thoại trưởng thôn', 'dien_thoai', null, 'khong');
        $add('can_bo', 'bi_thu_chi_bo', 'Bí thư chi bộ', 'van_ban', null, 'khong');
        $add('can_bo', 'bi_thu_chi_bo_sdt', 'Điện thoại bí thư chi bộ', 'dien_thoai', null, 'khong');
        $add('can_bo', 'truong_ban_mat_tran', 'Trưởng ban công tác Mặt trận', 'van_ban', null, 'khong');
        // Dân số – lao động
        $add('dan_so', 'tong_so_ho', 'Tổng số hộ', 'so_nguyen', 'hộ');
        $add('dan_so', 'tong_nhan_khau', 'Tổng nhân khẩu', 'so_nguyen', 'người');
        $add('dan_so', 'ty_le_nam', 'Tỷ lệ nam', 'ty_le', '%', 'tb');
        $add('dan_so', 'ty_le_nu', 'Tỷ lệ nữ', 'ty_le', '%', 'tb');
        $add('dan_so', 'dan_toc', 'Thành phần dân tộc', 'van_ban', null, 'khong', array('goi_y' => 'Ví dụ: Kinh 100%'));
        $add('dan_so', 'so_dang_vien', 'Số đảng viên', 'so_nguyen', 'người');
        $add('dan_so', 'so_nguoi_cao_tuoi', 'Số người cao tuổi', 'so_nguyen', 'người');
        $add('dan_so', 'so_tre_em', 'Số trẻ em', 'so_nguyen', 'người');
        $add('dan_so', 'so_nguoi_khuyet_tat', 'Số người khuyết tật', 'so_nguyen', 'người');
        $add('dan_so', 'so_nguoi_do_tuoi_lao_dong', 'Số người trong độ tuổi lao động', 'so_nguyen', 'người');
        // Cơ cấu sử dụng đất (tỷ lệ % tự tính trên tổng 3 loại đất)
        $add('dat_dai', 'dat_nong_nghiep', 'Đất nông nghiệp', 'so_thap_phan', 'ha');
        $add('dat_dai', 'dat_phi_nong_nghiep', 'Đất phi nông nghiệp', 'so_thap_phan', 'ha');
        $add('dat_dai', 'dat_chua_su_dung', 'Đất chưa sử dụng', 'so_thap_phan', 'ha');
        $add('dat_dai', 'dien_tich_rung', 'Diện tích rừng', 'so_thap_phan', 'ha');
        // Hạ tầng
        $add('ha_tang', 'duong_be_tong_nong_thon', 'Đường bê tông nông thôn', 'so_thap_phan', 'km');
        $add('ha_tang', 'duong_be_tong_noi_dong', 'Đường bê tông nội đồng', 'so_thap_phan', 'km');
        $add('ha_tang', 'kenh_muong_be_tong', 'Kênh mương bê tông hóa', 'so_thap_phan', 'km');
        $add('ha_tang', 'duong_dien', 'Đường điện', 'so_thap_phan', 'km');
        $add('ha_tang', 'duong_chieu_sang', 'Đường chiếu sáng công cộng', 'so_thap_phan', 'km');
        // Kinh tế – thu nhập
        $add('kinh_te', 'thu_nhap_binh_quan', 'Thu nhập bình quân đầu người', 'so_thap_phan', 'triệu đồng/năm', 'tb');
        $add('kinh_te', 'so_ho_ngheo', 'Số hộ nghèo đa chiều', 'so_nguyen', 'hộ');
        $add('kinh_te', 'so_ho_can_ngheo', 'Số hộ cận nghèo', 'so_nguyen', 'hộ');
        $add('kinh_te', 'so_ho_trung_binh', 'Số hộ trung bình', 'so_nguyen', 'hộ');
        $add('kinh_te', 'so_ho_kha_tro_len', 'Số hộ khá trở lên', 'so_nguyen', 'hộ');
        // Sản xuất – kinh doanh
        $add('sxkd', 'so_san_pham_ocop', 'Số sản phẩm OCOP', 'so_nguyen', 'sản phẩm');
        $add('sxkd', 'so_htx', 'Số hợp tác xã', 'so_nguyen', 'HTX');
        $add('sxkd', 'so_doanh_nghiep', 'Số doanh nghiệp', 'so_nguyen', 'DN');
        $add('sxkd', 'so_ho_kinh_doanh', 'Số hộ kinh doanh', 'so_nguyen', 'hộ');
        $add('sxkd', 'so_mo_hinh_tieu_bieu', 'Số mô hình kinh tế tiêu biểu', 'so_nguyen', 'mô hình');
        $add('sxkd', 'mo_hinh_tieu_bieu', 'Mô tả mô hình kinh tế tiêu biểu', 'van_ban_dai', null, 'khong');
        // Văn hóa – xã hội
        $add('vhxh', 'so_gia_dinh_van_hoa', 'Số gia đình văn hóa', 'so_nguyen', 'hộ');
        $add('vhxh', 'ty_le_bhxh', 'Tỷ lệ người dân tham gia BHXH', 'ty_le', '%', 'tb');
        $add('vhxh', 'ty_le_bhyt', 'Tỷ lệ tham gia BHYT', 'ty_le', '%', 'tb');
        $add('vhxh', 'ty_le_lao_dong_qua_dao_tao', 'Tỷ lệ lao động qua đào tạo', 'ty_le', '%', 'tb');
        $add('vhxh', 'so_nguoi_co_cong', 'Số người có công', 'so_nguyen', 'người');
        $add('vhxh', 'so_nguoi_huu_tri', 'Số người hưởng lương hưu', 'so_nguyen', 'người');
        $add('vhxh', 'so_nguoi_bao_tro_xa_hoi', 'Số người hưởng bảo trợ xã hội', 'so_nguyen', 'người');
        $add('vhxh', 'so_nguoi_ban_cong_tac_mt', 'Số người trong Ban công tác Mặt trận', 'so_nguyen', 'người');
        $add('vhxh', 'so_diem_vui_choi', 'Số điểm vui chơi, sinh hoạt cộng đồng', 'so_nguyen', 'điểm');
        $add('vhxh', 'so_di_tich', 'Số di tích cấp tỉnh, quốc gia', 'so_nguyen', 'di tích');
        $add('vhxh', 'ty_le_kham_suc_khoe', 'Tỷ lệ người dân được khám sức khỏe', 'ty_le', '%', 'tb');
        $add('vhxh', 'ty_le_dich_vu_cong_so', 'Tỷ lệ sử dụng ứng dụng công dân số, dịch vụ công trực tuyến', 'ty_le', '%', 'tb');
        $add('vhxh', 'ty_le_dien_thoai_thong_minh', 'Tỷ lệ người dân dùng điện thoại thông minh', 'ty_le', '%', 'tb');
        $add('vhxh', 'xep_loai_cuoi_nam', 'Xếp loại thôn cuối năm', 'lua_chon', null, 'khong', array('lua_chon' => array(
            'Hoàn thành xuất sắc nhiệm vụ', 'Hoàn thành tốt nhiệm vụ', 'Hoàn thành nhiệm vụ', 'Không hoàn thành nhiệm vụ',
        )));
        return $c;
    }

    /** Danh sách chỉ tiêu đang dùng của một xã (lõi chưa ẩn + chỉ tiêu riêng đang bật), theo thứ tự nhóm. */
    public static function forXa($xaId, $includeHidden = false)
    {
        $rows = DB::all(
            'SELECT c.*, (a.chi_tieu_id IS NOT NULL) AS bi_an FROM ' . DB::t('chi_tieu') . ' c
             LEFT JOIN ' . DB::t('chi_tieu_an') . ' a ON a.chi_tieu_id = c.id AND a.xa_id = ?
             WHERE (c.xa_id IS NULL OR c.xa_id = ?) AND c.kich_hoat = 1
             ORDER BY c.thu_tu, c.id',
            array($xaId, $xaId)
        );
        $order = array_flip(array_keys(self::groups()));
        $out = array();
        foreach ($rows as $r) {
            if (!$includeHidden && $r['bi_an']) continue;
            if (!isset($order[$r['nhom']])) $r['nhom'] = 'bo_sung';
            $out[] = $r;
        }
        usort($out, function ($a, $b) use ($order) {
            $g = $order[$a['nhom']] - $order[$b['nhom']];
            if ($g) return $g;
            $x = ($a['xa_id'] === null ? 0 : 1) - ($b['xa_id'] === null ? 0 : 1);
            if ($x) return $x;
            return $a['thu_tu'] - $b['thu_tu'] ?: $a['id'] - $b['id'];
        });
        return $out;
    }

    /** Nhóm danh sách chỉ tiêu theo mã nhóm. */
    public static function grouped(array $list)
    {
        $g = array();
        foreach (self::groups() as $k => $v) $g[$k] = array();
        foreach ($list as $c) $g[$c['nhom']][] = $c;
        return array_filter($g);
    }

    /** Chuẩn hóa giá trị người dùng nhập. Trả về [so, chu, loi]. */
    public static function normalize(array $c, $raw)
    {
        $raw = is_string($raw) ? trim($raw) : '';
        if ($raw === '') return array(null, null, $c['bat_buoc'] ? 'Bắt buộc nhập' : null);
        if (self::isNumeric($c['kieu'])) {
            $v = parse_so($raw);
            if ($v === false) return array(null, null, 'Phải là số');
            if ($v < 0) return array(null, null, 'Không được âm');
            if ($c['kieu'] === 'so_nguyen' && floor($v) != $v) return array(null, null, 'Phải là số nguyên');
            if ($c['kieu'] === 'ty_le' && $v > 100) return array(null, null, 'Tỷ lệ không quá 100%');
            return array($v, null, null);
        }
        if ($c['kieu'] === 'lua_chon') {
            $opts = self::options($c);
            if ($opts && !in_array($raw, $opts, true)) return array(null, null, 'Giá trị không có trong danh sách');
        }
        if ($c['kieu'] === 'dien_thoai' && !preg_match('/^[0-9+().\s-]{6,20}$/', $raw)) return array(null, null, 'Số điện thoại không hợp lệ');
        $max = $c['kieu'] === 'van_ban_dai' ? 4000 : 255;
        return array(null, mb_substr($raw, 0, $max), null);
    }

    public static function options(array $c)
    {
        return array_values(array_filter(array_map('trim', preg_split('/\r?\n/', (string)$c['lua_chon']))));
    }

    /** Hiển thị giá trị đã lưu. */
    public static function display(array $c, $so, $chu)
    {
        if (self::isNumeric($c['kieu'])) {
            if ($so === null || $so === '') return '';
            return so($so) . ($c['don_vi'] ? ' ' . $c['don_vi'] : '');
        }
        return (string)$chu;
    }

    /** Giá trị thô để điền lại vào ô nhập. */
    public static function inputValue(array $c, $so, $chu)
    {
        if (self::isNumeric($c['kieu'])) return ($so === null || $so === '') ? '' : so($so);
        return (string)$chu;
    }
}
