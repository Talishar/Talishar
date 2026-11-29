<?php

include_once "../WriteLog.php";
include_once "../Libraries/HTTPLibraries.php";
include_once "../Libraries/CoreLibraries.php";
include_once "../Libraries/SHMOPLibraries.php";
include_once "../Libraries/BlockedUserLibraries.php";
include_once "../APIKeys/APIKeys.php";
include_once '../includes/functions.inc.php';
include_once '../includes/dbh.inc.php';
include_once "../AccountFiles/AccountSessionAPI.php";
include_once "../Libraries/FriendLibraries.php";
include_once "../Libraries/FormatCodes.php";
include_once "../includes/MatchupHelpers.php";
include_once "../includes/MetafyHelper.php";
include_once "../Assets/MetafyDictionary.php";
include_once "../Assets/patreon-php-master/src/PatreonDictionary.php";
include_once "../Libraries/CosmeticsLibrary.php";
include_once "../Libraries/DeckbuilderAltArts.php";

include_once "../Classes/Card.php";
// we only need to include unreleased sets, these includes can be removed whenever a set releases

include_once "../Classes/CardObjects/HVYCards.php"; //needed for windups
include_once "../Classes/CardObjects/OBKCards.php";
include_once "../Classes/CardObjects/AMGCards.php";
include_once "../Classes/CardObjects/MPBCards.php";
// promos for special formats
include_once "../Classes/CardObjects/LGSCards.php";


// GetMetafyTiersFromDatabase is defined in includes/MetafyHelper.php (included above)

if (!function_exists("SubtypeContains")) {
  function SubtypeContains($cardID, $subtype, $player = "")
  {
    $cardSubtype = CardSubtype($cardID);
    return DelimStringContains($cardSubtype, $subtype);
  }
}

if (!function_exists("TypeContains")) {
  function TypeContains($cardID, $type, $player = "")
  {
    $cardType = CardType($cardID);
    return DelimStringContains($cardType, $type);
  }
}

include_once __DIR__ . "/../Libraries/HeroPreference.php";

SetHeaders();

$response = new stdClass();

session_start();
if (!isset($gameName)) {
  $_POST = ReadJsonBody();
  if($_POST == NULL) {
    $response->error = "Parameters were not passed";
    echo json_encode($response);
    exit;
  }
  $gameName = $_POST["gameName"];
}
if (!IsGameNameValid($gameName)) {
  $response->error = "Invalid game name.";
  echo json_encode($response);
  exit;
}
if (!isset($playerID)) $playerID = intval($_POST["playerID"] ?? 0);
if (!isset($deck)) $deck = TryPOST("deck"); //This is for limited game modes (see JoinGameInput.php)
if (!isset($decklink)) $decklink = TryPOST("fabdb", ""); //Deck builder decklink
if (!isset($decksToTry)) $decksToTry = TryPOST("decksToTry"); //This is only used if there's no favorite deck or decklink. 1 = ira
if (!isset($favoriteDeck)) $favoriteDeck = TryPOST("favoriteDeck", false); //Set this to true to save the provided deck link to your favorites
if (!isset($favoriteDeckLink)) $favoriteDeckLink = TryPOST("favoriteDecks", "0"); //This one is kind of weird. It's the favorite deck index, then the string "<fav>" then the favorite deck link

if ($favoriteDeckLink != "0" && str_contains($favoriteDeckLink, "<fav>")) {
  $favDeckArr = explode("<fav>", $favoriteDeckLink);
  $favoriteDeckLink = $favDeckArr[count($favDeckArr) - 1];
}

if (!isset($matchup)) $matchup = TryPOST("matchup", ""); //The matchup link
$forceBaseDeckRefresh = ($matchup === "__base__");
if ($forceBaseDeckRefresh) $matchup = "";
$changeDeck = filter_var(TryPOST("changeDeck", false), FILTER_VALIDATE_BOOLEAN);
if ($changeDeck) $matchup = "";
$starterDeck = false;

if ($changeDeck && $playerID != 1 && $playerID != 2) {
  $response->error = "Only seated players can change decks.";
  echo json_encode($response);
  exit;
}

// forceBaseDeckRefresh and changeDeck are only valid for a player who is already in the lobby.
if (($forceBaseDeckRefresh || $changeDeck) && GetCachePiece($gameName, $playerID + 6) == "") {
  $response->error = "No active session to refresh.";
  echo json_encode($response);
  exit;
}

if ($changeDeck && $decklink == "" && $favoriteDeckLink == "0") {
  $response->error = "Choose a deck to switch to.";
  echo json_encode($response);
  exit;
}

if ($matchup == "" && !$forceBaseDeckRefresh && !$changeDeck && GetCachePiece($gameName, $playerID + 6) != "") {
  $response->error = "Another player has already joined the game.";
  echo json_encode($response);
  exit;
}

if ($decklink == "" && $deck == "" && $favoriteDeckLink == "0") {
  $starterDeck = true;
  switch ($decksToTry) {
    case '1':
      $decklink = "https://fabrary.net/decks/01GJG7Z4WGWSZ95FY74KX4M557";
      break;
    default:
      $decklink = "https://fabrary.net/decks/01GJG7Z4WGWSZ95FY74KX4M557";
      break;
  }
}

$preconDecklinks = [
  "https://fabrary.net/decks/01JRH0631MH5A9JPVGTP3TKJXN", //maxx
  "https://fabrary.net/decks/01JN2DEG4X2V8DVMCWFBWQTTSC", //aurora
  "https://fabrary.net/decks/01JCPPENK52DTRBJZMWQF8S0X2", //jarl
  "https://fabrary.net/decks/01J9822H5PANJAFQVMC4TPK4Z1", //dio
  "https://fabrary.net/decks/01J3GKKSTM773CW7BG3RRJ5FJH", //azalea
  "https://fabrary.net/decks/01J202NH0RG8S0V8WXH1FWB2AH", //boltyn
  "https://fabrary.net/decks/01HWNCK2BYPVKK6701052YYXMZ", //kayo
  "https://fabrary.net/decks/01JVYZ0NCHP49HAP40C23P14E3", //gravy
  "https://fabrary.net/decks/01JZ97KZ5TQV8E0FYMAM0XVNX7", //ira
  "https://fabrary.net/decks/01K4XX1ERKXRYW8XHWE9BTAS4W", //pleiades
  "https://fabrary.net/decks/01K74RSFG9RTVPVN534DZPJJNQ", //rhinar
  "https://fabrary.net/decks/01K74RXDPRPJT9YWGFVAPHECDF", //slippy
  "https://fabrary.net/decks/01KNHHE1MY39BC4PXYXMTJVT1M", //hala
  "https://fabrary.net/decks/01KREWW7RJS0GZ2PCCD4BM47QY", //zyggy
  "https://fabrary.net/decks/01KP7ZJNFZZD8YNGP438FT8SFG", //olympia
  "https://fabrary.net/decks/01KXQF1YZHCHP2KAMDBS5WC5Q9", //malice
  "https://fabrary.net/decks/01M01B0MCJRZHMDRFZNBCT1B1J", //dr. mortimer
];

if ($favoriteDeckLink != "0" && $decklink == "") $decklink = $favoriteDeckLink;

include "../HostFiles/Redirector.php";
include "../CardDictionary.php";
if (!file_exists("../Games/" . $gameName . "/GameFile.txt")) {
  $response->error = "This lobby no longer exists.";
  echo json_encode($response);
  exit;
}
include "./APIParseGamefile.php";
include "../MenuFiles/WriteGamefile.php";

include_once "../Libraries/RematchLibraries.php";

