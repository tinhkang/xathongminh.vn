<?php
/** Thông tin trang công khai của xã: giới thiệu, liên hệ, logo, ảnh bìa, bật/tắt công khai. */
use XaThongMinh\Upload;

require __DIR__ . '/_common.php';
Auth::require(array('xa', 'he_thong'));
$xa = current_xa();
$err = array();
if (is_post()) {
    csrf_check();
    $row = array(
        'khau_hieu' => mb_substr(trim(post('khau_hieu')), 0, 255) ?: null,
        'gioi_thieu' => mb_substr(trim(post('gioi_thieu')), 0, 8000) ?: null,
        'dia_chi' => mb_substr(trim(post('dia_chi')), 0, 255) ?: null,
        'dien_thoai' => trim(post('dien_thoai')) ?: null,
        'email' => trim(post('email')) ?: null,
        'gio_tiep_nhan' => mb_substr(trim(post('gio_tiep_nhan')), 0, 255) ?: null,
        'cong_khai' => post('cong_khai') === '1' ? 1 : 0,
    );
    $row['chatbot_url'] = trim(post('chatbot_url')) ?: null;
    if ($row['chatbot_url'] && (!preg_match('#^https://[^\s<>"\']+$#i', $row['chatbot_url']) || strlen($row['chatbot_url']) > 255)) $err[] = 'Địa chỉ trợ lý ảo phải là liên kết https:// hợp lệ.';
    foreach (array('vi_do' => 90, 'kinh_do' => 180) as $k => $lim) {
        $p = parse_so(str_replace(',', '.', trim((string)post($k))));
        if ($p === false || ($p !== null && abs($p) > $lim)) $err[] = 'Tọa độ trung tâm xã không hợp lệ.'; else $row[$k] = $p;
    }
    if (($row['vi_do'] ?? null) === null xor ($row['kinh_do'] ?? null) === null) $err[] = 'Cần nhập cả vĩ độ và kinh độ trung tâm xã.';
    $z = (int)post('ban_do_zoom');
    $row['ban_do_zoom'] = $z >= 10 && $z <= 18 ? $z : null;
    $dt = parse_so(post('dien_tich'));
    if ($dt === false || ($dt !== null && $dt < 0)) $err[] = 'Diện tích không hợp lệ.'; else $row['dien_tich'] = $dt;
    if ($row['email'] && !filter_var($row['email'], FILTER_VALIDATE_EMAIL)) $err[] = 'Email không hợp lệ.';
    if ($row['dien_thoai'] && !preg_match('/^[0-9+().\s-]{6,20}$/', $row['dien_thoai'])) $err[] = 'Số điện thoại không hợp lệ.';
    $logo = Upload::check('logo', Upload::IMAGE_TYPES, 4);
    $bia = Upload::check('anh_bia', Upload::IMAGE_TYPES, 8);
    if (is_string($logo)) $err[] = 'Logo: ' . $logo;
    if (is_string($bia)) $err[] = 'Ảnh bìa: ' . $bia;
    if (!$err) {
        if (is_array($logo)) { $row['logo'] = Upload::storeImage($logo, $xa['id'], 400); Upload::deleteImage($xa['logo']); }
        elseif (post('xoa_logo') === '1') { Upload::deleteImage($xa['logo']); $row['logo'] = null; }
        if (is_array($bia)) { $row['anh_bia'] = Upload::storeImage($bia, $xa['id'], 1800); Upload::deleteImage($xa['anh_bia']); }
        elseif (post('xoa_bia') === '1') { Upload::deleteImage($xa['anh_bia']); $row['anh_bia'] = null; }
        $row['ngay_cap_nhat'] = now();
        DB::update('xa', $row, 'id = ?', array($xa['id']));
        audit('cai_dat', 'Thông tin trang xã');
        flash('success', 'Đã lưu thông tin trang xã.');
        redirect('quan-tri/cai-dat');
    }
}
$v = function ($k) use ($xa) { return isset($_POST[$k]) ? (string)$_POST[$k] : ($k === 'dien_tich' && $xa[$k] !== null ? so($xa[$k]) : (string)$xa[$k]); };
admin_start('Thông tin trang xã', null, '<a class="btn" href="' . h(u('')) . '" target="_blank" rel="noopener">' . icon('globe') . 'Xem trang công khai</a>');
echo map_assets();
if ($err) { echo '<div class="alert alert-error"><ul>'; foreach ($err as $e) echo '<li>' . h($e) . '</li>'; echo '</ul></div>'; }
echo '<form method="post" enctype="multipart/form-data" data-dirty-guard><div class="grid g2"><div class="card"><h2>Giới thiệu</h2>' . csrf_field();
echo '<label>Khẩu hiệu / câu giới thiệu ngắn<input name="khau_hieu" maxlength="255" value="' . h($v('khau_hieu')) . '" placeholder="Ví dụ: Vùng quê đáng sống bên dòng sông La"></label>';
echo '<label>Giới thiệu địa phương<span class="hint">Lịch sử hình thành, vị trí, thế mạnh… Hiển thị ở đầu trang công khai.</span><textarea name="gioi_thieu" rows="9">' . h($v('gioi_thieu')) . '</textarea></label>';
echo '<label>Diện tích tự nhiên toàn xã (ha)<input name="dien_tich" inputmode="decimal" value="' . h($v('dien_tich')) . '"></label>';
echo '<label class="check"><input type="checkbox" name="cong_khai" value="1"' . ((int)$xa['cong_khai'] === 1 ? ' checked' : '') . '>Công khai trang thông tin của xã (bỏ chọn để chỉ cán bộ đăng nhập mới xem được)</label></div>';
echo '<div><div class="card"><h2>Liên hệ</h2><label>Địa chỉ UBND xã<input name="dia_chi" value="' . h($v('dia_chi')) . '"></label><div class="form-grid"><label>Điện thoại<input name="dien_thoai" type="tel" value="' . h($v('dien_thoai')) . '"></label><label>Email công vụ<input name="email" type="email" value="' . h($v('email')) . '"></label></div><label>Thời gian tiếp nhận hồ sơ<input name="gio_tiep_nhan" value="' . h($v('gio_tiep_nhan')) . '" placeholder="Sáng 7h30–11h30, chiều 13h30–17h00, thứ Hai đến thứ Sáu"></label></div>';
echo '<div class="card"><h2>Hình ảnh</h2><p class="muted small">Logo là biểu trưng riêng do xã tự chịu trách nhiệm sử dụng. Khi chưa có, trang dùng chữ viết tắt tên xã.</p><label>Logo (vuông, PNG nền trong suốt đẹp nhất)<input type="file" name="logo" accept="image/png,image/jpeg,image/webp"></label>';
if ($xa['logo']) echo '<p><img src="/' . h($xa['logo']) . '" alt="" style="height:64px"> <label class="check" style="display:inline-flex"><input type="checkbox" name="xoa_logo" value="1">Xóa logo (dùng chữ viết tắt tên xã)</label></p>';
echo '<label>Ảnh bìa trang chủ (ảnh ngang, tối đa 8 MB)<input type="file" name="anh_bia" accept="image/jpeg,image/png,image/webp"></label>';
if ($xa['anh_bia']) echo '<p><img src="/' . h($xa['anh_bia']) . '" alt="" style="max-height:120px;border-radius:8px"><br><label class="check"><input type="checkbox" name="xoa_bia" value="1">Xóa ảnh bìa</label></p>';
echo '</div></div></div>';
echo '<div class="grid g2"><div class="card"><h2>Bản đồ xã</h2><p class="muted small">Chọn vị trí trung tâm (thường là trụ sở UBND) để bản đồ trên trang xã mở đúng chỗ. Bấm lên bản đồ hoặc dán tọa độ.</p>';
echo '<div class="map-box" data-map-picker data-lat="#vi_do" data-lng="#kinh_do"></div><div class="form-grid"><label>Vĩ độ<input id="vi_do" name="vi_do" inputmode="decimal" value="' . h($v('vi_do')) . '"></label><label>Kinh độ<input id="kinh_do" name="kinh_do" inputmode="decimal" value="' . h($v('kinh_do')) . '"></label><label>Mức thu phóng ban đầu<select name="ban_do_zoom"><option value="">Tự động</option>';
foreach (range(11, 17) as $z) echo '<option value="' . $z . '"' . ((int)$v('ban_do_zoom') === $z ? ' selected' : '') . '>' . $z . ($z === 14 ? ' (toàn xã)' : ($z === 16 ? ' (cụm dân cư)' : '')) . '</option>';
echo '</select></label></div></div>';
echo '<div class="card"><h2>Trợ lý ảo của xã</h2><p class="muted small">Nếu xã đã có chatbot (trợ lý ảo hỏi đáp thủ tục hành chính…) chạy trên một trang web riêng, dán địa chỉ https vào đây. Trang xã sẽ có nút “Hỏi trợ lý ảo” mở chatbot trong khung an toàn. Để trống để tắt.</p>';
echo '<label>Địa chỉ trang chatbot<input name="chatbot_url" type="url" maxlength="255" placeholder="https://…" value="' . h($v('chatbot_url')) . '"></label>';
echo '<p class="muted small">Chatbot phải cho phép nhúng trong khung (iframe). Nội dung trả lời do nhà cung cấp chatbot của xã chịu trách nhiệm.</p></div></div>';
echo '<div class="form-actions sticky-actions"><button class="btn btn-primary" type="submit">Lưu thông tin</button></div></form>';
admin_end();
