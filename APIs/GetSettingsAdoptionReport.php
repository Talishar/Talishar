<?php

// Settings usage report for the moderator Settings tab: browsers per day, or period totals with ?by=period.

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

$days = intval($_GET["days"] ?? 7);
if (!in_array($days, [1, 7, 14, 30, 90], true)) $days = 7;
$since = gmdate("Y-m-d", time() - ($days - 1) * 86400);

$settings = [];
foreach (explode(",", (string)($_GET["settings"] ?? "")) as $name) {
  $key = SettingsStatsKey(trim($name));
  if ($key !== null && !in_array($key, $settings, true)) $settings[] = $key;
}
$settings = array_slice($settings, 0, SETTINGS_STATS_MAX_SETTINGS);
$by = ($_GET["by"] ?? "") === "period" ? "period" : "day";

$response = [
  "days" => $days,
  "since" => $since,
  "settings" => $settings,
  "by" => $by,
  "rows" => []
];

if (count($settings) === 0) {
  echo json_encode($response);
  exit;
}

$conn = GetDBConnection(DBL_GET_SETTINGS_REPORT);
if (!$conn) {
  http_response_code(500);
  echo json_encode(["error" => "Database connection failed"]);
  exit;
}

try {
  $placeholders = implode(",", array_fill(0, count($settings), "?"));
  $event = SETTINGS_EVENT_SNAPSHOT;
  if ($by === "period") {
    $stmt = mysqli_prepare($conn, "SELECT ? AS day, setting, value, device, orientation, SUM(count) AS browsers
      FROM settings_events WHERE event = ? AND day >= ? AND setting IN ($placeholders)
      GROUP BY setting, value, device, orientation
      ORDER BY setting, value, device, orientation");
    mysqli_stmt_bind_param($stmt, "sis" . str_repeat("s", count($settings)), $since, $event, $since, ...$settings);
  } else {
    $stmt = mysqli_prepare($conn, "SELECT day, setting, value, device, orientation, SUM(count) AS browsers
      FROM settings_events WHERE event = ? AND day >= ? AND setting IN ($placeholders)
      GROUP BY day, setting, value, device, orientation
      ORDER BY day, setting, value, device, orientation");
    mysqli_stmt_bind_param($stmt, "is" . str_repeat("s", count($settings)), $event, $since, ...$settings);
  }
  mysqli_stmt_execute($stmt);
  $result = mysqli_stmt_get_result($stmt);
  while ($row = mysqli_fetch_assoc($result)) {
    $row["browsers"] = (int)$row["browsers"];
    $response["rows"][] = $row;
  }
  mysqli_stmt_close($stmt);
} catch (mysqli_sql_exception $e) {
  // 1146 = the table doesn't exist yet (migration 034 not run): answer with no rows, not an error.
  if ($e->getCode() != 1146) {
    error_log("GetSettingsAdoptionReport failed: " . $e->getMessage());
    http_response_code(500);
    $response["error"] = "Failed to load settings report";
  }
} catch (Throwable $e) {
  error_log("GetSettingsAdoptionReport failed: " . $e->getMessage());
  http_response_code(500);
  $response["error"] = "Failed to load settings report";
}

mysqli_close($conn);
echo json_encode($response);
