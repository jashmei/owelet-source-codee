-- Owelet: item categories for the Point of Sale filter, for phpMyAdmin (use ONLY if you cannot run `php artisan migrate`).
-- Back up first. Select your Owelet database, open the SQL tab, paste this, press Go. Run it ONCE.
-- (The app works before this runs: it just hides the category field and filter.)

ALTER TABLE `items` ADD COLUMN `category` VARCHAR(40) NULL, ADD INDEX `items_category_index` (`category`);

INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_11_21_000002_add_category_to_items', COALESCE(MAX(`batch`), 0) + 1 FROM `migrations`;
