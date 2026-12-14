<?php
namespace XaThongMinh;

use DB;

/** Nội dung trang xã: nét riêng/điểm đến, tin đời sống, sản phẩm OCOP, cơ sở – thiết chế, dự án. */
class NoiDung
{
    /** Cấu hình từng loại: tên, tên số nhiều, trường riêng (thuộc tính), có bản đồ không. */
    public static function types()
    {
        return array(
            'diem_den' => array(
                'ten' => 'Nét riêng – điểm đến', 'mot' => 'điểm đến', 'icon' => 'map', 'ban_do' => true, 'mau' => '#b12a32',
                'mo_ta' => 'Di tích, danh thắng, làng nghề, lễ hội, ẩm thực… làm nên bản sắc địa phương.',
                'thuoc_tinh' => array('phan_loai' => array('Phân loại', 'chon', array('Di tích lịch sử – văn hóa', 'Danh lam thắng cảnh', 'Làng nghề', 'Lễ hội', 'Ẩm thực, đặc sản', 'Nhân vật, truyền thống', 'Khác'))),
            ),
            'ocop' => array(
                'ten' => 'Sản phẩm OCOP', 'mot' => 'sản phẩm', 'icon' => 'shield', 'ban_do' => true, 'mau' => '#b45f06',
                'mo_ta' => 'Sản phẩm OCOP và đặc sản của xã, kèm chủ thể và nơi mua.',
                'thuoc_tinh' => array(
                    'so_sao' => array('Hạng sao OCOP', 'chon', array('3 sao', '4 sao', '5 sao', 'Đang đánh giá')),
                    'chu_the' => array('Chủ thể sản xuất', 'chu'), 'nam_cong_nhan' => array('Năm công nhận', 'chu'),
                    'so_quyet_dinh' => array('Số quyết định công nhận', 'chu'), 'gia_ban' => array('Giá bán tham khảo', 'chu'),
                    'lien_ket_mua' => array('Liên kết mua hàng (https://…)', 'url'),
                ),
            ),
            'du_an' => array(
                'ten' => 'Dự án – công trình', 'mot' => 'dự án', 'icon' => 'building', 'ban_do' => true, 'mau' => '#0068df',
                'mo_ta' => 'Công trình hạ tầng, dự án đầu tư trên địa bàn và tiến độ thực hiện.',
                'thuoc_tinh' => array(
                    'muc_tieu' => array('Mục tiêu, quy mô', 'van_ban'), 'chu_dau_tu' => array('Chủ đầu tư / đơn vị chủ trì', 'chu'),
                    'nguon_von' => array('Nguồn vốn', 'chu'), 'tong_muc_dau_tu' => array('Tổng mức đầu tư (đồng)', 'so'),
                    'tu_ngay' => array('Khởi công', 'ngay'), 'den_ngay' => array('Dự kiến hoàn thành', 'ngay'),
                ),
            ),
            'co_so' => array(
                'ten' => 'Cơ sở – thiết chế', 'mot' => 'cơ sở', 'icon' => 'home', 'ban_do' => true, 'mau' => '#2e7d32',
                'mo_ta' => 'Trường học, trạm y tế, chợ, nhà văn hóa, cơ quan… phục vụ người dân.',
                'thuoc_tinh' => array(
                    'phan_loai' => array('Loại cơ sở', 'chon', array('Trường học', 'Trạm y tế', 'Chợ', 'Nhà văn hóa', 'Cơ quan, đơn vị', 'Bưu điện', 'Thể thao, vui chơi', 'Cơ sở tôn giáo, tín ngưỡng', 'Khác')),
                    'email' => array('Email', 'chu'), 'dat_chuan' => array('Công nhận đạt chuẩn', 'chu'),
                ),
            ),
            'tin' => array(
                'ten' => 'Tin đời sống', 'mot' => 'tin', 'icon' => 'form', 'ban_do' => false, 'mau' => '#62717a',
                'mo_ta' => 'Tin hoạt động, gương người tốt việc tốt, thông báo của xã.',
                'thuoc_tinh' => array('ngay' => array('Ngày đăng', 'ngay')),
            ),
        );
    }

