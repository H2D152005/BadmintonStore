# Phase 1 · Design System Badminton Store

## Nhận diện

Dùng wordmark chữ Badminton Store với biểu tượng quả cầu cách điệu tự thiết kế. Navy gợi sân đấu trong nhà, cyan làm màu hành động và đường kẻ sân tạo nhịp cho banner chiến dịch. Ảnh chính ưu tiên bối cảnh sân trong nhà, ảnh catalog nền sáng đồng nhất. Dùng ảnh tự chụp hoặc được cấp quyền, logo và nội dung biên tập riêng. Phong cách chuyên nghiệp đến từ lưới thẳng hàng, ảnh dễ so sánh, giá nổi bật và ít lớp trang trí.

| Token | Giá trị | Ứng dụng |
|---|---|---|
| Brand navy | `#10243A` | Header tiện ích, footer, sidebar admin |
| Primary | `#006B80` | Nút chính nền đặc, liên kết, trạng thái chọn |
| Primary hover | `#00566A` | Hover và active, chữ trắng |
| Accent | `#62E4F4` | Chi tiết nhấn trên navy, chữ navy |
| Background / Surface | `#F5F7FA` / `#FFFFFF` | Nền trang và bề mặt card/form |
| Text / Secondary | `#152536` / `#526174` | Nội dung và thông tin phụ |
| Border / Control border | `#DCE3EB` / `#788899` | Viền phân cách và viền điều khiển |
| Sale / Error | `#B42318` | Giá giảm, thông báo lỗi có nhãn |
| Success / Warning | `#166534` / `#854D0E` | Tồn hàng, trạng thái cần chú ý |

## Chữ, lưới và khoảng cách

- Dùng Be Vietnam Pro hỗ trợ tiếng Việt, fallback system-ui, sans-serif. Cỡ chữ/line-height desktop theo px gồm H1 32/40 700, H2 24/32 700, H3 20/28 600, thân 16/24 400, giao diện 14/20 500, chú thích 12/16 500. H1 mobile 26/34. Giá trang chi tiết 28/36 700, giá thẻ 16/24 700, số liệu admin dùng tabular figures.
- Lưới Bootstrap 5, max-width 1320 px ở ≥1400, 1140 ở ≥1200 và 960 ở ≥992. Gutter desktop 24 px. Mốc 768–991 dùng khung tối đa 720 px và gutter 16 px. Dưới 768 dùng khung linh hoạt với lề 16 px. Thiết kế đầu tiên ở 1440 px, kiểm tra thêm 1280, 1024, 768, 390 và 320 px.
- Thang khoảng cách 4, 8, 12, 16, 24, 32, 48, 64 px. Trang có padding dọc 32 px (mobile 24), cách section 48–64 px (mobile 32), card padding 16 px (mobile 12), nhóm trường cách nhau 16 px. Bo góc 8 px cho điều khiển, 12 px cho card, 16 px cho banner. Dropdown và drawer dùng bóng nhẹ `0 8px 24px rgba(16,36,58,.12)`.

## Thành phần và hành vi

| Thành phần | Hình thức | Hành vi |
|---|---|---|
| Header và mega menu | Ba hàng 32 / 72 / 48 px desktop; ô tìm cao 44 px; bảng menu nền trắng, 4 cột cách 24 px | Mở bằng nút và bàn phím; desktop có thể mở khi hover có độ trễ; Esc/bấm ngoài đóng; mobile dùng drawer nhóm gập |
| Breadcrumb | 14/20, cách H1 12 px | Mục hiện tại có aria-current; trên mobile rút gọn đường dẫn dài |
| Banner | 2.8:1 desktop, 16:9 mobile; một CTA | Điều khiển trước/sau khi có nhiều banner, mặc định chuyển thủ công |
| Nút và icon | 44 px cao, icon 20–24 px, vùng chạm tối thiểu 44×44 px | Có default, hover, focus, disabled, loading; nút có nhãn động từ |
| Form | Nhãn trên trường, cách 8 px; input 44 px; lỗi chữ đỏ dưới trường | Giữ giá trị hợp lệ khi lỗi; focus trường lỗi đầu tiên; hiển thị lỗi tổng nếu gửi thất bại |
| Filter và chip | Checkbox 18 px trong hàng 44 px, đề mục 16/24; chip nền cyan nhạt | Hỗ trợ bàn phím, nút xóa mỗi chip có tên cụ thể; xóa hết giữ truy vấn và thứ tự sắp xếp |
| Product Card | Ảnh vuông object-fit contain, nhãn tối đa hai, tên tối đa hai dòng, giá thẳng hàng | Ảnh và tên chung một điểm vào có tên rõ; hover viền nhẹ; sản phẩm có biến thể dẫn vào trang chi tiết |
| Giá và trạng thái | Giá thường màu chữ; giá giảm đỏ và giá cũ gạch; khoảng giá khi các biến thể khác giá | Hiển thị VND theo vi-VN; badge có chữ; thông báo tồn kho theo lựa chọn hiện tại |
| Drawer, hộp thoại, toast | Drawer rộng tối đa 400 px; overlay tối; toast ngắn có nút đóng khi cần | Giữ focus trong lớp phủ và trả về nút mở khi đóng; thông báo thêm giỏ dùng vùng aria-live |
| Phân trang và skeleton | Nút 44 px; skeleton giữ đúng tỷ lệ ảnh và dòng văn bản | Liên kết trang giữ lọc/sort; trong tải lại dữ liệu, giữ vùng nội dung và thông báo lỗi nếu cần thử lại |

Focus có outline 2 px và offset 2 px, chọn màu đủ phân biệt với bề mặt. Văn bản thường hướng tới WCAG AA 4.5:1; viền và dấu hiệu trạng thái tương tác hướng tới 3:1. Cung cấp nhãn cho icon, alt phù hợp cho ảnh và tôn trọng prefers-reduced-motion. Mọi token và trạng thái là đề xuất để kiểm tra tương phản và khả năng sử dụng khi triển khai.
