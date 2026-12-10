<?php

require_once __DIR__ . '/../Assets/patreon-php-master/src/PatreonLibraries.php';
require_once __DIR__ . '/DeckProviderHelpers.php';
require_once __DIR__ . '/../Libraries/OnlinePresenceLibraries.php';

use SendGrid\Mail\Mail;

if (!function_exists('IsDevEnvironment')) {
  function IsDevEnvironment() {
    $domain = getenv("DOMAIN");
    if ($domain === "localhost") return true;
    if ($_SERVER['SERVER_NAME'] === 'localhost' || $_SERVER['SERVER_NAME'] === '127.0.0.1') return true;
    return false;
  }
}

// Check invalid username
function invalidUid($username)
{
	return !ctype_alnum($username);
}

// Check invalid email
function invalidEmail($email)
{
	return !filter_var($email, FILTER_VALIDATE_EMAIL);
}

// Check if username is in database, if so then return data
// Also matches display names so a new signup can't take a name another player displays as
function uidExists($conn, $username)
{
	$conn = GetDBConnection(DBL_UID_EXISTS);
	if (!$conn) {
		header("location: ../Signup.php?error=db_unavailable");
		exit();
	}
	$sql = "SELECT * FROM users WHERE usersUid = ? OR displayName = ?;";
	$stmt = mysqli_stmt_init($conn);
	if (!mysqli_stmt_prepare($stmt, $sql)) {
		header("location: ../Signup.php?error=stmtfailed");
		exit();
	}

	mysqli_stmt_bind_param($stmt, "ss", $username, $username);
	mysqli_stmt_execute($stmt);

	// "Get result" returns the results from a prepared statement
	$resultData = mysqli_stmt_get_result($stmt);

	if ($row = mysqli_fetch_assoc($resultData)) {
		mysqli_free_result($resultData);
		return $row;
	}
	else {
		mysqli_free_result($resultData);
		$result = false;
		return $result;
	}
}

// Check if email is in database, if so then return data
function emailExists($conn, $email)
{
	$conn = GetDBConnection(DBL_EMAIL_EXISTS);
	if (!$conn) {
		header("location: ../Signup.php?error=db_unavailable");
		exit();
	}
	$sql = "SELECT * FROM users WHERE usersEmail = ?;";
	$stmt = mysqli_stmt_init($conn);
	if (!mysqli_stmt_prepare($stmt, $sql)) {
		header("location: ../Signup.php?error=stmtfailed");
		exit();
	}

	mysqli_stmt_bind_param($stmt, "s", $email);
	mysqli_stmt_execute($stmt);

	// "Get result" returns the results from a prepared statement
	$resultData = mysqli_stmt_get_result($stmt);

	if ($row = mysqli_fetch_assoc($resultData)) {
		mysqli_free_result($resultData);
		return $row;
	}
	else {
		mysqli_free_result($resultData);
		$result = false;
		return $result;
	}
}

function CreateUserAPI($conn, $username, $email, $pwd)
{
	$conn = GetDBConnection(DBL_CREATE_USER_API);
	if (!$conn) {
		return false;
	}
	$sql = "INSERT INTO users (usersUid, usersEmail, usersPwd) VALUES (?, ?, ?);";

	$stmt = mysqli_stmt_init($conn);
	if (!mysqli_stmt_prepare($stmt, $sql)) {
		return false;
	}

	$hashedPwd = password_hash($pwd, PASSWORD_DEFAULT);

	mysqli_stmt_bind_param($stmt, "sss", $username, $email, $hashedPwd);
	mysqli_stmt_execute($stmt);
	$newUserId = mysqli_insert_id($conn);
	mysqli_stmt_close($stmt);
	mysqli_close($conn);
	return $newUserId > 0 ? $newUserId : false;
}

function loginFromCookie()
{
    if (isset($_COOKIE["rememberMeToken"])) {
        $token = $_COOKIE["rememberMeToken"];
        $conn = GetDBConnection(DBL_LOGIN_FROM_COOKIE);
        if (!$conn) {
            return; // Silently fail if database unavailable
        }
        $sql = "SELECT usersId, usersUid, usersEmail, patreonAccessToken, patreonRefreshToken, patreonEnum, isBanned, lastGameName, lastPlayerId, lastAuthKey, metafyID, rust_counters, displayName FROM users WHERE rememberMeToken=?";
        $stmt = mysqli_stmt_init($conn);
        
        if (mysqli_stmt_prepare($stmt, $sql)) {
            mysqli_stmt_bind_param($stmt, "s", $token);
            mysqli_stmt_execute($stmt);
            $data = mysqli_stmt_get_result($stmt);
            $row = mysqli_fetch_array($data, MYSQLI_NUM);
            mysqli_free_result($data);  // FREE RESULT BEFORE CLOSING STATEMENT
            mysqli_stmt_close($stmt);

            if (session_status() !== PHP_SESSION_ACTIVE) {
                session_start();
            }

            if ($row != null && count($row) > 0) {
                $_SESSION["userid"] = $row[0];
                $_SESSION["useruid"] = $row[1];
                $_SESSION["useremail"] = $row[2];
                $patreonAccessToken = $row[3];
                $patreonRefreshToken = $row[4];
                $_SESSION["patreonEnum"] = $row[5];
                $_SESSION["isBanned"] = $row[6];
                $_SESSION["lastGameName"] = $row[7];
                $_SESSION["lastPlayerId"] = $row[8];
                $_SESSION["lastAuthKey"] = $row[9];
                $_SESSION["metafyID"] = $row[10] ?? "";
                $_SESSION["rust_counters"] = intval($row[11] ?? 0);
                $_SESSION["displayName"] = $row[12] ?? "";
                LogIPHistory($row[0]);
                try {
                    PatreonLogin($patreonAccessToken);
                } catch (\Throwable $e) {
                    error_log("functions.inc.php: PatreonLogin threw: " . $e->getMessage());
                }
            } else {
                // Unset session variables if token doesn't match
                unset($_SESSION["userid"]);
                unset($_SESSION["useruid"]);
                unset($_SESSION["useremail"]);
                unset($_SESSION["patreonEnum"]);
                unset($_SESSION["isBanned"]);
                unset($_SESSION["lastGameName"]);
                unset($_SESSION["lastPlayerId"]);
                unset($_SESSION["lastAuthKey"]);
                unset($_SESSION["metafyID"]);
                unset($_SESSION["rust_counters"]);
                unset($_SESSION["displayName"]);
            }
            session_write_close();
        }
        mysqli_close($conn);
    } else {
        // Handle the case when rememberMeToken doesn't exist in cookies
        // For example, you might redirect the user or show a message
        echo "Remember me token not found.";
    }
}

function storeFabraryId($uid, $fabraryId)
{
	$conn = GetDBConnection(DBL_STORE_FABRARY_ID);
	if (!$conn) return;
	$sql = "UPDATE users SET fabraryId=? WHERE usersId=?";
	$stmt = mysqli_stmt_init($conn);
	if (mysqli_stmt_prepare($stmt, $sql)) {
		mysqli_stmt_bind_param($stmt, "ss", $fabraryId, $uid);
		mysqli_stmt_execute($stmt);
		mysqli_stmt_close($stmt);
	}
}

function StoreLastGameInfo($uid, $gameName, $playerID, $authKey)
{
	$conn = GetDBConnection(DBL_STORE_LAST_GAME_INFO);
	if ($conn) {
		$sql = "UPDATE users SET lastGameName=?, lastPlayerId=?, lastAuthKey=? WHERE usersId=?";
		$stmt = mysqli_stmt_init($conn);
		try {
			if (mysqli_stmt_prepare($stmt, $sql)) {
				mysqli_stmt_bind_param($stmt, "ssss", $gameName, $playerID, $authKey, $uid);
				mysqli_stmt_execute($stmt);
			}
		} catch (mysqli_sql_exception $e) {
			if (!in_array($e->getCode(), [1205, 1213], true)) throw $e;
			// Joining can still succeed using the session when this metadata row is locked.
			error_log("StoreLastGameInfo: database lock prevented saving last-game metadata (errno: " . $e->getCode() . ")");
		} finally {
			mysqli_stmt_close($stmt);
			mysqli_close($conn);
		}
	}

	if(session_status() !== PHP_SESSION_ACTIVE) session_start();
	$_SESSION["lastGameName"] = $gameName;
	$_SESSION["lastPlayerId"] = $playerID;
	$_SESSION["lastAuthKey"] = $authKey;
	session_write_close();
	MarkUserSeen($uid, $gameName);
}

function GetLastGameInfo($uid)
{
	$conn = GetDBConnection(DBL_GET_LAST_GAME_INFO);
	if (!$conn) {
		return null;
	}
	$result = null;
	$sql = "SELECT lastGameName, lastPlayerId, lastAuthKey FROM users WHERE usersId=?";
	$stmt = mysqli_stmt_init($conn);
	if (mysqli_stmt_prepare($stmt, $sql)) {
		mysqli_stmt_bind_param($stmt, "s", $uid);
		mysqli_stmt_execute($stmt);
		$data = mysqli_stmt_get_result($stmt);
		$row = mysqli_fetch_assoc($data);
		mysqli_free_result($data);
		mysqli_stmt_close($stmt);
		if ($row != null && intval($row["lastGameName"]) > 0 && !empty($row["lastAuthKey"])) {
			$result = $row;
		}
	}
	mysqli_close($conn);
	return $result;
}

function ShouldSkipRustCountersForSupporterGame($p1IsPatron, $p2IsPatron)
{
	return $p1IsPatron === "1" || $p2IsPatron === "1";
}

function ShouldSkipRustCountersForContributors()
{
	global $p1uid, $p2uid;
	include_once __DIR__ . '/ModeratorList.inc.php';
	return IsUserContributor($p1uid) || IsUserContributor($p2uid);
}

function GetRustCounterAccrualStatePath()
{
	global $gameName;
	if (!isset($gameName) || !is_numeric($gameName)) return null;
	return dirname(__DIR__) . "/Games/" . $gameName . "/rustCounterAccrual.json";
}

function WriteRustCounterAccrualState($handle, $state)
{
	$json = json_encode($state);
	if ($json === false) return false;
	rewind($handle);
	if (!ftruncate($handle, 0)) return false;
	if (fwrite($handle, $json) === false) return false;
	return fflush($handle);
}

function InitializeRustCounterAccrualForGame($p1id, $p1IsPatron, $p1IsAI, $p2id, $p2IsPatron, $p2IsAI)
{
	$statePath = GetRustCounterAccrualStatePath();
	if ($statePath === null) return false;

	$players = [];
	$skipGame = IsDevEnvironment() || $p1IsAI === "1" || $p2IsAI === "1";
	if ($skipGame) {
		$state = ["status" => "skipped", "players" => []];
		return file_put_contents($statePath, json_encode($state), LOCK_EX) !== false;
	}

	if (ShouldSkipRustCountersForSupporterGame($p1IsPatron, $p2IsPatron)) {
		WriteLog("No rust counters were accrued because this game includes a Talishar supporter ❤️", highlight: true, highlightColor: "green", path: "../");
		$skipGame = true;
	}
	elseif (ShouldSkipRustCountersForContributors()) {
		WriteLog("No rust counters were accrued because this game includes a Talishar contributor ❤️", highlight: true, highlightColor: "green", path: "../");
		$skipGame = true;
	}

	if (!$skipGame) {
		$candidates = [
			[
				"userId" => intval($p1id),
				"isPatron" => ($p1IsPatron === "1"),
				"isAI" => ($p1IsAI === "1"),
			],
			[
				"userId" => intval($p2id),
				"isPatron" => ($p2IsPatron === "1"),
				"isAI" => ($p2IsAI === "1"),
			],
		];

		foreach ($candidates as $player) {
			if ($player["isAI"] || $player["isPatron"] || $player["userId"] <= 0 || $player["userId"] == 465 || $player["userId"] == 9474 || $player["userId"] == 203) {
				continue;
			}
			$players[] = ["userId" => $player["userId"], "processed" => false];
		}
	}

	$state = [
		"status" => $skipGame ? "skipped" : "pending",
		"players" => $players,
	];
	return file_put_contents($statePath, json_encode($state), LOCK_EX) !== false;
}

