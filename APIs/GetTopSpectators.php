<?php

include_once __DIR__ . '/../includes/ApiBootstrap.php';

include_once '../includes/functions.inc.php';
include_once "../includes/dbh.inc.php";
include_once '../includes/ModeratorList.inc.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
  session_start();
}
header('Content-Type: application/json');
header('Cache-Control: no-cache, no-store, must-revalidate');

RequireModeratorSession();
session_write_close();

$days = intval($_GET["days"] ?? 7);
if (!in_array($days, [1, 7, 14], true)) $days = 7;
$hours = $days * 24;

$response = ["days" => $days, "spectators" => []];

$conn = GetDBConnection(DBL_GET_TOP_SPECTATORS);
if (!$conn) ExitJsonResponse(["days" => $days, "spectators" => null, "error" => "Database connection failed"], 500);

try {
  EnsureSpectateLogTable($conn);
  EnsureSpectatorDismissalsTable($conn);
  mysqli_query($conn, "DELETE FROM spectate_log WHERE spectatedAt < NOW() - INTERVAL 15 DAY");
  mysqli_query($conn, "DELETE FROM spectator_dismissals WHERE dismissedAt < NOW() - INTERVAL 15 DAY");

  $stmt = $conn->prepare("SELECT u.usersUid, COUNT(*) AS gameCount
    FROM spectate_log s
    JOIN users u ON u.usersId = s.usersId
    LEFT JOIN spectator_dismissals d ON d.usersId = s.usersId
    WHERE s.spectatedAt >= NOW() - INTERVAL ? HOUR
      AND (d.usersId IS NULL OR s.spectatedAt > d.dismissedAt)
    GROUP BY s.usersId, u.usersUid
    ORDER BY gameCount DESC, u.usersUid ASC
    LIMIT 20");
  $stmt->bind_param("i", $hours);
  $stmt->execute();
  $result = $stmt->get_result();
  while ($row = $result->fetch_array(MYSQLI_NUM)) {
    $response["spectators"][] = ["username" => $row[0], "gameCount" => (int)$row[1]];
  }
  $stmt->close();
} catch (\Throwable $e) {
  error_log("GetTopSpectators: " . $e->getMessage());
  mysqli_close($conn);
  ExitJsonResponse(["days" => $days, "spectators" => null, "error" => "Spectator totals are unavailable"], 500);
}

mysqli_close($conn);
echo json_encode($response);
