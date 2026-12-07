-- Momos Manager: all tables and starting data.
-- Import this file into your existing (empty) database with phpMyAdmin.
-- Money is whole rupees. Running balances are never stored, they are always calculated.

SET NAMES utf8mb4;
SET time_zone = '+05:30';

-- 1. Rehdis (carts)
CREATE TABLE rehdi (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name         VARCHAR(60)  NOT NULL,
    location     VARCHAR(100) NOT NULL DEFAULT '',
    opening_cash INT UNSIGNED NOT NULL DEFAULT 0,
    start_date   DATE         NOT NULL,
    is_active    TINYINT(1)   NOT NULL DEFAULT 1,
    created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Users. Owner has no rehdi_id because owner sees all rehdis.
CREATE TABLE users (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name            VARCHAR(60)  NOT NULL,
    mobile          VARCHAR(10)  NOT NULL,
    pin_hash        VARCHAR(255) NOT NULL,
    role            ENUM('owner','worker') NOT NULL,
    rehdi_id        INT UNSIGNED NULL,
    is_active       TINYINT(1)   NOT NULL DEFAULT 1,
    failed_attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
    locked_until    DATETIME     NULL,
    created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uniq_mobile (mobile),
    CONSTRAINT fk_users_rehdi FOREIGN KEY (rehdi_id) REFERENCES rehdi (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Things bought for the cart
CREATE TABLE items (
    id        INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name      VARCHAR(50)  NOT NULL,
    category  VARCHAR(50)  NOT NULL,
    is_active TINYINT(1)   NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uniq_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Sales. More than one row per day is fine, the day total is the sum.
CREATE TABLE sales (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    rehdi_id      INT UNSIGNED NOT NULL,
    date          DATE         NOT NULL,
    cash_amount   INT UNSIGNED NOT NULL DEFAULT 0,
    online_amount INT UNSIGNED NOT NULL DEFAULT 0,
    note          VARCHAR(200) NULL,
    created_by    INT UNSIGNED NOT NULL,
    updated_by    INT UNSIGNED NULL,
    created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    client_ref CHAR(32) NULL,   -- one-time code of the form, so the same entry is never saved twice
    PRIMARY KEY (id),
    UNIQUE KEY uniq_sales_ref (client_ref),
    KEY idx_sales_day (rehdi_id, date),
    CONSTRAINT fk_sales_rehdi   FOREIGN KEY (rehdi_id)   REFERENCES rehdi (id),
    CONSTRAINT fk_sales_created FOREIGN KEY (created_by) REFERENCES users (id),
    CONSTRAINT fk_sales_updated FOREIGN KEY (updated_by) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Kharcha. worker_cash = from the cart's cash, owner = owner paid.
CREATE TABLE expenses (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    rehdi_id   INT UNSIGNED NOT NULL,
    date       DATE         NOT NULL,
    item_id    INT UNSIGNED NOT NULL,
    amount     INT UNSIGNED NOT NULL,
    paid_by    ENUM('worker_cash','owner') NOT NULL,
    note       VARCHAR(200) NULL,
    created_by INT UNSIGNED NOT NULL,
    updated_by INT UNSIGNED NULL,
    created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    client_ref CHAR(32) NULL,   -- one-time code of the form, so the same entry is never saved twice
    PRIMARY KEY (id),
    UNIQUE KEY uniq_expenses_ref (client_ref),
    KEY idx_expenses_day (rehdi_id, date),
    CONSTRAINT fk_expenses_rehdi   FOREIGN KEY (rehdi_id)   REFERENCES rehdi (id),
    CONSTRAINT fk_expenses_item    FOREIGN KEY (item_id)    REFERENCES items (id),
    CONSTRAINT fk_expenses_created FOREIGN KEY (created_by) REFERENCES users (id),
    CONSTRAINT fk_expenses_updated FOREIGN KEY (updated_by) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Customers who take udhaar
CREATE TABLE customers (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    rehdi_id   INT UNSIGNED NOT NULL,
    name       VARCHAR(60)  NOT NULL,
    phone      VARCHAR(10)  NULL,
    created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_customers_rehdi (rehdi_id),
    CONSTRAINT fk_customers_rehdi FOREIGN KEY (rehdi_id) REFERENCES rehdi (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Udhaar given
CREATE TABLE udhaar (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    rehdi_id    INT UNSIGNED NOT NULL,
    customer_id INT UNSIGNED NOT NULL,
    date        DATE         NOT NULL,
    amount      INT UNSIGNED NOT NULL,
    note        VARCHAR(200) NULL,
    created_by  INT UNSIGNED NOT NULL,
    updated_by  INT UNSIGNED NULL,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    client_ref CHAR(32) NULL,   -- one-time code of the form, so the same entry is never saved twice
    PRIMARY KEY (id),
    UNIQUE KEY uniq_udhaar_ref (client_ref),
    KEY idx_udhaar_day (rehdi_id, date),
    CONSTRAINT fk_udhaar_rehdi    FOREIGN KEY (rehdi_id)    REFERENCES rehdi (id),
    CONSTRAINT fk_udhaar_customer FOREIGN KEY (customer_id) REFERENCES customers (id),
    CONSTRAINT fk_udhaar_created  FOREIGN KEY (created_by)  REFERENCES users (id),
    CONSTRAINT fk_udhaar_updated  FOREIGN KEY (updated_by)  REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Udhaar money that came back, fully or in parts
CREATE TABLE udhaar_payments (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    udhaar_id  INT UNSIGNED NOT NULL,
    rehdi_id   INT UNSIGNED NOT NULL,
    date       DATE         NOT NULL,
    amount     INT UNSIGNED NOT NULL,
    mode       ENUM('cash','online') NOT NULL,
    in_sale    TINYINT(1)   NOT NULL DEFAULT 0,   -- 1 = this money is already counted in the sale
    created_by INT UNSIGNED NOT NULL,
    updated_by INT UNSIGNED NULL,
    created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    client_ref CHAR(32) NULL,   -- one-time code of the form, so the same entry is never saved twice
    PRIMARY KEY (id),
    UNIQUE KEY uniq_udhaar_payments_ref (client_ref),
    KEY idx_payments_day (rehdi_id, date),
    CONSTRAINT fk_payments_udhaar  FOREIGN KEY (udhaar_id)  REFERENCES udhaar (id),
    CONSTRAINT fk_payments_rehdi   FOREIGN KEY (rehdi_id)   REFERENCES rehdi (id),
    CONSTRAINT fk_payments_created FOREIGN KEY (created_by) REFERENCES users (id),
    CONSTRAINT fk_payments_updated FOREIGN KEY (updated_by) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Cash taken out of the cart
CREATE TABLE cash_outs (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    rehdi_id   INT UNSIGNED NOT NULL,
    date       DATE         NOT NULL,
    amount     INT UNSIGNED NOT NULL,
    type       ENUM('given_to_owner','taken_by_worker') NOT NULL,
    note       VARCHAR(200) NULL,
    created_by INT UNSIGNED NOT NULL,
    updated_by INT UNSIGNED NULL,
    created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    client_ref CHAR(32) NULL,   -- one-time code of the form, so the same entry is never saved twice
    PRIMARY KEY (id),
    UNIQUE KEY uniq_cash_outs_ref (client_ref),
    KEY idx_cash_outs_day (rehdi_id, date),
    CONSTRAINT fk_cash_outs_rehdi   FOREIGN KEY (rehdi_id)   REFERENCES rehdi (id),
    CONSTRAINT fk_cash_outs_created FOREIGN KEY (created_by) REFERENCES users (id),
    CONSTRAINT fk_cash_outs_updated FOREIGN KEY (updated_by) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. Closed days. Cash can be negative here, so these are signed numbers.
CREATE TABLE day_closings (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    rehdi_id      INT UNSIGNED NOT NULL,
    date          DATE         NOT NULL,
    expected_cash INT          NOT NULL,
    actual_cash   INT          NOT NULL,
    difference    INT          NOT NULL,
    closed_by     INT UNSIGNED NOT NULL,
    closed_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    verified_by   INT UNSIGNED NULL,
    verified_at   DATETIME     NULL,
    owner_note    VARCHAR(200) NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uniq_closing_day (rehdi_id, date),
    CONSTRAINT fk_closings_rehdi    FOREIGN KEY (rehdi_id)    REFERENCES rehdi (id),
    CONSTRAINT fk_closings_closed   FOREIGN KEY (closed_by)   REFERENCES users (id),
    CONSTRAINT fk_closings_verified FOREIGN KEY (verified_by) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. Devices that stay logged in for 30 days. The token itself is only in the phone, here is its hash.
CREATE TABLE user_tokens (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id    INT UNSIGNED NOT NULL,
    token_hash CHAR(64)     NOT NULL,
    expires_at DATETIME     NOT NULL,
    created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uniq_token (token_hash),
    CONSTRAINT fk_tokens_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- Starting data

INSERT INTO rehdi (name, opening_cash, start_date) VALUES ('Rehdi 1', 0, CURDATE());

-- Owner login: 8198907329, PIN 2580 (stored as a hash). Change the PIN in Settings > Users.
INSERT INTO users (name, mobile, pin_hash, role) VALUES
    ('Admin', '8198907329', '$2y$10$31.Z.OOoj.BCryH4K5Nsg.qDz3e6f0ZDLof/XtwTFB6PX07VRJfuu', 'owner');

INSERT INTO items (name, category) VALUES
    ('Aalu',          'Daily vegetables'),
    ('Pyaj',          'Daily vegetables'),
    ('Maida',         'Raw material'),
    ('Chicken',       'Raw material'),
    ('Tel',           'Cooking oil'),
    ('Gas',           'Gas refill'),
    ('Burger',        'Bakery'),
    ('Packaging',     'Packing'),
    ('Sauce-Chutney', 'Raw material'),
    ('Momos',         'Raw material'),
    ('Kiraya',        'Kiraya'),
    ('Other',         'Misc');
