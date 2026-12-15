# Badminton Store

Storefront dùng PHP Native 8.3, HTML5, CSS3, JavaScript, Bootstrap 5 và MySQL 8.0 qua PDO. Catalog, tài khoản, giỏ hàng, đơn hàng COD và đánh giá sử dụng schema MySQL của Phase 3.

## Tài liệu bàn giao

- [Giao diện Soft UI và cách mở trang quản trị](docs/SOFTUI.md)
- [Cài XAMPP, MySQL Server và tạo tài khoản Admin mẫu](docs/INSTALL_XAMPP.md)
- [Danh sách chức năng đã hoàn thành và phần còn lại](docs/FUNCTIONS.md)
- [Cấu hình, phân tích database và ERD](docs/DATABASE_GUIDE.md)
- [Báo cáo kiểm thử, sửa lỗi và kiểm thử lại](docs/TEST_REPORT.md)

## Chạy trên Windows với XAMPP

1. Đặt dự án tại `C:\xampp\htdocs\BadmintonStore`. Kiểm tra tệp `public\index.php` trong thư mục dự án.
2. Kiểm tra PHP với `C:\xampp\php\php.exe -v` và bật `pdo_mysql` trong `php.ini` nếu cần. Khởi động lại Apache sau khi sửa cấu hình PHP.
3. Khởi động **MySQL Server 8.0**. Nếu cổng 3306 do dịch vụ khác sử dụng, dùng cổng được cấp cho MySQL Server 8.0. Nếu chưa có schema, import [database/badminton_store.sql](database/badminton_store.sql) một lần theo [hướng dẫn MySQL Workbench](docs/DATABASE_GUIDE.md).
4. Tạo tài khoản DB dành riêng cho ứng dụng trong Workbench. Ví dụ dưới đây dành cho MySQL cục bộ. Điền mật khẩu thực do bạn chọn trước khi chạy.

   ```sql
   CREATE USER 'badminton_app'@'127.0.0.1' IDENTIFIED BY 'thay-bang-mat-khau-cua-ban';
   GRANT SELECT, INSERT, UPDATE, DELETE ON badminton_store.* TO 'badminton_app'@'127.0.0.1';
   ```

5. Sao chép `config/local.php.example` thành `config/local.php` rồi điền máy chủ, cổng, tên database, user và mật khẩu. File này được Git bỏ qua. Khi chạy dưới trình quản lý dịch vụ, các biến môi trường `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASSWORD` được ưu tiên hơn file cục bộ. Với HTTPS qua reverse proxy, đặt `APP_SECURE_COOKIE=true`. PHP cần có thư mục session ghi được; nếu PHP chưa cấu hình đường dẫn, có thể đặt `APP_SESSION_PATH` tới thư mục riêng nằm ngoài thư mục công khai.
6. Mở <http://localhost/BadmintonStore/public/>. Điều hướng dùng query string và hoạt động trong thư mục con của XAMPP. Giữ `AllowOverride All` với cấu hình XAMPP để áp dụng quy tắc bảo vệ `app/`, `config/` và `database/`. Khi cấu hình virtual host riêng, đặt DocumentRoot tại `public/`.

Schema Phase 3 có cấu hình danh mục và phân quyền ban đầu. Catalog trên máy bạn chỉ hiển thị sau khi thêm sản phẩm đang hoạt động thuộc danh mục và hãng đang hoạt động, cùng ít nhất một SKU đang hoạt động. Bản xem thử trên Cloud có catalog minh họa riêng.

## Thử các module PHP

- Đăng ký tài khoản, thử đăng xuất và đăng nhập. Tài khoản đăng ký công khai nhận vai trò `customer`.
- Tại **Tài khoản**, cập nhật hồ sơ và thêm, sửa, đổi mặc định hoặc xóa địa chỉ. Việc đổi email hoặc mật khẩu yêu cầu xác nhận bằng mật khẩu hiện tại.
- Mở danh mục hoặc tìm kiếm, lọc theo tên hãng, khoảng giá và thuộc tính. Thử kết hợp trọng lượng/căng dây với giá để kiểm tra kết quả ở cấp SKU.
- Trang quản trị nằm tại `?page=admin`. Tài khoản có quyền `admin.access` mới vào được. Truy cập Admin bằng tài khoản chỉ có vai trò khách hàng trả HTTP 403. Việc gán vai trò quản trị ban đầu do người quản lý DB thực hiện sau khi đã xác minh email của tài khoản cần cấp quyền.

  ```sql
  INSERT INTO user_roles (user_id, role_id)
  SELECT u.id, r.id
  FROM users u CROSS JOIN roles r
  WHERE u.email = 'email-quan-tri-da-xac-minh@example.com' AND r.code = 'administrator';
  ```

- Form liên hệ và luồng quên mật khẩu chưa gửi email.

## Bán hàng và cấu hình giao hàng

