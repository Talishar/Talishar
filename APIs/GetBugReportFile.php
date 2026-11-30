<?php

include_once __DIR__ . "/../APIKeys/APIKeys.php";

const BUG_REPORT_FILES = [
  "gamestate.txt" => true,
  "gamestateBackup.txt" => true,
  "gamelog.txt" => true,
  "beginTurnGamestate.txt" => true,
  "lastTurnGamestate.txt" => true,
  "startChainLinkGamestate.txt" => true,
  "gamestateBackup_0.txt" => true,
  "gamestateBackup_1.txt" => true,
  "gamestateBackup_2.txt" => true,
  "gamestateBackup_3.txt" => true,
  "gamestateBackup_4.txt" => true,
];

function BugReportNotFound()
{
  http_response_code(404);
  exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  http_response_code(405);
  exit;
}

$key = (string)($_SERVER['HTTP_X_BUG_REPORT_KEY'] ?? "");
if ($key === "" || empty($FaBraryKey) || !hash_equals((string)$FaBraryKey, $key)) BugReportNotFound();

$source = (string)($_POST['source'] ?? "");
$file = (string)($_POST['file'] ?? "");
if (!preg_match('/^[0-9]+-[0-9]$/', $source) || !isset(BUG_REPORT_FILES[$file])) BugReportNotFound();

$path = __DIR__ . "/../BugReports/" . $source . "/" . $file;
if (!is_file($path)) BugReportNotFound();

header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');
readfile($path);
