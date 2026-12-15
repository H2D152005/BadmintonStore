# Bàn giao chức năng Badminton Store

## Đã hoàn thành

| Phân hệ | Chức năng |
|---|---|
| Storefront | Trang chủ, giới thiệu, danh mục, tìm kiếm, lọc theo giá/hãng/thuộc tính, sắp xếp, phân trang, ảnh và biến thể sản phẩm |
| Tài khoản | Đăng ký, đăng nhập/đăng xuất, cập nhật hồ sơ, mật khẩu, quản lý địa chỉ và địa chỉ mặc định |
| Giỏ hàng | Thêm, sửa số lượng, xóa; giỏ theo phiên hoặc tài khoản; gộp giỏ khách vào tài khoản; kiểm tra giá và tồn SKU |
| Checkout | Xác thực người mua, địa chỉ lưu hoặc nhập mới, biểu phí từ MySQL, mã giảm giá, chốt đơn chống gửi trùng, giữ tồn theo kho |
| COD và theo dõi | Ghi khoản chờ thu; khách xem đơn, trạng thái, mã vận đơn và lịch sử; hủy đơn đủ điều kiện để nhả tồn |
| Đánh giá | Chấm sao và nhận xét cho sản phẩm trong đơn đã hoàn thành, một đánh giá mỗi khách/sản phẩm; kiểm duyệt từ Admin |
| Admin catalog | Quản lý sản phẩm/SKU, giá bán và giá gốc, danh mục, hãng, thuộc tính và ảnh; xóa sản phẩm theo hình thức lưu trữ |
| Admin vận hành | Xác nhận → chuẩn bị → xuất kho/giao → hoàn thành; xác nhận thu tiền COD sau khi thực tế đã thu; hủy và nhả tồn; nhập/xuất kho và xem nhật ký |
| Admin khách và ưu đãi | Quản lý người dùng, khóa/mở tài khoản, vai trò/quyền, mã giảm giá, phạm vi/giới hạn, đánh giá |
| Báo cáo | Tổng doanh thu thuần, đơn, sản phẩm, khách; đơn mới, trạng thái, sản phẩm bán chạy, khách mới; kỳ ngày/tháng/năm |
| Hạ tầng | PDO, prepared statements, tham số môi trường, CSRF, phân quyền phía server, session cookie an toàn theo cấu hình, upload ảnh giới hạn |

## Chưa triển khai hoặc cần cấu hình

- Thanh toán trực tuyến, hoàn tiền từ Admin, đối soát tự động và tích hợp API hãng vận chuyển.
- Gửi email đặt lại mật khẩu, gửi form liên hệ, xác thực email và thông báo giao dịch qua email/SMS. Trang quên mật khẩu và biểu mẫu liên hệ được ghi là phần chờ tích hợp.
- Dashboard tính từ các giao dịch đã ghi. Hệ thống hỗ trợ mã giảm giá nhập tại checkout; chương trình tự động trong schema cần tích hợp thêm nếu sử dụng.
- Môi trường cài mới cần catalog, tồn kho và biểu phí giao hàng. Gói bàn giao chứa schema và danh mục cấu hình ban đầu; database Cloud có dữ liệu minh họa riêng.
- Ma trận môi trường đã thực sự chạy nằm trong [báo cáo kiểm thử](TEST_REPORT.md).

## Cấu trúc dữ liệu

- [Phân tích các bảng và quan hệ](DATABASE_ANALYSIS.md)
- [ERD Mermaid có thể chỉnh sửa](ERD.md)
- [Cấu hình, import và ràng buộc MySQL](DATABASE_GUIDE.md)
- [File SQL](../database/badminton_store.sql)
