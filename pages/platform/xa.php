<?php
/** Quản lý xã/phường tham gia nền tảng: danh sách, thêm mới từ danh mục, sửa cấu hình. */
use XaThongMinh\Xa;

$me = Auth::require(array('he_thong'));
$err = '';
$created = null;

/* ---- Thêm xã ---- */
if (is_post() && post('hanh_dong') === 'tao') {
    csrf_check();
    try {
        list($xa, $user, $pass) = Xa::create(post('ma_dvhc'), post('slug'), array('ho_ten' => post('ho_ten'), 'chuc_vu' => post('chuc_vu'), 'dien_thoai' => post('dien_thoai'), 'email' => post('email')));
        if (post_int('dang_ky_id')) DB::update('dang_ky', array('trang_thai' => 1, 'xa_id' => $xa['id'], 'ngay_xu_ly' => now()), 'id = ?', array(post_int('dang_ky_id')));
        audit('tao_xa', $xa['ten'], array('slug' => $xa['slug']));
        $created = array($xa, $user, $pass);
    } catch (InvalidArgumentException $e) { $err = $e->getMessage(); }
}

/* ---- Sửa xã ---- */
if (is_post() && post('hanh_dong') === 'sua') {
    csrf_check();
    $x = DB::one('SELECT * FROM ' . DB::t('xa') . ' WHERE id = ?', array(post_int('id')));
    if (!$x) not_found();
    $slug = strtolower(trim(post('slug')));
    $mien = strtolower(trim(post('ten_mien_rieng')));
    if (!preg_match('/^[a-z0-9]([a-z0-9-]{0,48}[a-z0-9])?$/', $slug)) $err = 'Tên miền con không hợp lệ.';
    elseif (in_array($slug, reserved_slugs(), true)) $err = 'Tên miền con này được hệ thống giữ lại.';
    elseif (DB::val('SELECT id FROM ' . DB::t('xa') . ' WHERE slug = ? AND id <> ?', array($slug, $x['id']))) $err = 'Tên miền con đã được xã khác dùng.';
    elseif ($mien !== '' && !preg_match('/^([a-z0-9-]+\.)+[a-z]{2,}$/', $mien)) $err = 'Tên miền riêng không hợp lệ.';
    elseif ($mien !== '' && DB::val('SELECT id FROM ' . DB::t('xa') . ' WHERE ten_mien_rieng = ? AND id <> ?', array($mien, $x['id']))) $err = 'Tên miền riêng đã được xã khác dùng.';
    else {
        DB::update('xa', array('slug' => $slug, 'ten_mien_rieng' => $mien ?: null, 'trang_thai' => post_int('trang_thai') ? 1 : 0,
            'ten_goi_thon' => in_array(post('ten_goi_thon'), array('Thôn', 'Tổ dân phố', 'Thôn, tổ dân phố', 'Bản', 'Ấp', 'Khu phố'), true) ? post('ten_goi_thon') : 'Thôn',
            'ngay_cap_nhat' => now()), 'id = ?', array($x['id']));
        audit('sua_xa', $x['ten'], array('slug' => $slug, 'trang_thai' => post_int('trang_thai')));
        flash('success', 'Đã lưu cấu hình ' . $x['ten'] . '.');
        redirect('quan-tri/xa');
    }
}

/* ---- Cấp tài khoản quản trị xã mới ---- */
if (is_post() && post('hanh_dong') === 'cap_tk') {
    csrf_check();
    $x = DB::one('SELECT * FROM ' . DB::t('xa') . ' WHERE id = ?', array(post_int('id')));
    if (!$x) not_found();
    $username = Xa::uniqueUsername($x['slug'] . '.quantri');
    $pass = random_password(10);
    DB::insert('tai_khoan', array('xa_id' => $x['id'], 'vai_tro' => 'xa', 'ten_dang_nhap' => $username, 'mat_khau' => password_hash($pass, PASSWORD_DEFAULT),
        'ho_ten' => trim(post('ho_ten')) ?: 'Quản trị ' . $x['ten'], 'trang_thai' => 1, 'phai_doi_mat_khau' => 1, 'ngay_tao' => now()));
    audit('cap_tai_khoan_xa', $x['ten'], $username);
    $created = array($x, $username, $pass);
}

