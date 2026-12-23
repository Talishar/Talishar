<?php

// Runs in its own PHP process, because tests/Engine stubs out engine functions that this needs for real.
// Resolves Deadwood Dirge against in-memory state and prints the results as JSON. Nothing is saved.

error_reporting(E_ERROR | E_PARSE);
ini_set('display_errors', '1');

$workDir = sys_get_temp_dir() . '/talishar_deadwood_dirge_' . getmypid() . '/';
mkdir($workDir, 0777, true);
file_put_contents($workDir . 'gamestate.txt', str_repeat("\r\n", 120));
register_shutdown_function(function () use ($workDir) {
  @unlink($workDir . 'gamestate.txt');
  @rmdir($workDir);
});

$gameName = "0";
$filename = $workDir . 'gamestate.txt';
$filepath = $workDir;
chdir(dirname(__DIR__, 3));

function WriteLog($text, $playerColor = 0, $highlight = false, $path = "./", $highlightColor = "brown") {}
function FlushLogBuffer() {}

include "GameLogic.php";
include "GameTerms.php";
include_once "Libraries/SHMOPLibraries.php";
include "Libraries/StatFunctions.php";
include "Libraries/UILibraries.php";
include "Libraries/PlayerSettings.php";
include "Libraries/NetworkingLibraries.php";
include "Libraries/CacheLibraries.php";
include "AI/CombatDummy.php";
include "Libraries/HTTPLibraries.php";
require_once "Libraries/CoreLibraries.php";
include "ParseGamestate.php";

// Player 1 resolves the card, then the decision queue runs until it needs a choice or is empty.
function ResolveDirge($cardID, $turnPlayer, $startingAuras) {
  global $mainPlayer, $defPlayer, $currentPlayer, $otherPlayer, $combatChain, $chainLinks, $currentTurnEffects;
  global $turn, $layers, $decisionQueue, $dqState, $dqVars, $actionPoints;
  $mainPlayer = $turnPlayer;
  $defPlayer = 3 - $turnPlayer;
  BuildMainPlayerGameState();
  $currentPlayer = 1;
  $otherPlayer = 2;
  $turn = ["M", $turnPlayer, "-"];
  $actionPoints = 1;
  $layers = [];
  $decisionQueue = [];
  $dqState = ["0", "-", "-", "-", "-", "-", "0", "0", "-1"];
  $dqVars = [];
  $chainLinks = [];
  $combatChain = [];
  $currentTurnEffects = [];
  $health = &GetHealth(1);
  $health = 20;
  $health = &GetHealth(2);
  $health = 20;
  $auras = &GetAuras(1);
  $auras = [];
  foreach ($startingAuras as $aura) PlayAura($aura, 1);
  PlayAbility($cardID, "HAND", 0);
  ProcessDecisionQueue();
  return Snapshot();
}

function Choose($choice) {
  ContinueDecisionQueue($choice);
  return Snapshot();
}

function Snapshot() {
  global $turn;
  $auras = GetAuras(1);
  $auraIDs = [];
  for ($i = 0; $i < count($auras); $i += AuraPieces()) $auraIDs[] = $auras[$i];
  return ["phase" => $turn[0], "choices" => $turn[2], "auras" => $auraIDs];
}

$results = [];

foreach (["red", "yellow", "blue"] as $color) {
  $results["offTurnNoAura"][$color] = ResolveDirge("deadwood_dirge_$color", 2, []);
  $results["ownTurnNoAura"][$color] = ResolveDirge("deadwood_dirge_$color", 1, []);
  $results["offTurnPrompt"][$color] = ResolveDirge("deadwood_dirge_$color", 2, ["spectral_shield"]);
  $results["offTurnChosen"][$color] = Choose("MYAURAS-0");
}

echo json_encode($results);
