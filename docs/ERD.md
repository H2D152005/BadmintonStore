# Phase 3 · ERD Badminton Store

Năm sơ đồ Mermaid dưới đây có thể sửa trực tiếp trong Markdown. Mỗi sơ đồ hiện khóa chính, cột FK và một số trường nghiệp vụ. Các bảng ngoài nhóm chỉ hiện tên để giữ sơ đồ gọn. Tệp SQL là bản đầy đủ của kiểu, chỉ mục và ràng buộc.

- `||` là đúng một, `o|` hoặc `|o` là không hoặc một, `o{` là không hoặc nhiều.
- Đường liền biểu thị FK tham gia PK của bảng con. Đường nét đứt biểu thị FK ngoài PK.
- Với quan hệ nhiều–nhiều, xem hai cạnh qua bảng nối. Các trường có nhiều đích FK cùng lúc được ghi rõ trong bảng khóa ghép bên dưới.
- Trong SQL, PK có thể ghép nhiều cột. Một số FK trỏ vào khóa duy nhất ghép thay vì chỉ trỏ vào PK.


## Tài khoản, quyền và hỗ trợ

```mermaid
erDiagram
    users {
        bigint id PK
        enum status
        datetime updated_at
    }
    roles {
        smallint id PK
        varchar code UK
        varchar name
    }
    permissions {
        smallint id PK
        varchar code UK
        varchar name
    }
    user_roles {
        bigint user_id PK,FK
        smallint role_id PK,FK
    }
    role_permissions {
        smallint role_id PK,FK
        smallint permission_id PK,FK
    }
    password_reset_tokens {
        bigint id PK
        bigint user_id FK
        binary token_hash UK
    }
    user_addresses {
        bigint id PK
        bigint user_id FK
    }
    contact_messages {
        bigint id PK
        bigint user_id FK
        enum status
        bigint assigned_to FK
        datetime updated_at
    }
    admin_audit_logs {
        bigint id PK
        bigint actor_user_id FK
    }
    users ||--o{ user_roles : "user_id"
    roles ||--o{ user_roles : "role_id"
    roles ||--o{ role_permissions : "role_id"
    permissions ||--o{ role_permissions : "permission_id"
    users ||..o{ password_reset_tokens : "user_id"
    users ||..o{ user_addresses : "user_id"
    users |o..o{ contact_messages : "user_id"
    users |o..o{ contact_messages : "assigned_to"
    users |o..o{ admin_audit_logs : "actor_user_id"
```

## Catalog và thuộc tính

```mermaid
erDiagram
    categories {
        bigint id PK
        bigint parent_id FK
        varchar name
        varchar slug UK
    }
    brands {
        bigint id PK
        varchar name UK
        varchar slug UK
    }
    products {
        bigint id PK
        bigint category_id FK
        bigint brand_id FK
        varchar slug UK
        varchar name
        enum status
        datetime updated_at
    }
    product_variants {
        bigint id PK
        bigint product_id FK
        varchar sku UK
        bigint price
        bigint compare_at_price
    }
    product_images {
        bigint id PK
        bigint product_id FK
        bigint variant_id FK
    }
    attributes {
        smallint id PK
        varchar code UK
        varchar name
        enum value_type
        enum scope
    }
    category_attributes {
        bigint category_id PK,FK
        smallint attribute_id PK,FK
    }
    attribute_options {
        int id PK
        smallint attribute_id FK
        enum value_type FK
        varchar code
    }
    product_attribute_options {
        bigint product_id PK,FK
        smallint attribute_id PK,FK
        int option_id PK,FK
        enum value_type FK
        enum scope FK
    }
    variant_attribute_options {
        bigint variant_id PK,FK
        smallint attribute_id PK,FK
        int option_id PK,FK
        enum value_type FK
        enum scope FK
    }
    product_attribute_values {
        bigint product_id PK,FK
        smallint attribute_id PK,FK
        enum value_type FK
        enum scope FK
        decimal number_value
        varchar text_value
    }
    variant_attribute_values {
        bigint variant_id PK,FK
        smallint attribute_id PK,FK
        enum value_type FK
        enum scope FK
        decimal number_value
        varchar text_value
    }
    categories |o..o{ categories : "parent_id"
    categories ||..o{ products : "category_id"
    brands ||..o{ products : "brand_id"
    products ||..o{ product_variants : "product_id"
    products ||..o{ product_images : "product_id"
    product_variants |o..o{ product_images : "product_id, variant_id"
    categories ||--o{ category_attributes : "category_id"
    attributes ||--o{ category_attributes : "attribute_id"
    attributes ||..o{ attribute_options : "attribute_id, value_type"
    products ||--o{ product_attribute_options : "product_id"
    attributes ||..o{ product_attribute_options : "attribute_id, value_type, scope"
    attribute_options ||..o{ product_attribute_options : "attribute_id, value_type, option_id"
    product_variants ||--o{ variant_attribute_options : "variant_id"
    attributes ||..o{ variant_attribute_options : "attribute_id, value_type, scope"
    attribute_options ||..o{ variant_attribute_options : "attribute_id, value_type, option_id"
    products ||--o{ product_attribute_values : "product_id"
    attributes ||..o{ product_attribute_values : "attribute_id, value_type, scope"
    product_variants ||--o{ variant_attribute_values : "variant_id"
    attributes ||..o{ variant_attribute_values : "attribute_id, value_type, scope"
```

