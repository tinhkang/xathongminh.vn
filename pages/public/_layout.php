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

function xa_logo(array $xa) { return $xa['logo'] ? '/' . $xa['logo'] : asset('img/quoc-huy.png'); }

function public_start($title, $desc = '', $active = '')
{
    $xa = current_xa();
    $tg = ten_goi_thon();
    if (!headers_sent()) header('Content-Type: text/html; charset=utf-8');
    echo head_tags($title, $desc);
    echo '<meta property="og:title" content="' . h($title) . '"><meta property="og:type" content="website">';
    if ($desc) echo '<meta property="og:description" content="' . h($desc) . '">';
    if ($xa['anh_bia']) echo '<meta property="og:image" content="' . h(abs_url('') . ltrim($xa['anh_bia'], '/')) . '">';
    echo '<link rel="stylesheet" href="' . h(asset('css/app.css')) . '"></head><body class="xa">' . staging_banner();
    echo '<a class="skip" href="#noi-dung">Bỏ qua phần đầu</a>';
    echo '<header class="mast"><div class="wrap brand"><a href="' . h(u('')) . '" class="brand-link"><img src="' . h(xa_logo($xa)) . '" alt="" width="59" height="60"><span><strong>' . h(mb_strtoupper($xa['ten'], 'UTF-8')) . '</strong><small>' . h(ten_tinh($xa['ma_tinh'])) . ' · Cơ sở dữ liệu địa phương</small></span></a><div class="brand-right">Thông tin công khai<br>' . h($tg) . ' · số liệu · liên hệ</div></div></header>';
    $links = array('' => 'Tổng quan', '#cac-thon' => 'Các ' . mb_strtolower($tg, 'UTF-8'), '#so-lieu' => 'Số liệu', '#danh-ba' => 'Danh bạ cán bộ', 'gop-y' => 'Góp ý', '#lien-he' => 'Liên hệ');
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
    echo '<script src="' . h(asset('js/app.js')) . '" defer></script></body></html>';
}
