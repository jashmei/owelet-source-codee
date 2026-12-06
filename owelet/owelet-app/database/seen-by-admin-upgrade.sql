-- Owelet: "new user seen by admin" flag, for phpMyAdmin (use this ONLY if you cannot run `php artisan migrate`).
-- Back up first: phpMyAdmin > Export > Quick > Go. Then pick your Owelet database, open the SQL tab, paste, press Go.
-- Run it ONCE. If you see "Duplicate column name", it already ran.

-- 1) The new column (default false = 0 = "admin has not seen this user yet").
ALTER TABLE `users` ADD COLUMN `is_seen_by_admin` TINYINT(1) NOT NULL DEFAULT 0;

-- 2) Mark everyone who already exists as seen, so old accounts are not shown as "new".
UPDATE `users` SET `is_seen_by_admin` = 1;

-- 3) Tell Laravel this migration is done (so `php artisan migrate` skips it).
INSERT INTO `migrations` (`migration`, `batch`)
  SELECT '2026_11_22_000001_add_is_seen_by_admin_to_users', COALESCE(MAX(`batch`), 0) + 1 FROM `migrations`;
