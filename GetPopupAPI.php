<?php

session_start();
// CRITICAL: Capture session data immediately and release the lock
// PHP sessions use exclusive file locks - holding the lock during processing
// blocks all other requests from this user, causing session deadlock.
$sessionUserId = $_SESSION["userid"] ?? null;
// Release session lock before heavy processing
// Note: loginFromCookie() will re-acquire and release session if needed
session_write_close();

include "./Libraries/HTTPLibraries.php";

$gameName = isset($_GET["gameName"]) ? $_GET["gameName"] : "";
$playerID = isset($_GET["playerID"]) ? $_GET["playerID"] : "0";

// For profile settings (playerID == 0), allow gameName == 0
if ($playerID == 0) {
  // Profile settings request - skip game name validation
} else {
  // Normal game request - validate game name
  if (!IsGameNameValid($gameName)) {
    echo ("Invalid game name.");
    exit;
  }
}

$authKey = TryGet("authKey", "");
$popupType = isset($_GET["popupType"]) ? $_GET["popupType"] : "";
$chainLinkIndex = TryGet("index", "");

ob_start();
include_once "./Libraries/SHMOPLibraries.php";

// For profile settings, skip ParseGamestate
if ($playerID != 0) {
  include "./ParseGamestate.php";
}

include "./GameLogic.php";
include "./Libraries/UILibraries.php";
include "./Libraries/StatFunctions.php";
include "./Libraries/PlayerSettings.php";
include_once 'Assets/patreon-php-master/src/PatreonDictionary.php';
include "./GameTerms.php";
include "./HostFiles/Redirector.php";
include_once "./includes/dbh.inc.php";
include_once "./includes/functions.inc.php";
include_once "./Libraries/ValidationLibraries.php";
ob_end_clean();

function CanSpectateFinishedGame($gameName)
{
  include_once "./AccountFiles/AccountSessionAPI.php";
  include_once "./Libraries/FriendLibraries.php";
  if (!IsUserLoggedIn()) {
    ob_start();
    loginFromCookie();
    ob_end_clean();
  }
  $loggedIn = IsUserLoggedIn();
  $userId = $loggedIn ? LoggedInUser() : null;
  if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
  if (!$loggedIn || !is_numeric($userId)) return false;
  if (GetCachePiece($gameName, 9) === "1") return true;
  $gameFileLines = @file("./Games/" . $gameName . "/GameFile.txt", FILE_IGNORE_NEW_LINES);
  if ($gameFileLines === false || count($gameFileLines) < 11) return false;
  $friendSet = array_flip(GetUserFriendUsernames((int)$userId));
  return isset($friendSet[trim($gameFileLines[9])]) || isset($friendSet[trim($gameFileLines[10])]);
}

$requestedPopup = explode("-", $popupType)[0];
$gameOverStats = $requestedPopup === "myStatsPopup" && ($turn[0] ?? "") === "OVER";
if ($playerID == 1 || $playerID == 2) {
  if ($authKey === "" && isset($_COOKIE["lastAuthKey"])) $authKey = $_COOKIE["lastAuthKey"];
  $authorized = validateGameAuthKey($playerID, $authKey, $p1Key, $p2Key);
  if (!$authorized && $gameOverStats) {
    $authorized = validateGameAuthKey(1, $authKey, $p1Key, $p2Key)
      || validateGameAuthKey(2, $authKey, $p1Key, $p2Key)
      || CanSpectateFinishedGame($gameName);
  }
  if (!$authorized) {
    SetHeaders();
    http_response_code(403);
    echo json_encode(["error" => "Invalid Authkey"]);
    exit;
  }
}
$spectatorBlockedPopups = ["myDeckPopup" => true, "myStatsPopup" => true];
if ($playerID == 3 && isset($spectatorBlockedPopups[$requestedPopup])) {
  SetHeaders();
  http_response_code(403);
  echo json_encode(["error" => "Not available to spectators"]);
  exit;
}

