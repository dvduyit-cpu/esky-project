# E-sky Portal – Laravel + MySQL

MVP mã nguồn bổ sung cho Laravel 12. Không kèm vendor, cần Composer tải framework và PHPWord. Không cần Node/npm để chạy giao diện CSS hiện có. PHP 8.2 trở lên (khuyến nghị 8.3/8.4), MySQL 8, các extension Laravel và PHPWord (PDO MySQL, DOM, XML, ZIP, mbstring, fileinfo...).

## 1. Cài trên Windows
Giải nén, mở PowerShell trong thư mục esky-project. Chạy:

```powershell
powershell -ExecutionPolicy Bypass -File .\install.ps1
cd ..\esky-web
```
Linux/macOS: `bash install.sh`, rồi `cd ../esky-web`.

## 2. MySQL
Tạo database `esky_db` với utf8mb4. Tạo user DB riêng, không dùng root trên production. Sửa `.env`:

```dotenv
APP_NAME=E-sky
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000
APP_LOCALE=vi
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=esky_db
DB_USERNAME=root
DB_PASSWORD=
SESSION_DRIVER=database
```
Điền mật khẩu thật của máy; cấu hình trên chỉ là ví dụ local. Trong `config/app.php`, đổi timezone thành `Asia/Ho_Chi_Minh`.

```bash
php artisan key:generate
php artisan migrate
php artisan db:seed --class=EskySeeder
php artisan tinker
```
Trong Tinker tạo admin với mật khẩu mạnh tự chọn (không dùng chuỗi mẫu):
```php
$user = new App\Models\User;
$user->name = 'Quản trị E-sky';
$user->email = 'admin@example.test';
$user->password = Illuminate\Support\Facades\Hash::make('THAY_BANG_MAT_KHAU_MANH');
$user->role = 'admin';
$user->save();
exit
```
`php artisan serve` rồi vào http://127.0.0.1:8000 và /admin.
Các role: admin, consultant (tư vấn), academic (giáo vụ), editor (truyền thông). Tạo tài khoản tương tự và thay role. Không có đăng ký tài khoản công khai.

## 3. Kiểm tra luồng nghiệp vụ
1. Đăng nhập admin; thêm khóa học, tin tức; chọn công khai.
2. Thêm kỳ thi có ngày và hạn đăng ký trong tương lai, công khai.
3. Mở trang công khai, đăng ký tư vấn; admin/tư vấn mở danh sách, cập nhật trạng thái.
4. Nộp hồ sơ, tải tệp thử không chứa dữ liệu thật, giữ mã hồ sơ; tra cứu bằng mã + SĐT.
5. Giáo vụ tìm theo SĐT, duyệt hồ sơ, tải tệp và xuất Word/CSV; tra cứu lại để kiểm tra trạng thái.

## 4. Biểu mẫu
Thay `storage/app/private/templates/phieu.docx` bằng mẫu chính thức, giữ các biến `${ho_ten}`, `${ngay_sinh}`, `${noi_sinh}`, `${cccd}`, `${so_dien_thoai}`, `${dia_chi}`, `${loai_chung_chi}`, `${ky_thi}`, `${ma_ho_so}`, `${ngay_dang_ky}`. Mẫu kèm theo chỉ minh họa. CSV UTF-8 BOM mở được bằng Excel (chọn cột SĐT là Text để giữ số 0 đầu). Chưa xuất XLSX/PDF hàng loạt.

## 5. Triển khai và giới hạn
Trỏ document root tới `public/`; APP_ENV=production, APP_DEBUG=false, HTTPS, quyền ghi storage/bootstrap/cache; cấu hình sao lưu DB và storage, bảo vệ APP_KEY. Không chạy key:generate lại khi đã có hồ sơ mã hóa. Không đưa .env vào Git. Cần giới hạn tổng dung lượng upload phía web server và PHP; quét tệp độc hại trước vận hành. Cần chính sách dữ liệu cá nhân, xác nhận thành phần hồ sơ, quyền nhân sự và mẫu chính thức trước thu thập thật. Mã hồ sơ ngẫu nhiên + SĐT dùng để tra cứu trạng thái; chưa có OTP. Nhân viên nhận yêu cầu qua danh sách nội bộ, chưa có email/Zalo. Chưa có chức năng tự bổ sung hồ sơ, lịch sử tư vấn nhiều lần, phân công nhân viên, xóa hồ sơ, quản lý học phí/chứng chỉ, kiểm toán tải tệp, 2FA hoặc quản lý nhiều cơ sở. Chưa kiểm thử tích hợp Laravel/MySQL trong môi trường này vì thiếu Composer và máy chủ DB. Không dùng trực tiếp cho dữ liệu thật trước kiểm thử và rà soát bảo mật.
