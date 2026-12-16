# Wraith Coffee — Hệ thống Quản lý Quán Cà Phê – Nhà Hàng (W04)
### Gọi món qua QR và Màn hình Bếp Thời gian thực (QR Ordering & Real-time KDS)

Hệ thống quản lý quán cà phê / nhà hàng chuẩn **W04**, cho phép thực khách quét mã QR tại bàn để xem thực đơn, tùy chỉnh Size/Topping và đặt món trực tiếp; đồng thời đồng bộ đơn hàng tức thời tới màn hình bếp (KDS) qua WebSocket (Laravel Reverb), hỗ trợ nghiệp vụ thu ngân POS, quản lý ca làm và trừ kho tự động theo định lượng (BOM).

Tài liệu phân tích, thiết kế, kiểm thử và kịch bản demo: [docs/project-report.md](docs/project-report.md).

---

## 1. Tính năng theo 3 mức độ ưu tiên

### Mức 1 — Cốt lõi bắt buộc (W04)
- **QR bàn & chống gọi món giả:** Mỗi bàn sở hữu `qr_token` riêng (`/menu/{qr_token}`); kiểm tra tính hợp lệ của phiên/bàn, trạng thái món khả dụng và giới hạn tần suất (`throttle:30,1`) nhằm ngăn gửi đơn giả mạo.
- **Thực đơn & Tùy chọn Size / Topping:** Phân loại danh mục, hiển thị hình ảnh, giá bán và các nhóm tùy chọn (`product_options`) cộng thêm đơn giá theo từng món.
- **Gộp đơn theo phiên bàn:** Các lượt gọi món bổ sung của cùng một bàn đang phục vụ được gộp vào cùng phiên để thu ngân theo dõi và thanh toán tập trung.
- **Màn hình bếp thời gian thực (KDS Realtime):** Kết nối WebSocket qua kênh bảo mật `PrivateChannel('kitchen')` (Laravel Reverb) phân quyền `admin`, `kitchen`, `cashier`; cập nhật tức thời các trạng thái xử lý đơn hàng (**Chờ xử lý** → **Đang pha chế/nấu** → **Hoàn tất / Đã phục vụ**).
- **Thanh toán & In hóa đơn khổ 80mm:** Thu ngân chốt thanh toán tại `/admin/cashier` và in hóa đơn nhiệt khổ 80mm (`/admin/cashier/invoice/{invoice}`).

### Mức 2 — Nghiệp vụ POS & Quản trị mở rộng
- **Gộp bàn & Tách bàn:** Cho phép gộp nhiều bàn sang một bàn hoặc tách món sang bàn khác ngay tại màn hình thu ngân (`/admin/cashier/merge`, `/admin/cashier/{table}/split-table`).
- **Tách hóa đơn (Split Bill):** Thanh toán tách phần theo món chọn trên cùng một bàn (`/admin/cashier/{table}/split-bill`).
- **Quản lý Ca làm việc (Shifts):** Mở ca, ghi nhận doanh thu phát sinh gắn với `shift_id` trên hóa đơn và chốt ca (`/admin/shifts`).
- **Báo cáo doanh thu:** Thống kê doanh thu theo ngày và khung giờ (`/admin/reports`).

### Mức 3 — Điểm cộng mở rộng (Bonus)
- **Định lượng nguyên liệu (BOM) & Tự động trừ kho:** Khai báo định mức nguyên liệu cho từng món (`product_ingredients`), tự động khấu trừ tồn kho (`ingredients`) và ghi lịch sử biến động kho (`stock_transactions`) khi khách đặt món; hỗ trợ nhập/điều chỉnh tồn kho tại `/admin/inventory`.

---

## 2. Công nghệ sử dụng (Tech Stack)

| Thành phần | Công nghệ / Phiên bản | Vai trò |
| :--- | :--- | :--- |
| **Ngôn ngữ & Backend** | PHP `^8.3` (vận hành trên PHP 8.4), Laravel `^13.17` | MVC, REST/Web endpoints, RBAC (`admin`, `kitchen`, `cashier`) |
| **Realtime WebSocket** | Laravel Reverb (`PrivateChannel('kitchen')`) | Phát sự kiện `OrderPlaced`, `OrderStatusUpdated` tức thời tới KDS |
| **Frontend & UI** | Blade, Alpine.js, Tailwind CSS, Vite | Giao diện Menu QR, KDS, Thu ngân POS và trang Quản trị |
| **PWA** | `manifest.json`, Service Worker (`public/sw.js`) | Hỗ trợ cài đặt ứng dụng web và trải nghiệm mượt trên thiết bị di động |
| **Cơ sở dữ liệu (Runtime)** | MySQL 8.0 (`DB_CONNECTION=mysql`) | Lưu trữ dữ liệu giao dịch, hóa đơn, ca làm và tồn kho |
| **Kiểm thử tự động** | PHPUnit `^12.5.12` + SQLite `:memory:` | Môi trường test cô lập trong bộ nhớ (`phpunit.xml`) |
| **Container hóa** | Docker & Docker Compose (`php:8.4-fpm-alpine`, `mysql:8.0`) | Đóng gói và triển khai đồng nhất |