function AddRustCountersAfterTurnZero()
{
	$statePath = GetRustCounterAccrualStatePath();
	if ($statePath === null || !file_exists($statePath)) return false;

	$handle = @fopen($statePath, "r+");
	if ($handle === false) return false;
	if (!flock($handle, LOCK_EX)) {
		fclose($handle);
		return false;
	}

	$state = json_decode(stream_get_contents($handle), true);
	if (!is_array($state) || ($state["status"] ?? "") !== "pending" || !is_array($state["players"] ?? null)) {
		flock($handle, LOCK_UN);
		fclose($handle);
		return true;
	}
	if (count($state["players"]) === 0) {
		$state["status"] = "complete";
		WriteRustCounterAccrualState($handle, $state);
		flock($handle, LOCK_UN);
		fclose($handle);
		return true;
	}

	$conn = null;
	$stmt = null;
	$processingIndex = null;
	try {
		$conn = GetDBConnection(DBL_ADD_RUST_COUNTERS_AFTER_TURN_ZERO);
		if (!$conn) return false;

		$sql = "UPDATE users
			SET rust_counters = CASE
					WHEN rust_counters_last_played IS NULL
						OR rust_counters_last_played <= DATE_SUB(CURRENT_TIMESTAMP, INTERVAL 7 DAY)
					THEN 1
					ELSE COALESCE(rust_counters, 0) + 1
				END,
				rust_counters_last_played = CURRENT_TIMESTAMP
			WHERE usersId=?";
		$stmt = mysqli_stmt_init($conn);
		if (!$stmt || !mysqli_stmt_prepare($stmt, $sql)) return false;

		foreach ($state["players"] as $index => $player) {
			if (($player["processed"] ?? false) === true) continue;

			$processingIndex = $index;
			$state["players"][$index]["processed"] = true;
			if (!WriteRustCounterAccrualState($handle, $state)) return false;

			$userId = intval($player["userId"] ?? 0);
			if ($userId <= 0) {
				$processingIndex = null;
				continue;
			}
			mysqli_stmt_bind_param($stmt, "i", $userId);
			mysqli_stmt_execute($stmt);
			$processingIndex = null;
		}

		$state["status"] = "complete";
		return WriteRustCounterAccrualState($handle, $state);
	}
	catch (Throwable $e) {
		if ($processingIndex !== null && in_array(intval($e->getCode()), [1205, 1213], true)) {
			$state["players"][$processingIndex]["processed"] = false;
			WriteRustCounterAccrualState($handle, $state);
		}
		error_log("Rust counter accrual failed for game " . ($GLOBALS['gameName'] ?? 'unknown') . ": " . $e->getMessage());
		return false;
	}
	finally {
		if ($stmt instanceof mysqli_stmt) mysqli_stmt_close($stmt);
		if ($conn instanceof mysqli) mysqli_close($conn);
		flock($handle, LOCK_UN);
		fclose($handle);
	}
}

function GetDeckBuilderId($uid, $decklink)
{
	$conn = GetDBConnection(DBL_GET_DECK_BUILDER_ID);
	if (!$conn) {
        return "";
	}
	$sql = "SELECT fabraryId,fabdbId FROM users WHERE usersId=?";
	$stmt = mysqli_stmt_init($conn);
	if (mysqli_stmt_prepare($stmt, $sql)) {
		mysqli_stmt_bind_param($stmt, "s", $uid);
		mysqli_stmt_execute($stmt);
		$data = mysqli_stmt_get_result($stmt);
		$row = mysqli_fetch_array($data, MYSQLI_NUM);
		mysqli_free_result($data);  // FREE RESULT BEFORE CLOSING STATEMENT
		mysqli_stmt_close($stmt);
	}
	mysqli_close($conn);
	$dbId = "";
	if (count($row) == 0) return "";
	if (IsFaBBazaarDeckLink($decklink)) $dbId = ExtractFaBBazaarDeckId($decklink);
	else if (str_contains($decklink, "fabrary")) $dbId = $row[0];
	else if (str_contains($decklink, "fabdb")) $dbId = $row[1];
	if ($dbId == "NULL") $dbId = "";
	return $dbId;
}

function addFavoriteDeck($userID, $decklink, $deckName, $heroID, $format = "")
{
	$conn = GetDBConnection(DBL_ADD_FAVORITE_DECK);
	if (!$conn) return -1;
	$deckName = str_replace(['"', "'"], '', $deckName);
	$sql = "INSERT IGNORE INTO favoritedeck (decklink, usersId, name, hero, format) VALUES (?, ?, ?, ?, ?);";
	$stmt = mysqli_stmt_init($conn);
	$insertedRows = -1;
	if (mysqli_stmt_prepare($stmt, $sql)) {
		mysqli_stmt_bind_param($stmt, "sssss", $decklink, $userID, $deckName, $heroID, $format);
		if (mysqli_stmt_execute($stmt)) $insertedRows = mysqli_stmt_affected_rows($stmt);
		mysqli_stmt_close($stmt);
	}
	mysqli_close($conn);
	return $insertedRows;
}

function LoadFavoriteDecks($userID)
{
	if ($userID == "") return [];
	$conn = GetDBConnection(DBL_LOAD_FAVORITE_DECKS);
	if (!$conn) return [];
	$sql = "SELECT decklink, name, hero, format, cardBack, playmat, altArtsCustomized from favoritedeck where usersId=?";
	$stmt = mysqli_stmt_init($conn);
	$output = [];
	if (mysqli_stmt_prepare($stmt, $sql)) {
		mysqli_stmt_bind_param($stmt, "s", $userID);
		mysqli_stmt_execute($stmt);
		$data = mysqli_stmt_get_result($stmt);
		while ($row = mysqli_fetch_array($data, MYSQLI_NUM)) {
			for ($i = 0; $i < 7; ++$i) $output[] = $row[$i];
		}
		mysqli_free_result($data);  // FREE RESULT BEFORE CLOSING STATEMENT
		mysqli_stmt_close($stmt);
	}
	mysqli_close($conn);
	return $output;
}

function FetchDeckFromDeckbuilder($decklink)
{
	global $FaBraryKey;

	$curl = curl_init();
	$isFaBDB = str_contains($decklink, "fabdb");
	$isFaBMeta = str_contains($decklink, "fabmeta") && !str_contains($decklink, "fabtcgmeta");

	if ($isFaBDB) {
		$decklinkArr = explode("/", $decklink);
		$slug = $decklinkArr[count($decklinkArr) - 1];
		$apiLink = "https://api.fabdb.net/decks/" . $slug;
	} else if (str_contains($decklink, "fabrary")) {
		$headers = [
			"x-api-key: " . $FaBraryKey,
			"Content-Type: application/json",
		];
		curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);
		// Extract slug: https://fabrary.net/decks/SLUG or https://fabrary.net/decks/SLUG?matchupId=...
		$urlWithoutQuery = explode("?", $decklink)[0];
		$decklinkArr = explode("/", $urlWithoutQuery);
		$slug = $decklinkArr[count($decklinkArr) - 1];
		$apiLink = "https://atofkpq0x8.execute-api.us-east-2.amazonaws.com/prod/v1/decks/" . $slug;
	} else {
		$decklinkArr = explode("/", $decklink);
		$slug = $decklinkArr[count($decklinkArr) - 1];
		$apiLink = "https://api.fabmeta.net/deck/" . $slug;
	}

	curl_setopt($curl, CURLOPT_URL, $apiLink);
	curl_setopt($curl, CURLOPT_RETURNTRANSFER, 1);
	$apiDeck = curl_exec($curl);
	$apiInfo = curl_getinfo($curl);
	curl_close($curl);

	if ($apiDeck === FALSE) return null;

	$result = new stdClass();
	$result->deckObj = json_decode($apiDeck);
	$result->isFaBDB = $isFaBDB;
	$result->isFaBMeta = $isFaBMeta;
	$result->httpCode = $apiInfo['http_code'];
	return $result;
}

function ResolveDeckCardIds($deckObj, $isFaBDB, $isFaBMeta)
{
	$cardIds = [];
	$cardIdSet = [];
	$cards = isset($deckObj->{'cards'}) ? $deckObj->{'cards'} : [];

	if (!is_array($cards)) return $cardIds;

	foreach ($cards as $card) {
		$cardID = "";
		if ($isFaBDB) {
			if (isset($card->{'printings'}[0]->{'sku'}->{'sku'})) {
				$setID = explode("-", $card->{'printings'}[0]->{'sku'}->{'sku'})[0];
				$internalID = GeneratedSetIDtoCardID($setID);
				$cardID = !empty($internalID) ? $internalID : $setID;
			}
		} else if ($isFaBMeta) {
			$cardID = $card->{'identifier'} ?? "";
		} else if (isset($card->{'identifier'})) {
			$cardID = str_replace("-", "_", $card->{'identifier'});
		} else if (isset($card->{'cardIdentifier'})) {
			$cardID = $card->{'cardIdentifier'};
		}

		if (empty($cardID)) continue;
		if (isset($cardIdSet[$cardID])) continue;
		$cardIdSet[$cardID] = true;
		$cardIds[] = $cardID;
	}

	return $cardIds;
}

function GetDemiHeroForms($cardID)
{
	return match ($cardID) {
		"arakni_marionette", "arakni_web_of_deceit" => explode(",", GeneratedTraitCards("Agent of Chaos")),
		default => []
	};
}

function ConvertDeck($deck) {
	$lines = explode("\n", $deck);
	$convertedLines = [];
	foreach ($lines as $line) {
		$cards = explode(" ", $line);
		$convertedCards = [];
		foreach ($cards as $card) {
			$convertedCards[] = SetID($card);
		}
		$convertedLines[] = implode(" ", $convertedCards);
	}
	return implode("\n", $convertedLines);
}

//Challenge ID 1 = sigil of solace blue
//Challenge ID 2 = Talishar no dash
//Challenge ID 3 = Moon Wish
function logCompletedGameStats($conceded = false)
{
	$result = CompletedGameResult($conceded);
	if ($result === null) return;
	include_once __DIR__ . "/../Libraries/GameResultReporting.php";
	SendGameResultRequests($result["requests"]);
	WriteGameResultLog($result);
}

function WriteGameResultLog($result)
{
	if (($result["log"] ?? null) === null) return;
	WriteLog($result["log"], highlight:true, highlightColor:$result["logColor"] ?? "");
}

