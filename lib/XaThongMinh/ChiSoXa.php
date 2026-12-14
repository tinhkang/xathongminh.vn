<?php
namespace XaThongMinh;

use DB;

/**
 * Số liệu cấp xã theo kỳ — danh mục lấy từ XaChiTieu của hệ thống Hương Sơn.
 * tu_thon: mã chỉ tiêu thôn để gợi ý số tổng hợp từ các thôn đã duyệt (xã vẫn quyết định giá trị cuối cùng).
 */
class ChiSoXa
{
    public static function groups()
    {
        return array(
            'tong_quan' => 'Tổng quan dân cư', 'an_sinh' => 'An sinh xã hội', 'kinh_te' => 'Kinh tế',
            'giao_duc' => 'Giáo dục', 'y_te' => 'Y tế', 'moi_truong' => 'Môi trường', 'phuc_vu' => 'Phục vụ người dân',
        );
    }

    public static function all()
    {
        $c = array();
        $add = function ($ma, $nhom, $ten, $don_vi, $tu_thon = null, $ty_le = false) use (&$c) {
            $c[$ma] = array('ma' => $ma, 'nhom' => $nhom, 'ten' => $ten, 'don_vi' => $don_vi, 'tu_thon' => $tu_thon, 'ty_le' => $ty_le);
        };
        $add('DAN_SO', 'tong_quan', 'Dân số', 'người', 'tong_nhan_khau');
        $add('SO_HO', 'tong_quan', 'Số hộ gia đình', 'hộ', 'tong_so_ho');
        $add('LAO_DONG', 'tong_quan', 'Người trong độ tuổi lao động', 'người', 'so_nguoi_do_tuoi_lao_dong');
        $add('HO_NGHEO', 'an_sinh', 'Số hộ nghèo đa chiều', 'hộ', 'so_ho_ngheo');
        $add('HO_CAN_NGHEO', 'an_sinh', 'Số hộ cận nghèo', 'hộ', 'so_ho_can_ngheo');
        $add('THU_NHAP', 'kinh_te', 'Thu nhập bình quân đầu người', 'triệu đồng/người/năm', 'thu_nhap_binh_quan');
        $add('DOANH_NGHIEP', 'kinh_te', 'Doanh nghiệp đang hoạt động', 'doanh nghiệp', 'so_doanh_nghiep');
        $add('HTX', 'kinh_te', 'Hợp tác xã đang hoạt động', 'HTX', 'so_htx');
        $add('SAN_PHAM_OCOP', 'kinh_te', 'Sản phẩm OCOP', 'sản phẩm', 'so_san_pham_ocop');
        $add('HOC_SINH', 'giao_duc', 'Học sinh', 'học sinh');
        $add('GIAO_VIEN', 'giao_duc', 'Giáo viên', 'người');
        $add('BAC_SI', 'y_te', 'Bác sĩ', 'người');
        $add('NV_Y_TE', 'y_te', 'Nhân viên y tế', 'người');
        $add('BHYT', 'y_te', 'Tỷ lệ tham gia BHYT', '%', 'ty_le_bhyt', true);
        $add('THU_GOM_RAC', 'moi_truong', 'Tỷ lệ rác thải được thu gom, xử lý', '%', null, true);
        $add('NUOC_TAP_TRUNG', 'moi_truong', 'Tỷ lệ dân dùng nước tập trung theo quy chuẩn', '%', null, true);
        $add('HO_SO_TIEP_NHAN', 'phuc_vu', 'Hồ sơ thủ tục hành chính tiếp nhận', 'hồ sơ');
        $add('HO_SO_GIAI_QUYET', 'phuc_vu', 'Hồ sơ đã giải quyết', 'hồ sơ');
        $add('HO_SO_TRUOC_HAN', 'phuc_vu', 'Hồ sơ giải quyết trước hạn', 'hồ sơ');
        $add('HO_SO_DUNG_HAN', 'phuc_vu', 'Hồ sơ giải quyết đúng hạn', 'hồ sơ');
        $add('HO_SO_QUA_HAN', 'phuc_vu', 'Hồ sơ giải quyết quá hạn', 'hồ sơ');
        $add('TY_LE_SO_HOA', 'phuc_vu', 'Tỷ lệ số hóa hồ sơ', '%', null, true);
        return $c;
    }

    /** Giá trị đã nhập của một kỳ: [ma => row]. */
    public static function values($xaId, $kyId)
    {
        $out = array();
        foreach (DB::all('SELECT * FROM ' . DB::t('xa_so_lieu') . ' WHERE xa_id = ? AND ky_id = ?', array($xaId, $kyId)) as $r) $out[$r['ma']] = $r;
        return $out;
    }

    /** Kỳ mới nhất có số liệu cấp xã. */
    public static function kyMoiNhat($xaId)
    {
        return DB::one('SELECT k.* FROM ' . DB::t('ky') . ' k WHERE k.xa_id = ? AND EXISTS (SELECT 1 FROM ' . DB::t('xa_so_lieu') . ' s WHERE s.ky_id = k.id AND s.so IS NOT NULL) ORDER BY k.nam DESC, k.dot DESC LIMIT 1', array($xaId));
    }

    /** Tỷ lệ giải quyết trước và đúng hạn (%), null nếu thiếu số liệu. */
    public static function tyLeDungHan(array $v)
    {
        $g = isset($v['HO_SO_GIAI_QUYET']) ? (float)$v['HO_SO_GIAI_QUYET']['so'] : 0;
        if ($g <= 0) return null;
        $ok = (isset($v['HO_SO_TRUOC_HAN']) ? (float)$v['HO_SO_TRUOC_HAN']['so'] : 0) + (isset($v['HO_SO_DUNG_HAN']) ? (float)$v['HO_SO_DUNG_HAN']['so'] : 0);
        if ($ok <= 0 && !isset($v['HO_SO_QUA_HAN'])) return null;
        return min(100, round($ok / $g * 100, 1));
    }
}
