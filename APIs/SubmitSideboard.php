<?php

include "../HostFiles/Redirector.php";
include "../Libraries/HTTPLibraries.php";
include_once "../Libraries/SHMOPLibraries.php";
include "../Libraries/NetworkingLibraries.php";
include "../Libraries/CacheLibraries.php";
include "../GameLogic.php";
include "../GameTerms.php";
include "../Libraries/StatFunctions.php";
include "../Libraries/PlayerSettings.php";
include "../Libraries/UILibraries.php";
include "../AI/CombatDummy.php";
include_once "../includes/dbh.inc.php";
include_once "../includes/functions.inc.php";
include_once "../MenuFiles/StartHelper.php";
include_once "../WriteLog.php";
include_once "../Libraries/ValidationLibraries.php";
SetHeaders();

$response = new stdClass();
session_start();
$_POST = ReadJsonBody();
if($_POST == NULL) {
  $response->error = "Parameters were not passed";
  echo json_encode($response);
  exit;
}

$gameName = $_POST["gameName"];
$playerID = $_POST["playerID"];

if ($playerID == 3) {
  $response->error = "Spectators cannot submit sideboard";
  echo json_encode($response);
  exit;
}

if ($playerID == 1 && isset($_SESSION["p1AuthKey"])) $authKey = $_SESSION["p1AuthKey"];
else if ($playerID == 2 && isset($_SESSION["p2AuthKey"])) $authKey = $_SESSION["p2AuthKey"];
else if (isset($_POST["authKey"])) $authKey = $_POST["authKey"];
if (!IsGameNameValid($gameName)) {
  $response->error = "Invalid game name.";
  echo json_encode($response);
  exit;
}
$submissionString = $_POST["submission"] ?? null;
if ($submissionString === null) {
  $response->error = "Submission data is missing";
  echo json_encode($response);
  exit;
}

$phase = $_POST["phase"] ?? "deck";
if ($phase !== "equipment") $phase = "deck";

function ReadDeckCharacterLine($gameName, $playerID)
{
  $path = "../Games/" . $gameName . "/p" . $playerID . "Deck.txt";
  if (!file_exists($path)) return "";
  $handler = @fopen($path, "r");
  if ($handler === false) return "";
  $firstLine = trim((string)fgets($handler));
  fclose($handler);
  return $firstLine;
}

function LogArenaReveal($gameName)
{
  global $isReactFE;
  $previousIsReactFE = $isReactFE;
  $isReactFE = true;

  WriteLog("Both players have locked in their arena cards.", path: "../");

  $isReactFE = $previousIsReactFE;
}

include "./APIParseGamefile.php";
include "../MenuFiles/WriteGamefile.php";

if (!validateGameAuthKey($playerID, $authKey ?? null, $p1Key, $p2Key)) {
  $response->error = "Authentication failed";
  echo json_encode($response);
  exit;
}

$submission = json_decode($submissionString);
$isCardList = fn($list) => is_array($list) && count(array_filter($list, fn($card) => !is_string($card))) == 0;
$validSubmission = is_object($submission) && isset($submission->hero) && is_string($submission->hero) && isset($submission->deck) && $isCardList($submission->deck);
foreach (["quiver", "head", "chest", "arms", "legs", "offhand"] as $slot) {
  if (isset($submission->$slot) && !is_string($submission->$slot)) $validSubmission = false;
}
foreach (["hands", "inventory"] as $list) {
  if (isset($submission->$list) && !$isCardList($submission->$list)) $validSubmission = false;
}
if (!$validSubmission) {
  $response->error = "Invalid submission data";
  echo json_encode($response);
  exit;
}
$character = $submission->hero;
if(!isset($submission->hands)) $hands = "";
else $hands = implode(" ", $submission->hands);
if($hands != "") $character .= " " . $hands;
if(isset($submission->quiver) && $submission->quiver != "") $character .= " " . $submission->quiver;
if(isset($submission->head) && $submission->head != "") $character .= " " . $submission->head;
if(isset($submission->chest) && $submission->chest != "") $character .= " " . $submission->chest;
if(isset($submission->arms) && $submission->arms != "") $character .= " " . $submission->arms;
if(isset($submission->legs) && $submission->legs != "") $character .= " " . $submission->legs;
if(isset($submission->offhand) && $submission->offhand != "") $character .= " " . $submission->offhand;
$arenaRevealed = ($p1EquipmentSubmitted == "1" && $p2EquipmentSubmitted == "1");
$equipmentLocked = $arenaRevealed;
if ($equipmentLocked) {
  $lockedCharacter = ReadDeckCharacterLine($gameName, $playerID);
  if ($lockedCharacter !== "") $character = $lockedCharacter;
}
else {
  $handsUsed = 0;
  foreach (array_merge($submission->hands ?? [], [$submission->offhand ?? ""]) as $handCard) {
    $handsUsed += StartingHandsUsed($handCard, $submission->hero);
  }
  if ($handsUsed > HeroHandCount($submission->hero)) {
    $response->status = "FAIL";
    $response->deckError = "Unable to submit player " . $playerID . "'s deck. Your weapons and off-hands need " . $handsUsed . " hands but " . CardName($submission->hero) . " only has " . HeroHandCount($submission->hero) . ".";
    echo json_encode($response);
    exit;
  }
}

