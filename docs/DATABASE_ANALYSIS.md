# Phase 3 · Phân tích cơ sở dữ liệu Badminton Store

Thiết kế dựa trên luồng storefront và Admin trong [PAGE_STRUCTURE.md](PAGE_STRUCTURE.md). Phạm vi gồm catalog, tài khoản, checkout khách vãng lai hoặc thành viên, quản trị, vận hành đơn và nội dung. Bản frontend hiện tại vẫn dùng dữ liệu mẫu. Chi tiết khóa và quan hệ nằm trong [ERD.md](ERD.md), cách import và các quy tắc giao dịch nằm trong [DATABASE_GUIDE.md](DATABASE_GUIDE.md).

## Nghiệp vụ và thực thể

| Màn hình hoặc nghiệp vụ | Bảng chính | Dữ liệu cần phục vụ |
|---|---|---|
| Header, mega menu, trang chủ | `categories`, `brands`, `products`, `banners`, `content_pages` | Cây danh mục, link hãng, banner theo vị trí/lịch, hàng mới, hàng nổi bật, bài hướng dẫn |
| Catalog, lọc, tìm kiếm | `products`, `product_variants`, `category_attributes`, các bảng giá trị thuộc tính | Lọc theo hãng, giá, thông số và tồn; sắp xếp giá/mới; tìm theo tên, nội dung, SKU |
| Chi tiết sản phẩm | `product_images`, `product_variants`, thuộc tính, `stock_levels`, `reviews` | Gallery, SKU, khoảng giá, giá niêm yết, thông số, hàng khả dụng, đánh giá đã duyệt |
| Đăng nhập, đăng ký, hồ sơ | `users`, `user_addresses`, `password_reset_tokens` | Thông tin hồ sơ, mật khẩu đã băm, địa chỉ mặc định, token khôi phục dùng một lần |
| Phân quyền Admin | `roles`, `permissions`, `user_roles`, `role_permissions`, `admin_audit_logs` | Quyền theo chức năng, người thao tác, lịch sử thay đổi |
| Giỏ hàng và mua ngay | `carts`, `cart_items` | Một giỏ đang hoạt động theo chủ sở hữu, số lượng từng SKU; mua ngay có thể tạo đơn với `cart_id` rỗng |
| Checkout, lịch sử và tra cứu đơn | `orders`, `order_items`, `order_shipping_addresses`, `order_status_history`, `order_discounts` | Người mua, địa chỉ đã chốt, tổng theo VND, lịch sử trạng thái, dấu vết ưu đãi |
| Phí giao, tách kiện và theo dõi | `shipping_zones`, `shipping_zone_areas`, `shipping_methods`, `shipping_rates`, `shipments`, `shipment_items`, `shipment_events` | Ánh xạ mã tỉnh theo quốc gia, biểu phí theo phương thức, mã vận đơn và trạng thái từng kiện |
| Thu tiền, đối soát, hoàn tiền | `payment_methods`, `payments`, `payment_refunds` | Nhiều lần thử, COD/chuyển khoản, mã tham chiếu, số tiền đã thu và hoàn từng phần |
| Quản lý tồn | `warehouses`, `stock_levels`, `stock_reservations`, `stock_movements` | Tồn thực, tồn giữ, ngưỡng cảnh báo, phân bổ theo kho và lịch sử nhập/xuất/điều chỉnh |
| Ưu đãi và đánh giá | `promotions`, `coupons`, `promotion_products`, `promotion_categories`, `order_discounts`, `reviews` | Phần trăm/số tiền cố định, lịch chạy, điều kiện, số lượt, điểm 1–5 và kiểm duyệt |
| Giới thiệu, chính sách, liên hệ | `content_pages`, `contact_messages` | Nội dung theo slug và hộp thư hỗ trợ có người phụ trách |
| Tổng quan Admin | `orders`, `payments`, `payment_refunds`, `stock_levels` | Đếm đơn theo kỳ/trạng thái, tiền thực thu trừ hoàn thành công, mặt hàng có tồn khả dụng thấp |

