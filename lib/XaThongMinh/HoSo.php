<?php
namespace XaThongMinh;

use DB;

/**
 * Hồ sơ số liệu của một thôn trong một kỳ và quy trình: thôn nhập → gửi → xã duyệt / yêu cầu bổ sung.
 * Trạng thái: 0 chưa cập nhật, 1 đang cập nhật, 2 chờ duyệt, 3 cần bổ sung, 4 đã duyệt.
 */
class HoSo
{
    const CHUA = 0, DANG = 1, CHO_DUYET = 2, BO_SUNG = 3, DA_DUYET = 4;

    /* ---------- Kỳ ---------- */

    public static function kyList($xaId)
    {
        return DB::all('SELECT * FROM ' . DB::t('ky') . ' WHERE xa_id = ? ORDER BY nam DESC, dot DESC', array($xaId));
    }

    public static function ky($xaId, $kyId)
    {
        return DB::one('SELECT * FROM ' . DB::t('ky') . ' WHERE id = ? AND xa_id = ?', array($kyId, $xaId));
    }

    /** Kỳ mặc định: kỳ đang mở gần nhất; nếu chưa có kỳ nào thì tự tạo kỳ hiện tại. */
    public static function kyHienTai($xaId)
    {
        $k = DB::one('SELECT * FROM ' . DB::t('ky') . ' WHERE xa_id = ? AND trang_thai = 1 ORDER BY nam DESC, dot DESC LIMIT 1', array($xaId));
        if ($k) return $k;
        $k = DB::one('SELECT * FROM ' . DB::t('ky') . ' WHERE xa_id = ? ORDER BY nam DESC, dot DESC LIMIT 1', array($xaId));
        if ($k) return $k;
        return self::taoKy($xaId, (int)date('Y'), (int)date('n') <= 6 ? 1 : 2);
    }

    public static function taoKy($xaId, $nam, $dot, $hanNop = null)
    {
        $id = DB::val('SELECT id FROM ' . DB::t('ky') . ' WHERE xa_id = ? AND nam = ? AND dot = ?', array($xaId, $nam, $dot));
        if (!$id) $id = DB::insert('ky', array('xa_id' => $xaId, 'nam' => $nam, 'dot' => $dot, 'han_nop' => $hanNop, 'trang_thai' => 1, 'ngay_tao' => now()));
        return self::ky($xaId, $id);
    }

    /** Kỳ liền trước (theo năm/đợt). */
    public static function kyTruoc(array $ky)
    {
        return DB::one('SELECT * FROM ' . DB::t('ky') . ' WHERE xa_id = ? AND (nam < ? OR (nam = ? AND dot < ?)) ORDER BY nam DESC, dot DESC LIMIT 1', array($ky['xa_id'], $ky['nam'], $ky['nam'], $ky['dot']));
    }

    /* ---------- Hồ sơ ---------- */

    public static function get($kyId, $thonId, $create = true)
    {
        $h = DB::one('SELECT * FROM ' . DB::t('ho_so') . ' WHERE ky_id = ? AND thon_id = ?', array($kyId, $thonId));
        if ($h || !$create) return $h;
        $xaId = DB::val('SELECT xa_id FROM ' . DB::t('thon') . ' WHERE id = ?', array($thonId));
        DB::query('INSERT IGNORE INTO ' . DB::t('ho_so') . ' (xa_id, ky_id, thon_id, trang_thai, ngay_cap_nhat) VALUES (?,?,?,0,?)', array($xaId, $kyId, $thonId, now()));
        return DB::one('SELECT * FROM ' . DB::t('ho_so') . ' WHERE ky_id = ? AND thon_id = ?', array($kyId, $thonId));
    }

    public static function byId($id, $xaId)
    {
        return DB::one('SELECT * FROM ' . DB::t('ho_so') . ' WHERE id = ? AND xa_id = ?', array($id, $xaId));
    }

    /** Giá trị đã lưu: [chi_tieu_id => ['so'=>, 'chu'=>]] */
    public static function values($hoSoId)
    {
        $out = array();
        foreach (DB::all('SELECT chi_tieu_id, so, chu FROM ' . DB::t('gia_tri') . ' WHERE ho_so_id = ?', array($hoSoId)) as $r) $out[(int)$r['chi_tieu_id']] = $r;
        return $out;
    }

    /** Giá trị của kỳ liền trước có số liệu (để so sánh khi nhập/duyệt). */
    public static function previousValues(array $ky, $thonId)
    {
        $h = DB::one(
            'SELECT h.id FROM ' . DB::t('ho_so') . ' h JOIN ' . DB::t('ky') . ' k ON k.id = h.ky_id
             WHERE h.thon_id = ? AND (k.nam < ? OR (k.nam = ? AND k.dot < ?)) AND EXISTS (SELECT 1 FROM ' . DB::t('gia_tri') . ' g WHERE g.ho_so_id = h.id)
             ORDER BY k.nam DESC, k.dot DESC LIMIT 1',
            array($thonId, $ky['nam'], $ky['nam'], $ky['dot'])
        );
        return $h ? self::values($h['id']) : array();
    }