    public static function trangThaiDuAn()
    {
        return array('chuan_bi' => 'Chuẩn bị đầu tư', 'dang_thuc_hien' => 'Đang thực hiện', 'tam_dung' => 'Tạm dừng', 'hoan_thanh' => 'Hoàn thành');
    }

    public static function attrs(array $row)
    {
        $a = json_decode((string)$row['thuoc_tinh'], true);
        return is_array($a) ? $a : array();
    }

    public static function find($xaId, $id)
    {
        return DB::one('SELECT * FROM ' . DB::t('noi_dung') . ' WHERE id = ? AND xa_id = ?', array($id, $xaId));
    }

    public static function listPublic($xaId, $loai, $limit = 0)
    {
        $sql = 'SELECT * FROM ' . DB::t('noi_dung') . ' WHERE xa_id = ? AND loai = ? AND cong_khai = 1 ORDER BY noi_bat DESC, ' . ($loai === 'tin' ? 'ngay_tao DESC' : 'thu_tu, id') . ($limit ? ' LIMIT ' . (int)$limit : '');
        return DB::all($sql, array($xaId, $loai));
    }

    /** Tiến độ mới nhất của dự án. */
    public static function tienDo($id)
    {
        return DB::one('SELECT * FROM ' . DB::t('du_an_tien_do') . ' WHERE noi_dung_id = ? ORDER BY ngay DESC, id DESC LIMIT 1', array($id));
    }

    public static function gallery($id)
    {
        return DB::all('SELECT * FROM ' . DB::t('anh') . ' WHERE noi_dung_id = ? ORDER BY thu_tu, id', array($id));
    }

    public static function counts($xaId)
    {
        $c = array();
        foreach (DB::all('SELECT loai, COUNT(*) n FROM ' . DB::t('noi_dung') . ' WHERE xa_id = ? AND cong_khai = 1 GROUP BY loai', array($xaId)) as $r) $c[$r['loai']] = (int)$r['n'];
        return $c;
    }

    /** Đoạn văn từ nội dung thuần (giữ xuống dòng). */
    public static function paragraphs($text)
    {
        $out = '';
        foreach (preg_split("/\r?\n\s*\r?\n/", trim((string)$text)) as $p) if (trim($p) !== '') $out .= '<p>' . nl2br(h(trim($p))) . '</p>';
        return $out;
    }

    /** Điểm cho bản đồ (đã công khai, có tọa độ). */
    public static function mapPoints($xaId)
    {
        $types = self::types();
        $pts = array();
        foreach (DB::all('SELECT id, loai, tieu_de, tom_tat, anh, vi_do, kinh_do, thuoc_tinh FROM ' . DB::t('noi_dung') . ' WHERE xa_id = ? AND cong_khai = 1 AND vi_do IS NOT NULL AND kinh_do IS NOT NULL', array($xaId)) as $r) {
            if (empty($types[$r['loai']]['ban_do'])) continue;
            $a = self::attrs($r);
            $pts[] = array('id' => (int)$r['id'], 'loai' => $r['loai'], 'ten' => $r['tieu_de'], 'mo_ta' => mb_strimwidth((string)$r['tom_tat'], 0, 140, '…', 'UTF-8'),
                'phan_loai' => isset($a['phan_loai']) ? $a['phan_loai'] : '', 'lat' => (float)$r['vi_do'], 'lng' => (float)$r['kinh_do'],
                'anh' => $r['anh'] ? '/' . $r['anh'] : null, 'url' => u('noi-dung/' . $r['id']));
        }
        foreach (DB::all('SELECT id, ten, slug, vi_do, kinh_do FROM ' . DB::t('thon') . ' WHERE xa_id = ? AND trang_thai = 1 AND cong_khai = 1 AND vi_do IS NOT NULL AND kinh_do IS NOT NULL', array($xaId)) as $t) {
            $pts[] = array('id' => (int)$t['id'], 'loai' => 'thon', 'ten' => $t['ten'], 'mo_ta' => 'Nhà văn hóa ' . mb_strtolower(ten_goi_thon(), 'UTF-8'), 'phan_loai' => '', 'lat' => (float)$t['vi_do'], 'lng' => (float)$t['kinh_do'], 'anh' => null, 'url' => u('thon/' . $t['slug']));
        }
        return $pts;
    }
}
