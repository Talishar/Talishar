<?php

// Anonymous settings analytics: daily counters in settings_events (migrations 034 and 035), no player data.

// Event types in settings_events.event. New metrics add a number here instead of a new table.
const SETTINGS_EVENT_SNAPSHOT = 1;
const SETTINGS_EVENT_PAGE_VISIT = 2;
const SETTINGS_EVENT_PAGE_FIRST_VISIT = 3;

// A forged snapshot can raise counters but add at most 64 rows.
const SETTINGS_STATS_MAX_SETTINGS = 64;
const SETTINGS_STATS_MAX_BODY = 4096;
const SETTINGS_STATS_DEVICES = ["phone", "tablet", "desktop"];
const SETTINGS_STATS_ORIENTATIONS = ["portrait", "landscape"];
const SETTINGS_STATS_PAGES = ["profile", "match-history", "replays", "mastery", "decks", "site"];
const SETTINGS_STATS_PAGE_MAX_BODY = 256;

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

// Sorted so concurrent snapshots lock the rows in the same order.
function RecordSettingsSnapshot($conn, $parsed)
{
  $settings = $parsed["settings"];
  if (count($settings) == 0) return;
  sort($settings);

  $sql = "INSERT INTO settings_events (event, day, device, orientation, setting, value) VALUES "
    . implode(",", array_fill(0, count($settings), "(?,?,?,?,?,?)"))
    . " ON DUPLICATE KEY UPDATE count = count + 1";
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

function ParsePageVisit($payload)
{
  if (!is_array($payload)) return null;
  $page = $payload["p"] ?? null;
  $first = $payload["f"] ?? null;
  $device = SettingsStatsDevice($payload["d"] ?? null);
  $orientation = SettingsStatsOrientation($payload["o"] ?? null);
  if (!in_array($page, SETTINGS_STATS_PAGES, true) || !is_bool($first) || $device === null || $orientation === null) return null;
  return ["page" => $page, "first" => $first, "device" => $device, "orientation" => $orientation];
}

function RecordPageVisit($conn, $parsed)
{
  $events = $parsed["first"] ? [SETTINGS_EVENT_PAGE_VISIT, SETTINGS_EVENT_PAGE_FIRST_VISIT] : [SETTINGS_EVENT_PAGE_VISIT];

  $sql = "INSERT INTO settings_events (event, day, device, orientation, setting, value) VALUES "
    . implode(",", array_fill(0, count($events), "(?,?,?,?,?,?)"))
    . " ON DUPLICATE KEY UPDATE count = count + 1";
  $day = gmdate("Y-m-d");
  $params = [];
  foreach ($events as $event) {
    array_push($params, $event, $day, $parsed["device"], $parsed["orientation"], $parsed["page"], "");
  }

  $stmt = mysqli_prepare($conn, $sql);
  mysqli_stmt_bind_param($stmt, str_repeat("isssss", count($events)), ...$params);
  mysqli_stmt_execute($stmt);
  mysqli_stmt_close($stmt);
}