function CompletedGameResult($conceded = false)
{
	global $winner, $currentTurn, $gameName; //gameName is assumed by ParseGamefile.php
	global $p1id, $p2id, $p1IsChallengeActive, $p2IsChallengeActive, $p1DeckLink, $p2DeckLink, $firstPlayer;
	global $p1deckbuilderID, $p2deckbuilderID, $gameGUID;
	global $p2IsAI;
	if ($winner == 0) return null;
	if ($p2IsAI == "1") return null; // Don't file results for AI games

	$loser = ($winner == 1 ? 2 : 1);
	$winnerDeckFile = "./Games/" . $gameName . "/p" . $winner . "Deck.txt";
	$loserDeckFile = "./Games/" . $gameName . "/p" . $loser . "Deck.txt";
	if (!file_exists($winnerDeckFile) || !file_exists($loserDeckFile)) return null;
	$winnerDeck = file_get_contents($winnerDeckFile);
	$loserDeck = file_get_contents($loserDeckFile);
	$winHero = &GetPlayerCharacter($winner);
	$loseHero = &GetPlayerCharacter($loser);

	$winHeroID = SetID($winHero[0]);
	$loseHeroID = SetID($loseHero[0]);
	$winIDDeck = ConvertDeck($winnerDeck);
	$loseIDDeck = ConvertDeck($loserDeck);

	$countWinnerDeck = count(GetDeck($winner));
	$countLoserDeck = count(GetDeck($loser));

	$p1Deck = ($winner == 1 ? $winnerDeck : $loserDeck);
	$p2Deck = ($winner == 2 ? $winnerDeck : $loserDeck);
	$p1Hero = ($winner == 1 ? $winHero[0] : $loseHero[0]);
	$p2Hero = ($winner == 2 ? $winHero[0] : $loseHero[0]);
	$p1FabraryDisabled = AreStatsDisabled(1);
	$p2FabraryDisabled = AreStatsDisabled(2);
	$p1StatsDisabled = AreStatsDisabled(1) || AreGlobalStatsDisabled(1);
	$p2StatsDisabled = AreStatsDisabled(2) || AreGlobalStatsDisabled(2);

	$gameResultID = $gameName;

	// Pre-compute shared data to avoid redundant work
	$gameCacheArr = ReadCacheArray(intval($gameName));
	$format = $gameCacheArr[12] ?? "";
	if ($format == 7 || $format == 6) return null; // Don't send stats for draft (7) or sealed (6) formats
	$isPublic = (($gameCacheArr[8] ?? "") === "1"); 
	$hashedP1Deck = "-";
	$hashedP2Deck = "-";
	$detailedResult1Json = SerializeDetailedGameResult(1, $hashedP1Deck, $p1Deck, $gameResultID, $p2Hero, $gameName, $p1deckbuilderID, $p1Hero, $p1StatsDisabled);
	$detailedResult2Json = SerializeDetailedGameResult(2, $hashedP2Deck, $p2Deck, $gameResultID, $p1Hero, $gameName, $p2deckbuilderID, $p2Hero, $p2StatsDisabled);

	$requests = [];

	if (!$p1FabraryDisabled || !$p2FabraryDisabled) {
		$requests[] = PrepareFabraryRequest(
			$gameResultID,
			$p1FabraryDisabled ? "-" : $p1DeckLink,
			$p1Deck, $p1Hero, $p1deckbuilderID,
			$p2FabraryDisabled ? "-" : $p2DeckLink,
			$p2Deck, $p2Hero, $p2deckbuilderID,
			$format, $gameGUID, $conceded, $isPublic
		);
	}

	$shareGlobalStats = !$p1StatsDisabled || !$p2StatsDisabled;
	if ($shareGlobalStats) {
		$requests[] = PrepareFaBInsightsRequest($gameResultID, $detailedResult1Json, $detailedResult2Json, $format, $gameGUID, $conceded, $countWinnerDeck, $countLoserDeck, $isPublic, $p1StatsDisabled, $p2StatsDisabled);
	}

	$bazaarRequest = null;
	if ($shareGlobalStats && (IsFaBBazaarDeckLink($p1DeckLink) || IsFaBBazaarDeckLink($p2DeckLink))) {
		$bazaarRequest = PrepareFaBBazaarRequest($gameResultID, $p1DeckLink, $p2DeckLink, $p1deckbuilderID, $p2deckbuilderID, $detailedResult1Json, $detailedResult2Json, $format, $gameGUID, $conceded, $countWinnerDeck, $countLoserDeck, $isPublic);
	}
	$wasFaBBazaarResultsSent = ($bazaarRequest !== null);
	if ($bazaarRequest) $requests[] = $bazaarRequest;

	if (!$p1FabraryDisabled && !$p2FabraryDisabled)  $fabraryDesc = "<b>Fabrary</b>";
	elseif (!$p1FabraryDisabled)                     $fabraryDesc = "<b>Fabrary</b> (Player 1 only)";
	elseif (!$p2FabraryDisabled)                     $fabraryDesc = "<b>Fabrary</b> (Player 2 only)";
	else                                             $fabraryDesc = null;

	$otherSites = "<b>FaB Insights</b>";
	if ($wasFaBBazaarResultsSent) $otherSites .= " and <b>FaBBazaar</b>";
	if (!$p1StatsDisabled && !$p2StatsDisabled)      $otherSites .= "";
	elseif (!$p1StatsDisabled)                       $otherSites .= " (Player 1 only)";
	elseif (!$p2StatsDisabled)                       $otherSites .= " (Player 2 only)";
	else                                             $otherSites = null;

	$logColor = "green";
	if ($fabraryDesc !== null && $otherSites !== null)
		$log = "📊 Sending game result to $fabraryDesc and $otherSites";
	elseif ($fabraryDesc !== null)
		$log = "📊 Sending game result to $fabraryDesc";
	elseif ($otherSites !== null)
		$log = "📊 Sending game stats to $otherSites";
	else {
		$log = "No game stats sent as both players have disabled stats";
		$logColor = "";
	}
	return ["requests" => $requests, "log" => $log, "logColor" => $logColor];
}

function PrepareFabraryRequest($gameID, $p1Decklink, $p1Deck, $p1Hero, $p1deckbuilderID, $p2Decklink, $p2Deck, $p2Hero, $p2deckbuilderID, $format, $gameGUID = "", $conceded = false, $isPublic = true)
{
	global $gameName, $playerHashSalt;
	$url = "https://atofkpq0x8.execute-api.us-east-2.amazonaws.com/prod/v1/results";
	$payloadArr = [];
	$payloadArr['gameID'] = StatsGameToken($gameGUID, $playerHashSalt, "fabrary");
	$payloadArr['gameName'] = "";
	$payloadArr['deck1'] = json_decode(SerializeGameResult(1, $p1Decklink, $p1Deck, $gameID, $p2Hero, $gameName, $p1deckbuilderID));
	$payloadArr['deck2'] = json_decode(SerializeGameResult(2, $p2Decklink, $p2Deck, $gameID, $p1Hero, $gameName, $p2deckbuilderID));
	StripDeckGameNumbers($payloadArr);
	$payloadArr["format"] = $format;
	$payloadArr['gameGUID'] = "";
	$payloadArr['conceded'] = $conceded;
	$payloadArr['isPublic'] = $isPublic;

	return ["service" => "fabrary", "url" => $url, "body" => json_encode($payloadArr)];
}

function HashPlayerName($name, $salt) {
    if(empty($name)) return "";
    if(empty($salt)) {
        error_log("WARNING: Player name hash salt not configured - player names will not be sent");
        return "";
    }
    // Use HMAC with SHA-256 for consistent but secure hashing
    return hash_hmac('sha256', $name, $salt);
}

function StatsGameToken($gameGUID, $salt, $service)
{
	if (empty($gameGUID) || empty($salt)) return bin2hex(random_bytes(16));
	return hash_hmac('sha256', "game|" . $service . "|" . $gameGUID, $salt);
}

// Player stats key. Shown only to the logged-in player (UserProfileAPI) so they can find
// their own games in stats data built from Talishar results. Derived from the numeric user
// ID with a secret used for nothing else, and the input carries a fixed label, so no other
// hash Talishar sends (e.g. hashed usernames) can ever equal a player's key.
function PlayerStatsKey($userID)
{
	global $PlayerStatsKeySecret;
	$secret = $PlayerStatsKeySecret ?? "";
	if ($secret === "" || str_starts_with($secret, "op://")) return ""; // not configured
	if (!is_numeric($userID)) return ""; // guests have no key
	return hash_hmac('sha256', "player-stats-key|" . $userID, $secret);
}

// Per-game tag for one player's deck in a stats payload: HMAC of the gameID token sent with
// it, keyed with the player's stats key. It differs on every game, so it links nothing; only
// the player, who holds the key, can recompute it. Players without a key get random filler
// of the same length, so a real tag can't be told apart from filler.
function StatsOwnerTag($userID, $statsDisabled, $gameToken)
{
	$playerKey = $statsDisabled ? "" : PlayerStatsKey($userID);
	if ($playerKey === "") return bin2hex(random_bytes(32));
	return hash_hmac('sha256', $gameToken, $playerKey);
}

function StripDeckGameNumbers(&$payloadArr)
{
	foreach (['deck1', 'deck2'] as $deckKey) {
		if (!is_object($payloadArr[$deckKey] ?? null)) continue;
		$payloadArr[$deckKey]->gameId = "";
		$payloadArr[$deckKey]->gameName = "";
	}
}

function PrepareFaBInsightsRequest($gameID, $detailedResult1Json, $detailedResult2Json, $format, $gameGUID = "", $conceded = false, $countWinnerDeck = 0, $countLoserDeck = 0, $isPublic = true, $p1StatsDisabled = false, $p2StatsDisabled = false)
{
	global $p1uid, $p2uid, $p1id, $p2id, $playerHashSalt;

	$hashedP1Name = $p1StatsDisabled ? "" : HashPlayerName($p1uid, $playerHashSalt);
	$hashedP2Name = $p2StatsDisabled ? "" : HashPlayerName($p2uid, $playerHashSalt);

	$url = "https://fab-insights.azurewebsites.net/api/send_results";

	$payloadArr = [];
	$payloadArr['gameID'] = StatsGameToken($gameGUID, $playerHashSalt, "insights");
	$payloadArr['gameName'] = "";
	$payloadArr['player1Name'] = $hashedP1Name;
	$payloadArr['player2Name'] = $hashedP2Name;
	$payloadArr['deck1'] = json_decode($detailedResult1Json);
	$payloadArr['deck2'] = json_decode($detailedResult2Json);
	StripDeckGameNumbers($payloadArr);
	if (isset($payloadArr['deck1']->turnResults)) $payloadArr['deck1']->turnLog = GetCardTurnLog(1);
	if (isset($payloadArr['deck2']->turnResults)) $payloadArr['deck2']->turnLog = GetCardTurnLog(2);
	if (is_object($payloadArr['deck1'])) $payloadArr['deck1']->ownerTag = StatsOwnerTag($p1id, $p1StatsDisabled, $payloadArr['gameID']);
	if (is_object($payloadArr['deck2'])) $payloadArr['deck2']->ownerTag = StatsOwnerTag($p2id, $p2StatsDisabled, $payloadArr['gameID']);
	$payloadArr["format"] = $format;
	$payloadArr['gameGUID'] = "";
	$payloadArr['conceded'] = $conceded;
	$payloadArr['countWinnerDeck'] = $countWinnerDeck;
	$payloadArr['countLoserDeck'] = $countLoserDeck;
	$payloadArr['isPublic'] = $isPublic;

	return ["service" => "insights", "url" => $url, "body" => json_encode($payloadArr)];
}

