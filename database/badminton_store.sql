-- Badminton Store · Schema ban đầu cho MySQL Server 8.0.16+
-- Chạy một lần trên schema trống. Không chứa tài khoản hoặc sản phẩm mẫu.
SET NAMES utf8mb4;
CREATE DATABASE IF NOT EXISTS badminton_store
    CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
USE badminton_store;

-- Tài khoản và phân quyền
CREATE TABLE users (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(254) NOT NULL,
    password_hash VARCHAR(255) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    display_name VARCHAR(120) NOT NULL,
    phone VARCHAR(25),
    status ENUM('active','disabled') NOT NULL DEFAULT 'active',
    email_verified_at DATETIME(6),
    created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
    CONSTRAINT uq_users_email UNIQUE (email)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;

CREATE TABLE roles (
    id SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(48) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    name VARCHAR(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;

CREATE TABLE permissions (
    id SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    name VARCHAR(120) NOT NULL
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;

CREATE TABLE user_roles (
    user_id BIGINT UNSIGNED NOT NULL,
    role_id SMALLINT UNSIGNED NOT NULL,
    PRIMARY KEY (user_id, role_id),
    INDEX ix_user_roles_role (role_id, user_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (role_id) REFERENCES roles(id)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;

CREATE TABLE role_permissions (
    role_id SMALLINT UNSIGNED NOT NULL,
    permission_id SMALLINT UNSIGNED NOT NULL,
    PRIMARY KEY (role_id, permission_id),
    INDEX ix_role_permissions_permission (permission_id, role_id),
    FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE,
    FOREIGN KEY (permission_id) REFERENCES permissions(id)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;

CREATE TABLE password_reset_tokens (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    token_hash BINARY(32) NOT NULL UNIQUE,
    created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    expires_at DATETIME(6) NOT NULL,
    used_at DATETIME(6),
    INDEX ix_password_reset_user (user_id, expires_at),
    INDEX ix_password_reset_expiry (expires_at),
    CONSTRAINT ck_password_reset_dates CHECK (expires_at > created_at AND
        (used_at IS NULL OR used_at BETWEEN created_at AND expires_at)),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;

CREATE TABLE user_addresses (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    label VARCHAR(64),
    recipient_name VARCHAR(120) NOT NULL,
    phone VARCHAR(25) NOT NULL,
    address_line VARCHAR(255) NOT NULL,
    ward VARCHAR(120),
    district VARCHAR(120),
    province VARCHAR(120) NOT NULL,
    province_code VARCHAR(32) CHARACTER SET ascii COLLATE ascii_bin,
    country_code CHAR(2) CHARACTER SET ascii COLLATE ascii_bin NOT NULL DEFAULT 'VN',
    is_default BOOLEAN NOT NULL DEFAULT FALSE,
    default_for_user BIGINT UNSIGNED GENERATED ALWAYS AS (IF(is_default = 1, user_id, NULL)) VIRTUAL,
    CONSTRAINT ck_address_default CHECK (is_default IN (0,1)),
    CONSTRAINT uq_address_default UNIQUE (default_for_user),
    INDEX ix_addresses_user (user_id, id),
    FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;

-- Danh mục, thương hiệu, sản phẩm và SKU
CREATE TABLE categories (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    parent_id BIGINT UNSIGNED,
    name VARCHAR(120) NOT NULL,
    slug VARCHAR(120) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    description TEXT,
    image_path VARCHAR(500),
    sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    INDEX ix_categories_tree (parent_id, is_active, sort_order),
    CONSTRAINT ck_category_active CHECK (is_active IN (0,1)),
    FOREIGN KEY (parent_id) REFERENCES categories(id)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;

CREATE TABLE brands (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL UNIQUE,
    slug VARCHAR(120) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    logo_path VARCHAR(500),
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    CONSTRAINT ck_brand_active CHECK (is_active IN (0,1))
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;

CREATE TABLE products (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id BIGINT UNSIGNED NOT NULL,
    brand_id BIGINT UNSIGNED NOT NULL,
    slug VARCHAR(180) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    name VARCHAR(220) NOT NULL,
    summary VARCHAR(500),
    description TEXT,
    status ENUM('draft','active','archived') NOT NULL DEFAULT 'draft',
    featured_at DATETIME(6),
    published_at DATETIME(6),
    created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
    INDEX ix_products_catalog (category_id, status, published_at, id),
    INDEX ix_products_brand (brand_id, status, published_at, id),
    INDEX ix_products_featured (status, featured_at, id),
    FULLTEXT INDEX ft_products_search (name, summary, description),
    FOREIGN KEY (category_id) REFERENCES categories(id),
    FOREIGN KEY (brand_id) REFERENCES brands(id)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;

CREATE TABLE product_variants (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id BIGINT UNSIGNED NOT NULL,
    sku VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    option_key VARCHAR(160) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    display_name VARCHAR(160) NOT NULL,
    price BIGINT UNSIGNED NOT NULL,
    compare_at_price BIGINT UNSIGNED,
    shipping_weight_g INT UNSIGNED,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    CONSTRAINT uq_variant_options UNIQUE (product_id, option_key),
    CONSTRAINT uq_variant_product_id UNIQUE (product_id, id),
    CONSTRAINT ck_variant_compare_price CHECK (compare_at_price IS NULL OR compare_at_price > price),
    CONSTRAINT ck_variant_weight CHECK (shipping_weight_g IS NULL OR shipping_weight_g > 0),
    CONSTRAINT ck_variant_active CHECK (is_active IN (0,1)),
    INDEX ix_variants_product_active (product_id, is_active, sort_order),
    INDEX ix_variants_price (is_active, price, product_id),
    FOREIGN KEY (product_id) REFERENCES products(id)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;

CREATE TABLE product_images (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id BIGINT UNSIGNED NOT NULL,
    variant_id BIGINT UNSIGNED,
    file_path VARCHAR(500) NOT NULL,
    alt_text VARCHAR(255),
    sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    INDEX ix_images_gallery (product_id, variant_id, sort_order, id),
    FOREIGN KEY (product_id) REFERENCES products(id),
    FOREIGN KEY (product_id, variant_id) REFERENCES product_variants(product_id, id)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;

-- Thuộc tính: định nghĩa, áp dụng theo danh mục, giá trị theo cấp sản phẩm hoặc SKU.
CREATE TABLE attributes (
    id SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    name VARCHAR(120) NOT NULL,
    value_type ENUM('choice','multi_choice','number','text') NOT NULL,
    scope ENUM('product','variant') NOT NULL,
    unit VARCHAR(24),
    CONSTRAINT uq_attribute_typed UNIQUE (id, value_type),
    CONSTRAINT uq_attribute_scope UNIQUE (id, value_type, scope),
    CONSTRAINT ck_attribute_unit CHECK (unit IS NULL OR value_type = 'number')
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;

CREATE TABLE category_attributes (
    category_id BIGINT UNSIGNED NOT NULL,
    attribute_id SMALLINT UNSIGNED NOT NULL,
    is_filterable BOOLEAN NOT NULL DEFAULT TRUE,
    is_required BOOLEAN NOT NULL DEFAULT FALSE,
    sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (category_id, attribute_id),
    CONSTRAINT ck_category_attribute_flags CHECK (is_filterable IN (0,1) AND is_required IN (0,1)),
    FOREIGN KEY (category_id) REFERENCES categories(id),
    FOREIGN KEY (attribute_id) REFERENCES attributes(id)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;

CREATE TABLE attribute_options (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    attribute_id SMALLINT UNSIGNED NOT NULL,
    value_type ENUM('choice','multi_choice','number','text') NOT NULL,
    code VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    label VARCHAR(130) NOT NULL,
    sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    CONSTRAINT uq_attribute_option_code UNIQUE (attribute_id, code),
    CONSTRAINT uq_attribute_option_typed UNIQUE (attribute_id, value_type, id),
    CONSTRAINT ck_option_type CHECK (value_type IN ('choice','multi_choice')),
    FOREIGN KEY (attribute_id, value_type) REFERENCES attributes(id, value_type)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;

CREATE TABLE product_attribute_options (
    product_id BIGINT UNSIGNED NOT NULL,
    attribute_id SMALLINT UNSIGNED NOT NULL,
    option_id INT UNSIGNED NOT NULL,
    value_type ENUM('choice','multi_choice','number','text') NOT NULL,
    scope ENUM('product','variant') NOT NULL DEFAULT 'product',
    single_choice_id SMALLINT UNSIGNED GENERATED ALWAYS AS (IF(value_type = 'choice', attribute_id, NULL)) VIRTUAL,
    PRIMARY KEY (product_id, attribute_id, option_id),
    CONSTRAINT uq_product_single_choice UNIQUE (product_id, single_choice_id),
    INDEX ix_product_option_filter (attribute_id, option_id, product_id),
    CONSTRAINT ck_product_option_scope CHECK (scope = 'product'),
    FOREIGN KEY (product_id) REFERENCES products(id),
    FOREIGN KEY (attribute_id, value_type, scope) REFERENCES attributes(id, value_type, scope),
    FOREIGN KEY (attribute_id, value_type, option_id) REFERENCES attribute_options(attribute_id, value_type, id)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;

CREATE TABLE variant_attribute_options (
    variant_id BIGINT UNSIGNED NOT NULL,
    attribute_id SMALLINT UNSIGNED NOT NULL,
    option_id INT UNSIGNED NOT NULL,
    value_type ENUM('choice','multi_choice','number','text') NOT NULL,
    scope ENUM('product','variant') NOT NULL DEFAULT 'variant',
    single_choice_id SMALLINT UNSIGNED GENERATED ALWAYS AS (IF(value_type = 'choice', attribute_id, NULL)) VIRTUAL,
    PRIMARY KEY (variant_id, attribute_id, option_id),
    CONSTRAINT uq_variant_single_choice UNIQUE (variant_id, single_choice_id),
    INDEX ix_variant_option_filter (attribute_id, option_id, variant_id),
    CONSTRAINT ck_variant_option_scope CHECK (scope = 'variant'),
    FOREIGN KEY (variant_id) REFERENCES product_variants(id),
    FOREIGN KEY (attribute_id, value_type, scope) REFERENCES attributes(id, value_type, scope),
    FOREIGN KEY (attribute_id, value_type, option_id) REFERENCES attribute_options(attribute_id, value_type, id)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;

CREATE TABLE product_attribute_values (
    product_id BIGINT UNSIGNED NOT NULL,
    attribute_id SMALLINT UNSIGNED NOT NULL,
    value_type ENUM('choice','multi_choice','number','text') NOT NULL,
    scope ENUM('product','variant') NOT NULL DEFAULT 'product',
    number_value DECIMAL(12,3),
    text_value VARCHAR(500),
    PRIMARY KEY (product_id, attribute_id),
    INDEX ix_product_value_filter (attribute_id, number_value, product_id),
    CONSTRAINT ck_product_attr_value CHECK (scope = 'product' AND (
        (value_type = 'number' AND number_value IS NOT NULL AND text_value IS NULL) OR
        (value_type = 'text' AND number_value IS NULL AND text_value IS NOT NULL))),
    FOREIGN KEY (product_id) REFERENCES products(id),
    FOREIGN KEY (attribute_id, value_type, scope) REFERENCES attributes(id, value_type, scope)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;

CREATE TABLE variant_attribute_values (
    variant_id BIGINT UNSIGNED NOT NULL,
    attribute_id SMALLINT UNSIGNED NOT NULL,
    value_type ENUM('choice','multi_choice','number','text') NOT NULL,
    scope ENUM('product','variant') NOT NULL DEFAULT 'variant',
    number_value DECIMAL(12,3),
    text_value VARCHAR(500),
    PRIMARY KEY (variant_id, attribute_id),
    INDEX ix_variant_value_filter (attribute_id, number_value, variant_id),
    CONSTRAINT ck_variant_attr_value CHECK (scope = 'variant' AND (
        (value_type = 'number' AND number_value IS NOT NULL AND text_value IS NULL) OR
        (value_type = 'text' AND number_value IS NULL AND text_value IS NOT NULL))),
    FOREIGN KEY (variant_id) REFERENCES product_variants(id),
    FOREIGN KEY (attribute_id, value_type, scope) REFERENCES attributes(id, value_type, scope)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;

-- Giỏ khách hàng hoặc giỏ khách vãng lai.
CREATE TABLE carts (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED,
    guest_token_hash BINARY(32),
    status ENUM('active','converted','expired') NOT NULL DEFAULT 'active',
    active_user_id BIGINT UNSIGNED GENERATED ALWAYS AS (IF(status = 'active', user_id, NULL)) VIRTUAL,
    active_guest_hash BINARY(32) GENERATED ALWAYS AS (IF(status = 'active', guest_token_hash, NULL)) VIRTUAL,
    created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
    CONSTRAINT ck_cart_owner CHECK ((user_id IS NULL) <> (guest_token_hash IS NULL)),
    CONSTRAINT uq_active_user_cart UNIQUE (active_user_id),
    CONSTRAINT uq_active_guest_cart UNIQUE (active_guest_hash),
    INDEX ix_carts_user (user_id, status, updated_at),
    INDEX ix_carts_cleanup (status, updated_at),
    FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;

CREATE TABLE cart_items (
    cart_id BIGINT UNSIGNED NOT NULL,
    variant_id BIGINT UNSIGNED NOT NULL,
    quantity SMALLINT UNSIGNED NOT NULL,
    added_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    PRIMARY KEY (cart_id, variant_id),
    CONSTRAINT ck_cart_quantity CHECK (quantity BETWEEN 1 AND 9999),
    FOREIGN KEY (cart_id) REFERENCES carts(id) ON DELETE CASCADE,
    FOREIGN KEY (variant_id) REFERENCES product_variants(id)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;

-- Khu vực, phương thức và biểu phí giao hàng.
CREATE TABLE shipping_zones (
    id SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    name VARCHAR(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;

CREATE TABLE shipping_zone_areas (
    country_code CHAR(2) CHARACTER SET ascii COLLATE ascii_bin NOT NULL DEFAULT 'VN',
    province_code VARCHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    zone_id SMALLINT UNSIGNED NOT NULL,
    PRIMARY KEY (country_code, province_code),
    FOREIGN KEY (zone_id) REFERENCES shipping_zones(id)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;

CREATE TABLE shipping_methods (
    id SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(40) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    name VARCHAR(120) NOT NULL,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    CONSTRAINT ck_shipping_method_active CHECK (is_active IN (0,1))
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;

CREATE TABLE shipping_rates (
    zone_id SMALLINT UNSIGNED NOT NULL,
    method_id SMALLINT UNSIGNED NOT NULL,
    fee BIGINT UNSIGNED NOT NULL,
    free_from_subtotal BIGINT UNSIGNED,
    estimated_min_days SMALLINT UNSIGNED NOT NULL,
    estimated_max_days SMALLINT UNSIGNED NOT NULL,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    PRIMARY KEY (zone_id, method_id),
    CONSTRAINT ck_shipping_days CHECK (estimated_max_days >= estimated_min_days),
    CONSTRAINT ck_shipping_rate_active CHECK (is_active IN (0,1)),
    FOREIGN KEY (zone_id) REFERENCES shipping_zones(id),
    FOREIGN KEY (method_id) REFERENCES shipping_methods(id)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;

CREATE TABLE orders (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_number VARCHAR(40) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    checkout_key BINARY(32) NOT NULL UNIQUE,
    cart_id BIGINT UNSIGNED UNIQUE,
    user_id BIGINT UNSIGNED,
    guest_access_hash BINARY(32) UNIQUE,
    contact_email VARCHAR(254),
    shipping_method_id SMALLINT UNSIGNED NOT NULL,
    shipping_method_name VARCHAR(120) NOT NULL,
    status ENUM('pending','confirmed','processing','shipped','completed','cancelled') NOT NULL DEFAULT 'pending',
    subtotal BIGINT UNSIGNED NOT NULL,
    shipping_fee BIGINT UNSIGNED NOT NULL DEFAULT 0,
    discount_total BIGINT UNSIGNED NOT NULL DEFAULT 0,
    grand_total BIGINT UNSIGNED NOT NULL,
    customer_note VARCHAR(500),
    created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
    CONSTRAINT ck_order_guest_access CHECK ((user_id IS NULL) = (guest_access_hash IS NOT NULL)),
    CONSTRAINT ck_order_total CHECK (discount_total <= subtotal + shipping_fee AND
        grand_total + discount_total = subtotal + shipping_fee),
    INDEX ix_orders_user_recent (user_id, created_at, id),
    INDEX ix_orders_status_recent (status, created_at, id),
    FOREIGN KEY (cart_id) REFERENCES carts(id),
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (shipping_method_id) REFERENCES shipping_methods(id)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;

CREATE TABLE order_shipping_addresses (
    order_id BIGINT UNSIGNED PRIMARY KEY,
    recipient_name VARCHAR(120) NOT NULL,
    phone VARCHAR(25) NOT NULL,
    address_line VARCHAR(255) NOT NULL,
    ward VARCHAR(120),
    district VARCHAR(120),
    province VARCHAR(120) NOT NULL,
    province_code VARCHAR(32) CHARACTER SET ascii COLLATE ascii_bin,
    country_code CHAR(2) CHARACTER SET ascii COLLATE ascii_bin NOT NULL DEFAULT 'VN',
    FOREIGN KEY (order_id) REFERENCES orders(id)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;

CREATE TABLE order_items (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id BIGINT UNSIGNED NOT NULL,
    variant_id BIGINT UNSIGNED NOT NULL,
    sku_snapshot VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    product_name VARCHAR(220) NOT NULL,
    variant_name VARCHAR(160) NOT NULL,
    unit_price BIGINT UNSIGNED NOT NULL,
    quantity SMALLINT UNSIGNED NOT NULL,
    line_subtotal BIGINT UNSIGNED GENERATED ALWAYS AS (unit_price * quantity) STORED,
    CONSTRAINT ck_order_item_quantity CHECK (quantity BETWEEN 1 AND 9999),
    CONSTRAINT uq_order_variant UNIQUE (order_id, variant_id),
    CONSTRAINT uq_order_item_order UNIQUE (order_id, id),
    CONSTRAINT uq_order_item_variant UNIQUE (id, variant_id),
    FOREIGN KEY (order_id) REFERENCES orders(id),
    FOREIGN KEY (variant_id) REFERENCES product_variants(id)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;

CREATE TABLE order_status_history (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id BIGINT UNSIGNED NOT NULL,
    actor_user_id BIGINT UNSIGNED,
    from_status ENUM('pending','confirmed','processing','shipped','completed','cancelled'),
    to_status ENUM('pending','confirmed','processing','shipped','completed','cancelled') NOT NULL,
    note VARCHAR(500),
    created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    CONSTRAINT ck_order_status_change CHECK (from_status IS NULL OR from_status <> to_status),
    INDEX ix_order_status_history (order_id, created_at, id),
    FOREIGN KEY (order_id) REFERENCES orders(id),
    FOREIGN KEY (actor_user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;

-- Thanh toán hỗ trợ nhiều lần thử và hoàn tiền từng phần.
CREATE TABLE payment_methods (
    id SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(40) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    name VARCHAR(120) NOT NULL,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    CONSTRAINT ck_payment_method_active CHECK (is_active IN (0,1))
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;

CREATE TABLE payments (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id BIGINT UNSIGNED NOT NULL,
    method_id SMALLINT UNSIGNED NOT NULL,
    method_name VARCHAR(120) NOT NULL,
    idempotency_key BINARY(32) NOT NULL UNIQUE,
    provider_reference VARCHAR(128) CHARACTER SET ascii COLLATE ascii_bin,
    status ENUM('pending','succeeded','failed','cancelled') NOT NULL DEFAULT 'pending',
    amount BIGINT UNSIGNED NOT NULL,
    succeeded_at DATETIME(6),
    created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
    CONSTRAINT uq_payment_reference UNIQUE (method_id, provider_reference),
    CONSTRAINT ck_payment_amount CHECK (amount > 0),
    CONSTRAINT ck_payment_succeeded CHECK ((status = 'succeeded') = (succeeded_at IS NOT NULL)),
    INDEX ix_payments_order_status (order_id, status, id),
    FOREIGN KEY (order_id) REFERENCES orders(id),
    FOREIGN KEY (method_id) REFERENCES payment_methods(id)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;

CREATE TABLE payment_refunds (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    payment_id BIGINT UNSIGNED NOT NULL,
    idempotency_key BINARY(32) NOT NULL UNIQUE,
    provider_reference VARCHAR(128) CHARACTER SET ascii COLLATE ascii_bin,
    amount BIGINT UNSIGNED NOT NULL,
    status ENUM('pending','succeeded','failed') NOT NULL DEFAULT 'pending',
    reason VARCHAR(255),
    created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    processed_at DATETIME(6),
    CONSTRAINT ck_refund_amount CHECK (amount > 0),
    CONSTRAINT ck_refund_processed CHECK ((status <> 'pending') = (processed_at IS NOT NULL)),
    CONSTRAINT uq_refund_reference UNIQUE (payment_id, provider_reference),
    INDEX ix_refunds_payment_status (payment_id, status),
    FOREIGN KEY (payment_id) REFERENCES payments(id)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;

-- Kho, phân bổ tồn và lịch sử biến động.
CREATE TABLE warehouses (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(40) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    name VARCHAR(120) NOT NULL,
    address_text VARCHAR(500),
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    CONSTRAINT ck_warehouse_active CHECK (is_active IN (0,1))
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;

CREATE TABLE stock_levels (
    warehouse_id BIGINT UNSIGNED NOT NULL,
    variant_id BIGINT UNSIGNED NOT NULL,
    on_hand INT UNSIGNED NOT NULL DEFAULT 0,
    reserved INT UNSIGNED NOT NULL DEFAULT 0,
    reorder_level INT UNSIGNED NOT NULL DEFAULT 0,
    updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
    PRIMARY KEY (warehouse_id, variant_id),
    INDEX ix_stock_variant (variant_id, warehouse_id),
    CONSTRAINT ck_stock_reserved CHECK (reserved <= on_hand),
    FOREIGN KEY (warehouse_id) REFERENCES warehouses(id),
    FOREIGN KEY (variant_id) REFERENCES product_variants(id)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;

CREATE TABLE stock_reservations (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_item_id BIGINT UNSIGNED NOT NULL,
    warehouse_id BIGINT UNSIGNED NOT NULL,
    variant_id BIGINT UNSIGNED NOT NULL,
    quantity SMALLINT UNSIGNED NOT NULL,
    status ENUM('active','released','fulfilled','expired') NOT NULL DEFAULT 'active',
    expires_at DATETIME(6),
    created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    CONSTRAINT uq_stock_reservation UNIQUE (order_item_id, warehouse_id),
    CONSTRAINT ck_reservation_quantity CHECK (quantity BETWEEN 1 AND 9999),
    CONSTRAINT ck_reservation_expiry CHECK (expires_at IS NULL OR expires_at > created_at),
    INDEX ix_reservation_expiry (status, expires_at),
    FOREIGN KEY (warehouse_id, variant_id) REFERENCES stock_levels(warehouse_id, variant_id),
    FOREIGN KEY (order_item_id, variant_id) REFERENCES order_items(id, variant_id)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;

CREATE TABLE stock_movements (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    warehouse_id BIGINT UNSIGNED NOT NULL,
    variant_id BIGINT UNSIGNED NOT NULL,
    order_item_id BIGINT UNSIGNED,
    actor_user_id BIGINT UNSIGNED,
    idempotency_key BINARY(32) NOT NULL UNIQUE,
    event_type ENUM('receipt','adjustment','reserve','release','ship','return','transfer_in','transfer_out') NOT NULL,
    delta_on_hand BIGINT NOT NULL DEFAULT 0,
    delta_reserved BIGINT NOT NULL DEFAULT 0,
    note VARCHAR(500),
    created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    CONSTRAINT ck_stock_change CHECK (delta_on_hand <> 0 OR delta_reserved <> 0),
    INDEX ix_stock_movements_history (warehouse_id, variant_id, created_at, id),
    INDEX ix_stock_movements_order (order_item_id, variant_id),
    FOREIGN KEY (warehouse_id, variant_id) REFERENCES stock_levels(warehouse_id, variant_id),
    FOREIGN KEY (order_item_id, variant_id) REFERENCES order_items(id, variant_id),
    FOREIGN KEY (actor_user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;

-- Một đơn có thể tách thành nhiều kiện.
CREATE TABLE shipments (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id BIGINT UNSIGNED NOT NULL,
    warehouse_id BIGINT UNSIGNED NOT NULL,
    carrier_code VARCHAR(40) CHARACTER SET ascii COLLATE ascii_bin,
    tracking_number VARCHAR(100) CHARACTER SET ascii COLLATE ascii_bin,
    status ENUM('preparing','in_transit','delivered','failed','returned','cancelled') NOT NULL DEFAULT 'preparing',
    shipped_at DATETIME(6),
    delivered_at DATETIME(6),
    created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    CONSTRAINT uq_shipment_order UNIQUE (order_id, id),
    CONSTRAINT uq_shipment_tracking UNIQUE (carrier_code, tracking_number),
    CONSTRAINT ck_shipment_tracking CHECK (tracking_number IS NULL OR carrier_code IS NOT NULL),
    CONSTRAINT ck_shipment_dates CHECK (delivered_at IS NULL OR
        (shipped_at IS NOT NULL AND delivered_at >= shipped_at)),
    INDEX ix_shipments_warehouse_status (warehouse_id, status, id),
    FOREIGN KEY (order_id) REFERENCES orders(id),
    FOREIGN KEY (warehouse_id) REFERENCES warehouses(id)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;

CREATE TABLE shipment_items (
    order_id BIGINT UNSIGNED NOT NULL,
    shipment_id BIGINT UNSIGNED NOT NULL,
    order_item_id BIGINT UNSIGNED NOT NULL,
    quantity SMALLINT UNSIGNED NOT NULL,
    PRIMARY KEY (shipment_id, order_item_id),
    CONSTRAINT ck_shipment_item_quantity CHECK (quantity BETWEEN 1 AND 9999),
    FOREIGN KEY (order_id, shipment_id) REFERENCES shipments(order_id, id),
    FOREIGN KEY (order_id, order_item_id) REFERENCES order_items(order_id, id)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;

CREATE TABLE shipment_events (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    shipment_id BIGINT UNSIGNED NOT NULL,
    status ENUM('preparing','in_transit','delivered','failed','returned','cancelled') NOT NULL,
    event_key BINARY(32) NOT NULL UNIQUE,
    note VARCHAR(400),
    occurred_at DATETIME(6) NOT NULL,
    INDEX ix_shipment_events_timeline (shipment_id, occurred_at, id),
    FOREIGN KEY (shipment_id) REFERENCES shipments(id)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;

-- Đánh giá và khuyến mãi.
CREATE TABLE reviews (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    verified_order_item_id BIGINT UNSIGNED,
    rating TINYINT UNSIGNED NOT NULL,
    title VARCHAR(140),
    body TEXT,
    status ENUM('pending','published','rejected') NOT NULL DEFAULT 'pending',
    moderated_by BIGINT UNSIGNED,
    moderated_at DATETIME(6),
    created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
    CONSTRAINT uq_review_per_product UNIQUE (product_id, user_id),
    CONSTRAINT ck_review_rating CHECK (rating BETWEEN 1 AND 5),
    CONSTRAINT ck_review_moderator CHECK ((moderated_by IS NULL) = (moderated_at IS NULL)),
    INDEX ix_reviews_public (product_id, status, created_at, id),
    INDEX ix_reviews_moderation (status, created_at, id),
    FOREIGN KEY (product_id) REFERENCES products(id),
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (verified_order_item_id) REFERENCES order_items(id),
    FOREIGN KEY (moderated_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;

CREATE TABLE promotions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(160) NOT NULL,
    description VARCHAR(500),
    activation ENUM('automatic','coupon') NOT NULL,
    applies_to ENUM('all','targeted') NOT NULL DEFAULT 'all',
    discount_target ENUM('items','shipping') NOT NULL DEFAULT 'items',
    discount_type ENUM('percent','fixed') NOT NULL,
    percent_off DECIMAL(5,2),
    amount_off BIGINT UNSIGNED,
    max_discount BIGINT UNSIGNED,
    min_order_subtotal BIGINT UNSIGNED NOT NULL DEFAULT 0,
    max_uses INT UNSIGNED,
    max_uses_per_user INT UNSIGNED,
    priority SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    is_stackable BOOLEAN NOT NULL DEFAULT FALSE,
    is_active BOOLEAN NOT NULL DEFAULT FALSE,
    starts_at DATETIME(6) NOT NULL,
    ends_at DATETIME(6),
    CONSTRAINT ck_promotion_value CHECK (
        (discount_type = 'percent' AND percent_off IS NOT NULL AND
            percent_off > 0 AND percent_off <= 100 AND amount_off IS NULL) OR
        (discount_type = 'fixed' AND percent_off IS NULL AND amount_off IS NOT NULL AND amount_off > 0)),
    CONSTRAINT ck_promotion_limit CHECK ((max_discount IS NULL OR max_discount > 0) AND
        (max_uses IS NULL OR max_uses > 0) AND (max_uses_per_user IS NULL OR max_uses_per_user > 0)),
    CONSTRAINT ck_promotion_flags CHECK (is_stackable IN (0,1) AND is_active IN (0,1)),
    CONSTRAINT ck_promotion_dates CHECK (ends_at IS NULL OR ends_at > starts_at),
    INDEX ix_promotions_active (is_active, starts_at, ends_at, priority)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;

CREATE TABLE promotion_products (
    promotion_id BIGINT UNSIGNED NOT NULL,
    product_id BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (promotion_id, product_id),
    FOREIGN KEY (promotion_id) REFERENCES promotions(id),
    FOREIGN KEY (product_id) REFERENCES products(id)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;

CREATE TABLE promotion_categories (
    promotion_id BIGINT UNSIGNED NOT NULL,
    category_id BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (promotion_id, category_id),
    FOREIGN KEY (promotion_id) REFERENCES promotions(id),
    FOREIGN KEY (category_id) REFERENCES categories(id)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;

CREATE TABLE coupons (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    promotion_id BIGINT UNSIGNED NOT NULL,
    code VARCHAR(48) CHARACTER SET ascii COLLATE ascii_general_ci NOT NULL UNIQUE,
    max_uses INT UNSIGNED,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    CONSTRAINT uq_coupon_promotion UNIQUE (promotion_id, id),
    CONSTRAINT ck_coupon_rules CHECK (is_active IN (0,1) AND (max_uses IS NULL OR max_uses > 0)),
    FOREIGN KEY (promotion_id) REFERENCES promotions(id)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;

CREATE TABLE order_discounts (
    order_id BIGINT UNSIGNED NOT NULL,
    promotion_id BIGINT UNSIGNED NOT NULL,
    coupon_id BIGINT UNSIGNED,
    promotion_name VARCHAR(160) NOT NULL,
    coupon_code VARCHAR(48) CHARACTER SET ascii COLLATE ascii_general_ci,
    discount_target ENUM('items','shipping') NOT NULL,
    amount BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (order_id, promotion_id),
    CONSTRAINT ck_order_discount CHECK (amount > 0 AND ((coupon_id IS NULL) = (coupon_code IS NULL))),
    INDEX ix_redemption_by_promotion (promotion_id, order_id),
    INDEX ix_redemption_by_coupon (coupon_id, order_id),
    FOREIGN KEY (order_id) REFERENCES orders(id),
    FOREIGN KEY (promotion_id) REFERENCES promotions(id),
    FOREIGN KEY (promotion_id, coupon_id) REFERENCES coupons(promotion_id, id)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;

-- Nội dung storefront và nhật ký quản trị.
CREATE TABLE banners (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    placement ENUM('home_hero','home_side') NOT NULL,
    title VARCHAR(160) NOT NULL,
    image_desktop_path VARCHAR(500) NOT NULL,
    image_mobile_path VARCHAR(500),
    alt_text VARCHAR(255) NOT NULL,
    link_url VARCHAR(500),
    sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    is_active BOOLEAN NOT NULL DEFAULT FALSE,
    starts_at DATETIME(6),
    ends_at DATETIME(6),
    CONSTRAINT ck_banner_active CHECK (is_active IN (0,1)),
    CONSTRAINT ck_banner_dates CHECK (starts_at IS NULL OR ends_at IS NULL OR ends_at > starts_at),
    INDEX ix_banners_placement (placement, is_active, sort_order)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;

CREATE TABLE content_pages (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    slug VARCHAR(160) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    kind ENUM('page','guide','policy') NOT NULL DEFAULT 'page',
    title VARCHAR(200) NOT NULL,
    summary VARCHAR(500),
    body MEDIUMTEXT NOT NULL,
    cover_path VARCHAR(500),
    status ENUM('draft','published','archived') NOT NULL DEFAULT 'draft',
    published_at DATETIME(6),
    updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
    INDEX ix_content_listing (kind, status, published_at, id)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;

CREATE TABLE contact_messages (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED,
    sender_name VARCHAR(120) NOT NULL,
    email VARCHAR(254) NOT NULL,
    message TEXT NOT NULL,
    status ENUM('new','in_progress','closed') NOT NULL DEFAULT 'new',
    assigned_to BIGINT UNSIGNED,
    created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
    INDEX ix_contacts_status (status, created_at, id),
    INDEX ix_contacts_assignee (assigned_to, status, created_at),
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (assigned_to) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;

CREATE TABLE admin_audit_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    actor_user_id BIGINT UNSIGNED,
    action_code VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    subject_type VARCHAR(48) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    subject_key VARCHAR(100) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    details JSON,
    created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    INDEX ix_audit_subject (subject_type, subject_key, created_at, id),
    INDEX ix_audit_actor (actor_user_id, created_at, id),
    FOREIGN KEY (actor_user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;

-- Dữ liệu cấu hình, không có tài khoản quản trị mặc định.
START TRANSACTION;

INSERT INTO roles (code, name) VALUES
    ('customer','Khách hàng'), ('administrator','Quản trị viên'),
    ('catalog_manager','Quản lý danh mục'), ('order_staff','Nhân viên đơn hàng'),
    ('inventory_staff','Nhân viên kho'), ('support_staff','Nhân viên hỗ trợ'),
    ('finance_staff','Nhân viên tài chính');

INSERT INTO permissions (code, name) VALUES
    ('account.self','Quản lý tài khoản cá nhân'), ('orders.self','Xem đơn của mình'),
    ('reviews.create','Gửi đánh giá'), ('admin.access','Truy cập khu vực quản trị'),
    ('catalog.manage','Quản lý catalog'), ('inventory.manage','Quản lý tồn kho'),
    ('orders.manage','Quản lý đơn hàng'), ('shipments.manage','Quản lý vận chuyển'),
    ('payments.manage','Quản lý thanh toán và hoàn tiền'), ('promotions.manage','Quản lý khuyến mãi'),
    ('reviews.moderate','Kiểm duyệt đánh giá'), ('content.manage','Quản lý nội dung'),
    ('support.manage','Quản lý yêu cầu hỗ trợ'), ('customers.read','Xem thông tin khách hàng'),
    ('users.roles.manage','Quản lý phân quyền'), ('audit.read','Xem nhật ký quản trị');

INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p
WHERE r.code = 'administrator'
   OR (r.code = 'customer' AND p.code IN ('account.self','orders.self','reviews.create'))
   OR (r.code = 'catalog_manager' AND p.code IN ('admin.access','catalog.manage','promotions.manage','content.manage'))
   OR (r.code = 'order_staff' AND p.code IN ('admin.access','orders.manage','shipments.manage','customers.read'))
   OR (r.code = 'inventory_staff' AND p.code IN ('admin.access','inventory.manage'))
   OR (r.code = 'support_staff' AND p.code IN ('admin.access','support.manage','reviews.moderate','customers.read'))
   OR (r.code = 'finance_staff' AND p.code IN ('admin.access','payments.manage'));

INSERT INTO categories (name, slug, sort_order) VALUES
    ('Vợt cầu lông','vot',10), ('Giày cầu lông','giay',20), ('Trang phục','ao',30),
    ('Túi & balo','tui',40), ('Phụ kiện','phu-kien',50);

INSERT INTO attributes (code, name, value_type, scope, unit) VALUES
    ('racket_weight_class','Phân hạng trọng lượng','choice','variant',NULL),
    ('racket_weight_g','Trọng lượng vợt','number','variant','g'),
    ('balance_type','Phân loại điểm cân bằng','choice','variant',NULL),
    ('balance_mm','Điểm cân bằng','number','variant','mm'),
    ('shaft_flex','Độ cứng thân vợt','choice','product',NULL),
    ('racket_length','Chiều dài vợt','number','product','mm'),
    ('max_tension','Mức căng tối đa','number','variant','lb'),
    ('technology','Công nghệ','multi_choice','product',NULL),
    ('playing_style','Phong cách chơi','multi_choice','product',NULL),
    ('player_level','Trình độ người chơi','multi_choice','product',NULL),
    ('grip_size','Cỡ cán','choice','variant',NULL),
    ('shoe_size_eu','Cỡ giày EU','choice','variant',NULL),
    ('apparel_size','Cỡ trang phục','choice','variant',NULL),
    ('material','Chất liệu','text','product',NULL),
    ('pack_quantity','Số lượng mỗi gói','number','variant','chiếc');

INSERT INTO category_attributes (category_id, attribute_id, is_filterable, is_required, sort_order)
SELECT c.id, a.id, (a.value_type <> 'text'), FALSE,
    FIELD(a.code, 'racket_weight_class','racket_weight_g','balance_type','balance_mm',
        'shaft_flex','racket_length','max_tension','technology','playing_style','player_level',
        'grip_size','shoe_size_eu','apparel_size','material','pack_quantity')
FROM categories c CROSS JOIN attributes a
WHERE (c.slug = 'vot' AND a.code IN ('racket_weight_class','racket_weight_g','balance_type','balance_mm',
       'shaft_flex','racket_length','max_tension','technology','playing_style','player_level','grip_size'))
   OR (c.slug = 'giay' AND a.code IN ('shoe_size_eu','material'))
   OR (c.slug = 'ao' AND a.code IN ('apparel_size','material'))
   OR (c.slug = 'tui' AND a.code = 'material')
   OR (c.slug = 'phu-kien' AND a.code IN ('material','pack_quantity'));

INSERT INTO attribute_options (attribute_id, value_type, code, label, sort_order)
SELECT a.id, a.value_type, o.option_code, o.label, o.position
FROM attributes a JOIN (
    SELECT 'racket_weight_class' AS attribute_code, '2u' AS option_code, '2U' AS label, 10 AS position
    UNION ALL SELECT 'racket_weight_class','3u','3U',20
    UNION ALL SELECT 'racket_weight_class','4u','4U',30
    UNION ALL SELECT 'racket_weight_class','5u','5U',40
    UNION ALL SELECT 'racket_weight_class','6u','6U',50
    UNION ALL SELECT 'balance_type','head_light','Nhẹ đầu',10
    UNION ALL SELECT 'balance_type','even','Cân bằng',20
    UNION ALL SELECT 'balance_type','head_heavy','Nặng đầu',30
    UNION ALL SELECT 'shaft_flex','flexible','Dẻo',10
    UNION ALL SELECT 'shaft_flex','medium','Trung bình',20
    UNION ALL SELECT 'shaft_flex','stiff','Cứng',30
    UNION ALL SELECT 'playing_style','attack','Tấn công',10
    UNION ALL SELECT 'playing_style','all_round','Toàn diện',20
    UNION ALL SELECT 'playing_style','defense','Phòng thủ',30
    UNION ALL SELECT 'player_level','beginner','Mới chơi',10
    UNION ALL SELECT 'player_level','intermediate','Trung cấp',20
    UNION ALL SELECT 'player_level','advanced','Nâng cao',30
    UNION ALL SELECT 'grip_size','g4','G4',10
    UNION ALL SELECT 'grip_size','g5','G5',20
    UNION ALL SELECT 'grip_size','g6','G6',30
    UNION ALL SELECT 'shoe_size_eu','39','39',10
    UNION ALL SELECT 'shoe_size_eu','40','40',20
    UNION ALL SELECT 'shoe_size_eu','41','41',30
    UNION ALL SELECT 'shoe_size_eu','42','42',40
    UNION ALL SELECT 'apparel_size','s','S',10
    UNION ALL SELECT 'apparel_size','m','M',20
    UNION ALL SELECT 'apparel_size','l','L',30
    UNION ALL SELECT 'apparel_size','xl','XL',40
) o ON o.attribute_code = a.code;

INSERT INTO payment_methods (code, name, is_active) VALUES
    ('cod','Thanh toán khi nhận hàng',TRUE),
    ('bank_transfer','Chuyển khoản ngân hàng (QR VietQR)',TRUE);

INSERT INTO shipping_methods (code, name) VALUES ('standard','Giao tiêu chuẩn');

COMMIT;
