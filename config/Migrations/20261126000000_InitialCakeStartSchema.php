<?php
declare(strict_types=1);

use Migrations\BaseMigration;

class InitialCakeStartSchema extends BaseMigration
{
    private const TABLES = [
        'cs_roles',
        'cs_permissions',
        'cs_users',
        'cs_roles_permissions',
        'cs_users_permissions',
        'cs_layouts',
        'cs_sections',
        'cs_section_cells',
        'cs_sessions',
        'cs_login_attempts',
    ];

    public function up(): void
    {
        // Refuse to install over an existing or partially installed schema.
        foreach (self::TABLES as $table) {
            if ($this->hasTable($table)) {
                throw new \RuntimeException("CakeStart table already exists: {$table}");
            }
        }

        // Preserve MySQL/MariaDB-specific column and index definitions.
        $this->execute(<<<'SQL'
            CREATE TABLE `cs_roles` (
              `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
              `code` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
              `name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
              `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
              `is_enabled` tinyint(1) NOT NULL DEFAULT '1',
              `created` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
              `modified` datetime DEFAULT NULL,
              PRIMARY KEY (`id`),
              UNIQUE KEY `uq_cs_roles_code` (`code`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            SQL);

        $this->execute(<<<'SQL'
            CREATE TABLE `cs_permissions` (
              `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
              `code` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
              `type` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'url',
              `description` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
              `is_enabled` tinyint(1) NOT NULL DEFAULT '1',
              `created` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
              `modified` datetime DEFAULT NULL,
              PRIMARY KEY (`id`),
              UNIQUE KEY `uq_cs_permissions_code` (`code`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            SQL);

        $this->execute(<<<'SQL'
            CREATE TABLE `cs_users` (
              `id` int NOT NULL AUTO_INCREMENT,
              `role_id` int UNSIGNED DEFAULT NULL,
              `username` varchar(100) NOT NULL,
              `password` varchar(255) NOT NULL,
              `login_key` char(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
              `is_enabled` tinyint(1) NOT NULL DEFAULT '1',
              `created` datetime NOT NULL,
              `modified` datetime NOT NULL,
              PRIMARY KEY (`id`),
              UNIQUE KEY `username` (`username`),
              UNIQUE KEY `uq_cs_users_login_key` (`login_key`),
              KEY `idx_cs_users_role` (`role_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            SQL);

        $this->execute(<<<'SQL'
            CREATE TABLE `cs_roles_permissions` (
              `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
              `role_id` int UNSIGNED NOT NULL,
              `permission_id` int UNSIGNED NOT NULL,
              `scope` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'none',
              `created` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
              `modified` datetime DEFAULT NULL,
              PRIMARY KEY (`id`),
              UNIQUE KEY `uq_cs_role_permission` (`role_id`,`permission_id`),
              KEY `idx_cs_rp_permission` (`permission_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            SQL);

        $this->execute(<<<'SQL'
            CREATE TABLE `cs_users_permissions` (
              `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
              `user_id` int NOT NULL,
              `permission_id` int UNSIGNED NOT NULL,
              `scope` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'none',
              `created` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
              `modified` datetime DEFAULT NULL,
              PRIMARY KEY (`id`),
              UNIQUE KEY `uq_cs_user_permission` (`user_id`,`permission_id`),
              KEY `idx_cs_up_permission` (`permission_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            SQL);

        $this->execute(<<<'SQL'
            CREATE TABLE `cs_layouts` (
              `id` int NOT NULL AUTO_INCREMENT,
              `parent_id` int DEFAULT NULL,
              `name` varchar(255) NOT NULL,
              `template` varchar(100) NOT NULL,
              `is_enabled` tinyint(1) NOT NULL DEFAULT '1',
              `created` datetime NOT NULL,
              `modified` datetime NOT NULL,
              PRIMARY KEY (`id`),
              KEY `parent_id` (`parent_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            SQL);

        $this->execute(<<<'SQL'
            CREATE TABLE `cs_sections` (
              `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
              `parent_id` int UNSIGNED DEFAULT NULL,
              `layout_id` int UNSIGNED DEFAULT NULL,
              `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
              `slug` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
              `title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
              `content` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
              `controller` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
              `action` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
              `item_suffix` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
              `prefix` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
              `meta_title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
              `meta_description` varchar(510) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
              `meta_keywords` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
              `is_enabled` tinyint(1) NOT NULL DEFAULT '1',
              `is_in_menu` tinyint(1) NOT NULL DEFAULT '1',
              `is_indexable` tinyint(1) NOT NULL DEFAULT '1',
              `is_in_sitemap` tinyint(1) NOT NULL DEFAULT '1',
              `priority` int NOT NULL DEFAULT '0',
              `created` datetime DEFAULT NULL,
              `modified` datetime DEFAULT NULL,
              `sitemap_changefreq` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
              `sitemap_priority` decimal(2,1) DEFAULT NULL,
              PRIMARY KEY (`id`),
              KEY `parent_id` (`parent_id`),
              KEY `layout_id` (`layout_id`),
              KEY `parent_slug` (`parent_id`,`slug`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            SQL);

        $this->execute(<<<'SQL'
            CREATE TABLE `cs_section_cells` (
              `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
              `section_id` int UNSIGNED NOT NULL,
              `cell` varchar(100) NOT NULL,
              `action` varchar(100) NOT NULL DEFAULT 'display',
              `template` varchar(100) NOT NULL DEFAULT 'display',
              `params` json DEFAULT NULL,
              `priority` int NOT NULL DEFAULT '0',
              `is_enabled` tinyint(1) NOT NULL DEFAULT '1',
              `created` datetime DEFAULT NULL,
              `modified` datetime DEFAULT NULL,
              PRIMARY KEY (`id`),
              KEY `section_id` (`section_id`),
              KEY `section_priority` (`section_id`,`priority`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            SQL);

        $this->execute(<<<'SQL'
            CREATE TABLE `cs_sessions` (
              `id` char(40) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
              `created` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
              `modified` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
              `data` blob,
              `expires` int UNSIGNED DEFAULT NULL,
              PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            SQL);

        $this->execute(<<<'SQL'
            CREATE TABLE `cs_login_attempts` (
              `bucket` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
              `attempts` int UNSIGNED NOT NULL DEFAULT '0',
              `expires_at` bigint UNSIGNED NOT NULL,
              PRIMARY KEY (`bucket`),
              KEY `idx_cs_login_attempts_expires` (`expires_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            SQL);

    }

    public function down(): void
    {
        foreach (array_reverse(self::TABLES) as $table) {
            $this->execute("DROP TABLE `{$table}`");
        }
    }
}
