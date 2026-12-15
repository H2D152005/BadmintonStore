# Báo cáo kiểm thử Badminton Store · Phase 7

## Môi trường và phạm vi

Kiểm thử trên Apache 2.4.71, PHP 8.3.6, MySQL Server 8.0.46 và database thử tách khỏi database xem thử. Apache chạy dự án dưới đường dẫn `/BadmintonStore/public/`, tương đương cách đặt trong thư mục con của XAMPP. Hóa đơn, tài khoản và phiếu nhập số lượng tạo trong lúc kiểm thử chỉ thuộc database thử.

## Chức năng đã chạy

| Phân hệ | Ca đã thực hiện | Kết quả |
|---|---|---|
| Đăng ký, đăng nhập và tài khoản | Đăng ký; xác nhận mật khẩu sai; đăng nhập sai/đúng; đăng xuất; cập nhật hồ sơ; đổi email với mật khẩu hiện tại; địa chỉ CRUD và địa chỉ mặc định; đổi mật khẩu làm phiên còn lại hết hiệu lực | Đạt |
| Sản phẩm, tìm kiếm, lọc | Đọc sản phẩm, ảnh và giá từ MySQL; tìm theo SKU; lọc giá, hãng, thuộc tính số/lựa chọn trên cùng SKU; sắp xếp; phân trang; sản phẩm lưu trữ trả 404 | Đạt |
| Giỏ hàng | Thêm, sửa, xóa, kiểm tra tồn và khôi phục giỏ tài khoản sau khi gộp giỏ khách; giỏ riêng của hai phiên | Đạt |
| Checkout và COD | Địa chỉ lưu/nhập mới, phí giao, coupon, xác nhận tổng; sửa giá sau báo giá; gửi lặp khóa checkout chỉ tạo một đơn; COD ghi chờ thu, được xác nhận sau ở Admin | Đạt |
| Đơn hàng | Chủ đơn xem được trạng thái, lịch sử và vận đơn; tài khoản khác bị từ chối; Admin xuất kho/giao, thu COD và hoàn thành; hủy đơn chờ; hủy đơn đang chuẩn bị; từ chối hủy đơn đã hoàn thành | Đạt |
| Đánh giá | Từ chối khi chưa có đơn hoàn thành, điểm ngoài 1–5 và đánh giá trùng; đăng nhận xét đúng chủ đơn và kiểm duyệt ẩn/hiện | Đạt |
| Admin | Dashboard, catalog/SKU/thuộc tính, danh mục/hãng, mã giảm giá, khách hàng, khóa/mở, người dùng và vai trò; thử trực tiếp route bị giới hạn | Đạt |
| Kho và doanh thu | Nhập/xuất và lịch sử, xuất ngoài đơn bị chặn nếu lấn tồn giữ, xuất đơn giảm cả tồn thực và tồn giữ, hủy trả tồn giữ, doanh thu COD sau xác nhận, trang kỳ ngày/tháng/năm | Đạt |
| Admin mẫu | Chạy tiện ích CLI trên database thử; đăng nhập bằng mật khẩu được sinh và thử lại với email đã tồn tại | Đạt |

## MySQL và transaction

- Import schema mới thành công. Kiểm kê **49 bảng InnoDB** với utf8mb4, **49 PK, 69 FK, 45 UNIQUE và 46 CHECK**.
- Bộ thử ràng buộc chạy dữ liệu hợp lệ, kiểm tra 6 kết quả đọc và 19 trường hợp phải từ chối. Các trường hợp bao gồm FK ảnh/SKU trái sản phẩm, giá trị thuộc tính sai cấp/kiểu, trùng giỏ và địa chỉ mặc định, dòng kiện trái đơn, tổng đơn sai, tồn giữ vượt tồn thực và đánh giá ngoài biên.
- Kiểm tra bản chụp địa chỉ/tên hàng sau sửa dữ liệu gốc. Sau đặt và hủy, đối chiếu đơn, dòng hàng, trạng thái COD, ghi nhận coupon, bất biến tồn, lịch sử và tồn giữ.
- Gửi yêu cầu đồng thời từ hai tài khoản cho SKU còn một đơn vị. Kết quả có một đơn, một lượt giữ hàng; hủy nhả đúng một lần. Gửi đồng thời hai yêu cầu dùng lượt cuối của mã, kết quả có một lượt áp dụng.

