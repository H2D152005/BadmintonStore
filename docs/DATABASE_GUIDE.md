# Phase 3 · Hướng dẫn sử dụng cơ sở dữ liệu Badminton Store

## Import bằng MySQL Workbench trên Windows

1. Cài và khởi động **MySQL Server 8.0.16 trở lên trong nhánh 8.0** để các ràng buộc `CHECK` được thực thi. MySQL Workbench là công cụ kết nối. Mở kết nối tới đúng dịch vụ MySQL Server 8.0 và chạy `SELECT VERSION();`. Nếu dịch vụ MariaDB của XAMPP đang dùng cổng 3306, kết nối MySQL Server qua cổng đã cấu hình riêng.
2. Dùng tài khoản cài đặt được cấp quyền tạo schema và bảng, chỉ mục, khóa ngoại và chèn dữ liệu cấu hình. Chọn **File → Open SQL Script** và mở `C:\xampp\htdocs\BadmintonStore\database\badminton_store.sql`.
3. Chạy **toàn bộ file** bằng nút tia sét thực thi script. Xem **Action Output** và làm mới mục **Schemas**. Script tạo và chọn schema `badminton_store`. Dùng schema trống để cài lần đầu. MySQL tự commit các lệnh DDL, nên nếu import dừng giữa chừng, hãy xem câu lỗi và kiểm tra schema đã tạo trước khi thử lại. Khi đã có dữ liệu, áp dụng bản nâng cấp riêng có sao lưu.
4. Chạy các truy vấn dưới đây để xác nhận môi trường, engine, ràng buộc và dữ liệu cấu hình.

```sql
SELECT VERSION();

SELECT ENGINE, TABLE_COLLATION, COUNT(*) AS table_count
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = 'badminton_store' AND TABLE_TYPE = 'BASE TABLE'
GROUP BY ENGINE, TABLE_COLLATION;

SELECT CONSTRAINT_TYPE, COUNT(*) AS constraint_count
FROM information_schema.TABLE_CONSTRAINTS
WHERE CONSTRAINT_SCHEMA = 'badminton_store'
GROUP BY CONSTRAINT_TYPE;

USE badminton_store;
SELECT code, name FROM roles ORDER BY id;
SELECT code, scope, value_type, unit FROM attributes ORDER BY id;
```

Kỳ vọng có 49 bảng InnoDB với collation `utf8mb4_0900_ai_ci`. Dữ liệu cấu hình ban đầu có vai trò, quyền, danh mục, định nghĩa và một số lựa chọn thuộc tính, phương thức thanh toán và giao chuẩn. Khi bắt đầu tích hợp, cần nhập vùng và biểu phí giao thực tế, kho, sản phẩm, biến thể và tồn đầu kỳ. Chuyển khoản chỉ được bật khi cấu hình được duyệt.

## Xem và chỉnh ERD

- Mở [ERD.md](ERD.md) trong trình soạn Markdown hỗ trợ Mermaid hoặc sao chép từng khối Mermaid vào trình chỉnh sửa Mermaid. Tệp gốc gồm năm sơ đồ có thể sửa.
- Trong Workbench, chọn **Database → Reverse Engineer**, chọn kết nối và schema `badminton_store`, hoàn tất wizard để tạo mô hình EER. Có thể lưu thành tệp `.mwb` trên máy và chia diagram theo nhóm nghiệp vụ.

## Quy ước tích hợp PHP Native 8.3 và PDO

- Cấu hình DSN với đúng host/cổng, `dbname=badminton_store;charset=utf8mb4`, bật `pdo_mysql`, dùng exception và prepared statements với `PDO::ATTR_EMULATE_PREPARES = false`. Giữ thông tin kết nối ngoài thư mục công khai. Tài khoản của ứng dụng chỉ cần các quyền đọc/ghi được phân công; dùng tài khoản riêng khi chạy thay đổi schema.
- Quy ước UTC cho kết nối và dữ liệu `DATETIME(6)`. Đổi múi giờ khi hiển thị. Giá tiền lưu nguyên VND; áp dụng quy tắc làm tròn VND khi tính phần trăm và dùng số nguyên hoặc xử lý thập phân chính xác tại PHP.
- Dùng `password_hash()` và `password_verify()`. Tạo token ngẫu nhiên đủ mạnh, lưu bản băm SHA-256 dạng 32 byte, ghi thời hạn và dấu dùng một lần với token khôi phục. Với giao dịch khách vãng lai, kiểm tra token tra cứu cùng với mã đơn. Giỏ sau đăng nhập có thể gộp theo SKU, kiểm tra chủ sở hữu và tồn trước khi chốt.
- Slug, mã option và SKU nên được chuẩn hóa theo một quy ước khi ghi. `option_key` đại diện cho tổ hợp của các tùy chọn phân biệt biến thể, sắp theo khóa thuộc tính ổn định, ví dụ `grip_size=g5|racket_weight_class=4u`. Dùng khóa `default` cho sản phẩm chỉ có một SKU.
- Validate mapping danh mục/thuộc tính, dữ liệu bắt buộc và miền chuyên môn trước khi ghi. Dùng dữ liệu thật để khai báo công nghệ. Khi di chuyển cây danh mục, kiểm tra tổ tiên để ngăn chu trình. Truy vấn bộ lọc có thể dùng các chỉ mục `ix_*_filter`; ưu tiên `EXISTS` hoặc nhóm theo SKU để tránh đếm trùng. FULLTEXT dùng cho từ khóa phù hợp, tra SKU theo UNIQUE và hỗ trợ truy vấn ngắn/tiền tố theo nhu cầu giao diện.

