CREATE TABLE IF NOT EXISTS `app_sessions` (
    `session_id` VARCHAR(128) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    `payload` MEDIUMBLOB NOT NULL,
    `expires_at` BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (`session_id`),
    KEY `idx_app_sessions_expires_at` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `app_cache` (
    `cache_key` CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    `payload` MEDIUMBLOB NOT NULL,
    `expires_at` BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (`cache_key`),
    KEY `idx_app_cache_expires_at` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