- Giỏ hàng đọc giá và tồn của từng SKU từ MySQL. Giỏ khách vãng lai gắn với phiên qua mã ngẫu nhiên; khi đăng nhập, các dòng giỏ được gộp vào giỏ tài khoản. Giỏ chưa giữ hàng. Những dòng không đủ tồn sau khi gộp cần cập nhật trước khi đặt.
- Checkout yêu cầu đăng nhập. Chọn địa chỉ đã lưu hoặc nhập thông tin mới, chọn cách giao, nhập mã giảm giá nếu có, rồi bấm **Tính tổng tiền** để kiểm tra trước khi bấm **Đặt hàng COD**. Thay đổi giỏ, giá, địa chỉ, phí hoặc ưu đãi yêu cầu tính lại. Gửi lại cùng yêu cầu đặt hàng chỉ mở lại đơn đã ghi.
- Để nhận đơn, cần có tồn theo kho đang hoạt động, phương thức COD đang bật và biểu phí giao đang dùng. Cấu hình vùng/phương thức trong `shipping_zones`, `shipping_zone_areas`, `shipping_methods` và `shipping_rates`. Hàng `province_code = '*'` là vùng mặc định theo quốc gia; mã tỉnh cụ thể của địa chỉ đã lưu được ưu tiên nếu có. Cấu hình từ database quyết định phí, thời gian giao và ngưỡng miễn phí.
- Mỗi đơn nhận một mã từ `coupons` cho khuyến mãi đang bật, đúng kỳ và còn lượt. Điều kiện áp dụng, tỷ lệ hoặc số tiền, ngưỡng, trần giảm và giới hạn theo khách nằm trong `promotions`. Có thể giới hạn phạm vi theo sản phẩm/danh mục. Mã áp dụng lưu cùng đơn. Các đơn hủy giải phóng lượt sử dụng.
- Đơn COD bắt đầu ở trạng thái **Chờ xác nhận**. Khoản COD có số tiền dương ở trạng thái **Chờ thu tiền**. Đặt đơn giữ tồn theo SKU/kho và ghi biến động ngay trong transaction. Khách có thể hủy khi đơn còn chờ xác nhận, chưa tạo kiện và chưa thu tiền; thao tác hủy trả phần tồn đã giữ. Nhân viên thực hiện xuất kho, cập nhật giao hàng và xác nhận thu tiền ở Admin. Khách xem trạng thái, lịch sử và mã vận đơn đã lưu.
- Khách được đánh giá một lần cho mỗi sản phẩm có trong đơn **Đã hoàn thành** của chính mình. Đánh giá hợp lệ hiển thị trên trang chi tiết với nhãn đã mua hàng.

Trước khi mở bán trên một máy mới, nhập sản phẩm, SKU, tồn kho và cấu hình phí giao theo chính sách của cửa hàng. Bản xem thử Cloud dùng dữ liệu và biểu phí kiểm thử riêng.

## Quản trị

Sau khi cấp vai trò bằng câu lệnh ở trên, mở `?page=admin`. Sidebar hiển thị mục được phép theo vai trò. Khóa tài khoản, gán vai trò và sửa quyền yêu cầu quyền phân quyền cùng vai trò `administrator`. Đăng ký ngoài cửa hàng nhận vai trò khách hàng.

- **Catalog**. Tạo hãng, danh mục, cấu hình thuộc tính áp dụng, tạo sản phẩm và ít nhất một SKU. Giá bán hiện tại nằm ở SKU. Nhập giá gốc cao hơn giá bán nếu muốn hiện mức giảm. Nút **Xóa** chuyển sản phẩm sang lưu trữ để giữ liên kết lịch sử đơn và đánh giá.
- **Ảnh**. Apache cần quyền ghi vào `public/uploads/products/`. Tải JPEG, PNG hoặc WebP, tối đa 5 MB và 6.000 px mỗi cạnh. Đặt `upload_max_filesize=5M` và `post_max_size=8M` hoặc cao hơn trong `php.ini` rồi khởi động lại Apache. File tải lên nhận tên ngẫu nhiên và đuôi theo định dạng được kiểm tra. Apache áp dụng `.htaccess` tại thư mục ảnh.
- **Đơn hàng và COD**. Xác nhận → chuẩn bị → xuất kho và giao. Khi xuất, hệ thống tạo kiện theo kho và giảm tồn thực cùng phần tồn đã giữ trong một transaction. Nhập mã vận đơn theo kiện. Khi thực tế nhận đủ tiền, người có quyền thanh toán xác nhận thu COD. Sau đó người có quyền đơn hàng và vận chuyển hoàn thành đơn. Hủy trước khi có kiện hoặc thu tiền sẽ nhả tồn đang giữ.
- **Kho**. Nhập kho và xuất ngoài đơn ghi lịch sử biến động. Lượng xuất ngoài đơn chỉ lấy phần khả dụng sau khi trừ tồn đã giữ.
- **Thống kê**. Doanh thu thuần là khoản đã thu trừ khoản hoàn thành công, theo giờ Việt Nam. Sản phẩm bán chạy tính từ các đơn đã hoàn thành. Khách hàng mới được đếm từ tài khoản có vai trò khách hàng.
- **Mã giảm giá và đánh giá**. Checkout đọc phạm vi, thời gian và hạn mức mã từ MySQL. Kiểm duyệt đánh giá điều khiển nội dung xuất hiện ở trang sản phẩm.

