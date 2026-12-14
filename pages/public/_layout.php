<?php
/** Khung trang công khai của xã (đầu trang, menu, chân trang). */

function public_gate()
{
    $xa = current_xa();
    if ((int)$xa['cong_khai'] !== 1 && !Auth::check()) {
        http_response_code(403);
        render_message($xa['ten'], 'Trang thông tin của xã đang tạm ẩn. Cán bộ vui lòng đăng nhập để xem.', false);
        echo '<p style="text-align:center"><a href="' . h(u('dang-nhap')) . '">Đăng nhập</a></p>';
        exit;
    }
}


function public_start($title, $desc = '', $active = '')
{
    $xa = current_xa();
    $tg = ten_goi_thon();
    if (!headers_sent()) header('Content-Type: text/html; charset=utf-8');
    echo head_tags($title, $desc);
    echo '<meta property="og:title" content="' . h($title) . '"><meta property="og:type" content="website">';
    if ($desc) echo '<meta property="og:description" content="' . h($desc) . '">';
    $og = !empty($GLOBALS['XTM_OG_IMAGE']) ? $GLOBALS['XTM_OG_IMAGE'] : $xa['anh_bia'];
    if ($og) echo '<meta property="og:image" content="' . h(abs_url('') . ltrim($og, '/')) . '">';
    echo '<link rel="stylesheet" href="' . h(asset('css/app.css')) . '"></head><body class="xa">' . staging_banner();
    echo '<a class="skip" href="#noi-dung">Bỏ qua phần đầu</a>';
    echo '<header class="mast"><div class="wrap brand"><a href="' . h(u('')) . '" class="brand-link">' . xa_mark($xa, 59) . '<span><strong>' . h(mb_strtoupper($xa['ten'], 'UTF-8')) . '</strong><small>' . h(ten_tinh($xa['ma_tinh'])) . ' · Cơ sở dữ liệu địa phương</small></span></a><div class="brand-right">Thông tin công khai<br>' . h($tg) . ' · số liệu · liên hệ</div></div></header>';
    $cnt = \XaThongMinh\NoiDung::counts($xa['id']);
    $links = array('' => 'Tổng quan');
    if (!empty($cnt['diem_den'])) $links['net-rieng'] = 'Nét riêng';
    $links['#cac-thon'] = 'Các ' . mb_strtolower($tg, 'UTF-8');
    $links['#so-lieu'] = 'Số liệu';
    if (!empty($cnt['ocop'])) $links['ocop'] = 'OCOP';
    if (!empty($cnt['du_an'])) $links['du-an'] = 'Dự án';
    $links['ban-do'] = 'Bản đồ';
    $links['#danh-ba'] = 'Danh bạ';
    $links['gop-y'] = 'Góp ý';
    echo '<nav class="nav" aria-label="Điều hướng chính"><div class="wrap nav-inner"><button class="menu" type="button" aria-expanded="false" aria-controls="links">☰ Danh mục</button><div class="links" id="links">';
    foreach ($links as $href => $label) {
        $url = starts_with($href, '#') ? u('') . $href : u($href);
        echo '<a href="' . h($url) . '"' . ($active === $href ? ' class="active" aria-current="page"' : '') . '>' . h($label) . '</a>';
    }
    echo '</div><a class="btn sm" href="' . h(u(Auth::check() ? 'quan-tri' : 'dang-nhap')) . '">' . (Auth::check() ? 'Trang quản trị' : 'Đăng nhập') . '</a></div></nav><main id="noi-dung">';
}