if ($changeDeck) {
  include_once "../Libraries/ValidationLibraries.php";
  $changeDeckAuthKey = TryPOST("authKey", "");
  if ($changeDeckAuthKey === "") $changeDeckAuthKey = $_SESSION["p" . $playerID . "AuthKey"] ?? "";
  if (!validateGameAuthKey($playerID, $changeDeckAuthKey, $p1Key, $p2Key)) {
    $response->error = "Authentication failed";
    echo json_encode($response);
    exit;
  }
  if (!file_exists(RematchLobbyMarkerPath($gameName, "../"))) {
    $response->error = "Decks can only be changed in a rematch.";
    echo json_encode($response);
    exit;
  }
  if ($gameStatus >= $MGS_GameStarted || ($p1EquipmentSubmitted == "1" && $p2EquipmentSubmitted == "1")) {
    $response->error = "Decks can only be changed before both players lock in their arena.";
    echo json_encode($response);
    exit;
  }
  if ($playerID == 1) {
    $p1Matchups = [];
    $p1deckbuilderID = "";
  } else {
    $p2Matchups = [];
    $p2deckbuilderID = "";
  }
}

$joinerName = ($_SESSION["useruid"] ?? "Player 2");
if (isset($_SESSION["userid"])) LogIPHistory($_SESSION["userid"]);
 if ($playerID == 3 && $joinerName == "starmorgs" || ($p1uid == "zeni" || $p1uid == "rkhalid890") && $joinerName == "starmorgs" || $p1uid == "starmorgs" && ($joinerName == "zeni" || $joinerName == "rkhalid890")) {
   $response->error = "Unable to join this game.";
   WriteGameFile();
   echo json_encode($response);
   exit;
 }

 // Refuse the join if either player has blocked the other
 if ($playerID == 2 && !$forceBaseDeckRefresh && !$changeDeck && IsUserLoggedIn() && IsBlockedEitherWay(LoggedInUser(), $p1id)) {
   $response->error = "Unable to join this game.";
   WriteGameFile();
   echo json_encode($response);
   exit;
 }

 if ($playerID == 2 && !$forceBaseDeckRefresh && !$changeDeck && !str_starts_with($format ?? "", "shadow") && IsIPBanned()) {
   $response->error = "Unable to join this game.";
   WriteGameFile();
   echo json_encode($response);
   exit;
 }

 // Block a recently kicked player from immediately rejoining
 if ($playerID == 2 && WasKickedFromLobby($gameName, $joinerName)) {
   $response->error = "You were kicked from this lobby.";
   echo json_encode($response);
   exit;
 }

 if ($matchup == "" && !$forceBaseDeckRefresh && !$changeDeck && $playerID == 2 && $gameStatus >= $MGS_Player2Joined) {
   if ($gameStatus >= $MGS_GameStarted) {
     $response->gameStarted = true;
   }
   else {
     $response->error = "Another player has already joined the game.";
   }
   WriteGameFile();
   echo json_encode($response);
   exit;
 }

 $deckLoaded = false;

 if ($decklink != "") {
   if ($playerID == 1)
     $p1DeckLink = $decklink;
   else if ($playerID == 2)
     $p2DeckLink = $decklink;
   $deckAltArts = [];
   $curl = curl_init();
   $isFaBDB = str_contains($decklink, "fabdb");
   $isFaBMeta = str_contains($decklink, "fabmeta");
   $isFaBTCGMeta = str_contains($decklink, "fabtcgmeta");
   $isFaBBazaar = IsFaBBazaarHostLink($decklink);
   $isGradely = str_contains($decklink, "gradely.io");
   if ($isFaBDB) {
     $decklinkArr = explode("/", $decklink);
     $slug = $decklinkArr[count($decklinkArr) - 1];
     $apiLink = "https://api.fabdb.net/decks/" . $slug;
   }
   else if ($isFaBTCGMeta) {
     $parsedUrl = parse_url($decklink);
     parse_str($parsedUrl['query'] ?? "-", $queryParams);
     $deckId = $queryParams['deckName'] ?? $queryParams['deckId'] ?? '';
     $apiLink = "https://api.fabtcgmeta.com/api/talishar/deck/" . rawurlencode($deckId);
   }
   else if ($isGradely) {
     if (!preg_match('~gradely\.io/decks/(public|precon|tournament)/([\w-]+)/?(?:[?#\s]|$)~', $decklink, $matches)) {
       $response->error = "Invalid Gradely deck URL format. Expected a community, precon or tournament deck link, e.g. https://gradely.io/decks/public/DECK_ID";
       echo (json_encode($response));
       exit;
     }
     $apiLink = "https://api.gradely.io/api/v1/decks/" . $matches[1] . "/" . $matches[2] . "/export?format=talishar";
   }
   else if ($isFaBBazaar) {
     $deckId = ExtractFaBBazaarDeckId($decklink);
     if ($deckId === '') {
       $response->error = "Invalid FaB Bazaar deck URL format. Expected: https://fabbazaar.app/decks/DECK_ID";
       echo (json_encode($response));
       exit;
     }
     $headers = array(
       "x-api-key: " . $FaBBazaarKey,
       "Content-Type: application/json",
       "User-Agent: Talishar"
     );
     curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);
     $apiLink = "https://fabbazaar.app/api/decks/" . $deckId . "/talishar";
     if ($matchup != "") $apiLink .= "?matchupId=" . $matchup;
   }
   else if (str_contains($decklink, "fabrary")) {
     $headers = [
       "x-api-key: " . $FaBraryKey,
       "Content-Type: application/json",
     ];
     curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);
     $decklinkArr = explode("/", $decklink);
     $decklinkArr = explode("?", $decklinkArr[count($decklinkArr) - 1]);
     $slug = $decklinkArr[0];
     $apiLink = "https://atofkpq0x8.execute-api.us-east-2.amazonaws.com/prod/v1/decks/" . $slug;
     if ($matchup != "")
       $apiLink .= "?matchupId=" . $matchup;
   }
   else {
     $decklinkArr = explode("/", $decklink);
     $slug = $decklinkArr[count($decklinkArr) - 1];
     $apiLink = "https://api.fabmeta.net/deck/" . $slug;
   }
   $response->apiLink = $apiLink;
   curl_setopt($curl, CURLOPT_URL, $apiLink);
   curl_setopt($curl, CURLOPT_RETURNTRANSFER, 1);
   $apiDeck = curl_exec($curl);
   $apiInfo = curl_getinfo($curl);
   curl_close($curl);

   if ($apiDeck === FALSE) {
     WriteGameFile();
     if (is_array($decklink))
       $response->error = "Deckbuilder API for this deck returns no data: " . implode("/", $decklink);
     else
       $response->error = "Deckbuilder API for this deck returns no data: " . $decklink;
     echo json_encode($response);
     exit;
   }
   $deckObj = json_decode($apiDeck);
   if ($isGradely) {
     $httpCode = $apiInfo['http_code'];
     if ($httpCode != 200) {
       if ($httpCode == 404) $response->error = "Deck not found on Gradely. The deck may be private, unpublished or deleted, or the URL is incorrect.";
       else if ($httpCode == 400) $response->error = "Only Flesh and Blood decks can be loaded from Gradely.";
       else if ($httpCode >= 500) $response->error = "Gradely could not load this deck right now. Please try again in a minute.";
       else $response->error = "Could not load deck from Gradely: " . ($deckObj->error->message ?? "HTTP " . $httpCode);
       echo (json_encode($response));
       die();
     }
     $deckObj = json_decode($deckObj->data->content ?? "null");
   }
   if ($apiInfo['http_code'] == 401 && $isFaBBazaar) {
     $response->error = "API UNAUTHORIZED! FaB Bazaar API key is missing. Contact site administrator.";
     echo (json_encode($response));
     die();
   } elseif ($apiInfo['http_code'] == 404 && $isFaBBazaar) {
     $response->error = "Deck not found on FaB Bazaar. The deck may be private, deleted, or the URL is incorrect.";
     echo (json_encode($response));
     die();
   } elseif ($apiInfo['http_code'] == 429 && $isFaBBazaar) {
     $response->error = "FaB Bazaar rate limit exceeded. Please wait a minute and try again.";
     echo (json_encode($response));
     die();
   }
   // if has message forbidden error out.
   if ($apiInfo['http_code'] == 403) {
     $response->error = "API FORBIDDEN! Invalid or missing token to access API: " . $apiLink . " The response from the deck hosting service was: " . $apiDeck;
     echo json_encode($response);
     die();
   }
   if ($deckObj == null) {
     $response->error = 'Deck object is null. Failed to retrieve deck from API.';
     echo json_encode($response);
     exit;
   }
   if (!isset($deckObj->{'name'})) {
     $response->error = 'Deck is invalid. Failed to retrieve deck from API.';
     echo json_encode($response);
     exit;
   }
   $deckName = $deckObj->{'name'};
   if (str_contains($decklink, "fabrary")) {
     $deckPins = GetDeckbuilderPins($deckObj);
     if (count($deckPins) > 0) {
       $deckAltArts = GetEntitledDeckbuilderAltArts($deckPins, GetUserAltArtEntitlements($_SESSION["useruid"] ?? ""));
     }
   }
   if (isset($deckObj->{'matchups'})) {
     $matchups = $deckObj->{'matchups'};
     // Transform matchups to standardize turn order preferences
     $matchups = TransformMatchupsWithTurnOrder($matchups);
     if ($playerID == 1)
       $p1Matchups = $matchups;
     else if ($playerID == 2)
       $p2Matchups = $matchups;
   }
   $deckFormat = (isset($deckObj->{'format'}) ? $deckObj->{'format'} : "");
   $cards = $deckObj->{'cards'};
   $deckCards = "";
   $sideboardCards = "";
   $headSideboard = "";
   $chestSideboard = "";
   $armsSideboard = "";
   $legsSideboard = "";
   $offhandSideboard = "";
   $quiverSideboard = "";
   $modularSideboard = "";
   $unsupportedCards = "";
   $bannedCard = "";
   $restrictedCard = "";
   $isDeckLegal = "";
   $bannedCardList = [];
   $restrictedCardList = [];
   $extraCopyCardList = [];
   $character = "";
   $head = "";
   $chest = "";
   $arms = "";
   $legs = "";
   $offhand = "";
   $quiver = "";
   $weapon1 = "";
   $weapon2 = "";
   $weaponSideboard = "";
   $totalCards = 0;
   $orderedSets = ["WTR", "ARC", "CRU", "MON", "ELE", "EVR", "UPR", "DYN", "OUT", "DTD", "TCC", "EVO", "HVY",
                   "MST", "AKO", "ASB", "ROS", "AAZ", "TER", "AUR", "AIO", "AJV", "HNT", "ARK", "AST", "AMX",
                   "HER", "SEA", "AGB", "MPG", "ASR", "APR", "AVS", "BDD", "SMP", "SUP", "APS", "PEN", "AHA",
                   "OMN", "AZS", "MPW", "DDD", "AOL"];

   if (is_countable($cards)) {
     $cardCount = count($cards);
     // need to get the character first to check legality
     for ($i = 0; $i < $cardCount; ++$i) {
       $id = GetCardId($cards[$i], $isFaBDB, $isFaBMeta, $orderedSets);
       if (TypeContains($id, "C")) { $character = $id; break; }
     }

     // Check the lobby's hero preference restriction as soon as we know the hero
     if ($playerID == 2 && !$forceBaseDeckRefresh && $matchup === "" && $visibility === "public" && $character != "") {
       $preferenceError = CheckHeroPreference($character, $gameDescription);
       if ($preferenceError !== null) {
         $response->error = $preferenceError;
         echo json_encode($response);
         exit;
       }
     }

     for ($i = 0; $i < $cardCount; ++$i) {
       $count = $cards[$i]->{'total'};
       $numSideboard = (isset($cards[$i]->{'sideboardTotal'}) ? $cards[$i]->{'sideboardTotal'} : 0);
       $id = GetCardId($cards[$i], $isFaBDB, $isFaBMeta, $orderedSets);
       if ($id == "" && isset($cards[$i]->{'cardIdentifier'})) {
         $id = $cards[$i]->{'cardIdentifier'};
       }
       if ($id == "")
         continue;
      if($id == "goldfin_harpoon") $id = "goldfin_harpoon_yellow";
       ProcessCard($id, $count, $numSideboard, $isFaBDB, $totalCards, $modularSideboard, $unsupportedCards, $character, $weapon1, $weapon2, $weaponSideboard, $head, $headSideboard, $chest, $chestSideboard, $arms, $armsSideboard, $legs, $legsSideboard, $offhand, $offhandSideboard, $quiver, $quiverSideboard, $deckCards, $sideboardCards, $format);

       $cardName = CardName($id);
       $pitchVal = PitchValue($id);
       $cardLabel = $pitchVal > 0 ? $cardName . " (" . $pitchVal . ")" : $cardName;
       $cardEntry = ["id" => $id, "name" => $cardName, "pitch" => $pitchVal];

       if (IsCardBanned($id, $format, $character) && $format != "draft") {
         if ($bannedCard != "") $bannedCard .= ", ";
         $bannedCard .= $cardLabel;
         $bannedCardList[$id] = $cardEntry;
       }
       if (!isCardLegalinHero($id, $character, $format)) {
         if ($bannedCard != "") $bannedCard .= ", ";
         $bannedCard .= $cardLabel;
         $bannedCardList[$id] = $cardEntry;
       }

       // Track the count of each card ID
       if (!isset($cardCounts[$id])) $cardCounts[$id] = 0;
       if (!isset($cardNameCounts[$cardName])) $cardNameCounts[$cardName] = 0;
       $cardCounts[$id] += $count;
       $cardNameCounts[$cardName] += $count;
       if (isCardRestricted($cardName, $format, $cardNameCounts[$cardName])) {
         if ($restrictedCard != "") $restrictedCard .= ", ";
         $restrictedCard .= $cardLabel;
         $restrictedCardList[$id] = $cardEntry;
       }

       if ($character != "brevant_civic_protector" && $id != "chivalry_blue") { //Exclude Brevant and Chivalry
         // Deck Check to make sure players don't run more than 2 copies of cards in Young Hero formats
         if (($format == "clash" || $format == "sage" || $format == "compsage" || $format == "futuresage") && $cardCounts[$id] > 2 && !hasUnlimited($id)) {
           if ($isDeckLegal != "") $isDeckLegal .= ", ";
           $isDeckLegal .= $cardLabel;
           $extraCopyCardList[$id] = $cardEntry;
         }
         // Deck Check for singleton blitz
         elseif ($format == "blitz" && !hasUnlimited($id) && $cardCounts[$id] > 1) {
           if ($isDeckLegal != "") $isDeckLegal .= ", ";
           $isDeckLegal .= $cardLabel;
           $extraCopyCardList[$id] = $cardEntry;
         }
       }
       // Deck Check to make sure players don't run more than 3 copies of cards in Classic Constructed formats
       if (($format == "cc" || $format == "compcc" || $format == "llcc" || $format == "compllcc" || $format == "futurecc" || $format == "futurell" || $format == "gage") && $cardCounts[$id] > 3 && !hasUnlimited($id)) {
         if ($isDeckLegal != "") $isDeckLegal .= ", ";
         $isDeckLegal .= $cardLabel;
         $extraCopyCardList[$id] = $cardEntry;
       }
       if ($format != "draft" && $format != "open" && hasLegendary($id) && $cardCounts[$id] > 1) {
         if ($isDeckLegal != "") $isDeckLegal .= ", ";
         $isDeckLegal .= $cardLabel;
         $extraCopyCardList[$id] = $cardEntry;
       }
     }
     $deckLoaded = true;
   }

   if (!$deckLoaded) {
     $response->error = "⚠️ Error retrieving deck. Decklist link invalid.";
     echo json_encode($response);
     exit;
   }

   if ($playerID == 1)
     $p1DeckAltArts = $deckAltArts;
   else if ($playerID == 2)
     $p2DeckAltArts = $deckAltArts;

   if (SubtypeContains($character, "Young") && ($format == "cc" || $format == "compcc" || $format == "futurecc" || $format == "gage")) {
     $response->error = "⚠️ Young heroes are not legal in " . FormatDisplayName($format) . ": Young - " . CardName($character) . ".";
     echo json_encode($response);
     exit;
    }

    if (!SubtypeContains($character, "Young") && ($format == "blitz" || $format == "clash" || $format == "sage" || $format == "compsage" || $format == "futuresage" || $format == "draft")) {
      $response->error = "⚠️ Adult heroes are not legal in " . FormatDisplayName($format) . ": " . CardName($character) . ".";
      echo json_encode($response);
      exit;
    }

   if ($isDeckLegal != "") {
     $response->error = "⚠️ The deck isn't legal because it contains extra copies of the following cards: " . $isDeckLegal . ".";
     $response->errorCards = array_values($extraCopyCardList);
     echo json_encode($response);
     exit;
   }

   if ($unsupportedCards != "") {
     $response->error = "⚠️ The following cards are not yet supported: " . $unsupportedCards . ".";
     echo json_encode($response);
     exit;
   }

    if ($bannedCard != "") {
      $response->error = "⚠️ The following cards are not legal in " . FormatDisplayName($format) . ": " . $bannedCard . ".";
      $response->errorCards = array_values($bannedCardList);
      echo json_encode($response);
      exit;
    }

    if ($restrictedCard != "") {
      $response->error = "⚠️ The following cards are restricted to up to 1 copy in " . FormatDisplayName($format) . ": " . $restrictedCard . ".";
      $response->errorCards = array_values($restrictedCardList);
      echo json_encode($response);
      exit;
   }

   if ($totalCards < 60 && ($format == "cc" || $format == "compcc" || $format == "llcc" || $format == "compllcc" || $format == "futurecc" || $format == "futurell" || $format == "gage")) {
     $response->error = "⚠️ The deck link you have entered has too few cards (" . $totalCards . ") and is likely for the blitz/commoner format. Please double-check your decklist link and try again.";
     echo json_encode($response);
     exit;
   }

   if (($totalCards < 40 || $totalCards > 52) && ($format == "blitz" || $format == "commoner" || $format == "clash")) {
     $response->error = "⚠️ The deck link you have entered does not have 40 cards (" . $totalCards . ") and is likely for CC. Please double-check your decklist link and try again.";
     echo json_encode($response);
     exit;
   }

   if (($totalCards < 40 || $totalCards > 55) && ($format == "sage" || $format == "compsage" || $format == "futuresage")) {
     $response->error = "⚠️ The deck link you have entered does not have 40 cards (" . $totalCards . ") and is likely for CC. Please double-check your decklist link and try again.";
     echo json_encode($response);
     exit;
   }

   if ($totalCards > 80 && ($format == "cc" || $format == "compcc" || $format == "llcc" || $format == "compllcc" || $format == "futurecc" || $format == "futurell")) {
     $response->error = "⚠️ The deck link you have entered has too many cards (" . $totalCards . "). Please double-check your decklist link and try again.";
     echo json_encode($response);
     exit;
   }

   if ($format == "precon" && !in_array($decklink, $preconDecklinks)) {
     $response->error = "⚠️ Please use an armory deck from Fabrary";
     echo json_encode($response);
     exit;
   }

   FitStartingHands($character, $weapon1, $weapon2, $offhand, $weaponSideboard, $offhandSideboard);

   //We have the decklist, now write to file
   $filename ="../Games/" . $gameName . "/p" . $playerID . "Deck.txt";
   $origFilename = "../Games/" . $gameName . "/p" . $playerID . "DeckOrig.txt";

   $arenaLocked = ($p1EquipmentSubmitted == "1" && $p2EquipmentSubmitted == "1");
   $lockedCharString = "";
   if ($arenaLocked && file_exists($filename)) {
     $lockedHandler = @fopen($filename, "r");
     if ($lockedHandler !== false) {
       $lockedCharString = trim((string)fgets($lockedHandler));
       fclose($lockedHandler);
     }
   }

   // Ensure any old deck files are removed before writing new ones
   if (file_exists($filename))
     unlink($filename);
   if (file_exists($origFilename))
     unlink($origFilename);

   $deckFile = fopen($filename, "w");
   $charString = $character;
   if ($weapon1 != "")
     $charString .= " " . $weapon1;
   if ($weapon2 != "")
     $charString .= " " . $weapon2;
   if ($offhand != "")
     $charString .= " " . $offhand;
   if ($quiver != "")
     $charString .= " " . $quiver;
   if ($head != "")
     $charString .= " " . $head;
   if ($chest != "")
     $charString .= " " . $chest;
   if ($arms != "")
     $charString .= " " . $arms;
   if ($legs != "")
     $charString .= " " . $legs;
   if ($lockedCharString !== "") $charString = $lockedCharString;
   fwrite($deckFile, $charString . "\r\n");
   fwrite($deckFile, $deckCards . "\r\n");
   fwrite($deckFile, $headSideboard . "\r\n");
   fwrite($deckFile, $chestSideboard . "\r\n");
   fwrite($deckFile, $armsSideboard . "\r\n");
   fwrite($deckFile, $legsSideboard . "\r\n");
   fwrite($deckFile, $offhandSideboard . "\r\n");
   fwrite($deckFile, $weaponSideboard . "\r\n");
   fwrite($deckFile, $sideboardCards . "\r\n");
   fwrite($deckFile, $quiverSideboard . "\r\n");
   fwrite($deckFile, $modularSideboard);
   fclose($deckFile);
   copy($filename, "../Games/" . $gameName . "/p" . $playerID . "DeckOrig.txt");

   if (isset($_SESSION["userid"])) {
     include_once '../includes/functions.inc.php';
     include_once "../includes/dbh.inc.php";
     $deckbuilderID = GetDeckBuilderId($_SESSION["userid"], $decklink);
     if ($deckbuilderID != "") {
       if ($playerID == 1)
         $p1deckbuilderID = $deckbuilderID;
       else
         $p2deckbuilderID = $deckbuilderID;
     }
   }

   if ($favoriteDeck && isset($_SESSION["userid"])) {
     //Save deck
     include_once '../includes/functions.inc.php';
     include_once "../includes/dbh.inc.php";
     addFavoriteDeck($_SESSION["userid"], $decklink, $deckName, SetID($character), $deckFormat);
   }
 }

 if (!isset($character) || $character == "") {
   $response->error = "There is no character. Something went wrong with parsing your deck.";
   echo json_encode($response);
   exit;
 }

 if ($changeDeck) {
   $otherPlayer = ($playerID == 1 ? 2 : 1);
   $otherIsAI = ($otherPlayer == 1 ? $p1IsAI : $p2IsAI) == "1";
   if ($playerID == 1) {
     $p1SideboardSubmitted = "0";
     $p1EquipmentSubmitted = "0";
     if (!$otherIsAI) $p2EquipmentSubmitted = "0";
   } else {
     $p2SideboardSubmitted = "0";
     $p2EquipmentSubmitted = "0";
     if (!$otherIsAI) $p1EquipmentSubmitted = "0";
   }
   WriteGameFile();
   SetCachePieces($gameName, [$playerID + 6 => TruncateHeroName($character)]);
   WriteLog("🔄 Player $playerID changed decks to " . CardName($character) . ".", path: "../");
   GamestateUpdated($gameName);
   session_write_close();
   $response->message = "success";
   $response->gameName = $gameName;
   $response->playerID = $playerID;
   $response->hero = $character;
   echo json_encode($response);
   exit;
 }

 if ($matchup == "") {
   if ($playerID == 2) {

     if (!$forceBaseDeckRefresh) {
       $p2LockPath = "../Games/" . $gameName . "/p2join.lock";
       $p2LH = @fopen($p2LockPath, 'c');
       if ($p2LH) flock($p2LH, LOCK_EX);
       $slotValue = GetCachePiece($gameName, $playerID + 6);
       if ($slotValue != "") {
         if ($p2LH) { flock($p2LH, LOCK_UN); fclose($p2LH); }
         if ($gameStatus >= $MGS_GameStarted) {
           $response->gameStarted = true;
         } else {
           $response->error = "Another player has already joined the game.";
         }
         WriteGameFile();
         echo json_encode($response);
         exit;
       }
       SetCachePiece($gameName, $playerID + 6, "joining");
       if ($p2LH) { flock($p2LH, LOCK_UN); fclose($p2LH); }
       $rematchMarker = RematchLobbyMarkerPath($gameName, "../");
       if (file_exists($rematchMarker)) unlink($rematchMarker);
     }

     $p2uid = ($_SESSION["useruid"] ?? "Player 2");
     $p2id = ($_SESSION["userid"] ?? "");
     $p2DisplayName = ($_SESSION["displayName"] ?? "") !== "" ? $_SESSION["displayName"] : $p2uid;
     $p2ContentCreatorID = ($_SESSION["patreonEnum"] ?? "");
     $p2MetafyTiers = GetMetafyTiersFromDatabase($p2uid);
     $p2MetafyCommunities = GetMetafyCommunitiesFromDatabase($p2uid);
     $p2IsPatron = (($_SESSION["isPatron"] ?? false) || ($_SESSION["isPvtVoidPatron"] ?? false) || IsTalisharMetafySupporter($p2MetafyCommunities) ? "1" : "");

     $gameStatus = $MGS_Player2Joined;
     if (file_exists("../Games/" . $gameName . "/gamestate.txt"))
       unlink("../Games/" . $gameName . "/gamestate.txt");

     $firstPlayerChooser = 1;
     $p1roll = 0;
     $p2roll = 0;
     $tries = 10;

     // Create a fresh gamelog file to clear old messages
     $gamelogPath = "../Games/" . $gameName . "/gamelog.txt";
     file_put_contents($gamelogPath, "");

     if (intval(GetCachePiece($gameName, 11)) >= 3) {
       WriteLog("⚠️ This lobby was hidden due to inactivity. If you have connection issues, try creating a new game.", path: "../");
     }

    if (ShouldSkipRustCountersForSupporterGame($p1IsPatron, $p2IsPatron)) {
      WriteLog("No rust counters were accrued because this game includes a Talishar supporter ❤️", highlight:true, path: "../", highlightColor: "green");
    }
    elseif (ShouldSkipRustCountersForContributors()) {
      WriteLog("No rust counters were accrued because this game includes a Talishar contributor ❤️", highlight:true, path: "../", highlightColor: "green");
    }


     while ($p1roll == $p2roll && $tries > 0) {
       $p1roll = rand(1, 6) + rand(1, 6);
       $p2roll = rand(1, 6) + rand(1, 6);
       WriteLog("🎲 Player 1 rolled $p1roll and Player 2 rolled $p2roll.", path: "../");
       --$tries;
     }
     $firstPlayerChooser = ($p1roll > $p2roll ? 1 : 2);
     WriteLog("Player $firstPlayerChooser chooses who goes first.", path: "../");
     $gameStatus = $MGS_ChooseFirstPlayer;
     $joinerIP = GetClientIP();
   }

   if ($playerID == 1) {
     $p1uid = ($_SESSION["useruid"] ?? "Player 1");
     $p1id = ($_SESSION["userid"] ?? "");
     // Snapshot the display name at join time; the account handle ($p1uid) stays
     // the key for all lookups (Metafy, Patreon, contributor, ban checks)
     $p1DisplayName = ($_SESSION["displayName"] ?? "") !== "" ? $_SESSION["displayName"] : $p1uid;
     $p1ContentCreatorID = ($_SESSION["patreonEnum"] ?? "");
     // Cache Metafy tiers and communities at join time so BuildGameState doesn't need DB access
     $p1MetafyTiers = GetMetafyTiersFromDatabase($p1uid);
     $p1MetafyCommunities = GetMetafyCommunitiesFromDatabase($p1uid);
     $p1IsPatron = (($_SESSION["isPatron"] ?? false) || ($_SESSION["isPvtVoidPatron"] ?? false) || IsTalisharMetafySupporter($p1MetafyCommunities) ? "1" : "");
   }

   // Only generate a fresh auth key for a true new join, not for a base-deck refresh.
   // When $forceBaseDeckRefresh is true the player is already in the lobby and is just
   // reloading their deck to the base (no matchup) state; regenerating the key here would
   // invalidate the key stored on the frontend and cause an auth mismatch when the game starts.
   if ($playerID == 2 && !$forceBaseDeckRefresh)
     $p2Key = hash("sha256", rand() . rand() . rand());

  WriteGameFile();
  $pingTimestamp = ($playerID == 2)
    ? strval(round(microtime(true) * 1000) + 30000)
    : strval(round(microtime(true) * 1000));
  $cachePieces = [
    $playerID + 1 => $pingTimestamp,
    $playerID + 3 => "0",
    // I'm not 100% sure what this does, but it seems to have been breaking with longer character names
    // for now truncate hero names
    $playerID + 6 => TruncateHeroName($character),
    14 => $gameStatus,
  ];
  // A different player successfully joined — clear the kicked-player block
  if ($playerID == 2) $cachePieces[18] = "";
  SetCachePieces($gameName, $cachePieces);
  GamestateUpdated($gameName);
  if ($playerID == 1 && ($findMatchTicket ?? "") !== "") {
    include_once __DIR__ . "/../Libraries/CacheLibraries.php";
    include_once __DIR__ . "/../Libraries/FindMatchQueue.php";
    FindMatchQueueAttachGame($findMatchTicket, $p1uid, $gameName);
  }

  //$authKey = ($playerID == 1 ? $p1Key : $p2Key);
  //$_SESSION["authKey"] = $authKey;
  $domain = (!empty(getenv("DOMAIN")) ? getenv("DOMAIN") : "talishar.net");
  $isSecure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
  
  if ($playerID == 1) {
    $_SESSION["p1AuthKey"] = $p1Key;
    // Enhanced cookie: 7 days expiration, Secure, HttpOnly, and SameSite=Strict
    setcookie("lastAuthKey", $p1Key, [
      'expires' => time() + 86400 * 7, // 7 days instead of 1 day
      'path' => "/",
      'domain' => $domain,
      'secure' => $isSecure,
      'httponly' => true,
      'samesite' => 'Strict'
    ]);
  } else if ($playerID == 2) {
    $_SESSION["p2AuthKey"] = $p2Key;
    // Enhanced cookie: 7 days expiration, Secure, HttpOnly, and SameSite=Strict
    setcookie("lastAuthKey", $p2Key, [
      'expires' => time() + 86400 * 7, // 7 days instead of 1 day
      'path' => "/",
      'domain' => $domain,
      'secure' => $isSecure,
      'httponly' => true,
      'samesite' => 'Strict'
    ]);
  }

  if (($playerID == 1 || $playerID == 2) && !empty($_SESSION["userid"])) {
    StoreLastGameInfo($_SESSION["userid"], $gameName, $playerID, $playerID == 1 ? $p1Key : $p2Key);
  }
}