function PrepareFaBBazaarRequest($gameID, $p1DeckLink, $p2DeckLink, $p1deckbuilderID, $p2deckbuilderID, $detailedResult1Json, $detailedResult2Json, $format, $gameGUID = "", $conceded = false, $countWinnerDeck = 0, $countLoserDeck = 0, $isPublic = true)
{
	global $playerHashSalt;

	$deckId = (IsFaBBazaarDeckLink($p1DeckLink) ? $p1deckbuilderID : null)
		?: (IsFaBBazaarDeckLink($p2DeckLink) ? $p2deckbuilderID : null);
	if (empty($deckId)) return null; // Only send if a FaBBazaar deck is used

	$p1TurnLog = &GetCardTurnLog(1);
	$p2TurnLog = &GetCardTurnLog(2);

	$payloadArr = [];
	$payloadArr['gameID'] = StatsGameToken($gameGUID, $playerHashSalt, "bazaar");
	$payloadArr['gameName'] = "";
	$payloadArr['deck1'] = json_decode($detailedResult1Json);
	$payloadArr['deck1']->turnLog = $p1TurnLog;
	$payloadArr['deck2'] = json_decode($detailedResult2Json);
	$payloadArr['deck2']->turnLog = $p2TurnLog;
	StripDeckGameNumbers($payloadArr);
	$payloadArr['format'] = $format;
	$payloadArr['gameGUID'] = "";
	$payloadArr['conceded'] = $conceded;
	$payloadArr['countWinnerDeck'] = $countWinnerDeck;
	$payloadArr['countLoserDeck'] = $countLoserDeck;
	$payloadArr['isPublic'] = $isPublic;

	$url = "https://fabbazaar.app/api/decks/" . urlencode($deckId) . "/talishar";

	return ["service" => "bazaar", "url" => $url, "body" => json_encode($payloadArr)];
}

function PopulateTurnStatsAndAggregates(&$deck, &$turnStats, &$otherPlayerTurnStats, $player, $useIntval = false)
{
	global $currentTurn, $TurnStats_DamageThreatened, $TurnStats_DamageDealt, $TurnStats_CardsPlayedOffense;
	global $TurnStats_CardsPlayedDefense, $TurnStats_CardsPitched, $TurnStats_CardsBlocked, $TurnStats_DamageBlocked;
	global $TurnStats_ResourcesUsed, $TurnStats_CardsLeft, $TurnStats_ResourcesLeft, $TurnStats_LifeGained;
	global $TurnStats_LifeLost, $TurnStats_DamagePrevented, $TurnStats_CardsDiscarded, $p1TotalTime, $p2TotalTime;
	global $p1LifeHistory, $p2LifeHistory;
	global $p1ArcaneDamageDealt, $p2ArcaneDamageDealt;
	$lifeHistory = $player == 1 ? $p1LifeHistory : $p2LifeHistory;
	$opponentLifeHistory = $player == 1 ? $p2LifeHistory : $p1LifeHistory;
	$arcaneDealt = ($player == 1 ? $p1ArcaneDamageDealt : $p2ArcaneDamageDealt) ?? [];
	$arcaneTaken = ($player == 1 ? $p2ArcaneDamageDealt : $p1ArcaneDamageDealt) ?? [];
	$cardsDisrupted = GetCardsDisrupted($player);
	$allyDamagePrevented = GetAllyDamagePrevented($player);

	$countTurnStats = count($turnStats);
	$tsp = TurnStatPieces();

	// Populate turn results - every block up to and including the last one that holds data
	$usedBlocks = UsedTurnStatBlocks($turnStats, $cardsDisrupted);
	$lastUsedBlock = empty($usedBlocks) ? -1 : $usedBlocks[count($usedBlocks) - 1];

	$turnNo = 0;
	for($i = 0; $i <= $lastUsedBlock; $i += $tsp, ++$turnNo) {
		$turnKey = "turn_" . $turnNo;
		
		$cardsUsed = $turnStats[$i + $TurnStats_CardsPlayedOffense] + $turnStats[$i + $TurnStats_CardsPlayedDefense];
		$cardsBlocked = $turnStats[$i + $TurnStats_CardsBlocked];
		$cardsPitched = $turnStats[$i + $TurnStats_CardsPitched];
		$cardsDiscarded = $turnStats[$i + $TurnStats_CardsDiscarded];
		$resourcesUsed = $turnStats[$i + $TurnStats_ResourcesUsed];
		$resourcesLeft = $turnStats[$i + $TurnStats_ResourcesLeft];
		$cardsLeft = $turnStats[$i + $TurnStats_CardsLeft];
		$damageThreatened = $turnStats[$i + $TurnStats_DamageThreatened];
		$damageDealt = $turnStats[$i + $TurnStats_DamageDealt];
		$damageBlocked = $turnStats[$i + $TurnStats_DamageBlocked];
		$damagePrevented = $turnStats[$i + $TurnStats_DamagePrevented];
		$damageTaken = $otherPlayerTurnStats[$i + $TurnStats_DamageDealt] ?? 0;
		$lifeGained = $turnStats[$i + $TurnStats_LifeGained];
		$lifeLost = $turnStats[$i + $TurnStats_LifeLost];

		if($useIntval) {
			$cardsUsed = (int)$cardsUsed;
			$cardsBlocked = (int)$cardsBlocked;
			$cardsPitched = (int)$cardsPitched;
			$cardsDiscarded = (int)$cardsDiscarded;
			$resourcesUsed = (int)$resourcesUsed;
			$resourcesLeft = (int)$resourcesLeft;
			$cardsLeft = (int)$cardsLeft;
			$damageThreatened = (int)$damageThreatened;
			$damageDealt = (int)$damageDealt;
			$damageBlocked = (int)$damageBlocked;
			$damagePrevented = (int)$damagePrevented;
			$damageTaken = (int)$damageTaken;
			$lifeGained = (int)$lifeGained;
			$lifeLost = (int)$lifeLost;
		}

		$entry = &$deck["turnResults"][$turnKey];
		$entry["cardsUsed"] = $cardsUsed;
		$entry["cardsBlocked"] = $cardsBlocked;
		$entry["cardsPitched"] = $cardsPitched;
		$entry["cardsDiscarded"] = $cardsDiscarded;
		$entry["resourcesUsed"] = $resourcesUsed;
		$entry["resourcesLeft"] = $resourcesLeft;
		$entry["cardsLeft"] = $cardsLeft;
		$entry["damageThreatened"] = $damageThreatened;
		$entry["damageDealt"] = $damageDealt;
		$entry["damageBlocked"] = $damageBlocked;
		$entry["damagePrevented"] = $damagePrevented;
		$entry["allyDamagePrevented"] = isset($allyDamagePrevented[$turnNo]) ? (int)$allyDamagePrevented[$turnNo] : 0;
		$entry["damageTaken"] = $damageTaken;
		$entry["arcaneDamageDealt"] = isset($arcaneDealt[$turnNo]) ? (int)$arcaneDealt[$turnNo] : 0;
		$entry["arcaneDamageTaken"] = isset($arcaneTaken[$turnNo]) ? (int)$arcaneTaken[$turnNo] : 0;
		$entry["cardsDisrupted"] = isset($cardsDisrupted[$turnNo]) ? (int)$cardsDisrupted[$turnNo] : 0;
		$entry["lifeGained"] = $lifeGained;
		$entry["lifeLost"] = $lifeLost;
		$entry["lifeAtTurnEnd"] = isset($lifeHistory[$turnNo]) ? (int)$lifeHistory[$turnNo] : null;
		$entry["opponentLifeAtTurnEnd"] = isset($opponentLifeHistory[$turnNo]) ? (int)$opponentLifeHistory[$turnNo] : null;

		// SerializeGameResult has turnNo, SerializeDetailedGameResult doesn't - only add if not using intval
		if(!$useIntval) {
			$entry["turnNo"] = $turnNo;
		}
		unset($entry);
	}

	// Set time information
	$time = ($player == 1 ? $p1TotalTime : $p2TotalTime);
	$totalTime = $p1TotalTime + $p2TotalTime;
	$deck["yourTime"] = $time;
	$deck["totalTime"] = $totalTime;
}
// Returns the offsets of every stat block that holds data for this player.
function UsedTurnStatBlocks(&$turnStats, $cardsDisrupted = [])
{
	$tsp = TurnStatPieces();
	$countTurnStats = count($turnStats);
	$used = [];
	for($i = 0; $i + $tsp <= $countTurnStats; $i += $tsp) {
		$hasTurnStat = false;
		for($j = 0; $j < $tsp; ++$j) {
			if($turnStats[$i + $j] != 0) { $hasTurnStat = true; break; }
		}
		if ($hasTurnStat || intval($cardsDisrupted[intdiv($i, $tsp)] ?? 0) > 0) $used[] = $i;
	}
	return $used;
}