$tao = get('tao') === '1' || ($err && post('hanh_dong') === 'tao');
$suaId = get_int('sua');

if ($created) {
    list($x, $user, $pass) = $created;
    admin_start('Đã khởi tạo tài khoản');
    echo '<div class="card" style="max-width:680px"><div class="alert alert-success">Đã khởi tạo cho <b>' . h($x['ten']) . '</b>. Mật khẩu chỉ hiển thị <b>một lần</b>, hãy sao chép và gửi cho cán bộ xã.</div>';
    echo '<div id="cap-tk"><dl class="kv"><dt>Trang của xã</dt><dd>' . h(xa_url($x)) . '</dd><dt>Trang đăng nhập</dt><dd>' . h(xa_url($x, 'dang-nhap')) . '</dd><dt>Tên đăng nhập</dt><dd><span class="secret">' . h($user) . '</span></dd><dt>Mật khẩu tạm</dt><dd><span class="secret">' . h($pass) . '</span></dd></dl>';
    echo '<p class="small muted">Lần đăng nhập đầu, hệ thống yêu cầu đổi mật khẩu.</p></div>';
    echo '<div class="form-actions"><button class="btn" type="button" data-copy="#cap-tk">Sao chép thông tin</button><a class="btn btn-primary" href="' . h(xa_url($x)) . '" target="_blank" rel="noopener">' . icon('globe') . 'Mở trang xã</a><a class="btn" href="' . h(u('quan-tri/xa')) . '">Về danh sách</a></div></div>';
    admin_end();
    exit;
}

if ($tao) {
    $tinhList = DB::all('SELECT ma, ten FROM ' . DB::t('dm_tinh') . ' ORDER BY ten');
    $maTinh = preg_replace('/\D/', '', get('tinh', post('ma_tinh')));
    $dk = get_int('dang_ky') ? DB::one('SELECT * FROM ' . DB::t('dang_ky') . ' WHERE id = ?', array(get_int('dang_ky'))) : null;
    $ma = preg_replace('/\D/', '', get('ma', post('ma_dvhc', $dk ? $dk['ma_dvhc'] : '')));
    $chon = $ma ? DB::one('SELECT d.*, t.ten tinh FROM ' . DB::t('dm_xa') . ' d JOIN ' . DB::t('dm_tinh') . ' t ON t.ma = d.ma_tinh WHERE d.ma = ?', array($ma)) : null;
    if ($chon) $maTinh = $chon['ma_tinh'];
    admin_start('Thêm xã/phường');
    if ($err) echo '<div class="alert alert-error">' . h($err) . '</div>';
    echo '<div class="card" style="max-width:760px">';
    echo '<form method="get" class="form-grid"><input type="hidden" name="tao" value="1">' . ($dk ? '<input type="hidden" name="dang_ky" value="' . (int)$dk['id'] . '">' : '');
    echo '<label>Tỉnh/thành phố<select name="tinh" onchange="this.form.submit()"><option value="">— Chọn tỉnh —</option>';
    foreach ($tinhList as $t) echo '<option value="' . h($t['ma']) . '"' . ($t['ma'] === $maTinh ? ' selected' : '') . '>' . h($t['ten']) . '</option>';
    echo '</select></label>';
    if ($maTinh) {
        $ds = DB::all('SELECT d.ma, d.ten, x.id da_co FROM ' . DB::t('dm_xa') . ' d LEFT JOIN ' . DB::t('xa') . ' x ON x.ma_dvhc = d.ma WHERE d.ma_tinh = ? ORDER BY d.ten', array($maTinh));
        echo '<label>Xã/phường<select name="ma" onchange="this.form.submit()"><option value="">— Chọn xã/phường —</option>';
        foreach ($ds as $d) echo '<option value="' . h($d['ma']) . '"' . ($d['ma'] === $ma ? ' selected' : '') . ($d['da_co'] ? ' disabled' : '') . '>' . h($d['ten']) . ($d['da_co'] ? ' (đã có)' : '') . '</option>';
        echo '</select></label>';
    }
    echo '<noscript><button class="btn" type="submit">Chọn</button></noscript></form>';
    if ($chon) {
        $slug = post('slug', xa_slug_moi($chon['ma']));
        echo '<hr style="border:0;border-top:1px solid var(--line);margin:8px 0 16px"><form method="post" class="form-grid">' . csrf_field() . '<input type="hidden" name="hanh_dong" value="tao"><input type="hidden" name="ma_dvhc" value="' . h($chon['ma']) . '">' . ($dk ? '<input type="hidden" name="dang_ky_id" value="' . (int)$dk['id'] . '">' : '');
        echo '<div class="full"><p class="mb0"><b>' . h($chon['ten']) . '</b> · ' . h($chon['tinh']) . ' · mã ĐVHC ' . h($chon['ma']) . '</p></div>';
        echo '<label class="full">Tên miền con<span class="hint">Địa chỉ trang của xã: <b>' . h($slug) . '.' . h(BASE_DOMAIN) . '</b> (đổi được về sau; nên đặt ngắn, không dấu)</span><input name="slug" required pattern="[a-z0-9]([a-z0-9-]{0,48}[a-z0-9])?" value="' . h($slug) . '"></label>';
        echo '<label>Họ tên cán bộ quản trị xã<input name="ho_ten" value="' . h(post('ho_ten', $dk ? $dk['ho_ten'] : '')) . '"></label>';
        echo '<label>Chức vụ<input name="chuc_vu" value="' . h(post('chuc_vu', $dk ? $dk['chuc_vu'] : '')) . '"></label>';
        echo '<label>Điện thoại<input name="dien_thoai" value="' . h(post('dien_thoai', $dk ? $dk['dien_thoai'] : '')) . '"></label>';
        echo '<label>Email<input name="email" type="email" value="' . h(post('email', $dk ? $dk['email'] : '')) . '"></label>';
        echo '<div class="full form-actions"><button class="btn btn-primary" type="submit">' . icon('plus') . 'Khởi tạo trang xã</button><a class="btn" href="' . h(u('quan-tri/xa')) . '">Hủy</a></div></form>';
    }
    echo '</div>';
    admin_end();
    exit;
}

