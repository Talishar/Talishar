<?php

include './APIKeys/APIKeys.php';
include './Libraries/HTTPLibraries.php';
include_once './Libraries/SHMOPLibraries.php';
include_once './HostFiles/Redirector.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  http_response_code(405);
  exit();
}

// SERVER_NAME comes from the request's Host header, so only the local stack's
// DOMAIN setting (docker-compose.yml) enables this tool.
if (getenv("DOMAIN") !== "localhost" || ($_SERVER['SERVER_NAME'] !== 'localhost' && $_SERVER['SERVER_NAME'] !== '127.0.0.1')) {
  http_response_code(403);
  exit();
}

$data = ReadJsonBody();
$source = $data['source'];
$target = $data['target'];

if (!$source || !$target) {
  http_response_code(400);
  echo json_encode(['error' => 'Missing source or target parameter']);
  exit();
}

if (!preg_match('/^\d{1,12}-\d{1,2}$/', strval($source))) {
  http_response_code(400);
  echo json_encode(['error' => 'Bug report IDs look like 1234-0']);
  exit();
}

if (!IsGameNameValid($target) || !is_file("./Games/{$target}/gamestate.txt")) {
  http_response_code(400);
  echo json_encode(['error' => "Game {$target} does not exist locally"]);
  exit();
}

// Bug reports are no longer reachable over HTTP; copy the report folder from
// production into the local BugReports/ folder first.
if (!is_file(BugReportFilePath($source, "gamestate.txt"))) {
  http_response_code(404);
  echo json_encode(['error' => "Bug report {$source} is not in the local BugReports folder. Copy BugReports/{$source}/ from the production server first."]);
  exit();
}

SaveFile($source, $target, "gamestate.txt");
SaveFile($source, $target, "gamestateBackup.txt");
SaveFile($source, $target, "beginTurnGamestate.txt");
SaveFile($source, $target, "lastTurnGamestate.txt");
SaveFile($source, $target, "startChainLinkGamestate.txt");

// Load undo gamestate backups
for ($i = 0; $i <= 4; $i++) {
  SaveFile($source, $target, "gamestateBackup_{$i}.txt");
}

// Clear the gamestate cache to force reload from file
// Read the new gamestate file and write it to cache
$newGamestate = file_get_contents("./Games/{$target}/gamestate.txt");
if ($newGamestate !== false) {
  WriteGamestateCache($target, $newGamestate);
}

// Update gamestate to trigger SSE refresh
GamestateUpdated($target);

echo json_encode(['success' => true]);

function BugReportFilePath($source, $file)
{
  return "./BugReports/{$source}/{$file}";
}

function SaveFile($source, $target, $file)
{
  $source_path = BugReportFilePath($source, $file);
  $target_path = "./Games/{$target}/{$file}";
  $target_realpath = "./$target_path";
  $gs_path = "./Games/{$target}/gamestate.txt";

  $gs_file = fopen("{$gs_path}", 'r+');
  if (!$gs_file) {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to open target file on local']);
    exit();
  }

  $source_file_contents = is_file($source_path) ? file_get_contents($source_path) : false;
  if ($source_file_contents === false) {
    fclose($gs_file);
    return;
  }

  $gs_file_contents = stream_get_contents($gs_file);

  // Extract inventory from source before regex processing
  $source_inventory_p1 = "";
  $source_inventory_p2 = "";
  if ($file === "gamestate.txt") {
    $raw_source_lines = explode("\r\n", trim($source_file_contents));
    $numChainLinks = isset($raw_source_lines[56]) ? trim($raw_source_lines[56]) : 0;
    if (!is_numeric($numChainLinks)) $numChainLinks = 0;
    $source_inventory_p1 = $raw_source_lines[72 + $numChainLinks] ?? "";
    $source_inventory_p2 = $raw_source_lines[73 + $numChainLinks] ?? "";
  }

  $source_file_contents = preg_replace("/[a-zA-Z0-9]{64}[\s\S]*$/", '', $source_file_contents);

  $target_file_contents = preg_replace("/^[\s\S]*?([a-zA-Z0-9]{64})/", $source_file_contents . '$1', $gs_file_contents, 1);
  
  // Apply inventory from source
  if ($file === "gamestate.txt") {
    $target_lines = explode("\r\n", trim($target_file_contents));
    $numChainLinks = isset($target_lines[56]) ? trim($target_lines[56]) : 0;
    if (!is_numeric($numChainLinks)) $numChainLinks = 0;
    
    if ($source_inventory_p1 !== "") {
      $target_lines[72 + $numChainLinks] = $source_inventory_p1;
    }
    if ($source_inventory_p2 !== "") {
      $target_lines[73 + $numChainLinks] = $source_inventory_p2;
    }
    
    $target_file_contents = implode("\r\n", $target_lines) . "\r\n";
  }
  
  fclose($gs_file);

  file_put_contents("{$target_realpath}", $target_file_contents);
}

