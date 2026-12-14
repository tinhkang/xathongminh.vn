<?php
/**
 * Lược đồ CSDL và nâng cấp tự động.
 * - Mọi bảng tạo bằng CREATE TABLE IF NOT EXISTS: chạy lại an toàn, không mất dữ liệu.
 * - Thay đổi cấu trúc về sau thêm vào xtm_migrations() theo số phiên bản tăng dần.
 */

define('XTM_SCHEMA_VERSION', 2);

function xtm_tables()
{
    $e = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
    $p = DB_PREFIX;
    return array(
        "CREATE TABLE IF NOT EXISTS {$p}cai_dat (
            khoa VARCHAR(80) NOT NULL PRIMARY KEY,
            gia_tri TEXT NULL
        ) $e",

        // Danh mục đơn vị hành chính (34 tỉnh/thành, 3.321 xã/phường/đặc khu).
        "CREATE TABLE IF NOT EXISTS {$p}dm_tinh (
            ma VARCHAR(5) NOT NULL PRIMARY KEY,
            ten VARCHAR(120) NOT NULL,
            ten_ngan VARCHAR(120) NOT NULL,
            slug VARCHAR(80) NOT NULL
        ) $e",
        "CREATE TABLE IF NOT EXISTS {$p}dm_xa (
            ma VARCHAR(10) NOT NULL PRIMARY KEY,
            ten VARCHAR(150) NOT NULL,
            ten_ngan VARCHAR(150) NOT NULL,
            loai VARCHAR(20) NOT NULL,
            ma_tinh VARCHAR(5) NOT NULL,
            slug VARCHAR(80) NOT NULL,
            tim_kiem VARCHAR(200) NOT NULL,
            KEY k_tinh (ma_tinh), KEY k_slug (slug)
        ) $e",

        // Xã/phường tham gia nền tảng.
        "CREATE TABLE IF NOT EXISTS {$p}xa (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            ma_dvhc VARCHAR(10) NOT NULL,
            ma_tinh VARCHAR(5) NOT NULL,
            ten VARCHAR(150) NOT NULL,
            slug VARCHAR(80) NOT NULL,
            ten_mien_rieng VARCHAR(190) NULL,
            ten_goi_thon VARCHAR(40) NOT NULL DEFAULT 'Thôn',
            trang_thai TINYINT NOT NULL DEFAULT 1,
            cong_khai TINYINT NOT NULL DEFAULT 1,
            khau_hieu VARCHAR(255) NULL,
            gioi_thieu TEXT NULL,
            dia_chi VARCHAR(255) NULL,
            dien_thoai VARCHAR(40) NULL,
            email VARCHAR(190) NULL,
            gio_tiep_nhan VARCHAR(255) NULL,
            dien_tich DECIMAL(12,2) NULL,
            logo VARCHAR(255) NULL,
            anh_bia VARCHAR(255) NULL,
            ngay_tao DATETIME NOT NULL,
            ngay_cap_nhat DATETIME NULL,
            UNIQUE KEY u_ma (ma_dvhc), UNIQUE KEY u_slug (slug), UNIQUE KEY u_mien (ten_mien_rieng), KEY k_tinh (ma_tinh)
        ) $e",

        "CREATE TABLE IF NOT EXISTS {$p}thon (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            xa_id INT UNSIGNED NOT NULL,
            ten VARCHAR(150) NOT NULL,
            slug VARCHAR(100) NOT NULL,
            ma_cu VARCHAR(40) NULL,
            thu_tu INT NOT NULL DEFAULT 0,
            lich_su_sap_nhap TEXT NULL,
            dien_tich DECIMAL(12,2) NULL,
            muc_do_ntm TINYINT NULL,
            vi_tri_tiep_giap TEXT NULL,
            so_to_lien_gia INT NULL,
            nha_van_hoa VARCHAR(255) NULL,
            vi_do DECIMAL(10,7) NULL,
            kinh_do DECIMAL(10,7) NULL,
            gioi_thieu TEXT NULL,
            anh_bia VARCHAR(255) NULL,
            cong_khai TINYINT NOT NULL DEFAULT 1,
            trang_thai TINYINT NOT NULL DEFAULT 1,
            ngay_tao DATETIME NOT NULL,
            ngay_cap_nhat DATETIME NULL,
            nguoi_cap_nhat INT UNSIGNED NULL,
            UNIQUE KEY u_slug (xa_id, slug), KEY k_xa (xa_id, trang_thai, thu_tu), KEY k_macu (xa_id, ma_cu)
        ) $e",

        // vai_tro: he_thong (quản trị nền tảng), xa (cán bộ xã), thon (cán bộ thôn)
        "CREATE TABLE IF NOT EXISTS {$p}tai_khoan (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            xa_id INT UNSIGNED NULL,
            thon_id INT UNSIGNED NULL,
            vai_tro VARCHAR(12) NOT NULL,
            ten_dang_nhap VARCHAR(80) NOT NULL,
            mat_khau VARCHAR(255) NOT NULL,
            ho_ten VARCHAR(150) NOT NULL,
            chuc_vu VARCHAR(150) NULL,
            dien_thoai VARCHAR(40) NULL,
            email VARCHAR(190) NULL,
            trang_thai TINYINT NOT NULL DEFAULT 1,
            phai_doi_mat_khau TINYINT NOT NULL DEFAULT 1,
            lan_dang_nhap DATETIME NULL,
            ngay_tao DATETIME NOT NULL,
            UNIQUE KEY u_ten (ten_dang_nhap), KEY k_xa (xa_id, vai_tro), KEY k_thon (thon_id)
        ) $e",

        // Kỳ cập nhật số liệu (mặc định 2 kỳ/năm: 6 tháng đầu năm, 6 tháng cuối năm).
        "CREATE TABLE IF NOT EXISTS {$p}ky (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            xa_id INT UNSIGNED NOT NULL,
            nam SMALLINT NOT NULL,
            dot TINYINT NOT NULL,
            han_nop DATE NULL,
            trang_thai TINYINT NOT NULL DEFAULT 1,
            ngay_tao DATETIME NOT NULL,
            UNIQUE KEY u_ky (xa_id, nam, dot)
        ) $e",

        // Hồ sơ số liệu của một thôn trong một kỳ. trang_thai: 0 chưa cập nhật, 1 đang cập nhật, 2 đã gửi, 3 cần bổ sung, 4 đã duyệt
        "CREATE TABLE IF NOT EXISTS {$p}ho_so (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            xa_id INT UNSIGNED NOT NULL,
            ky_id INT UNSIGNED NOT NULL,
            thon_id INT UNSIGNED NOT NULL,
            trang_thai TINYINT NOT NULL DEFAULT 0,
            nguoi_gui INT UNSIGNED NULL,
            ngay_gui DATETIME NULL,
            nguoi_duyet INT UNSIGNED NULL,
            ngay_duyet DATETIME NULL,
            ghi_chu_xu_ly TEXT NULL,
            ngay_cap_nhat DATETIME NULL,
            nguoi_cap_nhat INT UNSIGNED NULL,
            UNIQUE KEY u_ky_thon (ky_id, thon_id), KEY k_xa (xa_id, ky_id, trang_thai)
        ) $e",

        // Danh mục chỉ tiêu: xa_id NULL = bộ chỉ tiêu lõi dùng chung toàn quốc; có xa_id = chỉ tiêu riêng của xã.
        "CREATE TABLE IF NOT EXISTS {$p}chi_tieu (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            xa_id INT UNSIGNED NULL,
            nhom VARCHAR(30) NOT NULL,
            ma VARCHAR(60) NOT NULL,
            ten VARCHAR(255) NOT NULL,
            don_vi VARCHAR(60) NULL,
            kieu VARCHAR(20) NOT NULL DEFAULT 'so_nguyen',
            lua_chon TEXT NULL,
            tong_hop VARCHAR(10) NOT NULL DEFAULT 'tong',
            cong_khai TINYINT NOT NULL DEFAULT 1,
            bat_buoc TINYINT NOT NULL DEFAULT 0,
            goi_y VARCHAR(255) NULL,
            thu_tu INT NOT NULL DEFAULT 0,
            kich_hoat TINYINT NOT NULL DEFAULT 1,
            UNIQUE KEY u_ma (xa_id, ma), KEY k_nhom (nhom, thu_tu)
        ) $e",
        // Xã ẩn bớt chỉ tiêu lõi không dùng.
        "CREATE TABLE IF NOT EXISTS {$p}chi_tieu_an (
            xa_id INT UNSIGNED NOT NULL,
            chi_tieu_id INT UNSIGNED NOT NULL,
            PRIMARY KEY (xa_id, chi_tieu_id)
        ) $e",

        "CREATE TABLE IF NOT EXISTS {$p}gia_tri (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            ho_so_id INT UNSIGNED NOT NULL,
            chi_tieu_id INT UNSIGNED NOT NULL,
            so DECIMAL(20,4) NULL,
            chu TEXT NULL,
            ngay_cap_nhat DATETIME NOT NULL,
            nguoi_cap_nhat INT UNSIGNED NULL,
            UNIQUE KEY u_gt (ho_so_id, chi_tieu_id), KEY k_ct (chi_tieu_id)
        ) $e",

        // Lịch sử thay đổi (giá trị chỉ tiêu, thông tin thôn, trạng thái hồ sơ).
        "CREATE TABLE IF NOT EXISTS {$p}lich_su (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            xa_id INT UNSIGNED NOT NULL,
            thon_id INT UNSIGNED NULL,
            ho_so_id INT UNSIGNED NULL,
            loai VARCHAR(20) NOT NULL,
            truong VARCHAR(160) NOT NULL,
            cu TEXT NULL,
            moi TEXT NULL,
            tai_khoan_id INT UNSIGNED NULL,
            thoi_gian DATETIME NOT NULL,
            KEY k_hs (ho_so_id, id), KEY k_thon (thon_id, id), KEY k_xa (xa_id, id)
        ) $e",

        "CREATE TABLE IF NOT EXISTS {$p}dinh_kem (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            xa_id INT UNSIGNED NOT NULL,
            ho_so_id INT UNSIGNED NOT NULL,
            ten_goc VARCHAR(255) NOT NULL,
            tep VARCHAR(255) NOT NULL,
            mime VARCHAR(120) NOT NULL,
            kich_thuoc INT UNSIGNED NOT NULL DEFAULT 0,
            ghi_chu VARCHAR(255) NULL,
            tai_khoan_id INT UNSIGNED NULL,
            ngay_tao DATETIME NOT NULL,
            KEY k_hs (ho_so_id)
        ) $e",

        // Danh bạ cán bộ xã. khoi: dang | cq (chính quyền) | mt (mặt trận - đoàn thể) | an (quân sự - công an)
        "CREATE TABLE IF NOT EXISTS {$p}can_bo (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            xa_id INT UNSIGNED NOT NULL,
            ho_ten VARCHAR(150) NOT NULL,
            chuc_vu VARCHAR(255) NOT NULL,
            don_vi VARCHAR(190) NULL,
            khoi VARCHAR(10) NOT NULL DEFAULT 'cq',
            dien_thoai VARCHAR(40) NULL,
            email VARCHAR(190) NULL,
            linh_vuc VARCHAR(255) NULL,
            lanh_dao TINYINT NOT NULL DEFAULT 0,
            thu_tu INT NOT NULL DEFAULT 0,
            cong_khai TINYINT NOT NULL DEFAULT 1,
            ngay_tao DATETIME NOT NULL,
            KEY k_xa (xa_id, thu_tu)
        ) $e",
        // Lối tắt 'Liên hệ theo lĩnh vực' trên trang công khai.
        "CREATE TABLE IF NOT EXISTS {$p}lien_he (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            xa_id INT UNSIGNED NOT NULL,
            nhan VARCHAR(120) NOT NULL,
            can_bo_id INT UNSIGNED NULL,
            thu_tu INT NOT NULL DEFAULT 0,
            kich_hoat TINYINT NOT NULL DEFAULT 1,
            KEY k_xa (xa_id, thu_tu)
        ) $e",

        // Hòm thư góp ý. loai: 1 góp ý, 2 kiến nghị, 3 phản ánh. trang_thai: 0 mới, 1 đang xử lý, 2 đã xử lý
        "CREATE TABLE IF NOT EXISTS {$p}gop_y (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            xa_id INT UNSIGNED NOT NULL,
            ma VARCHAR(12) NOT NULL,
            loai TINYINT NOT NULL DEFAULT 1,
            tieu_de VARCHAR(160) NOT NULL,
            noi_dung TEXT NOT NULL,
            thon_id INT UNSIGNED NULL,
            ho_ten VARCHAR(120) NULL,
            lien_he VARCHAR(120) NULL,
            trang_thai TINYINT NOT NULL DEFAULT 0,
            phan_hoi TEXT NULL,
            ip_hash VARCHAR(40) NULL,
            ngay_gui DATETIME NOT NULL,
            ngay_cap_nhat DATETIME NULL,
            UNIQUE KEY u_ma (ma), KEY k_xa (xa_id, trang_thai, id)
        ) $e",
        "CREATE TABLE IF NOT EXISTS {$p}gop_y_xu_ly (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            gop_y_id INT UNSIGNED NOT NULL,
            tai_khoan_id INT UNSIGNED NULL,
            trang_thai_truoc TINYINT NULL,
            trang_thai_sau TINYINT NULL,
            ghi_chu TEXT NULL,
            thoi_gian DATETIME NOT NULL,
            KEY k_gy (gop_y_id)
        ) $e",

        // Đăng ký tham gia nền tảng từ trang gốc.
        "CREATE TABLE IF NOT EXISTS {$p}dang_ky (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            ma_dvhc VARCHAR(10) NOT NULL,
            ho_ten VARCHAR(150) NOT NULL,
            chuc_vu VARCHAR(150) NULL,
            dien_thoai VARCHAR(40) NOT NULL,
            email VARCHAR(190) NULL,
            ghi_chu TEXT NULL,
            trang_thai TINYINT NOT NULL DEFAULT 0,
            xa_id INT UNSIGNED NULL,
            ip_hash VARCHAR(40) NULL,
            ngay_tao DATETIME NOT NULL,
            ngay_xu_ly DATETIME NULL,
            KEY k_tt (trang_thai, id)
        ) $e",

        "CREATE TABLE IF NOT EXISTS {$p}nhat_ky (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            xa_id INT UNSIGNED NULL,
            tai_khoan_id INT UNSIGNED NULL,
            hanh_dong VARCHAR(60) NOT NULL,
            doi_tuong VARCHAR(160) NULL,
            chi_tiet TEXT NULL,
            ip VARCHAR(16) NULL,
            thoi_gian DATETIME NOT NULL,
            KEY k_xa (xa_id, id), KEY k_tk (tai_khoan_id, id)
        ) $e",

        "CREATE TABLE IF NOT EXISTS {$p}gioi_han (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            khoa VARCHAR(64) NOT NULL,
            thoi_gian DATETIME NOT NULL,
            KEY k_khoa (khoa, thoi_gian)
        ) $e",

        // ---- Phiên bản 2: hồ sơ xã ----
        // Số liệu cấp xã theo kỳ (danh mục chỉ số trong lib/XaThongMinh/ChiSoXa.php).
        "CREATE TABLE IF NOT EXISTS {$p}xa_so_lieu (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            xa_id INT UNSIGNED NOT NULL,
            ky_id INT UNSIGNED NOT NULL,
            ma VARCHAR(40) NOT NULL,
            so DECIMAL(20,4) NULL,
            nguon VARCHAR(255) NULL,
            ngay_cap_nhat DATETIME NOT NULL,
            nguoi_cap_nhat INT UNSIGNED NULL,
            UNIQUE KEY u_sl (xa_id, ky_id, ma)
        ) $e",
        // Nội dung trang xã. loai: diem_den (nét riêng) | tin (đời sống) | ocop | co_so | du_an
        "CREATE TABLE IF NOT EXISTS {$p}noi_dung (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            xa_id INT UNSIGNED NOT NULL,
            loai VARCHAR(20) NOT NULL,
            tieu_de VARCHAR(255) NOT NULL,
            tom_tat VARCHAR(500) NULL,
            noi_dung TEXT NULL,
            anh VARCHAR(255) NULL,
            thon_id INT UNSIGNED NULL,
            dia_chi VARCHAR(255) NULL,
            dien_thoai VARCHAR(40) NULL,
            vi_do DECIMAL(10,7) NULL,
            kinh_do DECIMAL(10,7) NULL,
            thuoc_tinh TEXT NULL,
            thu_tu INT NOT NULL DEFAULT 0,
            noi_bat TINYINT NOT NULL DEFAULT 0,
            cong_khai TINYINT NOT NULL DEFAULT 1,
            ngay_tao DATETIME NOT NULL,
            ngay_cap_nhat DATETIME NULL,
            nguoi_cap_nhat INT UNSIGNED NULL,
            KEY k_xa (xa_id, loai, cong_khai, thu_tu)
        ) $e",
        // Tiến độ dự án. trang_thai: chuan_bi | dang_thuc_hien | tam_dung | hoan_thanh
        "CREATE TABLE IF NOT EXISTS {$p}du_an_tien_do (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            noi_dung_id INT UNSIGNED NOT NULL,
            ngay DATE NOT NULL,
            trang_thai VARCHAR(20) NOT NULL,
            tien_do TINYINT UNSIGNED NULL,
            giai_ngan DECIMAL(20,0) NULL,
            ghi_chu TEXT NULL,
            tai_khoan_id INT UNSIGNED NULL,
            ngay_tao DATETIME NOT NULL,
            KEY k_nd (noi_dung_id, ngay)
        ) $e",
        // Ảnh: album chung của xã (noi_dung_id NULL) hoặc thư viện ảnh của một nội dung.
        "CREATE TABLE IF NOT EXISTS {$p}anh (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            xa_id INT UNSIGNED NOT NULL,
            noi_dung_id INT UNSIGNED NULL,
            tep VARCHAR(255) NOT NULL,
            chu_thich VARCHAR(255) NULL,
            thu_tu INT NOT NULL DEFAULT 0,
            ngay_tao DATETIME NOT NULL,
            KEY k_xa (xa_id, noi_dung_id, thu_tu)
        ) $e",
    );
}