$response->message = "success";
$response->gameName = $gameName;
$response->playerID = $playerID;
$response->authKey = $playerID == 1 ? $p1Key : ($playerID == 2 ? $p2Key : '');
echo json_encode($response);

session_write_close();

//makes sure the hero name can fit in cache, a few heroes with long name need a special truncation
function TruncateHeroName($cardID) {
  return SetID($cardID);
  // switch ($cardID) {
  //   case "dorinthea_quicksilver_prodigy":
  //     return 'dori_qsp';
  //   case "teklovossen_esteemed_magnate":
  //     return 'teklo_mag';
  //   case "victor_goldmane_high_and_mighty":
  //     return 'victor_high';
  //   default:
  //     return substr($cardID,0,10);
  // }
}

// basic checking of card class and talent legality
function isCardLegalinHero($cardID, $hero, $format) {
  if (str_contains($format, "open")) return true;
  $heroMetatype = CardHeroMetatype($cardID);
  if ($heroMetatype != "" && !DelimStringContains(strtolower($heroMetatype), Moniker($hero))) return false;
  if (CardClass($cardID) == "GENERIC") return true;
  if ($hero == "shiyana_diamond_gemini" && HasSpecialization($cardID)) return true;
  if ($hero == "emperor_dracai_of_aesir" && PitchValue($cardID) > 1) return false; //missing burn bare for now

  static $heroCache = [];
  if (!isset($heroCache[$hero])) {
    $heroTalent = explode(",", CardTalent($hero));
    switch ($hero) {
      case "lexi":
      case "lexi_livewire":
        $heroTalent[] = "LIGHTNING"; $heroTalent[] = "ICE"; break;
      case "briar":
      case "briar_warden_of_thorns":
        $heroTalent[] = "LIGHTNING"; $heroTalent[] = "EARTH"; break;
      case "oldhim":
      case "oldhim_grandfather_of_eternity":
      case "jarl_vetreidi":
        $heroTalent[] = "ICE"; $heroTalent[] = "EARTH"; break;
      case "aurora":
      case "aurora_shooting_star":
      case "oscilio":
      case "oscilio_constella_intelligence":
        $heroTalent[] = "LIGHTNING"; break;
      case "verdance":
      case "verdance_thorn_of_the_rose":
      case "florian":
      case "florian_rotwood_harbinger":
      case "terra":
        $heroTalent[] = "EARTH"; break;
      case "iyslander":
      case "iyslander_stormbind":
        $heroTalent[] = "ICE"; break;
      case "bravo_star_of_the_show":
        $heroTalent[] = "LIGHTNING"; $heroTalent[] = "EARTH"; $heroTalent[] = "ICE"; break;
      default: break;
    }
    $heroCache[$hero] = [
      'classSet'  => array_flip(explode(",", CardClass($hero))),
      'talentSet' => array_flip($heroTalent),
    ];
  }
  $heroClassSet  = $heroCache[$hero]['classSet'];
  $heroTalentSet = $heroCache[$hero]['talentSet'];

  $inClass = false;
  foreach (explode(",", CardClass($cardID)) as $c) {
    if ($c == "NONE" || isset($heroClassSet[$c])) { $inClass = true; break; }
  }
  if (!$inClass) return false;

  foreach (explode(",", CardTalent($cardID)) as $t) {
    if ($t == "NONE" || isset($heroTalentSet[$t])) return true;
  }
  return false;
}

