<?php
namespace XaThongMinh;

use DB;

/**
 * Chuyển dữ liệu từ hệ thống CSDL thôn cũ (ASP.NET + SQL Server, mô hình Hương Sơn) sang Xã Thông Minh.
 * Đầu vào: tệp .sql do SQL Server Management Studio xuất (Generate Scripts → Data only / Schema and data).
 * Chỉ đọc các câu INSERT [dbo].[Bảng] (...) VALUES (...); không chạy bất kỳ câu lệnh nào của tệp.
 */
class HuongSonImport
{
    /** Đọc tệp .sql → [bảng => [dòng (mảng cột => giá trị)]]. Hỗ trợ UTF-8 và UTF-16 (mặc định của SSMS). */
    public static function parse($sql)
    {
        if (strncmp($sql, "\xFF\xFE", 2) === 0) $sql = mb_convert_encoding(substr($sql, 2), 'UTF-8', 'UTF-16LE');
        elseif (strncmp($sql, "\xFE\xFF", 2) === 0) $sql = mb_convert_encoding(substr($sql, 2), 'UTF-8', 'UTF-16BE');
        elseif (strncmp($sql, "\xEF\xBB\xBF", 3) === 0) $sql = substr($sql, 3);
        $out = array();
        $len = strlen($sql);
        $pos = 0;
        while (($p = strpos($sql, 'INSERT ', $pos)) !== false) {
            $pos = $p + 7;
            if (!preg_match('/\G\s*(?:INTO\s+)?(?:\[?dbo\]?\.)?\[?(\w+)\]?\s*\(([^)]*)\)\s*VALUES\s*\(/A', $sql, $m, 0, $pos)) continue;
            $table = $m[1];
            $cols = array_map(function ($c) { return trim($c, " []\t\r\n"); }, explode(',', $m[2]));
            $i = $pos + strlen($m[0]);
            $vals = array();
            $ok = self::values($sql, $i, $len, $vals);
            $pos = $i;
            if (!$ok || count($vals) !== count($cols)) continue;
            $out[$table][] = array_combine($cols, $vals);
        }
        return $out;
    }

    /** Đọc danh sách giá trị từ vị trí $i (ngay sau dấu mở ngoặc) đến dấu đóng ngoặc. */
    private static function values($s, &$i, $len, array &$vals)
    {
        while ($i < $len) {
            while ($i < $len && ctype_space($s[$i])) $i++;
            if ($i >= $len) return false;
            $c = $s[$i];
            if ($c === ')') { $i++; return true; }
            if ($c === ',') { $i++; continue; }
            if ($c === 'N' && isset($s[$i + 1]) && $s[$i + 1] === "'") { $i++; $c = "'"; }
            if ($c === "'") { $vals[] = self::str($s, $i, $len); continue; }
            if (strncasecmp(substr($s, $i, 5), 'CAST(', 5) === 0) {
                $i += 5;
                while ($i < $len && ctype_space($s[$i])) $i++;
                if ($s[$i] === 'N' && $s[$i + 1] === "'") $i++;
                $v = $s[$i] === "'" ? self::str($s, $i, $len) : self::atom($s, $i, $len);
                $depth = 1;
                while ($i < $len && $depth > 0) { if ($s[$i] === '(') $depth++; elseif ($s[$i] === ')') $depth--; $i++; }
                $vals[] = $v;
                continue;
            }
            $a = self::atom($s, $i, $len);
            $vals[] = strcasecmp($a, 'NULL') === 0 ? null : $a;
        }
        return false;
    }

    private static function str($s, &$i, $len)
    {
        $i++; $buf = '';
        while ($i < $len) {
            $q = strpos($s, "'", $i);
            if ($q === false) { $buf .= substr($s, $i); $i = $len; break; }
            $buf .= substr($s, $i, $q - $i);
            if (isset($s[$q + 1]) && $s[$q + 1] === "'") { $buf .= "'"; $i = $q + 2; continue; }
            $i = $q + 1; break;
        }
        return $buf;
    }