/** Thêm cột nếu chưa có (chạy lại an toàn trên cả MySQL và MariaDB). */
function xtm_add_column($table, $col, $def)
{
    $exists = (int)DB::val('SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?', array(DB::t($table), $col));
    if (!$exists) DB::conn()->exec('ALTER TABLE ' . DB::t($table) . ' ADD COLUMN `' . $col . '` ' . $def);
}

/** Các bước nâng cấp cấu trúc theo phiên bản (thêm về sau, không sửa bước cũ). Mỗi bước phải chạy lại được an toàn. */
function xtm_migrations()
{
    return array(
        2 => function () {
            xtm_add_column('xa', 'chatbot_url', 'VARCHAR(255) NULL');
            xtm_add_column('xa', 'vi_do', 'DECIMAL(10,7) NULL');
            xtm_add_column('xa', 'kinh_do', 'DECIMAL(10,7) NULL');
            xtm_add_column('xa', 'ban_do_zoom', 'TINYINT NULL');
        },
    );
}

/** Tạo/nâng cấp toàn bộ cấu trúc. Trả về danh sách việc đã làm. */
function xtm_migrate()
{
    $done = array();
    foreach (xtm_tables() as $sql) DB::conn()->exec($sql);
    $done[] = 'Kiểm tra/tạo ' . count(xtm_tables()) . ' bảng dữ liệu';
    $cur = (int)setting('schema_version', 0);
    if ($cur === 0) { setting_set('schema_version', 1); $cur = 1; }
    foreach (xtm_migrations() as $ver => $step) {
        if ($ver <= $cur) continue;
        $step();
        setting_set('schema_version', $ver);
        $cur = $ver;
        $done[] = 'Nâng cấp cấu trúc lên phiên bản ' . $ver;
    }
    $done = array_merge($done, xtm_seed_catalog(), xtm_seed_chi_tieu());
    setting_set('app_version', XTM_VERSION);
    return $done;
}

