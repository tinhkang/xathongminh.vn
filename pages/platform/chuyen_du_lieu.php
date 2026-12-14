<?php
/** Chuyển dữ liệu từ hệ thống CSDL thôn cũ (SQL Server, mô hình Hương Sơn) vào một xã trên nền tảng. Chỉ quản trị nền tảng. */
use XaThongMinh\HuongSonImport;

$u = Auth::require(array('he_thong'));
$dir = XTM_ROOT . '/storage/nhap';
$MAX_MB = 80;
$state = isset($_SESSION['nhap_cu']) ? $_SESSION['nhap_cu'] : null;
$file = $state && preg_match('/^[a-f0-9]{32}$/', $state['tep']) ? $dir . '/' . $state['tep'] . '.sql' : null;
if ($file && !is_file($file)) { $state = null; $file = null; unset($_SESSION['nhap_cu']); }
$xaList = DB::all('SELECT x.id, x.ten, x.slug, x.ma_tinh, (SELECT COUNT(*) FROM ' . DB::t('thon') . ' t WHERE t.xa_id = x.id AND t.trang_thai = 1) so_thon FROM ' . DB::t('xa') . ' x ORDER BY x.ten');
$err = null; $log = null;

if (is_post()) {
    csrf_check();
    $act = post('hanh_dong');
    if ($act === 'huy') {
        if ($file) @unlink($file);
        unset($_SESSION['nhap_cu']);
        redirect('quan-tri/chuyen-du-lieu');
    }
    if ($act === 'tai_len') {
        $f = isset($_FILES['tep']) ? $_FILES['tep'] : null;
        if (!$f || $f['error'] === UPLOAD_ERR_NO_FILE) $err = 'Chọn tệp .sql cần chuyển.';
        elseif ($f['error'] !== UPLOAD_ERR_OK) $err = 'Tải tệp không thành công (mã ' . (int)$f['error'] . '). Tệp lớn có thể vượt giới hạn upload_max_filesize của máy chủ.';
        elseif (strtolower(pathinfo($f['name'], PATHINFO_EXTENSION)) !== 'sql') $err = 'Chỉ nhận tệp .sql xuất từ SQL Server.';
        elseif ($f['size'] > $MAX_MB * 1048576) $err = 'Tệp lớn hơn ' . $MAX_MB . ' MB.';
        else {
            $head = file_get_contents($f['tmp_name'], false, null, 0, 4096);
            if (strpos($head, "\0") !== false && strncmp($head, "\xFF\xFE", 2) !== 0 && strncmp($head, "\xFE\xFF", 2) !== 0) $err = 'Tệp không phải văn bản SQL.';
            else {
                if (!is_dir($dir) && !mkdir($dir, 0700, true)) throw new RuntimeException('Không tạo được thư mục tạm.');
                foreach (glob($dir . '/*.sql') ?: array() as $old) if (filemtime($old) < time() - 86400) @unlink($old);
                $tok = bin2hex(random_bytes(16));
                if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $tok . '.sql')) $err = 'Không lưu được tệp tạm.';
                else {
                    if ($file) @unlink($file);
                    $_SESSION['nhap_cu'] = array('tep' => $tok, 'ten' => mb_substr(basename($f['name']), 0, 120));
                    audit('chuyen_du_lieu', 'Tải tệp', $f['name']);
                    redirect('quan-tri/chuyen-du-lieu');
                }
            }
        }
    }
    if ($act === 'chuyen' && $file) {
        $xa = DB::one('SELECT * FROM ' . DB::t('xa') . ' WHERE id = ?', array(post_int('xa_id')));
        $dot = post_int('dot') === 1 ? 1 : 2;
        $src = (string)post('nguon');
        if (!$xa) $err = 'Chọn xã nhận dữ liệu.';
        elseif (post('xac_nhan') !== '1') $err = 'Đánh dấu ô xác nhận trước khi chuyển.';
        else {
            @set_time_limit(300);
            $data = HuongSonImport::parse(file_get_contents($file));
            if (!array_key_exists($src, HuongSonImport::sourceXa($data))) $err = 'Mã xã nguồn không có trong tệp.';
            else {
                try {
                    $log = HuongSonImport::run($data, $src, $xa, $dot, $u['id']);
                    audit('chuyen_du_lieu', $xa['ten'], 'Từ tệp ' . $state['ten'] . ', xã nguồn ' . $src);
                    @unlink($file); unset($_SESSION['nhap_cu']);
                    $_SESSION['nhap_cu_ket_qua'] = array('xa' => $xa, 'log' => $log);
                    redirect('quan-tri/chuyen-du-lieu?xong=1');
                } catch (Exception $e) {
                    $err = 'Chuyển dữ liệu không thành công, toàn bộ thay đổi đã được hoàn tác: ' . $e->getMessage();
                }
            }
        }
    }
}

