<?php
namespace XaThongMinh;

use DB;

/** Nghiệp vụ cấp xã: tạo xã mới, tài khoản, thôn. */
class Xa
{
    /**
     * Tạo xã từ danh mục hành chính. Trả về [xa, tài khoản quản trị, mật khẩu tạm] hoặc ném lỗi.
     */
    public static function create($maDvhc, $slug, array $admin)
    {
        $dm = DB::one('SELECT * FROM ' . DB::t('dm_xa') . ' WHERE ma = ?', array($maDvhc));
        if (!$dm) throw new \InvalidArgumentException('Không tìm thấy xã/phường trong danh mục hành chính.');
        if (DB::val('SELECT id FROM ' . DB::t('xa') . ' WHERE ma_dvhc = ?', array($maDvhc))) throw new \InvalidArgumentException($dm['ten'] . ' đã có trên nền tảng.');
        $slug = strtolower(trim($slug));
        if (!preg_match('/^[a-z0-9]([a-z0-9-]{0,48}[a-z0-9])?$/', $slug)) throw new \InvalidArgumentException('Tên miền con chỉ gồm chữ thường không dấu, số và dấu gạch (2–50 ký tự).');
        if (in_array($slug, reserved_slugs(), true)) throw new \InvalidArgumentException('Tên miền con "' . $slug . '" được hệ thống giữ lại.');
        if (DB::val('SELECT id FROM ' . DB::t('xa') . ' WHERE slug = ?', array($slug))) throw new \InvalidArgumentException('Tên miền con "' . $slug . '" đã được dùng.');

        DB::begin();
        try {
            $xaId = DB::insert('xa', array(
                'ma_dvhc' => $dm['ma'], 'ma_tinh' => $dm['ma_tinh'], 'ten' => $dm['ten'], 'slug' => $slug,
                'ten_goi_thon' => $dm['loai'] === 'Phường' ? 'Tổ dân phố' : 'Thôn',
                'trang_thai' => 1, 'cong_khai' => 1, 'ngay_tao' => now(),
            ));
            $username = self::uniqueUsername($slug . '.quantri');
            $pass = random_password(10);
            DB::insert('tai_khoan', array(
                'xa_id' => $xaId, 'vai_tro' => 'xa', 'ten_dang_nhap' => $username, 'mat_khau' => password_hash($pass, PASSWORD_DEFAULT),
                'ho_ten' => trim($admin['ho_ten']) !== '' ? trim($admin['ho_ten']) : 'Quản trị ' . $dm['ten'],
                'chuc_vu' => isset($admin['chuc_vu']) ? $admin['chuc_vu'] : null, 'dien_thoai' => isset($admin['dien_thoai']) ? $admin['dien_thoai'] : null,
                'email' => isset($admin['email']) ? $admin['email'] : null, 'trang_thai' => 1, 'phai_doi_mat_khau' => 1, 'ngay_tao' => now(),
            ));
            HoSo::taoKy($xaId, (int)date('Y'), (int)date('n') <= 6 ? 1 : 2);
            foreach (self::defaultLienHe() as $i => $nhan) {
                DB::insert('lien_he', array('xa_id' => $xaId, 'nhan' => $nhan, 'can_bo_id' => null, 'thu_tu' => ($i + 1) * 10, 'kich_hoat' => 1));
            }
            DB::commit();
        } catch (\Exception $e) { DB::rollback(); throw $e; }
        $xa = DB::one('SELECT * FROM ' . DB::t('xa') . ' WHERE id = ?', array($xaId));
        return array($xa, $username, $pass);
    }

    public static function defaultLienHe()
    {
        return array('Thủ tục, giấy tờ', 'An ninh, trật tự', 'Đất đai, xây dựng, kinh tế', 'Chính sách, an sinh xã hội', 'Quân sự, nghĩa vụ');
    }

    public static function uniqueUsername($base)
    {
        $base = preg_replace('/[^a-z0-9._-]/', '', strtolower($base));
        $u = $base; $i = 2;
        while (DB::val('SELECT id FROM ' . DB::t('tai_khoan') . ' WHERE ten_dang_nhap = ?', array($u))) $u = $base . $i++;
        return $u;
    }

    /** Tạo thôn mới (slug không trùng trong xã). */
    public static function addThon($xaId, $ten, array $extra = array())
    {
        $ten = trim(preg_replace('/\s+/u', ' ', $ten));
        if ($ten === '') throw new \InvalidArgumentException('Tên không được trống.');
        if (DB::val('SELECT id FROM ' . DB::t('thon') . ' WHERE xa_id = ? AND ten = ? AND trang_thai = 1', array($xaId, $ten))) throw new \InvalidArgumentException('"' . $ten . '" đã có trong danh sách.');
        $slug = self::thonSlug($xaId, $ten);
        $thuTu = (int)DB::val('SELECT COALESCE(MAX(thu_tu),0) FROM ' . DB::t('thon') . ' WHERE xa_id = ?', array($xaId)) + 10;
        return DB::insert('thon', array_merge(array('xa_id' => $xaId, 'ten' => $ten, 'slug' => $slug, 'thu_tu' => $thuTu, 'trang_thai' => 1, 'cong_khai' => 1, 'ngay_tao' => now()), $extra));
    }

    public static function thonSlug($xaId, $ten, $exceptId = 0)
    {
        $core = preg_replace('/^(thôn|tổ dân phố|tdp|tổ|xóm|bản|ấp|khu phố|khối|làng|buôn|sóc)\s+/iu', '', trim($ten));
        $base = slugify($core !== '' ? $core : $ten) ?: 'thon';
        $s = $base; $i = 2;
        while (DB::val('SELECT id FROM ' . DB::t('thon') . ' WHERE xa_id = ? AND slug = ? AND id <> ?', array($xaId, $s, $exceptId))) $s = $base . '-' . $i++;
        return $s;
    }

    /** Tạo tài khoản cho thôn. Trả về [tên đăng nhập, mật khẩu]. */
    public static function createThonAccount(array $xa, array $thon)
    {
        $username = self::uniqueUsername($xa['slug'] . '.' . str_replace('-', '', $thon['slug']));
        $pass = random_password(10);
        DB::insert('tai_khoan', array(
            'xa_id' => $xa['id'], 'thon_id' => $thon['id'], 'vai_tro' => 'thon', 'ten_dang_nhap' => $username,
            'mat_khau' => password_hash($pass, PASSWORD_DEFAULT), 'ho_ten' => 'Cán bộ ' . $thon['ten'],
            'trang_thai' => 1, 'phai_doi_mat_khau' => 1, 'ngay_tao' => now(),
        ));
        return array($username, $pass);
    }
}
