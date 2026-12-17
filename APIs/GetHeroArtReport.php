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

$days = intval($_GET["days"] ?? 30);
if (!in_array($days, [7, 14, 30, 90], true)) $days = 30;
$since = gmdate("Y-m-d", time() - ($days - 1) * 86400);

$response = [
  "days" => $days,
  "since" => $since,
  "played" => [],
  "decks" => [],
  "heroes" => ["day" => null, "rows" => []],
  "video" => []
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

  $event = SETTINGS_EVENT_HERO_ART_DECKS;
  $stmt = mysqli_prepare($conn, "SELECT day, SUM(count) AS players
    FROM settings_events WHERE event = ? AND day >= ?
    GROUP BY day ORDER BY day");
  mysqli_stmt_bind_param($stmt, "is", $event, $since);
  mysqli_stmt_execute($stmt);
  $result = mysqli_stmt_get_result($stmt);
  while ($row = mysqli_fetch_assoc($result)) {
    $row["players"] = (int)$row["players"];
    $response["decks"][] = $row;
  }
  mysqli_stmt_close($stmt);

  $event = SETTINGS_EVENT_HERO_ART_HERO;
  $stmt = mysqli_prepare($conn, "SELECT day, setting AS hero,
      SUM(CASE WHEN value = 'on' THEN count ELSE 0 END) AS `on`,
      SUM(CASE WHEN value = 'off' THEN count ELSE 0 END) AS `off`
    FROM settings_events
    WHERE event = ? AND day = (SELECT MAX(day) FROM settings_events WHERE event = ? AND day >= ?)
    GROUP BY day, setting ORDER BY setting");
  mysqli_stmt_bind_param($stmt, "iis", $event, $event, $since);
  mysqli_stmt_execute($stmt);
  $result = mysqli_stmt_get_result($stmt);
  while ($row = mysqli_fetch_assoc($result)) {
    $response["heroes"]["day"] = $row["day"];
    $response["heroes"]["rows"][] = ["hero" => $row["hero"], "on" => (int)$row["on"], "off" => (int)$row["off"]];
  }
  mysqli_stmt_close($stmt);

  $event = SETTINGS_EVENT_SNAPSHOT;
  $stmt = mysqli_prepare($conn, "SELECT day, device,
      SUM(CASE WHEN value = 'on' THEN count ELSE 0 END) AS `on`,
      SUM(CASE WHEN value = 'off' THEN count ELSE 0 END) AS `off`
    FROM settings_events WHERE event = ? AND day >= ? AND setting = 'animatedHeroArt'
    GROUP BY day, device ORDER BY day, device");
  mysqli_stmt_bind_param($stmt, "is", $event, $since);
  mysqli_stmt_execute($stmt);
  $result = mysqli_stmt_get_result($stmt);
  while ($row = mysqli_fetch_assoc($result)) {
    $row["on"] = (int)$row["on"];
    $row["off"] = (int)$row["off"];
    $response["video"][] = $row;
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
