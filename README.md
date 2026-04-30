# 📸 Hệ Thống Nhận Diện Khuôn Mặt Sự Kiện (AI Face Recognition)

Hệ thống quản lý và nhận diện khuôn mặt tự động trong các sự kiện, được xây dựng với sự kết hợp mạnh mẽ giữa **Laravel (Filament PHP)** cho phần quản lý và **Python (OpenCV & dlib)** cho lõi xử lý AI trí tuệ nhân tạo (chạy hoàn toàn Local).

## ✨ Tính Năng Nổi Bật

- **Quản lý Thành Viên:** Tạo hồ sơ thành viên và tải lên các ảnh mẫu để AI mã hóa (Encoding) đặc điểm khuôn mặt.
- **Quản lý Sự Kiện & Hình Ảnh:** Upload hàng loạt hình ảnh của sự kiện để chuẩn bị phân tích.
- **Nhận Diện Khuôn Mặt AI (Local Processing):**
  - Quét, phát hiện và cắt xuất tất cả các khuôn mặt có trong một bức ảnh tập thể.
  - Tự động đối chiếu và định danh thành viên dựa trên dữ liệu đã học.
  - Quá trình phân tích chạy ngầm ngầm (Asynchronous Background Jobs) không làm gián đoạn trải nghiệm người dùng.
- **Giao Diện Phân Tích Chuyên Nghiệp:**
  - Modal xem trước kết quả trực quan với bố cục chia đôi (50/50).
  - Tự động vẽ khung định vị (Bounding Boxes) bao quanh khuôn mặt trên ảnh gốc.
  - Hiển thị tên thành viên tương ứng một cách tinh tế khi tương tác.
- **Tối ưu Hóa:** Xử lý góc xoay ảnh do lỗi EXIF, tự động dọn dẹp cache tiến trình và loại bỏ việc phân tích trùng lặp ảnh cũ.

## 🛠 Công Nghệ Sử Dụng

### Backend & Quản Trị (PHP)
- **Framework:** Laravel 11.x / 12.x
- **Admin Panel:** Filament PHP v3
- **Cơ sở dữ liệu:** MySQL
- **Xử lý nền:** Laravel Queue & Jobs

### Lõi Trí Tuệ Nhân Tạo (Python)
- **Ngôn ngữ:** Python 3.10+
- **Thư viện AI:** `face_recognition`, `dlib`, `opencv-python`
- **Xử lý ảnh:** `Pillow` (hỗ trợ đọc cấu hình định dạng EXIF orientation)
- **Tích hợp:** PHP giao tiếp với Python script thông qua `symfony/process` và trao đổi dữ liệu định dạng JSON.

## 🚀 Hướng Dẫn Cài Đặt

### Yêu Cầu Hệ Thống
- PHP 8.2 trở lên
- Composer
- Node.js & NPM
- Python 3.10+
- CMake (để biên dịch thư viện dlib)

### 1. Cài đặt Backend (Laravel)
```bash
git clone <repository_url>
cd nhandienface
composer install
npm install
npm run build
cp .env.example .env
php artisan key:generate
```

Cấu hình cơ sở dữ liệu trong file `.env` (DB_DATABASE, DB_USERNAME, DB_PASSWORD) và chạy Migration:
```bash
php artisan migrate
```

Tạo thư mục liên kết cho ảnh tải lên:
```bash
php artisan storage:link
```

### 2. Cài đặt AI (Python)
Đảm bảo bạn đã cài đặt Python. Di chuyển vào thư mục `python_ai` và cài đặt các thư viện cần thiết:
```bash
pip install cmake
pip install face_recognition opencv-python dlib Pillow
```
*Lưu ý đối với Windows: Việc cài đặt `dlib` yêu cầu Visual Studio Build Tools (hỗ trợ C++).*

### 3. Khởi chạy hệ thống
Khởi động server phát triển của Laravel:
```bash
php artisan serve
```

Khởi động hệ thống hàng đợi để xử lý ảnh ngầm (bắt buộc để AI hoạt động):
```bash
php artisan queue:work --timeout=300
```

Truy cập trang quản trị tại: `http://localhost:8000/admin` (hoặc cổng tương ứng được cấp).

## ⚡ Cách Chạy Dự Án (Quick Start)

Sau khi đã cài đặt xong, mỗi lần muốn khởi động dự án bạn cần thực hiện song song 2 lệnh sau:

1. **Mở Terminal 1 - Chạy Server PHP:**
   ```bash
   php artisan serve --port=8002
   ```
2. **Mở Terminal 2 - Chạy Queue Worker (Bắt buộc để AI hoạt động):**
   ```bash
   php artisan queue:work --timeout=300
   ```
3. **Sử dụng:**
   Mở trình duyệt truy cập địa chỉ `http://127.0.0.1:8000/admin` và đăng nhập vào Dashboard.

> **Lưu ý:** Nếu bạn không chạy lệnh `queue:work`, nút "Phân tích khuôn mặt AI" sẽ không có tác dụng vì tác vụ AI được đẩy vào hàng đợi xử lý ngầm.

## 💡 Quy Trình Sử Dụng
1. Truy cập trang **Thành viên**, thêm thông tin và upload 1-3 bức ảnh chụp rõ khuôn mặt của thành viên đó.
2. Truy cập trang **Sự kiện**, tạo một sự kiện mới.
3. Trong giao diện sự kiện, tải lên các bức hình sự kiện (chụp tập thể, chụp cá nhân...).
4. Nhấn **"Phân tích khuôn mặt AI"**. Hệ thống sẽ tự động chuyển việc cho Python chạy nền.
5. Sau khi hoàn tất, nhấn vào biểu tượng **Con mắt** tại mỗi ảnh để xem kết quả khung ảnh định vị và tên người được nhận diện.

## 🛡️ Cấu Trúc Thư Mục Quan Trọng
- `app/Filament/`: Code logic liên quan đến giao diện Admin (Quản lý Event, Member).
- `app/Jobs/`: Nơi chứa `AnalyzeEventJob.php` gọi script Python ngầm.
- `python_ai/`: Nơi chứa các tệp mã nguồn Python xử lý AI (`encode_faces.py`, `recognize_faces.py`).
- `storage/app/public/`: Nơi lưu trữ an toàn toàn bộ dữ liệu ảnh upload và ảnh cắt khuôn mặt.

---
*Dự án được phát triển dưới sự đồng hành của Antigravity AI IDE.*
