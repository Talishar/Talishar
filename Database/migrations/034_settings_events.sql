-- Anonymous settings analytics as one table of events, one row per event.
-- `event` says what happened: 1 = settings snapshot (Adoption). Later metrics add new event numbers, not new tables.
-- A snapshot is sent once a day by each browser, at the start of its first game, and adds one row per setting
-- on the Settings tab's list. The rows of one snapshot are not linked to each other.
-- `setting` is the key from settingsRegistry.ts, compared exactly (utf8mb4_bin), so 'classicHand' and
-- 'CLASSICHAND' are different keys, as they are on the page. `value` is 'on'/'off' for toggles (as the player
-- sees it) and the option value for radios. `detail` is for later event types and stays empty for snapshots.
-- No player IDs, names, IPs or exact times are stored.

CREATE TABLE IF NOT EXISTS `settings_events` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `event` TINYINT UNSIGNED NOT NULL,
  `day` DATE NOT NULL,
  `device` VARCHAR(8) NOT NULL,
  `orientation` VARCHAR(10) NOT NULL,
  `setting` VARCHAR(40) COLLATE utf8mb4_bin DEFAULT NULL,
  `value` VARCHAR(16) DEFAULT NULL,
  `detail` VARCHAR(32) DEFAULT NULL,
  PRIMARY KEY (`id`),
  INDEX `idx_event_day_setting` (`event`, `day`, `setting`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
