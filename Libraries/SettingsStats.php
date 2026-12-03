<?php

// Anonymous daily counts of which settings players use (Adoption).
// Table: settings_adoption_stats, created by Database/migrations/032_settings_adoption_stats.sql.
// Each browser posts one snapshot of its settings per day, for example:
//   {"d": "phone", "o": "landscape", "s": [["classicHand", "off"], ["forcedMobileLayout", "1"]]}
// Every valid setting in a snapshot adds exactly 1 to `browsers`; the browser never sends counts.
// Nothing about the player is stored, only the day and the counters.

const SETTINGS_STATS_MAX_BODY = 8192;
const SETTINGS_STATS_MAX_ROWS = 128;
const SETTINGS_STATS_DEVICES = ["phone", "tablet", "desktop"];
const SETTINGS_STATS_ORIENTATIONS = ["portrait", "landscape"];

function SettingsStatsDevice($value)
{
  return in_array($value, SETTINGS_STATS_DEVICES, true) ? $value : null;
}

function SettingsStatsOrientation($value)
{
  return in_array($value, SETTINGS_STATS_ORIENTATIONS, true) ? $value : null;
}

// Setting key as written in Talishar-FE settingsRegistry.ts, e.g. "classicHand".
function SettingsStatsKey($value)
{
  return is_string($value) && preg_match('/^[A-Za-z][A-Za-z0-9_]{0,39}$/D', $value) ? $value : null;
}

// Toggles send "on"/"off"; radios and sliders send a whole number (sliders already rounded to 10%).
function SettingsStatsValue($value)
{
  if (is_int($value)) $value = (string)$value;
  return is_string($value) && preg_match('/^(on|off|[0-9]{1,6})$/D', $value) ? $value : null;
}

// Returns null if the snapshot is unusable (bad device or orientation); otherwise the valid settings.
// Invalid pairs are dropped silently. A setting sent twice counts once, so one browser can't count double.
function ParseSettingsSnapshot($payload)
{
  if (!is_array($payload)) return null;
  $device = SettingsStatsDevice($payload["d"] ?? null);
  $orientation = SettingsStatsOrientation($payload["o"] ?? null);
  if ($device === null || $orientation === null) return null;

  $settings = [];
  $seen = [];
  $rows = is_array($payload["s"] ?? null) ? $payload["s"] : [];
  foreach (array_slice($rows, 0, SETTINGS_STATS_MAX_ROWS) as $row) {
    if (!is_array($row) || !array_is_list($row) || count($row) != 2) continue;
    $key = SettingsStatsKey($row[0]);
    $value = SettingsStatsValue($row[1]);
    if ($key === null || $value === null || isset($seen[$key])) continue;
    $seen[$key] = true;
    $settings[] = [$key, $value];
  }

  return ["device" => $device, "orientation" => $orientation, "settings" => $settings];
}

// One query for the whole snapshot: add 1 to today's row for each setting, or create the row with 1.
function RecordSettingsSnapshot($conn, $parsed)
{
  $settings = $parsed["settings"];
  if (count($settings) == 0) return;
  // Same row order for every request, as in AdStats, so parallel requests are less likely to deadlock.
  sort($settings);

  $sql = "INSERT INTO settings_adoption_stats (day, setting, value, device, orientation, browsers) VALUES "
    . implode(",", array_fill(0, count($settings), "(?,?,?,?,?,1)"))
    . " ON DUPLICATE KEY UPDATE browsers = browsers + 1";
  $day = gmdate("Y-m-d");
  $params = [];
  foreach ($settings as [$key, $value]) {
    array_push($params, $day, $key, $value, $parsed["device"], $parsed["orientation"]);
  }

  $stmt = mysqli_prepare($conn, $sql);
  mysqli_stmt_bind_param($stmt, str_repeat("sssss", count($settings)), ...$params);
  mysqli_stmt_execute($stmt);
  mysqli_stmt_close($stmt);
}
