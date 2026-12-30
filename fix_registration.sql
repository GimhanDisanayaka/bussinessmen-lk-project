-- Import into bussinessmen_db ONLY if registration says one of these three tables doesn't exist.
-- The "users" table must already exist. Existing tables are not changed.
CREATE TABLE IF NOT EXISTS business_profiles (
    user_id INT UNSIGNED NOT NULL PRIMARY KEY,
    business_name VARCHAR(150) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS investor_profiles (
    user_id INT UNSIGNED NOT NULL PRIMARY KEY
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS disclaimer_acceptances (
    user_id INT UNSIGNED NOT NULL,
    disclaimer_version VARCHAR(20) NOT NULL,
    accepted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, disclaimer_version)
) ENGINE=InnoDB;