## Khóa và lực lượng quan hệ

- **1–1**. `order_shipping_addresses.order_id` vừa là PK vừa là FK, giới hạn tối đa một địa chỉ giao hàng đã chốt cho mỗi đơn. Checkout tạo địa chỉ cùng giao dịch với đơn. `orders.cart_id` là FK duy nhất nếu có, nên một giỏ chuyển đổi ra tối đa một đơn.
- **1–n**. Hãng và danh mục có nhiều sản phẩm, sản phẩm có nhiều SKU/hình, tài khoản có nhiều địa chỉ/đơn. Một đơn có nhiều dòng hàng, lần thử thanh toán, kiện giao và mốc trạng thái. Một khoản thanh toán có thể có nhiều khoản hoàn.
- **n–n**. Người dùng ↔ vai trò, vai trò ↔ quyền, danh mục ↔ định nghĩa thuộc tính, SKU ↔ kho, kiện ↔ dòng đơn, ưu đãi ↔ sản phẩm/danh mục. Mỗi quan hệ dùng bảng nối với PK ghép hoặc ràng buộc duy nhất tương đương. Ví dụ tồn kho mang khóa `(warehouse_id, variant_id)` và số lượng gắn với chính cặp này.
- **Tùy chọn**. `orders.user_id` rỗng cho khách vãng lai. `products` luôn có danh mục chính và hãng. Ảnh gắn SKU nếu cần, với FK ghép bảo đảm ảnh và SKU thuộc cùng sản phẩm.

## Mô hình thuộc tính

`attributes` định nghĩa mã, loại dữ liệu, cấp áp dụng và đơn vị. `category_attributes` liên kết các thuộc tính có thể dùng trên từng danh mục và chỉ định nhóm hiện trong bộ lọc. `attribute_options` là danh sách giá trị hợp lệ cho kiểu chọn.

| Thuộc tính vợt | Cấp | Kiểu và cách lưu |
|---|---|---|
| Thương hiệu | Sản phẩm | FK `products.brand_id` đến `brands` |
| Trọng lượng | SKU | Chọn cấp trọng lượng trong `racket_weight_class`; số gam trong `racket_weight_g` |
| Điểm cân bằng | SKU | Chọn kiểu nhẹ/cân bằng/nặng đầu trong `balance_type`; số mm trong `balance_mm` |
| Độ cứng thân | Sản phẩm | Một lựa chọn `shaft_flex` |
| Chiều dài | Sản phẩm | Số nguyên hoặc thập phân mm trong `racket_length` |
| Mức căng tối đa | SKU | Số lb trong `max_tension` |
| Công nghệ | Sản phẩm | Nhiều lựa chọn `technology`; nhập tên công nghệ từ thông số thật |
| Phong cách chơi | Sản phẩm | Nhiều lựa chọn `playing_style` |
| Trình độ | Sản phẩm | Nhiều lựa chọn `player_level` |
| Cỡ cán | SKU | Một lựa chọn `grip_size` |

Bốn bảng giá trị tách theo cấp sản phẩm/SKU và kiểu chọn/kiểu số–văn bản. FK ghép kiểm tra cấp và loại giá trị; ràng buộc duy nhất cho mỗi thuộc tính kiểu `choice` giới hạn một phương án trên mỗi đối tượng, còn `multi_choice` hỗ trợ nhiều. Thuộc tính mới như màu giày, cỡ áo hoặc dung tích túi chỉ cần thêm định nghĩa, lựa chọn và ánh xạ danh mục. Nếu một thông số chủ yếu dùng chung nhưng khác nhau giữa các SKU trong catalog thật, đưa thông số đó về cấp SKU trước khi nhập dòng sản phẩm liên quan.

