<?php
/**
 * Đăng nhập & phân quyền.
 *  - he_thong: quản trị nền tảng, vào được mọi xã.
 *  - xa: cán bộ xã, quản lý toàn bộ dữ liệu của xã mình.
 *  - thon: cán bộ thôn, chỉ nhập/gửi số liệu của thôn mình.
 */
class Auth
{
    private static $user = false;

    public static function user()
    {
        if (self::$user !== false) return self::$user;
        self::$user = null;
        if (PHP_SAPI === 'cli') return null;
        xtm_start_session();
        if (empty($_SESSION['uid'])) return null;
        $u = DB::one('SELECT * FROM ' . DB::t('tai_khoan') . ' WHERE id = ? AND trang_thai = 1', array((int)$_SESSION['uid']));
        if (!$u) { self::logout(); return null; }
        // Phiên chỉ hợp lệ trong đúng ngữ cảnh đã đăng nhập (xã nào ra xã đó).
        $ctx = current_xa() ? (int)current_xa()['id'] : 0;
        if ((int)$_SESSION['ctx'] !== $ctx) return null;
        self::$user = $u;
        return $u;
    }

    public static function check() { return self::user() !== null; }
    public static function role() { $u = self::user(); return $u ? $u['vai_tro'] : null; }
    public static function isSystem() { return self::role() === 'he_thong'; }
    public static function isXa() { return in_array(self::role(), array('xa', 'he_thong'), true); }
    public static function isThon() { return self::role() === 'thon'; }
    public static function thonId() { $u = self::user(); return $u && $u['vai_tro'] === 'thon' ? (int)$u['thon_id'] : 0; }

    /** Kiểm tra tài khoản có thuộc xã hiện tại không. */
    public static function belongsHere(array $u)
    {
        if ($u['vai_tro'] === 'he_thong') return true;
        $xa = current_xa();
        return $xa && (int)$u['xa_id'] === (int)$xa['id'];
    }

    public static function attempt($username, $password)
    {
        $username = mb_strtolower(trim($username), 'UTF-8');
        $key = 'login|' . ip_hash() . '|' . $username;
        $ipKey = 'login-ip|' . ip_hash();
        if (!rate_limit($ipKey, 30, 900)) return array(false, 'Thiết bị này đăng nhập sai quá nhiều lần. Vui lòng thử lại sau 15 phút.');
        $recent = (int)DB::val('SELECT COUNT(*) FROM ' . DB::t('gioi_han') . ' WHERE khoa = ? AND thoi_gian >= ?', array(substr(hash('sha256', $key), 0, 64), date('Y-m-d H:i:s', time() - 900)));
        if ($recent >= 5) return array(false, 'Đăng nhập sai quá 5 lần. Vui lòng thử lại sau 15 phút hoặc nhờ cán bộ xã cấp lại mật khẩu.');

        $u = DB::one('SELECT * FROM ' . DB::t('tai_khoan') . ' WHERE ten_dang_nhap = ? LIMIT 1', array($username));
        $ok = $u && password_verify($password, $u['mat_khau']);
        if (!$ok || (int)$u['trang_thai'] !== 1 || !self::belongsHere($u)) {
            rate_limit($key, 1000, 900);
            if ($ok && (int)$u['trang_thai'] !== 1) return array(false, 'Tài khoản đang bị khóa. Vui lòng liên hệ cán bộ quản trị.');
            if ($ok) return array(false, 'Tài khoản không thuộc ' . (current_xa() ? current_xa()['ten'] : 'trang quản trị nền tảng') . '.');
            return array(false, 'Tên đăng nhập hoặc mật khẩu không đúng.');
        }
        rate_reset($key);
        if (password_needs_rehash($u['mat_khau'], PASSWORD_DEFAULT)) {
            DB::update('tai_khoan', array('mat_khau' => password_hash($password, PASSWORD_DEFAULT)), 'id = ?', array($u['id']));
        }
        xtm_start_session();
        session_regenerate_id(true);
        $_SESSION['uid'] = (int)$u['id'];
        $_SESSION['ctx'] = current_xa() ? (int)current_xa()['id'] : 0;
        $_SESSION['csrf'] = bin2hex(random_bytes(24));
        DB::update('tai_khoan', array('lan_dang_nhap' => now()), 'id = ?', array($u['id']));
        self::$user = false;
        audit('dang_nhap', $u['ten_dang_nhap']);
        return array(true, $u);
    }

    public static function logout()
    {
        xtm_start_session();
        $_SESSION = array();
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
        self::$user = null;
    }

    /** Bắt buộc đăng nhập với một trong các vai trò. */
    public static function require(array $roles = array('he_thong', 'xa', 'thon'))
    {
        $u = self::user();
        if (!$u) {
            xtm_start_session();
            $_SESSION['sau_dang_nhap'] = isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '';
            redirect('dang-nhap');
        }
        if (!in_array($u['vai_tro'], $roles, true)) forbidden();
        if ((int)$u['phai_doi_mat_khau'] === 1 && !in_array(Router::$route, array('quan-tri/mat-khau'), true)) {
            flash('info', 'Vui lòng đổi mật khẩu được cấp trước khi tiếp tục.');
            redirect('quan-tri/mat-khau');
        }
        return $u;
    }

    /** Thôn chỉ được thao tác trên dữ liệu thôn mình. */
    public static function canThon($thonId)
    {
        $u = self::user();
        if (!$u) return false;
        if ($u['vai_tro'] === 'thon') return (int)$u['thon_id'] === (int)$thonId;
        return true;
    }

    public static function roleName($r)
    {
        $m = array('he_thong' => 'Quản trị nền tảng', 'xa' => 'Cán bộ xã', 'thon' => 'Cán bộ ' . ten_goi_thon(true));
        return isset($m[$r]) ? $m[$r] : $r;
    }
}

function password_problem($p)
{
    if (mb_strlen($p) < 8) return 'Mật khẩu cần ít nhất 8 ký tự.';
    if (!preg_match('/[A-Za-z]/', $p) || !preg_match('/\d/', $p)) return 'Mật khẩu cần có cả chữ và số.';
    return null;
}
