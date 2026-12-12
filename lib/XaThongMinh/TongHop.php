<?php
namespace XaThongMinh;

use DB;

/** Tổng hợp số liệu toàn xã theo kỳ. */
class TongHop
{
    /**
     * Ma trận số liệu: trả về ['thon'=>[...], 'chi_tieu'=>[...], 'values'=>[thon_id=>[ct_id=>row]], 'ho_so'=>[thon_id=>row], 'tong'=>[ct_id=>số], 'dem'=>[ct_id=>số thôn có số liệu]]
     * $chiDuyet: true = chỉ tính hồ sơ đã duyệt.
     */
    public static function matrix($xaId, $kyId, $chiDuyet = true, $chiCongKhai = false)
    {
        $thon = DB::all('SELECT * FROM ' . DB::t('thon') . ' WHERE xa_id = ? AND trang_thai = 1 ORDER BY thu_tu, ten', array($xaId));
        $ct = ChiTieu::forXa($xaId);
        if ($chiCongKhai) $ct = array_values(array_filter($ct, function ($c) { return (int)$c['cong_khai'] === 1; }));
        $hoSo = array();
        foreach (DB::all('SELECT * FROM ' . DB::t('ho_so') . ' WHERE xa_id = ? AND ky_id = ?', array($xaId, $kyId)) as $h) $hoSo[(int)$h['thon_id']] = $h;
        $values = array();
        $sql = 'SELECT h.thon_id, g.chi_tieu_id, g.so, g.chu FROM ' . DB::t('gia_tri') . ' g JOIN ' . DB::t('ho_so') . ' h ON h.id = g.ho_so_id WHERE h.xa_id = ? AND h.ky_id = ?' . ($chiDuyet ? ' AND h.trang_thai = 4' : '');
        foreach (DB::all($sql, array($xaId, $kyId)) as $r) $values[(int)$r['thon_id']][(int)$r['chi_tieu_id']] = $r;
        $tong = array(); $dem = array();
        $activeThon = array();
        foreach ($thon as $t) $activeThon[(int)$t['id']] = true;
        foreach ($ct as $c) {
            if (!ChiTieu::isNumeric($c['kieu']) || $c['tong_hop'] === 'khong') continue;
            $sum = 0; $n = 0;
            foreach ($values as $tid => $vals) {
                if (!isset($activeThon[$tid])) continue;
                if (isset($vals[(int)$c['id']]) && $vals[(int)$c['id']]['so'] !== null) { $sum += (float)$vals[(int)$c['id']]['so']; $n++; }
            }
            $dem[(int)$c['id']] = $n;
            if ($n) $tong[(int)$c['id']] = $c['tong_hop'] === 'tb' ? $sum / $n : $sum;
        }
        return array('thon' => $thon, 'chi_tieu' => $ct, 'values' => $values, 'ho_so' => $hoSo, 'tong' => $tong, 'dem' => $dem);
    }

    /** Kỳ mới nhất có ít nhất một hồ sơ đã duyệt (dùng cho trang công khai). */
    public static function kyCongKhai($xaId)
    {
        return DB::one('SELECT k.* FROM ' . DB::t('ky') . ' k WHERE k.xa_id = ? AND EXISTS (SELECT 1 FROM ' . DB::t('ho_so') . ' h WHERE h.ky_id = k.id AND h.trang_thai = 4) ORDER BY k.nam DESC, k.dot DESC LIMIT 1', array($xaId));
    }

    /** Số liệu đã duyệt gần nhất của một thôn: [ky, values]. */
    public static function thonCongKhai($thonId)
    {
        $h = DB::one('SELECT h.*, k.nam, k.dot FROM ' . DB::t('ho_so') . ' h JOIN ' . DB::t('ky') . ' k ON k.id = h.ky_id WHERE h.thon_id = ? AND h.trang_thai = 4 ORDER BY k.nam DESC, k.dot DESC LIMIT 1', array($thonId));
        if (!$h) return array(null, array());
        return array($h, HoSo::values($h['id']));
    }

    /** Tra id chỉ tiêu theo mã cho một xã. */
    public static function idsByMa($xaId)
    {
        $m = array();
        foreach (ChiTieu::forXa($xaId, true) as $c) $m[$c['ma']] = (int)$c['id'];
        return $m;
    }
}
