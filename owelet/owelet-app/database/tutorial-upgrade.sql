-- Owelet: first-time app guide flag, for phpMyAdmin (use this ONLY if you cannot run `php artisan migrate`).
-- Back up first: phpMyAdmin > Export > Quick > Go. Then pick your Owelet database, open the SQL tab, paste, press Go.
-- Run it ONCE. If you see "Duplicate column name", it already ran.

-- 1) The new column (NULL = "has not seen the guide yet").
ALTER TABLE `users` ADD COLUMN `tutorial_done_at` TIMESTAMP NULL DEFAULT NULL;

-- 2) Everyone who already exists is marked as done, so only NEW accounts get the guide.
UPDATE `users` SET `tutorial_done_at` = NOW();

-- 3) Tell Laravel this migration is done (so `php artisan migrate` skips it).
INSERT INTO `migrations` (`migration`, `batch`)
  SELECT '2026_11_24_000001_add_tutorial_done_to_users', COALESCE(MAX(`batch`), 0) + 1 FROM `migrations`;
