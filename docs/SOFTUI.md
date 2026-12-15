# Badminton Store · Soft UI

## Cài đặt

Dự án dùng PHP 8.3 trở lên, PDO MySQL và MySQL 8. Xem [cài đặt XAMPP](INSTALL_XAMPP.md) để cấu hình máy chủ, cơ sở dữ liệu và tạo quản trị viên. Nếu đã có cửa hàng đang chạy, sao lưu mã nguồn, giữ lại config/local.php và ảnh trong public/uploads. Bản giao diện này không yêu cầu thay đổi schema hoặc nhập lại SQL. Không chép đè cấu hình cục bộ.

Với thư mục htdocs/BadmintonStore, mở cửa hàng tại http://localhost/BadmintonStore/public/ và đăng nhập quản trị tại http://localhost/BadmintonStore/public/?page=login&next=admin. Với virtual host, đặt thư mục gốc tại public. Dùng tài khoản quản trị của cơ sở dữ liệu đang kết nối. Khi cài mới có thể chạy lệnh sau tại thư mục dự án để tạo tài khoản kiểm thử.

    php scripts/create_demo_admin.php

Lưu mật khẩu do lệnh in ra. Không dùng tài khoản kiểm thử trong môi trường thật. Bản ZIP không kèm mật khẩu hay cơ sở dữ liệu của bản xem trước.

## Giao diện

- Thanh điều hướng quản trị chia thành tổng quan, kinh doanh, sản phẩm và kho, khách hàng và đánh giá, phân quyền. Nút mờ tương ứng với nhóm chưa có quyền. Ctrl+K hoặc Command+K tìm mục quản trị. Trên điện thoại, mở menu phụ ở góc trên bên phải.
- Chọn biểu tượng mặt trời hoặc mặt trăng để đổi nền quản trị. Cửa hàng giữ bố cục Campaign, dùng các bề mặt, nút, trường nhập và hiệu ứng Soft UI.
- Màu thương hiệu và kiểu hiển thị bổ sung nằm trong public/assets/soft/css/store.css. Các tệp motion.js và motion.css của DL SoftUI giữ nguyên. navigation.js điều khiển thanh chọn và menu phụ. session.js chạy chuyển cảnh sau khi PHP xác thực thành công và khi rời trang quản trị. Chế độ giảm chuyển động của hệ điều hành được tôn trọng.
- Nội dung quản trị lấy từ các trang PHP hiện có. Đổi mục dùng GET và cập nhật vùng nội dung. Gửi biểu mẫu vẫn qua PHP và CSRF. Khi trình duyệt không hỗ trợ Popover API, danh sách chọn dùng điều khiển gốc.
- Biểu đồ doanh thu lấy số liệu theo kỳ. Khi chưa thu tiền, đường doanh thu nằm ở 0. Mở bảng chi tiết để đọc từng giá trị.

## Hiệu ứng cửa hàng

Trang mua sắm dùng chung motion.js và motion.css với trang quản trị. Hai tệp soft/js/shop.js và soft/css/shop.css trong public/assets điều khiển thanh lọc trượt, hiệu ứng khi cuộn tới sản phẩm, giá, số lượng trong giỏ, menu và thông báo. Trên điện thoại có thể vuốt ngang hàng bộ lọc để xem các danh mục. Bật giảm chuyển động trong hệ điều hành để bỏ qua các chuyển cảnh này.
