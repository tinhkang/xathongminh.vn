<?php
/**
 * Xã Thông Minh — cấu hình máy chủ.
 * Sao chép tệp này thành config.php rồi điền thông tin thật.
 * KHÔNG đưa config.php lên GitHub hay vào gói cập nhật.
 */

// Địa chỉ gốc của nền tảng (không có dấu / ở cuối).
define('APP_URL', 'https://xathongminh.vn');

// Tên miền gốc dùng để nhận diện xã theo tên miền con: thachha.xathongminh.vn → xã Thạch Hà.
define('BASE_DOMAIN', 'xathongminh.vn');

// true  = mỗi xã một tên miền con (cần bản ghi DNS *.xathongminh.vn và chứng chỉ HTTPS wildcard).
// false = dùng đường dẫn xathongminh.vn/x/thachha (chạy được ngay khi chưa có DNS wildcard).
// Cả hai kiểu đường dẫn luôn cùng chạy; giá trị này chỉ quyết định kiểu liên kết hệ thống tự sinh.
define('SUBDOMAIN_MODE', false);

define('APP_TIMEZONE', 'Asia/Ho_Chi_Minh');
define('APP_ENV', 'production'); // 'staging' để hiện dải cảnh báo môi trường thử nghiệm

define('DB_HOST', 'localhost');
define('DB_NAME', 'ten_csdl');
define('DB_USER', 'ten_dang_nhap_csdl');
define('DB_PASS', 'mat_khau_csdl');
define('DB_CHARSET', 'utf8mb4');
define('DB_PREFIX', 'xtm_');

// Chuỗi bí mật ngẫu nhiên (ít nhất 32 ký tự) — dùng để băm IP chống gửi tràn, không lưu IP thô.
define('APP_SECRET', 'thay-bang-chuoi-ngau-nhien-dai-it-nhat-32-ky-tu');

// Dung lượng tối đa mỗi tệp đính kèm (MB).
define('UPLOAD_MAX_MB', 10);

// Bản đồ (Leaflet). Mặc định dùng máy chủ ô bản đồ OpenStreetMap — không cần key.
// Khi lên quy mô lớn, đổi sang nguồn tự lưu hoặc nhà cung cấp khác chỉ bằng 2 dòng dưới đây.
define('MAP_TILE_URL', 'https://tile.openstreetmap.org/{z}/{x}/{y}.png');
define('MAP_ATTRIBUTION', '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>');