/** Nạp danh mục đơn vị hành chính từ data/dvhc.json (chỉ khi còn trống hoặc thiếu). */
function xtm_seed_catalog()
{
    $have = (int)DB::val('SELECT COUNT(*) FROM ' . DB::t('dm_xa'));
    $data = json_decode((string)file_get_contents(XTM_ROOT . '/data/dvhc.json'), true);
    if (!$data || empty($data['xa'])) return array('Không đọc được data/dvhc.json');
    if ($have >= count($data['xa'])) return array();
    DB::begin();
    try {
        $st = DB::conn()->prepare('INSERT IGNORE INTO ' . DB::t('dm_tinh') . ' (ma, ten, ten_ngan, slug) VALUES (?,?,?,?)');
        foreach ($data['tinh'] as $t) {
            $short = trim(preg_replace('/^(thành phố|tỉnh)\s+/iu', '', $t[1]));
            $st->execute(array($t[0], $t[1], $short, slugify($short)));
        }
        $st = DB::conn()->prepare('INSERT IGNORE INTO ' . DB::t('dm_xa') . ' (ma, ten, ten_ngan, loai, ma_tinh, slug, tim_kiem) VALUES (?,?,?,?,?,?,?)');
        foreach ($data['xa'] as $x) {
            $ten = preg_replace('/^xã /u', 'Xã ', $x[1]);
            $short = ten_ngan($ten);
            $loai = preg_match('/^phường/iu', $ten) ? 'Phường' : (preg_match('/^đặc khu/iu', $ten) ? 'Đặc khu' : 'Xã');
            $st->execute(array($x[0], $ten, $short, $loai, $x[2], slugify($short, ''), plain($short)));
        }
        DB::commit();
    } catch (Exception $e) { DB::rollback(); throw $e; }
    return array('Nạp danh mục ' . count($data['tinh']) . ' tỉnh/thành và ' . count($data['xa']) . ' xã/phường/đặc khu');
}