## Kiểm tra bảo mật và lỗi HTTP

| Kiểm tra | Kết quả quan sát |
|---|---|
| SQL Injection | Chuỗi tìm kiếm có dấu nháy và toán tử được xử lý như dữ liệu. Kết quả không bị mở rộng. Lọc và truy vấn theo đối tượng dùng tham số PDO. |
| XSS | Chuỗi mang dấu markup trong tìm kiếm, hồ sơ và nhận xét hiển thị dưới dạng văn bản; kiểm tra HTML trả về có escape. |
| CSRF và phân quyền | POST thiếu hoặc sai CSRF bị trả 403. Khách phổ thông không vào Admin; tài khoản kho bị chặn ở route đơn; truy cập chéo địa chỉ và đơn bị từ chối. |
| Upload | Chromium gửi PNG hợp lệ và ảnh giả chứa văn bản có đuôi ảnh. PNG tải và đọc được; ảnh giả bị chặn; popup hủy giữ ảnh và xác nhận xóa làm ảnh trả 404. |
| Session và mật khẩu | Session ID đổi lúc đăng nhập; đăng xuất và đổi mật khẩu có hiệu lực; kiểm tra mật khẩu sai/đúng, hash và quy tắc xác nhận. Cookie HTTP có HttpOnly và SameSite=Lax; bản xem thử HTTPS có Secure. |
| Đường dẫn và lỗi PHP | Apache trả 403 khi đọc trực tiếp app/config/database/scripts; đường dẫn trang và slug không có trả 404. Mô phỏng DB không kết nối trên tiến trình riêng trả 503, thông báo không lộ thông tin kết nối. PHP lint đạt 73 tệp, kiểm tra cú pháp hai tệp JS của ứng dụng đạt. |

## Giao diện và ShopVNB

So sánh ảnh chụp các trang công khai trên desktop 1440 px và trạng thái menu ở mobile 390 px. Ảnh và dữ liệu thương hiệu tham khảo chỉ dùng để đối chiếu.

