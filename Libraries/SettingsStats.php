<?php

// Anonymous settings analytics: daily counters in settings_events (migrations 034 and 035), no player data.

// Event types in settings_events.event. New metrics add a number here instead of a new table.
const SETTINGS_EVENT_SNAPSHOT = 1;
const SETTINGS_EVENT_PAGE_VISIT = 2;
const SETTINGS_EVENT_PAGE_FIRST_VISIT = 3;
const SETTINGS_EVENT_HERO_ART_DAY = 4;
const SETTINGS_EVENT_HERO_ART_HERO = 5;
const SETTINGS_EVENT_HERO_ART_DECKS = 6;
const SETTINGS_EVENT_HERO_ART_RECOUNT = 7;

// A forged snapshot can raise counters but add at most 64 rows.
const SETTINGS_STATS_MAX_SETTINGS = 64;
const SETTINGS_STATS_MAX_BODY = 4096;
const SETTINGS_STATS_DEVICES = ["phone", "tablet", "desktop"];
const SETTINGS_STATS_ORIENTATIONS = ["portrait", "landscape"];
const SETTINGS_STATS_PAGES = ["profile", "match-history", "replays", "mastery", "decks", "site"];
const SETTINGS_STATS_PAGE_MAX_BODY = 256;
const SETTINGS_STATS_HERO_ART_MAX_BODY = 128;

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

function ParseHeroArtMark($payload)
{
  if (!is_array($payload)) return null;
  $played = $payload["p"] ?? null;
  $animated = $payload["a"] ?? null;
  $device = SettingsStatsDevice($payload["d"] ?? null);
  $orientation = SettingsStatsOrientation($payload["o"] ?? null);
  if (!is_bool($played) || !is_bool($animated) || $device === null || $orientation === null) return null;
  if (!$played && !$animated) return null;
  return ["played" => $played, "animated" => $animated, "device" => $device, "orientation" => $orientation];
}

function RecordHeroArtMark($conn, $parsed)
{
  $marks = [];
  if ($parsed["animated"]) $marks[] = "animated";
  if ($parsed["played"]) $marks[] = "played";

  $sql = "INSERT INTO settings_events (event, day, device, orientation, setting, value) VALUES "
    . implode(",", array_fill(0, count($marks), "(?,?,?,?,?,?)"))
    . " ON DUPLICATE KEY UPDATE count = count + 1";
  $day = gmdate("Y-m-d");
  $params = [];
  foreach ($marks as $mark) {
    array_push($params, SETTINGS_EVENT_HERO_ART_DAY, $day, $parsed["device"], $parsed["orientation"], $mark, "");
  }

  $stmt = mysqli_prepare($conn, $sql);
  mysqli_stmt_bind_param($stmt, str_repeat("isssss", count($marks)), ...$params);
  mysqli_stmt_execute($stmt);
  mysqli_stmt_close($stmt);
}

// The conditional UPDATE is the lock: only one snapshot per UTC hour moves the marker (stored as hour + 1,
// so the row inserted with 0 is claimable at hour 0).
function ClaimHeroArtRecountHour($conn)
{
  $event = SETTINGS_EVENT_HERO_ART_RECOUNT;
  $day = gmdate("Y-m-d");
  $mark = (int)gmdate("G") + 1;

  $stmt = mysqli_prepare($conn, "INSERT IGNORE INTO settings_events (event, day, device, orientation, setting, value, count)
    VALUES (?, ?, '', '', '', '', 0)");
  mysqli_stmt_bind_param($stmt, "is", $event, $day);
  mysqli_stmt_execute($stmt);
  mysqli_stmt_close($stmt);

  $stmt = mysqli_prepare($conn, "UPDATE settings_events SET count = ?
    WHERE event = ? AND day = ? AND device = '' AND orientation = '' AND setting = '' AND value = '' AND detail = '' AND count < ?");
  mysqli_stmt_bind_param($stmt, "iisi", $mark, $event, $day, $mark);
  mysqli_stmt_execute($stmt);
  $claimed = mysqli_stmt_affected_rows($stmt) == 1;
  mysqli_stmt_close($stmt);
  return $claimed;
}

function RecountHeroArtDecks($conn)
{
  include_once __DIR__ . "/../CardDictionary.php";

  // Two plain queries instead of a JOIN: 0.5 s vs 2.5 s on 500k decks in a load test.
  $animatedDecks = [];
  $result = mysqli_query($conn, "SELECT usersId, decklink, cardId FROM deck_alt_arts
    WHERE altPath IN ('heroart:animated', 'heroart:animatedcard')");
  while ($row = mysqli_fetch_row($result)) $animatedDecks[$row[0] . "\n" . $row[1]] = $row[2];
  mysqli_free_result($result);

  $heroesWithDeck = [];
  $heroesWithAnimation = [];
  $result = mysqli_query($conn, "SELECT usersId, decklink, hero FROM favoritedeck WHERE altArtsCustomized = 1");
  while ($row = mysqli_fetch_row($result)) {
    $key = $row[0] . "\n" . $row[1];
    // Frankie has no SetID: his decks are saved with hero '', which SetIDtoCardID() maps to another hero, so he
    // gets no row of his own (it would always show 100%), but animating him still counts for the player's other heroes.
    if (isset($animatedDecks[$key])) {
      $hero = $animatedDecks[$key];
      $heroesWithAnimation[$row[0]][$hero] = true;
      if ($row[2] === "") continue;
    } else {
      if ($row[2] === "") continue;
      $hero = SetIDtoCardID($row[2]);
      if ($hero === "") continue;
    }
    $heroesWithDeck[$row[0]][$hero] = true;
  }
  mysqli_free_result($result);

  $on = [];
  $off = [];
  $playersWithAnimation = count($heroesWithAnimation);
  foreach ($heroesWithDeck as $user => $heroes) {
    $animated = $heroesWithAnimation[$user] ?? [];
    foreach ($heroes as $hero => $_) {
      if (count($animated) - (isset($animated[$hero]) ? 1 : 0) < 1) continue;
      if (isset($animated[$hero])) $on[$hero] = ($on[$hero] ?? 0) + 1;
      else $off[$hero] = ($off[$hero] ?? 0) + 1;
    }
  }

  $day = gmdate("Y-m-d");
  $rows = [];
  foreach ($on as $hero => $count) $rows[] = [SETTINGS_EVENT_HERO_ART_HERO, $hero, "on", $count];
  foreach ($off as $hero => $count) $rows[] = [SETTINGS_EVENT_HERO_ART_HERO, $hero, "off", $count];
  $rows[] = [SETTINGS_EVENT_HERO_ART_DECKS, "", "", $playersWithAnimation];

  mysqli_begin_transaction($conn);
  try {
    $heroEvent = SETTINGS_EVENT_HERO_ART_HERO;
    $decksEvent = SETTINGS_EVENT_HERO_ART_DECKS;
    $stmt = mysqli_prepare($conn, "DELETE FROM settings_events WHERE event IN (?, ?) AND day = ?");
    mysqli_stmt_bind_param($stmt, "iis", $heroEvent, $decksEvent, $day);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    $sql = "INSERT INTO settings_events (event, day, device, orientation, setting, value, count) VALUES "
      . implode(",", array_fill(0, count($rows), "(?,?,'','',?,?,?)"));
    $params = [];
    foreach ($rows as [$event, $setting, $value, $count]) array_push($params, $event, $day, $setting, $value, $count);
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, str_repeat("isssi", count($rows)), ...$params);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    mysqli_commit($conn);
  } catch (Throwable $e) {
    mysqli_rollback($conn);
    throw $e;
  }
}
