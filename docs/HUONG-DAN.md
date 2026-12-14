# Hướng dẫn cài đặt và vận hành Xã Thông Minh

## 1. Yêu cầu máy chủ

- PHP 7.4 trở lên (khuyên dùng 8.1+), các tiện ích: `pdo_mysql`, `mbstring`, `zip`, `fileinfo`, `gd`, `json`.
- MySQL 5.7+ hoặc MariaDB 10.3+, bảng mã `utf8mb4`.
- Apache hoặc LiteSpeed có `mod_rewrite` (hosting iNET đáp ứng).

## 2. Cài đặt lần đầu

1. Tạo CSDL trống (utf8mb4) và tài khoản CSDL trên hosting.
2. Tải gói `xathongminh-v1.0.0.zip` lên thư mục gốc website của tên miền `xathongminh.vn`, giải nén.
3. Sao chép `config.example.php` thành `config.php`, điền:
   - `APP_URL` = `https://xathongminh.vn`, `BASE_DOMAIN` = `xathongminh.vn`
   - `SUBDOMAIN_MODE` = `false` khi chưa có DNS wildcard (xem mục 3), đổi thành `true` khi đã có.
   - Thông tin CSDL, `APP_SECRET` (chuỗi ngẫu nhiên ≥ 32 ký tự).
4. Mở `https://xathongminh.vn/health.php` — mọi dòng phải "Đạt".
5. Mở `https://xathongminh.vn/install.php`, tạo tài khoản **quản trị nền tảng**. Hệ thống tự tạo bảng, nạp 34 tỉnh/3.321 xã và 49 chỉ tiêu lõi.
6. (Khuyến nghị) Xóa `install.php` khỏi máy chủ sau khi cài; khi cần nâng cấp CSDL thì tải lên lại.

## 3. Tên miền con cho từng xã

Có hai kiểu địa chỉ, **luôn cùng chạy**:

| Kiểu | Ví dụ | Điều kiện |
|---|---|---|
| Đường dẫn | `xathongminh.vn/x/thachha` | Chạy ngay, không cần cấu hình thêm |
| Tên miền con | `thachha.xathongminh.vn` | Cần DNS + HTTPS wildcard |

