-- One row per user per live game spectated, feeding the mod page Top 20 spectators list.
-- Rows older than 15 days are pruned by APIs/GetTopSpectators.php.
-- A dismissal hides a user's spectates up to dismissedAt; later games count again.

CREATE TABLE IF NOT EXISTS `spectate_log` (
  `usersId` INT NOT NULL,
  `gameName` VARCHAR(64) NOT NULL,
  `spectatedAt` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`usersId`, `gameName`),
  INDEX `idx_spectated_at` (`spectatedAt`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `spectator_dismissals` (
  `usersId` INT NOT NULL,
  `dismissedBy` VARCHAR(255) DEFAULT NULL,
  `dismissedAt` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`usersId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