if ($suaId) {
    $x = DB::one('SELECT x.*, t.ten tinh FROM ' . DB::t('xa') . ' x JOIN ' . DB::t('dm_tinh') . ' t ON t.ma = x.ma_tinh WHERE x.id = ?', array($suaId));
    if (!$x) not_found();
    $tks = DB::all('SELECT * FROM ' . DB::t('tai_khoan') . " WHERE xa_id = ? AND vai_tro = 'xa' ORDER BY id", array($x['id']));
    admin_start('Cấu hình ' . $x['ten']);
    if ($err) echo '<div class="alert alert-error">' . h($err) . '</div>';
    echo '<div class="grid g2"><div class="card"><h2>Cấu hình</h2><form method="post">' . csrf_field() . '<input type="hidden" name="hanh_dong" value="sua"><input type="hidden" name="id" value="' . (int)$x['id'] . '">';
    echo '<label>Tên miền con<span class="hint">Đổi tên miền con sẽ làm thay đổi địa chỉ trang và mã QR đã in theo địa chỉ cũ.</span><input name="slug" required value="' . h(post('slug', $x['slug'])) . '"></label>';
    echo '<label>Tên miền riêng (không bắt buộc)<span class="hint">Ví dụ: csdlthon.huongson.gov.vn — cần trỏ DNS về máy chủ.</span><input name="ten_mien_rieng" value="' . h(post('ten_mien_rieng', $x['ten_mien_rieng'])) . '"></label>';
    echo '<label>Tên gọi đơn vị dưới xã<select name="ten_goi_thon">';
    foreach (array('Thôn', 'Tổ dân phố', 'Thôn, tổ dân phố', 'Bản', 'Ấp', 'Khu phố') as $o) echo '<option' . ($x['ten_goi_thon'] === $o ? ' selected' : '') . '>' . h($o) . '</option>';
    echo '</select></label><label class="check"><input type="checkbox" name="trang_thai" value="1"' . ((int)$x['trang_thai'] === 1 ? ' checked' : '') . '>Đang hoạt động (bỏ chọn để tạm dừng trang xã)</label>';
    echo '<div class="form-actions"><button class="btn btn-primary" type="submit">Lưu</button><a class="btn" href="' . h(u('quan-tri/xa')) . '">Quay lại</a></div></form></div>';
    echo '<div class="card"><h2>Tài khoản quản trị xã</h2><table class="tbl"><tbody>';
    foreach ($tks as $t) echo '<tr><td><b>' . h($t['ho_ten']) . '</b><br><span class="small muted">' . h($t['ten_dang_nhap']) . '</span></td><td>' . ((int)$t['trang_thai'] === 1 ? '<span class="pill pill-green">Hoạt động</span>' : '<span class="pill pill-muted">Khóa</span>') . '</td><td class="small muted">' . h(ngay($t['lan_dang_nhap'], true)) . '</td></tr>';
    if (!$tks) echo '<tr><td class="empty">Chưa có tài khoản.</td></tr>';
    echo '</tbody></table><form method="post" class="mt">' . csrf_field() . '<input type="hidden" name="hanh_dong" value="cap_tk"><input type="hidden" name="id" value="' . (int)$x['id'] . '"><label>Cấp thêm tài khoản quản trị xã — họ tên<input name="ho_ten" placeholder="Ví dụ: Nguyễn Văn A"></label><button class="btn" type="submit">' . icon('key') . 'Cấp tài khoản mới</button></form></div></div>';
    admin_end();
    exit;
}