admin_start('Chuyển dữ liệu hệ thống cũ');
if ($err) echo '<div class="alert alert-error">' . h($err) . '</div>';
if (get('xong') && isset($_SESSION['nhap_cu_ket_qua'])) {
    $kq = $_SESSION['nhap_cu_ket_qua']; unset($_SESSION['nhap_cu_ket_qua']);
    echo '<div class="card"><h2>' . icon('check-circle') . 'Đã chuyển dữ liệu vào ' . h($kq['xa']['ten']) . '</h2><ul>';
    foreach ($kq['log'] as $l) echo '<li>' . h($l) . '</li>';
    echo '</ul><p class="muted">Việc tiếp theo: vào trang quản trị của xã kiểm tra số liệu (Tổng hợp toàn xã), cấp tài khoản cho các ' . h(mb_strtolower($kq['xa']['ten_goi_thon'], 'UTF-8')) . ', tải lại ảnh. Mã QR cũ (/CongKhai/{số} và /thon-{tên}) tự chuyển đến trang mới khi tên miền trỏ về nền tảng.</p>';
    echo '<a class="btn btn-primary" href="' . h(xa_url($kq['xa'], 'quan-tri/tong-hop')) . '">' . icon('chart') . 'Mở trang tổng hợp của xã</a></div>';
}

