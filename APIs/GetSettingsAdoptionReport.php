<?php

// Settings usage report (Adoption) for the moderator Settings tab.
// Sums the daily counts from settings_adoption_stats over the chosen period. Shares and
// filtering out keys that aren't real settings happen on the page. Modeled on APIs/GetMonetizationReport.php.

include_once __DIR__ . '/../includes/ApiBootstrap.php';

include_once "../includes/dbh.inc.php";
include_once '../includes/ModeratorList.inc.php';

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

$conn = GetDBConnection(DBL_GET_SETTINGS_REPORT);
if (!$conn) {
  http_response_code(500);
  echo json_encode(["error" => "Database connection failed"]);
  exit;
}

try {
  $stmt = mysqli_prepare($conn, "SELECT setting, value, device, orientation, SUM(browsers) AS browsers
    FROM settings_adoption_stats WHERE day >= ?
    GROUP BY setting, value, device, orientation");
  mysqli_stmt_bind_param($stmt, "s", $since);
  mysqli_stmt_execute($stmt);
  $result = mysqli_stmt_get_result($stmt);
  while ($row = mysqli_fetch_assoc($result)) {
    $row["browsers"] = (int)$row["browsers"];
    $response["rows"][] = $row;
  }
  mysqli_stmt_close($stmt);
} catch (mysqli_sql_exception $e) {
  // 1146 = the table doesn't exist yet (migration 032 not run): answer with no rows, not an error.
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
