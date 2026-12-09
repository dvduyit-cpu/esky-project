# E-sky Portal – Laravel + MySQL

Ứng dụng Laravel 12 + PHPWord. Dùng Composer để cài thư viện từ composer.lock. Không cần Node/npm để chạy giao diện CSS hiện có. PHP 8.4 để dùng đúng bộ thư viện trong composer.lock, MySQL 8, các extension Laravel và PHPWord (PDO MySQL, DOM, XML, ZIP, mbstring, fileinfo...).

## 1. Chạy với Laragon trên Windows

Dự án đã có bộ khung Laravel 12 và cấu hình MySQL. Không cần Node/npm cho giao diện hiện tại.

1. Mở Laragon và bật MySQL bằng **Start All**.
2. Tạo database `esky_db` với charset `utf8mb4` nếu chưa có.
3. Sao chép `.env.example` thành `.env` nếu chưa có; sửa tài khoản MySQL theo máy.
4. Trong PowerShell tại thư mục dự án, chạy:

```powershell
powershell -ExecutionPolicy Bypass -File .\install.ps1
php artisan serve
```

Mở http://127.0.0.1:8000; trang quản trị ở http://127.0.0.1:8000/admin.
Script tự tìm PHP >= 8.2 trong `C:\laragon`, không cần chỉnh PATH. Nếu Laragon ở nơi khác: `$env:LARAGON_ROOT = 'D:\laragon'`.

Cấu hình local trong `.env`:

```dotenv
APP_NAME=E-sky
APP_ENV=local
APP_DEBUG=false
APP_URL=http://127.0.0.1:8000
APP_LOCALE=vi
APP_TIMEZONE=Asia/Ho_Chi_Minh
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=esky_db
DB_USERNAME=esky_app
DB_PASSWORD=
SESSION_DRIVER=file
SESSION_ENCRYPT=true
SESSION_LIFETIME=30
SESSION_SAME_SITE=strict
```

Máy hiện tại đã dùng tài khoản MySQL riêng với mật khẩu ngẫu nhiên trong `.env`. Không thay thông tin này bằng ví dụ trên. Khi cài mới, tạo tài khoản riêng và điền mật khẩu thực tế. Khi đổi cấu hình, chạy:

```powershell
php artisan config:clear
```

Nếu dùng Apache của Laragon, tạo Virtual Host trỏ **DocumentRoot** vào thư mục `public` của dự án, bật `AllowOverride All`, rồi đổi `APP_URL` theo tên miền đã cấu hình. Lệnh chạy ở trên dùng PHP server của Laragon tại cổng 8000 và không cần Virtual Host.

Linux/macOS: cài PHP 8.4 và Composer, cấu hình MySQL rồi chạy `bash install.sh`, sau đó `php artisan serve`.

## 2. Tạo tài khoản quản trị

Không có tài khoản/mật khẩu mặc định. Tạo tài khoản bằng lệnh tương tác (mật khẩu không xuất hiện trong lịch sử terminal):

```powershell
php artisan esky:admin
```

Lệnh yêu cầu mật khẩu ít nhất 12 ký tự, có chữ hoa, chữ thường, số và ký tự đặc biệt. Email và họ tên quản trị viên được mã hóa; mật khẩu được băm.

Các role: `admin`, `consultant` (tư vấn), `academic` (giáo vụ), `editor` (truyền thông). Không có đăng ký tài khoản công khai.

## 3. Kiểm tra luồng nghiệp vụ
1. Đăng nhập admin; thêm khóa học, tin tức; chọn công khai.
2. Thêm kỳ thi có ngày và hạn đăng ký trong tương lai, công khai.
3. Mở trang công khai, đăng ký tư vấn; admin/tư vấn mở danh sách, cập nhật trạng thái.
4. Nộp hồ sơ, tải tệp thử không chứa dữ liệu thật, giữ mã hồ sơ; tra cứu bằng mã + SĐT.
5. Giáo vụ tìm theo SĐT, duyệt hồ sơ, tải tệp và xuất Word/CSV; tra cứu lại để kiểm tra trạng thái.

## 4. Biểu mẫu
Thay `storage/app/private/templates/phieu.docx` bằng mẫu chính thức, giữ các biến `${ho_ten}`, `${ngay_sinh}`, `${noi_sinh}`, `${cccd}`, `${so_dien_thoai}`, `${dia_chi}`, `${loai_chung_chi}`, `${ky_thi}`, `${ma_ho_so}`, `${ngay_dang_ky}`. Mẫu kèm theo chỉ minh họa. CSV UTF-8 BOM mở được bằng Excel (chọn cột SĐT là Text để giữ số 0 đầu). Chưa xuất XLSX/PDF hàng loạt.