/* ---- Danh sách ---- */
$q = plain(get('q'));
$where = '1=1'; $params = array();
if ($q !== '') { $where .= ' AND d.tim_kiem LIKE ?'; $params[] = '%' . $q . '%'; }
$rows = DB::all('SELECT x.*, t.ten tinh,
    (SELECT COUNT(*) FROM ' . DB::t('thon') . ' th WHERE th.xa_id = x.id AND th.trang_thai = 1) so_thon,
    (SELECT COUNT(*) FROM ' . DB::t('tai_khoan') . ' tk WHERE tk.xa_id = x.id AND tk.trang_thai = 1) so_tk
    FROM ' . DB::t('xa') . ' x JOIN ' . DB::t('dm_tinh') . ' t ON t.ma = x.ma_tinh JOIN ' . DB::t('dm_xa') . ' d ON d.ma = x.ma_dvhc WHERE ' . $where . ' ORDER BY t.ten, x.ten', $params);
admin_start('Xã/phường tham gia', 'quan-tri/xa', '<a class="btn btn-primary" href="' . h(u('quan-tri/xa?tao=1')) . '">' . icon('plus') . 'Thêm xã/phường</a>');
echo '<form class="toolbar" method="get"><input type="search" name="q" value="' . h(get('q')) . '" placeholder="Tìm theo tên xã…"><button class="btn" type="submit">' . icon('search') . 'Tìm</button></form>';
echo '<div class="card flush"><div class="table-wrap"><table class="tbl stack"><thead><tr><th>Xã/phường</th><th>Tỉnh/thành</th><th>Địa chỉ trang</th><th class="num">Thôn/TDP</th><th class="num">Tài khoản</th><th>Trạng thái</th><th></th></tr></thead><tbody>';
foreach ($rows as $x) {
    echo '<tr><td data-l="Xã/phường"><b>' . h($x['ten']) . '</b></td><td data-l="Tỉnh">' . h($x['tinh']) . '</td><td data-l="Địa chỉ"><a href="' . h(xa_url($x)) . '" target="_blank" rel="noopener">' . h(preg_replace('#^https?://#', '', rtrim(xa_url($x), '/'))) . '</a></td>';
    echo '<td class="num" data-l="Thôn/TDP">' . so($x['so_thon']) . '</td><td class="num" data-l="Tài khoản">' . so($x['so_tk']) . '</td><td data-l="Trạng thái">' . ((int)$x['trang_thai'] === 1 ? '<span class="pill pill-green">Hoạt động</span>' : '<span class="pill pill-muted">Tạm dừng</span>') . '</td>';
    echo '<td><div class="actions"><a class="btn btn-sm" href="' . h(u('quan-tri/xa?sua=' . $x['id'])) . '">' . icon('settings') . 'Cấu hình</a></div></td></tr>';
}
if (!$rows) echo '<tr><td colspan="7" class="empty">Chưa có xã/phường nào.</td></tr>';
echo '</tbody></table></div></div>';
admin_end();
