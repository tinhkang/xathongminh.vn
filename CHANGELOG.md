# Nhật ký phiên bản

## 1.1.0 — 14/12/2026
Hồ sơ xã, bản đồ, OCOP, dự án, trợ lý ảo và công cụ chuyển dữ liệu từ hệ thống cũ.
- **Bỏ hoàn toàn Quốc huy**: nền tảng dùng biểu trưng Xã Thông Minh riêng; trang xã dùng logo do xã tự tải lên, chưa có thì hiện chữ viết tắt tên xã.
- **Số liệu cấp xã** theo kỳ (22 chỉ số: dân cư, an sinh, kinh tế, giáo dục, y tế, môi trường, thủ tục hành chính); gợi ý tổng hợp từ thôn đã duyệt; kiểm tra logic hồ sơ TTHC; khối “Phục vụ người dân” với tỷ lệ giải quyết trước và đúng hạn.
- **Nội dung trang xã**: Nét riêng – điểm đến, Sản phẩm OCOP (hạng sao, chủ thể, liên kết mua hàng https), Dự án – công trình (tiến độ %, giải ngân, dòng thời gian), Cơ sở – thiết chế, Tin đời sống; ảnh đại diện + thư viện 30 ảnh; nổi bật, thứ tự, ẩn/hiện.
- **Album ảnh** của xã (tải nhiều ảnh một lần), xem ảnh phóng to.
- **Bản đồ** Leaflet (đóng gói sẵn, không cần key): trang `/ban-do` có lớp thôn/điểm đến/OCOP/dự án/cơ sở; bản đồ trên trang chủ và trang chi tiết; bộ chọn tọa độ trong quản trị. Nguồn ô bản đồ đổi bằng cấu hình `MAP_TILE_URL`.
- **Trợ lý ảo** theo từng xã: nút “Hỏi trợ lý ảo” mở chatbot của xã trong khung cách ly (chỉ nhận https, chỉ tải khi người dân bấm).
- **Chuyển dữ liệu hệ thống cũ** (SQL Server, mô hình Hương Sơn): tải tệp .sql → xem trước → chuyển vào một xã trong một giao dịch; chạy lại không tạo trùng; giữ mã QR cũ `/CongKhai/{id}` và `/thon-{tên}`.
- Tự nâng cấp cấu trúc CSDL sau khi chép gói cập nhật (không cần thao tác tay).
- 112 bài kiểm thử tự động toàn luồng.

## 1.0.0 — 12/12/2026
Bản đầu tiên, xây mới từ đầu trên kiến trúc PHP thuần + MySQL (như Bé Ham Học), nghiệp vụ và giao diện lấy gốc từ hệ thống CSDL thôn xã Hương Sơn.
- Nền tảng nhiều xã: tên miền con, đường dẫn `/x/{xã}`, tên miền riêng; danh mục 34 tỉnh / 3.321 xã; đăng ký tham gia; khởi tạo xã.
- Bộ chỉ tiêu lõi 49 chỉ tiêu + chỉ tiêu riêng của xã; ẩn chỉ tiêu lõi.
- Quy trình thôn nhập – xã duyệt theo kỳ; lịch sử thay đổi; tệp đính kèm; khóa kỳ.
- Tổng hợp toàn xã, so sánh kỳ trước, xuất Excel, in; nhập Excel có xem trước.
- Trang công khai xã, trang thôn, mã QR, danh bạ cán bộ (Lãnh đạo xã → Liên hệ theo lĩnh vực → Danh bạ đầy đủ), hòm thư góp ý có mã tra cứu.
- Tài khoản, nhật ký thao tác, sao lưu dữ liệu xã.
- 79 bài kiểm thử tự động toàn luồng trên Chrome.