## 5. Triển khai và giới hạn
Trỏ document root tới `public/`; APP_ENV=production, APP_DEBUG=false, HTTPS, quyền ghi storage/bootstrap/cache; cấu hình sao lưu DB và storage, bảo vệ APP_KEY. Không chạy key:generate lại khi đã có hồ sơ mã hóa. Không đưa .env vào Git. Cần giới hạn tổng dung lượng upload phía web server và PHP; quét tệp độc hại trước vận hành. Cần chính sách dữ liệu cá nhân, xác nhận thành phần hồ sơ, quyền nhân sự và mẫu chính thức trước thu thập thật. Mã hồ sơ ngẫu nhiên + SĐT dùng để tra cứu trạng thái; chưa có OTP. Nhân viên nhận yêu cầu qua danh sách nội bộ, chưa có email/Zalo. Chưa có chức năng tự bổ sung hồ sơ, lịch sử tư vấn nhiều lần, phân công nhân viên, xóa hồ sơ, quản lý học phí/chứng chỉ, 2FA hoặc quản lý nhiều cơ sở. Không dùng trực tiếp cho dữ liệu thật trước kiểm thử và rà soát bảo mật.

## 6. Bảo mật đã bật

- Mã hóa bằng Laravel Crypt cho họ tên, email, điện thoại, ngày/nơi sinh, CCCD, địa chỉ, nội dung tư vấn, ghi chú nội bộ, mã hồ sơ và tên tệp. Mật khẩu dùng hàm băm, không mã hóa có thể giải mã.
- Email đăng nhập, điện thoại và mã hồ sơ được tìm bằng chỉ mục HMAC có khóa; không dùng SHA thuần cho dữ liệu dễ đoán. Dữ liệu công khai như khóa học/tin tức và metadata nghiệp vụ như ID, trạng thái không mã hóa.
- Tệp hồ sơ lưu dạng `.enc` ngoài `public`, chỉ giải mã khi người có quyền tải. Không có đường dẫn tải công khai. Word/CSV được giải mã để xuất cho nhân viên có quyền; bản tải xuống trên máy nhân viên không được ứng dụng mã hóa. Word dùng thư mục tạm riêng và dọn trong `finally`; cần mã hóa ổ đĩa máy chủ để bảo vệ cả tệp tạm khi máy bị ngắt đột ngột.
- Session lưu trong file được mã hóa, hết hạn sau 30 phút không hoạt động, cookie HttpOnly và SameSite Strict. Cookie Secure được bắt buộc trong production.
- Giới hạn đăng nhập theo IP và tài khoản; phân quyền tải/xuất/chỉnh sửa; không cho tài khoản chưa được cấp role vào trang quản trị. Ghi chú nội bộ không hiển thị khi tra cứu công khai.
- CSP dùng nonce, chống nhúng iframe, chống đoán MIME, không gửi referrer; trang nhạy cảm có `Cache-Control: no-store`. Nhật ký truy cập nhân viên trong `storage/logs/security-*.log` chỉ chứa ID, đường dẫn không có query string và trạng thái, giữ 90 ngày.
- Debug đã tắt. Ngoài môi trường local/testing, ứng dụng từ chối HTTP; HTTPS cần được cấu hình ở Apache/Nginx với chứng chỉ hợp lệ. Không tự biến `php artisan serve` thành máy chủ HTTPS. Nếu có reverse proxy, chỉ tin cậy đúng địa chỉ proxy của hệ thống.
- MySQL hiện dùng tài khoản riêng chỉ có SELECT/INSERT/UPDATE/DELETE trên `esky_db`, không dùng root và không có quyền thay đổi cấu trúc bảng. Khi chạy migration mới, quản trị viên phải dùng tài khoản bảo trì có quyền DDL, rồi trả lại tài khoản ứng dụng. Không nâng quyền tài khoản ứng dụng thường trực.

### Nâng cấp và bảo vệ khóa

Giữ nguyên `APP_KEY` hiện tại. Không chạy lại `key:generate` trên dữ liệu đang dùng. Khóa bị mất thì không giải mã được hồ sơ; khóa bị lộ cùng database thì dữ liệu có thể bị giải mã. Sao lưu khóa riêng ở nơi kiểm soát truy cập, không gửi qua chat và không đưa vào Git.

Trước chuyển đổi trên máy này đã tạo bản sao các bảng dữ liệu riêng tư có mã hóa trong `storage/app/private/security-backups`. Đây là snapshot trước nâng cấp, không thay thế lịch sao lưu đầy đủ database và tệp. Bản sao cần khóa gốc để giải mã.

Khi nâng cấp máy khác có dữ liệu cũ: sao lưu đầy đủ, bật maintenance, dùng tài khoản bảo trì chạy `php artisan migrate`, rồi `php artisan security:encrypt-files`. Chỉ mở lại web sau khi cả hai hoàn tất. Migration mã hóa không hỗ trợ rollback tự động về dữ liệu thô.