function PopulateAggregateStats(&$deck, &$turnStats, $player = 0)
{
	global $TurnStats_DamageThreatened, $TurnStats_DamageDealt, $TurnStats_CardsPlayedDefense, $TurnStats_CardsBlocked, $TurnStats_DamageBlocked;
	global $TurnStats_ResourcesUsed, $TurnStats_CardsLeft, $TurnStats_LifeGained, $TurnStats_LifeLost, $TurnStats_DamagePrevented;

	$tsp = TurnStatPieces();
	$countTurnStats = count($turnStats);
	if (empty($turnStats) || $countTurnStats < $tsp) return;

	$cardsDisrupted = $player != 0 ? GetCardsDisrupted($player) : [];
	$allyDamagePrevented = $player != 0 ? GetAllyDamagePrevented($player) : [];
	$usedBlocks = UsedTurnStatBlocks($turnStats, $cardsDisrupted);

	// Hand size drives how many cards were available to attack with. Falls back
	// to 4 when the hero is unknown (unit tests, replays of deleted games).
	$handSize = StatsHandSize($player);

	$totals = function($blocks) use (&$turnStats, $TurnStats_DamageThreatened, $TurnStats_DamageDealt,
		$TurnStats_CardsPlayedDefense, $TurnStats_CardsBlocked, $TurnStats_DamageBlocked, $TurnStats_ResourcesUsed,
		$TurnStats_CardsLeft, $TurnStats_LifeGained, $TurnStats_LifeLost, $TurnStats_DamagePrevented, $cardsDisrupted,
		$allyDamagePrevented, $tsp) {
		$t = ["threatened" => 0, "dealt" => 0, "resourcesUsed" => 0, "cardsLeft" => 0, "defensiveCards" => 0,
			  "blocked" => 0, "lifeGained" => 0, "lifePrevented" => 0, "lifeLost" => 0, "disrupted" => 0, "allyPrevented" => 0];
		foreach($blocks as $i) {
			$t["threatened"]     += $turnStats[$i + $TurnStats_DamageThreatened];
			$t["dealt"]          += $turnStats[$i + $TurnStats_DamageDealt];
			$t["resourcesUsed"]  += $turnStats[$i + $TurnStats_ResourcesUsed];
			$t["cardsLeft"]      += $turnStats[$i + $TurnStats_CardsLeft];
			$t["defensiveCards"] += $turnStats[$i + $TurnStats_CardsPlayedDefense] + $turnStats[$i + $TurnStats_CardsBlocked];
			$t["blocked"]        += $turnStats[$i + $TurnStats_DamageBlocked];
			$t["lifeGained"]     += $turnStats[$i + $TurnStats_LifeGained];
			$t["lifePrevented"]  += $turnStats[$i + $TurnStats_DamagePrevented];
			$t["lifeLost"]       += $turnStats[$i + $TurnStats_LifeLost];
			$t["disrupted"]      += intval($cardsDisrupted[intdiv($i, $tsp)] ?? 0);
			$t["allyPrevented"]  += intval($allyDamagePrevented[intdiv($i, $tsp)] ?? 0);
		}
		return $t;
	};

	// One variant per combination of the frontend's "exclude turn 0" and
	// "exclude last turn" toggles: "" keeps every turn, "_NoFirst" drops turn 0,
	// "_NoLast" drops the player's final turn, "_NoFirst_NoLast" drops both.
	$write = function($suffix, $blocks) use (&$deck, $totals, $handSize) {
		$t = $totals($blocks);
		$numTurns = count($blocks);
		if ($numTurns < 1) $numTurns = 1;
		$offensiveCards = $handSize * $numTurns - $t["defensiveCards"];
		if ($offensiveCards < 1) $offensiveCards = 1;
		// $lifeLost is stored negative, so adding it subtracts the life you spent.
		$combatValue = $t["threatened"] + $t["blocked"];
		$value = $combatValue + $t["lifeGained"] + $t["lifeLost"] + $t["lifePrevented"];

		$deck["totalDamageThreatened$suffix"] = $t["threatened"];
		$deck["totalDamageDealt$suffix"] = $t["dealt"];
		$deck["totalLifeGained$suffix"] = $t["lifeGained"];
		$deck["totalDamageBlocked$suffix"] = $t["blocked"];
		$deck["totalDamagePrevented$suffix"] = $t["lifePrevented"];
		$deck["totalLifeLost$suffix"] = $t["lifeLost"];
		$deck["averageDamageThreatenedPerTurn$suffix"] = round($t["threatened"] / $numTurns, 2);
		$deck["averageDamageDealtPerTurn$suffix"] = round($t["dealt"] / $numTurns, 2);
		$deck["averageDamageThreatenedPerCard$suffix"] = round($t["threatened"] / $offensiveCards, 2);
		$deck["averageResourcesUsedPerTurn$suffix"] = round($t["resourcesUsed"] / $numTurns, 2);
		$deck["averageCardsLeftOverPerTurn$suffix"] = round($t["cardsLeft"] / $numTurns, 2);
		$deck["averageCombatValuePerTurn$suffix"] = round($combatValue / $numTurns, 2);
		$deck["averageValuePerTurn$suffix"] = round($value / $numTurns, 2);
		$deck["totalCardsDisrupted$suffix"] = $t["disrupted"];
		$deck["averageValueWithDisruptionPerTurn$suffix"] = round(($value + DISRUPTION_VALUE_PER_CARD * $t["disrupted"]) / $numTurns, 2);
		$deck["totalAllyDamagePrevented$suffix"] = $t["allyPrevented"];
		$deck["averageValueWithoutAllyPreventedPerTurn$suffix"] = round(($value - $t["allyPrevented"]) / $numTurns, 2);
		$deck["averageValueWithDisruptionWithoutAllyPreventedPerTurn$suffix"] = round(($value - $t["allyPrevented"] + DISRUPTION_VALUE_PER_CARD * $t["disrupted"]) / $numTurns, 2);
	};
	$blocksNoLast = $usedBlocks;
	if (count($blocksNoLast) > 0) array_pop($blocksNoLast);
	$dropTurnZero = fn($blocks) => array_values(array_filter($blocks, fn($block) => $block != 0));
	$write("", $usedBlocks);
	$write("_NoLast", $blocksNoLast);
	$write("_NoFirst", $dropTurnZero($usedBlocks));
	$write("_NoFirst_NoLast", $dropTurnZero($blocksNoLast));
}

function BuildCharacterEntries($characterString)
{
	$entries = [];
	foreach (array_count_values(explode(" ", $characterString)) as $card => $numCopies) {
		$entries[] = [
			"cardId" => $card,
			"cardName" => CardName($card),
			"numCopies" => $numCopies,
		];
	}
	return $entries;
}

function BuildDeckCardEntries($deckString)
{
	$entries = [];
	foreach (array_count_values(explode(" ", $deckString)) as $card => $numCopies) {
		$entries[] = [
			"cardId" => $card,
			"played" => 0,
			"blocked" => 0,
			"pitched" => 0,
			"hits" => 0,
			"discarded" => 0,
			"charged" => 0,
			"cardName" => CardName($card),
			"pitchValue" => PitchValue($card),
			"numCopies" => $numCopies,
		];
	}
	return $entries;
}

// Folds the per-card stat array into $deck: decklist cards update their existing
// cardResults entry, everything else lands in arenaCardResults or tokenResults.
// $useIntval matches the numeric casting SerializeDetailedGameResult applies.
function PopulateCardStatResults(&$deck, $cardStats, $useIntval)
{
	global $CardStats_TimesPlayed, $CardStats_TimesBlocked, $CardStats_TimesPitched, $CardStats_TimesHit, $CardStats_TimesCharged;
	global $CardStats_TimesKatsuDiscard, $CardStats_TimesDiscarded, $CardStats_TimesActivated, $CardStats_TimesPassiveTriggered;

	// Build a cardId → index map to avoid O(n*m) inner-loop lookups
	$cardResultIndex = [];
	foreach ($deck["cardResults"] as $j => $cr) {
		$cardResultIndex[$cr["cardId"]] = $j;
	}

	$csp = CardStatPieces();
	$countCardStats = count($cardStats);
	for ($i = 0; $i < $countCardStats; $i += $csp) {
		$cardId = $cardStats[$i];
		$stat = fn($offset) => $useIntval ? intval($cardStats[$i + $offset]) : $cardStats[$i + $offset];
		if (isset($cardResultIndex[$cardId])) {
			$j = $cardResultIndex[$cardId];
			$deck["cardResults"][$j]["played"] = $stat($CardStats_TimesPlayed);
			$deck["cardResults"][$j]["blocked"] = $stat($CardStats_TimesBlocked);
			$deck["cardResults"][$j]["pitched"] = $stat($CardStats_TimesPitched);
			$deck["cardResults"][$j]["hits"] = $stat($CardStats_TimesHit);
			$deck["cardResults"][$j]["charged"] = $stat($CardStats_TimesCharged);
			$deck["cardResults"][$j]["katsuDiscard"] = $stat($CardStats_TimesKatsuDiscard);
			$deck["cardResults"][$j]["discarded"] = $stat($CardStats_TimesDiscarded);
			$deck["cardResults"][$j]["activated"] = $stat($CardStats_TimesActivated);
			$deck["cardResults"][$j]["passiveTriggered"] = $stat($CardStats_TimesPassiveTriggered);
			continue;
		}
		// If card has stats but wasn't in the decklist, route to arenaCardResults if equipment/weapon/character/companion or if activated from play (e.g. ally tokens), otherwise tokenResults
		$cardType = CardType($cardId);
		$cardResult = [
			"cardId" => $cardId,
			"played" => $stat($CardStats_TimesPlayed),
			"blocked" => $stat($CardStats_TimesBlocked),
			"pitched" => $stat($CardStats_TimesPitched),
			"hits" => $stat($CardStats_TimesHit),
			"discarded" => $stat($CardStats_TimesDiscarded),
			"charged" => $stat($CardStats_TimesCharged),
			"cardName" => CardName($cardId),
			"pitchValue" => PitchValue($cardId),
			"katsuDiscard" => $stat($CardStats_TimesKatsuDiscard),
			"activated" => $stat($CardStats_TimesActivated),
			"passiveTriggered" => $stat($CardStats_TimesPassiveTriggered),
		];
		if (DelimStringContains($cardType, "C") || DelimStringContains($cardType, "E") || DelimStringContains($cardType, "W") || DelimStringContains($cardType, "Companion") || $stat($CardStats_TimesActivated) > 0 || $stat($CardStats_TimesPassiveTriggered) > 0 || $stat($CardStats_TimesPitched) > 0) {
			$deck["arenaCardResults"][] = $cardResult;
		} else {
			$deck["tokenResults"][] = $cardResult;
		}
	}
}

function SerializeGameResult($player, $DeckLink, $deckAfterSB, $gameID = "", $opposingHero = "", $gameName = "", $deckbuilderID = "", $includeFullLog=false, $forStatsScreen=false)
{
	global $winner, $currentTurn, $CardStats_TimesPlayed, $CardStats_TimesBlocked, $CardStats_TimesPitched, $CardStats_TimesHit, $CardStats_TimesCharged, $firstPlayer;
	global $CardStats_TimesKatsuDiscard, $CardStats_TimesDiscarded, $CardStats_TimesActivated, $CardStats_TimesPassiveTriggered;
	global $CS_OriginalHero;
	if($DeckLink != "") {
		$DeckLink = explode("/", $DeckLink);
		$DeckLink = $DeckLink[count($DeckLink) - 1];
	}
	$deckAfterSB = explode("\r\n", $deckAfterSB);
	if(count($deckAfterSB) == 1) return "";
	$character = $deckAfterSB[0];
	$deckAfterSB = $deckAfterSB[1];
	$deck = [];
	if($gameID != "") $deck["gameId"] = $gameID;
	if($gameName != "") $deck["gameName"] = $gameName;
	$deck["deckId"] = $DeckLink;
	$deck["turns"] = CountAttackingTurns($player);
	$deck["result"] = ($player == $winner ? 1 : 0);
	if($winner == "1" || $winner == "2" || IsGameOver()) {
		$deck["winner"] = intval($winner);
	}
	$deck["firstPlayer"] = ($player == $firstPlayer ? 1 : 0);
	if($opposingHero != "") $deck["opposingHero"] = $opposingHero;
	if($deckbuilderID != "") $deck["deckbuilderID"] = $deckbuilderID;
	
	// Add hero information for display
	$characterCards = explode(" ", $character);
	if(count($characterCards) > 0) {
		$yourHeroCardID = $characterCards[0];
		$deck["yourHero"] = $yourHeroCardID;
		$deck["startingLife"] = CharacterHealth($yourHeroCardID);
	}

	// Add opponent's hero if provided
	if($opposingHero != "") {
		$deck["opponentHero"] = $opposingHero;
		$opposingOriginalHero = GetClassState($player == 1 ? 2 : 1, $CS_OriginalHero);
		if (!is_string($opposingOriginalHero) || $opposingOriginalHero == "" || $opposingOriginalHero == "-") $opposingOriginalHero = $opposingHero;
		$deck["opponentStartingLife"] = CharacterHealth($opposingOriginalHero);
	}

	$deck["cardResults"] = BuildDeckCardEntries($deckAfterSB);
	$deck["character"] = BuildCharacterEntries($character);

	$cardStats = &GetCardStats($player);
	$deck["tokenResults"] = [];
	$deck["arenaCardResults"] = [];

	PopulateCardStatResults($deck, $cardStats, false);

	$turnStats = &GetTurnStats($player);
	$otherPlayerTurnStats = &GetTurnStats($player == 1 ? 2 : 1);

	// Use helper function to populate turn stats and aggregates (useIntval=false for SerializeGameResult)
	PopulateTurnStatsAndAggregates($deck, $turnStats, $otherPlayerTurnStats, $player, false);
	PopulateAggregateStats($deck, $turnStats, $player);
	$deck["disruptionValuePerCard"] = DISRUPTION_VALUE_PER_CARD;
	if ($forStatsScreen) {
		$deck["handSize"] = StatsHandSize($player);
		$deck["turnDefensiveCards"] = TurnDefensiveCards($player);
		$deck["countedTurns"] = array_map(fn($block) => intdiv($block, TurnStatPieces()), UsedTurnStatBlocks($turnStats, GetCardsDisrupted($player)));
		$lethalAttackPower = PendingLethalAttackPower($player);
		if ($lethalAttackPower > 0) $deck["lethalAttack"] = ["turnNo" => GetStatTurnIndex($player), "power" => $lethalAttackPower];
	}

	$contractsCompleted = GetContractsCompleted($player);
	if ($contractsCompleted > 0) $deck["contractsCompleted"] = $contractsCompleted;
	$createdCardResults = GetCreatedCardResults($player);
	if (!empty($createdCardResults)) $deck["createdCardResults"] = $createdCardResults;

	if($includeFullLog) { $deck["fullLog"] = IsPatron($player) ? implode("<BR>", explode("\r\n", @file_get_contents("./Games/" . $gameID . "/fullGamelog.txt"))) : ""; }
	
	return json_encode($deck);
}

