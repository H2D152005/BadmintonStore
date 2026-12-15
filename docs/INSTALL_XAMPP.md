# Cài Badminton Store trên Windows

## 1. Cài Apache/PHP và MySQL

1. Cài [XAMPP cho Windows](https://www.apachefriends.org/download.html) vào `C:\xampp` và dùng Apache từ XAMPP Control Panel. Kiểm tra PHP bằng `C:\xampp\php\php.exe -v`. Dự án dùng PHP 8.3. Nếu bản XAMPP đang dùng có PHP khác, chọn hoặc cấu hình bản Apache/PHP 8.3 phù hợp trước khi chạy. Xem [PHP cho Windows](https://windows.php.net/download/) và [cấu hình PHP với Apache trên Windows](https://www.php.net/manual/en/install.windows.apache2.php).
2. Cài **MySQL Server 8.0** riêng và khởi động dịch vụ MySQL. Cài thêm Workbench nếu cần giao diện quản trị. Khi cấu hình, chọn cổng 3306 hoặc một cổng riêng nếu cổng đó đã có dịch vụ khác. MySQL đi cùng một số bản XAMPP là MariaDB, trong khi script dự án yêu cầu MySQL 8.0.16 trở lên trong nhánh 8.0. [MySQL Server trên Windows](https://dev.mysql.com/doc/refman/8.0/en/windows-installation.html) · [MySQL Workbench](https://dev.mysql.com/downloads/workbench/)
3. Trong XAMPP, mở `php.ini`, bật `pdo_mysql` và đặt `upload_max_filesize=5M`, `post_max_size=8M` hoặc cao hơn nếu dùng tải ảnh Admin. Kiểm tra `session.save_path` là thư mục riêng có thể ghi. Khởi động lại Apache sau khi sửa và kiểm tra `C:\xampp\php\php.exe -m` có `pdo_mysql`.

## 2. Giải nén, import và cấu hình

1. Giải nén sao cho có đường dẫn `C:\xampp\htdocs\BadmintonStore\public\index.php`. Với cấu hình htdocs mặc định, giữ `AllowOverride All` cho thư mục dự án để Apache áp dụng quy tắc bảo vệ mã nguồn, cấu hình, SQL và thư mục tiện ích. Nếu có virtual host riêng, đặt DocumentRoot ở `public/`.
2. Mở Workbench, kết nối đúng MySQL Server, chạy `SELECT VERSION();`, rồi mở và chạy toàn bộ [badminton_store.sql](../database/badminton_store.sql) trên schema trống. Xem [hướng dẫn database](DATABASE_GUIDE.md).
3. Tạo tài khoản MySQL với mật khẩu do bạn chọn. Lệnh mẫu dành cho máy cục bộ kết nối qua `127.0.0.1`.

   ```sql
   CREATE USER 'badminton_app'@'127.0.0.1' IDENTIFIED BY '<mat-khau-rieng>';
   GRANT SELECT, INSERT, UPDATE, DELETE ON badminton_store.* TO 'badminton_app'@'127.0.0.1';
   ```

4. Sao chép `config/local.php.example` thành `config/local.php`. Điền `DB_HOST=127.0.0.1`, cổng thực tế, `DB_NAME=badminton_store`, user và mật khẩu vừa tạo theo định dạng mảng PHP trong mẫu. Biến môi trường của tiến trình được ưu tiên hơn file cấu hình. Đặt `APP_SECURE_COOKIE=true` khi phục vụ qua HTTPS sau reverse proxy. Giữ cấu hình cục bộ ngoài gói đưa cho người khác.
5. Bật Apache và mở <http://localhost/BadmintonStore/public/>. Catalog của database mới cần sản phẩm, SKU và kho đang hoạt động để thử mua. Các ảnh minh họa công khai có sẵn, còn dữ liệu sản phẩm trên Cloud thuộc database xem thử riêng.

## 3. Tạo tài khoản Admin mẫu

Chạy từ thư mục dự án bằng Command Prompt:

```bat
cd /d C:\xampp\htdocs\BadmintonStore
C:\xampp\php\php.exe scripts\create_demo_admin.php admin.demo@example.test
```

Mở <http://localhost/BadmintonStore/public/?page=admin> và đăng nhập bằng email **admin.demo@example.test** cùng mật khẩu ngẫu nhiên 32 ký tự vừa in ở cửa sổ lệnh. Tiện ích yêu cầu email đuôi `.test`, thực thi trên CLI và từ chối ghi đè tài khoản. Tài khoản này dành cho database thử cục bộ. Để cấp quyền cho tài khoản vận hành thực tế, xem lệnh gán vai trò trong [README](../README.md).

## 4. Dữ liệu tối thiểu để thử checkout

- Dùng Admin tạo hãng, sản phẩm, SKU và kho, sau đó nhập tồn.
- COD đã có cấu hình ban đầu và hoạt động. Thêm biểu phí theo chính sách thử của bạn. Ví dụ dùng một vùng mặc định cho VN, với phí 25.000 ₫ và 2–5 ngày, chỉ dành cho database thử trống phần biểu phí.

  ```sql
  START TRANSACTION;
  INSERT INTO shipping_zones (code, name) VALUES ('qa-vn', 'Việt Nam thử');
  SET @qa_zone = LAST_INSERT_ID();
  INSERT INTO shipping_zone_areas (country_code, province_code, zone_id)
  VALUES ('VN', '*', @qa_zone);
  INSERT INTO shipping_rates
      (zone_id, method_id, fee, estimated_min_days, estimated_max_days)
  SELECT @qa_zone, id, 25000, 2, 5 FROM shipping_methods WHERE code = 'standard';
  COMMIT;
  ```

- Nếu cổng Apache khác 80, thêm cổng vào URL. Nếu thấy thông báo kết nối database, kiểm tra dịch vụ MySQL, cổng, user và `pdo_mysql`, sau đó xem log Apache/PHP. Upload cần quyền ghi `public\uploads\products\`.