---

## 3. Hướng dẫn cài đặt & Chạy hệ thống

### Cách 1: Cài đặt thủ công trên máy Local (PHP 8.3+/8.4 & MySQL 8.0)

1. **Di chuyển vào thư mục dự án và cài đặt thư viện:**
   ```bash
   composer install
   npm install
   npm run build
   ```

2. **Cấu hình môi trường `.env`:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Mở `.env` để cập nhật thông số MySQL 8.0 (`DB_DATABASE=wraith_coffee`, `DB_USERNAME`, `DB_PASSWORD`) và thông số Reverb (`REVERB_APP_ID`, `REVERB_APP_KEY`, `REVERB_APP_SECRET` — có thể sinh bằng `php artisan reverb:install` hoặc cấu hình tương ứng).

3. **Khởi tạo bảng dữ liệu, dữ liệu mẫu & liên kết storage:**
   ```bash
   php artisan migrate --seed
   php artisan storage:link
   ```

4. **Khởi chạy máy chủ Web và WebSocket Reverb (mở 2 terminal riêng):**
   ```bash
   # Terminal 1: Ứng dụng Laravel
   php artisan serve --host=0.0.0.0 --port=8000

   # Terminal 2: Máy chủ WebSocket Reverb
   php artisan reverb:start --host=0.0.0.0 --port=8080
   ```

5. **Truy cập hệ thống:**
   - Đăng nhập quản trị / nhân viên: `http://127.0.0.1:8000/login`
   - Menu gọi món bàn mẫu (`Bàn 1`): `http://127.0.0.1:8000/menu/table1_token_123`
   - Tài khoản mẫu (từ `DatabaseSeeder`, mật khẩu mặc định `password`):
     - Quản lý (`admin`): `admin@gmail.com`
     - Đầu bếp (`kitchen`): `kitchen@gmail.com`
     - Thu ngân (`cashier`): `cashier@gmail.com`

---

### Cách 2: Chạy bằng Docker Compose

Yêu cầu Docker Desktop có hỗ trợ Docker Compose. Compose sẽ dựng assets, chạy Nginx/PHP-FPM, MySQL và Reverb; ứng dụng tự chạy migration khi container khởi động.

1. Tạo `.env` mới (PowerShell):
   ```powershell
   Copy-Item .env.example .env
   composer install
   php artisan key:generate
   php artisan reverb:install
   ```
   Điền `DB_PASSWORD` khác rỗng và kiểm tra `APP_URL`. Không đưa `.env` lên GitHub.
2. Build và khởi động:
   ```bash
   docker compose up -d --build
   ```
3. Chỉ khi khởi tạo database mới, nạp dữ liệu mẫu một lần:
   ```bash
   docker compose exec app php artisan db:seed --force
   ```
   Seeder tạo tài khoản và dữ liệu mẫu, không chạy lại trên database đã có dữ liệu.
4. Mở `http://127.0.0.1:8000/login`. Để demo bằng điện thoại, dùng IP LAN của máy chạy Docker, kết nối cùng Wi-Fi và cho phép TCP `8000` (web) và `8080` (Reverb) trên mạng Private của Windows.

Theo dõi log bằng `docker compose logs -f app reverb`; dừng các container bằng `docker compose down`. Dữ liệu MySQL và tệp tải lên được lưu trong Docker volumes.

---

## 4. Kiểm thử tự động (Automated Testing)

Bộ kiểm thử được cấu hình trong `phpunit.xml` sử dụng **SQLite `:memory:`** độc lập hoàn toàn với cơ sở dữ liệu MySQL runtime:

```bash
php artisan test
```

Kết quả xác minh: **19 tests, 248 assertions (PASS)** bao gồm các nhóm kiểm thử:
- `SecurityAndRbacTest`: Phân quyền theo vai trò (`admin`, `kitchen`, `cashier`), bảo vệ kênh `PrivateChannel('kitchen')`, chống giả mạo token/đầu vào.
- `MenuCheckoutAndStockTest`: Đặt món qua QR, tùy chọn Size/Topping, gộp đơn phiên và tự động trừ kho BOM.
- `KitchenCashierShiftsTest`: Cập nhật trạng thái KDS, gộp/tách bàn, tách hóa đơn, thanh toán và quản lý ca làm.
- `AdminAndReportsTest`: Quản lý danh mục, món, bàn, tùy chọn, nguyên liệu kho và báo cáo doanh thu.