    private static function atom($s, &$i, $len)
    {
        $st = $i;
        while ($i < $len && !in_array($s[$i], array(',', ')', ' ', "\n", "\r", "\t"), true)) $i++;
        return substr($s, $st, $i - $st);
    }

    /** Các mã xã (IDXa) có trong tệp, kèm số thôn — để chọn xã nguồn. */
    public static function sourceXa(array $data)
    {
        $c = array();
        foreach (isset($data['Thon']) ? $data['Thon'] : array() as $t) { $k = (string)$t['IDXa']; $c[$k] = isset($c[$k]) ? $c[$k] + 1 : 1; }
        arsort($c);
        return $c;
    }

    /** Thống kê những gì sẽ được chuyển (xem trước). */
    public static function summary(array $data, $srcXa)
    {
        $thon = self::thonRows($data, $srcXa);
        $ids = array_flip(array_keys($thon));
        $count = function ($table) use ($data, $ids) {
            $n = 0; foreach (isset($data[$table]) ? $data[$table] : array() as $r) if ($r['IDThon'] !== null && isset($ids[(string)$r['IDThon']])) $n++;
            return $n;
        };
        $nam = array();
        foreach (array('DanSoLaoDong', 'KinhTe', 'CoCauSuDungDat', 'SanXuatKinhDoanh', 'VanHoaXaHoi', 'KyCapNhat') as $t)
            foreach (isset($data[$t]) ? $data[$t] : array() as $r) if (isset($r['Nam']) && $r['IDThon'] !== null && isset($ids[(string)$r['IDThon']])) $nam[(int)$r['Nam']] = true;
        ksort($nam);
        $xaRows = function ($t) use ($data, $srcXa) { $n = 0; foreach (isset($data[$t]) ? $data[$t] : array() as $r) if ((string)$r['IDXa'] === (string)$srcXa) $n++; return $n; };
        return array(
            'thon' => count($thon), 'nam' => array_keys($nam),
            'can_bo_thon' => $count('CanBo'), 'dan_so' => $count('DanSoLaoDong'), 'kinh_te' => $count('KinhTe'), 'dat_dai' => $count('CoCauSuDungDat'),
            'sxkd' => $count('SanXuatKinhDoanh'), 'vhxh' => $count('VanHoaXaHoi'), 'ky_cap_nhat' => $count('KyCapNhat'),
            'xa_so_lieu' => $xaRows('XaSoLieu'), 'diem_den' => $xaRows('XaDiemGioiThieu'), 'co_so' => $xaRows('XaCoSo'),
            'du_an' => $xaRows('XaDuAn'), 'ocop' => $xaRows('SanPhamOcop'), 'can_bo_xa' => $xaRows('XaCanBo'),
            'lien_he' => count(array_filter(isset($data['CaiDatHeThong']) ? $data['CaiDatHeThong'] : array(), function ($r) use ($srcXa) { return preg_match('/_Xa_' . preg_quote((string)$srcXa, '/') . '$/', (string)$r['ID']); })),
            'ten_thon' => array_values(array_map(function ($t) { return $t['TenThon']; }, $thon)),
        );
    }

    private static function thonRows(array $data, $srcXa)
    {
        $out = array();
        foreach (isset($data['Thon']) ? $data['Thon'] : array() as $t) if ((string)$t['IDXa'] === (string)$srcXa) $out[(string)$t['ID']] = $t;
        return $out;
    }

    private static function num($v) { return $v === null || $v === '' || !is_numeric($v) ? null : (float)$v; }
    private static function dt($v) { return preg_match('/^(\d{4}-\d{2}-\d{2})[T ](\d{2}:\d{2}:\d{2})/', (string)$v, $m) ? $m[1] . ' ' . $m[2] : null; }
    private static function txt($v, $max = 4000) { $v = trim((string)$v); return $v === '' ? null : mb_substr($v, 0, $max); }

