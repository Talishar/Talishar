<?php

include_once __DIR__ . '/../includes/ApiBootstrap.php';

include_once "../includes/dbh.inc.php";
include_once '../Libraries/SettingsStats.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  http_response_code(405);
  header('Allow: POST');
  exit;
}

$body = file_get_contents('php://input', false, null, 0, SETTINGS_STATS_PAGE_MAX_BODY + 1);
if ($body === false || $body === '' || strlen($body) > SETTINGS_STATS_PAGE_MAX_BODY) {
  http_response_code(400);
  exit;
}

$parsed = ParsePageVisit(json_decode($body, true));
if ($parsed === null) {
  http_response_code(400);
  exit;
}

$conn = GetDBConnection(DBL_PAGE_METRICS);
if (!$conn) {
  http_response_code(503);
  exit;
}

try {
  mysqli_query($conn, "SET SESSION innodb_lock_wait_timeout = 3");
  RecordPageVisit($conn, $parsed);
} catch (Throwable $e) {
  error_log("PageMetrics failed: " . $e->getMessage());
}

mysqli_close($conn);
http_response_code(204);