Lọc nhiều phương án của cùng thuộc tính theo OR, giữa các thuộc tính theo AND. Khi lọc nhiều thuộc tính cấp SKU, một SKU duy nhất phải thỏa tổ hợp giá, tồn và thuộc tính. Lấy giá hiển thị của các SKU bán được theo giá tối thiểu/tối đa. `compare_at_price` là giá tham chiếu trên SKU; ưu đãi áp tại checkout nằm trong `promotions`.

## Phân quyền

Vai trò mặc định cấp theo phạm vi. Quyền hiệu lực là hợp các quyền của những vai trò đã gán.

| Vai trò | Phạm vi |
|---|---|
| `customer` | Sửa hồ sơ, xem đơn của chính mình, gửi đánh giá |
| `administrator` | Cấu hình toàn bộ chức năng quản trị, phân quyền và xem audit |
| `catalog_manager` | Danh mục, SKU, ảnh, thuộc tính, banner, nội dung và khuyến mãi |
| `order_staff` | Xử lý đơn, kiện giao và tra thông tin khách liên quan |
| `inventory_staff` | Tồn kho, nhập/xuất, giữ, nhả và điều chỉnh hàng |
| `support_staff` | Hỗ trợ liên hệ, kiểm duyệt đánh giá và tra cứu hồ sơ được phép |
| `finance_staff` | Thanh toán và hoàn tiền |

`admin.access` cho phép vào khu vực quản trị. Mỗi thao tác còn cần quyền chuyên biệt. Quyền sở hữu đơn, giỏ, địa chỉ và hồ sơ được kiểm tra theo người dùng đã xác thực. Token giỏ/tra cứu của khách lưu dạng băm; mã đơn chủ yếu phục vụ hiển thị, không dùng làm thông tin xác thực.

## Chuẩn hóa và dữ liệu lịch sử

- Catalog tách hãng, danh mục, thuộc tính, lựa chọn, SKU và ảnh. Khóa duy nhất ngăn lặp email, mã SKU, slug và tổ hợp `(product_id, option_key)`. Một sản phẩm có một SKU tối thiểu để bán, dùng cả cho hàng chỉ có một phiên bản.
- Giá trị tên hàng, SKU, giá, địa chỉ, tên phương thức và mã ưu đãi được chụp tại thời điểm tạo giao dịch. Các giá trị lịch sử này có ý nghĩa riêng sau khi catalog, biểu phí hoặc hồ sơ thay đổi.
- Kiểu `BIGINT UNSIGNED` lưu VND nguyên, `DECIMAL` lưu thông số và tỷ lệ phần trăm. Trạng thái hiện hành hỗ trợ truy vấn nhanh; lịch sử trạng thái và biến động kho ghi theo sự kiện.
- FK mặc định hạn chế xóa dữ liệu tham chiếu. Dùng trạng thái lưu trữ/vô hiệu hóa đối với tài khoản, sản phẩm và cấu hình đã phát sinh giao dịch. Cascade chỉ dùng cho các bản ghi phụ có vòng đời phụ thuộc như mục giỏ và token khôi phục.
- `admin_audit_logs` dùng cặp đối tượng/mã dưới dạng bản chụp để lịch sử vẫn đọc được sau khi đối tượng mất hoặc đổi nhãn. JSON chỉ dành cho chi tiết thay đổi, tránh đưa mật khẩu/token hoặc dữ liệu khách hàng không cần thiết vào log.

## Ranh giới kiểm tra khi triển khai

SQL bảo vệ kiểu, FK, số lượng dương, giới hạn sao đánh giá, tổng tiền cùng hàng, số lượng giữ không vượt tồn thực và tính duy nhất của các khóa. Các điều kiện liên quan nhiều hàng được thực hiện bằng giao dịch PHP/PDO ở phase backend. Chúng gồm kiểm tra thuộc tính thuộc danh mục và giá trị bắt buộc, tránh chu trình cây, giữ kho đồng thời, chốt tổng đơn theo chi tiết, giới hạn lượt mã ưu đãi, đối chiếu hoàn tiền với khoản đã thu và chứng minh người đánh giá đã mua đúng sản phẩm trước khi gắn nhãn xác thực.