function isClashLegal($cardID, $character) {
  $setID = SetID($cardID);
  $set = substr($setID, 0, 3);
  $number = intval(substr($setID, 3, 3));
  switch ($cardID) { //Special Use Promos
    case "taipanis_dracai_of_judgement": case "proclamation_of_requisition": case "theryon_magister_of_justice":
    case "proclamation_of_abundance": case "proclamation_of_production":
    case "brutus_summa_rudis": case "proclamation_of_combat": case "magrar":
      return true;
    case "drone_of_brutality_red": case "drone_of_brutality_yellow": case "drone_of_brutality_blue": //banned cards
    case "amulet_of_ice_blue": case "ball_lightning_red": case "ball_lightning_yellow": case "ball_lightning_blue":
    case "belittle_red": case "belittle_yellow": case "belittle_blue":
    case "stubby_hammerers": case "duskblade": case "zephyr_needle":
      return false;
    default:
      break;
    }
  if($character != "briar" && $cardID == "rosetta_thorn") return false; //rosetta thorn restricted to briar
  if($character == "ira_crimson_haze" && $cardID == "harmonized_kodachi") return false; // ira can't run kodachis
  switch (CardType($cardID)) {
    case "C": case "M": case "W":
      return true;
    default: break;
  }
  if(HasSpecialization($cardID)) return true;
  if(Rarity($cardID) == "C" || Rarity($cardID) == "T" || Rarity($cardID) == "B" || Rarity($cardID) == "R") return true;
  if(($character == "emperor_dracai_of_aesir" || $character == "") && $cardID == "command_and_conquer_red") return true; //C&C is legal for Emperor in Clash
  if(($character == "prism_advent_of_thrones" || $character == "") && $set == "DTD" && $number >= 5 && $number <= 12) return true; //Figments are legal for Prism in Clash
  return false;
}

