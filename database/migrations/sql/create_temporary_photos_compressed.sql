-- SQL DDL for `temporary_photos_compressed` (MySQL)
-- Create table
CREATE TABLE IF NOT EXISTS `temporary_photos_compressed` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NULL,
  `barcode_prefix` VARCHAR(32) NOT NULL,
  `file_path` VARCHAR(255) NOT NULL,
  `original_filename` VARCHAR(255) NULL,
  `thumbnail_path` VARCHAR(255) NULL,
  `uploaded_by` BIGINT UNSIGNED NULL,
  `branch_id` BIGINT UNSIGNED NOT NULL,
  `photo_id` BIGINT UNSIGNED NULL,
  `temporary_photo_id` BIGINT UNSIGNED NULL,
  `is_edited` TINYINT(1) NOT NULL DEFAULT 0,
  `status` VARCHAR(255) NOT NULL DEFAULT 'pending',
  `sync_status` VARCHAR(255) NOT NULL DEFAULT 'pending',
  `metadata` JSON NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_tpc_barcode_prefix` (`barcode_prefix`),
  KEY `idx_tpc_status` (`status`),
  KEY `idx_tpc_uploaded_by` (`uploaded_by`),
  KEY `idx_tpc_branch_id` (`branch_id`),
  KEY `idx_tpc_photo_id` (`photo_id`),
  KEY `idx_tpc_temporary_photo_id` (`temporary_photo_id`),
  CONSTRAINT `tpc_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  CONSTRAINT `tpc_uploaded_by_foreign` FOREIGN KEY (`uploaded_by`) REFERENCES `staff`(`id`) ON DELETE SET NULL,
  CONSTRAINT `tpc_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches`(`id`) ON DELETE CASCADE,
  CONSTRAINT `tpc_photo_id_foreign` FOREIGN KEY (`photo_id`) REFERENCES `photos`(`id`) ON DELETE SET NULL
  ,CONSTRAINT `tpc_temporary_photo_id_foreign` FOREIGN KEY (`temporary_photo_id`) REFERENCES `temporary_photos`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Rollback / drop
-- DROP TABLE IF EXISTS `temporary_photos_compressed`;

-- Notes:
-- - Ensure your MySQL version supports JSON (MySQL 5.7+ / MariaDB 10.2.7+). If not, change `metadata JSON` to `TEXT`.
-- - Run this file with the MySQL client or from a GUI (phpMyAdmin, MySQL Workbench).
-- Example (MySQL CLI):
--   mysql -u <user> -p <database> < create_temporary_photos_compressed.sql
