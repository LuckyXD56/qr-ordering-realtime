# Báo cáo đồ án W04 — Wraith Coffee

## Thông tin sinh viên

- Trường/Khoa: `[Điền thông tin]`
- Học phần/Lớp: `[Điền thông tin]`
- Sinh viên/Mã sinh viên: `[Điền thông tin]`
- Giảng viên hướng dẫn: `[Điền thông tin]`
- URL triển khai: `[Chỉ điền sau khi triển khai và kiểm tra]`

## 1. Giới thiệu

Wraith Coffee là hệ thống web hỗ trợ quy trình phục vụ quán cà phê/nhà hàng. Khách mở thực đơn theo QR của bàn và gửi món; bếp nhận đơn trên màn hình KDS; thu ngân xử lý bàn, hóa đơn và ca làm; quản trị viên quản lý thực đơn, kho và báo cáo.

Mục tiêu là giảm sai sót khi ghi nhận món, chuyển đơn đến bếp nhanh, tập trung thông tin bán hàng và theo dõi nguyên liệu. Đề tài thuộc W04, mức độ trung bình.

### Phạm vi

- Trong phạm vi: QR theo bàn, menu và size/topping, gọi thêm món, KDS thời gian thực, POS, phương thức cash/transfer/card, hóa đơn in 80 mm, gộp/tách bàn, tách hóa đơn, ca làm, báo cáo, BOM và giao dịch kho.
- Ngoài phạm vi: xử lý giao dịch thanh toán thực qua ngân hàng/cổng thanh toán, ứng dụng native iOS/Android và triển khai nhiều chi nhánh.
- Các lựa chọn cash/transfer/card chỉ ghi nhận phương thức thanh toán tại quầy, không xác nhận giao dịch với ngân hàng.

## 2. Người dùng và yêu cầu

| Vai trò | Chức năng |
|---|---|
| Khách hàng | Xem menu qua QR, chọn món/tùy chọn, ghi chú và gửi đơn |
| Nhân viên bếp | Nhận đơn, cập nhật đang làm/sẵn sàng/hoàn tất |
| Thu ngân | Xem bàn, gộp/tách bàn, tách hóa đơn, thanh toán và quản lý ca |
| Quản trị viên | Quản lý bàn, món, danh mục, tùy chọn, nguyên liệu và báo cáo |

### Yêu cầu chức năng

1. Tạo QR token cho từng bàn; token cũ không hợp lệ sau khi kết thúc phiên bàn.
2. Hiển thị danh mục, món còn bán và các tùy chọn khả dụng.
3. Kiểm tra giỏ hàng và tính giá lại ở máy chủ; hỗ trợ gọi thêm món trong phiên bàn.
4. Phát đơn đến KDS qua private WebSocket channel và cập nhật trạng thái.
5. Tạo hóa đơn, ghi nhận phương thức thanh toán, in hóa đơn và quản lý ca.
6. Gộp bàn, chuyển món, tách bill và xem doanh thu/món bán chạy.
7. Khai báo BOM, nhập/điều chỉnh tồn kho và ghi lịch sử giao dịch.

## 3. Thiết kế

### Kiến trúc

```mermaid
flowchart LR
    Customer[Khách / QR] -->|HTTP| Laravel[Laravel Web]
    Cashier[POS] -->|HTTP| Laravel
    Admin[Quản trị] -->|HTTP| Laravel
    Kitchen[KDS] <-->|Private WebSocket| Reverb[Laravel Reverb]
    Laravel -->|Transaction / Eloquent| MySQL[(MySQL)]
    Laravel -->|Sự kiện sau commit| Reverb
    Laravel --> Storage[(Laravel Storage)]
```

Laravel xử lý giao diện và nghiệp vụ, MySQL lưu dữ liệu, Reverb gửi sự kiện realtime tới KDS. Sự kiện đặt món và đổi trạng thái được phát sau khi transaction đã commit.

### Dữ liệu chính

| Bảng | Nội dung |
|---|---|
| `users` | Tài khoản nhân viên và role |
| `tables` | Bàn, trạng thái và QR token |
| `categories`, `products` | Danh mục và món |
| `product_options`, `product_product_option` | Size/topping và giá cộng thêm |
| `orders`, `order_items` | Phiên bàn, món, giá/tùy chọn tại thời điểm đặt |
| `invoices`, `shifts` | Thanh toán, thu ngân, ca làm |
| `ingredients`, `product_ingredients` | Tồn kho và công thức BOM |
| `stock_transactions` | Lịch sử nhập, trừ và điều chỉnh |

### Luồng đặt món

1. Máy chủ tìm bàn từ QR token; token không hợp lệ trả về 404.
2. Checkout kiểm tra số lượng, sản phẩm còn bán và tùy chọn thuộc sản phẩm.
3. Giá được tính từ dữ liệu máy chủ, không tin giá do trình duyệt gửi.
4. Trong transaction, khóa bàn, tạo hoặc lấy đơn hoạt động và lưu món.
5. Nếu có BOM, tính nhu cầu nguyên liệu, khóa tồn kho, từ chối nếu thiếu và ghi lịch sử trừ kho.
6. Sau commit, phát `OrderPlaced`; nếu lỗi, các thay đổi trong transaction được rollback.

### Bảo vệ và tính nhất quán

