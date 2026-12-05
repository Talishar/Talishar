<?php

// Settings usage report (Adoption) for the moderator Settings tab.
// Returns the daily counts from settings_adoption_stats for the settings the page asks for
// (?settings=classicHand,autoLandscapeMobile) over the chosen period. The page sums the days and
// computes the shares itself. Modeled on APIs/GetMonetizationReport.php.

include_once __DIR__ . '/../includes/ApiBootstrap.php';

include_once "../includes/dbh.inc.php";
include_once '../includes/ModeratorList.inc.php';
include_once '../Libraries/SettingsStats.php';

const SETTINGS_REPORT_MAX_SETTINGS = 16;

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
$settings = array_slice($settings, 0, SETTINGS_REPORT_MAX_SETTINGS);

$response = [
  "days" => $days,
  "since" => $since,
  "settings" => $settings,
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
  // One row per day + setting + value + device + orientation already, so no SUM is needed.
  $placeholders = implode(",", array_fill(0, count($settings), "?"));
  $stmt = mysqli_prepare($conn, "SELECT day, setting, value, device, orientation, browsers
    FROM settings_adoption_stats WHERE day >= ? AND setting IN ($placeholders)
    ORDER BY day, setting, value, device, orientation");
  mysqli_stmt_bind_param($stmt, str_repeat("s", count($settings) + 1), $since, ...$settings);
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
