-- Anonymous settings analytics as one table of events, one row per event.
-- `event` says what happened: 1 = settings snapshot (Adoption). Later metrics add new event numbers, not new tables.
-- A snapshot is sent once a day by each browser, at the start of its first game, and adds one row per setting
-- on the Settings tab's list. The rows carry no player data; those of one snapshot are inserted together, so
-- their ids are adjacent.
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
  -- Holds every column the Settings tab's report reads, so MySQL answers it from the index alone,
  -- already in GROUP BY order, without reading the table rows.
  INDEX `idx_report` (`event`, `day`, `setting`, `value`, `device`, `orientation`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
