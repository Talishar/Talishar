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

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  ExitJsonResponse(["error" => "Method not allowed. Use POST."], 405);
}

$moderator = RequireModeratorSession();
session_write_close();

$postData = ReadPostData();
$username = trim((string)TryPOSTData("username", "", $postData));
if ($username === "") ExitJsonResponse(["error" => "Missing username."], 400);

$conn = GetDBConnection(DBL_DISMISS_SPECTATOR);
if (!$conn) ExitJsonResponse(["error" => "Database connection failed"], 500);

$stmt = $conn->prepare("SELECT usersId FROM users WHERE usersUid = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$row = $stmt->get_result()->fetch_array(MYSQLI_NUM);
$stmt->close();
if (!$row) {
  mysqli_close($conn);
  ExitJsonResponse(["error" => "Player not found."], 404);
}
$usersId = (int)$row[0];

EnsureSpectatorDismissalsTable($conn);
$stmt = $conn->prepare("INSERT INTO spectator_dismissals (usersId, dismissedBy) VALUES (?, ?)
  ON DUPLICATE KEY UPDATE dismissedBy = VALUES(dismissedBy), dismissedAt = CURRENT_TIMESTAMP");
$stmt->bind_param("is", $usersId, $moderator);
$stmt->execute();
$stmt->close();
mysqli_close($conn);

echo json_encode(["success" => true]);