Bảo mật không phải một công tắc bảo đảm tuyệt đối: hiện chưa có 2FA/OTP, dịch vụ quét mã độc, sao lưu tự động ngoài máy hoặc quản lý khóa chuyên dụng. Cần triển khai các thành phần đó và cấu hình HTTPS trước khi vận hành công khai với hồ sơ thật. Không chỉnh sửa trực tiếp dữ liệu cá nhân bằng `DB::table()->insert/update`; phải dùng model mã hóa để duy trì ciphertext và chỉ mục băm.
## 7. Đăng ký học, hồ sơ dự thi và OCR

Bài Ứng dụng CNTT cơ bản có hai nguyện vọng lịch học: thứ 2–4–6 hoặc thứ 3–5–7. Chưa công bố giờ học/ngày khai giảng. `/dang-ky?course=ID` tiếp nhận đăng ký khóa học kèm lịch, còn `/lien-he` tiếp nhận tư vấn. Đăng ký học không tự động tạo hồ sơ dự thi.

Trang `/nop-ho-so` luôn hiển thị biểu mẫu. Khi chưa có kỳ thi công khai còn hạn đăng ký, nút gửi được khóa; không có kỳ thi giả được tự tạo. Quản trị viên tạo lịch thi thật trong `/admin/exam_sessions` để nhận hồ sơ.

Hồ sơ dùng thẻ căn cước/CCCD yêu cầu ảnh mặt trước, mặt sau và số 12 chữ số. Người chưa có căn cước có thể chọn giấy khai sinh và tải JPG/PNG/PDF, chuyển sang nhân viên đối chiếu thủ công. Mỗi tệp tối đa 5 MB. Ảnh và báo cáo đối chiếu được mã hóa khi lưu, nhân viên có quyền nhìn thấy loại giấy tờ và kết quả đối chiếu trong trang hồ sơ.

### Cài trên máy khác

Giao diện không cần Vite build. Chức năng OCR cần Node.js >= 20.19 và các thư viện/model cài tại máy chủ:

```powershell
npm ci
npm run setup:documents
```

Script chuẩn bị model tiếng Việt/Anh từ [Tesseract tessdata_fast](https://github.com/tesseract-ocr/tessdata_fast), lưu model kèm mã SHA-256 trong `storage/app/private/ocr-models`, và sao chép OpenCV vào `public/vendor/opencv.js`. Không tải thư viện từ CDN khi người dùng chụp ảnh. Không đưa node_modules/model/binary lớn vào Git. Trên máy này các bước trên đã hoàn tất.

Trong `.env` có thể đặt `OCR_NODE_BINARY` theo đường dẫn Node thực tế; trên Windows đặt giá trị có dấu cách trong dấu ngoặc kép. OCR chạy bằng subprocess có thời gian chờ 25 giây, khóa giới hạn một lượt xử lý tại một thời điểm và giới hạn số lần gọi theo IP. Ảnh không gửi đến dịch vụ OCR bên ngoài; không ghi lại văn bản OCR thô trong log.

Camera yêu cầu quyền truy cập do người dùng cấp, HTTPS hoặc localhost. Truy cập qua địa chỉ IP LAN bằng HTTP thường không mở được camera; dùng HTTPS để thử trên điện thoại ([tài liệu getUserMedia](https://developer.mozilla.org/en-US/docs/Web/API/MediaDevices/getUserMedia)). Bộ căn khung chạy trong Web Worker cách ly: kiểm tra bốn góc, độ nét/ánh sáng và vị trí ổn định trước khi bật nút chụp. Khi đóng hộp thoại hoặc chuyển tab, camera dừng. Có thể tải ảnh sẵn nếu thiết bị không hỗ trợ camera.

### Phạm vi đối chiếu

OCR đối chiếu họ tên, ngày sinh và số căn cước với văn bản đọc từ ảnh mặt trước. Kết quả gồm `matched`, `mismatch`, `unreadable`, `unavailable`; không tự xác thực thật/giả, không đối chiếu khuôn mặt và không kết nối cơ sở dữ liệu dân cư. Giấy khai sinh được đánh dấu `manual`. Tất cả hồ sơ vẫn vào trạng thái “Mới tiếp nhận” để nhân viên duyệt; không tự duyệt chỉ vì OCR khớp.

Phiếu đối chiếu chỉ có hiệu lực 15 phút, lưu trong session mã hóa và ràng buộc với SHA-256 của ảnh cùng các trường đã nhập. Thay ảnh/thông tin sẽ buộc đọc lại; trình duyệt không thể tự khai kết quả “khớp”. Nếu ảnh mờ, OCR lỗi hoặc thông tin chưa khớp, người nộp phải xác nhận gửi duyệt thủ công hoặc chụp/nhập lại. Không nhập dữ liệu OCR tự nhận vào các ô thông tin của người dùng.