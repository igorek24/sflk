-- URL Shortener Database Schema
-- MySQL 8.0+ required
-- Charset: utf8mb4, Collation: utf8mb4_unicode_ci

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS `shortener`
    DEFAULT CHARACTER SET utf8mb4
    DEFAULT COLLATE utf8mb4_unicode_ci;

USE `shortener`;

-- Users table
CREATE TABLE IF NOT EXISTS `users` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `username` VARCHAR(50) NOT NULL,
    `email` VARCHAR(255) NOT NULL,
    `avatar_path` VARCHAR(255) NULL DEFAULT NULL,
    `disable_gravatar` TINYINT(1) NOT NULL DEFAULT 0,
    `password_hash` VARCHAR(255) NOT NULL,
    `role` ENUM('user', 'admin') NOT NULL DEFAULT 'user',
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `email_verified_at` DATETIME NULL DEFAULT NULL,
    `remember_token` VARCHAR(255) NULL DEFAULT NULL,
    `failed_login_attempts` INT UNSIGNED NOT NULL DEFAULT 0,
    `locked_until` DATETIME NULL DEFAULT NULL,
    `custom_alias_expiry_exempt` TINYINT(1) NOT NULL DEFAULT 0,
    `rate_limit_exempt` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_users_username` (`username`),
    UNIQUE KEY `uk_users_email` (`email`),
    INDEX `idx_users_role` (`role`),
    INDEX `idx_users_is_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- URLs table
CREATE TABLE IF NOT EXISTS `urls` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT UNSIGNED NULL DEFAULT NULL,
    `domain_id` BIGINT UNSIGNED NULL DEFAULT NULL,
    `original_url` TEXT NOT NULL,
    `short_code` VARCHAR(20) NOT NULL,
    `custom_alias` VARCHAR(50) NULL DEFAULT NULL,
    `title` VARCHAR(255) NULL DEFAULT NULL,
    `notes` TEXT NULL DEFAULT NULL,
    `password_hash` VARCHAR(255) NULL DEFAULT NULL,
    `expires_at` DATETIME NULL DEFAULT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `max_clicks` INT UNSIGNED NULL DEFAULT NULL,
    `click_count` BIGINT UNSIGNED NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `deleted_at` DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_urls_short_code` (`short_code`),
    UNIQUE KEY `uk_urls_custom_alias` (`custom_alias`),
    INDEX `idx_urls_user_id` (`user_id`),
    INDEX `idx_urls_domain_id` (`domain_id`),
    INDEX `idx_urls_is_active` (`is_active`),
    INDEX `idx_urls_expires_at` (`expires_at`),
    INDEX `idx_urls_deleted_at` (`deleted_at`),
    INDEX `idx_urls_created_at` (`created_at`),
    CONSTRAINT `fk_urls_user_id` FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_urls_domain_id` FOREIGN KEY (`domain_id`)
        REFERENCES `domains` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Clicks table
CREATE TABLE IF NOT EXISTS `clicks` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `url_id` BIGINT UNSIGNED NOT NULL,
    `ip_address` VARCHAR(45) NOT NULL,
    `user_agent` VARCHAR(500) NULL DEFAULT NULL,
    `referer` VARCHAR(2048) NULL DEFAULT NULL,
    `country_code` CHAR(2) NULL DEFAULT NULL,
    `country_name` VARCHAR(100) NULL DEFAULT NULL,
    `city` VARCHAR(100) NULL DEFAULT NULL,
    `device_type` ENUM('desktop', 'mobile', 'tablet', 'bot') NULL DEFAULT NULL,
    `browser` VARCHAR(100) NULL DEFAULT NULL,
    `os` VARCHAR(100) NULL DEFAULT NULL,
    `clicked_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_clicks_url_id` (`url_id`),
    INDEX `idx_clicks_clicked_at` (`clicked_at`),
    INDEX `idx_clicks_country_code` (`country_code`),
    INDEX `idx_clicks_device_type` (`device_type`),
    INDEX `idx_clicks_ip_address` (`ip_address`),
    CONSTRAINT `fk_clicks_url_id` FOREIGN KEY (`url_id`)
        REFERENCES `urls` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- API keys table