if ($playerID == 3) {
  include_once "./AccountFiles/AccountSessionAPI.php";
  
  if (!IsUserLoggedIn()) {
      loginFromCookie();
      
      if (!IsUserLoggedIn()) {
          if (!isset($response)) {
              $response = new stdClass();
          }
          $response->error = "You must be logged in to spectate games";
          echo json_encode($response);
          exit;
      }
  }

  $sessionUserId = $_SESSION["userid"] ?? $sessionUserId;
  if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
}

// CORS etc *must* be set for all endpoints
SetHeaders();

$cardSize = 120;
$params = explode("-", $popupType);
$popupType = $params[0];
$profilePopup = $popupType === "mySettings";
if ($playerID == 0 && !$profilePopup) {
  http_response_code(400);
  echo json_encode(["error" => "A game popup requires a valid player ID."]);
  exit;
}

if ($playerID == 0 && $profilePopup) {
  include_once "./AccountFiles/AccountSessionAPI.php";
  IsUserLoggedIn();
  $sessionUserId = $_SESSION["userid"] ?? null;
  session_write_close();
}

$response = new stdClass();
switch ($popupType) {
  case "attackSummary":
    $totalPower = 0;
    $totalDefense = 0;
    $powerModifiers = [];
    $response->Cards = [];
    EvaluateCombatChain($totalPower, $totalDefense, $powerModifiers);
    $powerModifiersCount = count($powerModifiers);
    for ($i = 0; $i < $powerModifiersCount; $i += 2) {
      $bonus = $powerModifiers[$i + 1];
      if ($bonus == 0) continue;
      $rawId = $powerModifiers[$i];
      $dashPos = strpos($rawId, '-');
      $cardID = ExtractCardID($dashPos !== false ? substr($rawId, 0, $dashPos) : $rawId);
      $effectName = CardName($cardID);
      if ($effectName === "") {
        $effectName = $cardID;
        $cardID = "";
      }
      $response->Cards[] = ["Player" => $mainPlayer, "Name" => $effectName, "cardID" => $cardID, "modifier" => $bonus, "pitch" => PitchValue($cardID)];
    }
    $response->TotalAttack = $totalPower;
    $response->Effects = AttackEffectsObject(SerializeAttackEffects($totalPower, $powerModifiers));
    break;
  case "myPitchPopup":
    JSONPopup($response, $myPitch, PitchPieces());
    break;
  case "myDiscardPopup":
    JSONPopup($response, $myDiscard, DiscardPieces());
    break;
  case "myBanishPopup":
    JSONPopup($response, $myBanish, BanishPieces());
    break;
  case "myDeckPopup":
    JSONPopup($response, IsSharedDeckGame() ? GetDeck(1) : $myDeck, DeckPieces());
    break;
  case "myStatsPopup":
    if($turn[0] == "OVER") SetCachePiece($gameName, 14, 99);//$MGS_GameOver
    $opponentHero = (isset($theirCharacter) && count($theirCharacter) > 0) ? $theirCharacter[0] : "";
    $myDeckFile = "./Games/" . $gameName . "/p" . $playerID . "Deck.txt";
    $myDeckContents = file_exists($myDeckFile) ? file_get_contents($myDeckFile) : "";
    echo(SerializeGameResult($playerID, "", $myDeckContents, $gameName, $opponentHero, "", "", includeFullLog:true, forStatsScreen:true));
    exit;
  case "mySoulPopup":
    JSONPopup($response, $mySoul, SoulPieces());
    break;
  case "theirBanishPopup":
    JSONPopup($response, $theirBanish, BanishPieces());
    break;
  case "theirPitchPopup":
    JSONPopup($response, $theirPitch, PitchPieces());
    break;
  case "theirDiscardPopup":
    JSONPopup($response, $theirDiscard, DiscardPieces());
    break;
  case "theirSoulPopup":
    JSONPopup($response, $theirSoul, SoulPieces());
    break;
  case "chainLinkPopup":
    $popupIndex = intval(($chainLinkIndex ?? $params[1]));
    $response = ChainLinkObject($popupIndex);
    $index = $popupIndex * ChainLinkSummaryPieces();
    $response->TotalDamageDealt = $chainLinkSummary[$index] ?? 0;
    $response->TotalAttack = $chainLinkSummary[$index + 1] ?? 0;
    $response->DidItHit = (($chainLinkSummary[$index + 5] ?? 0) == 1)
      || (($chainLinkSummary[$index] ?? 0) > 0);
    $response->AttackingPlayerID = $mainPlayer;
    $response->Effects = AttackEffectsObject($chainLinkSummary[$index + 10] ?? "-");
    break;
  case "mySettings":
    global $SET_AlwaysHoldPriority, $SET_TryUI2, $SET_DarkMode, $SET_ManualMode, $SET_SkipARs, $SET_SkipDRs;
    global $SET_PassDRStep, $SET_AutotargetArcane, $SET_ColorblindMode, $SET_ShortcutAttackThreshold, $SET_EnableDynamicScaling, $SET_AutoPassTurn;
    global $SET_Mute, $SET_Cardback, $SET_IsPatron, $SET_MuteChat, $SET_DisableStats, $SET_CasterMode, $SET_StreamerMode, $SET_AlwaysShowCounters;
    global $SET_Playmat, $SET_AlwaysAllowUndo, $SET_DisableAltArts, $SET_ManualTunic, $SET_DisableFabInsights, $SET_DisableHeroIntro, $SET_MirroredBoardLayout, $SET_MirroredPlayerBoardLayout, $SET_HideHandFromFriends;
    global $SET_GemsOffByDefault, $SET_DisableHoldToAutoPass, $SET_ManualDynamo;
    global $SET_HideGamesFromFriends, $SET_AppearOffline;
    global $SET_DisableParticles, $SET_DisableCardTilt, $SET_TapToPreviewPlay, $SET_DisableEquipmentGemButtons;
    global $SET_CardSize, $SET_HoverImageSize, $SET_TransparencyIntensity, $SET_PlaymatIntensity;
    global $SET_ManualValda, $SET_AutoPitchForced, $SET_RequireYesNoAnswer, $SET_LandscapeTipSeen;
    global $SET_ReducedMotion, $SET_PromptTextSize, $SET_ChatTextSize;
    global $SET_SoundVolume, $SET_DisablePrioritySound, $SET_DisableShuffleSound, $SET_DisableHandReorderSound, $SET_DisablePlayerJoinedSound;
    global $SET_HideLogNoise, $SET_DisableEffectPopups, $SET_LeftHanded, $SET_DisablePitchAnimation;

    $response->Settings = [];
    
    // For profile settings (playerID == 0), load from database
    if ($playerID == 0 || $playerID == 3) {
      include_once "./includes/functions.inc.php";
      // Use captured session data (session already closed to prevent deadlock)
      $userID = $sessionUserId ?? "";
      $dbSettingsFlat = LoadSavedSettings($userID);
      
      // Convert flat array to associative array: [settingID => settingValue]
      $dbSettings = [];
      $dbSettingsFlatCount = count($dbSettingsFlat);
      for ($i = 0; $i < $dbSettingsFlatCount; $i += 2) {
        $dbSettings[$dbSettingsFlat[$i]] = $dbSettingsFlat[$i + 1];
      }
      
      // Using numeric IDs from ParseSettingsStringValueToIdInt
      AddSettingFromDB($response->Settings, "HoldPrioritySetting", 0, $dbSettings);
      AddSettingFromDB($response->Settings, "TryReactUI", 1, $dbSettings);
      AddSettingFromDB($response->Settings, "DarkMode", 2, $dbSettings);
      AddSettingFromDB($response->Settings, "ManualMode", 3, $dbSettings);
      AddSettingFromDB($response->Settings, "SkipARWindow", 4, $dbSettings);
      AddSettingFromDB($response->Settings, "SkipDRWindow", 5, $dbSettings);
      AddSettingFromDB($response->Settings, "AutoTargetOpponent", 7, $dbSettings);
      AddSettingFromDB($response->Settings, "ColorblindMode", 8, $dbSettings);
      AddSettingFromDB($response->Settings, "ShortcutAttackThreshold", 9, $dbSettings);
      AddSettingFromDB($response->Settings, "MuteSound", 11, $dbSettings);
      AddSettingFromDB($response->Settings, "CardBack", 12, $dbSettings);
      AddSettingFromDB($response->Settings, "IsPatron", 13, $dbSettings);
      AddSettingFromDB($response->Settings, "MuteChat", 14, $dbSettings);
      AddSettingFromDB($response->Settings, "DisableStats", 15, $dbSettings);
      AddSettingFromDB($response->Settings, "DisableAltArts", 26, $dbSettings);
      AddSettingFromDB($response->Settings, "IsCasterMode", 16, $dbSettings);
      AddSettingFromDB($response->Settings, "IsStreamerMode", 23, $dbSettings);
      AddSettingFromDB($response->Settings, "Playmat", 24, $dbSettings);
      AddSettingFromDB($response->Settings, "AlwaysAllowUndo", 25, $dbSettings);
      AddSettingFromDB($response->Settings, "ManualTunic", 27, $dbSettings);
      AddSettingFromDB($response->Settings, "DisableFabInsights", 28, $dbSettings);
      AddSettingFromDB($response->Settings, "DisableHeroIntro", 29, $dbSettings);
      AddSettingFromDB($response->Settings, "MirroredBoardLayout", 30, $dbSettings);
      AddSettingFromDB($response->Settings, "MirroredPlayerBoardLayout", 31, $dbSettings);
      AddSettingFromDB($response->Settings, "AlwaysShowCounters", 32, $dbSettings);
      AddSettingFromDB($response->Settings, "HideHandFromFriends", 33, $dbSettings);
      AddSettingFromDB($response->Settings, "GemsOffByDefault", 34, $dbSettings);
      AddSettingFromDB($response->Settings, "HideGamesFromFriends", 35, $dbSettings);
      AddSettingFromDB($response->Settings, "AppearOffline", 67, $dbSettings);
      AddSettingFromDB($response->Settings, "DisableHoldToAutoPass", 37, $dbSettings);
      AddSettingFromDB($response->Settings, "ManualDynamo", 38, $dbSettings);
      AddSettingFromDB($response->Settings, "DisableParticles", 39, $dbSettings);
      AddSettingFromDB($response->Settings, "DisableCardTilt", 40, $dbSettings);
      AddSettingFromDB($response->Settings, "TapToPreviewPlay", 41, $dbSettings);
      AddSettingFromDB($response->Settings, "DisableEquipmentGemButtons", 42, $dbSettings);
      AddSettingFromDB($response->Settings, "CardSize", 43, $dbSettings);
      AddSettingFromDB($response->Settings, "HoverImageSize", 44, $dbSettings);
      AddSettingFromDB($response->Settings, "TransparencyIntensity", 45, $dbSettings);
      AddSettingFromDB($response->Settings, "PlaymatIntensity", 46, $dbSettings);
      AddSettingFromDB($response->Settings, "ManualValda", 48, $dbSettings);
      AddSettingFromDB($response->Settings, "AutoPitchForced", 49, $dbSettings);
      AddSettingFromDB($response->Settings, "RequireYesNoAnswer", 50, $dbSettings);
      AddSettingFromDB($response->Settings, "LandscapeTipSeen", 51, $dbSettings);
      AddSettingFromDB($response->Settings, "ReducedMotion", 53, $dbSettings);
      AddSettingFromDB($response->Settings, "PromptTextSize", 54, $dbSettings);
      AddSettingFromDB($response->Settings, "ChatTextSize", 55, $dbSettings);
      AddSettingFromDB($response->Settings, "SoundVolume", 56, $dbSettings);
      AddSettingFromDB($response->Settings, "DisablePrioritySound", 57, $dbSettings);
      AddSettingFromDB($response->Settings, "DisableShuffleSound", 58, $dbSettings);
      AddSettingFromDB($response->Settings, "DisableHandReorderSound", 59, $dbSettings);
      AddSettingFromDB($response->Settings, "DisablePlayerJoinedSound", 60, $dbSettings);
      AddSettingFromDB($response->Settings, "HideLogNoise", 63, $dbSettings);
      AddSettingFromDB($response->Settings, "DisableEffectPopups", 65, $dbSettings);
      AddSettingFromDB($response->Settings, "LeftHanded", 66, $dbSettings);
      AddSettingFromDB($response->Settings, "DisablePitchAnimation", 68, $dbSettings);
    } else {
      // Normal game settings
      $playerSettings = GetSettings($playerID);
      AddSetting($response->Settings, "HoldPrioritySetting", $SET_AlwaysHoldPriority, $playerSettings);
      AddSetting($response->Settings, "TryReactUI", $SET_TryUI2, $playerSettings);
      AddSetting($response->Settings, "DarkMode", $SET_DarkMode, $playerSettings);
      AddSetting($response->Settings, "ManualMode", $SET_ManualMode, $playerSettings);
      AddSetting($response->Settings, "SkipARWindow", $SET_SkipARs, $playerSettings);
      AddSetting($response->Settings, "SkipDRWindow", $SET_SkipDRs, $playerSettings);
      AddSetting($response->Settings, "AutoPassTurn", $SET_AutoPassTurn, $playerSettings);
      AddSetting($response->Settings, "AutoTargetOpponent", $SET_AutotargetArcane, $playerSettings);
      AddSetting($response->Settings, "ColorblindMode", $SET_ColorblindMode, $playerSettings);
      AddSetting($response->Settings, "ShortcutAttackThreshold", $SET_ShortcutAttackThreshold, $playerSettings);
      AddSetting($response->Settings, "MuteSound", $SET_Mute, $playerSettings);
      AddSetting($response->Settings, "CardBack", $SET_Cardback, $playerSettings);
      AddSetting($response->Settings, "IsPatron", $SET_IsPatron, $playerSettings);
      AddSetting($response->Settings, "MuteChat", $SET_MuteChat, $playerSettings);
      AddSetting($response->Settings, "DisableStats", $SET_DisableStats, $playerSettings);
      AddSetting($response->Settings, "DisableAltArts", $SET_DisableAltArts, $playerSettings);
      AddSetting($response->Settings, "IsCasterMode", $SET_CasterMode, $playerSettings);
      AddSetting($response->Settings, "IsStreamerMode", $SET_StreamerMode, $playerSettings);
      AddSetting($response->Settings, "Playmat", $SET_Playmat, $playerSettings);
      AddSetting($response->Settings, "AlwaysAllowUndo", $SET_AlwaysAllowUndo, $playerSettings);
      AddSetting($response->Settings, "ManualTunic", $SET_ManualTunic, $playerSettings);
      AddSetting($response->Settings, "ManualDynamo", $SET_ManualDynamo, $playerSettings);
      AddSetting($response->Settings, "DisableFabInsights", $SET_DisableFabInsights, $playerSettings);
      AddSetting($response->Settings, "DisableHeroIntro", $SET_DisableHeroIntro, $playerSettings);
      AddSetting($response->Settings, "MirroredBoardLayout", $SET_MirroredBoardLayout, $playerSettings);
      AddSetting($response->Settings, "MirroredPlayerBoardLayout", $SET_MirroredPlayerBoardLayout, $playerSettings);
      AddSetting($response->Settings, "AlwaysShowCounters", $SET_AlwaysShowCounters, $playerSettings);
      AddSetting($response->Settings, "HideHandFromFriends", $SET_HideHandFromFriends, $playerSettings);
      AddSetting($response->Settings, "GemsOffByDefault", $SET_GemsOffByDefault, $playerSettings);
      AddSetting($response->Settings, "HideGamesFromFriends", $SET_HideGamesFromFriends, $playerSettings);
      AddSetting($response->Settings, "AppearOffline", $SET_AppearOffline, $playerSettings);
      $response->Settings[] = ["name" => "DisableHoldToAutoPass", "value" => (($playerSettings[$SET_DisableHoldToAutoPass] ?? "1") == "1") ? "1" : "0"];
      AddUnsetAwareSetting($response->Settings, "DisableParticles", $SET_DisableParticles, $playerSettings);
      AddUnsetAwareSetting($response->Settings, "DisableCardTilt", $SET_DisableCardTilt, $playerSettings);
      AddUnsetAwareSetting($response->Settings, "TapToPreviewPlay", $SET_TapToPreviewPlay, $playerSettings);
      AddUnsetAwareSetting($response->Settings, "DisableEquipmentGemButtons", $SET_DisableEquipmentGemButtons, $playerSettings);
      AddUnsetAwareSetting($response->Settings, "CardSize", $SET_CardSize, $playerSettings);
      AddUnsetAwareSetting($response->Settings, "HoverImageSize", $SET_HoverImageSize, $playerSettings);
      AddUnsetAwareSetting($response->Settings, "TransparencyIntensity", $SET_TransparencyIntensity, $playerSettings);
      AddUnsetAwareSetting($response->Settings, "PlaymatIntensity", $SET_PlaymatIntensity, $playerSettings);
      AddSetting($response->Settings, "ManualValda", $SET_ManualValda, $playerSettings);
      AddSetting($response->Settings, "AutoPitchForced", $SET_AutoPitchForced, $playerSettings);
      AddSetting($response->Settings, "RequireYesNoAnswer", $SET_RequireYesNoAnswer, $playerSettings);
      AddSetting($response->Settings, "LandscapeTipSeen", $SET_LandscapeTipSeen, $playerSettings);
      AddUnsetAwareSetting($response->Settings, "ReducedMotion", $SET_ReducedMotion, $playerSettings);
      AddUnsetAwareSetting($response->Settings, "PromptTextSize", $SET_PromptTextSize, $playerSettings);
      AddUnsetAwareSetting($response->Settings, "ChatTextSize", $SET_ChatTextSize, $playerSettings);
      AddUnsetAwareSetting($response->Settings, "SoundVolume", $SET_SoundVolume, $playerSettings);
      AddUnsetAwareSetting($response->Settings, "DisablePrioritySound", $SET_DisablePrioritySound, $playerSettings);
      AddUnsetAwareSetting($response->Settings, "DisableShuffleSound", $SET_DisableShuffleSound, $playerSettings);
      AddUnsetAwareSetting($response->Settings, "DisableHandReorderSound", $SET_DisableHandReorderSound, $playerSettings);
      AddUnsetAwareSetting($response->Settings, "DisablePlayerJoinedSound", $SET_DisablePlayerJoinedSound, $playerSettings);
      AddUnsetAwareSetting($response->Settings, "HideLogNoise", $SET_HideLogNoise, $playerSettings);
      AddUnsetAwareSetting($response->Settings, "DisableEffectPopups", $SET_DisableEffectPopups, $playerSettings);
      AddUnsetAwareSetting($response->Settings, "LeftHanded", $SET_LeftHanded, $playerSettings);
      AddUnsetAwareSetting($response->Settings, "DisablePitchAnimation", $SET_DisablePitchAnimation, $playerSettings);
      $response->isSpectatingEnabled = GetCachePiece($gameName, 9) == "1";
    }
    break;
  default:
    break;
}

