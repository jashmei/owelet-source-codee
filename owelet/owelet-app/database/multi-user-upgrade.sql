-- Owelet multi-user upgrade, for phpMyAdmin (use this ONLY if you cannot run `php artisan migrate`).
-- It does exactly what database/migrations/2026_11_19_000001_add_multi_user_support.php does.
--
--  1. BACK UP FIRST: phpMyAdmin > Export > Quick > Go.
--  2. Select your Owelet database in the left list, open the SQL tab, paste this whole file, press Go.
--  3. Run it ONCE. If it stops half-way with "Duplicate column name", it already ran (or partly ran): ask for help
--     rather than running it again.
--  4. The last statement records the upgrade in Laravel's "migrations" table so `php artisan migrate` will skip it.
--
-- Everything that exists today is given to your current (first) user, who becomes the first admin.

ALTER TABLE `users`
  ADD COLUMN `google_id` VARCHAR(64) NULL,
  ADD COLUMN `avatar` VARCHAR(500) NULL,
  ADD COLUMN `role` VARCHAR(10) NOT NULL DEFAULT 'user',
  ADD COLUMN `status` VARCHAR(10) NOT NULL DEFAULT 'active',
  ADD COLUMN `last_login_at` TIMESTAMP NULL,
  ADD COLUMN `login_count` INT UNSIGNED NOT NULL DEFAULT 0,
  ADD UNIQUE `users_google_id_unique` (`google_id`),
  ADD INDEX `users_role_index` (`role`),
  ADD INDEX `users_status_index` (`status`),
  ADD INDEX `users_email_lookup` (`email`),
  MODIFY `password` VARCHAR(191) NULL;

ALTER TABLE `customers` ADD COLUMN `user_id` BIGINT UNSIGNED NULL, ADD INDEX `customers_user_id_index` (`user_id`);
ALTER TABLE `utang_records` ADD COLUMN `user_id` BIGINT UNSIGNED NULL, ADD INDEX `utang_records_user_id_index` (`user_id`);
ALTER TABLE `utang_items` ADD COLUMN `user_id` BIGINT UNSIGNED NULL, ADD INDEX `utang_items_user_id_index` (`user_id`);
ALTER TABLE `payments` ADD COLUMN `user_id` BIGINT UNSIGNED NULL, ADD INDEX `payments_user_id_index` (`user_id`);
ALTER TABLE `sms_logs` ADD COLUMN `user_id` BIGINT UNSIGNED NULL, ADD INDEX `sms_logs_user_id_index` (`user_id`);
ALTER TABLE `sms_profiles` ADD COLUMN `user_id` BIGINT UNSIGNED NULL, ADD INDEX `sms_profiles_user_id_index` (`user_id`);
ALTER TABLE `sms_load_entries` ADD COLUMN `user_id` BIGINT UNSIGNED NULL, ADD INDEX `sms_load_entries_user_id_index` (`user_id`);
ALTER TABLE `sms_gcash_topups` ADD COLUMN `user_id` BIGINT UNSIGNED NULL, ADD INDEX `sms_gcash_topups_user_id_index` (`user_id`);
ALTER TABLE `items` ADD COLUMN `user_id` BIGINT UNSIGNED NULL, ADD INDEX `items_user_id_index` (`user_id`);
ALTER TABLE `sales` ADD COLUMN `user_id` BIGINT UNSIGNED NULL, ADD INDEX `sales_user_id_index` (`user_id`);
ALTER TABLE `sale_items` ADD COLUMN `user_id` BIGINT UNSIGNED NULL, ADD INDEX `sale_items_user_id_index` (`user_id`);
ALTER TABLE `expenses` ADD COLUMN `user_id` BIGINT UNSIGNED NULL, ADD INDEX `expenses_user_id_index` (`user_id`);

CREATE TABLE `app_settings` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `setting_key` VARCHAR(50) NOT NULL,
  `setting_value` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  UNIQUE `app_settings_user_id_setting_key_unique` (`user_id`, `setting_key`),
  INDEX `app_settings_user_id_index` (`user_id`)
) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Item names were unique for the whole shop; now unique per user.
ALTER TABLE `items` DROP INDEX `items_name_unique`, ADD UNIQUE `items_user_name_unique` (`user_id`, `name`);

-- Give everything that exists today to the first user, and make that user the first admin.
SET @owner = (SELECT MIN(`id`) FROM `users`);
UPDATE `users` SET `role` = 'admin', `status` = 'active' WHERE `id` = @owner;
UPDATE `customers` SET `user_id` = @owner WHERE `user_id` IS NULL;
UPDATE `utang_records` SET `user_id` = @owner WHERE `user_id` IS NULL;
UPDATE `utang_items` SET `user_id` = @owner WHERE `user_id` IS NULL;
UPDATE `payments` SET `user_id` = @owner WHERE `user_id` IS NULL;
UPDATE `sms_logs` SET `user_id` = @owner WHERE `user_id` IS NULL;
UPDATE `sms_profiles` SET `user_id` = @owner WHERE `user_id` IS NULL;
UPDATE `sms_load_entries` SET `user_id` = @owner WHERE `user_id` IS NULL;
UPDATE `sms_gcash_topups` SET `user_id` = @owner WHERE `user_id` IS NULL;
UPDATE `items` SET `user_id` = @owner WHERE `user_id` IS NULL;
UPDATE `sales` SET `user_id` = @owner WHERE `user_id` IS NULL;
UPDATE `sale_items` SET `user_id` = @owner WHERE `user_id` IS NULL;
UPDATE `expenses` SET `user_id` = @owner WHERE `user_id` IS NULL;
INSERT INTO `app_settings` (`user_id`, `setting_key`, `setting_value`, `created_at`, `updated_at`)
  SELECT @owner, `setting_key`, `setting_value`, NOW(), NOW() FROM `settings` WHERE @owner IS NOT NULL;

-- Tell Laravel this migration is done (so `php artisan migrate` skips it).
INSERT INTO `migrations` (`migration`, `batch`)
  SELECT '2026_11_19_000001_add_multi_user_support', COALESCE(MAX(`batch`), 0) + 1 FROM `migrations`;
