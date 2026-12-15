# Phase 1 · Phân tích UI/UX Badminton Store

## Phạm vi quan sát

Đối chiếu HTML và nội dung công khai ngày 04/12/2026. Nguồn cho phép xác nhận thứ tự nội dung, nhãn và thành phần xuất hiện trong tài liệu. Bố cục theo pixel, kiểu chữ, màu, hiệu ứng, vị trí cố định khi cuộn và hành vi JavaScript của ShopVNB cần đối chiếu trực quan. Kích thước và hành vi trong hai tài liệu đi kèm là đặc tả đề xuất cho Badminton Store.

## Bố cục, header, navigation và footer

- Phần đầu tài liệu có liên hệ, liên kết hệ thống cửa hàng, tìm kiếm sản phẩm và gợi ý phổ biến. Tiếp theo là các nhóm tra cứu, tài khoản, giỏ hàng và danh mục. Cách tổ chức này tạo hai đường vào catalog rõ ràng, qua truy vấn có chủ đích và qua nhóm sản phẩm. [Trang chủ ShopVNB](https://shopvnb.com/)
- Menu có cây nhóm hàng → hãng hoặc phân nhóm → liên kết xem thêm. Cây đủ sâu để làm cơ sở thiết kế mega menu. Cần ảnh menu mở để xác định số cột, chiều rộng và vùng kích hoạt của mẫu. [Trang chủ ShopVNB](https://shopvnb.com/)
- Cuối trang có thông tin doanh nghiệp, liên hệ, chính sách và hướng dẫn. Hai cụm chính sách và hướng dẫn giúp người đọc tìm điều kiện giao dịch theo mục đích. [Giỏ hàng ShopVNB](https://shopvnb.com/gio-hang)

## Trang chủ và khu vực sản phẩm

HTML ghi nhận banner, dải bốn lợi ích mua sắm, khối hàng mới có nhóm theo danh mục, rồi khối bài viết. Banner dẫn sự chú ý vào chiến dịch, còn các nhóm hàng mới tạo đường vào chi tiết sản phẩm. Cần ảnh để xác minh số cột sản phẩm, banner desktop/mobile và trạng thái chuyển danh mục. [Trang chủ ShopVNB](https://shopvnb.com/)

## Danh mục vợt và bộ lọc

- Trang tập trung vào danh mục vợt, có cụm lọc trong cấu trúc tài liệu trước cụm sắp xếp và danh sách hàng. Có lựa chọn sắp xếp theo giá hai chiều, mới nhất và mặc định. Phần nội dung tư vấn nằm sau danh sách. [Danh mục vợt ShopVNB](https://shopvnb.com/vot-cau-long.html)
- Các nhóm lọc gồm giá, thương hiệu, chi nhánh và nhiều thuộc tính chuyên môn, chẳng hạn trọng lượng, cân bằng, độ cứng, lối chơi, trình độ và công nghệ. Chi nhánh và công nghệ có ô tìm trong nhóm. Danh sách dài hữu ích cho khách hiểu thông số, đồng thời cần phân tầng lựa chọn cho người mua lần đầu. Vị trí sidebar khi render, cơ chế áp dụng, chip, URL và tổ hợp điều kiện vẫn cần xác minh. [Danh mục vợt ShopVNB](https://shopvnb.com/vot-cau-long.html)

## Product Card

Danh sách cho thấy tên có liên kết, giá đơn hoặc khoảng giá, giá tham chiếu ở một số mục và các dấu hiệu như giảm phần trăm hoặc thông tin khuyến mại có thời hạn. Việc tách giá hiện tại, giá tham chiếu và khuyến mại giúp đọc nhanh khi so sánh. Cần ảnh để xác nhận cách đặt hình, nhãn, tỷ lệ ảnh, chiều cao và điều khiển khi hover. [Danh mục vợt ShopVNB](https://shopvnb.com/vot-cau-long.html)

## Chi tiết sản phẩm

Mẫu Arcsaber 7 Pro có hình, tiêu đề, mã, hãng, tình trạng, khoảng giá, lựa chọn phiên bản/cỡ, ưu đãi, điều chỉnh số lượng, hai hành động mua và thông tin tồn theo điểm bán. Cụm lựa chọn nằm trước hành động đặt mua trong thứ tự nội dung. Đây là một mẫu vợt, cần ảnh để đối chiếu gallery, các khối phía dưới và trạng thái đổi biến thể/hết hàng. [Mẫu chi tiết ShopVNB](https://shopvnb.com/vot-cau-long-yonex-arcsaber-7-pro.html?active=12351)

## Giỏ hàng, thanh toán và tài khoản

- Trang giỏ quan sát được có trạng thái trống và hành động quay lại mua sắm. Hàng có sẵn trong giỏ, mã giảm giá, bước nhập thông tin, phương thức giao/thu tiền và kết quả đặt hàng chưa được xác minh. [Giỏ hàng ShopVNB](https://shopvnb.com/gio-hang)
- Header dẫn đến hai trang xác thực công khai. Phần tài khoản đã đăng nhập chưa được quan sát. Admin là thiết kế nội bộ đề xuất cho Badminton Store. [Đăng nhập ShopVNB](https://shopvnb.com/thanh-vien/dang-nhap) · [Đăng ký ShopVNB](https://shopvnb.com/thanh-vien/dang-ky)

## Ảnh cần cung cấp để đối chiếu tiếp

| Ưu tiên | Ảnh hoặc chuỗi ảnh cần có |
|---|---|
| 1 | Desktop 1440 px, ảnh đầu trang chủ và ảnh cuộn hết trang. Thêm ảnh menu Sản phẩm mở, menu cấp con và footer |
| 1 | Desktop 1440 px, danh mục lúc tải và sau khi chọn giá + hãng; chụp sidebar mở rộng, thanh sắp xếp và cận cảnh thẻ thường/khuyến mại |
| 1 | Chi tiết một vợt, ảnh đầu trang và vùng thông số phía dưới. Thêm ảnh khi đổi biến thể và mẫu hết hàng nếu có |
| 1 | Giỏ có ít nhất một sản phẩm, giỏ sau đổi số lượng, các bước thanh toán tới màn hình rà soát. Ảnh xác nhận chỉ khi đã có sẵn, không cần đặt đơn thử |
| 2 | Mobile khoảng 390 px, header/menu mở, trang chủ, danh mục với drawer lọc mở, chi tiết và thanh toán |
| 2 | Đăng nhập, đăng ký, tài khoản và danh sách/chi tiết đơn của tài khoản bạn có quyền dùng. Che tên, email, địa chỉ, số điện thoại và mã đơn |

Định hướng nhận diện và quy tắc thành phần nằm trong [DESIGN_SYSTEM.md](DESIGN_SYSTEM.md). Bố cục từng trang và trạng thái tương tác nằm trong [PAGE_STRUCTURE.md](PAGE_STRUCTURE.md).
