# Phase 1 · Cấu trúc trang Badminton Store

Các đường dẫn dưới đây mô tả điều hướng dự kiến. Thông số màu, chữ và trạng thái điều khiển dùng chung theo [DESIGN_SYSTEM.md](DESIGN_SYSTEM.md).

## Khung cửa hàng

- Hàng tiện ích đặt liên hệ và tra cứu đơn. Hàng chính đặt logo trái, tìm kiếm giữa, tài khoản và giỏ có số lượng bên phải. Hàng danh mục có Vợt, Giày, Trang phục, Túi & balo, Phụ kiện. Nút danh mục mở mega menu với cột theo hãng, nhu cầu, tầm giá và liên kết toàn bộ danh mục. Đường dẫn theo hãng/nhu cầu mở sẵn bộ lọc tương ứng.
- Tìm kiếm có danh sách gợi ý bằng phím mũi tên, Enter chọn mục hoặc mở trang kết quả, Esc đóng. Trang kết quả dùng lưới danh mục và có hành động sửa truy vấn khi rỗng.
- Footer navy gồm bốn cột về cửa hàng, hỗ trợ, chính sách và liên hệ; dải cuối dành cho thông tin pháp nhân đã xác thực. Mobile dùng nhóm gập. Khi chưa có dữ liệu kinh doanh thật, ẩn tiện ích hoặc liên kết tương ứng.
- Mobile có nút menu, logo, giỏ, tìm kiếm ở hàng riêng và điều hướng nhóm gập. Tất cả màn hình storefront dùng cùng điểm vào giỏ và breadcrumb khi cần.

## Trang chủ · /

1. Banner chiến dịch toàn khung hiển thị ảnh sân hoặc sản phẩm, tiêu đề và một CTA như Khám phá vợt. Bố trí nội dung ở vùng nền đảm bảo tương phản.
2. Dải lợi ích tối đa bốn mục, cách banner 24 px, chỉ hiển thị cam kết đang áp dụng. Desktop bốn cột, mobile hai cột.
3. Nhóm danh mục nhanh dùng ảnh và tên, tối đa sáu mục/hàng desktop. Mobile cho cuộn ngang với phần thẻ kế tiếp lộ ra.
4. Khối Hàng mới có lựa chọn Tất cả, Vợt, Giày, Trang phục và Phụ kiện. Lưới desktop bốn thẻ/hàng, tablet ba, mobile hai hoặc một nếu dưới 360 px. Đổi nhóm cập nhật khối ngay tại chỗ, có skeleton, thông báo khi rỗng và nút Xem tất cả dẫn đến danh mục tương ứng.
5. Khối Vợt nổi bật tái dùng Product Card, sau đó là Hướng dẫn chọn dụng cụ tối đa ba bài và footer. Nếu một khối chưa có nội dung, bỏ khối đó.

## Danh mục vợt · /vot-cau-long

- Breadcrumb → H1 và mô tả ngắn → sidebar 3/12 và kết quả 9/12 từ 992 px. Trong vùng kết quả đặt tổng số mục, nhãn sắp xếp (mặc định, mới nhất, giá thấp/cao) và danh sách chip đang lọc. Lưới kết quả 3 thẻ/hàng desktop, 2 ở 992–1199 và mobile/tablet, 1 dưới 360 px. Giữa card 24 px desktop và 12–16 px mobile.
- Sidebar trắng padding 16 px. Mở sẵn Giá, Hãng và Trọng lượng. Các nhóm Cân bằng, Độ cứng, Lối chơi và Trình độ có thể gập. Hãng dài hiển thị mục phổ biến + Xem thêm và có ô tìm nội bộ. Chỉ hiển thị Chi nhánh hoặc Công nghệ khi catalog có dữ liệu tương ứng.
- Dùng checkbox, OR trong nhóm và AND giữa các nhóm. Desktop áp dụng ngay, mobile giữ lựa chọn nháp trong drawer rồi cập nhật khi bấm Áp dụng. Đóng khi chưa áp dụng giữ kết quả cũ. Bỏ chip hoặc Xóa tất cả đưa về trang 1; đổi giá trị lọc hoặc sắp xếp cũng đặt lại trang. URL giữ lọc, sort và trang đã áp dụng để chia sẻ và khôi phục bằng nút Back.
- Kết quả rỗng giữ nút chỉnh/xóa lọc, lỗi tải giữ lựa chọn và có Thử lại. Phân trang bên dưới lưới, tiếp đến hướng dẫn chọn vợt viết riêng cho cửa hàng. Mobile đặt nút Bộ lọc kèm số lựa chọn cạnh Sắp xếp.

