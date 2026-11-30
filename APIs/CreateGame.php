<?php

include "../HostFiles/Redirector.php";
include "../Libraries/HTTPLibraries.php";
include_once "../Libraries/SHMOPLibraries.php";
include_once "../Libraries/PlayerSettings.php";
include_once '../Assets/patreon-php-master/src/PatreonDictionary.php';
require_once '../Assets/patreon-php-master/src/API.php';
include_once '../Assets/patreon-php-master/src/PatreonLibraries.php';
include_once "../AccountFiles/AccountDatabaseAPI.php";
include_once '../includes/functions.inc.php';
include_once '../includes/dbh.inc.php';
include_once '../Database/ConnectionManager.php';
SetHeaders();

$response = new stdClass();

$_POST = ReadJsonBody();
$deck = TryPOST("deck"); //This is for limited game modes (see JoinGameInput.php)
$decklink = TryPOST("fabdb"); //Deck builder decklink (any deckbuilder, name comes from when fabdb was the only one)
$deckTestMode = TryPOST("deckTestMode", ""); //If this is populated with ANYTHING, will start a game against the combat dummy
$format = TryPOST("format"); //Format of the game -- see function FormatCode for enum of formats
$visibility = TryPOST("visibility"); //"public" = public game, "private" = private game
$decksToTry = TryPOST("decksToTry"); //This is only used if there's no favorite deck or decklink. 1 = ira
$favoriteDeck = TryPOST("favoriteDeck", false); //Set this to true to save the provided deck link to your favorites
$favoriteDeckLink = TryPOST("favoriteDecks", "0"); //This one is kind of weird. It's the favorite deck index, then the string "<fav>" then the favorite deck link
$gameDescription = htmlspecialchars(TryPOST("gameDescription", "Game #"), ENT_QUOTES); //Just a string with the game name
$deckbuilderID = TryPOST("user", "");
$deckTestDeck = TryPOST("deckTestDeck", "");
$findMatchTicket = $visibility == "public" && $deckTestMode == "" ? substr(strval(TryPOST("findMatchTicket", "")), 0, 64) : ""; //From APIs/FindMatch.php when Find match hosts
$openHands = $visibility == "private" && filter_var(TryPOST("openHands", false), FILTER_VALIDATE_BOOLEAN) ? "openhands" : ""; //Teaching mode: both hands face up. A token, not "1": WriteGameFile does not truncate, so stale bytes can follow the last field

if ($favoriteDeckLink != 0) {
  $favDeckArr = explode("<fav>", $favoriteDeckLink);
  if (count($favDeckArr) == 1) $favoriteDeckLink = $favDeckArr[0];
  else {
    $favoriteDeckIndex = $favDeckArr[0];
    $favoriteDeckLink = $favDeckArr[1];
  }
}

session_start();

if (!isset($_SESSION["userid"])) {
  if (isset($_COOKIE["rememberMeToken"])) {
    loginFromCookie();
  }
}

$isShadowBanned = false;
if(isset($_SESSION["isBanned"])) $isShadowBanned = (intval($_SESSION["isBanned"]) == 1 ? true : false);
else if(isset($_SESSION["userid"])) $isShadowBanned = IsBanned($_SESSION["userid"]);
if(!$isShadowBanned) $isShadowBanned = IsIPBanned();

if ($visibility == "public" && $deckTestMode != "" && !isset($_SESSION["userid"])) {
  //Must be logged in to use matchmaking
  $response->error = "You must be logged in to create a public multiplayer game.";
  echo json_encode($response);
  exit;
}

if (isset($_SESSION["userid"])) {
  //Save game creation settings
  include_once '../includes/functions.inc.php';
  include_once '../includes/dbh.inc.php';
  if (isset($favoriteDeckIndex)) {
    ChangeSetting("", $SET_FavoriteDeckIndex, $favoriteDeckIndex, $_SESSION["userid"]);
  }
  ChangeSetting("", $SET_Format, FormatCode($format), $_SESSION["userid"]);
  $visibilitySetting = ($visibility == "public" ? 1 : ($visibility == "friends-only" ? 2 : 0));
  ChangeSetting("", $SET_GameVisibility, $visibilitySetting, $_SESSION["userid"]);
  if($deckbuilderID != "")
  {
    if(str_contains($decklink, "fabrary")) storeFabraryId($_SESSION["userid"], $deckbuilderID);
  }
}

session_write_close();

$gameName = GetGameCounter("../");


if ((!file_exists("../Games/$gameName")) && (mkdir("../Games/$gameName", 0700, true))) {
} else {
  $response->error = "Game file could not be created.";
  echo (json_encode($response));
  exit;
}