## Cấu trúc

| Đường dẫn | Vai trò |
|---|---|
| `config/` | Đọc cấu hình, tạo kết nối PDO |
| `app/models/` | Truy vấn tài khoản, catalog, địa chỉ, giỏ, đơn, thanh toán, kho, khuyến mãi và đánh giá |
| `app/controllers/` | Xử lý xác thực, catalog, hồ sơ, giỏ, checkout và đánh giá |
| `app/services/Checkout.php` | Tính báo giá và điều phối transaction chốt đơn |
| `app/middleware/` | Khôi phục phiên và kiểm tra quyền |
| `app/helpers/` | Kiểm tra đầu vào, session, CSRF và phản hồi HTTP |
| `app/routes.php` | Định tuyến theo trang và phương thức HTTP |
| `app/views/frontend/` và `app/views/admin/` | Giao diện cửa hàng và trang quản trị |
| `public/index.php` | Điểm vào ứng dụng |
| `public/assets/` | Bootstrap, CSS, JavaScript, font và ảnh |
| `public/uploads/products/` | Ảnh sản phẩm từ Admin |
| `database/` | Schema và cấu hình ban đầu của MySQL |
| `scripts/create_demo_admin.php` | Tạo tài khoản Admin mẫu trên CLI |

## Tra cứu ảnh, trợ lý AI và VietQR

- **PHP trên XAMPP.** Dùng PHP 8.3 trở lên (bản dự án này kiểm tra với PHP 8.3). Lệnh `C:\xampp\php83\php.exe -v` kiểm tra PHP CLI nếu bạn đã cài vào thư mục đó. Apache cũng phải nạp bản PHP 8.3 và đúng `php.ini` theo cấu hình XAMPP của bạn. Khởi động lại Apache sau khi chỉnh. Bật `pdo_mysql`, `mbstring`, `curl` và `fileinfo`. Để tải ảnh tối đa 5 MB, đặt `upload_max_filesize = 5M` và `post_max_size = 8M` hoặc lớn hơn. Nếu cURL báo lỗi chứng chỉ, cấu hình `curl.cainfo` trỏ đến tệp CA hợp lệ.
- **Tìm bằng ảnh.** Mở biểu tượng máy ảnh cạnh thanh tìm kiếm và chọn JPEG, PNG hoặc WebP. Ảnh trùng với ảnh đang có trong danh mục sẽ trả về kết quả ngay, kể cả khi chưa cấu hình AI. Với ảnh chụp hoặc ảnh đã chỉnh sửa, ứng dụng gửi ảnh đến Gemini để nhận diện, sau đó lọc danh mục thật. Điền `GEMINI_API_KEY` và có thể điều chỉnh `GEMINI_MODEL` trong `config/local.php`.
- **Chatbot.** Dùng chung cấu hình Gemini với tìm ảnh. Khi Gemini chưa cấu hình hoặc gián đoạn, chatbot vẫn gợi ý sản phẩm lấy từ danh mục theo câu hỏi và giới hạn giá, đồng thời báo AI ngoại tuyến.
- **VietQR.** Điền `VIETQR_BANK_ID`, `VIETQR_ACCOUNT_NO`, `VIETQR_ACCOUNT_NAME`. Nếu cơ sở dữ liệu cũ chưa có phương thức chuyển khoản, chạy `database/migrations/001_enable_qr_payment.sql`. Với đơn chuyển khoản, trang chi tiết hiển thị mã VietQR, số tiền và mã đơn làm nội dung chuyển khoản. Quản trị viên vẫn có thể xác nhận thủ công sau khi kiểm tra sao kê.
- **Đối soát tự động qua SePay.** Tạo webhook nhận giao dịch tiền vào theo [tài liệu SePay](https://docs.sepay.vn/tich-hop-webhooks.html), chọn xác thực **API Key** và dùng cùng khóa cho `SEPAY_WEBHOOK_API_KEY`. URL đích là đường dẫn công khai HTTPS của `public/index.php?page=sepay-webhook`. Với Apache, bảo đảm PHP nhận được header `Authorization` (ví dụ `CGIPassAuth On` nếu chạy CGI/FastCGI). Có thể cấu hình `SEPAY_GATEWAY` bằng đúng giá trị `gateway` của SePay để kiểm tra thêm tên ngân hàng. Webhook chỉ cập nhật thanh toán khi khớp tài khoản, mã đơn và số tiền. Khách chọn **Kiểm tra trạng thái** trên trang đơn để cập nhật. Giao dịch thiếu hoặc thừa tiền, đã thanh toán thủ công hoặc chuyển vào sau khi hủy đơn cần kiểm tra sao kê và xử lý thủ công. SePay cần truy cập được URL công khai. Khi chạy XAMPP cục bộ, bạn có thể tiếp tục đối soát thủ công.
