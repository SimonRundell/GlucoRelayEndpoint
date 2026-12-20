-- GlucoRelayEndpoint schema
-- Table prefix: gr_ (per convention, so this can share a database with other apps later)
-- Charset/collation: utf8mb4_unicode_ci everywhere - the eventual DreamHost target is
-- MySQL (not MariaDB), which doesn't support MariaDB-only collations like
-- utf8mb4_uca1400_ai_ci, so stick to the portable default.

CREATE TABLE IF NOT EXISTS gr_users (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    email VARCHAR(255) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    display_name VARCHAR(100) NOT NULL,
    role ENUM('admin', 'user') NOT NULL DEFAULT 'user',
    -- NULL until the registration email's link is clicked; public self-registration
    -- can't log in until this is set (see api/auth/register.php, verify-email.php).
    email_verified_at DATETIME DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_gr_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Short-lived single-use tokens for email verification and password resets.
-- The raw token is only ever in the emailed link - token_hash (SHA-256 of it) is
-- what's stored, so a DB leak alone can't be used to complete either flow.
CREATE TABLE IF NOT EXISTS gr_user_tokens (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    purpose ENUM('verify_email', 'reset_password') NOT NULL,
    token_hash CHAR(64) NOT NULL,
    expires_at DATETIME NOT NULL,
    used_at DATETIME DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_gr_user_tokens_hash (token_hash),
    KEY idx_gr_user_tokens_user_purpose (user_id, purpose),
    CONSTRAINT fk_gr_user_tokens_user_id FOREIGN KEY (user_id) REFERENCES gr_users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- One row per GlucoRelay Android install. api_key is the Bearer token the app sends;
-- device_uuid is that install's self-generated id (AppSettings.getOrCreateDeviceId())
-- and is only populated once the device's first reading arrives - see glucose-readings.php.
CREATE TABLE IF NOT EXISTS gr_devices (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    label VARCHAR(100) NOT NULL,
    api_key VARCHAR(64) NOT NULL,
    device_uuid VARCHAR(64) DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    last_seen_at DATETIME DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_gr_devices_api_key (api_key),
    KEY idx_gr_devices_user_id (user_id),
    CONSTRAINT fk_gr_devices_user_id FOREIGN KEY (user_id) REFERENCES gr_users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- client_reading_id + device_id unique together so a retried upload (e.g. after a
-- timed-out response that actually succeeded) is idempotent rather than duplicated -
-- see GlucoRelay's docs/DESIGN.md §7.
CREATE TABLE IF NOT EXISTS gr_readings (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    device_id INT UNSIGNED NOT NULL,
    captured_at DATETIME NOT NULL,
    value DECIMAL(5,1) NOT NULL,
    unit VARCHAR(10) NOT NULL DEFAULT 'mmol/L',
    trend VARCHAR(20) DEFAULT NULL,
    source VARCHAR(50) NOT NULL DEFAULT 'notification_listener',
    client_reading_id VARCHAR(100) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_gr_readings_device_client (device_id, client_reading_id),
    KEY idx_gr_readings_device_captured (device_id, captured_at),
    CONSTRAINT fk_gr_readings_device_id FOREIGN KEY (device_id) REFERENCES gr_devices (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