function public_end()
{
    $xa = current_xa();
    echo '</main><footer class="footer" id="lien-he"><div class="wrap footergrid"><div><h3>' . h($xa['ten']) . '</h3><p>' . h($xa['khau_hieu'] ?: 'Thông tin địa phương dành cho người dân, tổ chức và người quan tâm tìm hiểu.') . '</p></div>';
    echo '<div><h3>Liên hệ</h3>';
    if ($xa['dia_chi']) echo '<p>' . h($xa['dia_chi']) . '</p>';
    if ($xa['dien_thoai']) echo '<a href="tel:' . h(tel($xa['dien_thoai'])) . '">☎ ' . h($xa['dien_thoai']) . '</a>';
    if ($xa['email']) echo '<a href="mailto:' . h($xa['email']) . '">' . h($xa['email']) . '</a>';
    if ($xa['gio_tiep_nhan']) echo '<p>' . h($xa['gio_tiep_nhan']) . '</p>';
    if (!$xa['dia_chi'] && !$xa['dien_thoai'] && !$xa['email']) echo '<p>UBND ' . h($xa['ten']) . ', ' . h(ten_tinh($xa['ma_tinh'])) . '</p>';
    echo '</div><div><h3>Tra cứu và kết nối</h3><a href="' . h(u('gop-y')) . '">Gửi góp ý, kiến nghị</a><a href="' . h(u('gop-y/tra-cuu')) . '">Tra cứu thư góp ý</a><a href="https://dichvucong.gov.vn/" target="_blank" rel="noopener">Cổng dịch vụ công quốc gia</a><a href="' . h(u('dang-nhap')) . '">Đăng nhập cán bộ</a></div></div>';
    echo '<div class="wrap footnote">Trang thông tin ' . h($xa['ten']) . ' trên nền tảng <a href="' . h(platform_url()) . '">Xã Thông Minh</a>. Số liệu được ' . h(ten_goi_thon(true)) . ' cập nhật và xã duyệt theo kỳ.</div></footer>';
    if (!empty($xa['chatbot_url']) && preg_match('#^https://#i', $xa['chatbot_url'])) {
        echo '<button type="button" class="bot-fab" id="bot-fab" aria-controls="bot-panel" aria-expanded="false"><span aria-hidden="true">💬</span> Hỏi trợ lý ảo</button>';
        echo '<div class="bot-panel" id="bot-panel" role="dialog" aria-label="Trợ lý ảo ' . h($xa['ten']) . '" hidden><div class="bot-head"><b>Trợ lý ảo ' . h(ten_ngan($xa['ten'])) . '</b><a href="' . h($xa['chatbot_url']) . '" target="_blank" rel="noopener" title="Mở trong cửa sổ mới">↗</a><button type="button" id="bot-close" aria-label="Đóng">✕</button></div>';
        echo '<iframe data-src="' . h($xa['chatbot_url']) . '" title="Trợ lý ảo" sandbox="allow-scripts allow-same-origin allow-forms allow-popups" referrerpolicy="no-referrer" loading="lazy"></iframe><p class="bot-note">Câu trả lời của trợ lý ảo chỉ mang tính tham khảo; thông tin chính thức liên hệ UBND xã.</p></div>';
    }
    echo '<script src="' . h(asset('js/app.js')) . '" defer></script></body></html>';
}

/** Thẻ nội dung (nét riêng, OCOP, dự án, cơ sở, tin) dùng chung cho trang chủ và trang danh mục. */
function nd_card(array $r)
{
    $types = \XaThongMinh\NoiDung::types();
    $T = $types[$r['loai']];
    $a = \XaThongMinh\NoiDung::attrs($r);
    $label = isset($a['phan_loai']) ? $a['phan_loai'] : (isset($a['so_sao']) ? 'OCOP ' . $a['so_sao'] : '');
    $out = '<a class="nd-card" href="' . h(u('noi-dung/' . $r['id'])) . '"><div class="nd-pic">';
    $out .= $r['anh'] ? '<img src="/' . h($r['anh']) . '" alt="" loading="lazy">' : '<span aria-hidden="true">' . h(initials($r['tieu_de'])) . '</span>';
    if ($label !== '') $out .= '<em>' . h($label) . '</em>';
    $out .= '</div><div class="nd-body"><h3>' . h($r['tieu_de']) . '</h3>';
    if ($r['loai'] === 'du_an') {
        $p = \XaThongMinh\NoiDung::tienDo($r['id']);
        $tt = \XaThongMinh\NoiDung::trangThaiDuAn();
        if ($p) $out .= '<div class="prog" role="img" aria-label="Tiến độ ' . (int)$p['tien_do'] . '%"><i style="width:' . (int)$p['tien_do'] . '%"></i></div><p class="nd-meta">' . h($tt[$p['trang_thai']]) . ' · <b>' . (int)$p['tien_do'] . '%</b> · cập nhật ' . h(ngay($p['ngay'])) . '</p>';
    } elseif ($r['loai'] === 'tin') {
        $out .= '<p class="nd-meta">' . h(ngay(!empty($a['ngay']) ? $a['ngay'] : $r['ngay_tao'])) . '</p>';
    }
    if ($r['tom_tat']) $out .= '<p>' . h(mb_strimwidth($r['tom_tat'], 0, 150, '…', 'UTF-8')) . '</p>';
    if ($r['loai'] === 'ocop' && !empty($a['chu_the'])) $out .= '<p class="nd-meta">' . h($a['chu_the']) . '</p>';
    return $out . '</div></a>';
}

/** Đường dẫn trang danh mục của từng loại nội dung. */
function nd_list_path($loai)
{
    $m = array('diem_den' => 'net-rieng', 'ocop' => 'ocop', 'du_an' => 'du-an', 'co_so' => 'co-so', 'tin' => 'tin-tuc');
    return isset($m[$loai]) ? $m[$loai] : '';
}