if($isShadowBanned) {
  if($format == "cc" || $format == "futurecc" || $format == "llcc" || $format == "openformatllcc" || $format == "openformatsage") $format = "shadowcc";
  else if($format == "compcc") $format = "shadowcompcc";
  else if($format == "compllcc") $format = "shadowcompllcc";
  else if($format == "blitz" || $format == "commoner") $format = "shadowblitz";
  else if($format == "futuresage" || $format == "sage" || $format == "compsage") $format = "shadowcompsage";
  else if($format == "gage") $format = "shadowgage";
}

$p1Data = [1];
$p2Data = [2];
$p1SideboardSubmitted = "0";
$p1EquipmentSubmitted = "0";
$p1IsAI = "0";
if ($deckTestMode != "") {
  $gameStatus = 2; //Choose first player - the human always wins the roll against a bot
  //The practice dummy has no deck size requirements, so it is allowed in every
  //format; open format is unrestricted, so every bot deck is allowed there.
  $soloDecks = [
    "Dummy" => ["Dummy.txt", null],
    "IraCC" => ["IraCC.txt", false],
    "FaiCC" => ["FaiCC.txt", false],
    "CindraCC" => ["CindraCC.txt", false],
    "HalaCC" => ["HalaCC.txt", false],
    "JarlCC" => ["JarlCC.txt", false],
    "LeviaCC" => ["LeviaCC.txt", false],
    "StarvoCC" => ["StarvoCC.txt", false],
    "BoltynCC" => ["BoltynCC.txt", false],
    "AuroraCC" => ["AuroraCC.txt", false],
    "FangCC" => ["FangCC.txt", false],
    "BriarSAGE" => ["BriarSAGE.txt", true],
    "BravoSAGE" => ["BravoSAGE.txt", true],
    "KayoSAGE" => ["KayoSAGE.txt", true],
    "DorintheaSAGE" => ["DorintheaSAGE.txt", true],
    "HalaSAGE" => ["HalaSAGE.txt", true],
    "FaiSAGE" => ["FaiSAGE.txt", true],
    "IraSAGE" => ["Ira.txt", true],
    "Ira" => ["IraCC.txt", false],
  ];
  $isSmallDeckFormat = str_contains($format, "sage") || str_contains($format, "blitz") || in_array($format, ["commoner", "clash", "draft", "sealed"]);
  $isOpenFormat = $format == "open";
  $selectedSoloDeck = $soloDecks[$deckTestDeck] ?? null;
  if ($selectedSoloDeck === null || ($selectedSoloDeck[1] !== null && !$isOpenFormat && $selectedSoloDeck[1] != $isSmallDeckFormat)) {
    $selectedSoloDeck = $soloDecks["Dummy"];
  }
  $opponentDeck = "../Assets/" . $selectedSoloDeck[0];
  copy($opponentDeck, "../Games/" . $gameName . "/p2Deck.txt");
  $p2SideboardSubmitted = "1";
  $p2EquipmentSubmitted = "1";
  $p2IsAI = "1";
} else {
  $gameStatus = 0; //Initial
  $p2SideboardSubmitted = "0";
  $p2EquipmentSubmitted = "0";
  $p2IsAI = "0";
}
$firstPlayerChooser = ($deckTestMode != "" ? "1" : "");
$firstPlayer = 1;
$p1Key = hash("sha256", rand() . rand());
$p2Key = hash("sha256", rand() . rand() . rand());
$p1uid = "-";
if($deckTestMode != "") $p2uid = "Practice Dummy";
else $p2uid = "-";
$p1DisplayName = "";
$p2DisplayName = "";
$p1id = "-";
$p2id = "-";
$hostIP = GetClientIP();
$gameGUID = GenerateGameGUID();

$filename = "../Games/" . $gameName . "/GameFile.txt";
$gameFileHandler = @fopen($filename, "w");
if ($gameFileHandler === false) {
  $response->error = "Game file could not be initialized.";
  echo json_encode($response);
  exit;
}
include "../MenuFiles/WriteGamefile.php";
WriteGameFile();

$filename = "../Games/" . $gameName . "/gamelog.txt";
$handler = @fopen($filename, "w");
if ($handler === false) {
  $response->error = "Game log could not be initialized.";
  echo json_encode($response);
  exit;
}
fclose($handler);

$currentTime = round(microtime(true) * 1000);
$cacheVisibility = ($visibility == "public" ? "1" : ($visibility == "friends-only" ? "2" : "0"));
WriteCache($gameName, 1 . "!" . $currentTime . "!" . $currentTime . "!0!-1!" . $currentTime . "!!!" . $cacheVisibility . "!0!0!0!" . FormatCode($format) . "!" . $gameStatus . "!0!0"); //Initialize SHMOP cache for this game

$playerID = 1;

include './JoinGame.php';