function IsCardBanned($cardID, $format, $character)
{
  global $benched;
  $setID = SetID($cardID);
  $set = substr($setID, 0, 3);
  if ($format == "commoner") {
    $rarity = Rarity($cardID);
    $cardType = CardType($cardID);
    // springboard somersault has weird printings
    if ($cardID == "springboard_somersault_yellow") return false;
    // ban all rares that aren't heroes, equipment, or weapons
    if ($rarity == "R" && $cardType != "C" && $cardType != "E" && $cardType != "W") return true;
    // ban everything above rare
    if ($rarity != "R" && $rarity != "C" && $rarity != "T" && $rarity != "B") return true;
  }
  if ($format == "clash") return !isClashLegal($cardID, $character);
  if ($format == "sage" || $format == "compsage" || $format == "futuresage") {
    $rarity = Rarity($cardID);
    if ($format == "futuresage") { //future downshifts
      if (in_array($cardID, $benched)) return false;
      switch($cardID) {
        case "prism_advent_of_thrones":
        case "runechant_of_envy_yellow":
        case "runechant_of_gluttony_yellow":
        case "runechant_of_pride_yellow":
        case "runechant_of_wrath_yellow":
        case "runechant_of_lust_yellow":
        case "runechant_of_sloth_yellow":
        case "the_hand_that_pulls_the_strings":
        case "minerva_themis":
          return false;
        default:
          break;
      }
    }
    if ($rarity != "R" && $rarity != "C" && $rarity != "T" && $rarity != "B") return true;
  }

  //Ban spoiler cards in non-open-format
  if($format != "futurecc" && $format != "futurell" && $format != "futuresage" && $format != "precon" && $format != "open" && isSpecialUsePromo($cardID)) return true;
  if(isBannedInFormat($cardID, $format)) return true;
  return false;
}