## Giao dịch ở phase backend

### Checkout, giảm giá và tồn

1. Chuẩn bị khóa idempotency cho lượt checkout. Trong giao dịch, khóa giỏ đang hoạt động khi có và xác nhận người sở hữu. Tải thông tin SKU, vùng/phương thức giao và chính sách giá đang hiệu lực.
2. Tính giỏ từ giá hiện hành. Phạm vi `targeted` là hợp các sản phẩm hoặc danh mục được liên kết. Khi áp khuyến mãi theo danh mục, phase backend cần thống nhất có tính các danh mục con hay không; đề xuất bao gồm danh mục con. Đánh giá ngưỡng giá, giới hạn và điều kiện cộng dồn, làm tròn mỗi khoản rồi giới hạn sao cho tiền giảm theo nhóm hàng/phí giao không vượt cơ sở tính tương ứng. Mã giới hạn theo tài khoản yêu cầu người mua đăng nhập.
3. Khóa các hàng khuyến mãi/mã sử dụng theo thứ tự ổn định, sau đó đếm lượt theo chính sách trên `order_discounts`. Đề xuất tính đơn chưa hủy vào hạn mức và cho phép dùng lại lượt khi đơn đã hủy. Các luồng áp mã và hủy đơn cần thống nhất cách khóa.
4. Khóa các mức tồn bằng `SELECT ... FOR UPDATE` theo thứ tự cặp kho–SKU. Tồn khả dụng là `on_hand - reserved`. Tạo đơn, dòng, địa chỉ đã chốt, các khoản ưu đãi và mốc trạng thái đầu trong cùng giao dịch. Ghi lịch sử nếu chuyển trạng thái. Với mỗi phân bổ, cập nhật `reserved`, tạo `stock_reservations` và ghi `stock_movements` ngay trong giao dịch đó. Giỏ chỉ chuyển thành `converted` khi đơn đã ghi đủ. Có thể thử lại deadlock có giới hạn với cùng khóa idempotency.
5. Trước khi commit, tính `subtotal` từ các dòng, `discount_total` từ các ưu đãi, `grand_total = subtotal + shipping_fee - discount_total`. Ràng buộc cùng hàng kiểm tra biểu thức cuối; đối chiếu hai khoản tổng đầu từ các bảng chi tiết trong giao dịch.

### Xuất kho, giao và thu tiền

- Khi nhập kho ghi `delta_on_hand` dương; giữ hàng tăng `delta_reserved`; nhả hoặc hết hạn giảm `delta_reserved`; xuất kiện giảm cả hai theo lượng đã giữ; nhập hàng trả cập nhật tồn thực tăng sau kiểm tra. Ghi lịch sử và số dư trong cùng giao dịch. Một bản ghi giữ hàng cho mỗi dòng đơn tại mỗi kho; có thể ghi nhiều sự kiện kho theo dòng. Khi xuất từng phần cùng kho, giữ trạng thái `active` đến khi lượng còn lại được xử lý; xác định phần đã xuất/nhả bằng biến động đã ghi.
- Kiểm tra tổng lượng phân bổ và lượng giao theo dòng đơn. `shipment_items` đảm bảo dòng thuộc đúng đơn. Các lần gửi/nhận trạng thái của đối tác cần khóa chống lặp theo `shipment_events.event_key` và cập nhật trạng thái hiện tại có xét thứ tự sự kiện.
- Có thể thử lại thanh toán với bản ghi giao dịch riêng. Trạng thái thu tiền được theo dõi độc lập với vận chuyển. Khoản thu COD chỉ thành công khi đã xác nhận thu tiền. Xác minh callback/đối soát ở backend, đối chiếu tổng thu với tổng đơn và tổng đã hoàn với khoản đã thu. Dùng khóa idempotency để xử lý thử lại. Đơn tổng 0 VND có thể hoàn thành mà không tạo khoản thanh toán.
- Với đánh giá đã mua, kiểm tra dòng đơn thuộc đúng người dùng, trỏ đúng sản phẩm và đơn thỏa điều kiện của cửa hàng trước khi điền `verified_order_item_id`. Chỉ truy vấn đánh giá `published` trên storefront.

## Kiểm tra khi bàn giao

Tệp SQL được import trên MySQL Server 8.0.46 trong môi trường thử cô lập. Kiểm tra ghi nhận 49 bảng, 69 khóa ngoại và 46 ràng buộc CHECK. Luồng dữ liệu hợp lệ, 19 ca dữ liệu bị từ chối và cú pháp của cả năm sơ đồ Mermaid đã được kiểm tra. MySQL Workbench sử dụng cùng SQL của máy chủ; bản này chưa được mở trực tiếp bằng Workbench trên Windows. Từ Phase 4, phần tài khoản và catalog dùng trực tiếp schema này. Xem README để cấu hình kết nối.