## Giỏ, đơn và thu tiền

```mermaid
erDiagram
    carts {
        bigint id PK
        bigint user_id FK
        enum status
        datetime updated_at
    }
    cart_items {
        bigint cart_id PK,FK
        bigint variant_id PK,FK
        smallint quantity
    }
    orders {
        bigint id PK
        varchar order_number UK
        binary checkout_key UK
        bigint cart_id FK,UK
        bigint user_id FK
        binary guest_access_hash UK
        smallint shipping_method_id FK
        enum status
        bigint subtotal
        bigint grand_total
        datetime updated_at
    }
    order_shipping_addresses {
        bigint order_id PK,FK
    }
    order_items {
        bigint id PK
        bigint order_id FK
        bigint variant_id FK
        smallint quantity
    }
    order_status_history {
        bigint id PK
        bigint order_id FK
        bigint actor_user_id FK
    }
    payment_methods {
        smallint id PK
        varchar code UK
        varchar name
    }
    payments {
        bigint id PK
        bigint order_id FK
        smallint method_id FK
        binary idempotency_key UK
        enum status
        bigint amount
        datetime updated_at
    }
    payment_refunds {
        bigint id PK
        bigint payment_id FK
        binary idempotency_key UK
        bigint amount
        enum status
    }
    users |o..o{ carts : "user_id"
    carts ||--o{ cart_items : "cart_id"
    product_variants ||--o{ cart_items : "variant_id"
    carts |o..o| orders : "cart_id"
    users |o..o{ orders : "user_id"
    shipping_methods ||..o{ orders : "shipping_method_id"
    orders ||--o| order_shipping_addresses : "order_id"
    orders ||..o{ order_items : "order_id"
    product_variants ||..o{ order_items : "variant_id"
    orders ||..o{ order_status_history : "order_id"
    users |o..o{ order_status_history : "actor_user_id"
    orders ||..o{ payments : "order_id"
    payment_methods ||..o{ payments : "method_id"
    payments ||..o{ payment_refunds : "payment_id"
```

## Vận chuyển và tồn kho

