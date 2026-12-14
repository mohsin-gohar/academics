-- 0017: Email verification for self-registered school administrators (B14/S7)
-- Admin accounts created through public school registration start inactive
-- until the email address is verified via a single-use, 24h token.

SET @academics_col_exists = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'email_verified_at'
);

SET @academics_sql = IF(
    @academics_col_exists = 0,
    'ALTER TABLE `users` ADD COLUMN `email_verified_at` DATETIME NULL AFTER `is_active`',
    'SELECT 1'
);

PREPARE stmt FROM @academics_sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

CREATE TABLE IF NOT EXISTS email_verifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) NOT NULL,
    token_hash CHAR(64) NOT NULL,
    expires_at DATETIME NOT NULL,
    used TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_email_verification_token (token_hash),
    KEY idx_email_verification_email (email),
    KEY idx_email_verification_expires (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Backfill: any existing active user is considered verified.
UPDATE `users` SET `email_verified_at` = NOW() WHERE `email_verified_at` IS NULL AND `is_active` = 1;
