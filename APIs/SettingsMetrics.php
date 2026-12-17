<?php

// Receives one anonymous settings snapshot per browser per day (Adoption) and adds it to daily counters.
// Checking and storing live in Libraries/SettingsStats.php. Modeled on APIs/SiteMetrics.php.

include_once __DIR__ . '/../includes/ApiBootstrap.php';

include_once "../includes/dbh.inc.php";
include_once '../Libraries/SettingsStats.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  http_response_code(405);
  header('Allow: POST');
  exit;
}

$body = file_get_contents('php://input', false, null, 0, SETTINGS_STATS_MAX_BODY + 1);
if ($body === false || $body === '' || strlen($body) > SETTINGS_STATS_MAX_BODY) {
  http_response_code(400);
  exit;
}

$parsed = ParseSettingsSnapshot(json_decode($body, true));
if ($parsed === null) {
  http_response_code(400);
  exit;
}
if (count($parsed["settings"]) == 0) {
  http_response_code(204);
  exit;
}

$conn = GetDBConnection(DBL_SETTINGS_METRICS);
if (!$conn) {
  http_response_code(503);
  exit;
}

try {
  mysqli_query($conn, "SET SESSION innodb_lock_wait_timeout = 3");
  RecordSettingsSnapshot($conn, $parsed);
  if (ClaimHeroArtRecountHour($conn)) RecountHeroArtDecks($conn);
} catch (Throwable $e) {
  // For example, migration 034 or 035 hasn't been run yet. The player notices nothing.
  error_log("SettingsMetrics failed: " . $e->getMessage());
}

mysqli_close($conn);
http_response_code(204);
