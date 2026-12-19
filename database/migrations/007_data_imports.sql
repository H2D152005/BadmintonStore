-- Tạo bảng lưu lịch sử nhập dữ liệu DataHub (tương thích MySQL 8.0 / 8.4 trên Aiven).
-- Không xóa bảng hoặc làm mất dữ liệu hiện có.

CREATE TABLE IF NOT EXISTS data_imports (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ref VARCHAR(48) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    actor BIGINT UNSIGNED NOT NULL,
    sheets VARCHAR(255) NOT NULL,
    row_count INT UNSIGNED NOT NULL,
    created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    INDEX ix_data_imports_actor (actor, id),
    FOREIGN KEY (actor) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;