    /** Ai được sửa số liệu hồ sơ này? */
    public static function canEdit(array $hoSo, array $ky, array $user)
    {
        if ((int)$ky['trang_thai'] !== 1) return false;
        $tt = (int)$hoSo['trang_thai'];
        if ($user['vai_tro'] === 'thon') return (int)$user['thon_id'] === (int)$hoSo['thon_id'] && in_array($tt, array(self::CHUA, self::DANG, self::BO_SUNG), true);
        return $tt !== self::DA_DUYET; // cán bộ xã sửa được cả khi đang chờ duyệt; đã duyệt thì phải mở lại
    }

    /**
     * Lưu giá trị nhập. $input: [chi_tieu_id => chuỗi]. Trả về [số ô thay đổi, lỗi theo chi_tieu_id].
     * Chỉ ghi các ô hợp lệ; ô lỗi giữ nguyên giá trị cũ.
     */
    public static function save(array $hoSo, array $chiTieuList, array $input, $userId)
    {
        $old = self::values($hoSo['id']);
        $errors = array();
        $changed = 0;
        $t = now();
        DB::begin();
        try {
            foreach ($chiTieuList as $c) {
                $cid = (int)$c['id'];
                if (!array_key_exists($cid, $input)) continue;
                // Ô bắt buộc chỉ kiểm tra khi gửi duyệt (missingRequired); lúc lưu nháp cho phép để trống.
                list($so, $chu, $err) = ChiTieu::normalize(array_merge($c, array('bat_buoc' => 0)), $input[$cid]);
                if ($err) { $errors[$cid] = $err; continue; }
                $o = isset($old[$cid]) ? $old[$cid] : null;
                $oldDisp = $o ? ChiTieu::display($c, $o['so'], $o['chu']) : '';
                $newDisp = ChiTieu::display($c, $so, $chu);
                if ($oldDisp === $newDisp) continue;
                if ($so === null && $chu === null) {
                    DB::exec('DELETE FROM ' . DB::t('gia_tri') . ' WHERE ho_so_id = ? AND chi_tieu_id = ?', array($hoSo['id'], $cid));
                } else {
                    DB::query('INSERT INTO ' . DB::t('gia_tri') . ' (ho_so_id, chi_tieu_id, so, chu, ngay_cap_nhat, nguoi_cap_nhat) VALUES (?,?,?,?,?,?)
                        ON DUPLICATE KEY UPDATE so = VALUES(so), chu = VALUES(chu), ngay_cap_nhat = VALUES(ngay_cap_nhat), nguoi_cap_nhat = VALUES(nguoi_cap_nhat)',
                        array($hoSo['id'], $cid, $so, $chu, $t, $userId));
                }
                DB::insert('lich_su', array(
                    'xa_id' => $hoSo['xa_id'], 'thon_id' => $hoSo['thon_id'], 'ho_so_id' => $hoSo['id'], 'loai' => 'gia_tri',
                    'truong' => mb_substr($c['ten'], 0, 160), 'cu' => $oldDisp, 'moi' => $newDisp, 'tai_khoan_id' => $userId, 'thoi_gian' => $t,
                ));
                $changed++;
            }
            if ($changed) {
                $tt = (int)$hoSo['trang_thai'] === self::CHUA ? self::DANG : (int)$hoSo['trang_thai'];
                DB::update('ho_so', array('trang_thai' => $tt, 'ngay_cap_nhat' => $t, 'nguoi_cap_nhat' => $userId), 'id = ?', array($hoSo['id']));
            }
            DB::commit();
        } catch (\Exception $e) { DB::rollback(); throw $e; }
        return array($changed, $errors);
    }

    /** Kiểm tra chỉ tiêu bắt buộc trước khi gửi. Trả về danh sách tên chỉ tiêu còn thiếu. */
    public static function missingRequired(array $hoSo, array $chiTieuList)
    {
        $vals = self::values($hoSo['id']);
        $miss = array();
        foreach ($chiTieuList as $c) if ($c['bat_buoc'] && !isset($vals[(int)$c['id']])) $miss[] = $c['ten'];
        return $miss;
    }