CREATE TABLE IF NOT EXISTS `api_keys` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `key_hash` VARCHAR(64) NOT NULL,
    `key_prefix` VARCHAR(8) NOT NULL,
    `name` VARCHAR(100) NOT NULL,
    `last_used_at` DATETIME NULL DEFAULT NULL,
    `expires_at` DATETIME NULL DEFAULT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `revoked_at` DATETIME NULL DEFAULT NULL,
    `requests_today` INT UNSIGNED NOT NULL DEFAULT 0,
    `requests_today_date` DATE NULL DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_api_keys_key_hash` (`key_hash`),
    INDEX `idx_api_keys_user_id` (`user_id`),
    INDEX `idx_api_keys_key_prefix` (`key_prefix`),
    INDEX `idx_api_keys_is_active` (`is_active`),
    CONSTRAINT `fk_api_keys_user_id` FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Rate limits table
CREATE TABLE IF NOT EXISTS `rate_limits` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `identifier` VARCHAR(255) NOT NULL,
    `type` ENUM('anonymous_create', 'api_request', 'login_attempt', 'password_reset', 'authenticated_create') NOT NULL,
    `requests` INT UNSIGNED NOT NULL DEFAULT 0,
    `window_start` DATETIME NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_rate_limits_identifier_type_window` (`identifier`, `type`, `window_start`),
    INDEX `idx_rate_limits_window_start` (`window_start`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sessions table
CREATE TABLE IF NOT EXISTS `sessions` (
    `id` VARCHAR(128) NOT NULL,
    `data` MEDIUMBLOB NOT NULL,
    `lifetime` INT UNSIGNED NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_sessions_lifetime` (`lifetime`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Password reset tokens
CREATE TABLE IF NOT EXISTS `password_resets` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `email` VARCHAR(255) NOT NULL,
    `token_hash` VARCHAR(64) NOT NULL,
    `expires_at` DATETIME NOT NULL,
    `used_at` DATETIME NULL DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_password_resets_token_hash` (`token_hash`),
    INDEX `idx_password_resets_email` (`email`),
    INDEX `idx_password_resets_expires_at` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Email verification tokens
CREATE TABLE IF NOT EXISTS `email_verifications` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `token_hash` VARCHAR(64) NOT NULL,
    `expires_at` DATETIME NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_email_verifications_token_hash` (`token_hash`),
    INDEX `idx_email_verifications_user_id` (`user_id`),
    CONSTRAINT `fk_email_verifications_user_id` FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Domains table (multi-domain support for short links)
CREATE TABLE IF NOT EXISTS `domains` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `domain` VARCHAR(255) NOT NULL,
    `is_default` TINYINT(1) NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_domains_domain` (`domain`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Site settings (admin-configurable)
CREATE TABLE IF NOT EXISTS `site_settings` (
    `key` VARCHAR(100) NOT NULL,
    `value` TEXT NULL DEFAULT NULL,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default site settings
INSERT INTO `site_settings` (`key`, `value`) VALUES
    ('site_name', 'MyShortener'),
    ('short_code_length', '6'),
    ('max_custom_alias_length', '50'),
    ('anonymous_shortening', 'true'),
    ('maintenance_mode', 'false'),
    ('mail_driver', 'log'),
    ('mail_from_address', 'noreply@localhost'),
    ('mail_from_name', ''),
    ('require_email_verify', '0'),
    ('postal_api_url', ''),
    ('postal_api_key', ''),
    ('smtp_host', ''),
    ('smtp_port', '587'),
    ('smtp_username', ''),
    ('smtp_password', ''),
    ('smtp_encryption', 'tls'),
    ('smtp_verify_peer', '1'),
    ('smtp_allow_self_signed', '0'),
    ('sendgrid_api_key', ''),
    ('log_level', 'info'),
    ('log_channel', 'stack'),
    ('log_daily_days', '14'),
    ('graylog_host', ''),
    ('graylog_port', '12201'),
    ('graylog_transport', 'udp'),
    ('graylog_facility', 'shortener'),
    ('api_daily_limit', '500')
ON DUPLICATE KEY UPDATE `key` = `key`;

SET FOREIGN_KEY_CHECKS = 1;
