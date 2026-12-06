-- Turns settings_events into daily counters: one row per day, device, orientation, setting, value and detail,
-- with `count` browsers. No player data and no id.
-- Run once with `mysql … < 035_settings_events_counters.sql` right after the new backend code is live.
-- If it stopped at the INSERT, run only the INSERT and the final ALTER. Drop settings_events_034 once totals match.

-- Fails once 035 has run (the new table has no id), so a second run changes nothing.
SELECT `id` FROM `settings_events` LIMIT 0;

RENAME TABLE `settings_events` TO `settings_events_034`;

CREATE TABLE `settings_events` (
  `event` TINYINT UNSIGNED NOT NULL,
  `day` DATE NOT NULL,
  `device` VARCHAR(8) NOT NULL,
  `orientation` VARCHAR(10) NOT NULL,
  `setting` VARCHAR(40) COLLATE utf8mb4_bin NOT NULL DEFAULT '',
  `value` VARCHAR(16) NOT NULL DEFAULT '',
  `detail` VARCHAR(32) NOT NULL DEFAULT '',
  `count` INT UNSIGNED NOT NULL DEFAULT 1,
  PRIMARY KEY (`event`, `day`, `setting`, `value`, `device`, `orientation`, `detail`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- `id IS NOT NULL` makes this fail once the ALTER below has run, even if the client goes on after errors.
INSERT INTO `settings_events` (`event`, `day`, `device`, `orientation`, `setting`, `value`, `detail`, `count`)
  SELECT `event`, `day`, `device`, `orientation`, COALESCE(`setting`, ''), COALESCE(`value`, ''), COALESCE(`detail`, ''), COUNT(*)
  FROM `settings_events_034`
  WHERE `id` IS NOT NULL
  GROUP BY `event`, `day`, `device`, `orientation`, COALESCE(`setting`, ''), COALESCE(`value`, ''), COALESCE(`detail`, '')
  ON DUPLICATE KEY UPDATE `count` = `count` + VALUES(`count`);

ALTER TABLE `settings_events_034` RENAME COLUMN `id` TO `folded_id`;