| Thành phần | Quan sát |
|---|---|
| Header và điều hướng | ShopVNB dùng dải logo/tìm kiếm/liên hệ và hàng điều hướng cam. Badminton Store giữ phân tầng tiện ích, tìm kiếm, tài khoản/giỏ và menu danh mục với hệ màu navy–cyan. [Trang chủ ShopVNB](https://shopvnb.com/) |
| Sidebar và danh mục | ShopVNB có sidebar trái, banner danh mục và lưới khoảng bốn card ở khung đã quan sát. Badminton Store dùng sidebar gập được, toolbar sắp xếp và ba card lớn hơn tại 1440 px; bộ lọc chuyển thành drawer trên mobile. [Danh mục ShopVNB](https://shopvnb.com/vot-cau-long.html) |
| Product Card và ảnh | Cả hai ưu tiên ảnh, tên, giá và nhãn giảm. Ảnh vợt tham khảo nền sáng theo hướng đứng; ảnh minh họa trong Badminton Store chuẩn hóa tỷ lệ vuông, có khoảng thở lớn hơn và góc chụp khác. [Danh mục ShopVNB](https://shopvnb.com/vot-cau-long.html) |
| Bố cục và footer | Badminton Store dùng khoảng cách giữa card rộng hơn và viền rõ. Hai footer nhóm liên kết thành cột; ShopVNB có thêm thông tin liên hệ, chính sách và pháp lý của họ. [Danh mục ShopVNB](https://shopvnb.com/vot-cau-long.html) |
| Responsive | Menu dạng ngăn kéo trên mobile được quan sát ở ShopVNB. Badminton Store đã thao tác menu/bộ lọc, modal ảnh, tab, checkout và Admin trên khung nhỏ; ma trận chiều rộng bên dưới. [Danh mục ShopVNB](https://shopvnb.com/vot-cau-long.html) |

## Lỗi tái hiện, sửa và thử lại

| Mã | Trước sửa | Sửa và kết quả thử lại |
|---|---|---|
| QA-01 | Gỡ liên kết mức căng khỏi danh mục, trang chi tiết vẫn hiển thị giá trị đã lưu | Ràng buộc danh mục hiện hành trong truy vấn thuộc tính, card và điều kiện lọc. Thử lại gỡ mapping thì chi tiết ẩn giá trị; khôi phục mapping thì hiện và lọc được. Giá trị đã nhập được bảo toàn. |
| QA-02 | Bấm **Theo dõi đơn hàng** khi là khách, đi qua login rồi rơi về tab hồ sơ | Giữ đích `orders` qua đăng nhập/đăng ký với danh sách đích cho phép phía server. Thử lại đăng nhập qua footer mở đúng tab đơn hàng. |
| QA-03 | Sidebar danh mục hiện hãng thử chỉ có sản phẩm đã lưu trữ | Lấy hãng từ sản phẩm có trạng thái bán và có SKU hoạt động trong danh mục đang duyệt. Sau sửa danh mục vợt chỉ hiện các hãng có SKU phù hợp. |
| QA-04 | Thêm danh mục từ Admin làm thanh điều hướng tràn ngang ở 1.024 px, đo được 1.029 px | Giới hạn liên kết nhanh, giữ danh sách đầy đủ trong mega menu và drawer, cho hàng điều hướng tự xuống dòng. Thử lại tại 1.024 px và trong ma trận 5 chiều rộng trên Chromium/WebKit, đạt. |

## Tối ưu đã đo

- Khi kiểm tra một dòng vừa chỉnh trong giỏ, truy vấn giới hạn đến `cart_id` + `variant_id`. EXPLAIN trên truy vấn điểm tương ứng dùng đủ khóa chính ghép 16 byte thay cho tiền tố 8 byte khi lọc cả giỏ. Kiểm thử thêm/sửa/xóa, gộp giỏ và checkout được chạy lại. Mẫu dữ liệu thử nhỏ, chưa đo năng lực tải lớn.
- CSS trên mobile tải WebP hero 860 px, **19.510 byte**, thay vì ảnh desktop 1.500 px, **57.144 byte**. Các ảnh card tiếp tục dùng WebP và tải lười ở danh sách.
- Dùng bản Bootstrap 5.3.8 chuẩn cho các thành phần hiện dùng, **60.539 byte** thay cho bundle **80.496 byte**. Kiểm thử lại offcanvas, modal, tab và hộp thoại Admin. Bộ lọc trang chủ tái sử dụng các phần tử DOM thay vì tìm lại trên mỗi lần bấm.
- CSS Admin được tải riêng ở layout quản trị.

## Trình duyệt và giới hạn

- Chromium 156.0.8078.79 và Playwright WebKit 26.0 đều đạt **55 lượt trang/chiều rộng mỗi engine** (11 trang × **320, 390, 768, 1.024 và 1.440 px**). Cả hai chạy menu desktop, drawer lọc, modal và tab sản phẩm, chuyển giỏ khách khi đăng ký, checkout COD/hủy đơn, trở lại đúng tab đơn sau đăng nhập và menu Admin trên mobile. Không phát hiện lỗi JavaScript trong các luồng này.
- Upload và hộp thoại xóa Admin được chạy riêng trên Chromium.
- Firefox 144.0.2 tải được binary nhưng tiến trình tự động không khởi động trong môi trường kiểm thử này.
- Giai đoạn này chưa chạy trực tiếp trên Windows/XAMPP, Safari/iOS hoặc thiết bị điện thoại thật. Môi trường Apache Linux và giả lập chiều rộng trong trình duyệt là phạm vi đã kiểm tra. [Hướng dẫn kiểm tra trên XAMPP](INSTALL_XAMPP.md)
