-- Tạo bảng lưu thuộc tính riêng tự nhập cho từng sản phẩm (tương thích MySQL 8.0 / 8.4 trên Aiven).
-- Không xóa bảng hoặc làm mất dữ liệu hiện có.

CREATE TABLE IF NOT EXISTS product_custom_attributes (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(120) NOT NULL,
    value_text VARCHAR(500) NOT NULL,
    sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
    UNIQUE KEY uq_product_custom_attr_name (product_id, name),
    INDEX ix_product_custom_attr_order (product_id, sort_order, id),
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;