function SerializeDetailedGameResult($player, $DeckLink, $deckAfterSB, $gameID = "", $opposingHero = "", $gameName = "", $deckbuilderID = "", $playerHero = "", $excludePrivateFields = false)
{
	global $winner, $currentTurn, $CardStats_TimesPlayed, $CardStats_TimesBlocked, $CardStats_TimesPitched, $CardStats_TimesHit, $CardStats_TimesCharged, $firstPlayer;
	global $CardStats_TimesKatsuDiscard, $CardStats_TimesDiscarded, $CardStats_TimesActivated, $CardStats_TimesPassiveTriggered;
	global $CS_OriginalHero;
	if($DeckLink != "") {
		$DeckLink = explode("/", $DeckLink);
		$DeckLink = $DeckLink[count($DeckLink) - 1];
	}
	$deckAfterSB = explode("\r\n", $deckAfterSB);
	if(count($deckAfterSB) == 1) return "";
	$character = $deckAfterSB[0];
	$deckAfterSB = $deckAfterSB[1];
	$deck = [];
	if($gameID != "") $deck["gameId"] = $gameID;
	if($gameName != "") $deck["gameName"] = $gameName;
	$deck["deckId"] = $DeckLink;
	$deck["turns"] = CountAttackingTurns($player);
	$deck["result"] = ($player == $winner ? 1 : 0);
	if($winner == "1" || $winner == "2") $deck["winner"] = intval($winner);
	$deck["firstPlayer"] = ($player == $firstPlayer ? 1 : 0);
	if($opposingHero != "") $deck["opposingHero"] = $opposingHero;
	$playerOriginalHero = GetClassState($player, $CS_OriginalHero);
	if ($playerOriginalHero == "-") $playerOriginalHero = $playerHero;
	$opposingOriginalHero = GetClassState($player == 1 ? 2 : 1, $CS_OriginalHero);
	if ($opposingOriginalHero == "-") $opposingOriginalHero = $opposingHero;
	if($opposingHero != "") $deck["opponentStartingLife"] = intval(CharacterHealth($opposingOriginalHero));
	if($playerHero != "") $deck["playerHero"] = $playerHero;
	if($playerHero != "") $deck["startingLife"] = intval(CharacterHealth($playerOriginalHero));
	if($deckbuilderID != "") $deck["deckbuilderID"] = $deckbuilderID;
	$deck["cardResults"] = BuildDeckCardEntries($deckAfterSB);
	$deck["character"] = BuildCharacterEntries($character);

	$cardStats = &GetCardStats($player);
	$deck["tokenResults"] = [];
	$deck["arenaCardResults"] = [];

	PopulateCardStatResults($deck, $cardStats, true);
	$turnStats = &GetTurnStats($player);
	$otherPlayerTurnStats = &GetTurnStats($player == 1 ? 2 : 1);

	PopulateTurnStatsAndAggregates($deck, $turnStats, $otherPlayerTurnStats, $player, true);
	PopulateAggregateStats($deck, $turnStats, $player);

	$contractsCompleted = GetContractsCompleted($player);
	if ($contractsCompleted > 0) $deck["contractsCompleted"] = $contractsCompleted;
	$createdCardResults = GetCreatedCardResults($player);
	if (!empty($createdCardResults)) $deck["createdCardResults"] = $createdCardResults;

	// FaB Insights and FaB Bazaar consume this payload, so it keeps the two
	// variants it has always had, with the averages still omitting turn 0. The
	// extra variants behind the end game screen's toggles stay out of it.
	$averageStats = ["averageDamageThreatenedPerTurn", "averageDamageDealtPerTurn", "averageDamageThreatenedPerCard",
		"averageResourcesUsedPerTurn", "averageCardsLeftOverPerTurn", "averageCombatValuePerTurn", "averageValuePerTurn"];
	foreach (["" => "_NoFirst", "_NoLast" => "_NoFirst_NoLast"] as $suffix => $source) {
		foreach ($averageStats as $stat) {
			if (isset($deck["$stat$source"])) $deck["$stat$suffix"] = $deck["$stat$source"];
		}
	}
	foreach (["_NoFirst", "_NoFirst_NoLast"] as $suffix) {
		foreach (array_merge($averageStats, ["totalDamageThreatened", "totalDamageDealt", "totalLifeGained",
			"totalDamageBlocked", "totalDamagePrevented", "totalLifeLost"]) as $stat) {
			unset($deck["$stat$suffix"]);
		}
	}
	foreach (["", "_NoLast", "_NoFirst", "_NoFirst_NoLast"] as $suffix) {
		unset($deck["totalCardsDisrupted$suffix"], $deck["averageValueWithDisruptionPerTurn$suffix"]);
		unset($deck["totalAllyDamagePrevented$suffix"], $deck["averageValueWithoutAllyPreventedPerTurn$suffix"],
			$deck["averageValueWithDisruptionWithoutAllyPreventedPerTurn$suffix"]);
	}

	// Exclude private fields if stats are disabled
	if ($excludePrivateFields) {
		unset($deck["deckbuilderID"]);
		unset($deck["cardResults"]);
		unset($deck["character"]);
		unset($deck["yourTime"]);
		unset($deck["turnResults"]);
		unset($deck["contractsCompleted"]);
		unset($deck["createdCardResults"]);
		foreach (["", "_NoLast"] as $suffix) {
			foreach (["totalDamageThreatened", "totalDamageDealt", "totalLifeGained", "totalDamageBlocked",
				"totalDamagePrevented", "totalLifeLost", "averageDamageThreatenedPerTurn", "averageDamageDealtPerTurn",
				"averageDamageThreatenedPerCard", "averageResourcesUsedPerTurn", "averageCardsLeftOverPerTurn",
				"averageCombatValuePerTurn", "averageValuePerTurn"] as $stat) {
				unset($deck["$stat$suffix"]);
			}
		}
	}

	return json_encode($deck);
}

function SavePatreonTokens($accessToken, $refreshToken)
{
	if(!isset($_SESSION["userid"])) return;
	$userID = $_SESSION["userid"];
	$conn = GetDBConnection(DBL_SAVE_PATREON_TOKENS);
	$sql = "UPDATE users SET patreonAccessToken=?, patreonRefreshToken=? WHERE usersid=?";
	$stmt = mysqli_stmt_init($conn);
	if(mysqli_stmt_prepare($stmt, $sql)) {
		mysqli_stmt_bind_param($stmt, "sss", $accessToken, $refreshToken, $userID);
		mysqli_stmt_execute($stmt);
		mysqli_stmt_close($stmt);
	}
	mysqli_close($conn);
}

function SaveSetting($playerId, $settingNumber, $value)
{
	if($playerId == "" || $playerId == "-" || !is_numeric($playerId)) return;
	$conn = GetDBConnection(DBL_SAVE_SETTING);
	if (!$conn) {
		return;
	}
	$sql = "insert into savedsettings (playerId, settingNumber, settingValue) values (?, ?, ?) ON DUPLICATE KEY UPDATE settingValue = VALUES(settingValue);";
	$stmt = mysqli_stmt_init($conn);
	if(mysqli_stmt_prepare($stmt, $sql)) {
		mysqli_stmt_bind_param($stmt, "sss", $playerId, $settingNumber, $value);
		mysqli_stmt_execute($stmt);
		mysqli_stmt_close($stmt);
	}
	mysqli_close($conn);
}

function LoadSavedSettings($playerId)
{
	if($playerId == "") {
		return [];
	}
	$output = [];
	$conn = GetDBConnection(DBL_LOAD_SAVED_SETTINGS);
	if (!$conn) return [];
	$sql = "select settingNumber,settingValue from `savedsettings` where playerId=(?)";
	$stmt = mysqli_stmt_init($conn);
	if(mysqli_stmt_prepare($stmt, $sql)) {
		mysqli_stmt_bind_param($stmt, "s", $playerId);
		mysqli_stmt_execute($stmt);
		$data = mysqli_stmt_get_result($stmt);
		while($row = mysqli_fetch_array($data, MYSQLI_NUM)) {
			$output[] = $row[0];
			$output[] = $row[1];
		}
		mysqli_free_result($data);  // FREE RESULT BEFORE CLOSING STATEMENT
		mysqli_stmt_close($stmt);
	}
	mysqli_close($conn);
	return $output;
}

function SendEmailAPI($userEmail, $url)
{
	include "../APIKeys/APIKeys.php";
	
	// Check if SendGrid API key is configured
	if (empty($sendgridKey)) {
		return;
	}
	
	// Check if vendor/autoload.php exists (SendGrid installed)
	if (!file_exists('../vendor/autoload.php')) {
		error_log("SendGrid dependencies not installed. Reset link logged to file for testing.");
		return;
	}
	
	require '../vendor/autoload.php';

	// Use verified SendGrid domain (em5232.talishar.net is verified in your SendGrid account)
	$fromEmail = "noreply@em5232.talishar.net";
	$fromName = "Talishar";

	$email = new Mail();
	$email->setFrom($fromEmail, $fromName);
	$email->setSubject("Talishar Password Reset Link");
	$email->addTo($userEmail);
	$email->addContent(
		"text/html",
		"<html><body style='font-family: Arial, sans-serif;'>
        <h2>Password Reset Request</h2>
        <p>We received a password reset request for your Talishar account.</p>
        <p>If you did not make this request, you can safely ignore this email.</p>
        <p style='margin: 20px 0;'><a href='" . htmlspecialchars($url) . "' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 4px; display: inline-block;'>Reset Password</a></p>
        <p>This link expires in 30 minutes.</p>
        </body></html>"
	);
	
	try {
		$sendgrid = new \SendGrid($sendgridKey);
		
		// Attempt 1: Try standard SendGrid send
		$response = $sendgrid->send($email);
		$statusCode = $response->statusCode();
		
		if ($statusCode === 202) {
			error_log("SendGrid: Password reset email sent to $userEmail (Status: 202)");
			return;
		} else {
			error_log("SendGrid warning: Status $statusCode for $userEmail");
			error_log("SendGrid response: " . $response->body());
		}
	} catch (Exception $e) {
		// Attempt 2: Try with direct cURL call and SSL verification disabled
		error_log("SendGrid initial attempt failed: " . $e->getMessage());
		SendEmailAPICurlFallback($userEmail, $url, $email, $sendgridKey);
	}
}