Bật tên miền con:
1. Tại nơi quản lý DNS (iNET): thêm bản ghi `A` với tên `*` trỏ về IP hosting.
2. Trên hosting: thêm **tên miền con wildcard** `*.xathongminh.vn` trỏ cùng thư mục với `xathongminh.vn` (hoặc nhờ kỹ thuật iNET bật).
3. Cài chứng chỉ SSL wildcard `*.xathongminh.vn` (Let's Encrypt qua DNS hoặc chứng chỉ trả phí).
4. Đổi `SUBDOMAIN_MODE` thành `true` trong `config.php` để mã QR, liên kết hệ thống sinh theo tên miền con.

Xã muốn dùng tên miền riêng (ví dụ `csdlthon.huongson.gov.vn`): trỏ DNS về hosting, thêm tên miền vào hosting, rồi khai báo trong **Quản trị nền tảng → Xã/phường → Cấu hình → Tên miền riêng**.

## 4. Quy trình đưa một xã vào sử dụng

**Quản trị nền tảng** (`xathongminh.vn/quan-tri`):
1. Xã/phường tham gia → Thêm xã/phường → chọn tỉnh, xã → kiểm tra tên miền con → Khởi tạo.
2. Gửi cho cán bộ xã: địa chỉ trang, tên đăng nhập, mật khẩu tạm (hiển thị một lần).
   Xã gửi đăng ký từ trang chủ thì vào mục **Đăng ký tham gia → Khởi tạo** (thông tin điền sẵn).

**Cán bộ xã** (`tenxa.xathongminh.vn/quan-tri`) làm theo danh sách "Bắt đầu sử dụng" ở trang Tổng quan:
1. Đổi mật khẩu lần đầu.
2. **Danh sách thôn**: dán tên các thôn (mỗi dòng một tên) hoặc nhập từ Excel.
3. **Tài khoản → Cấp tài khoản cho thôn**: in/sao chép danh sách gửi các trưởng thôn qua Zalo.
4. **Thông tin trang xã**: giới thiệu, liên hệ, logo, ảnh bìa.
5. **Danh bạ cán bộ**: thêm cán bộ (đánh dấu Lãnh đạo), gán **Liên hệ theo lĩnh vực**.
6. (Tùy chọn) **Bộ chỉ tiêu**: ẩn chỉ tiêu không dùng, thêm chỉ tiêu riêng.
7. **Mã QR thôn**: in dán tại nhà văn hóa.

## 5. Nhập và duyệt số liệu mỗi kỳ

- Hệ thống tự tạo kỳ hiện tại; tạo kỳ mới, đặt hạn gửi, khóa kỳ tại **Kỳ cập nhật**.
- **Cán bộ thôn**: Nhập số liệu → Lưu (lưu nháp bao nhiêu lần cũng được) → **Lưu và gửi xã duyệt**. Mỗi ô có ghi "Kỳ trước: …" để đối chiếu.
- **Cán bộ xã**: **Duyệt số liệu** → **Duyệt lần lượt** → xem từng hồ sơ (ô khác kỳ trước được tô màu) → **Duyệt** hoặc ghi nội dung rồi **Yêu cầu bổ sung**. Hồ sơ đã duyệt muốn sửa thì **Mở lại**.
- Số hóa biểu mẫu giấy: **Nhập từ Excel → Tải mẫu số liệu** (mỗi dòng một thôn) → điền → tải lên → xem trước → xác nhận (có thể chọn duyệt luôn).
- **Tổng hợp toàn xã**: xem theo chỉ tiêu hoặc bảng chi tiết, xuất Excel, in. Trang công khai chỉ dùng số liệu **đã duyệt**.

## 5a. Hồ sơ xã, bản đồ, trợ lý ảo (từ 1.1)

- **Số liệu cấp xã** (menu Hồ sơ xã → Số liệu cấp xã): chọn kỳ, nhập các chỉ số chung của xã. Ô có nút “Gợi ý từ thôn” lấy tổng của các thôn đã duyệt cùng kỳ — xã kiểm tra rồi bấm để dùng. Số liệu thủ tục hành chính lấy từ Bộ phận một cửa; trang chủ tự tính tỷ lệ trước & đúng hạn.
- **Nét riêng, OCOP, Dự án, Cơ sở, Tin**: mỗi mục có ảnh đại diện, thư viện ảnh (tối đa 30), vị trí trên bản đồ, nổi bật/thứ tự, ẩn/hiện. Dự án có phần **Tiến độ thực hiện** ở cuối trang sửa — mỗi lần cập nhật ghi một dòng (ngày, trạng thái, %, giải ngân, ghi chú).
- **Album ảnh**: ảnh cảnh quan, hoạt động; chỉ đăng ảnh xã có quyền sử dụng.
- **Bản đồ**: vào *Thông tin trang xã* chọn tâm bản đồ (bấm lên bản đồ hoặc dán tọa độ từ Google Maps). Thôn có tọa độ nhà văn hóa sẽ hiện trên bản đồ.
  - Mặc định dùng máy chủ ô bản đồ của OpenStreetMap: **không cần key**, nhưng phải giữ dòng ghi công © OpenStreetMap (đã có sẵn) và không tải hàng loạt. Khi lượng truy cập lớn, đổi `MAP_TILE_URL` / `MAP_ATTRIBUTION` trong `config.php` sang nguồn tự lưu (PMTiles) hoặc nhà cung cấp có cam kết dịch vụ — không phải sửa mã.
- **Trợ lý ảo**: dán địa chỉ https của chatbot xã vào *Thông tin trang xã*. Chatbot phải cho phép nhúng trong khung (iframe). Khung chatbot chỉ được tải khi người dân bấm nút.
- **Biểu trưng**: không dùng Quốc huy. Xã tải logo riêng ở *Thông tin trang xã*; không có logo thì hiện chữ viết tắt tên xã.

## 5b. Chuyển dữ liệu từ hệ thống cũ (SQL Server)

Dành cho xã đang chạy hệ thống CSDL thôn bản ASP.NET (như Hương Sơn).
1. Trên SQL Server Management Studio: chuột phải CSDL → **Tasks → Generate Scripts** → chọn bảng (hoặc tất cả) → **Advanced → Types of data to script = Data only** → lưu `.sql`.
2. Khởi tạo xã trên nền tảng (nếu chưa có), rồi tải bản sao lưu dữ liệu xã đó.
3. Quản trị nền tảng → **Chuyển dữ liệu hệ thống cũ** → tải tệp → xem trước số dòng từng loại → chọn xã nhận, đợt gán cho số liệu theo năm → **Chuyển dữ liệu**.
4. Kiểm tra *Tổng hợp toàn xã*, cấp tài khoản thôn mới, tải lại ảnh.
5. Trỏ tên miền cũ (ví dụ `huongson.xathongminh.com`) về nền tảng và khai báo làm *tên miền riêng* của xã: mã QR cũ `/CongKhai/{số}` và `/thon-{tên}` tự chuyển sang trang mới.

Công cụ chỉ đọc câu INSERT trong tệp (không chạy SQL), chạy trong một giao dịch (lỗi là hoàn tác hết) và chạy lại được nhiều lần mà không tạo trùng.

## 6. Bảo mật đã có sẵn

- Mật khẩu băm bcrypt; mật khẩu tạm bắt buộc đổi; khóa 15 phút sau 5 lần đăng nhập sai.
- Phiên đăng nhập gắn với đúng xã: tài khoản xã này không đăng nhập được xã khác; cán bộ thôn chỉ thấy thôn mình.
- Mọi biểu mẫu có mã chống giả mạo (CSRF); mọi truy vấn dùng tham số.
- Tệp đính kèm kiểm tra cả đuôi và nội dung thật, lưu ngoài vùng web, chỉ người có quyền tải được.
- Chặn truy cập trực tiếp `config.php`, `includes/`, `lib/`, `storage/`, `data/`.
- Hòm thư: chống gửi tràn (băm IP, không lưu IP thô), bẫy máy gửi tự động, chống gửi trùng khi tải lại trang.
- Nhật ký thao tác cho từng xã và toàn nền tảng; xã tự tải bản sao lưu.

## 7. Nâng cấp phiên bản

1. Sao lưu CSDL (Export trên hosting) và thư mục `uploads/`, `storage/`.
2. Tải gói cập nhật (chỉ gồm tệp thay đổi), giải nén đè. Không ghi đè `config.php`.
3. Mở trang bất kỳ: hệ thống **tự nâng cấp cấu trúc CSDL** ở lượt truy cập đầu tiên (có khóa để chỉ chạy một lần). Có thể kiểm tra lại tại `/install.php` → **Kiểm tra & nâng cấp cấu trúc CSDL**.

## 8. Thử nghiệm cục bộ (dành cho kỹ thuật)

```
cp config.example.php config.php   # BASE_DOMAIN=localhost, SUBDOMAIN_MODE=true, APP_ENV=staging
php -S 0.0.0.0:8080 tools/dev-router.php
./tools/kiem-thu/reset.sh          # cài lại CSDL thử
node tools/kiem-thu/e2e.js         # 112 bài kiểm thử toàn luồng trên Chrome
```
Trình duyệt Chrome tự hiểu `thachha.localhost:8080` là máy mình nên thử được cả tên miền con.
