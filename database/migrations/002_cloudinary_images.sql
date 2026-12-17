-- Bổ sung cột lưu thông tin Cloudinary cho bảng product_images (tương thích MySQL 8.4 / Aiven).
-- Không xóa bảng hoặc dữ liệu hiện có.

ALTER TABLE product_images
    ADD COLUMN cloudinary_public_id VARCHAR(255) NULL DEFAULT NULL AFTER file_path,
    ADD COLUMN storage_provider ENUM('local', 'cloudinary', 'external') NOT NULL DEFAULT 'local' AFTER cloudinary_public_id,
    ADD INDEX ix_product_images_public_id (cloudinary_public_id);

UPDATE product_images
SET storage_provider = 'external'
WHERE file_path LIKE 'https://%' AND storage_provider = 'local';