```mermaid
erDiagram
    shipping_zones {
        smallint id PK
        varchar code UK
        varchar name
    }
    shipping_zone_areas {
        char country_code PK
        varchar province_code PK
        smallint zone_id FK
    }
    shipping_methods {
        smallint id PK
        varchar code UK
        varchar name
    }
    shipping_rates {
        smallint zone_id PK,FK
        smallint method_id PK,FK
        bigint fee
    }
    warehouses {
        bigint id PK
        varchar code UK
        varchar name
    }
    stock_levels {
        bigint warehouse_id PK,FK
        bigint variant_id PK,FK
        int on_hand
        int reserved
        datetime updated_at
    }
    stock_reservations {
        bigint id PK
        bigint order_item_id FK
        bigint warehouse_id FK
        bigint variant_id FK
        smallint quantity
        enum status
    }
    stock_movements {
        bigint id PK
        bigint warehouse_id FK
        bigint variant_id FK
        bigint order_item_id FK
        bigint actor_user_id FK
        binary idempotency_key UK
        enum event_type
    }
    shipments {
        bigint id PK
        bigint order_id FK
        bigint warehouse_id FK
        enum status
    }
    shipment_items {
        bigint order_id FK
        bigint shipment_id PK,FK
        bigint order_item_id PK,FK
        smallint quantity
    }
    shipment_events {
        bigint id PK
        bigint shipment_id FK
        enum status
        binary event_key UK
    }
    shipping_zones ||..o{ shipping_zone_areas : "zone_id"
    shipping_zones ||--o{ shipping_rates : "zone_id"
    shipping_methods ||--o{ shipping_rates : "method_id"
    warehouses ||--o{ stock_levels : "warehouse_id"
    product_variants ||--o{ stock_levels : "variant_id"
    stock_levels ||..o{ stock_reservations : "warehouse_id, variant_id"
    order_items ||..o{ stock_reservations : "order_item_id, variant_id"
    stock_levels ||..o{ stock_movements : "warehouse_id, variant_id"
    order_items |o..o{ stock_movements : "order_item_id, variant_id"
    users |o..o{ stock_movements : "actor_user_id"
    orders ||..o{ shipments : "order_id"
    warehouses ||..o{ shipments : "warehouse_id"
    shipments ||..o{ shipment_items : "order_id, shipment_id"
    order_items ||..o{ shipment_items : "order_id, order_item_id"
    shipments ||..o{ shipment_events : "shipment_id"
```

## Đánh giá, khuyến mãi và nội dung

```mermaid
erDiagram
    reviews {
        bigint id PK
        bigint product_id FK
        bigint user_id FK
        bigint verified_order_item_id FK
        tinyint rating
        enum status
        bigint moderated_by FK
        datetime updated_at
    }
    promotions {
        bigint id PK
        varchar name
        enum discount_type
    }
    promotion_products {
        bigint promotion_id PK,FK
        bigint product_id PK,FK
    }
    promotion_categories {
        bigint promotion_id PK,FK
        bigint category_id PK,FK
    }
    coupons {
        bigint id PK
        bigint promotion_id FK
        varchar code UK
    }
    order_discounts {
        bigint order_id PK,FK
        bigint promotion_id PK,FK
        bigint coupon_id FK
        bigint amount
    }
    banners {
        bigint id PK
    }
    content_pages {
        bigint id PK
        varchar slug UK
        enum status
        datetime updated_at
    }
    products ||..o{ reviews : "product_id"
    users ||..o{ reviews : "user_id"
    order_items |o..o{ reviews : "verified_order_item_id"
    users |o..o{ reviews : "moderated_by"
    promotions ||--o{ promotion_products : "promotion_id"
    products ||--o{ promotion_products : "product_id"
    promotions ||--o{ promotion_categories : "promotion_id"
    categories ||--o{ promotion_categories : "category_id"
    promotions ||..o{ coupons : "promotion_id"
    orders ||--o{ order_discounts : "order_id"
    promotions ||--o{ order_discounts : "promotion_id"
    coupons |o..o{ order_discounts : "promotion_id, coupon_id"
```

## Các khóa ghép cần chú ý

| Bảng con | Cột tham chiếu | Điều được bảo đảm |
|---|---|---|
| `product_images` | `(product_id, variant_id)` → `product_variants(product_id, id)` | Nếu ảnh riêng cho SKU, SKU thuộc chính sản phẩm đó |
| `attribute_options` | `(attribute_id, value_type)` → `attributes(id, value_type)` | Loại của lựa chọn giống loại của thuộc tính |
| Các bảng `*_attribute_options` / `*_attribute_values` | `(attribute_id, value_type, scope)` → `attributes(id, value_type, scope)` | Giá trị khớp loại và cấp khai báo |
| Các bảng `*_attribute_options` | `(attribute_id, value_type, option_id)` → `attribute_options(attribute_id, value_type, id)` | Lựa chọn thuộc đúng định nghĩa |
| `stock_reservations`, `stock_movements` | Cặp kho–SKU → `stock_levels`; cặp dòng đơn–SKU → `order_items(id, variant_id)` | Cùng SKU trong kho và dòng đơn được liên kết |
| `shipment_items` | Cặp đơn–kiện → `shipments(order_id, id)`; cặp đơn–dòng → `order_items(order_id, id)` | Kiện và dòng hàng thuộc cùng đơn |
| `order_discounts` | `(promotion_id, coupon_id)` → `coupons(promotion_id, id)` | Mã giảm giá thuộc đúng khuyến mãi nếu có |
