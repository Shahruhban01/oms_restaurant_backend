-- ============================================================
-- Restaurant SaaS - Complete Production Schema
-- Engine: InnoDB | Charset: utf8mb4_unicode_ci
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = 'STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO';

-- ── plans ────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS plans (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name        VARCHAR(50)  NOT NULL,
    type        ENUM('free','pro_once','pro_monthly','enterprise') NOT NULL,
    price       DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    description TEXT,
    is_active   TINYINT(1)   NOT NULL DEFAULT 1,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_plans_type (type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── restaurants ──────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS restaurants (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name        VARCHAR(150) NOT NULL,
    plan        ENUM('free','pro_once','pro_monthly','enterprise') NOT NULL DEFAULT 'free',
    is_active   TINYINT(1)   NOT NULL DEFAULT 1,
    email       VARCHAR(150) NULL,
    phone       VARCHAR(30)  NULL,
    address     TEXT         NULL,
    logo_url    VARCHAR(500) NULL,
    tax_rate    DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at  DATETIME     NULL,
    PRIMARY KEY (id),
    INDEX idx_restaurants_is_active (is_active),
    INDEX idx_restaurants_plan (plan),
    INDEX idx_restaurants_deleted_at (deleted_at),
    INDEX idx_restaurants_updated_at (updated_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── users ────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS users (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    restaurant_id   INT UNSIGNED NULL,
    name            VARCHAR(150) NOT NULL,
    email           VARCHAR(150) NOT NULL,
    password_hash   VARCHAR(255) NOT NULL,
    role            ENUM('superadmin','admin','waiter','kitchen','cashier') NOT NULL,
    is_active       TINYINT(1)   NOT NULL DEFAULT 1,
    created_by      INT UNSIGNED NULL,
    updated_by      INT UNSIGNED NULL,
    created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at      DATETIME     NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email),
    INDEX idx_users_restaurant_id (restaurant_id),
    INDEX idx_users_role (role),
    INDEX idx_users_is_active (is_active),
    INDEX idx_users_deleted_at (deleted_at),
    INDEX idx_users_updated_at (updated_at),
    CONSTRAINT fk_users_restaurant FOREIGN KEY (restaurant_id)
        REFERENCES restaurants(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── tables ───────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS tables (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    restaurant_id   INT UNSIGNED NOT NULL,
    table_number    SMALLINT UNSIGNED NOT NULL,
    capacity        TINYINT UNSIGNED  NOT NULL DEFAULT 4,
    status          ENUM('available','occupied','reserved','cleaning') NOT NULL DEFAULT 'available',
    created_by      INT UNSIGNED NULL,
    updated_by      INT UNSIGNED NULL,
    created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at      DATETIME     NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_table_number_per_restaurant (restaurant_id, table_number),
    INDEX idx_tables_restaurant_id (restaurant_id),
    INDEX idx_tables_status (status),
    INDEX idx_tables_deleted_at (deleted_at),
    INDEX idx_tables_updated_at (updated_at),
    CONSTRAINT fk_tables_restaurant FOREIGN KEY (restaurant_id)
        REFERENCES restaurants(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── categories ───────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS categories (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    restaurant_id   INT UNSIGNED NOT NULL,
    name            VARCHAR(100) NOT NULL,
    sort_order      SMALLINT     NOT NULL DEFAULT 0,
    created_by      INT UNSIGNED NULL,
    updated_by      INT UNSIGNED NULL,
    created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at      DATETIME     NULL,
    PRIMARY KEY (id),
    INDEX idx_categories_restaurant_id (restaurant_id),
    INDEX idx_categories_sort_order (sort_order),
    INDEX idx_categories_deleted_at (deleted_at),
    INDEX idx_categories_updated_at (updated_at),
    CONSTRAINT fk_categories_restaurant FOREIGN KEY (restaurant_id)
        REFERENCES restaurants(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── menu_items ───────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS menu_items (
    id              INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    restaurant_id   INT UNSIGNED  NOT NULL,
    category_id     INT UNSIGNED  NOT NULL,
    name            VARCHAR(200)  NOT NULL,
    description     TEXT          NULL,
    price           DECIMAL(10,2) NOT NULL,
    is_available    TINYINT(1)    NOT NULL DEFAULT 1,
    sort_order      SMALLINT      NOT NULL DEFAULT 0,
    image_url       VARCHAR(500)  NULL,
    created_by      INT UNSIGNED  NULL,
    updated_by      INT UNSIGNED  NULL,
    created_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at      DATETIME      NULL,
    PRIMARY KEY (id),
    INDEX idx_menu_items_restaurant_id (restaurant_id),
    INDEX idx_menu_items_category_id (category_id),
    INDEX idx_menu_items_is_available (is_available),
    INDEX idx_menu_items_deleted_at (deleted_at),
    INDEX idx_menu_items_updated_at (updated_at),
    CONSTRAINT fk_menu_items_restaurant FOREIGN KEY (restaurant_id)
        REFERENCES restaurants(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_menu_items_category FOREIGN KEY (category_id)
        REFERENCES categories(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── orders ───────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS orders (
    id              INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    restaurant_id   INT UNSIGNED  NOT NULL,
    table_id        INT UNSIGNED  NOT NULL,
    created_by      INT UNSIGNED  NOT NULL,
    updated_by      INT UNSIGNED  NULL,
    status          ENUM('pending','preparing','ready','served','cancelled') NOT NULL DEFAULT 'pending',
    payment_status  ENUM('unpaid','paid') NOT NULL DEFAULT 'unpaid',
    subtotal        DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    tax_rate        DECIMAL(5,2)  NOT NULL DEFAULT 0.00,
    tax_amount      DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    discount        DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    total           DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    notes           TEXT          NULL,
    created_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at      DATETIME      NULL,
    PRIMARY KEY (id),
    INDEX idx_orders_restaurant_id (restaurant_id),
    INDEX idx_orders_table_id (table_id),
    INDEX idx_orders_status (status),
    INDEX idx_orders_payment_status (payment_status),
    INDEX idx_orders_created_by (created_by),
    INDEX idx_orders_created_at (created_at),
    INDEX idx_orders_updated_at (updated_at),
    INDEX idx_orders_deleted_at (deleted_at),
    INDEX idx_orders_restaurant_status (restaurant_id, status),
    INDEX idx_orders_restaurant_date (restaurant_id, created_at),
    CONSTRAINT fk_orders_restaurant FOREIGN KEY (restaurant_id)
        REFERENCES restaurants(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_orders_table FOREIGN KEY (table_id)
        REFERENCES tables(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_orders_created_by FOREIGN KEY (created_by)
        REFERENCES users(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── order_items ──────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS order_items (
    id              INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    order_id        INT UNSIGNED  NOT NULL,
    restaurant_id   INT UNSIGNED  NOT NULL,
    menu_item_id    INT UNSIGNED  NOT NULL,
    name            VARCHAR(200)  NOT NULL,
    quantity        SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    unit_price      DECIMAL(10,2) NOT NULL,
    total_price     DECIMAL(10,2) NOT NULL,
    status          ENUM('pending','preparing','ready') NOT NULL DEFAULT 'pending',
    notes           TEXT          NULL,
    created_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at      DATETIME      NULL,
    PRIMARY KEY (id),
    INDEX idx_order_items_order_id (order_id),
    INDEX idx_order_items_restaurant_id (restaurant_id),
    INDEX idx_order_items_menu_item_id (menu_item_id),
    INDEX idx_order_items_status (status),
    INDEX idx_order_items_updated_at (updated_at),
    CONSTRAINT fk_order_items_order FOREIGN KEY (order_id)
        REFERENCES orders(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_order_items_restaurant FOREIGN KEY (restaurant_id)
        REFERENCES restaurants(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── payments ─────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS payments (
    id              INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    order_id        INT UNSIGNED  NOT NULL,
    restaurant_id   INT UNSIGNED  NOT NULL,
    amount          DECIMAL(10,2) NOT NULL,
    payment_method  ENUM('cash','card','upi','other') NOT NULL DEFAULT 'cash',
    processed_by    INT UNSIGNED  NOT NULL,
    created_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at      DATETIME      NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_payments_order_id (order_id),
    INDEX idx_payments_restaurant_id (restaurant_id),
    INDEX idx_payments_created_at (created_at),
    INDEX idx_payments_restaurant_date (restaurant_id, created_at),
    INDEX idx_payments_deleted_at (deleted_at),
    CONSTRAINT fk_payments_order FOREIGN KEY (order_id)
        REFERENCES orders(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_payments_restaurant FOREIGN KEY (restaurant_id)
        REFERENCES restaurants(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_payments_processed_by FOREIGN KEY (processed_by)
        REFERENCES users(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── inventory ────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS inventory (
    id                   INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    restaurant_id        INT UNSIGNED  NOT NULL,
    name                 VARCHAR(200)  NOT NULL,
    quantity             DECIMAL(10,3) NOT NULL DEFAULT 0.000,
    unit                 VARCHAR(50)   NOT NULL,
    low_stock_threshold  DECIMAL(10,3) NOT NULL DEFAULT 5.000,
    created_by           INT UNSIGNED  NULL,
    updated_by           INT UNSIGNED  NULL,
    created_at           DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at           DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at           DATETIME      NULL,
    PRIMARY KEY (id),
    INDEX idx_inventory_restaurant_id (restaurant_id),
    INDEX idx_inventory_quantity (quantity),
    INDEX idx_inventory_deleted_at (deleted_at),
    INDEX idx_inventory_updated_at (updated_at),
    CONSTRAINT fk_inventory_restaurant FOREIGN KEY (restaurant_id)
        REFERENCES restaurants(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── inventory_menu_map ───────────────────────────────────────
CREATE TABLE IF NOT EXISTS inventory_menu_map (
    id              INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    inventory_id    INT UNSIGNED  NOT NULL,
    menu_item_id    INT UNSIGNED  NOT NULL,
    restaurant_id   INT UNSIGNED  NOT NULL,
    deduct_quantity DECIMAL(10,3) NOT NULL DEFAULT 1.000,
    created_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_inv_menu_map (inventory_id, menu_item_id),
    INDEX idx_inv_menu_map_menu_item (menu_item_id),
    INDEX idx_inv_menu_map_restaurant (restaurant_id),
    CONSTRAINT fk_inv_map_inventory FOREIGN KEY (inventory_id)
        REFERENCES inventory(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_inv_map_menu_item FOREIGN KEY (menu_item_id)
        REFERENCES menu_items(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── inventory_logs ───────────────────────────────────────────
CREATE TABLE IF NOT EXISTS inventory_logs (
    id              INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    inventory_id    INT UNSIGNED  NOT NULL,
    restaurant_id   INT UNSIGNED  NOT NULL,
    quantity_change DECIMAL(10,3) NOT NULL,
    reason          VARCHAR(200)  NOT NULL,
    created_by      INT UNSIGNED  NULL,
    created_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    INDEX idx_inv_logs_inventory_id (inventory_id),
    INDEX idx_inv_logs_restaurant_id (restaurant_id),
    INDEX idx_inv_logs_created_at (created_at),
    CONSTRAINT fk_inv_logs_inventory FOREIGN KEY (inventory_id)
        REFERENCES inventory(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── activity_logs ────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS activity_logs (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id         INT UNSIGNED NULL,
    restaurant_id   INT UNSIGNED NULL,
    action          VARCHAR(100) NOT NULL,
    entity          VARCHAR(100) NOT NULL,
    entity_id       INT UNSIGNED NULL,
    metadata        JSON         NULL,
    ip_address      VARCHAR(45)  NULL,
    created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    INDEX idx_activity_logs_user_id (user_id),
    INDEX idx_activity_logs_restaurant_id (restaurant_id),
    INDEX idx_activity_logs_action (action),
    INDEX idx_activity_logs_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── daily_summaries ──────────────────────────────────────────
CREATE TABLE IF NOT EXISTS daily_summaries (
    id              INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    restaurant_id   INT UNSIGNED  NOT NULL,
    summary_date    DATE          NOT NULL,
    order_count     INT UNSIGNED  NOT NULL DEFAULT 0,
    revenue         DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    tax_collected   DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    discounts_given DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    created_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_daily_summary (restaurant_id, summary_date),
    INDEX idx_daily_summaries_restaurant_id (restaurant_id),
    INDEX idx_daily_summaries_date (summary_date),
    CONSTRAINT fk_daily_summaries_restaurant FOREIGN KEY (restaurant_id)
        REFERENCES restaurants(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