if (isset($submission->deck))
  $submission->deck = array_values(array_filter($submission->deck, fn($card) => !HasIncarnate($card)));
if (isset($submission->inventory))
  $submission->inventory = array_values(array_filter($submission->inventory, fn($card) => !HasIncarnate($card)));

$deck = (isset($submission->deck) ? implode(" ", $submission->deck) : "");

if ($playerID == 1 && !$equipmentLocked) {
  $p1StartingEquipment = (object)[
    'head'  => $submission->head ?? null,
    'chest' => $submission->chest ?? null,
    'arms'  => $submission->arms ?? null,
    'legs'  => $submission->legs ?? null,
  ];
}

if ($playerID == 2 && !$equipmentLocked) {
  $p2StartingEquipment = (object)[
    'head'  => $submission->head ?? null,
    'chest' => $submission->chest ?? null,
    'arms'  => $submission->arms ?? null,
    'legs'  => $submission->legs ?? null,
  ];
}

$playerDeck = $submission->deck;
$deckCount = count($playerDeck);
if($phase == "equipment") $deckCount = -1;
if($deckCount >= 0 && $deckCount < 60 && ($format == "cc" || $format == "compcc" || $format == "llcc" || $format == "compllcc" || $format == "gage")) {
  $response->status = "FAIL";
  $response->deckError = "Unable to submit player " . $playerID . "'s deck. " . $deckCount . " cards selected is below the minimum.";
  echo json_encode($response);
  exit;
}
if($deckCount >= 0 && $deckCount != KANKAN_DECK_SIZE && IsSharedDeckFormat($format)) {
  $response->status = "FAIL";
  $response->deckError = "Unable to submit player " . $playerID . "'s deck. " . FormatDisplayName($format) . " decks must have exactly " . KANKAN_DECK_SIZE . " cards.";
  echo json_encode($response);
  exit;
}
if($deckCount >= 0 && $deckCount < 40 && ($format == "blitz" || $format == "compblitz" || $format == "commoner" || $format == "llblitz" || $format == "sage" || $format == "compsage")) {
  $response->status = "FAIL";
  $response->deckError = "Unable to submit player " . $playerID . "'s deck. " . $deckCount . " cards selected is below the minimum.";
  echo json_encode($response);
  exit;
}
if($deckCount >= 0 && $deckCount > 40 && ($format == "blitz" || $format == "compblitz" || $format == "llblitz" || $format == "sage" || $format == "compsage")) {
  $response->status = "FAIL";
  $response->deckError = "Unable to submit player " . $playerID . "'s deck. " . $deckCount . " cards selected is above the maximum.";
  echo json_encode($response);
  exit;
}

$inventory = $submission->inventory ?? [];

// Categorize inventory items into their proper sideboard slots so that
// GetLobbyInfo.php can display them correctly on page refresh.
$headSB = [];
$chestSB = [];
$armsSB = [];
$legsSB = [];
$offhandSB = [];
$weaponSB = [];
$cardsSB = [];
$quiverSB = [];
$modularSB = [];

foreach ($inventory as $item) {
  if (!$item || $item === '') continue;
  $subtypeArr = array_map('trim', explode(",", CardSubtype($item)));
  if (in_array("Head", $subtypeArr)) {
    $headSB[] = $item;
  } else if (in_array("Chest", $subtypeArr)) {
    $chestSB[] = $item;
  } else if (in_array("Arms", $subtypeArr)) {
    $armsSB[] = $item;
  } else if (in_array("Legs", $subtypeArr)) {
    $legsSB[] = $item;
  } else if (IsModular($item)) {
    $modularSB[] = $item;
  } else if (in_array("Quiver", $subtypeArr)) {
    $quiverSB[] = $item;
  } else if (in_array("Off-Hand", $subtypeArr) || HasPerched($item)) {
    $offhandSB[] = $item;
  } else if (($itemType = CardType($item)) === "W" || $itemType === "E") {
    $weaponSB[] = $item;
  } else {
    $cardsSB[] = $item;
  }
}

