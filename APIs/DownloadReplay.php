<?php

session_start();

include "../HostFiles/Redirector.php";
include "../Libraries/HTTPLibraries.php";
include_once "../Libraries/ReplayLibraries.php";
include_once "../Libraries/SnapshotLibraries.php";

SetHeaders();

$userId = ReplaySessionUserId();
session_write_close();
$response = new stdClass();

if (!IsValidReplayUserId($userId)) {
  $response->error = "You must be logged in to download replays.";
  ExitJsonResponse($response, 401);
}

$request = ReadJsonBody() ?: [];
$replayNumber = ParsePositiveReplayNumber($request["replayNumber"] ?? null);
if ($replayNumber === null) {
  $response->error = "Invalid or missing replayNumber.";
  ExitJsonResponse($response, 400);
}

$replayPath = UserReplayPath($userId, $replayNumber);
if (IsSnapshotDirectory($replayPath)) {
  $response->error = "This is a snapshot, not a replay.";
  ExitJsonResponse($response, 400);
}
if (!file_exists($replayPath . "origGamestate.txt") || !file_exists($replayPath . "commandfile.txt")) {
  $response->error = "Replay not found or missing required files.";
  ExitJsonResponse($response, 404);
}

$archivePath = tempnam(sys_get_temp_dir(), "replay");
if ($archivePath === false || !BuildReplayArchive($replayPath, $archivePath)) {
  if ($archivePath !== false) @unlink($archivePath);
  $response->error = "Replay could not be packaged for download.";
  ExitJsonResponse($response, 500);
}

header("Content-Type: application/zip");
header("Content-Disposition: attachment; filename=\"talishar-replay-$replayNumber.zip\"");
header("Content-Length: " . filesize($archivePath));
header("Cache-Control: no-store");
readfile($archivePath);
unlink($archivePath);
