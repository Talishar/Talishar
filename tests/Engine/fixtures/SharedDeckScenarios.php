<?php

// Runs in its own PHP process, because tests/Engine stubs out engine functions that this needs for real.
// Draws and searches decks in a KanKan (shared deck) game and in a normal game, and prints the results as JSON.

error_reporting(E_ERROR | E_PARSE);
ini_set('display_errors', '1');

$workDir = sys_get_temp_dir() . '/talishar_shareddeck_' . getmypid() . '/';
mkdir($workDir, 0777, true);
file_put_contents($workDir . 'gamestate.txt', str_repeat("\r\n", 120));

// Game names only key the format cache here; they're high so they can't collide with real games.
$sharedGame = strval(900000000 + getmypid() % 1000000);
$normalGame = strval(910000000 + getmypid() % 1000000);
$gameName = $sharedGame;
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

register_shutdown_function(function () use ($workDir, $sharedGame, $normalGame) {
  DeleteCache($sharedGame);
  DeleteCache($normalGame);
  @unlink($workDir . 'gamestate.txt');
  @rmdir($workDir);
});

// Cache piece 13 is the format code
function SetGameFormat($name, $format) {
  $pieces = array_fill(0, 16, "0");
  $pieces[12] = strval(FormatCode($format));
  WriteCache($name, implode("!", $pieces));
}
SetGameFormat($sharedGame, "kankan");
SetGameFormat($normalGame, "cc");

// Sets both players' decks and empty hands, then builds the views for $viewer, the way a request does.
function StartState($game, $p1DeckCards, $p2DeckCards, $viewer = 1) {
  global $gameName, $p1Deck, $p2Deck, $p1Hand, $p2Hand, $myStateBuiltFor, $mainPlayerGamestateStillBuilt;
  $gameName = $game;
  $myStateBuiltFor = -1;
  $mainPlayerGamestateStillBuilt = 0;
  $p1Deck = $p1DeckCards;
  $p2Deck = $p2DeckCards;
  $p1Hand = [];
  $p2Hand = [];
  BuildMyGamestate($viewer);
}

function Snapshot() {
  global $p1Deck, $p2Deck, $p1Hand, $p2Hand;
  DoGamestateUpdate();
  return ["p1Deck" => $p1Deck, "p2Deck" => $p2Deck, "p1Hand" => $p1Hand, "p2Hand" => $p2Hand];
}

$results = [];

StartState($sharedGame, ["a", "b", "c", "d"], []);
Draw(1, false, false);
Draw(2, false, false);
$results["sharedDrawFromMyView"] = Snapshot();

StartState($sharedGame, ["a", "b", "c", "d"], [], viewer: 2);
Draw(2, false, false);
Draw(1, false, false);
$results["sharedDrawFromTheirView"] = Snapshot();

StartState($sharedGame, ["a", "b", "c", "d"], []);
$mainPlayer = 2;
BuildMainPlayerGameState();
Draw(2, false, false);
$theirDeck = new Deck(1);
$theirDeck->AddBottom("z");
$results["sharedMainPlayerView"] = Snapshot();

StartState($sharedGame, ["a", "b", "c", "d"], []);
$results["sharedTheirDeckZone"] = GetMZZone(2, "THEIRDECK");
$results["sharedIsShared"] = IsSharedDeckGame();

StartState($normalGame, ["a", "b"], ["x", "y"]);
Draw(1, false, false);
Draw(2, false, false);
$results["normalDraw"] = Snapshot();
$results["normalIsShared"] = IsSharedDeckGame();

echo json_encode($results);