## Chi tiết sản phẩm · /san-pham/{slug}

- Breadcrumb trên bố cục 6/12 gallery + 6/12 khu mua. Gallery có ảnh vuông, hàng thumbnail, nút mở ảnh lớn hỗ trợ Esc. Mobile ảnh trước, thông tin mua sau.
- Cụm mua theo thứ tự H1 → mã/hãng/tồn → giá → phiên bản và tùy chọn như 4U/G5 → số lượng → Thêm vào giỏ và Mua ngay → thông tin giao, đổi trả và bảo hành. Khoảng giá thu về giá của biến thể khi chọn đủ. Lựa chọn hết hàng có chữ báo rõ, thao tác mua yêu cầu biến thể hợp lệ. Giới hạn số lượng theo tồn khả dụng. Khi tồn thay đổi, giữ lựa chọn còn dùng được và giải thích bước cần sửa.
- Thêm vào giỏ xác nhận tên/biến thể, cập nhật số lượng giỏ và cho mở giỏ. Mua ngay mở thanh toán cho lựa chọn hiện tại, giữ các sản phẩm khác trong giỏ. Mobile có thể dùng CTA dưới màn hình khi cụm mua cuộn khuất, chừa khoảng an toàn cho nội dung.
- Phần dưới cách 48 px gồm Mô tả, Thông số (trọng lượng, điểm cân bằng, độ cứng, mức căng dữ liệu cho phép) và Giao hàng & bảo hành. Dùng mục neo trên desktop, accordion trên mobile. Khối liên quan dùng cùng Product Card.

## Giỏ hàng · /gio-hang

Desktop dùng danh sách 8/12 và tóm tắt 4/12. Mỗi dòng có ảnh, tên liên kết, biến thể, đơn giá, số lượng, thành tiền và xóa. Mobile chuyển dòng thành card và đưa tổng tiền xuống cuối. Sau cập nhật, đồng bộ badge và các tổng. Nếu hết hàng hoặc giá thay đổi, đánh dấu dòng và yêu cầu xử lý trước khi thanh toán. Tóm tắt có tạm tính, giảm giá, phí giao khi biết và CTA Thanh toán. Khi xóa mục cuối, hiển thị giỏ trống cùng nút quay lại danh mục.

## Thanh toán · /thanh-toan

- Header rút gọn còn logo và lối quay về giỏ. Form 7/12 và tóm tắt 5/12, trên mobile xếp dọc theo thứ tự nhập → rà soát → đặt hàng.
- Cho đặt với tư cách khách. Nhập tên, điện thoại, email nếu cần gửi xác nhận, khu vực, địa chỉ và ghi chú tùy chọn. Chọn giao hàng và phương thức thanh toán trong số các phương thức cửa hàng hỗ trợ. Khi đổi địa chỉ, tính lại phí trước khi xác nhận.
- Tóm tắt hiển thị từng sản phẩm, biến thể, số lượng, ưu đãi, phí và tổng phải trả. Nút Đặt hàng có trạng thái chờ tránh gửi lặp. Lỗi giữ dữ liệu, đưa người dùng đến trường hoặc dòng cần sửa. Màn hình xác nhận có mã đơn, tóm tắt, hướng dẫn bước tiếp theo và liên kết tiếp tục mua. Phương thức thanh toán và chính sách giao hàng sẽ dựa trên nghiệp vụ được duyệt.

## Đăng nhập, đăng ký và tài khoản