    /**
     * Thực hiện chuyển dữ liệu vào xã đích (trong một giao dịch).
     * $dot: đợt gán cho dữ liệu theo năm của hệ thống cũ (hệ thống cũ chỉ có năm). $userId: người thực hiện.
     * Chạy lại an toàn: thôn khớp theo mã cũ (ma_cu), giá trị ghi đè theo kỳ.
     */
    public static function run(array $data, $srcXa, array $xa, $dot, $userId)
    {
        $xaId = (int)$xa['id'];
        $log = array();
        $ct = array();
        foreach (ChiTieu::forXa($xaId, true) as $c) $ct[$c['ma']] = $c;
        $t = now();
        DB::begin();
        try {
            // 1. Thôn
            $map = array();
            $nNew = 0; $nUpd = 0;
            foreach (self::thonRows($data, $srcXa) as $oldId => $r) {
                $row = array(
                    'ten' => self::txt($r['TenThon'], 150), 'lich_su_sap_nhap' => self::txt($r['LichSuSapNhap']),
                    'dien_tich' => self::num($r['DienTichTuNhien']), 'vi_tri_tiep_giap' => self::txt($r['ViTriTiepGiap']),
                    'so_to_lien_gia' => self::num($r['SoToLienGia']) === null ? null : (int)$r['SoToLienGia'], 'nha_van_hoa' => self::txt($r['NhaVanHoa'], 255),
                    'ngay_cap_nhat' => $t, 'nguoi_cap_nhat' => $userId,
                );
                $ntm = self::num($r['MucDoNongThonMoi']);
                $row['muc_do_ntm'] = $ntm !== null && array_key_exists((int)$ntm, muc_do_ntm_list()) ? (int)$ntm : null;
                if (preg_match('/^\s*(-?\d+(?:\.\d+)?)\s*[,;]\s*(-?\d+(?:\.\d+)?)\s*$/', (string)$r['ToaDo'], $m) && abs($m[1]) <= 90 && abs($m[2]) <= 180) { $row['vi_do'] = (float)$m[1]; $row['kinh_do'] = (float)$m[2]; }
                if (!$row['ten']) continue;
                $exist = DB::one('SELECT id FROM ' . DB::t('thon') . ' WHERE xa_id = ? AND ma_cu = ?', array($xaId, (string)$oldId));
                if (!$exist) $exist = DB::one('SELECT id FROM ' . DB::t('thon') . ' WHERE xa_id = ? AND ten = ? AND trang_thai = 1', array($xaId, $row['ten']));
                if ($exist) {
                    $row['ma_cu'] = (string)$oldId;
                    DB::update('thon', $row, 'id = ?', array($exist['id']));
                    $map[$oldId] = (int)$exist['id']; $nUpd++;
                } else {
                    $id = Xa::addThon($xaId, $row['ten']);
                    $row['ma_cu'] = (string)$oldId;
                    DB::update('thon', $row, 'id = ?', array($id));
                    $map[$oldId] = (int)$id; $nNew++;
                }
            }
            $log[] = 'Thôn: thêm mới ' . $nNew . ', cập nhật ' . $nUpd . ' (giữ mã cũ để mã QR cũ vẫn mở đúng trang).';

            // 2. Số liệu theo năm → kỳ (năm, đợt)
            $kyIds = array();
            $kyOf = function ($nam) use ($xaId, $dot, &$kyIds) {
                $nam = (int)$nam;
                if (!isset($kyIds[$nam])) { $k = HoSo::taoKy($xaId, $nam, $dot); $kyIds[$nam] = (int)$k['id']; }
                return $kyIds[$nam];
            };
            $hs = function ($nam, $oldThon) use ($map, $kyOf) {
                if (!isset($map[(string)$oldThon])) return null;
                $h = HoSo::get($kyOf($nam), $map[(string)$oldThon]);
                return $h ? (int)$h['id'] : null;
            };
            $nVal = 0;
            $put = function ($hoSoId, $ma, $so, $chu = null) use ($ct, $t, $userId, &$nVal) {
                if (!$hoSoId || !isset($ct[$ma]) || ($so === null && ($chu === null || $chu === ''))) return;
                DB::query('INSERT INTO ' . DB::t('gia_tri') . ' (ho_so_id, chi_tieu_id, so, chu, ngay_cap_nhat, nguoi_cap_nhat) VALUES (?,?,?,?,?,?) ON DUPLICATE KEY UPDATE so = VALUES(so), chu = VALUES(chu), ngay_cap_nhat = VALUES(ngay_cap_nhat), nguoi_cap_nhat = VALUES(nguoi_cap_nhat)',
                    array($hoSoId, $ct[$ma]['id'], $so, $chu, $t, $userId));
                $nVal++;
            };
            $tables = array(
                'DanSoLaoDong' => array('TongSoHo' => 'tong_so_ho', 'TongNhanKhau' => 'tong_nhan_khau', 'TyLeNam' => 'ty_le_nam', 'TyLeNu' => 'ty_le_nu', 'DanToc' => '@dan_toc', 'SoNguoiTrongDoTuoiLaoDong' => 'so_nguoi_do_tuoi_lao_dong'),
                'KinhTe' => array('ThuNhapBinhQuanDauNguoi' => 'thu_nhap_binh_quan', 'SoHoNgheoDaChieu' => 'so_ho_ngheo', 'SoHoCanNgheo' => 'so_ho_can_ngheo'),
                'CoCauSuDungDat' => array('DatNongNghiep_Ha' => 'dat_nong_nghiep', 'DatPhiNongNghiep_Ha' => 'dat_phi_nong_nghiep', 'DatChuaSuDung_Ha' => 'dat_chua_su_dung'),
                'SanXuatKinhDoanh' => array('SoLuongOCOP' => 'so_san_pham_ocop', 'MoHinhKinhTeTieuBieu' => '@mo_hinh_tieu_bieu', 'SoLuongHTX' => 'so_htx', 'SoLuongDoanhNghiep' => 'so_doanh_nghiep', 'SoLuongHoKinhDoanh' => 'so_ho_kinh_doanh'),
                'VanHoaXaHoi' => array('GiaDinhVanHoa' => 'so_gia_dinh_van_hoa', 'TyLeThamGiaBHXH' => 'ty_le_bhxh', 'TyLeLaoDongQDT' => 'ty_le_lao_dong_qua_dao_tao'),
            );
            foreach ($tables as $tb => $cols) {
                foreach (isset($data[$tb]) ? $data[$tb] : array() as $r) {
                    if ($r['IDThon'] === null || !isset($r['Nam'])) continue;
                    $h = $hs($r['Nam'], $r['IDThon']);
                    if (!$h) continue;
                    foreach ($cols as $src => $ma) {
                        if (!array_key_exists($src, $r)) continue;
                        if ($ma[0] === '@') $put($h, substr($ma, 1), null, self::txt($r[$src]));
                        else $put($h, $ma, self::num($r[$src]));
                    }
                }
            }
            // Cán bộ thôn: ChucDanh 1 = Bí thư chi bộ, 2 = Trưởng thôn, 3 = Trưởng ban công tác Mặt trận
            $cbMap = array(1 => array('bi_thu_chi_bo', 'bi_thu_chi_bo_sdt'), 2 => array('truong_thon', 'truong_thon_sdt'), 3 => array('truong_ban_mat_tran', null));
            $years = array_keys($kyIds);
            if (!$years) $years = array((int)date('Y'));
            foreach (isset($data['CanBo']) ? $data['CanBo'] : array() as $r) {
                $cd = (int)$r['ChucDanh'];
                if ($r['IDThon'] === null || !isset($cbMap[$cd])) continue;
                foreach ($years as $nam) {
                    $h = $hs($nam, $r['IDThon']);
                    $put($h, $cbMap[$cd][0], null, self::txt($r['HoTen'], 150));
                    if ($cbMap[$cd][1]) $put($h, $cbMap[$cd][1], null, self::txt($r['SoDienThoai'], 40));
                }
            }
            $log[] = 'Số liệu thôn: ' . $nVal . ' giá trị vào ' . count($kyIds) . ' kỳ (' . implode(', ', array_map(function ($n) use ($dot) { return 'đợt ' . $dot . '/' . $n; }, array_keys($kyIds))) . ').';

            // 3. Trạng thái hồ sơ theo KyCapNhat (cùng thang trạng thái 0–4)
            $nSt = 0;
            foreach (isset($data['KyCapNhat']) ? $data['KyCapNhat'] : array() as $r) {
                $st = (int)$r['TrangThai'];
                if ($st < 0 || $st > 4 || $r['IDThon'] === null) continue;
                $h = $hs($r['Nam'], $r['IDThon']);
                if (!$h) continue;
                DB::update('ho_so', array('trang_thai' => $st, 'ghi_chu_xu_ly' => self::txt($r['GhiChuXuLy']), 'ngay_gui' => self::dt($r['NgayGui']), 'ngay_duyet' => self::dt($r['NgayDuyet']), 'nguoi_duyet' => $st === 4 ? $userId : null, 'ngay_cap_nhat' => $t), 'id = ?', array($h));
                $nSt++;
            }
            $log[] = 'Trạng thái hồ sơ: ' . $nSt . ' hồ sơ (đã duyệt vẫn là đã duyệt).';

            // 4. Liên hệ của xã (chỉ điền ô còn trống)
            $set = array();
            foreach (isset($data['CaiDatHeThong']) ? $data['CaiDatHeThong'] : array() as $r) {
                if (!preg_match('/^(DiaChi|DienThoai|Email)_Xa_' . preg_quote((string)$srcXa, '/') . '$/', (string)$r['ID'], $m)) continue;
                $col = array('DiaChi' => 'dia_chi', 'DienThoai' => 'dien_thoai', 'Email' => 'email')[$m[1]];
                $v = self::txt($r['NoiDung'], 190);
                if ($v && empty($xa[$col]) && ($col !== 'email' || filter_var($v, FILTER_VALIDATE_EMAIL))) $set[$col] = $v;
            }
            if ($set) DB::update('xa', $set, 'id = ?', array($xaId));
            $lab = array('dia_chi' => 'địa chỉ', 'dien_thoai' => 'điện thoại', 'email' => 'email');
            $log[] = 'Thông tin liên hệ xã: ' . ($set ? 'điền ' . implode(', ', array_intersect_key($lab, $set)) : 'giữ nguyên (đã có sẵn)') . '.';

            // 5. Hồ sơ xã (nếu bản sao lưu có các bảng Xa*)
            $log = array_merge($log, self::runXa($data, $srcXa, $xaId, $map, $dot, $userId, $t));
            DB::commit();
        } catch (\Exception $e) {
            DB::rollback();
            throw $e;
        }
        return $log;
    }

