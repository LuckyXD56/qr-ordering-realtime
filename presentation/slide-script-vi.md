# Wraith Coffee — Kịch bản thuyết trình và hướng dẫn demo

Bộ tài liệu này dành cho phần trình bày khoảng 10 phút, gồm 4–5 phút demo trực tiếp. Hãy điền tên người trình bày trước khi sử dụng.

## Thời lượng dự kiến

| Slide | Nội dung | Thời gian |
|---|---|---:|
| 1 | Giới thiệu đề tài | 0:30 |
| 2 | Vấn đề và mục tiêu | 0:50 |
| 3 | Người dùng và quy trình | 0:55 |
| 4 | Kiến trúc hệ thống | 1:00 |
| 5 | Demo: khách gọi món bằng QR | 1:15 |
| 6 | Demo: màn hình bếp thời gian thực | 1:15 |
| 7 | Demo: POS và thanh toán | 1:05 |
| 8 | Quản lý cửa hàng và kho | 0:45 |
| 9 | Bảo mật và kiểm thử | 0:55 |
| 10 | Kết luận và hỏi đáp | 0:30 |
| **Tổng cộng** |  | **10:00** |

## Kịch bản thuyết trình

### 1. Wraith Coffee — Hệ thống gọi món QR và màn hình bếp thời gian thực (0:30)

“Em xin chào thầy/cô và các bạn. Hôm nay em xin trình bày Wraith Coffee, một hệ thống quản lý quán ăn cho phép khách gọi món bằng mã QR và gửi đơn đến màn hình bếp theo thời gian thực. Hệ thống còn kết nối quy trình với thu ngân, thanh toán và quản lý kho.”

### 2. Vấn đề và mục tiêu (0:50)

“Khi nhận món bằng cách ghi chép hoặc truyền miệng, thông tin món và yêu cầu của khách có thể bị thiếu hoặc sai. Bếp có thể nhận đơn chậm, còn thu ngân phải tổng hợp thông tin từ nhiều nơi. Mục tiêu của đề tài là kết nối khách hàng, bếp và thu ngân bằng cùng một dữ liệu đơn hàng, đồng thời giúp theo dõi trạng thái và hỗ trợ công việc quản lý cửa hàng.”

### 3. Người dùng và quy trình (0:55)

“Hệ thống có ba nhóm người dùng chính: khách hàng, nhân viên bếp và thu ngân. Quản trị viên phụ trách dữ liệu cửa hàng. Khách quét mã QR của bàn để chọn món và gửi đơn; bếp cập nhật trạng thái; thu ngân kiểm tra đơn và lập hóa đơn. Các bước này được liên kết với bàn và đơn hàng tương ứng.”

### 4. Kiến trúc hệ thống (1:00)

“Phần ứng dụng sử dụng Laravel và Blade, dữ liệu được lưu trong MySQL. Khi khách gửi đơn, máy chủ kiểm tra dữ liệu và lưu thay đổi trong một transaction. Sau khi lưu thành công, Laravel Reverb phát sự kiện đến private channel của màn hình bếp. Khi bếp cập nhật trạng thái, hệ thống cũng phát sự kiện để các màn hình liên quan nhận thay đổi.”

### 5. Demo: khách gọi món bằng QR (1:15)

**Thao tác:** Mở menu của bàn mẫu, chọn một món, chọn size hoặc topping hay thêm ghi chú, sau đó xác nhận đơn.

“Đây là giao diện khách mở từ mã QR của bàn. Khách có thể xem danh mục và món ăn, chọn size hoặc topping, thêm ghi chú rồi gửi đơn. Trước khi lưu, máy chủ kiểm tra bàn, món và các tùy chọn. Nếu bàn đã có đơn đang phục vụ, lượt gọi món mới có thể được gộp vào phiên hiện tại của bàn.”

### 6. Demo: màn hình bếp thời gian thực (1:15)

**Thao tác:** Mở `/kitchen` đã đăng nhập sẵn, cho thấy đơn mới xuất hiện rồi chuyển trạng thái sang “đang chế biến” và “sẵn sàng”.

“Sau khi khách gửi đơn, đơn hàng xuất hiện trên màn hình bếp mà không cần tải lại trang. Nhân viên có thể xem bàn, món, tùy chọn và ghi chú, sau đó cập nhật trạng thái theo tiến độ thực tế. Sự kiện chỉ được gửi sau khi transaction hoàn tất và màn hình bếp nhận dữ liệu qua kênh được phân quyền.”

### 7. Demo: POS và thanh toán (1:05)

**Thao tác:** Mở `/admin/cashier`, chọn bàn có đơn, kiểm tra tổng tiền, chọn phương thức thanh toán rồi mở hóa đơn.

“Ở màn hình thu ngân, nhân viên có thể xem bàn đang phục vụ và tổng tiền của đơn. Sau khi chọn phương thức thanh toán, hệ thống tạo hóa đơn và hiển thị biên lai. Khi hoàn tất thanh toán, bàn trở về trạng thái trống và mã QR của bàn được tạo lại. Hệ thống còn hỗ trợ gộp bàn, tách bàn và chia hóa đơn theo món.”

### 8. Quản lý cửa hàng và kho (0:45)

“Ngoài quy trình gọi món và thanh toán, quản trị viên có thể quản lý sản phẩm, danh mục, bàn và tùy chọn món. Hệ thống hỗ trợ định lượng nguyên liệu theo BOM và ghi nhận giao dịch trừ kho khi đơn được tạo. Ngoài ra còn có chức năng mở/đóng ca và báo cáo doanh thu.”