echo json_encode($response);

function AddSettingFromDB(&$response, $name, $settingID, $dbSettings)
{
  $value = $dbSettings[$settingID] ?? null;
  $response[] = ["name" => $name, "value" => $value === null ? null : (string)$value];
}

function AddUnsetAwareSetting(&$response, $name, $setting, $preloadedSettings = null)
{
  global $playerID;
  $mySettings = ($preloadedSettings !== null) ? $preloadedSettings : GetSettings($playerID);
  $value = $mySettings[$setting] ?? null;
  $response[] = ["name" => $name, "value" => ($value === null || $value === "") ? null : (string)$value];
}

function AddSetting(&$response, $name, $setting, $preloadedSettings = null)
{
  global $playerID;
  $mySettings = ($preloadedSettings !== null) ? $preloadedSettings : GetSettings($playerID);
  // Use null coalesce to handle new settings that may not exist for existing players
  $response[] = ["name" => $name, "value" => $mySettings[$setting] ?? "0"];
}

function JSONPopup($response, $zone, $zonePieces)
{
  $response->cards = [];
  $zoneCount = count($zone);
  for($i=0; $i<$zoneCount; $i+=$zonePieces)
  {
    $response->cards[] = JSONRenderedCard($zone[$i]);
  }
}

function AttackEffectsObject($serialized)
{
  global $mainPlayer;
  if ($serialized == "-" || $serialized == "") return [];
  $effects = [];
  foreach (explode("|", $serialized) as $entry) {
    [$cardID, $modifier, $keywords] = explode(":", $entry);
    if ($cardID == "-") $cardID = "";
    $effects[] = [
      "Player"   => $mainPlayer,
      "modifier" => intval($modifier),
      "cardID"   => $cardID,
      "Name"     => CardName($cardID) ?: $cardID,
      "pitch"    => PitchValue($cardID),
      "type"     => CardType($cardID),
      "keywords" => $keywords == "" ? [] : explode("+", $keywords),
    ];
  }
  return $effects;
}

