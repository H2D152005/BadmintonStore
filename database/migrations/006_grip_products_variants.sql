-- Cập nhật thông tin màu sắc và quy cách xác thực cho các sản phẩm quấn cán khác trong DB.
-- Yêu cầu đã chạy 004_variant_color_size.sql trước.
-- Không tự bịa giá hoặc màu sắc cho sản phẩm chưa đủ dữ liệu; Admin có thể bổ sung thêm trong trang Quản trị.

-- 1. VS One Piece VG121 (Xanh · Lẻ 1 cái · giữ nguyên giá 50.000đ)
UPDATE product_variants pv
JOIN products p ON p.id = pv.product_id
SET pv.display_name = 'Xanh · Lẻ 1 cái',
    pv.color_name = 'Xanh',
    pv.color_hex = '#2563EB',
    pv.size_label = 'Lẻ 1 cái'
WHERE p.slug = 'vnb-028913' AND pv.option_key = 'std';

-- 2. VS One Piece VG125 (Vàng · Lẻ 1 cái · giữ nguyên giá 50.000đ)
UPDATE product_variants pv
JOIN products p ON p.id = pv.product_id
SET pv.display_name = 'Vàng · Lẻ 1 cái',
    pv.color_name = 'Vàng',
    pv.color_hex = '#FACC15',
    pv.size_label = 'Lẻ 1 cái'
WHERE p.slug = 'vnb-028917' AND pv.option_key = 'std';

-- 3. VS One Piece VG124 (Hồng · Lẻ 1 cái · giữ nguyên giá 50.000đ)
UPDATE product_variants pv
JOIN products p ON p.id = pv.product_id
SET pv.display_name = 'Hồng · Lẻ 1 cái',
    pv.color_name = 'Hồng',
    pv.color_hex = '#F472B6',
    pv.size_label = 'Lẻ 1 cái'
WHERE p.slug = 'vnb-028916' AND pv.option_key = 'std';

-- 4. Taro Grip X QC01-26 (chưa có dữ liệu màu xác thực trong DB -> đặt quy cách Lẻ 1 cái, giữ nguyên giá 15.000đ)
UPDATE product_variants pv
JOIN products p ON p.id = pv.product_id
SET pv.display_name = 'Lẻ 1 cái',
    pv.size_label = 'Lẻ 1 cái'
WHERE p.slug = 'vnb-030135' AND pv.option_key = 'std';

-- 5. Taro Grip Y QC01-26 (chưa có dữ liệu màu xác thực trong DB -> đặt quy cách Lẻ 1 cái, giữ nguyên giá 10.000đ)
UPDATE product_variants pv
JOIN products p ON p.id = pv.product_id
SET pv.display_name = 'Lẻ 1 cái',
    pv.size_label = 'Lẻ 1 cái'
WHERE p.slug = 'vnb-030136' AND pv.option_key = 'std';