function isCardRestricted($cardName, $format, $count) {
  //restrictions go by card name, not card id
  if ($format == "compllcc") $format = "llcc";
  static $restrictedSets = null;
  if ($restrictedSets === null) {
    $restrictedSets = [
      "llcc" => array_flip(["Awakening", "Bonds of Ancestry", "Electromagnetic Somersault", "Crippling Crush", "Cull", "Oaken Old",
        "Open the Flood Gates", "Succumb to Temptation", "Count Your Blessings", "Deadwood Dirge"
      ])
    ];
  }
  return isset($restrictedSets[$format]) && isset($restrictedSets[$format][$cardName]) && $count > 1;
}

function isSpecialUsePromo($cardID) {
  global $unreleasedSets;
  static $promoSet = null;
  static $releaseSet = null;
  static $unreleasedSetNames = null;
  if ($promoSet === null) {
    $promoSet = array_flip([
      "taipanis_dracai_of_judgement", "proclamation_of_requisition", "gavel_of_natural_order",
      "theryon_magister_of_justice", "proclamation_of_abundance", "proclamation_of_production",
      "brutus_summa_rudis", "proclamation_of_combat", "magrar", "ruudi_gem_keeper",
      "go_bananas_yellow", "taylor", "yorick_weaver_of_tales", "tales_of_adventure_blue",
      "good_deeds_dont_go_unnoticed_yellow", "pink_visor", "diamond_hands",
      "hummingbird_call_of_adventure", "shitty_xmas_present_yellow", "squizzy_&_floof",
      "fabric_of_spring_yellow", "venomback_fabric_yellow", "silversheen_needle", "bank_breaker"
    ]);
    // promos that are made legal ahead of their set
    $releaseSet = array_flip([
      "runechant_of_envy_yellow", "runechant_of_gluttony_yellow", "runechant_of_greed_yellow",
      "runechant_of_pride_yellow", "runechant_of_wrath_yellow", "runechant_of_lust_yellow",
      "runechant_of_sloth_yellow", "runic_reaving_red"
    ]);
    $unreleasedSetNames = array_flip($unreleasedSets);
  }
  if (isset($releaseSet[$cardID])) return false;
  return isset($promoSet[$cardID]) || isset($unreleasedSetNames[CardSet($cardID)]);
}

function isUnimplemented($cardID) {
  // by default cards from new sets are unimplemented
  switch (CardSet($cardID)) {
    case "OBK":
    case "AMG":
    case "FAB":
    case "MPB":
    case "": // cards that don't have a set id yet
      $card = GetClass($cardID, 0);
      return $card == "-";
    default:
      break;
  }
  //cards that aren't associated with an unreleased set
  return match ($cardID) {
    "venomback_fabric_yellow" => true, //missing image
    default => false
  };
}

