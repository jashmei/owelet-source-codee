-- Owelet: profile phone + last sign-in details, for phpMyAdmin (use ONLY if you cannot run `php artisan migrate`).
-- Back up first. Select your Owelet database, open the SQL tab, paste this, press Go. Run it ONCE.
-- (The app also works before this runs: it just hides the phone field and the last sign-in details.)

ALTER TABLE `users`
  ADD COLUMN `phone` VARCHAR(30) NULL,
  ADD COLUMN `previous_login_at` TIMESTAMP NULL,
  ADD COLUMN `last_login_ip` VARCHAR(45) NULL,
  ADD COLUMN `last_login_agent` VARCHAR(255) NULL;

INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_11_21_000001_add_profile_and_login_history_to_users', COALESCE(MAX(`batch`), 0) + 1 FROM `migrations`;
