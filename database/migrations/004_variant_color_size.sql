-- Nâng cấp cấu trúc hỗ trợ màu sắc (tên + mã HEX) và kích thước/quy cách cho biến thể SKU
-- và gắn ảnh sản phẩm theo màu sắc (tương thích MySQL 8.0 / 8.4 trên Aiven).
-- Không xóa bảng hoặc làm mất dữ liệu hiện có.

ALTER TABLE product_variants
    ADD COLUMN color_name VARCHAR(60) NULL DEFAULT NULL AFTER display_name,
    ADD COLUMN color_hex CHAR(7) CHARACTER SET ascii COLLATE ascii_bin NULL DEFAULT NULL AFTER color_name,
    ADD COLUMN size_label VARCHAR(80) NULL DEFAULT NULL AFTER color_hex,
    ADD INDEX ix_variants_color_size (product_id, color_name, size_label);

ALTER TABLE product_images
    ADD COLUMN color_name VARCHAR(60) NULL DEFAULT NULL AFTER variant_id,
    ADD INDEX ix_images_color (product_id, color_name, sort_order, id);

