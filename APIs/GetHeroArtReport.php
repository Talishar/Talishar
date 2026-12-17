<?php

include_once __DIR__ . '/../includes/ApiBootstrap.php';

include_once "../includes/dbh.inc.php";
include_once '../includes/ModeratorList.inc.php';
include_once '../Libraries/SettingsStats.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
  session_start();
}
header('Content-Type: application/json');

RequireSettingsStatsViewerSession();
session_write_close();

$now = time();
$since = gmdate("Y-m-d", $now - 29 * 86400);
$weekStartTime = $now - ((int)gmdate("N", $now) - 1) * 86400;
$weekStart = gmdate("Y-m-d", $weekStartTime);
$monthStart = gmdate("Y-m-01", $now);
$weeksSince = gmdate("Y-m-d", $weekStartTime - 11 * 7 * 86400);
$monthsSince = gmdate("Y-m-d", gmmktime(0, 0, 0, (int)gmdate("n", $now) - 5, 1, (int)gmdate("Y", $now)));
$gamesSince = min($weekStart, $monthStart);

$response = [
  // Keeps the previous tab's daily chart working until the frontend is deployed.
  "days" => 30,
  "since" => $since,
  "played" => [],
  "periods" => [],
  "games" => []
];

$conn = GetDBConnection(DBL_GET_HERO_ART_REPORT);
if (!$conn) {
  http_response_code(500);
  echo json_encode(["error" => "Database connection failed"]);
  exit;
}

try {
  $event = SETTINGS_EVENT_HERO_ART_DAY;
  $stmt = mysqli_prepare($conn, "SELECT day, device, orientation,
      SUM(CASE WHEN setting = 'played' THEN count ELSE 0 END) AS played,
      SUM(CASE WHEN setting = 'animated' THEN count ELSE 0 END) AS animated
    FROM settings_events WHERE event = ? AND day >= ?
    GROUP BY day, device, orientation
    ORDER BY day, device, orientation");
  mysqli_stmt_bind_param($stmt, "is", $event, $since);
  mysqli_stmt_execute($stmt);
  $result = mysqli_stmt_get_result($stmt);
  while ($row = mysqli_fetch_assoc($result)) {
    $row["played"] = (int)$row["played"];
    $row["animated"] = (int)$row["animated"];
    $response["played"][] = $row;
  }
  mysqli_stmt_close($stmt);

  $event = SETTINGS_EVENT_HERO_ART_PERIOD;
  $stmt = mysqli_prepare($conn, "SELECT value AS period, day AS start, device, orientation,
      SUM(CASE WHEN setting = 'played' THEN count ELSE 0 END) AS played,
      SUM(CASE WHEN setting = 'animated' THEN count ELSE 0 END) AS animated
    FROM settings_events
    WHERE event = ? AND ((value = 'week' AND day >= ?) OR (value = 'month' AND day >= ?))
    GROUP BY value, day, device, orientation
    ORDER BY value, day, device, orientation");
  mysqli_stmt_bind_param($stmt, "iss", $event, $weeksSince, $monthsSince);
  mysqli_stmt_execute($stmt);
  $result = mysqli_stmt_get_result($stmt);
  while ($row = mysqli_fetch_assoc($result)) {
    $row["played"] = (int)$row["played"];
    $row["animated"] = (int)$row["animated"];
    $response["periods"][] = $row;
  }
  mysqli_stmt_close($stmt);

  $event = SETTINGS_EVENT_HERO_ART_GAME;
  $stmt = mysqli_prepare($conn, "SELECT day, setting AS hero,
      SUM(CASE WHEN value = 'on' THEN count ELSE 0 END) AS `on`,
      SUM(CASE WHEN value = 'off' THEN count ELSE 0 END) AS `off`
    FROM settings_events WHERE event = ? AND day >= ?
    GROUP BY day, setting ORDER BY day, setting");
  mysqli_stmt_bind_param($stmt, "is", $event, $gamesSince);
  mysqli_stmt_execute($stmt);
  $result = mysqli_stmt_get_result($stmt);
  while ($row = mysqli_fetch_assoc($result)) {
    $row["on"] = (int)$row["on"];
    $row["off"] = (int)$row["off"];
    $response["games"][] = $row;
  }
  mysqli_stmt_close($stmt);
} catch (mysqli_sql_exception $e) {
  // 1146: the table doesn't exist yet.
  if ($e->getCode() != 1146) {
    error_log("GetHeroArtReport failed: " . $e->getMessage());
    http_response_code(500);
    $response["error"] = "Failed to load hero art report";
  }
} catch (Throwable $e) {
  error_log("GetHeroArtReport failed: " . $e->getMessage());
  http_response_code(500);
  $response["error"] = "Failed to load hero art report";
}

mysqli_close($conn);
echo json_encode($response);