function isBannedInFormat($cardID, $format) {
  if ($format == "compblitz") $format = "blitz";
  if ($format == "compcc") $format = "cc";
  if ($format == "compllcc" || $format == "futurell") $format = "llcc";
  if ($format == "compsage") $format = "sage";

  static $bannedSets = null;
  if ($bannedSets === null) {
    global $livingLegends, $benched;
    $bannedSets = [
      "blitz" => [], // no cards banned in singleton blitz
      "cc" => array_flip(array_merge([
          "tome_of_fyendal_yellow", "drone_of_brutality_red", "drone_of_brutality_yellow", "drone_of_brutality_blue", "tome_of_aetherwind_red", "art_of_war_yellow", "plunder_run_red", "plunder_run_yellow", "plunder_run_blue",
          "bloodsheath_skeleta", "cash_in_yellow", "luminaris", "tome_of_divinity_yellow", "galaxxi_black", "stubby_hammerers", "belittle_red",
          "belittle_yellow", "belittle_blue", "awakening_blue", "ball_lightning_red", "ball_lightning_yellow", "ball_lightning_blue", "duskblade", "crown_of_seeds",
          "voltaire_strike_twice", "rosetta_thorn", "winters_wail", "storm_of_sandikai", "tome_of_firebrand_red",
          "krakens_aethervein", "berserk_yellow", "bonds_of_ancestry_yellow", "bonds_of_ancestry_blue", "orihon_of_mystic_tenets_blue", "high_octane_red", "count_your_blessings_blue",
          "nebula_blade", "cosmo_scroll_of_ancestral_tapestry", "tiger_taming_khakkara", "star_fall",
          "count_your_blessings_red", "count_your_blessings_yellow", "beckoning_mistblade", "teklo_plasma_pistol",
          "death_dealer", "bonds_of_agony_blue", "golden_tipple_red", "golden_tipple_yellow",
          "plume_of_evergrowth", "traverse_the_universe",
          "chart_the_high_seas_blue", "wrath_of_retribution_red",
          "crucible_of_aetherweave", "rotwood_reaper", "mandible_claw", "staff_of_verdant_shoots",
          "electromagnetic_somersault_red", "electromagnetic_somersault_yellow",
          "channel_lightning_valley_yellow", "phantom_tidemaw_blue", "reaping_blade",
          "volzar_the_lightning_rod", "luminaris_celestial_fury", "luminaris_angels_glow", "remembrance_yellow", "millers_grindstone", "zephyr_needle",
          "symbiosis_shot", "cintari_saber", "cintari_saber_r", "hunters_klaive", "hunters_klaive_r", "searing_emberblade", "kunai_of_retribution", "kunai_of_retribution_r"
      ], $livingLegends)), // $livingLegends contains the heroes that have LL
      "commoner" => array_flip([
          "amulet_of_ice_blue", "belittle_red", "belittle_yellow", "belittle_blue", "aether_ironweave", "rosetta_thorn",
          "waning_moon", "zephyr_needle", "reality_refractor", "stubby_hammerers"
      ]),
      "llcc" => array_flip([
          "krakens_aethervein", "crown_of_seeds", "carrion_husk", "zephyr_needle", "rosetta_thorn"
      ]),
      "sage" => array_flip(array_merge([
        "fiddlers_green_red", "fiddlers_green_yellow", "fiddlers_green_blue",
        "honing_hood", "nimby_red", "nimby_yellow", "nimby_blue",
        "old_knocker", "reality_refractor",
        "aether_flare_red", "aether_flare_yellow", "aether_flare_blue", "aether_ironweave",
        "ball_lightning_red", "ball_lightning_yellow", "ball_lightning_blue",
        "belittle_red", "belittle_yellow", "belittle_blue",
        "bonds_of_ancestry_red", "bonds_of_ancestry_yellow", "bonds_of_ancestry_blue",
        "count_your_blessings_red", "count_your_blessings_yellow", "count_your_blessings_blue",
        "deadwood_dirge_red", "deadwood_dirge_yellow", "deadwood_dirge_blue",
        "drone_of_brutality_red", "drone_of_brutality_blue", "drone_of_brutality_yellow",
        "electromagnetic_somersault_red", "electromagnetic_somersault_yellow", "electromagnetic_somersault_blue",
        "fate_foreseen_red", "fate_foreseen_yellow", "fate_foreseen_blue",
        "flic_flak_red", "flic_flak_yellow", "flic_flak_blue",
        "goliath_gauntlet", "heartened_cross_strap", "mask_of_three_tails",
        "plunder_run_red", "plunder_run_yellow", "plunder_run_blue",
        "ragamuffins_hat",
        "rosetta_thorn",
        "sigil_of_solace_red", "sigil_of_solace_yellow", "sigil_of_solace_blue",
        "sink_below_red", "sink_below_yellow", "sink_below_blue",
        "snapdragon_scalers", "stubby_hammerers", "vest_of_the_first_fist", "waning_moon", "zephyr_needle",
        "bracers_of_belief", "ebon_fold", "reaping_blade", "volzar_the_lightning_rod",
        "beaten_trackers",
        "emeritus_scolding_red", "emeritus_scolding_yellow", "emeritus_scolding_blue",
        "harmonized_kodachi",
        "lightning_press_red", "lightning_press_yellow", "lightning_press_blue",
        "pulping_red", "pulping_yellow", "pulping_blue",
        "sigil_of_suffering_red", "sigil_of_suffering_yellow", "sigil_of_suffering_blue",
        "snapback_red", "snapback_yellow", "snapback_blue"
      ], $benched)),
      "gage" => array_flip(["bravo_star_of_the_show", "bloodsheath_skeleta", "heavy_industry_power_plant", "krakens_aethervein", "stubby_hammerers",
        "count_your_blessings_red", "count_your_blessings_yellow", "count_your_blessings_blue", "chane_bound_by_shadow",
        "drone_of_brutality_red", "drone_of_brutality_yellow", "drone_of_brutality_blue", "zephyr_needle",
        "open_the_flood_gates_red", "open_the_flood_gates_yellow", "open_the_flood_gates_blue",
        "tome_of_firebrand_red", "art_of_war_yellow", "berserk_yellow", "cash_in_yellow", "remembrance_yellow",
        "tome_of_divinity_yellow", "tome_of_fyendal_yellow", "awakening_blue", "orihon_of_mystic_tenets_blue",
        "channel_lightning_valley_yellow",
        "electromagnetic_somersault_red", "electromagnetic_somersault_yellow", "electromagnetic_somersault_blue",
        "mordred_tide_red", "skyward_serenade_yellow", "volzar_the_lightning_rod", "briar_warden_of_thorns"]),
    ];
  }
  if ($format == "futurecc") {
    $futureBans = ["decimator_great_axe", "ripple_away_blue"];
    $futureUnbans = ["bonds_of_ancestry_blue", "bonds_of_ancestry_yellow",
                     "chart_the_high_seas_blue", "plume_of_evergrowth",
                     "plunder_run_red", "plunder_run_yellow", "plunder_run_blue",
                     "reaping_blade", "wrath_of_retribution_red"];
    return (in_array($cardID, $futureBans) || (isset($bannedSets["cc"][$cardID]) && !in_array($cardID, $futureUnbans)));
  }
  if ($format == "futuresage") {
    $futureBans = ["bittering_thorns_red", "bittering_thorns_yellow", "bittering_thorns_blue",
                   "decimator_great_axe", "flying_kick_red", "flying_kick_yellow", "flying_kick_blue",
                   "mask_of_many_faces", "run_through_yellow", "run_through_blue",
                   "sirens_of_safe_harbor_yellow", "sirens_of_safe_harbor_blue"];
    $futureUnbans = ["bonds_of_ancestry_blue", "electromagnetic_somersault_blue",
                     "emeritus_scolding_yellow", "honing_hood", "nimby_blue", "plunder_run_yellow",
                     "pulping_red", "pulping_yellow", "pulping_blue"];
    return (in_array($cardID, $futureBans) || (isset($bannedSets["sage"][$cardID]) && !in_array($cardID, $futureUnbans)));
  }
  return isset($bannedSets[$format]) && isset($bannedSets[$format][$cardID]);
}