/**
 * Fallback email sending using direct cURL with SSL verification disabled
 * Used when SendGrid PHP SDK fails due to SSL certificate issues (common in Docker/Windows)
 */
function SendEmailAPICurlFallback($userEmail, $url, $email, $sendgridKey)
{
	try {
		error_log("Attempting SendGrid email with cURL fallback for $userEmail");
		
		// Build raw JSON for SendGrid API manually
		$emailData = [
			"personalizations" => [
				[
					"to" => [
						["email" => $userEmail]
					]
				]
			],
			"from" => [
				"email" => "noreply@em5232.talishar.net",
				"name" => "Talishar"
			],
			"subject" => "Talishar Password Reset Link",
			"content" => [
				[
					"type" => "text/html",
					"value" => "<html><body style='font-family: Arial, sans-serif;'>
					<h2>Password Reset Request</h2>
					<p>We received a password reset request for your Talishar account.</p>
					<p>If you did not make this request, you can safely ignore this email.</p>
					<p style='margin: 20px 0;'><a href='" . htmlspecialchars($url) . "' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 4px; display: inline-block;'>Reset Password</a></p>
					<p>This link expires in 30 minutes.</p>
					</body></html>"
				]
			]
		];
		
		$ch = curl_init();
		curl_setopt($ch, CURLOPT_URL, 'https://api.sendgrid.com/v3/mail/send');
		curl_setopt($ch, CURLOPT_POST, 1);
		curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($emailData));
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_TIMEOUT, 30);
		
		// CRITICAL FIX: Disable SSL verification for problematic environments
		curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
		curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
		
		curl_setopt($ch, CURLOPT_HTTPHEADER, [
			'Authorization: Bearer ' . $sendgridKey,
			'Content-Type: application/json'
		]);
		
		$response = curl_exec($ch);
		$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
		$curlError = curl_error($ch);
		curl_close($ch);
		
		if ($httpCode === 202) {
			error_log("SendGrid cURL fallback: Email accepted for $userEmail (Status: 202)");
		} elseif ($curlError) {
			error_log("SendGrid cURL fallback error: $curlError (HTTP $httpCode) for $userEmail");
		} else {
			error_log("SendGrid cURL fallback response: HTTP $httpCode - $response for $userEmail");
		}
		
	} catch (Exception $e) {
		error_log("SendGrid cURL fallback exception: " . $e->getMessage() . " for $userEmail");
	}
}

// Returns the player's display name, falling back to the account handle when unset.
function GetDisplayNameByUid($uid)
{
	if ($uid == "" || $uid == "-") return $uid;
	$conn = GetDBConnection(DBL_GET_DISPLAY_NAME);
	if (!$conn) return $uid;
	$displayName = null;
	$sql = "SELECT displayName FROM users WHERE usersUid = ?";
	$stmt = mysqli_stmt_init($conn);
	if (mysqli_stmt_prepare($stmt, $sql)) {
		mysqli_stmt_bind_param($stmt, "s", $uid);
		mysqli_stmt_execute($stmt);
		mysqli_stmt_bind_result($stmt, $displayName);
		mysqli_stmt_fetch($stmt);
		mysqli_stmt_close($stmt);
	}
	return ($displayName !== null && $displayName !== "") ? $displayName : $uid;
}

function ResolveNameToAccount($name)
{
	if ($name == "") return null;
	$conn = GetDBConnection(DBL_RESOLVE_NAME_TO_ACCOUNT);
	if (!$conn) return null;

	$queries = [
		"SELECT usersId, usersUid FROM users WHERE usersUid = ? LIMIT 1",
		"SELECT usersId, usersUid FROM users WHERE displayName = ? LIMIT 1",
		"SELECT u.usersId, u.usersUid FROM name_history h JOIN users u ON u.usersId = h.usersId
		 WHERE h.oldName = ? OR h.newName = ? ORDER BY h.changedAt DESC LIMIT 1"
	];
	foreach ($queries as $i => $sql) {
		$stmt = mysqli_stmt_init($conn);
		if (!mysqli_stmt_prepare($stmt, $sql)) continue;
		if ($i == 2) mysqli_stmt_bind_param($stmt, "ss", $name, $name);
		else mysqli_stmt_bind_param($stmt, "s", $name);
		mysqli_stmt_execute($stmt);
		$usersId = null;
		$usersUid = null;
		mysqli_stmt_bind_result($stmt, $usersId, $usersUid);
		$found = mysqli_stmt_fetch($stmt);
		mysqli_stmt_close($stmt);
		if ($found) return ["usersId" => $usersId, "usersUid" => $usersUid];
	}
	return null;
}

function BanPlayer($uid, $bannedBy = "")
{
	$account = ResolveNameToAccount($uid);
	if ($account !== null) $uid = $account["usersUid"];
	$conn = GetDBConnection(DBL_BAN_PLAYER);
	if (!$conn) return $uid;
	$sql = "UPDATE users SET isBanned = true WHERE usersUid = ?";
	$stmt = mysqli_stmt_init($conn);
	if (mysqli_stmt_prepare($stmt, $sql)) {
		mysqli_stmt_bind_param($stmt, "s", $uid);
		mysqli_stmt_execute($stmt);
		mysqli_stmt_close($stmt);
	}
	EnsureBannedPlayersTable($conn);
	$sql = "INSERT INTO banned_players (name, bannedBy) VALUES (?, ?) ON DUPLICATE KEY UPDATE name = name";
	$stmt = mysqli_stmt_init($conn);
	if (mysqli_stmt_prepare($stmt, $sql)) {
		mysqli_stmt_bind_param($stmt, "ss", $uid, $bannedBy);
		mysqli_stmt_execute($stmt);
		mysqli_stmt_close($stmt);
	}
	if (function_exists('apcu_delete')) @apcu_delete('talishar_banned_players');
	return $uid;
}

function UnbanPlayer($name)
{
	$conn = GetDBConnection(DBL_BAN_PLAYER);
	if (!$conn) return false;
	$removed = 0;
	$sql = "UPDATE users SET isBanned = 0 WHERE usersUid = ? AND isBanned = 1";
	$stmt = mysqli_stmt_init($conn);
	if (mysqli_stmt_prepare($stmt, $sql)) {
		mysqli_stmt_bind_param($stmt, "s", $name);
		mysqli_stmt_execute($stmt);
		$removed += mysqli_stmt_affected_rows($stmt);
		mysqli_stmt_close($stmt);
	}
	EnsureBannedPlayersTable($conn);
	$sql = "DELETE FROM banned_players WHERE name = ?";
	$stmt = mysqli_stmt_init($conn);
	if (mysqli_stmt_prepare($stmt, $sql)) {
		mysqli_stmt_bind_param($stmt, "s", $name);
		mysqli_stmt_execute($stmt);
		$removed += mysqli_stmt_affected_rows($stmt);
		mysqli_stmt_close($stmt);
	}
	mysqli_close($conn);
	$bannedPlayersFile = dirname(__DIR__) . "/HostFiles/bannedPlayers.txt";
	$handle = @fopen($bannedPlayersFile, "c+");
	if ($handle) {
		if (flock($handle, LOCK_EX)) {
			$lines = preg_split('/\r\n|\r|\n/', stream_get_contents($handle));
			$kept = array_filter($lines, fn($line) => trim($line) !== "" && strcasecmp(trim($line), $name) !== 0);
			$removed += count(array_filter($lines, fn($line) => trim($line) !== "")) - count($kept);
			ftruncate($handle, 0);
			rewind($handle);
			fwrite($handle, count($kept) > 0 ? implode("\r\n", $kept) . "\r\n" : "");
			fflush($handle);
			flock($handle, LOCK_UN);
		}
		fclose($handle);
	}
	if (function_exists('apcu_delete')) @apcu_delete('talishar_banned_players');
	return $removed > 0;
}

function RefreshSessionBanFlag()
{
	if (intval($_SESSION["isBanned"] ?? 0) != 1 || empty($_SESSION["userid"])) return;
	$now = time();
	if ($now - intval($_SESSION["banCheckedAt"] ?? 0) < 60) return;
	$_SESSION["banCheckedAt"] = $now;
	try {
		$conn = GetDBConnection(DBL_REFRESH_SESSION_BAN);
		if (!$conn) return;
		$userId = intval($_SESSION["userid"]);
		$stmt = mysqli_stmt_init($conn);
		if (mysqli_stmt_prepare($stmt, "SELECT isBanned FROM users WHERE usersId = ?")) {
			mysqli_stmt_bind_param($stmt, "i", $userId);
			mysqli_stmt_execute($stmt);
			$isBanned = null;
			mysqli_stmt_bind_result($stmt, $isBanned);
			if (mysqli_stmt_fetch($stmt)) $_SESSION["isBanned"] = intval($isBanned);
			mysqli_stmt_close($stmt);
		}
		mysqli_close($conn);
	} catch (\Throwable $e) {
		error_log("RefreshSessionBanFlag: " . $e->getMessage());
	}
}

function EnsureBannedPlayersTable($conn)
{
	$sql = "CREATE TABLE IF NOT EXISTS banned_players (
		name VARCHAR(255) NOT NULL PRIMARY KEY,
		bannedBy VARCHAR(255) DEFAULT NULL,
		createdAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP
	) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
	if (!mysqli_query($conn, $sql)) {
		error_log("Failed to create banned_players table: " . mysqli_error($conn));
	}
}

function EnsureBannedIPsTable($conn)
{
	$sql = "CREATE TABLE IF NOT EXISTS banned_ips (
		ip VARCHAR(45) NOT NULL PRIMARY KEY,
		bannedBy VARCHAR(255) DEFAULT NULL,
		createdAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP
	) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
	if (!mysqli_query($conn, $sql)) {
		error_log("Failed to create banned_ips table: " . mysqli_error($conn));
	}
}

function BanIP($ip, $bannedBy = "")
{
	$conn = GetDBConnection(DBL_BAN_PLAYER);
	if (!$conn) return false;
	EnsureBannedIPsTable($conn);
	$sql = "INSERT INTO banned_ips (ip, bannedBy) VALUES (?, ?) ON DUPLICATE KEY UPDATE ip = ip";
	$stmt = mysqli_stmt_init($conn);
	$success = false;
	if (mysqli_stmt_prepare($stmt, $sql)) {
		mysqli_stmt_bind_param($stmt, "ss", $ip, $bannedBy);
		$success = mysqli_stmt_execute($stmt);
		mysqli_stmt_close($stmt);
	}
	mysqli_close($conn);
	if ($success) InvalidateIPBanCache($ip);
	return $success;
}