/** Nạp/cập nhật bộ chỉ tiêu lõi (giữ nguyên chỉ tiêu xã đã tạo). */
function xtm_seed_chi_tieu()
{
    $n = 0;
    foreach (\XaThongMinh\ChiTieu::core() as $i => $c) {
        $exists = DB::val('SELECT id FROM ' . DB::t('chi_tieu') . ' WHERE xa_id IS NULL AND ma = ?', array($c['ma']));
        $row = array(
            'nhom' => $c['nhom'], 'ten' => $c['ten'], 'don_vi' => isset($c['don_vi']) ? $c['don_vi'] : null,
            'kieu' => $c['kieu'], 'lua_chon' => isset($c['lua_chon']) ? implode("\n", $c['lua_chon']) : null,
            'tong_hop' => isset($c['tong_hop']) ? $c['tong_hop'] : 'tong', 'cong_khai' => isset($c['cong_khai']) ? (int)$c['cong_khai'] : 1,
            'goi_y' => isset($c['goi_y']) ? $c['goi_y'] : null, 'thu_tu' => ($i + 1) * 10,
        );
        if ($exists) { DB::update('chi_tieu', $row, 'id = ?', array($exists)); }
        else { $row['ma'] = $c['ma']; $row['xa_id'] = null; DB::insert('chi_tieu', $row); $n++; }
    }
    return $n ? array('Thêm ' . $n . ' chỉ tiêu lõi') : array();
}
