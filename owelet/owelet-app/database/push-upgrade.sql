-- Owelet phone alerts (web push), for phpMyAdmin (use this ONLY if you cannot run `php artisan migrate`).
-- Back up first. Pick your Owelet database, open the SQL tab, paste this whole file, press Go. Run it ONCE.

CREATE TABLE `push_subscriptions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `endpoint_hash` CHAR(64) NOT NULL,
  `endpoint` TEXT NOT NULL,
  `p256dh` VARCHAR(255) NOT NULL,
  `auth` VARCHAR(255) NOT NULL,
  `user_agent` VARCHAR(255) NULL,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  UNIQUE `push_subscriptions_endpoint_hash_unique` (`endpoint_hash`),
  INDEX `push_subscriptions_user_id_index` (`user_id`)
) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE `push_notices` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `kind` VARCHAR(30) NOT NULL,
  `day` DATE NOT NULL,
  `created_at` TIMESTAMP NULL,
  UNIQUE `push_notices_user_id_kind_day_unique` (`user_id`, `kind`, `day`)
) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE `push_config` (
  `name` VARCHAR(40) NOT NULL PRIMARY KEY,
  `value` TEXT NOT NULL
) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Tell Laravel this migration is done (so `php artisan migrate` skips it).
INSERT INTO `migrations` (`migration`, `batch`)
  SELECT '2026_11_23_000001_create_push_tables', COALESCE(MAX(`batch`), 0) + 1 FROM `migrations`;