$filename = "../Games/" . $gameName . "/p" . $playerID . "Deck.txt";
$deckFile = fopen($filename, "w");
fwrite($deckFile, $character . "\r\n");
fwrite($deckFile, $deck . "\r\n");
fwrite($deckFile, implode(" ", $headSB) . "\r\n");
fwrite($deckFile, implode(" ", $chestSB) . "\r\n");
fwrite($deckFile, implode(" ", $armsSB) . "\r\n");
fwrite($deckFile, implode(" ", $legsSB) . "\r\n");
fwrite($deckFile, implode(" ", $offhandSB) . "\r\n");
fwrite($deckFile, implode(" ", $weaponSB) . "\r\n");
fwrite($deckFile, implode(" ", $cardsSB) . "\r\n");
fwrite($deckFile, implode(" ", $quiverSB) . "\r\n");
fwrite($deckFile, implode(" ", $modularSB) . "\r\n");
fwrite($deckFile, implode(" ", $inventory));
fclose($deckFile);

if($playerID == 1) $p1EquipmentSubmitted = "1";
else if($playerID == 2) $p2EquipmentSubmitted = "1";

if($phase == "deck") {
  if($playerID == 1) $p1SideboardSubmitted = "1";
  else if($playerID == 2) $p2SideboardSubmitted = "1";
}

if ($playerID == 1 && $p2IsAI == "1" && !$arenaRevealed && $gameStatus < $MGS_GameStarted) {
  include_once "../AI/BotDecks.php";
  BotPresentForOpponent($gameName, $submission->hero, $firstPlayer == 2);
}

if(!$arenaRevealed && $p1EquipmentSubmitted == "1" && $p2EquipmentSubmitted == "1") {
  LogArenaReveal($gameName);
}

