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

if (!preg_match('/^[0-9]+-[0-9]$/', (string)$source) || !ctype_digit((string)$target)) {
  http_response_code(400);
  echo json_encode(['error' => 'Invalid source or target parameter']);
  exit();
}

if (empty($FaBraryKey)) {
  http_response_code(500);
  echo json_encode(['error' => 'Set $FaBraryKey in APIKeys/APIKeys.php to load bug reports']);
  exit();
}

if (FetchBugReportFile($source, "gamestate.txt") === null) {
  http_response_code(404);
  echo json_encode(['error' => "Bug report {$source} does not exist or your APIkey is not allowed."]);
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

function FetchBugReportFile($source, $file)
{
  global $FaBraryKey;
  static $cache = [];
  if (array_key_exists($file, $cache)) return $cache[$file];
  $ch = curl_init();
  curl_setopt($ch, CURLOPT_URL, "https://api.talishar.net/game/APIs/GetBugReportFile.php");
  curl_setopt($ch, CURLOPT_POST, 1);
  curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query(['source' => $source, 'file' => $file]));
  curl_setopt($ch, CURLOPT_HTTPHEADER, ["X-Bug-Report-Key: " . $FaBraryKey]);
  curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
  curl_setopt($ch, CURLOPT_TIMEOUT, 10);
  $contents = curl_exec($ch);
  $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
  curl_close($ch);
  $cache[$file] = ($contents === false || $httpCode != 200) ? null : $contents;
  return $cache[$file];
}

function SaveFile($source, $target, $file)
{
  $source_file_contents = FetchBugReportFile($source, $file);
  if ($source_file_contents === null) return;
  $target_path = "./Games/{$target}/{$file}";
  $target_realpath = "./$target_path";
  $gs_path = "./Games/{$target}/gamestate.txt";

  $gs_file = fopen("{$gs_path}", 'r+');
  if (!$gs_file) {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to open target file on local']);
    exit();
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

