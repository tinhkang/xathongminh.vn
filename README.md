# Xã Thông Minh — xathongminh.vn

Nền tảng cơ sở dữ liệu thôn, tổ dân phố dùng chung cho xã, phường trên toàn quốc.
Mỗi xã một trang riêng (`thachha.xathongminh.vn`, `cambinh.xathongminh.vn`…), dùng chung một mã nguồn và một CSDL.

Nghiệp vụ và giao diện lấy gốc từ hệ thống CSDL thôn đã vận hành tại xã Hương Sơn (Hà Tĩnh);
kiến trúc theo Bé Ham Học: PHP thuần + MySQL, chạy trên hosting dùng chung, triển khai bằng gói zip.

## Chức năng (phiên bản 1.1)

| Nhóm | Nội dung |
|---|---|
| Nền tảng | Danh mục 34 tỉnh/thành, 3.321 xã/phường (sau sắp xếp 2025); tìm xã; đăng ký tham gia; khởi tạo xã + tài khoản quản trị; tên miền con / tên miền riêng; tạm dừng xã |
| Số liệu thôn | 49 chỉ tiêu lõi trong 7 nhóm (cán bộ thôn, dân số – lao động, đất đai, hạ tầng, kinh tế, SXKD, văn hóa – xã hội) + thông tin chung của thôn; xã ẩn chỉ tiêu lõi và thêm chỉ tiêu riêng |
| Quy trình | Kỳ cập nhật (6 tháng đầu/cuối năm, hạn gửi, khóa kỳ); thôn nhập → gửi → xã duyệt / yêu cầu bổ sung (ghi chú) / mở lại; duyệt lần lượt; so sánh với kỳ trước; lịch sử từng thay đổi; tệp đính kèm |
| Tổng hợp | Theo chỉ tiêu (cộng / bình quân, so với kỳ trước), bảng chi tiết từng thôn theo nhóm, xuất Excel, in |
| Excel | Mẫu số liệu cả xã (điền sẵn số liệu hiện có) → tải lên → xem trước, báo lỗi từng ô → xác nhận ghi (tùy chọn duyệt luôn); nhập danh sách thôn; nhập danh bạ |
| Trang công khai | Trang chủ xã (giới thiệu, thống kê, các thôn, bức tranh số liệu, danh bạ cán bộ: Lãnh đạo xã → Liên hệ theo lĩnh vực → Danh bạ đầy đủ), trang từng thôn, mã QR in sẵn, giữ QR cũ `/CongKhai/{id}` |
| Hòm thư góp ý | Gửi không cần đăng nhập, mã tra cứu, chống gửi trùng/gửi tràn; xã xử lý, phản hồi công khai, ghi chú nội bộ |
| Hồ sơ xã | Số liệu cấp xã theo kỳ (22 chỉ số, gợi ý từ thôn), thủ tục hành chính (tỷ lệ trước & đúng hạn); Nét riêng – điểm đến; Sản phẩm OCOP; Dự án – công trình + tiến độ; Cơ sở – thiết chế; Tin đời sống; Album ảnh |
| Bản đồ | Leaflet + OpenStreetMap (không cần key, đổi nguồn ô bản đồ bằng cấu hình); trang bản đồ toàn xã theo lớp; chọn tọa độ bằng cách bấm lên bản đồ |
| Trợ lý ảo | Mỗi xã gắn chatbot riêng (https), mở trong khung cách ly |
| Chuyển dữ liệu | Đọc tệp .sql của hệ thống CSDL thôn cũ (SQL Server) → xem trước → chuyển vào xã, giữ mã QR cũ |
| Quản trị | Tài khoản xã/thôn (cấp hàng loạt, mật khẩu tạm bắt buộc đổi, cấp lại, khóa), nhật ký thao tác, sao lưu toàn bộ dữ liệu xã ra Excel |

**Biểu trưng:** nền tảng không dùng Quốc huy. Logo nền tảng là biểu trưng Xã Thông Minh; trang mỗi xã dùng logo do xã tự tải lên (xã tự chịu trách nhiệm), chưa có thì hiện chữ viết tắt tên xã.

## Cấu trúc thư mục

```
index.php            Điểm vào duy nhất: nhận diện xã theo tên miền, chọn trang (Router)
install.php          Cài đặt lần đầu / nâng cấp cấu trúc CSDL (an toàn khi chạy lại)
health.php           Kiểm tra môi trường máy chủ
config.example.php   Mẫu cấu hình (sao chép thành config.php — KHÔNG đưa lên git)
includes/            Khởi động, CSDL, đăng nhập, nhận diện xã, lược đồ, giao diện khung
lib/XaThongMinh/     Nghiệp vụ: ChiTieu, HoSo (quy trình), TongHop, Xa, Xlsx, Upload
pages/platform/      Trang nền tảng xathongminh.vn
pages/public/        Trang công khai của xã
pages/admin/         Quản trị cấp xã/thôn
pages/shared/        Đăng nhập, đăng xuất, đổi mật khẩu
assets/              CSS, JS, phông Be Vietnam Pro, logo Xã Thông Minh, thư viện QR
data/dvhc.json       Danh mục đơn vị hành chính (MIT, thanglequoc/vietnamese-provinces-database)
storage/tep/         Tệp đính kèm (chặn truy cập trực tiếp)
uploads/             Ảnh công khai (logo, ảnh bìa)
tools/               Máy chủ thử cục bộ, kiểm thử tự động (không đưa lên hosting)
docs/                Hướng dẫn cài đặt & sử dụng
```

Xem `docs/HUONG-DAN.md` để cài đặt và vận hành.