- QR token dài 32 ký tự và ẩn khỏi serialization thông thường của model bàn.
- Checkout giới hạn 30 yêu cầu/phút; kiểm tra sản phẩm, option, số lượng và ghi chú.
- Dùng giá trong database thay vì tin giá client gửi.
- Khóa bàn và nguyên liệu trong transaction; kiểm tra tồn trước khi trừ.
- Middleware phân quyền `admin`, `kitchen`, `cashier`; private channel `kitchen` chỉ cho nhân viên hợp lệ.

## 4. Công nghệ và cài đặt

PHP 8.4, Laravel 13, MySQL 8, Blade, Alpine.js, Tailwind CSS, Vite, Laravel Reverb và PHPUnit 12. Hướng dẫn chạy local/Docker nằm trong [README.md](../README.md).

Local: cài dependencies, cấu hình `.env`, chạy migration/seed một lần trên database mới, rồi chạy Laravel ở cổng 8000 và Reverb ở cổng 8080. Để kiểm tra bằng điện thoại, cần dùng cùng Wi-Fi, truy cập IP LAN của máy chủ và cho phép qua firewall theo chính sách của máy.

Seeder tạo dữ liệu mẫu bằng `create()` nên không chạy lại trên database đã có dữ liệu. Không công khai `.env` hoặc dùng tài khoản demo với mật khẩu mặc định trên hệ thống công khai.

## 5. Kiểm thử

Kết quả kiểm thử tự động đã chạy: **19 tests, 248 assertions — PASS**. Bộ test dùng SQLite in-memory và bao gồm:

- RBAC, khách chưa đăng nhập, QR token và quyền private channel.
- Giá server-side, option không hợp lệ, gọi thêm món và rollback khi thiếu nguyên liệu.
- KDS, thanh toán, QR rotation, gộp/tách bàn, tách hóa đơn và ca làm.
- CRUD quản trị, BOM, kho, báo cáo và top sản phẩm.

### Checklist kiểm thử thủ công trước khi nộp

- [ ] QR hợp lệ mở menu; token sai trả 404.
- [ ] Thử chọn size/topping, ghi chú và gọi thêm món.
- [ ] Kiểm tra đơn xuất hiện trên KDS và trạng thái cập nhật không cần tải lại trang.
- [ ] Đặt món vượt định lượng BOM; hệ thống không được tạo đơn hoặc trừ kho một phần.
- [ ] Thử POS: gộp/tách bàn, tách hóa đơn, phương thức thanh toán và in hóa đơn.
- [ ] Kiểm tra đóng ca, báo cáo doanh thu theo giờ và món bán chạy.
- [ ] Lưu ảnh/video kết quả kiểm thử thực tế, ngày thực hiện và môi trường.

## 6. Kịch bản video demo 5–7 phút

| Thời gian | Nội dung |
|---|---|
| 0:00–0:35 | Vấn đề, mục tiêu và tên đề tài |
| 0:35–1:00 | Vai trò và công nghệ |
| 1:00–2:00 | Khách quét QR, chọn món và gửi đơn |
| 2:00–3:00 | Đơn xuất hiện trên KDS; đổi trạng thái |
| 3:00–4:10 | POS, split/merge, chọn phương thức và hóa đơn |
| 4:10–5:00 | Ca làm, báo cáo và món bán chạy |
| 5:00–5:45 | BOM, transaction, phân quyền và kết quả test |
| 5:45–6:00 | Kết luận |

Lời dẫn: “Khách quét QR của bàn và gửi món. Máy chủ xác thực bàn, món và tùy chọn, tự tính giá rồi lưu đơn trong transaction. Sau khi lưu thành công, Laravel Reverb gửi sự kiện đến màn hình bếp. Thu ngân quản lý bàn, ghi nhận phương thức thanh toán và tạo hóa đơn. Quản trị viên theo dõi ca, doanh thu và tồn kho.”

Đây là kịch bản, không phải tệp video đã quay. Sinh viên cần tự ghi hình sản phẩm đang chạy, thuyết minh và lưu video 5–7 phút theo yêu cầu học phần. Không quay `.env`, mật khẩu hoặc dữ liệu cá nhân.

## 7. Hạn chế và kết luận

Thanh toán chưa tích hợp cổng giao dịch thật; deployment Docker và khả năng truy cập WebSocket từ điện thoại cần kiểm thử trên máy đích. Trước khi phát hành công khai cần dùng HTTPS/WSS, secrets riêng, giới hạn allowed origins và backup database.

Hệ thống hiện thực hóa luồng W04 từ khách đặt món bằng QR, bếp realtime đến POS, đồng thời bổ sung ca làm, báo cáo và quản lý BOM. Kết quả triển khai thực tế và URL phải được điền sau khi kiểm thử trên môi trường nộp bài.

## Checklist bàn giao

- [ ] Điền thông tin sinh viên/giảng viên/lớp và URL deployment.
- [ ] Đính kèm use case/wireframe và ảnh sản phẩm chạy thật.
- [ ] Lưu kết quả test/build cuối cùng.
- [ ] Kiểm tra deployment, QR trên điện thoại và WebSocket.
- [ ] Quay video demo 5–7 phút.
- [ ] Khai báo AI đã dùng và chuẩn bị giải thích mã nguồn.
- [ ] Không commit `.env`, credentials hoặc dữ liệu cá nhân.