function UnbanIP($ip)
{
	$conn = GetDBConnection(DBL_BAN_PLAYER);
	if (!$conn) return false;
	EnsureBannedIPsTable($conn);
	$sql = "DELETE FROM banned_ips WHERE ip = ?";
	$stmt = mysqli_stmt_init($conn);
	$success = false;
	if (mysqli_stmt_prepare($stmt, $sql)) {
		mysqli_stmt_bind_param($stmt, "s", $ip);
		$success = mysqli_stmt_execute($stmt);
		mysqli_stmt_close($stmt);
	}
	mysqli_close($conn);
	if (!$success) return false;
	$bannedIPsFile = dirname(__DIR__) . "/HostFiles/bannedIPs.txt";
	$handle = @fopen($bannedIPsFile, "c+");
	if ($handle) {
		if (flock($handle, LOCK_EX)) {
			$lines = preg_split('/\r\n|\r|\n/', stream_get_contents($handle));
			$kept = array_filter($lines, fn($line) => trim($line) !== "" && trim($line) !== $ip);
			ftruncate($handle, 0);
			rewind($handle);
			fwrite($handle, count($kept) > 0 ? implode("\r\n", $kept) . "\r\n" : "");
			fflush($handle);
			flock($handle, LOCK_UN);
		}
		fclose($handle);
	}
	InvalidateIPBanCache($ip);
	return true;
}

function IsIPInCIDR($ip, $cidr)
{
	if (!is_string($ip) || !is_string($cidr)) return false;
	if (strpos($cidr, '/') === false) return $ip === $cidr;
	list($subnet, $bits) = explode('/', $cidr, 2);
	if ($bits === '' || !ctype_digit($bits)) return false;
	$bits = (int)$bits;
	$ipBin = @inet_pton($ip);
	$subnetBin = @inet_pton($subnet);
	if ($ipBin === false || $subnetBin === false || strlen($ipBin) !== strlen($subnetBin)) {
		return false;
	}
	if ($bits > strlen($ipBin) * 8) return false;
	$bytes = intdiv($bits, 8);
	$remainderBits = $bits % 8;
	if ($bytes > 0 && substr($ipBin, 0, $bytes) !== substr($subnetBin, 0, $bytes)) {
		return false;
	}
	if ($remainderBits > 0) {
		$mask = ~(0xFF >> $remainderBits) & 0xFF;
		if ((ord($ipBin[$bytes]) & $mask) !== (ord($subnetBin[$bytes]) & $mask)) {
			return false;
		}
	}
	return true;
}

function IsCloudflareIP($ip)
{
	// Official ranges: https://www.cloudflare.com/ips/
	static $cfRanges = [
		'173.245.48.0/20',
		'103.21.244.0/22',
		'103.22.200.0/22',
		'103.31.4.0/22',
		'141.101.64.0/18',
		'108.162.192.0/18',
		'190.93.240.0/20',
		'188.114.96.0/20',
		'197.234.240.0/22',
		'198.41.128.0/17',
		'162.158.0.0/15',
		'104.16.0.0/13',
		'104.24.0.0/14',
		'172.64.0.0/13',
		'131.0.72.0/22',
		'2400:cb00::/32',
		'2606:4700::/32',
		'2803:f800::/32',
		'2405:b500::/32',
		'2405:8100::/32',
		'2a06:98c0::/29',
		'2c0f:f248::/32',
	];
	foreach ($cfRanges as $range) {
		if (IsIPInCIDR($ip, $range)) return true;
	}
	return false;
}

function GetClientIP()
{
	$remoteAddr = $_SERVER['REMOTE_ADDR'] ?? "";
	if ($remoteAddr !== "" && IsCloudflareIP($remoteAddr) && !empty($_SERVER['HTTP_CF_CONNECTING_IP'])) {
		$cfIP = $_SERVER['HTTP_CF_CONNECTING_IP'];
		if (filter_var($cfIP, FILTER_VALIDATE_IP)) {
			return $cfIP;
		}
	}
	return $remoteAddr;
}

function IPBanCacheKey($ip)
{
	return "ip_banned_" . hash("sha256", strval($ip));
}

function IsIPBanCacheAvailable()
{
	return extension_loaded('apcu') && ini_get('apc.enabled') && function_exists('apcu_fetch');
}

function InvalidateIPBanCache($ip)
{
	global $ipBanRequestCache;
	if (isset($ipBanRequestCache) && is_array($ipBanRequestCache)) unset($ipBanRequestCache[$ip]);
	if (IsIPBanCacheAvailable()) @apcu_delete(IPBanCacheKey($ip));
}

function IsIPBanned($ip = null, $connection = null)
{
	global $ipBanRequestCache;
	if ($ip === null) $ip = GetClientIP();
	if ($ip == "") return false;

	if (!isset($ipBanRequestCache) || !is_array($ipBanRequestCache)) $ipBanRequestCache = [];
	if (array_key_exists($ip, $ipBanRequestCache)) return $ipBanRequestCache[$ip];
	if (IsIPBanCacheAvailable()) {
		$cacheHit = false;
		$cached = @apcu_fetch(IPBanCacheKey($ip), $cacheHit);
		if ($cacheHit) return $ipBanRequestCache[$ip] = (bool)$cached;
	}

	$banned = false;

	$bannedIPsFile = dirname(__DIR__) . "/HostFiles/bannedIPs.txt";
	if (file_exists($bannedIPsFile)) {
		$lines = @file($bannedIPsFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
		if ($lines && in_array($ip, array_map('trim', $lines))) $banned = true;
	}

	if (!$banned) {
		$ownsConnection = false;
		$conn = $connection;
		if (!$conn) {
			$conn = GetDBConnection(DBL_IS_IP_BANNED);
			$ownsConnection = true;
		}
		if ($conn) {
			$sql = "SELECT 1 FROM banned_ips WHERE ip = ? LIMIT 1";
			$stmt = mysqli_stmt_init($conn);
			try {
				if (mysqli_stmt_prepare($stmt, $sql)) {
					mysqli_stmt_bind_param($stmt, "s", $ip);
					mysqli_stmt_execute($stmt);
					$result = mysqli_stmt_get_result($stmt);
					$banned = ($result && mysqli_fetch_row($result) != null);
					mysqli_stmt_close($stmt);
				}
			} catch (\Exception $e) {
				error_log("IsIPBanned: query failed: " . $e->getMessage());
			}
			if ($ownsConnection) mysqli_close($conn);
		}
	}

	$ipBanRequestCache[$ip] = $banned;
	if (IsIPBanCacheAvailable()) @apcu_store(IPBanCacheKey($ip), $banned, 60);
	return $banned;
}

function EnsureBanEvaderDismissalsTable($conn)
{
	$sql = "CREATE TABLE IF NOT EXISTS ban_evader_dismissals (
		usersId INT NOT NULL,
		ip VARCHAR(45) NOT NULL,
		dismissedBy VARCHAR(255) DEFAULT NULL,
		dismissedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
		PRIMARY KEY (usersId, ip)
	) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
	if (!mysqli_query($conn, $sql)) {
		error_log("Failed to create ban_evader_dismissals table: " . mysqli_error($conn));
	}
}

function EnsureSpectateLogTable($conn)
{
	$sql = "CREATE TABLE IF NOT EXISTS spectate_log (
		usersId INT NOT NULL,
		gameName VARCHAR(64) NOT NULL,
		spectatedAt TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
		PRIMARY KEY (usersId, gameName),
		INDEX idx_spectated_at (spectatedAt)
	) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
	if (!mysqli_query($conn, $sql)) {
		error_log("Failed to create spectate_log table: " . mysqli_error($conn));
	}
}

function EnsureSpectatorDismissalsTable($conn)
{
	$sql = "CREATE TABLE IF NOT EXISTS spectator_dismissals (
		usersId INT NOT NULL,
		dismissedBy VARCHAR(255) DEFAULT NULL,
		dismissedAt TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
		PRIMARY KEY (usersId)
	) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
	if (!mysqli_query($conn, $sql)) {
		error_log("Failed to create spectator_dismissals table: " . mysqli_error($conn));
	}
}

function RecordSpectate($usersId, $gameName)
{
	if (!is_numeric($usersId) || (int)$usersId <= 0) return;
	$gameName = (string)$gameName;
	if ($gameName === "" || strlen($gameName) > 64) return;
	$usersId = (int)$usersId;
	if (extension_loaded('apcu') && ini_get('apc.enabled')
		&& !@apcu_add("spectate_logged_" . $usersId . "_" . $gameName, 1, 21600)) return;

	$conn = GetDBConnection(DBL_RECORD_SPECTATE);
	if (!$conn) return;
	try {
		EnsureSpectateLogTable($conn);
		$stmt = $conn->prepare("INSERT IGNORE INTO spectate_log (usersId, gameName) VALUES (?, ?)");
		$stmt->bind_param("is", $usersId, $gameName);
		$stmt->execute();
		$stmt->close();
	} catch (\Throwable $e) {
		error_log("RecordSpectate: " . $e->getMessage());
	}
	mysqli_close($conn);
}

function EnsureIPHistoryTable($conn)
{
	$sql = "CREATE TABLE IF NOT EXISTS ip_history (
		usersId INT NOT NULL,
		ip VARCHAR(45) NOT NULL,
		firstSeen TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
		lastSeen TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
		timesSeen INT NOT NULL DEFAULT 1,
		PRIMARY KEY (usersId, ip),
		INDEX idx_ip (ip)
	) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
	if (!mysqli_query($conn, $sql)) {
		error_log("Failed to create ip_history table: " . mysqli_error($conn));
	}
}

function LogIPHistory($usersId, $ip = null)
{
	if ($ip === null) $ip = GetClientIP();
	if ($ip == "" || $usersId == null || $usersId === "") return;
	// Never record a Cloudflare edge address as a player's IP -- it's shared
	// by unrelated visitors and would poison ban-evasion IP matching.
	if (IsCloudflareIP($ip)) return;

	static $logged = [];
	$key = $usersId . "|" . $ip;
	if (isset($logged[$key])) return;
	$logged[$key] = true;

	$conn = GetDBConnection(DBL_LOG_IP_HISTORY);
	if (!$conn) return;
	EnsureIPHistoryTable($conn);
	$sql = "INSERT INTO ip_history (usersId, ip) VALUES (?, ?)
		ON DUPLICATE KEY UPDATE lastSeen = CURRENT_TIMESTAMP, timesSeen = timesSeen + 1";
	$stmt = mysqli_stmt_init($conn);
	try {
		if (mysqli_stmt_prepare($stmt, $sql)) {
			mysqli_stmt_bind_param($stmt, "is", $usersId, $ip);
			mysqli_stmt_execute($stmt);
			mysqli_stmt_close($stmt);
		}
	} catch (\Exception $e) {
		error_log("LogIPHistory: query failed: " . $e->getMessage());
	}
	mysqli_close($conn);
}

if (!function_exists('GenerateGameGUID')) {
	function GenerateGameGUID()
	{
		$data = random_bytes(16);
		$data[6] = chr(ord($data[6]) & 0x0f | 0x40);
		$data[8] = chr(ord($data[8]) & 0x3f | 0x80);
		return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
	}
}