function ReverseArt($cardID)
{
  switch ($cardID) {
    // leave this out while reverse art is still a work in progress
    case "harmonized_kodachi": return "harmonized_kodachi_r";
    case "mandible_claw": return "mandible_claw_r";
    case "zephyr_needle": return "zephyr_needle_r";
    case "cintari_saber": return "cintari_saber_r";
    case "quicksilver_dagger": return "quicksilver_dagger_r";
    case "spider's_bite": return "spider's_bite_r";
    case "nerve_scalpel": return "nerve_scalpel_r";
    case "orbitoclast": return "orbitoclast_r";
    case "scale_peeler": return "scale_peeler_r";
    case "kunai_of_retribution": return "kunai_of_retribution_r";
    case "obsidian_fire_vein": return "obsidian_fire_vein_r";
    case "mark_of_the_huntsman": return "mark_of_the_huntsman_r";
    case "hunters_klaive": return "hunters_klaive_r";
    default:
      return $cardID;
  }
}

function GetCardId($card, $isFaBDB, $isFaBMeta, $orderedSets) {
  if ($isFaBDB) {
      $printings = $card->{'printings'};
      $printing = $printings[0];
      $sku = $printing->{'sku'};
      return explode("-", $sku->{'sku'})[0];
  } elseif ($isFaBMeta) {
      return $card->{'identifier'};
  } elseif (isset($card->{'identifier'})) {
      return str_replace("-", "_", $card->{'identifier'});
  } elseif (isset($card->{'cardIdentifier'})) {
      return $card->{'cardIdentifier'};
  }
  return "";
}

function ProcessCard($id, $count, $numSideboard, $isFaBDB, &$totalCards, &$modularSideboard, &$unsupportedCards, &$character, &$weapon1, &$weapon2, &$weaponSideboard, &$head, &$headSideboard, &$chest, &$chestSideboard, &$arms, &$armsSideboard, &$legs, &$legsSideboard, &$offhand, &$offhandSideboard, &$quiver, &$quiverSideboard, &$deckCards, &$sideboardCards, $format) {
  
  // uncomment on 4/1
  // $id = $id == "titanium_bauble_blue" && !str_contains($format, "comp") ? "fangs_a_lot_blue" : $id;
  if (HasIncarnate($id)) return;

  $cardName = CardName($id);
  if ($cardName == "" || isUnimplemented($id)) {
      echo "$id - $cardName";
      if ($unsupportedCards != "") $unsupportedCards .= " ";
      $unsupportedCards .= $id;
      return;
  }

  $numMainBoard = ($isFaBDB ? $count - $numSideboard : $count);

  if (IsModular($id)) {
    for ($j = 0; $j < $numMainBoard + $numSideboard; ++$j) {
        if ($modularSideboard != "") $modularSideboard .= " ";
        $modularSideboard .= $id;
    }
    $totalCards += $numMainBoard + $numSideboard;
  } elseif (TypeContains($id, "C")) {
      $character = $id;
  } elseif (TypeContains($id, "W")) {
      $totalCards += $numMainBoard + $numSideboard;
      for ($j = 0; $j < $numMainBoard; ++$j) {
        if ($j > 0) $id = ReverseArt($id);
        if ($weapon1 == "") $weapon1 = $id;
        elseif ($weapon2 == "") $weapon2 = $id;
        else {
          if ($weaponSideboard != "") $weaponSideboard .= " ";
          $weaponSideboard .= $id;
        }
      }
      for ($j = 0; $j < $numSideboard; ++$j) {
        if ($numMainBoard > 0 || $j > 0) $id = ReverseArt($id);
        if ($weaponSideboard != "") $weaponSideboard .= " ";
        $weaponSideboard .= $id;
      }
  } elseif (TypeContains($id, "E") || TypeContains($id, "Companion")) {
      ++$totalCards;
      ProcessEquipment($id, $numMainBoard, $numSideboard, $head, $headSideboard, $chest, $chestSideboard, $arms, $armsSideboard, $legs, $legsSideboard, $offhand, $offhandSideboard, $quiver, $quiverSideboard);
  } else {
      for ($j = 0; $j < $numMainBoard; ++$j) {
          if ($deckCards != "") $deckCards .= " ";
          $deckCards .= $id;
      }
      for ($j = 0; $j < $numSideboard; ++$j) {
          if ($sideboardCards != "") $sideboardCards .= " ";
          $sideboardCards .= $id;
      }
      $totalCards += $numMainBoard + $numSideboard;
  }
}

function FitStartingHands($character, &$weapon1, &$weapon2, &$offhand, &$weaponSideboard, &$offhandSideboard) {
  $handsLeft = HeroHandCount($character);
  foreach ([[&$weapon1, &$weaponSideboard], [&$weapon2, &$weaponSideboard], [&$offhand, &$offhandSideboard]] as [&$slot, &$sideboard]) {
    if ($slot == "") continue;
    $used = StartingHandsUsed($slot, $character);
    if ($used <= $handsLeft) {
      $handsLeft -= $used;
      continue;
    }
    $sideboard = $sideboard == "" ? $slot : $slot . " " . $sideboard;
    $slot = "";
  }
  if ($weapon1 == "" && $weapon2 != "") {
    $weapon1 = $weapon2;
    $weapon2 = "";
  }
}

function ProcessEquipment($id,$numMainBoard, $numSideboard, &$head, &$headSideboard, &$chest, &$chestSideboard, &$arms, &$armsSideboard, &$legs, &$legsSideboard, &$offhand, &$offhandSideboard, &$quiver, &$quiverSideboard) {
  if (SubtypeContains($id, "Head")) {
      for ($j = 0; $j < $numMainBoard; ++$j) {
          if ($head == "") $head = $id;
          else {
              if ($headSideboard != "") $headSideboard .= " ";
              $headSideboard .= $id;
          }
      }
      for ($j = 0; $j < $numSideboard; ++$j) {
          if ($headSideboard != "") $headSideboard .= " ";
          $headSideboard .= $id;
      }
  } elseif (SubtypeContains($id, "Chest")) {
      for ($j = 0; $j < $numMainBoard; ++$j) {
          if ($chest == "") $chest = $id;
          else {
              if ($chestSideboard != "") $chestSideboard .= " ";
              $chestSideboard .= $id;
          }
      }
      for ($j = 0; $j < $numSideboard; ++$j) {
          if ($chestSideboard != "") $chestSideboard .= " ";
          $chestSideboard .= $id;
      }
  } elseif (SubtypeContains($id, "Arms")) {
      for ($j = 0; $j < $numMainBoard; ++$j) {
          if ($arms == "") $arms = $id;
          else {
              if ($armsSideboard != "") $armsSideboard .= " ";
              $armsSideboard .= $id;
          }
      }
      for ($j = 0; $j < $numSideboard; ++$j) {
          if ($armsSideboard != "") $armsSideboard .= " ";
          $armsSideboard .= $id;
      }
  } elseif (SubtypeContains($id, "Legs")) {
      for ($j = 0; $j < $numMainBoard; ++$j) {
          if ($legs == "") $legs = $id;
          else {
              if ($legsSideboard != "") $legsSideboard .= " ";
              $legsSideboard .= $id;
          }
      }
      for ($j = 0; $j < $numSideboard; ++$j) {
          if ($legsSideboard != "") $legsSideboard .= " ";
          $legsSideboard .= $id;
      }
  } elseif (SubtypeContains($id, "Off-Hand")) {
      for ($j = 0; $j < $numMainBoard; ++$j) {
          if ($offhand == "") $offhand = $id;
          else {
              if ($offhandSideboard != "") $offhandSideboard .= " ";
              $offhandSideboard .= $id;
          }
      }
      for ($j = 0; $j < $numSideboard; ++$j) {
          if ($offhandSideboard != "") $offhandSideboard .= " ";
          $offhandSideboard .= $id;
      }
  } elseif (SubtypeContains($id, "Quiver")) {
      for ($j = 0; $j < $numMainBoard; ++$j) {
          if ($quiver == "") $quiver = $id;
          else {
              if ($quiverSideboard != "") $quiverSideboard .= " ";
              $quiverSideboard .= $id;
          }
      }
      for ($j = 0; $j < $numSideboard; ++$j) {
          if ($quiverSideboard != "") $quiverSideboard .= " ";
          $quiverSideboard .= $id;
      }
  }
}