    /**
     * Chuyển trạng thái. $action: gui | duyet | tra_lai | mo_lai. Trả về [ok, thông báo].
     */
    public static function transition(array $hoSo, array $ky, $action, array $user, $note = '')
    {
        $tt = (int)$hoSo['trang_thai'];
        $isXa = in_array($user['vai_tro'], array('xa', 'he_thong'), true);
        $note = trim((string)$note);
        $data = array('ngay_cap_nhat' => now(), 'nguoi_cap_nhat' => $user['id']);
        if ((int)$ky['trang_thai'] !== 1) return array(false, 'Kỳ đã khóa, không thay đổi được trạng thái.');
        switch ($action) {
            case 'gui':
                if (!in_array($tt, array(self::CHUA, self::DANG, self::BO_SUNG), true)) return array(false, 'Hồ sơ không ở trạng thái gửi được.');
                if ($user['vai_tro'] === 'thon' && (int)$user['thon_id'] !== (int)$hoSo['thon_id']) return array(false, 'Không có quyền.');
                if (!DB::val('SELECT COUNT(*) FROM ' . DB::t('gia_tri') . ' WHERE ho_so_id = ?', array($hoSo['id']))) return array(false, 'Chưa có số liệu nào để gửi.');
                $data += array('trang_thai' => self::CHO_DUYET, 'nguoi_gui' => $user['id'], 'ngay_gui' => now());
                $label = 'Gửi xã duyệt';
                break;
            case 'duyet':
                if (!$isXa) return array(false, 'Chỉ cán bộ xã được duyệt.');
                if (!in_array($tt, array(self::CHO_DUYET, self::DANG, self::BO_SUNG), true)) return array(false, 'Hồ sơ không ở trạng thái duyệt được.');
                if (!DB::val('SELECT COUNT(*) FROM ' . DB::t('gia_tri') . ' WHERE ho_so_id = ?', array($hoSo['id']))) return array(false, 'Chưa có số liệu nào để duyệt.');
                $data += array('trang_thai' => self::DA_DUYET, 'nguoi_duyet' => $user['id'], 'ngay_duyet' => now(), 'ghi_chu_xu_ly' => $note !== '' ? $note : null);
                $label = 'Duyệt số liệu';
                break;
            case 'tra_lai':
                if (!$isXa) return array(false, 'Chỉ cán bộ xã được yêu cầu bổ sung.');
                if (!in_array($tt, array(self::CHO_DUYET, self::DA_DUYET), true)) return array(false, 'Hồ sơ không ở trạng thái trả lại được.');
                if ($note === '') return array(false, 'Vui lòng ghi rõ nội dung cần bổ sung để thôn biết sửa.');
                $data += array('trang_thai' => self::BO_SUNG, 'ghi_chu_xu_ly' => $note, 'nguoi_duyet' => null, 'ngay_duyet' => null);
                $label = 'Yêu cầu bổ sung';
                break;
            case 'mo_lai':
                if (!$isXa) return array(false, 'Chỉ cán bộ xã được mở lại.');
                if ($tt !== self::DA_DUYET) return array(false, 'Chỉ mở lại hồ sơ đã duyệt.');
                $data += array('trang_thai' => self::DANG, 'nguoi_duyet' => null, 'ngay_duyet' => null);
                $label = 'Mở lại để chỉnh sửa';
                break;
            default:
                return array(false, 'Thao tác không hợp lệ.');
        }
        // Chặn bấm đúp/2 người cùng xử lý: chỉ cập nhật khi trạng thái chưa đổi.
        $n = DB::update('ho_so', $data, 'id = ? AND trang_thai = ?', array($hoSo['id'], $tt));
        if (!$n) return array(false, 'Hồ sơ vừa được người khác cập nhật. Vui lòng tải lại trang.');
        DB::insert('lich_su', array(
            'xa_id' => $hoSo['xa_id'], 'thon_id' => $hoSo['thon_id'], 'ho_so_id' => $hoSo['id'], 'loai' => 'trang_thai',
            'truong' => $label, 'cu' => (string)$tt, 'moi' => (string)$data['trang_thai'] . ($note !== '' ? '|' . $note : ''), 'tai_khoan_id' => $user['id'], 'thoi_gian' => now(),
        ));
        return array(true, $label . ' thành công.');
    }

    /** Lịch sử của hồ sơ. */
    public static function history($hoSoId, $limit = 200)
    {
        return DB::all('SELECT l.*, t.ho_ten FROM ' . DB::t('lich_su') . ' l LEFT JOIN ' . DB::t('tai_khoan') . ' t ON t.id = l.tai_khoan_id WHERE l.ho_so_id = ? ORDER BY l.id DESC LIMIT ' . (int)$limit, array($hoSoId));
    }

    /** Thống kê trạng thái theo kỳ: [tt => số thôn]. Thôn chưa có hồ sơ tính là 0. */
    public static function statusCounts($xaId, $kyId)
    {
        $total = (int)DB::val('SELECT COUNT(*) FROM ' . DB::t('thon') . ' WHERE xa_id = ? AND trang_thai = 1', array($xaId));
        $c = array(0 => 0, 1 => 0, 2 => 0, 3 => 0, 4 => 0);
        $rows = DB::all('SELECT h.trang_thai, COUNT(*) n FROM ' . DB::t('ho_so') . ' h JOIN ' . DB::t('thon') . ' t ON t.id = h.thon_id AND t.trang_thai = 1 WHERE h.xa_id = ? AND h.ky_id = ? GROUP BY h.trang_thai', array($xaId, $kyId));
        $have = 0;
        foreach ($rows as $r) { $c[(int)$r['trang_thai']] += (int)$r['n']; $have += (int)$r['n']; }
        $c[0] += max(0, $total - $have);
        $c['tong'] = $total;
        return $c;
    }
}
