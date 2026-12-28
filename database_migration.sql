-- Bussinessmen.lk incremental feature migration.
-- Select bussinessmen_db in phpMyAdmin before importing this file.
-- Existing tables and user data are preserved.

CREATE TABLE IF NOT EXISTS investor_preferred_product_categories (
    user_id INT UNSIGNED NOT NULL,
    category_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (user_id, category_id),
    CONSTRAINT fk_ippc_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    CONSTRAINT fk_ippc_category FOREIGN KEY (category_id) REFERENCES categories(category_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Record administrator decisions for listings and verification reviews.
CREATE TABLE IF NOT EXISTS admin_activity_logs (
    log_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    admin_id INT UNSIGNED NOT NULL,
    action VARCHAR(150) NOT NULL,
    details TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_admin_log_date (admin_id, created_at),
    CONSTRAINT fk_admin_activity_user FOREIGN KEY (admin_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- This database uses "reviewed" for approved verification submissions.
-- Review code maps its public "approved" decision to that existing enum value.