- **Đăng nhập · /dang-nhap**. Card 440 px giữa khung, email, mật khẩu, nút hiện/ẩn, liên kết quên mật khẩu và đăng ký. Khi xác thực thành công, trở về bước mua nếu được mở từ thanh toán. Báo lỗi ngay trong form.
- **Đăng ký · /dang-ky**. Card 520 px, tên, email, mật khẩu, xác nhận và đồng ý điều khoản khi cần. Hiển thị yêu cầu mật khẩu trước khi nhập, báo rõ chỗ cần sửa và hướng dẫn bước tiếp theo khi thành công.
- **Tài khoản · /tai-khoan**. Sidebar 240 px gồm Hồ sơ, Địa chỉ, Đơn hàng, Đổi mật khẩu và Đăng xuất. Nội dung là form chỉnh sửa hoặc bảng đơn có mã, ngày, tổng, trạng thái. Chi tiết đơn có sản phẩm, địa chỉ, lịch sử trạng thái và hỗ trợ. Mobile dùng điều hướng thu gọn và danh sách đơn dạng thẻ. Có trạng thái chưa có đơn, chưa có địa chỉ và thay đổi chưa lưu.
- **Quên mật khẩu**. Form email một cột. Sau khi gửi, dùng thông báo trung tính và đường quay về đăng nhập.

## Admin · /admin

- Shell nội bộ có sidebar navy 240 px và topbar 64 px. Breadcrumb, tiêu đề và CTA ở đầu vùng nội dung. Desktop ưu tiên bảng, dưới 992 px thu sidebar thành drawer, bảng rộng cuộn trong vùng riêng. Đăng nhập admin dùng form riêng; các phần được hiển thị theo vai trò.
- **Tổng quan**. Hàng KPI đơn mới, doanh thu theo kỳ và sản phẩm sắp hết. Bộ chọn khoảng ngày cập nhật cùng KPI. Dưới là bảng đơn gần đây và danh sách tồn thấp có liên kết đến dòng xử lý.
- **Sản phẩm**. Thanh tìm theo tên/SKU, lọc danh mục, hãng, trạng thái; bảng ảnh, tên, SKU, giá, tồn và hành động. Trang sửa nhóm Thông tin, Giá & biến thể, Ảnh và Thông số. Có xem trước ảnh, sắp xếp ảnh, lỗi theo trường và nhắc khi rời trang có sửa chưa lưu.
- **Danh mục và thương hiệu**. Bảng tên, trạng thái, thứ tự, số sản phẩm. Form sửa cho biết tác động khi ẩn một nhóm đang được dùng.
- **Đơn hàng**. Lọc theo mã, ngày, trạng thái; bảng có khách, tổng, thanh toán và giao hàng. Chi tiết đơn gồm mặt hàng, vận chuyển, thanh toán và lịch sử. Xác nhận những chuyển trạng thái có hệ quả như hủy.
- **Khách hàng và nội dung**. Danh sách khách có tìm kiếm và chi tiết lịch sử đơn theo quyền. Banner có ảnh desktop/mobile, đường dẫn, thứ tự và xem trước. Mọi danh sách có rỗng, đang tải, lỗi, phân trang; thao tác lưu báo trạng thái tại khu vực vừa cập nhật.

## Tiêu chí kiểm tra ở phase triển khai UI

- Desktop thấy tiêu đề, điểm vào danh mục và hành động chính ở đầu trang; lưới và giá thẳng hàng ở các kích thước mục tiêu.
- Mobile không tràn ngang ngoài bảng được thiết kế cuộn; menu, lọc và hành động mua có thể thao tác bằng một tay.
- Duyệt bằng bàn phím qua header, mega menu, drawer và form. Kiểm tra lỗi, dữ liệu rỗng, hết hàng, giá đổi và trở lại từ chi tiết sản phẩm.
- Kiểm tra luồng Trang chủ → Danh mục → Chi tiết → Giỏ → Thanh toán và luồng Admin → Sản phẩm → Sửa → Lưu bằng dữ liệu thử ở phase triển khai.