if (!$file) {
    echo '<div class="card"><h2>Bước 1 · Tải tệp dữ liệu cũ</h2>';
    echo '<p>Dùng cho các xã đang chạy hệ thống CSDL thôn bản cũ (ASP.NET + SQL Server, như Hương Sơn). Trong SQL Server Management Studio: chuột phải cơ sở dữ liệu → <b>Tasks → Generate Scripts…</b> → chọn các bảng → <b>Advanced → Types of data to script: Data only</b> (hoặc Schema and data) → lưu thành tệp <code>.sql</code>.</p>';
    echo '<p class="muted small">Công cụ chỉ <b>đọc</b> các câu INSERT trong tệp, không chạy lệnh SQL nào. Đọc được: Thôn, Cán bộ thôn, Dân số – lao động, Kinh tế, Cơ cấu sử dụng đất, Sản xuất kinh doanh, Văn hóa xã hội, Kỳ cập nhật, Cài đặt liên hệ; và nếu có: Số liệu cấp xã, Điểm giới thiệu, Cơ sở, Dự án + tiến độ, Sản phẩm OCOP, Cán bộ xã.</p>';
    echo '<form method="post" enctype="multipart/form-data" class="toolbar">' . csrf_field() . '<input type="file" name="tep" accept=".sql" required aria-label="Tệp .sql"><button class="btn btn-primary" name="hanh_dong" value="tai_len">' . icon('upload') . 'Tải lên và xem trước</button></form><p class="muted small">Tối đa ' . $MAX_MB . ' MB. Tệp tạm được xóa sau khi chuyển xong hoặc sau 24 giờ.</p></div>';
} else {
    $data = HuongSonImport::parse(file_get_contents($file));
    $srcs = HuongSonImport::sourceXa($data);
    $src = (string)get('nguon', $srcs ? (string)key($srcs) : '');
    if ($srcs && !array_key_exists($src, $srcs)) $src = (string)key($srcs);
    echo '<div class="card"><h2>Bước 2 · Xem trước: ' . h($state['ten']) . '</h2>';
    if (!$srcs) {
        echo '<div class="alert alert-error">Không tìm thấy dữ liệu bảng Thôn trong tệp. Kiểm tra lại cách xuất (cần “Data only” hoặc “Schema and data”).</div>';
    } else {
        if (count($srcs) > 1) {
            echo '<form method="get" class="toolbar"><label>Xã nguồn trong tệp<select name="nguon" onchange="this.form.submit()">';
            foreach ($srcs as $k => $n) echo '<option value="' . h($k) . '"' . ($k === $src ? ' selected' : '') . '>Mã xã cũ ' . h($k) . ' — ' . $n . ' thôn</option>';
            echo '</select></label></form>';
        }
        $s = HuongSonImport::summary($data, $src);
        $rows = array(
            array('Thôn / tổ dân phố', $s['thon'], implode(', ', $s['ten_thon'])),
            array('Năm có số liệu', count($s['nam']), implode(', ', $s['nam'])),
            array('Cán bộ thôn (bí thư, trưởng thôn…)', $s['can_bo_thon'], ''),
            array('Dân số – lao động', $s['dan_so'], 'dòng theo thôn × năm'), array('Kinh tế', $s['kinh_te'], ''), array('Cơ cấu sử dụng đất', $s['dat_dai'], ''),
            array('Sản xuất kinh doanh', $s['sxkd'], ''), array('Văn hóa – xã hội', $s['vhxh'], ''), array('Trạng thái kỳ cập nhật', $s['ky_cap_nhat'], 'giữ nguyên đã duyệt / chờ duyệt'),
            array('Thông tin liên hệ xã', $s['lien_he'], 'chỉ điền ô đang trống'), array('Số liệu cấp xã', $s['xa_so_lieu'], ''), array('Điểm giới thiệu (nét riêng)', $s['diem_den'], ''),
            array('Cơ sở – thiết chế', $s['co_so'], ''), array('Dự án', $s['du_an'], ''), array('Sản phẩm OCOP', $s['ocop'], ''), array('Cán bộ xã (danh bạ)', $s['can_bo_xa'], 'bỏ qua người đã có'),
        );
        echo '<div class="table-wrap"><table class="table"><thead><tr><th>Dữ liệu</th><th>Số dòng</th><th>Ghi chú</th></tr></thead><tbody>';
        foreach ($rows as $r) echo '<tr' . ($r[1] ? '' : ' class="muted"') . '><td data-l="Dữ liệu">' . h($r[0]) . '</td><td data-l="Số dòng"><b>' . so($r[1]) . '</b></td><td data-l="Ghi chú" class="small">' . h($r[2]) . '</td></tr>';
        echo '</tbody></table></div></div>';

        echo '<form method="post" class="card"><h2>Bước 3 · Chuyển vào xã</h2>' . csrf_field() . '<input type="hidden" name="nguon" value="' . h($src) . '"><div class="form-grid">';
        echo '<label>Xã nhận dữ liệu<select name="xa_id" required><option value="">— Chọn xã —</option>';
        foreach ($xaList as $x) echo '<option value="' . (int)$x['id'] . '"' . (post_int('xa_id') === (int)$x['id'] ? ' selected' : '') . '>' . h($x['ten'] . ' · ' . ten_tinh($x['ma_tinh']) . ' (' . $x['so_thon'] . ' thôn hiện có)') . '</option>';
        echo '</select></label><label>Gán số liệu theo năm vào đợt<select name="dot"><option value="2">Đợt 2 (cả năm)</option><option value="1">Đợt 1 (6 tháng)</option></select><span class="hint">Hệ thống cũ lưu theo năm; nền tảng mới theo kỳ năm/đợt.</span></label></div>';
        echo '<ul class="muted small"><li>Thôn khớp theo mã cũ (hoặc trùng tên) sẽ được cập nhật, không tạo trùng; chạy lại nhiều lần vẫn an toàn.</li><li>Giá trị cùng kỳ sẽ bị ghi đè bằng dữ liệu trong tệp.</li><li>Tài khoản và mật khẩu cũ không chuyển; xã cấp tài khoản mới cho thôn.</li><li>Toàn bộ chạy trong một giao dịch: lỗi ở bất kỳ bước nào sẽ hoàn tác hết.</li></ul>';
        echo '<label class="check"><input type="checkbox" name="xac_nhan" value="1">Tôi đã sao lưu dữ liệu xã nhận (Sao lưu dữ liệu) và đồng ý chuyển</label>';
        echo '<div class="form-actions"><button class="btn btn-primary" name="hanh_dong" value="chuyen" data-confirm="Chuyển dữ liệu vào xã đã chọn?">' . icon('database') . 'Chuyển dữ liệu</button></div></form>';
    }
    echo '<form method="post">' . csrf_field() . '<button class="btn" name="hanh_dong" value="huy">' . icon('x') . 'Hủy, chọn tệp khác</button></form>';
}
admin_end();