function ChainLinkObject($link)
{
  global $chainLinks, $chainLinkSummary, $mainPlayer, $defPlayer;
  $chainLink = new stdClass();
  $chainLink->Cards = [];
  if (!is_array($chainLinks) || empty($chainLinks[$link])) {
    return $chainLink;
  }
  $snapshotIndex = $link * ChainLinkSummaryPieces() + 9;
  $resolved = (isset($chainLinkSummary[$snapshotIndex]) && $chainLinkSummary[$snapshotIndex] !== "")
    ? explode(",", $chainLinkSummary[$snapshotIndex])
    : null;

  $linkCards = &$chainLinks[$link];
  $linkCount = count($linkCards);
  $linkPieces = ChainLinksPieces();
  $cardPos = 0;
  for ($i = 0; $i < $linkCount; $i += $linkPieces) {
    $cardId = $linkCards[$i];
    $cardOwner = $linkCards[$i + 1];
    if ($resolved !== null && isset($resolved[$cardPos])) {
      $modifier = intval($resolved[$cardPos]);
    } elseif ($cardOwner == $mainPlayer) {
      $modifier = CardType($cardId) !== "AR"
        ? PowerValue($cardId, $mainPlayer, "CC") + $linkCards[$i + 4]
        : PowerModifier($cardId);
    } else {
      $uid = $linkCards[$i + 8];
      $modifier = ($cardOwner == $defPlayer)
        ? ModifiedBlockValue($cardId, $defPlayer, "CC", "", $uid) + $linkCards[$i + 5]
        : 0;
    }
    $chainLink->Cards[] = [
      "Player"   => $cardOwner,
      "modifier" => $modifier,
      "cardID"   => $cardId,
      "Name"     => CardName($cardId),
      "pitch"    => PitchValue($cardId),
    ];
    ++$cardPos;
  }
  return $chainLink;
}