if($p1SideboardSubmitted == "1" && $p2SideboardSubmitted == "1" && $gameStatus < $MGS_GameStarted) {
  $gameStatus = $MGS_ReadyToStart;

  //First initialize the initial state of the game
  $filename = "../Games/" . $gameName . "/gamestate.txt";
  $handler = fopen($filename, "w");
  fwrite($handler, "20 20\r\n"); //Player life totals

  //Player 1
  $p1DeckPath = "../Games/" . $gameName . "/p1Deck.txt";
  if (!file_exists($p1DeckPath)) { fclose($handler); die(json_encode(["error" => "Game deck files not found; the game may have been closed due to inactivity"])); }
  $p1DeckHandler = fopen($p1DeckPath, "r");
  if (!$p1DeckHandler) { fclose($handler); die(json_encode(["error" => "Game deck files not found"])); }
  initializePlayerState($handler, $p1DeckHandler, 1);
  fclose($p1DeckHandler);

  //Player 2
  $p2DeckPath = "../Games/" . $gameName . "/p2Deck.txt";
  if (!file_exists($p2DeckPath)) { fclose($handler); die(json_encode(["error" => "Game deck files not found; the game may have been closed due to inactivity"])); }
  $p2DeckHandler = fopen($p2DeckPath, "r");
  if (!$p2DeckHandler) { fclose($handler); die(json_encode(["error" => "Game deck files not found"])); }
  initializePlayerState($handler, $p2DeckHandler, 2);
  fclose($p2DeckHandler);

  fwrite($handler, "\r\n"); //Landmarks
  fwrite($handler, "0\r\n"); //Game winner (0=none, else player ID)
  fwrite($handler, "$firstPlayer\r\n"); //First Player
  fwrite($handler, "1\r\n"); //Current Player
  fwrite($handler, "0\r\n"); //Current Turn
  fwrite($handler, "M 1\r\n"); //What phase/player is active
  fwrite($handler, "1\r\n"); //Action points
  fwrite($handler, "\r\n"); //Combat Chain
  fwrite($handler, "0 0 0 0 0 0 0 GY NA 0 0 0 0 0 0 0 NA 0 0 -1 -1 NA 0 0 0 -1 0 0 0 0 - 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 -1 0 0 0 0 0 0 0\r\n"); //Combat Chain State
  fwrite($handler, "\r\n"); //Current Turn Effects
  fwrite($handler, "\r\n"); //Current Turn Effects From Combat
  fwrite($handler, "\r\n"); //Next Turn Effects
  fwrite($handler, "\r\n"); //Decision Queue
  fwrite($handler, "0\r\n"); //Decision Queue Variables
  fwrite($handler, "0 - - -\r\n"); //Decision Queue State
  fwrite($handler, "\r\n"); //Layers
  fwrite($handler, "\r\n"); //Layer Priority
  fwrite($handler, "1\r\n"); //What player's turn it is
  fwrite($handler, "\r\n"); //Last Played Card
  fwrite($handler, "0\r\n"); //Number of prior chain links this turn
  fwrite($handler, "\r\n"); //Chain Link Summaries
  fwrite($handler, $p1Key . "\r\n"); //Player 1 auth key
  fwrite($handler, $p2Key . "\r\n"); //Player 2 auth key
  fwrite($handler, ($permanentUniqueIDCounter ?? 0) . "\r\n"); //Permanent unique ID counter (initializePlayerState already used IDs for heroes/equipment)
  fwrite($handler, "0\r\n"); //Game status -- 0 = START, 1 = PLAY, 2 = OVER
  fwrite($handler, "\r\n"); //Animations
  fwrite($handler, "0\r\n"); // Not Used - Current Player activity status -- 0 = active, 2 = inactive
  fwrite($handler, "0\r\n"); //Player1 Rating - 0 = not rated, 1 = green (positive), 2 = red (negative)
  fwrite($handler, "0\r\n"); //Player2 Rating - 0 = not rated, 1 = green (positive), 2 = red (negative)
  fwrite($handler, "0\r\n"); //Player 1 total time
  fwrite($handler, "0\r\n"); //Player 2 total time
  fwrite($handler, time() . "\r\n"); //Last update time
  fwrite($handler, "\r\n"); // Reserved for backward-compatible field alignment
  fwrite($handler, "\r\n");//Events
  fwrite($handler, "-\r\n");//Effect Context
  fwrite($handler, implode(" ", $p1Inventory) . "\r\n"); //p1 Inventory
  fwrite($handler, implode(" ", $p2Inventory) . "\r\n"); //p2 Inventory
  fwrite($handler, $p1IsAI . "\r\n");//Is player 1 AI? (1 = yes, 0 = no)
  fwrite($handler, $p2IsAI . "\r\n");//Is player 2 AI? (1 = yes, 0 = no)
  fclose($handler);

  //Write initial gamestate to memory
  $gamestate = @file_get_contents("../Games/" . $gameName . "/gamestate.txt");
  if ($gamestate === false) {
    error_log("SubmitSideboard: gamestate.txt missing for game $gameName, directory may have been cleaned up");
    $response->error = "Game files not found; the game may have been closed due to inactivity";
    echo json_encode($response);
    exit;
  }
  WriteGamestateCache($gameName, $gamestate);

  //Set up log file
  $filename = "../Games/" . $gameName . "/gamelog.txt";
  $filepath = "../Games/" . $gameName . "/";
  if (!is_dir($filepath)) {
    $response->error = "Game files not found; the game may have been closed due to inactivity";
    echo json_encode($response);
    exit;
  }
  $handler = @fopen($filename, "w");
  if ($handler === false) {
    $response->error = "Unable to initialize the game log";
    echo json_encode($response);
    exit;
  }
  fclose($handler);

  $currentTime = strval(round(microtime(true) * 1000));
  $cacheArr = ReadCacheArray($gameName); // one shmop read
  $currentUpdate = $cacheArr[0] ?? ""; 
  $p1Hero = $cacheArr[6] ?? "";        
  $p2Hero = $cacheArr[7] ?? "";       
  $visibility = $cacheArr[8] ?? "";    
  $format = $cacheArr[12] ?? "";        
  $p1chatEnabled = $cacheArr[14] ?? ""; 
  $p2chatEnabled = $cacheArr[15] ?? ""; 
  $currentPlayer = 0;
  $isReplay = 0;
  WriteCache($gameName, ((int)$currentUpdate + 1) . "!" . $currentTime . "!" . $currentTime . "!-1!-1!" . $currentTime . "!"  . $p1Hero . "!" . $p2Hero . "!" . $visibility . "!" . $isReplay . "!0!0!" . $format . "!" . $MGS_GameStarted . "!" . $p1chatEnabled . "!" . $p2chatEnabled); //Initialize SHMOP cache for this game

  $filename = "../Games/" . $gameName . "/gamestate.txt";
  include "../ParseGamestate.php";
  include "../StartEffects.php";

  InitializeRustCounterAccrualForGame($p1id, $p1IsPatron, $p1IsAI, $p2id, $p2IsPatron, $p2IsAI);

  //Update the game file to show that the game has started and other players can join to spectate
  $gameStatus = $MGS_GameStarted;
}

$response->status = "OK";

// If game started (both players submitted), return the auth key so frontend can store it
if ($gameStatus == $MGS_GameStarted) {
  $response->authKey = $authKey;
  $response->gameStarted = true;
}

WriteGameFile();
InvalidateGamestateCache($gameName); // Clear cached gamestate after sideboard submission
GamestateUpdated($gameName);

echo json_encode($response);
