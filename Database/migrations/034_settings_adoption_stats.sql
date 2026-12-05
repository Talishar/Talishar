-- Anonymous daily counts of which settings players use (Adoption).
-- Each browser sends a snapshot of its settings once a day, at the start of its first game.
-- One row = day + setting + value + device + orientation; `browsers` grows by 1 per snapshot.
-- `setting` is the key from settingsRegistry.ts, compared exactly (utf8mb4_bin), so 'classicHand' and
-- 'CLASSICHAND' are different keys, as they are on the page. `value` is 'on'/'off' for toggles (as the player
-- sees it, so inverted toggles like sounds are stored as 'on' when the sound plays), the option
-- value for radios, and the value rounded to 10% for sliders.
-- No player IDs, names, IPs or exact times are stored.

CREATE TABLE IF NOT EXISTS `settings_adoption_stats` (
  `day` DATE NOT NULL,
  `setting` VARCHAR(40) COLLATE utf8mb4_bin NOT NULL,
  `value` VARCHAR(16) NOT NULL,
  `device` VARCHAR(8) NOT NULL,
  `orientation` VARCHAR(10) NOT NULL,
  `browsers` INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`day`, `setting`, `value`, `device`, `orientation`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
