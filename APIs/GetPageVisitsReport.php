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

$days = intval($_GET["days"] ?? 7);
if (!in_array($days, [1, 7, 14, 30, 90], true)) $days = 7;
$since = gmdate("Y-m-d", time() - ($days - 1) * 86400);

$response = [
  "days" => $days,
  "since" => $since,
  "rows" => []
];

$conn = GetDBConnection(DBL_GET_PAGE_VISITS_REPORT);
if (!$conn) {
  http_response_code(500);
  echo json_encode(["error" => "Database connection failed"]);
  exit;
}

try {
  $visit = SETTINGS_EVENT_PAGE_VISIT;
  $firstVisit = SETTINGS_EVENT_PAGE_FIRST_VISIT;
  $stmt = mysqli_prepare($conn, "SELECT day, setting AS page, device, orientation,
      SUM(CASE WHEN event = ? THEN count ELSE 0 END) AS visits,
      SUM(CASE WHEN event = ? THEN count ELSE 0 END) AS players
    FROM settings_events WHERE event IN (?, ?) AND day >= ?
    GROUP BY day, setting, device, orientation
    ORDER BY day, setting, device, orientation");
  mysqli_stmt_bind_param($stmt, "iiiis", $visit, $firstVisit, $visit, $firstVisit, $since);
  mysqli_stmt_execute($stmt);
  $result = mysqli_stmt_get_result($stmt);
  while ($row = mysqli_fetch_assoc($result)) {
    $row["visits"] = (int)$row["visits"];
    $row["players"] = (int)$row["players"];
    $response["rows"][] = $row;
  }
  mysqli_stmt_close($stmt);
} catch (mysqli_sql_exception $e) {
  // 1146: the table doesn't exist yet.
  if ($e->getCode() != 1146) {
    error_log("GetPageVisitsReport failed: " . $e->getMessage());
    http_response_code(500);
    $response["error"] = "Failed to load page visits report";
  }
} catch (Throwable $e) {
  error_log("GetPageVisitsReport failed: " . $e->getMessage());
  http_response_code(500);
  $response["error"] = "Failed to load page visits report";
}

mysqli_close($conn);
echo json_encode($response);