### 9. Bảo mật và kiểm thử (0:55)

“Hệ thống kiểm tra dữ liệu đơn ở phía máy chủ, giới hạn tần suất gửi checkout và phân quyền theo vai trò như bếp, thu ngân và quản trị viên. README của dự án ghi nhận bộ kiểm thử gồm 19 tests và 248 assertions, bao phủ QR checkout, kho/BOM, màn hình bếp, POS, ca làm, phân quyền và báo cáo.”

### 10. Kết luận và hỏi đáp (0:30)

“Tóm lại, Wraith Coffee kết nối quy trình từ khách gọi món bằng QR đến bếp, thu ngân và quản lý cửa hàng. Điểm em muốn nhấn mạnh trong phần demo là đơn hàng được chuyển đến bếp theo thời gian thực và quy trình thanh toán trên POS. Em xin cảm ơn thầy/cô và các bạn, em sẵn sàng trả lời câu hỏi.”

## Checklist chuẩn bị demo

### Trước ngày thuyết trình

- [ ] Mở ứng dụng và đăng nhập từng vai trò để kiểm tra tài khoản và dữ liệu mẫu.
- [ ] Kiểm tra Laravel, cơ sở dữ liệu và Reverb bằng cách tạo thử một đơn hàng.
- [ ] Xác nhận đơn xuất hiện ngay trên `/kitchen` và có thể cập nhật trạng thái.
- [ ] Thử một giao dịch thanh toán trong dữ liệu demo và mở hóa đơn.
- [ ] Chuẩn bị bàn và món riêng cho demo; không sử dụng dữ liệu khách hàng thật.
- [ ] Chuẩn bị ảnh chụp màn hình hoặc video ngắn làm phương án dự phòng.
- [ ] Không trình chiếu hoặc chia sẻ `.env`, mật khẩu, secret hay dữ liệu cá nhân.

### Trước khi bắt đầu

- [ ] Mở sẵn trang menu QR, màn hình bếp và trang thu ngân.
- [ ] Dùng các browser profile hoặc trình duyệt riêng cho từng vai trò vì session trong cùng trình duyệt có thể ghi đè nhau.
- [ ] Xác nhận Reverb đang chạy và KDS hiển thị trạng thái Live Sync.
- [ ] Đóng tab không liên quan, tắt thông báo và ẩn terminal có thông tin nhạy cảm.
- [ ] Lưu sẵn slide trên máy, không phụ thuộc Internet khi thuyết trình.

### Trình tự demo trực tiếp

1. Menu QR của bàn mẫu: thêm một món, chọn một tùy chọn và xác nhận đơn.
2. Màn hình bếp: chỉ ra đơn mới và chuyển trạng thái một lần.
3. Thu ngân: chọn bàn, kiểm tra số tiền và mở hóa đơn.
4. Quay lại slide để kết luận; không mở tất cả chức năng bổ sung nếu sắp hết giờ.

Các URL theo route hiện tại: menu `/menu/{qr_token}`, bếp `/kitchen`, thu ngân `/admin/cashier`, đăng nhập `/login`. Dùng host và port đã được kiểm tra trên máy demo.

### Phương án dự phòng

- Nếu đơn không xuất hiện trên màn hình bếp, kiểm tra Live Sync rồi tải lại một lần để xác nhận dữ liệu đã lưu. Nếu vẫn lỗi, dùng video/ảnh dự phòng và giải thích luồng bình thường gửi sự kiện qua Reverb.
- Nếu thanh toán bị lỗi, không gửi lại giao dịch nhiều lần; chuyển sang ảnh hóa đơn dự phòng và giải thích quy trình POS.
- Không chạy lệnh xóa cơ sở dữ liệu hoặc `migrate:fresh` trên dữ liệu cần giữ lại trước buổi thuyết trình.

## Câu hỏi có thể được hỏi

**Vì sao cần WebSocket?**  
Để màn hình bếp nhận đơn và trạng thái mới mà không cần liên tục tải lại trang.

**Hệ thống xác định bàn từ mã QR như thế nào?**  
URL menu gắn với QR token của bàn; máy chủ kiểm tra token trước khi hiển thị menu hoặc nhận checkout.

**Hệ thống có tin tổng tiền do trình duyệt gửi lên không?**  
Không chỉ dựa vào tổng tiền phía trình duyệt. Máy chủ kiểm tra sản phẩm và tùy chọn rồi tính giá từ dữ liệu hệ thống.

**Nếu cùng một bàn gọi thêm món thì sao?**  
Đơn mới được thêm vào đơn đang hoạt động của bàn đó.

**Hệ thống quản lý nguyên liệu thế nào?**  
BOM xác định lượng nguyên liệu cho mỗi món; hệ thống ghi nhận việc trừ kho khi nhận đơn.

**Nếu Reverb hoặc mạng bị gián đoạn thì sao?**  
Cập nhật trực tiếp có thể chưa hiển thị cho đến khi kết nối trở lại. Vì vậy cần chuẩn bị video/ảnh dự phòng và không khẳng định hệ thống có chế độ realtime offline nếu chưa kiểm thử.

## Lưu ý về tính chính xác

Thông tin tính năng và số liệu kiểm thử dựa trên README, route và controller của dự án. Trước buổi trình bày, hãy ưu tiên kết quả kiểm thử thực tế, đặc biệt với việc mở ca, thanh toán và kết nối Reverb.