    private static function runXa(array $data, $srcXa, $xaId, array $map, $dot, $userId, $t)
    {
        $log = array();
        $mine = function ($tb) use ($data, $srcXa) { return array_values(array_filter(isset($data[$tb]) ? $data[$tb] : array(), function ($r) use ($srcXa) { return (string)$r['IDXa'] === (string)$srcXa; })); };
        $thon = function ($old) use ($map) { return $old !== null && isset($map[(string)$old]) ? $map[(string)$old] : null; };
        $coord = function ($r) { $a = self::num(isset($r['ViDo']) ? $r['ViDo'] : null); $b = self::num(isset($r['KinhDo']) ? $r['KinhDo'] : null); return $a !== null && $b !== null && abs($a) <= 90 && abs($b) <= 180 ? array($a, $b) : array(null, null); };
        $pub = function ($r) { return !isset($r['ChoPhepCongKhai']) || $r['ChoPhepCongKhai'] === null || (string)$r['ChoPhepCongKhai'] === '1' ? 1 : 0; };
        $upsert = function ($loai, $key, array $row) use ($xaId, $t, $userId) {
            $attrs = isset($row['thuoc_tinh']) ? $row['thuoc_tinh'] : array();
            $attrs['_nguon'] = $key;
            $row['thuoc_tinh'] = json_encode(array_filter($attrs, function ($v) { return $v !== null && $v !== ''; }), JSON_UNESCAPED_UNICODE);
            $row['ngay_cap_nhat'] = $t; $row['nguoi_cap_nhat'] = $userId;
            $id = DB::val('SELECT id FROM ' . DB::t('noi_dung') . ' WHERE xa_id = ? AND loai = ? AND thuoc_tinh LIKE ?', array($xaId, $loai, '%"_nguon":"' . $key . '"%'));
            if ($id) { DB::update('noi_dung', $row, 'id = ?', array($id)); return (int)$id; }
            return (int)DB::insert('noi_dung', $row + array('xa_id' => $xaId, 'loai' => $loai, 'ngay_tao' => $t));
        };
        $base = function ($r, $ten, $tom, $nd) use ($coord, $pub, $thon) {
            list($a, $b) = $coord($r);
            return array('tieu_de' => mb_substr((string)$ten, 0, 255), 'tom_tat' => self::txt($tom, 500), 'noi_dung' => self::txt($nd, 30000), 'thon_id' => $thon(isset($r['IDThon']) ? $r['IDThon'] : null),
                'dia_chi' => self::txt(isset($r['DiaChi']) ? $r['DiaChi'] : (isset($r['DiaDiem']) ? $r['DiaDiem'] : null), 255), 'vi_do' => $a, 'kinh_do' => $b, 'thu_tu' => isset($r['ThuTu']) ? (int)$r['ThuTu'] : 0, 'cong_khai' => $pub($r));
        };
        $n = array('diem_den' => 0, 'co_so' => 0, 'du_an' => 0, 'ocop' => 0, 'tien_do' => 0, 'so_lieu' => 0, 'can_bo' => 0);
        $diemLoai = array('di_tich' => 'Di tích lịch sử – văn hóa', 'danh_thang' => 'Danh lam thắng cảnh', 'lang_nghe' => 'Làng nghề', 'le_hoi' => 'Lễ hội', 'am_thuc' => 'Ẩm thực, đặc sản', 'nhan_vat' => 'Nhân vật, truyền thống');
        foreach ($mine('XaDiemGioiThieu') as $r) {
            if (!self::txt($r['Ten'])) continue;
            $row = $base($r, $r['Ten'], $r['MoTaNgan'], $r['NoiDung']);
            $row['dien_thoai'] = self::txt($r['LienHeCongKhai'], 40);
            $row['thuoc_tinh'] = array('phan_loai' => isset($diemLoai[strtolower((string)$r['Loai'])]) ? $diemLoai[strtolower((string)$r['Loai'])] : 'Khác');
            $upsert('diem_den', 'XaDiemGioiThieu:' . $r['ID'], $row); $n['diem_den']++;
        }
        $coSoLoai = array('truong' => 'Trường học', 'truong_hoc' => 'Trường học', 'y_te' => 'Trạm y tế', 'tram_y_te' => 'Trạm y tế', 'cho' => 'Chợ', 'nha_van_hoa' => 'Nhà văn hóa', 'co_quan' => 'Cơ quan, đơn vị', 'buu_dien' => 'Bưu điện');
        foreach ($mine('XaCoSo') as $r) {
            if (!self::txt($r['Ten'])) continue;
            $row = $base($r, $r['Ten'], null, $r['MoTa']);
            $row['dien_thoai'] = self::txt($r['DienThoaiCongKhai'], 40);
            $k = strtolower((string)$r['LoaiCoSo']);
            $row['thuoc_tinh'] = array('phan_loai' => isset($coSoLoai[$k]) ? $coSoLoai[$k] : 'Khác', 'email' => self::txt($r['Email'], 190), 'dat_chuan' => self::txt($r['CongNhanChuan'], 255));
            $upsert('co_so', 'XaCoSo:' . $r['ID'], $row); $n['co_so']++;
        }
        foreach ($mine('SanPhamOcop') as $r) {
            if (!self::txt($r['Ten'])) continue;
            $row = $base($r, $r['Ten'], $r['MoTaNgan'], $r['NoiDung']);
            $row['dien_thoai'] = self::txt($r['DienThoaiCongKhai'], 40);
            $buy = self::txt($r['DuongDanMuaHang'], 255);
            $row['thuoc_tinh'] = array('chu_the' => self::txt($r['ChuThe'], 255), 'lien_ket_mua' => $buy && preg_match('#^https://#i', $buy) ? $buy : null, 'so_sao' => (string)$r['DangDangKy'] === '1' ? 'Đang đánh giá' : null);
            $upsert('ocop', 'SanPhamOcop:' . $r['ID'], $row); $n['ocop']++;
        }
        $duAnMap = array();
        foreach ($mine('XaDuAn') as $r) {
            if (!self::txt($r['Ten'])) continue;
            $row = $base($r, $r['Ten'], null, null);
            $row['thuoc_tinh'] = array('muc_tieu' => self::txt($r['MucTieu'], 3000), 'chu_dau_tu' => self::txt($r['DonViChuTri'], 255), 'nguon_von' => self::txt($r['NguonVon'], 255), 'tong_muc_dau_tu' => self::num($r['TongMucDauTuDong']), 'tu_ngay' => self::txt(substr((string)$r['TuNgay'], 0, 10)), 'den_ngay' => self::txt(substr((string)$r['DenNgayDuKien'], 0, 10)));
            $duAnMap[(string)$r['ID']] = $upsert('du_an', 'XaDuAn:' . $r['ID'], $row); $n['du_an']++;
        }
        $ttMap = array('chuan_bi' => 'chuan_bi', 'dang_thi_cong' => 'dang_thuc_hien', 'dang_thuc_hien' => 'dang_thuc_hien', 'tam_dung' => 'tam_dung', 'hoan_thanh' => 'hoan_thanh', 'da_hoan_thanh' => 'hoan_thanh');
        foreach ($mine('XaDuAnTienDo') as $r) {
            $nd = isset($duAnMap[(string)$r['DuAnID']]) ? $duAnMap[(string)$r['DuAnID']] : null;
            if (!$nd) continue;
            $ngay = self::txt(substr((string)$r['NgayChot'], 0, 10)) ?: date('Y-m-d');
            if (DB::val('SELECT id FROM ' . DB::t('du_an_tien_do') . ' WHERE noi_dung_id = ? AND ngay = ? AND ghi_chu <=> ?', array($nd, $ngay, self::txt($r['GhiChu'])))) continue;
            $k = strtolower((string)$r['TrangThai']);
            DB::insert('du_an_tien_do', array('noi_dung_id' => $nd, 'ngay' => $ngay, 'trang_thai' => isset($ttMap[$k]) ? $ttMap[$k] : 'dang_thuc_hien', 'tien_do' => max(0, min(100, (int)round((float)$r['TienDoThiCong']))), 'giai_ngan' => self::num($r['DaGiaiNganDong']), 'ghi_chu' => self::txt($r['GhiChu']), 'tai_khoan_id' => $userId, 'ngay_tao' => $t));
            $n['tien_do']++;
        }
        // Số liệu cấp xã: XaSoLieu × XaChiTieu (mã) × XaKyBaoCao (năm, kỳ)
        $ctMa = array(); foreach (isset($data['XaChiTieu']) ? $data['XaChiTieu'] : array() as $r) $ctMa[(string)$r['ID']] = strtoupper((string)$r['Ma']);
        $kyBc = array(); foreach ($mine('XaKyBaoCao') as $r) $kyBc[(string)$r['ID']] = array((int)$r['Nam'], max(1, min(2, (int)$r['Ky'] ?: $dot)));
        $cat = ChiSoXa::all();
        foreach ($mine('XaSoLieu') as $r) {
            $ma = isset($ctMa[(string)$r['ChiTieuID']]) ? $ctMa[(string)$r['ChiTieuID']] : null;
            if (!$ma || !isset($cat[$ma])) continue;
            $kb = isset($kyBc[(string)$r['KyBaoCaoID']]) ? $kyBc[(string)$r['KyBaoCaoID']] : ($r['NamSoLieu'] ? array((int)$r['NamSoLieu'], $dot) : null);
            if (!$kb) continue;
            $ky = HoSo::taoKy($xaId, $kb[0], $kb[1]);
            DB::query('INSERT INTO ' . DB::t('xa_so_lieu') . ' (xa_id, ky_id, ma, so, nguon, ngay_cap_nhat, nguoi_cap_nhat) VALUES (?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE so = VALUES(so), nguon = VALUES(nguon), ngay_cap_nhat = VALUES(ngay_cap_nhat)',
                array($xaId, $ky['id'], $ma, self::num($r['GiaTri']), self::txt($r['Nguon'], 255), $t, $userId));
            $n['so_lieu']++;
        }
        // Danh bạ cán bộ xã (chỉ thêm người chưa có cùng họ tên + chức vụ)
        foreach ($mine('XaCanBo') as $r) {
            $ten = self::txt($r['HoTen'], 150); $cv = self::txt($r['ChucVu'], 255);
            if (!$ten || !$cv || (isset($r['DangCongTac']) && (string)$r['DangCongTac'] === '0')) continue;
            if (DB::val('SELECT id FROM ' . DB::t('can_bo') . ' WHERE xa_id = ? AND ho_ten = ? AND chuc_vu = ?', array($xaId, $ten, $cv))) continue;
            $ld = preg_match('/^(bí thư|phó bí thư|chủ tịch|phó chủ tịch)/iu', $cv) && !preg_match('/(hội|đoàn|mặt trận|công đoàn)/iu', $cv) ? 1 : 0;
            DB::insert('can_bo', array('xa_id' => $xaId, 'ho_ten' => $ten, 'chuc_vu' => $cv, 'khoi' => preg_match('/(bí thư|đảng ủy|ủy ban kiểm tra)/iu', $cv) ? 'dang' : (preg_match('/(mặt trận|hội|đoàn|công đoàn)/iu', $cv) ? 'mt' : 'cq'), 'dien_thoai' => self::txt($r['DienThoaiCongKhai'], 40), 'email' => self::txt($r['EmailCongVu'], 190), 'lanh_dao' => $ld, 'thu_tu' => (int)$r['ThuTu'], 'cong_khai' => $pub($r), 'ngay_tao' => $t));
            $n['can_bo']++;
        }
        if (array_sum($n)) $log[] = 'Hồ sơ xã: ' . $n['diem_den'] . ' điểm đến, ' . $n['co_so'] . ' cơ sở, ' . $n['ocop'] . ' sản phẩm OCOP, ' . $n['du_an'] . ' dự án (' . $n['tien_do'] . ' lần cập nhật tiến độ), ' . $n['so_lieu'] . ' số liệu cấp xã, ' . $n['can_bo'] . ' cán bộ xã.';
        else $log[] = 'Hồ sơ xã: tệp không có dữ liệu các bảng Xa* (điểm đến, dự án, OCOP…) — bỏ qua.';
        $log[] = 'Ảnh của hệ thống cũ không nằm trong tệp .sql nên không chuyển; xã tải lại ảnh trên trang quản trị.';
        return $log;
    }
}
