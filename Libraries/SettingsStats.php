<?php

// Anonymous settings analytics (Adoption): which settings players use.
// Table: settings_events, created by Database/migrations/034_settings_events.sql.
// Each browser posts one snapshot of its settings per day, for example:
//   {"d": "phone", "o": "landscape", "s": [["classicHand", "off"], ["forcedMobileLayout", "1"]]}
// Every valid setting in a snapshot becomes one event row; the report counts the rows.
// Nothing about the player is stored, only the day, the device type and the settings.

// Event types in settings_events.event. New metrics add a number here instead of a new table.
const SETTINGS_EVENT_SNAPSHOT = 1;

// Each setting in a snapshot is stored as a row, so a snapshot carries at most 16 (the Settings tab's list is
// far shorter). The report accepts the same number of settings. 16 pairs fit well within 2 KB of JSON.
const SETTINGS_STATS_MAX_SETTINGS = 16;
const SETTINGS_STATS_MAX_BODY = 2048;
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
  foreach (array_slice($rows, 0, SETTINGS_STATS_MAX_SETTINGS) as $row) {
    if (!is_array($row) || !array_is_list($row) || count($row) != 2) continue;
    $key = SettingsStatsKey($row[0]);
    $value = SettingsStatsValue($row[1]);
    if ($key === null || $value === null || isset($seen[$key])) continue;
    $seen[$key] = true;
    $settings[] = [$key, $value];
  }

  return ["device" => $device, "orientation" => $orientation, "settings" => $settings];
}

// One query for the whole snapshot: one new snapshot event row per setting. Nothing is updated.
function RecordSettingsSnapshot($conn, $parsed)
{
  $settings = $parsed["settings"];
  if (count($settings) == 0) return;

  $sql = "INSERT INTO settings_events (event, day, device, orientation, setting, value) VALUES "
    . implode(",", array_fill(0, count($settings), "(?,?,?,?,?,?)"));
  $day = gmdate("Y-m-d");
  $params = [];
  foreach ($settings as [$key, $value]) {
    array_push($params, SETTINGS_EVENT_SNAPSHOT, $day, $parsed["device"], $parsed["orientation"], $key, $value);
  }

  $stmt = mysqli_prepare($conn, $sql);
  mysqli_stmt_bind_param($stmt, str_repeat("isssss", count($settings)), ...$params);
  mysqli_stmt_execute($stmt);
  mysqli_stmt_close($stmt);
}
