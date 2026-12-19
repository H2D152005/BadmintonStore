-- Áp dụng dữ liệu mẫu 12 biến thể (6 màu x 2 quy cách) cho sản phẩm Kumpoo K13 (slug = 'vnb-028774').
-- Yêu cầu đã chạy 004_variant_color_size.sql trước.
-- An toàn khi chạy lại, không làm mất dữ liệu SKU hoặc tồn kho cũ.

UPDATE products
SET name = 'Quấn cán vợt cầu lông Kumpoo K13'
WHERE slug = 'vnb-028774';

-- Tận dụng SKU cũ BS100-VNB028774-STD làm biến thể đầu tiên: Hồng · Combo 3 cái (70.000đ)
UPDATE product_variants pv
JOIN products p ON p.id = pv.product_id
SET pv.display_name = 'Hồng · Combo 3 cái',
    pv.color_name = 'Hồng',
    pv.color_hex = '#F7A8C4',
    pv.size_label = 'Combo 3 cái',
    pv.price = 70000,
    pv.is_active = 1,
    pv.sort_order = 2
WHERE p.slug = 'vnb-028774' AND pv.sku = 'BS100-VNB028774-STD';

-- Thêm 11 tổ hợp SKU còn lại (chỉ thêm nếu chưa tồn tại sku hoặc option_key)
INSERT IGNORE INTO product_variants
    (product_id, sku, option_key, display_name, color_name, color_hex, size_label, price, is_active, sort_order)
SELECT p.id, v.sku, v.option_key, v.display_name, v.color_name, v.color_hex, v.size_label, v.price, 1, v.sort_order
FROM products p
CROSS JOIN (
    SELECT 'K13-HONG-1' AS sku, 'color=hong|pack=le-1' AS option_key, 'Hồng · Lẻ 1 cái' AS display_name, 'Hồng' AS color_name, '#F7A8C4' AS color_hex, 'Lẻ 1 cái' AS size_label, 25000 AS price, 1 AS sort_order
    UNION ALL SELECT 'K13-XNGOC-1', 'color=xanh-ngoc|pack=le-1', 'Xanh ngọc · Lẻ 1 cái', 'Xanh ngọc', '#2DD4BF', 'Lẻ 1 cái', 25000, 3
    UNION ALL SELECT 'K13-XNGOC-3', 'color=xanh-ngoc|pack=combo-3', 'Xanh ngọc · Combo 3 cái', 'Xanh ngọc', '#2DD4BF', 'Combo 3 cái', 70000, 4
    UNION ALL SELECT 'K13-XDUONG-1', 'color=xanh-duong|pack=le-1', 'Xanh dương · Lẻ 1 cái', 'Xanh dương', '#60A5FA', 'Lẻ 1 cái', 25000, 5
    UNION ALL SELECT 'K13-XDUONG-3', 'color=xanh-duong|pack=combo-3', 'Xanh dương · Combo 3 cái', 'Xanh dương', '#60A5FA', 'Combo 3 cái', 70000, 6
    UNION ALL SELECT 'K13-TIM-1', 'color=tim|pack=le-1', 'Tím · Lẻ 1 cái', 'Tím', '#C084FC', 'Lẻ 1 cái', 25000, 7
    UNION ALL SELECT 'K13-TIM-3', 'color=tim|pack=combo-3', 'Tím · Combo 3 cái', 'Tím', '#C084FC', 'Combo 3 cái', 70000, 8
    UNION ALL SELECT 'K13-TRANG-1', 'color=trang|pack=le-1', 'Trắng · Lẻ 1 cái', 'Trắng', '#FFFFFF', 'Lẻ 1 cái', 25000, 9
    UNION ALL SELECT 'K13-TRANG-3', 'color=trang|pack=combo-3', 'Trắng · Combo 3 cái', 'Trắng', '#FFFFFF', 'Combo 3 cái', 70000, 10
    UNION ALL SELECT 'K13-DEN-1', 'color=den|pack=le-1', 'Đen · Lẻ 1 cái', 'Đen', '#1E293B', 'Lẻ 1 cái', 25000, 11
    UNION ALL SELECT 'K13-DEN-3', 'color=den|pack=combo-3', 'Đen · Combo 3 cái', 'Đen', '#1E293B', 'Combo 3 cái', 70000, 12
) v
WHERE p.slug = 'vnb-028774';

-- Khởi tạo tồn kho mặc định (5) cho các SKU mới của Kumpoo K13 chưa có bản ghi tồn kho trong kho đang hoạt động đầu tiên
INSERT IGNORE INTO stock_levels (warehouse_id, variant_id, on_hand, reserved, low_stock_threshold)
SELECT w.id, pv.id, 5, 0, 2
FROM product_variants pv
JOIN products p ON p.id = pv.product_id
JOIN (SELECT id FROM warehouses WHERE is_active = 1 ORDER BY id LIMIT 1) w
WHERE p.slug = 'vnb-028774'
  AND NOT EXISTS (SELECT 1 FROM stock_levels s WHERE s.variant_id = pv.id);

