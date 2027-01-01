<?php
include_once "Libraries/PlayerSettings.php";
include_once "Libraries/SHMOPLibraries.php";
include_once __DIR__ . "/includes/ModeratorList.inc.php";
include_once __DIR__ . "/Libraries/DeckbuilderAltArts.php";
include_once __DIR__ . "/Libraries/HeroArt.php";
include_once __DIR__ . "/Libraries/ArsenalView.php";
function GetChainCardSubcards($controller, ...$uniqueIDs) {
  if ($controller != 1 && $controller != 2) return NULL;
  $Auras = NULL;
  $Allies = NULL;
  $Character = NULL;
  $Items = NULL;
  foreach ($uniqueIDs as $uniqueID) {
    if ($uniqueID === NULL || $uniqueID === "" || $uniqueID === "-" || $uniqueID == -1) continue;
    $subcards = NULL;
    $Allies ??= new Allies($controller);
    $AllyCard = $Allies->FindCardUID($uniqueID);
    if ($AllyCard->Index() != -1) $subcards = $AllyCard->Subcards();
    else {
      $Character ??= new PlayerCharacter($controller);
      $CharacterCard = $Character->FindCardUID($uniqueID);
      if ($CharacterCard->Index() != -1) $subcards = $CharacterCard->Subcards();
      else {
        $Items ??= new Items($controller);
        $ItemCard = $Items->FindCardUID($uniqueID);
        if ($ItemCard->Index() != -1) $subcards = $ItemCard->SubCards();
      }
    }
    if ($subcards === "-" || $subcards === "") $subcards = NULL;
    $Auras ??= new Auras($controller);
    $boundAuras = $Auras->FindBoundAuras($uniqueID);
    if ($boundAuras !== []) {
      $boundIDs = [];
      foreach ($boundAuras as $boundAura) $boundIDs[] = $boundAura->CardID();
      $boundIDs = implode(",", $boundIDs);
      $subcards = $subcards !== NULL ? "$boundIDs,$subcards" : $boundIDs;
    }
    if ($subcards !== NULL) return $subcards;
  }
  return NULL;
}

function BuildGameStateResponse($gameName, $playerID, $authKey, $sessionData = [], $includeInitialLoad = true, $inactive = false, $cacheSnapshot = null, $includeChatLog = true) {
  global $myHand, $myPitch, $myDeck, $myDiscard, $myBanish, $myArsenal, $myCharacter;
  global $p1CharEquip, $p2CharEquip;
  global $myAuras, $myItems, $mySoul, $myAllies, $myPermanents, $myResources;
  global $theirHand, $theirPitch, $theirDeck, $theirDiscard, $theirBanish, $theirArsenal, $theirCharacter;
  global $theirAuras, $theirItems, $theirSoul, $theirAllies, $theirPermanents, $theirResources;
  global $combatChain, $combatChainState, $layers, $chainLinks, $chainLinkSummary, $landmarks;
  global $turn, $currentPlayer, $mainPlayer, $defPlayer, $firstPlayer, $currentTurn, $actionPoints;
  global $currentTurnEffects, $nextTurnEffects, $dqVars, $lastPlayed, $events;
  global $p1Key, $p2Key, $myHealth, $theirHealth, $winner;
  global $CombatChain, $CCS_AttackTargetUID, $CCS_WeaponIndex, $CCS_RequiredEquipmentBlock, $CCS_RequiredNegCounterEquipmentBlock, $CCS_CachedPreBlockValue;
  global $CCS_DamageDealt, $CCS_HitThisLink;
  global $AIHasInfiniteHP, $practiceDummyWeaponPower, $EffectContext, $CS_NumCardsDrawn, $CS_OriginalHero;
  global $p1IsPatron, $p2IsPatron, $p1MetafyTiers, $p2MetafyTiers, $p1IsAI, $p2IsAI;
  global $gameGUID, $p1uid, $p2uid;
  global $p1MetafyCommunities, $p2MetafyCommunities;
  global $p1DeckAltArts, $p2DeckAltArts;
  global $p1TotalTime, $p2TotalTime, $ChainLinks;
  global $p1id, $p2id, $p1DeckLink, $p2DeckLink;
  global $ChainLinks;

  ResetFavoriteDeckCosmeticOverrideCache();

  // Variables that will be set locally and need to be accessible to BuildPlayerInputPopup
  global $MyCardBack, $TheirCardBack, $otherPlayer, $isReactFE, $isGameOver, $isCasterMode, $isReplay, $isHideHandFromFriends, $viewerIsFriendOfOpponent;

  if (!IsGameNameValid($gameName)) {
    return "Invalid game name.";
  }

  $playerID = filter_var($playerID, FILTER_VALIDATE_INT);
  if (!in_array($playerID, [1, 2, 3], true)) {
    return "Invalid player ID.";
  }

  static $gameFileSeenAt = [];
  $nowTs = microtime(true);
  if (!isset($gameFileSeenAt[$gameName]) || $nowTs - $gameFileSeenAt[$gameName] > 5) {
    if (!file_exists("./Games/" . $gameName . "/GameFile.txt")) {
      unset($gameFileSeenAt[$gameName]);
      return "Game no longer exists on the server.";
    }
    $gameFileSeenAt[$gameName] = $nowTs;
  }

  $buildCacheArr = $cacheSnapshot ?? ReadCacheArray($gameName) ?? [];
  $spectatorsPubliclyAllowed = ($buildCacheArr[8] ?? "") == "1";
  $isReplay = ($buildCacheArr[9] ?? "") === "1";

  // Extract session data with defaults
  $sessionUserName = $sessionData['userName'] ?? null;
  $sessionIsPvtVoidPatron = $sessionData['isPvtVoidPatron'] ?? false;
  $sessionPatreonCampaigns = $sessionData['patreonCampaigns'] ?? [];

  $response = new stdClass();
  $response->playerInventory = [];

  $otherPlayer = OtherPlayer($playerID);
  $viewerSlotPlayerID = $playerID == 1 ? 1 : 2;
  $cacheVal = intval($buildCacheArr[0] ?? 0);

  if (!function_exists("ParseGamestate")) {
    // Historical stat blobs are not part of the live state response.
    $parseGamestateHistoricalStats = false;
    include_once "ParseGamestate.php";
  } else {
    ParseGamestate(false);
  }

  if (empty($p1uid) || empty($p2uid)) {
    $gameFilePath = "./Games/" . $gameName . "/GameFile.txt";
    $gameFileHead = @file_get_contents($gameFilePath, false, null, 0, 8192);
    $gameFileLines = false;
    if ($gameFileHead !== false) {
      $headLines = explode("\n", $gameFileHead, 12);
      if (count($headLines) >= 12 || strlen($gameFileHead) < 8192) $gameFileLines = $headLines;
    }
    if ($gameFileLines === false) $gameFileLines = @file($gameFilePath, FILE_IGNORE_NEW_LINES);
    if ($gameFileLines !== false && count($gameFileLines) >= 11) {
      if (empty($p1uid)) $p1uid = trim($gameFileLines[9]);
      if (empty($p2uid)) $p2uid = trim($gameFileLines[10]);
    }
  }

  // Auth validation
  $targetAuth = $playerID == 1 ? $p1Key : $p2Key;
  if (!$isReplay && $playerID != 3 && $authKey !== $targetAuth) {
    return "Invalid Authkey";
  }

  $turnCount = count($turn);
  if ($turnCount == 0) {
    RevertGamestate();
    GamestateUpdated($gameName);
    return "Game state reverted.";
  }

  $isReactFE = true;
  $isGameOver = function_exists("IsGameOver") ? IsGameOver() : false;
  $isCasterMode = function_exists('IsCasterMode') ? IsCasterMode() : false;

  // Determine friend-based hand visibility using pre-loaded friend list from sessionData
  if ($playerID == 3) {
    $hideP1HandFromFriends = IsHideHandFromFriends(1);
    $hideP2HandFromFriends = IsHideHandFromFriends(2);
    $isHideHandFromFriends = $hideP1HandFromFriends;
  } else {
    $hideP1HandFromFriends = false;
    $hideP2HandFromFriends = false;
    $isHideHandFromFriends = IsHideHandFromFriends($otherPlayer);
  }
  $viewerIsFriendOfOpponent = false;
  $spectatorIsFriendOfP1 = false;
  $spectatorIsFriendOfP2 = false;
  
  $friendList = $sessionData['friendList'] ?? [];
  $friendSet = $sessionData['friendSet'] ?? (!empty($friendList) ? array_flip($friendList) : []);
  if ($playerID == 1 || $playerID == 2) {
    $opponentUID = $playerID == 1 ? $p2uid : $p1uid;
    $viewerIsFriendOfOpponent = isset($friendSet[$opponentUID]);
  } else if ($playerID == 3) {
    $spectatorIsFriendOfP1 = isset($friendSet[$p1uid]);
    $spectatorIsFriendOfP2 = isset($friendSet[$p2uid]);
  }

  // Check spectator permission: allowed if the host opened the game to public
  // spectators, or if the viewer is a friend of either player.
  if ($playerID == 3 && !$spectatorsPubliclyAllowed && !$spectatorIsFriendOfP1 && !$spectatorIsFriendOfP2) {
    return "Spectators not allowed.";
  }

  $response->lastUpdate = $cacheVal;

  // Spectator count and names
  $spectatorData = function_exists('GetActiveSpectators') ? GetActiveSpectators($gameName) : ['count' => 0, 'names' => []];
  $response->spectatorCount = $spectatorData['count'] ?? 0;
  $response->spectatorNames = $spectatorData['names'] ?? [];

  // send initial on-load information if requested
  if ($includeInitialLoad) {
    include "MenuFiles/ParseGamefile.php";
    $initialLoad = new stdClass();
    $initialLoad->gameGUID = $gameGUID;
    $initialLoad->playerName = $playerID == 1 ? $p1DisplayName : $p2DisplayName;
    $initialLoad->opponentName = $playerID == 1 ? $p2DisplayName : $p1DisplayName;
    $playerUid = $playerID == 1 ? $p1uid : $p2uid;
    $opponentUid = $playerID == 1 ? $p2uid : $p1uid;
    $initialLoad->playerIsContributor = IsUserContributor($playerUid);
    $initialLoad->playerIsPatron = ($playerID == 1 ? $p1IsPatron : $p2IsPatron) ?: "";

    // Use cached Metafy tiers from game file (populated at JoinGame time)
    $initialLoad->playerMetafyTiers = ($playerID == 1 ? $p1MetafyTiers : $p2MetafyTiers) ?: [];

    $initialLoad->opponentIsContributor = IsUserContributor($opponentUid);
    $initialLoad->opponentIsPatron = ($playerID == 1 ? $p2IsPatron : $p1IsPatron) ?: "";
    $initialLoad->opponentMetafyTiers = ($playerID == 1 ? $p2MetafyTiers : $p1MetafyTiers) ?: [];

    $initialLoad->playerIsPvtVoidPatron = $playerUid == "PvtVoid" || ($playerID != 3 && $sessionIsPvtVoidPatron);
    $initialLoad->opponentIsPvtVoidPatron = $opponentUid == "PvtVoid";
    $initialLoad->isOpponentAI = $playerID == 1 ? ($p2IsAI == "1") : ($p1IsAI == "1");
    $initialLoad->gameFormat = $format;

    if ($playerID == 1 || $playerID == 2) {
      $initialLoad->deckLink = $playerID == 1 ? ($p1DeckLink ?? '') : ($p2DeckLink ?? '');
      $deckCosmetics = GetFavoriteDeckCosmeticOverride($playerID);
      $initialLoad->canCustomizeDeck = $deckCosmetics !== null;
      if ($deckCosmetics !== null) {
        $initialLoad->deckCardBackId = $deckCosmetics['cardBack'];
        $initialLoad->deckPlaymatId = $deckCosmetics['playmat'];
      }
    }

    $initialLoad->altArts = [];
    $initialLoad->opponentAltArts = [];

    $altArtsPlayerID    = $viewerSlotPlayerID;
    $altArtsOpponentID  = $otherPlayer;
    $altArtsPlayerName  = $altArtsPlayerID == 1 ? $p1uid : $p2uid;
    $altArtsOpponentName = $altArtsOpponentID == 1 ? $p1uid : $p2uid;

    foreach (["playerOriginalHero" => $altArtsPlayerID, "opponentOriginalHero" => $altArtsOpponentID] as $originalHeroField => $originalHeroPlayerID) {
      $originalHero = GetClassState($originalHeroPlayerID, $CS_OriginalHero);
      $initialLoad->$originalHeroField = $originalHero !== "" && $originalHero !== "-"
        ? $originalHero
        : (GetPlayerCharacter($originalHeroPlayerID)[0] ?? "");
    }

    $viewerOwnsPlayerSlot = $playerID != 3;
    $altArtsSessionName = $viewerOwnsPlayerSlot ? ($sessionUserName ?? '') : '';

    $altArtsDisabled = $playerID != 3 && AltArtsDisabled($playerID);

    if(!$altArtsDisabled)
    {
      $patreonCampaigns = PatreonCampaign::cases();
      $metafyCommunityMap = [];
      foreach (MetafyCommunity::cases() as $case) {
        $metafyCommunityMap[$case->value] = $case;
      }
      $optInOnlyAltArts = function_exists('GetOptInOnlyAltArts') ? GetOptInOnlyAltArts() : [];

      $myUserId = $altArtsPlayerID == 1 ? ($p1id ?? '') : ($p2id ?? '');
      $myDeckLink = $altArtsPlayerID == 1 ? ($p1DeckLink ?? '') : ($p2DeckLink ?? '');
      $oppUserId = $altArtsOpponentID == 1 ? ($p1id ?? '') : ($p2id ?? '');
      $oppDeckLink = $altArtsOpponentID == 1 ? ($p1DeckLink ?? '') : ($p2DeckLink ?? '');
      $myDeckOverride = GetDeckAltArtOverride($myUserId, $myDeckLink);
      $oppDeckOverride = GetDeckAltArtOverride($oppUserId, $oppDeckLink);

      $myHeroArtCards = [];
      $oppHeroArtCards = [];
      if ($myDeckOverride !== null && $myDeckOverride['customized']) {
        $myDeckMap = (($altArtsPlayerID == 1 ? $p1IsPatron : $p2IsPatron) ?: "") !== "1" ? WithoutHeroArtTokens($myDeckOverride['map']) : $myDeckOverride['map'];
        $myHeroArtCards = array_filter($myDeckMap, 'IsHeroArtPrefixed');
        foreach ($myDeckMap as $cardId => $altPath) {
          $initialLoad->altArts[] = ['name' => 'My Deck', 'cardId' => $cardId, 'altPath' => $altPath];
        }
      }
      else {
        foreach($patreonCampaigns as $campaign) {
          $sessionID = $campaign->SessionID();
          $isPatronOfCampaign = $viewerOwnsPlayerSlot && ($sessionPatreonCampaigns[$sessionID] ?? false);

          if ($sessionID == "isPvtVoidPatron") {
            $isPatronOfCampaign = $altArtsPlayerName == "PvtVoid"
              || ($viewerOwnsPlayerSlot && ($sessionUserName == "PvtVoid" || ($sessionPatreonCampaigns[$sessionID] ?? false)));
          }

          if($isPatronOfCampaign || ($altArtsSessionName !== '' && $altArtsSessionName !== $altArtsPlayerName && $campaign->IsTeamMember($altArtsSessionName)) || $campaign->IsTeamMember($altArtsPlayerName)) {
            $altArtsHero = $altArtsPlayerID == 1 ? ($p1CharEquip[0] ?? "") : ($p2CharEquip[0] ?? "");
            $altArts = $campaign->AltArtsList($altArtsHero);
            $altArtsCount = count($altArts);
            if($altArtsCount == 0) continue;
            $campaignName = $campaign->CampaignName();
            $isMultiArt = $altArtsCount > 1;
            for($i = 0; $i < $altArtsCount; ++$i) {
              $arr = explode("=", $altArts[$i]);
              $altPath = $arr[1];
              if (isset($optInOnlyAltArts[$altPath])) continue;
              $initialLoad->altArts[] = [
                'name' => $isMultiArt ? $campaignName . " " . ($i + 1) : $campaignName,
                'cardId' => $arr[0],
                'altPath' => $altPath,
              ];
            }
          }
        }

        // Add Metafy community alt arts from cached game file data
        $playerCommunities = $altArtsPlayerID == 1 ? ($p1MetafyCommunities ?? []) : ($p2MetafyCommunities ?? []);
        if (is_array($playerCommunities)) {
          foreach ($playerCommunities as $community) {
            $communityId = $community['id'] ?? null;
            $metafyCommunity = $communityId ? ($metafyCommunityMap[$communityId] ?? null) : null;
            if ($metafyCommunity === null) continue;
            $metafyAltArts = $metafyCommunity->AltArts();
            $metafyAltArtsCount = count($metafyAltArts);
            if ($metafyAltArtsCount === 0) continue;
            $communityName = $metafyCommunity->CommunityName();
            $isMultiArt = $metafyAltArtsCount > 1;
            for($i = 0; $i < $metafyAltArtsCount; ++$i) {
              $arr = explode("=", $metafyAltArts[$i]);
              if (count($arr) !== 2) continue;
              $altPath = trim($arr[1]);
              if (isset($optInOnlyAltArts[$altPath])) continue;
              $initialLoad->altArts[] = [
                'name' => $isMultiArt ? $communityName . " " . ($i + 1) : $communityName,
                'cardId' => trim($arr[0]),
                'altPath' => $altPath,
              ];
            }
          }
        }
      }

      // Get opponent's alt arts
      if ($oppDeckOverride !== null && $oppDeckOverride['customized']) {
        $oppDeckMap = (($altArtsOpponentID == 1 ? $p1IsPatron : $p2IsPatron) ?: "") !== "1" ? WithoutHeroArtTokens($oppDeckOverride['map']) : $oppDeckOverride['map'];
        $oppHeroArtCards = array_filter($oppDeckMap, 'IsHeroArtPrefixed');
        foreach ($oppDeckMap as $cardId => $altPath) {
          $initialLoad->opponentAltArts[] = ['name' => 'My Deck', 'cardId' => $cardId, 'altPath' => $altPath];
        }
      }
      else {
        foreach($patreonCampaigns as $campaign) {
          $isOpponentSupporterOfCampaign = $campaign->IsTeamMember($altArtsOpponentName);

          if ($campaign->SessionID() == "isPvtVoidPatron") {
            $isOpponentSupporterOfCampaign = $altArtsOpponentName == "PvtVoid" || $campaign->IsTeamMember($altArtsOpponentName);
          }

          if($isOpponentSupporterOfCampaign) {
            $opponentAltArtsHero = $altArtsOpponentID == 1 ? ($p1CharEquip[0] ?? "") : ($p2CharEquip[0] ?? "");
            $opponentAltArts = $campaign->AltArtsList($opponentAltArtsHero);
            $opponentAltArtsCount = count($opponentAltArts);
            if($opponentAltArtsCount == 0) continue;
            $campaignName = $campaign->CampaignName();
            $isMultiArt = $opponentAltArtsCount > 1;
            for($i = 0; $i < $opponentAltArtsCount; ++$i) {
              $arr = explode("=", $opponentAltArts[$i]);
              $altPath = $arr[1];
              if (isset($optInOnlyAltArts[$altPath])) continue;
              $initialLoad->opponentAltArts[] = [
                'name' => $isMultiArt ? $campaignName . " " . ($i + 1) : $campaignName,
                'cardId' => $arr[0],
                'altPath' => $altPath,
              ];
            }
          }
        }

        // Add opponent's Metafy community alt arts from cached game file data
        $opponentCommunities = $altArtsOpponentID == 1 ? ($p1MetafyCommunities ?? []) : ($p2MetafyCommunities ?? []);
        if (is_array($opponentCommunities)) {
          foreach ($opponentCommunities as $community) {
            $communityId = $community['id'] ?? null;
            $metafyCommunity = $communityId ? ($metafyCommunityMap[$communityId] ?? null) : null;
            if ($metafyCommunity === null) continue;
            $opponentMetafyAltArts = $metafyCommunity->AltArts();
            $opponentMetafyAltArtsCount = count($opponentMetafyAltArts);
            if ($opponentMetafyAltArtsCount === 0) continue;
            $communityName = $metafyCommunity->CommunityName();
            $isMultiArt = $opponentMetafyAltArtsCount > 1;
            for($i = 0; $i < $opponentMetafyAltArtsCount; ++$i) {
              $arr = explode("=", $opponentMetafyAltArts[$i]);
              if (count($arr) !== 2) continue;
              $altPath = trim($arr[1]);
              if (isset($optInOnlyAltArts[$altPath])) continue;
              $initialLoad->opponentAltArts[] = [
                'name' => $isMultiArt ? $communityName . " " . ($i + 1) : $communityName,
                'cardId' => trim($arr[0]),
                'altPath' => $altPath,
              ];
            }
          }
        }
      }

      // FaBrary printing pins go last so they win over the arts above, card by card
      $myDeckAltArts = $altArtsPlayerID == 1 ? ($p1DeckAltArts ?? []) : ($p2DeckAltArts ?? []);
      $oppDeckAltArts = $altArtsOpponentID == 1 ? ($p1DeckAltArts ?? []) : ($p2DeckAltArts ?? []);
      array_push($initialLoad->altArts, ...DeckbuilderAltArtEntries(array_diff_key((array)$myDeckAltArts, $myHeroArtCards)));
      array_push($initialLoad->opponentAltArts, ...DeckbuilderAltArtEntries(array_diff_key((array)$oppDeckAltArts, $oppHeroArtCards)));
    }

    $response->initialLoad = $initialLoad;
  }

  $blankZone = 'blankZone';

  //Choose Cardback
  $MyCardBack = GetCardBack($viewerSlotPlayerID);
  $TheirCardBack = GetCardBack($otherPlayer);
  $defCardBack = $defPlayer == $viewerSlotPlayerID ? $MyCardBack : $TheirCardBack;
  $borderColor = 0;

  $isColorblindMode = $playerID == 3
    ? !empty($sessionData['viewerColorblindMode'])
    : IsColorblindMode($playerID);
  $response->MyPlaymat = $isColorblindMode ? 0 : GetPlaymat($viewerSlotPlayerID);
  if(isset($initialLoad) && $initialLoad->isOpponentAI) $response->TheirPlaymat = $isColorblindMode ? 0 : 2;
  else $response->TheirPlaymat = $isColorblindMode ? 0 : GetPlaymat($otherPlayer);
  if ($playerID != 3 && $response->MyPlaymat == 0) $response->TheirPlaymat = 0;

  //Display active chain link
  $activeChainLink = new stdClass();
  $combatChainReactions = [];
  $combatChainCount = count($combatChain);
  $combatChainPieceCount = CombatChainPieces();
  $turnPhase = $turn[0];
  $isGoldPaymentChoice = $turnPhase == "PAYGOLDORPITCH" || $turnPhase == "CHOOSEGOLDTOPAY";
  $goldOrPitchChoices = [];
  if ($isGoldPaymentChoice) {
    foreach (explode(",", $turn[2] ?? "") as $goldOrPitchChoice) {
      if ($goldOrPitchChoice) $goldOrPitchChoices[$goldOrPitchChoice] = true;
    }
  }
  $canUnblock = $turnPhase == "B" && $currentPlayer == $playerID && $playerID == $defPlayer && count($layers) == 0;
  for ($i = 0; $i < $combatChainCount; $i += $combatChainPieceCount) {
    $action = $currentPlayer == $playerID && $turnPhase != "P" &&
      $currentPlayer == $combatChain[$i + 1] &&
      AbilityPlayableFromCombatChain($combatChain[$i]) &&
      IsPlayable($combatChain[$i], $turnPhase, "PLAY", $i) ? 21 : 0;
    if ($action == 0 && $i > 0 && $canUnblock && $combatChain[$i + 1] == $playerID && CanUnblockFrom($combatChain[$i + 2])) $action = 10021;

    $borderColor = $action == 10021 ? 8 : ($action != 0 ? 6 : ($combatChain[$i + 1] == $playerID ? 1 : 2));
    if($playerID == 3) $borderColor = $combatChain[$i + 1] == $otherPlayer ? 2 : 1;

    $countersMap = null;
    if ($i == 0 && HasAimCounter()) {
      $countersMap = new stdClass();
      $countersMap->aim = 1;
    }

    if ($i == 0) {
      $label = "";
      $targetedName = GamestateUnsanitize(GetAttackNamedCard());
      if ($targetedName != "-") $label = $targetedName;
      $activeChainLink->attackingCard = JSONRenderedCard(
        cardNumber: $combatChain[$i],
        controller: $combatChain[$i + 1],
        action: $action,
        actionDataOverride: '0',
        borderColor: $borderColor,
        countersMap: $countersMap,
        subcard: GetChainCardSubcards($combatChain[$i + 1], $combatChain[$i + 8] ?? NULL, $combatChain[$i + 7] ?? NULL),
        label: $label
      );
      continue;
    }
    $cardID = $turnPhase == "B" && ($playerID == $mainPlayer || $playerID == 3) ? $defCardBack : $combatChain[$i];
    $combatChainReactions[] = JSONRenderedCard(
      cardNumber: $cardID,
      controller: $combatChain[$i + 1] ?? NULL,
      action: $action,
      actionDataOverride: strval($i),
      borderColor: $borderColor,
      countersMap: $countersMap,
    );
  }

  $totalPower = 0;
  $totalDefense = 0;
  if ($combatChainCount > 0) {
    $chainPowerModifiers = [];
    EvaluateCombatChain($totalPower, $totalDefense, $chainPowerModifiers);
  }
  $blockVal = $turnPhase == "B" && ($playerID == $mainPlayer || $playerID == 3) ? 0 : $totalDefense;
  $cachedPreBlockValue = GetCombatChainState($CCS_CachedPreBlockValue);
  $powVal = $turnPhase == "B" && ($playerID == $mainPlayer || $playerID == 3) && is_numeric($cachedPreBlockValue) && $cachedPreBlockValue > 0 ? intval($cachedPreBlockValue) : $totalPower;
  $activeChainLink->totalPower = $powVal;

  $activeChainLink->totalDefense = $blockVal;
  $activeChainLink->reactions = $combatChainReactions;
  $attackTargetNames = GetAttackTargetNames($mainPlayer);
  $activeChainLink->attackTarget = $attackTargetNames;
  $pendingDamage = max(0, $totalPower - $totalDefense);
  $damagePreventable = $combatChainCount > 0 && CanDamageBePrevented($defPlayer, $pendingDamage, "COMBAT", $combatChain[0]);
  $activeChainLink->unpreventable = $combatChainCount > 0 && !$damagePreventable;
  $activeChainLink->damagePrevention = $damagePreventable ? GetDamagePrevention($defPlayer, $totalPower) : 0;
  $activeChainLink->goAgain = CachedAttackHasGoAgain();
    // || ($combatChainCount > 0 // This looks like it was trying to catch an edge case, but I don't know what edge case that would be
    //   && !CurrentEffectPreventsGoAgain($combatChain[0], $combatChain[2] ?? "CC")
    //   && CurrentEffectGrantsGoAgain());
  $activeChainLink->dominate = CachedDominateActive();
  $activeChainLink->overpower = CachedOverpowerActive();
  $activeChainLink->veil = CachedVeilActive();
  $activeChainLink->confidence = SearchCurrentTurnEffects("confidence", $mainPlayer) && IsCombatEffectActive("confidence");
  $activeChainLink->activeOnHits = ActiveOnHits();
  $requiredEquipmentBlock = GetCombatChainState($CCS_RequiredEquipmentBlock);
  $requiredNegCounterEquipmentBlock = GetCombatChainState($CCS_RequiredNegCounterEquipmentBlock);
  if ($requiredEquipmentBlock > NumEquipBlock("EQUIP")) $activeChainLink->numRequiredEquipBlock = $requiredEquipmentBlock;
  elseif ($requiredNegCounterEquipmentBlock > NumNegCounterEquipBlock()) $activeChainLink->numRequiredEquipBlock = $requiredNegCounterEquipmentBlock;
  $activeChainLink->wager = CachedWagerActive();
  $activeChainLink->phantasm = CachedPhantasmActive();
  $activeChainLink->fusion = CachedFusionActive();
  $hasCurrentLink = $CombatChain->HasCurrentLink();
  $staticBuffsArr = [];
  if ($hasCurrentLink) {
    $rawBuffs = $CombatChain->AttackCard()->StaticBuffs();
    if ($rawBuffs !== "-") $staticBuffsArr = explode(",", $rawBuffs);
  }
  if ($hasCurrentLink) $activeChainLink->tower = IsTowerActive();
  if ($hasCurrentLink) $activeChainLink->piercing = IsPiercingActive($combatChain[0]);
  if ($hasCurrentLink) $activeChainLink->combo = ComboActive();
  if ($hasCurrentLink) $activeChainLink->highTide = IsHighTideActive();

  $activeChainLink->fused = false;

  $response->activeChainLink = $activeChainLink;

  $layersCount = count($layers);
  $chainLinksCount = count($chainLinks);

  // Tracker State — deprecated, no longer used
  // $tracker = new stdClass();
  // $tracker->color = $playerID == $currentPlayer ? "blue" : "red";
  // if ($turnPhase == "B" || $layersCount > 0 && $layers[0] == "DEFENDSTEP") $tracker->position = "Defense";
  // else if ($turnPhase == "A" || $turnPhase == "D") $tracker->position = "Reactions";
  // else if ($turnPhase == "PDECK" || $turnPhase == "ARS" || $layersCount > 0 && ($layers[0] == "ENDTURN" || $layers[0] == "FINALIZECHAINLINK")) $tracker->position = "EndTurn";
  // else $tracker->position = ($chainLinksCount > 0 || $layersCount > 0 && $layers[0] == "ATTACKSTEP") ? "Combat" : "Main";
  // $response->tracker = $tracker;

  //Display Layer
  $layerObject = new stdClass;
  $layerContents = [];
  $layerPieces = LayerPieces();
  static $specialLayersSet = ["LAYER" => true, "TRIGGER" => true, "MELD" => true, "PRETRIGGER" => true, "ABILITY" => true, "ATTACK" => true];
  $reorderableLayers = [];
  for ($i = $layersCount - $layerPieces; $i >= 0; $i -= $layerPieces) {
    $layerName = isset($specialLayersSet[$layers[$i]]) ? $layers[$i+2] : $layers[$i];
    $label = NULL;
    if ($layerName == "USURPED") {
      $layerName = $layers[$i + 4] . "-USURPED";
      $label = "Usurped";
    }
    $isPlayedCardLayer = !isset($specialLayersSet[$layers[$i]]);
    $layerGoAgain = NULL;
    if ($isPlayedCardLayer && $layers[$i + 1] == $mainPlayer) {
      $layerFrom = explode("|", $layers[$i + 2])[0];
      if (LayerCardHasGoAgain($layers[$i], $layerFrom)) $layerGoAgain = true;
    }
    $layerUID = isset($layers[$i + 5]) && $layers[$i + 5] != "-" && $layers[$i + 5] != "-1" ? $layers[$i + 5] : NULL;
    $layerContents[] = JSONRenderedCard(cardNumber: $layerName, controller: $layers[$i + 1], label:$label, goAgain:$layerGoAgain, uniqueID:$layerUID);

    $layer = new stdClass();
    $borderColor = null;
    if (str_contains($layers[$i+2], "sigil") && $layers[$i+4] == "DESTROY") $borderColor = 9;
    $layer->card = JSONRenderedCard(cardNumber: $layerName, controller: $layers[$i + 1], lightningPlayed:"SKIP", borderColor:$borderColor, label:$label, goAgain:$layerGoAgain, uniqueID:$layerUID);
    $layer->layerID = $i;
    $layer->isReorderable = false;
    $reorderableLayers[] = $layer;
  }
  // an attack on the stack keeps its targets on its layer until it resolves
  // $layerAttackTargetNames = GetLayerAttackTargetNames($mainPlayer);
  // $layerObject->target = $layerAttackTargetNames != "" ? $layerAttackTargetNames : $attackTargetNames;
  $layerObject->layerContents = $layerContents;
  $layerObject->reorderableLayers = $reorderableLayers;
  $response->layerDisplay = $layerObject;

  //Their Hand
  $theirHandContents = [];
  $theirBanishCount = count($theirBanish);
  $myBanishCount = count($myBanish);
  $theirDiscardCount = count($theirDiscard);
  $banishPieces = BanishPieces();
  $discardPieces = DiscardPieces();

  for ($i=0; $i < $theirBanishCount; $i += $banishPieces) {
    if (PlayableFromBanish($theirBanish[$i], $theirBanish[$i+1], player:$otherPlayer, index:$i) && $theirBanish[$i+1] != "TRAPDOOR") {
      $theirHandContents[] = JSONRenderedCard($theirBanish[$i], borderColor:7);
    }
  }

  for ($i=0; $i < $myBanishCount; $i += $banishPieces) {
    if(PlayableFromOtherPlayerBanish($myBanish[$i], $myBanish[$i+1], $otherPlayer, $i)) {
      $theirHandContents[] = JSONRenderedCard($myBanish[$i], borderColor:7);
    }
  }

  for ($i=0; $i < $theirDiscardCount; $i += $discardPieces) {
    if (isset($theirDiscard[$i+2]) && PlayableFromGraveyard($theirDiscard[$i], $theirDiscard[$i+2], $otherPlayer, $i)) {
      $theirHandContents[] = JSONRenderedCard($theirDiscard[$i], borderColor:7);
    }
  }

  $theirHandCount = count($theirHand);
  $theirHandOpen = IsOpenHands($otherPlayer);
  $showTheirHand = $isGameOver || $isReplay || $theirHandOpen || ($playerID == 3 && $spectatorIsFriendOfP1 && !$hideP1HandFromFriends);
  
  for ($i = 0; $i < $theirHandCount; ++$i) {
    $theirHandContents[] = JSONRenderedCard($showTheirHand ? $theirHand[$i] : $TheirCardBack);
  }

  $response->opponentHand = $theirHandContents;

  //Their Life
  $response->opponentHealth = $theirHealth;
  //Their Soul Count
  $theirSoulCount = count($theirSoul);
  $response->opponentSoulCount = $theirSoulCount;

  $opponentSoulArr = [];
  $soulPieces = SoulPieces();
  for ($i = 0; $i < $theirSoulCount; $i += $soulPieces) {
    $opponentSoulArr[] = JSONRenderedCard($theirSoul[$i]);
  }
  $response->opponentSoul = $opponentSoulArr;

  //Display their discard, pitch, deck, and banish
  $opponentDiscardArray = [];
  $theirGYSubtypes = IsNecromancerHero($theirCharacter[0] ?? "", $otherPlayer);
  $theirGYPileHero = GraveyardPileHero($theirCharacter[0] ?? "", $otherPlayer);
  for ($i = 0; $i < $theirDiscardCount; $i += $discardPieces) {
    if (isset($theirDiscard[$i + 2])) {
      $mod = $theirDiscard[$i + 2];
      $isFaceDown = isFaceDownMod($mod);
      $cardID = $isFaceDown && !$isReplay ? $TheirCardBack : $theirDiscard[$i];
      $sType = ($theirGYSubtypes && !$isFaceDown) ? CardSubType($cardID) : "";
      $discardCard = JSONRenderedCard($cardID, overlay: $isFaceDown && $isReplay ? 1 : NULL, sType: $sType !== "" ? $sType : NULL);
      $pile = $isFaceDown ? "DOWN" : GraveyardPile($cardID, $otherPlayer, $theirGYPileHero);
      if ($pile !== "") $discardCard->pile = $pile;
      $opponentDiscardArray[] = $discardCard;
    }
  }
  $response->opponentDiscard = $opponentDiscardArray;

  $response->opponentPitchCount = $theirResources[0];
  $response->opponentChiCount = $theirResources[2] ?? 0; // chi {c} portion of opponentPitchCount
  $opponentPitchArr = [];
  $pitchPieces = PitchPieces();
  $showOppPitch = $turnPhase != "PDECK";
  $theirPitchCount = count($theirPitch);
  for ($i = $theirPitchCount - $pitchPieces; $i >= 0; $i -= $pitchPieces) {
    $pitchCard = JSONRenderedCard($showOppPitch ? $theirPitch[$i] : $TheirCardBack);
    if ($showOppPitch) $pitchCard->pitchValue = PitchValue($theirPitch[$i]);
    if ($showOppPitch) $pitchCard->pitchUID = $theirPitch[$i + 1] ?? null; // names the card, so not while it's face down
    $opponentPitchArr[] = $pitchCard;
  }
  $response->opponentPitch = $opponentPitchArr;

  //KanKan: both players see the shared deck. unset() drops only the global binding, so these become local copies.
  if (IsSharedDeckGame()) {
    unset($myDeck, $theirDeck);
    $myDeck = $theirDeck = GetDeck(1);
  }
  $theirDeckCount = count($theirDeck);
  $response->opponentDeckCount = $theirDeckCount;
  $response->opponentDeckCard = JSONRenderedCard($theirDeckCount > 0 ? $TheirCardBack : $blankZone);
  $opponentDeckArr = [];
  $deckPieces = DeckPieces();
  if ($isGameOver || $isReplay) {
    for($i=0; $i<$theirDeckCount; $i+=$deckPieces) {
      $opponentDeckArr[] = JSONRenderedCard($theirDeck[$i]);
    }
  }
  $theirBlessingsCount = SearchCount(SearchDiscardForCard($otherPlayer, "count_your_blessings_red", "count_your_blessings_yellow", "count_your_blessings_blue"));
  if ($theirBlessingsCount > 0) {
    $response->opponentBlessingsCount = $theirBlessingsCount;
  }
  $response->opponentDeck = $opponentDeckArr;

  $response->opponentCardBack = JSONRenderedCard($TheirCardBack);

  //Their Banish
  $opponentBanishArr = [];
  for ($i = 0; $i < $theirBanishCount; $i += $banishPieces) {
    $overlay = 0;
    $border = 0;
    $cardID = $theirBanish[$i];
    $mod = strstr($theirBanish[$i + 1], '-', true) ?: $theirBanish[$i + 1];
    $action = $currentPlayer == $playerID && IsPlayable($theirBanish[$i], $turnPhase, "THEIRBANISH", $i) ? 15 : 0;
    $label = FaceDownBanishLabel($mod);
    if (isFaceDownMod($mod) && !$isGameOver && !$isReplay) {
      $cardID = $TheirCardBack;
    }
    else if ($mod == "INT") {
        $overlay = 1;
    }
    else if ($isReplay && isFaceDownMod($mod)) $overlay = 1;
    else $border = CardBorderColor($theirBanish[$i], "BANISH", $action > 0, $otherPlayer, $mod);

    $banishCard = JSONRenderedCard($cardID, $action, $overlay, borderColor: $border, actionDataOverride: strval($i), label: $label);
    $pile = BanishPile($theirBanish[$i], $mod, $otherPlayer);
    if ($pile !== "") $banishCard->pile = $pile;
    $opponentBanishArr[] = $banishCard;
  }
  $response->opponentBanish = $opponentBanishArr;

  $theirCountBloodDebt = SearchCount(SearchBanish($otherPlayer, "", "", -1, -1, "", "", true));
  if ($theirCountBloodDebt > 0) {
    $response->opponentBloodDebtCount = $theirCountBloodDebt;
    $response->isOpponentBloodDebtImmune = IsImmuneToBloodDebt($otherPlayer);
  }
  if (GeneratedHasEssenceOfEarth($theirCharacter[0])) {
    $response->opponentEarthCount = SearchCount(SearchBanish($otherPlayer, talent:"EARTH"));
  }

  //Now display their character and equipment
  $numWeapons = 0;
  $characterContents = [];
  $theirCharacterCount = count($theirCharacter);
  $characterPieces = CharacterPieces();
  $hideOpponentEquipment = $theirCharacterCount > $characterPieces && SearchCurrentTurnEffects("HIDEOPEQUIP", $playerID);
  for ($i = 0; $i < $theirCharacterCount; $i += $characterPieces) {
    $label = "";
    $border = 0;
    $theirChar = $theirCharacter[$i] ?? "-";
    if (($theirCharacter[$i + 1] ?? 0) == 4) $theirChar = "DUMMYDISHONORED";
    $powerCounters = 0;
    $counters = 0;
    $type = CardType($theirChar);
    if (TypeContains($theirChar, "D")) $type = "C";
    $sTypeArr = explode(",", CardSubType($theirChar, $theirCharacter[$i + 11] ?? "-"));
    $sType = $sTypeArr[0];
    static $equipSlots = ["Head" => true, "Chest" => true, "Arms" => true, "Legs" => true];
    foreach ($sTypeArr as $st) {
      if (isset($equipSlots[$st])) { $sType = $st; break; }
    }
    $border = CardBorderColor($theirChar, "THEIRCHAR", true, $otherPlayer);
    if (TypeContains($theirCharacter[$i] ?? "-", "W", $playerID)) {
      ++$numWeapons;
      if ($numWeapons > 1) {
        $type = "E";
        $sType = "Off-Hand";
      }
      $label = WeaponHasGoAgainLabel($i, $otherPlayer) ? "Go Again" : "";
      $weaponPowerModifiers = [];
      $powerCounters = $theirCharacter[$i + 3] ?? 0;
      if(MainCharacterPowerModifiers($weaponPowerModifiers, $i, true, $otherPlayer) > 0 ||
        CurrentTurnEffectHasUniqueID($theirCharacter[$i + 11] ?? "-")) $border = 5;
    }
    if($i == 0 && $otherPlayer == $mainPlayer) {
      $heroCard = $theirCharacter[$i] ?? "-";
      if (($heroCard == "kassai_of_the_golden_sand" || $heroCard == "kassai") && GetClassState($otherPlayer, $CS_NumCardsDrawn) >= 1) {
        $border = 5;
      }
    }
    if (HasConditionHighlight($theirCharacter, $i, $otherPlayer)) $border = 5;
    $numCounters = intval($theirCharacter[$i + 2] ?? 0);
    if ($numCounters > 0) $counters = $numCounters;
    $counters = ($theirCharacter[$i + 1] ?? 0) != 0 ? $counters : 0;
    if ($theirCharacter[$i] == "teklovossen_the_mechropotent") {
      // overwrite the counters on teklo to just track the number of cards in his soul
      $Hero = new CharacterCard($i, $otherPlayer);
      $counters = substr_count($Hero->Subcards(), ",") + 1;
    }
    // hide opponent's equipment while deciding on adaptive stuff
    $facing = ($i != 0 && $hideOpponentEquipment) ? "DOWN" : ($theirCharacter[$i + 12] ?? "-");
    if($isGameOver && isset($theirCharacter[$i + 12])) {
      $theirCharacter[$i + 12] = "UP";
    }
    if (($theirCharacter[$i + 12] ?? "-") == "UP" || $playerID == 3 && $isCasterMode || $isGameOver || $isReplay) {
      if(($theirCharacter[$i + 1] ?? 0) > 0) {
      [$blockValue, $powerValue] = $i > 0 && $facing != "DOWN" ? CharacterPrintedValues($theirChar, $otherPlayer) : [NULL, NULL];
      $characterContents[] = JSONRenderedCard(
        $theirChar,
        borderColor: $border,
        overlay: ($theirCharacter[$i + 1] ?? 0) != 2 && $theirChar != "DUMMYDISHONORED" ? 1 : 0,
        counters: $counters,
        defCounters: $theirCharacter[$i + 4] ?? 0,
        powerCounters: $powerCounters,
        controller: $otherPlayer,
        type: $type,
        sType: $sType,
        isFrozen: IsFrozenMZ($theirCharacter, "CHAR", $i, $otherPlayer),
        onChain: $turnPhase == "B" && ($playerID == $mainPlayer || $playerID == 3) && SearchCombatChainForIndex($theirCharacter[$i] ?? "-", $otherPlayer) != -1 ? 0 : ($theirCharacter[$i + 6] ?? 0) == 1,
        isBroken: ($theirCharacter[$i + 1] ?? 0) == 0,
        label: $label,
        facing: $facing,
        numUses: $theirCharacter[$i + 5] ?? 0,
        subcard: isSubcardEmpty($theirCharacter, $i) ? NULL : ($theirCharacter[$i + 10] ?? "-"),
        marked: ($theirCharacter[$i + 13] ?? 0) == 1,
        tapped: ($theirCharacter[$i + 14] ?? 0) == 1,
        slot: $theirCharacter[$i + 15] ?? "-",
        uniqueID: $theirCharacter[$i + 11] ?? NULL,
        blockValue: $blockValue,
        powerValue: $powerValue
        );
      }
    } else {
      $characterContents[] = JSONRenderedCard(
          $TheirCardBack,
          overlay: ($theirCharacter[$i + 1] ?? 0) != 2 ? 1 : 0,
          counters: $counters,
          defCounters: $theirCharacter[$i + 4] ?? 0,
          powerCounters: $powerCounters,
          controller: $otherPlayer,
          type: $type,
          sType: $sType,
          label: $label,
          facing: $theirCharacter[$i + 12] ?? "-",
          subcard: isSubcardEmpty($theirCharacter, $i) ? NULL : ($theirCharacter[$i + 10] ?? "-"),
          marked: ($theirCharacter[$i + 13] ?? 0) == 1,
          tapped: ($theirCharacter[$i + 14] ?? 0) == 1,
          slot: $theirCharacter[$i + 15] ?? "-"
          );
    }
  }

  $response->opponentEquipment = $characterContents;

  //My Hand
  $restriction = "";
  $actionType = $turnPhase == "ARS" ? 4 : 27;
  $resourceRestrictedCard = "";
  if(isset($turn[3])) $resourceRestrictedCard = $turn[3];
  if (strpos($turnPhase, "CHOOSEHAND") !== false && !in_array($turnPhase, ["MULTICHOOSEHAND", "MAYMULTICHOOSEHAND"], true)) $actionType = 16;
  if ($isGoldPaymentChoice) $actionType = 16;
  $myHandContents = [];
  $myHandCount = count($myHand);
  $handPieces = HandPieces();
  $handChoiceIndices = "," . $turn[2] . ",";
  $myHandIDs = HandInstanceIDsFor($playerID);
  $spectatorCanSeeP2Hand = $playerID == 3 && ($isCasterMode || $isGameOver || ($spectatorIsFriendOfP2 && !$hideP2HandFromFriends) || $isReplay || IsOpenHands(2));
  for ($i = 0; $i < $myHandCount; $i += $handPieces) {
    $label = "";
    if ($playerID == 3) {
      if($spectatorCanSeeP2Hand) $myHandContents[] = JSONRenderedCard(cardNumber: $myHand[$i], controller: 2);
      else $myHandContents[] = JSONRenderedCard(cardNumber: $MyCardBack, controller: 2);
    } else {
      $goldOrPitchChoice = isset($goldOrPitchChoices["MYHAND-$i"]);
      if ($isGoldPaymentChoice) $playable = $playerID == $currentPlayer && $goldOrPitchChoice;
      else $playable = ($playerID == $currentPlayer) ? $turnPhase == "ARS" || IsPlayable($myHand[$i], $turnPhase, "HAND", -1, $restriction, pitchRestriction:$resourceRestrictedCard) || $actionType == 16 && $turnPhase != "MULTICHOOSEHAND" && strpos($handChoiceIndices, "," . $i . ",") !== false && $restriction == "" : false;
      if ($restriction == "" && !$playable && str_contains(GetAbilityTypes($myHand[$i], -1, "HAND"), "I") && InstantRestricted($myHand[$i], "HAND", -1)) {
        $restriction = "Instant cannot be played.";
      }
      $border = CardBorderColor($myHand[$i], "HAND", $playable, $playerID);
      $actionTypeOut = $currentPlayer == $playerID && $playable == 1 ? $actionType : 0;
      if ($restriction !== "" && str_contains($restriction, ' ')) $restriction = str_replace(' ', '_', $restriction);
      $actionDataOverride = $goldOrPitchChoice ? "MYHAND-$i" : (($actionType == 16 || $actionType == 27) ? strval($i) : $myHand[$i]);
      
      if (isset($myHand[$i + $handPieces - 1])) {
        $label = GetCardEffectLabel($myHand[$i + $handPieces - 1], $currentTurnEffects);
      }
      
      $myHandContents[] = JSONRenderedCard(cardNumber: $myHand[$i], action: $actionTypeOut, borderColor: $border, actionDataOverride: $actionDataOverride, controller: $playerID, restriction: $restriction, label: $label, uniqueID: $myHandIDs[$i] ?? NULL);
    }
  }
  $response->playerHand = $myHandContents;

  //My Life
  $response->playerHealth = $myHealth;
  //My Soul Count
  $mySoulCount = count($mySoul);
  $response->playerSoulCount = $mySoulCount;

  $playerSoulArr = [];
  for ($i = 0; $i < $mySoulCount; $i += $soulPieces) {
    $playerSoulArr[] = JSONRenderedCard($mySoul[$i]);
  }
  $response->playerSoul = $playerSoulArr;

  //My Discard
  $playerDiscardArr = [];
  $myDiscardCount = count($myDiscard);
  $myGYSubtypes = IsNecromancerHero($myCharacter[0] ?? "", $playerID == 1 ? 1 : 2);
  $myGYPileHero = GraveyardPileHero($myCharacter[0] ?? "", $viewerSlotPlayerID);
  for($i = 0; $i < $myDiscardCount; $i += $discardPieces) {
    if (isset($myDiscard[$i+2])) {
      $overlay = 0;
      $facing = $myDiscard[$i + 2];
      $playableFromGraveyard = PlayableFromGraveyard($myDiscard[$i], "-", $viewerSlotPlayerID, $i);
      $action = $currentPlayer == $playerID && (($playableFromGraveyard && !isFaceDownMod($facing)) || AbilityPlayableFromGraveyard($myDiscard[$i], $i)) && IsPlayable($myDiscard[$i], $turnPhase, "GY", $i) ? 36 : 0;
      $mod = strstr($facing, '-', true) ?: $facing;
      $border = CardBorderColor($myDiscard[$i], "GY", $action == 36, $viewerSlotPlayerID, $mod, $i, $playableFromGraveyard);
      $cardID = $myDiscard[$i];
      if($mod == "DOWN" || $isReplay && isFaceDownMod($mod)) {
        $overlay = 1;
        $border = 0;
      }
      elseif (isFaceDownMod($mod) && $playerID == 3) $cardID = $MyCardBack;
      $sType = ($myGYSubtypes && $overlay != 1 && $cardID != $MyCardBack) ? CardSubType($cardID) : "";
      $discardCard = JSONRenderedCard($cardID, action: $action, overlay: $overlay, borderColor: $border, actionDataOverride: strval($i), sType: $sType !== "" ? $sType : NULL);
      $pile = isFaceDownMod($mod) ? "DOWN" : GraveyardPile($myDiscard[$i], $viewerSlotPlayerID, $myGYPileHero);
      if ($pile !== "") $discardCard->pile = $pile;
      if ($playerID != 3 && $overlay != 1 && HasGraveyardGem($cardID)) {
        $discardCard->gem = IsGraveyardGemActive($viewerSlotPlayerID, $myDiscard[$i + 1]) ? 1 : 2;
        $discardCard->zone = "GY";
        $discardCard->controller = $playerID;
      }
      $playerDiscardArr[] = $discardCard;
    }
  }
  $myBlessingsCount = SearchCount(SearchDiscardForCard($viewerSlotPlayerID, "count_your_blessings_red", "count_your_blessings_yellow", "count_your_blessings_blue"));
  if ($myBlessingsCount > 0) {
    $response->myBlessingsCount = $myBlessingsCount;
  }
  $response->playerDiscard = $playerDiscardArr;

  //My Pitch
  $response->playerPitchCount = $myResources[0];
  $response->playerChiCount = $myResources[2] ?? 0; // chi {c} portion of playerPitchCount
  $playerPitchArr = [];
  $myPitchCount = count($myPitch);
  for($i = $myPitchCount - $pitchPieces; $i >= 0; $i -= $pitchPieces) {
    $pitchCard = JSONRenderedCard($myPitch[$i]);
    $pitchCard->pitchValue = PitchValue($myPitch[$i]);
    $pitchCard->pitchUID = $myPitch[$i + 1] ?? null;
    $playerPitchArr[] = $pitchCard;
  }
  $response->playerPitch = $playerPitchArr;

  //My Deck
  $myDeckCount = count($myDeck);
  $response->playerDeckCount = $myDeckCount;
  $playerHero = ShiyanaCharacter($myCharacter[0], $playerID);
  static $blockDIOCards = ["spark_of_genius_yellow" => true, "teklovossens_workshop_red" => true, "teklovossens_workshop_yellow" => true, "teklovossens_workshop_blue" => true, "viziertronic_model_i" => true];
  static $blockDIOEvents = ["DOCRANK" => true, "CHOOSEMULTIZONE" => true];
  $blockDIO = isset($blockDIOEvents[$turnPhase]) && isset($EffectContext) && isset($blockDIOCards[$EffectContext]);
  if($playerID < 3 && $myDeckCount > 0 && $myCharacter[1] < 3 && ($playerHero == "dash_database" || $playerHero == "dash_io") && $turnPhase != "OPT" && $turnPhase != "P" && $turnPhase != "CHOOSETOPOPPONENT" && !$blockDIO) {
    $playable = $playerID == $currentPlayer && IsPlayable($myDeck[0], $turnPhase, "DECK", 0);
    $response->playerDeckCard = JSONRenderedCard($myDeck[0], action:$playable ? 35 : 0, actionDataOverride:strval(0), borderColor: $playable ? 6 : 0, controller:$playerID);
  }
  else $response->playerDeckCard = JSONRenderedCard($myDeckCount > 0 ? $MyCardBack : $blankZone);
  $playerDeckArr = [];
  $response->playerDeckPopup = false;
  if ($playerID == $currentPlayer || $isGameOver || $isReplay) {
    if(($turnPhase == "CHOOSEMULTIZONE" || $turnPhase == "MAYCHOOSEMULTIZONE") && isset($turn[2]) && substr($turn[2], 0, 6) === "MYDECK" && $turn[2] != "MYDECK-0"
    || $turnPhase == "MAYCHOOSEDECK"
    || $turnPhase == "CHOOSEDECK"
    || $turnPhase == "MULTICHOOSEDECK"
    || $isGameOver || $isReplay) {
      for($i=0; $i<$myDeckCount; $i+=$deckPieces) {
        $playerDeckArr[] = JSONRenderedCard($myDeck[$i]);
      }
    }
  }
  $response->playerDeck = $playerDeckArr;

  //My Card Back
  $response->playerCardBack = JSONRenderedCard($MyCardBack);

  //My Banish
  $playerBanishArr = [];
  for ($i = 0; $i < $myBanishCount; $i += $banishPieces) {
    $overlay = 0;
    $action = $currentPlayer == $playerID && IsPlayable($myBanish[$i], $turnPhase, "BANISH", $i) ? 14 : 0;
    $mod = strstr($myBanish[$i + 1], '-', true) ?: $myBanish[$i + 1];
    $label = FaceDownBanishLabel($mod);
    $border = CardBorderColor($myBanish[$i], "BANISH", $action > 0, $viewerSlotPlayerID, $mod);
    $cardID = $myBanish[$i];
    if($mod == "DOWN" || $mod == "DEEPRECESSES" || $isReplay && isFaceDownMod($mod)) {
      $overlay = 1;
      $border = 0;
    }
    elseif (isFaceDownMod($mod) && $playerID == 3 && !$isGameOver) $cardID = $MyCardBack;
    if ($mod == "INT") {
      $overlay = 1;
    }
    if (isset($myBanish[$i + 2])) {
      $label = GetCardEffectLabel($myBanish[$i + 2], $currentTurnEffects) ?: $label;
    }
    $banishCard = JSONRenderedCard($cardID, $action, $overlay, borderColor: $border, actionDataOverride: strval($i), label: $label);
    $pile = BanishPile($myBanish[$i], $mod, $viewerSlotPlayerID);
    if ($pile !== "") $banishCard->pile = $pile;
    $playerBanishArr[] = $banishCard;
  }
  $response->playerBanish = $playerBanishArr;
  unset($playerBanishArr);

  $myBloodDebtCount = SearchCount(SearchBanish($viewerSlotPlayerID, "", "", -1, -1, "", "", true));
  if ($myBloodDebtCount > 0) {
    $response->myBloodDebtCount = $myBloodDebtCount;
    $response->amIBloodDebtImmune = IsImmuneToBloodDebt($viewerSlotPlayerID);
  }
  if (GeneratedHasEssenceOfEarth($myCharacter[0])) {
    $response->myEarthCount = SearchCount(SearchBanish($viewerSlotPlayerID, talent:"EARTH"));
  }

  //Now display my character and equipment
  $numWeapons = 0;
  $myCharData = [];
  $myCharacterCount = count($myCharacter);
  for ($i = 0; $i < $myCharacterCount; $i += $characterPieces) {
    $restriction = "";
    $counters = 0;
    $powerCounters = 0;
    $gem = 0;
    $label = "";
    $border = 0;
    $myChar = $myCharacter[$i] ?? "-";
    if (($myCharacter[$i + 1] ?? 0) == 4) $myChar = "DUMMYDISHONORED";
    if (($myCharacter[$i + 2] ?? 0) > 0) $counters = $myCharacter[$i + 2];
    if ($myCharacter[$i] == "teklovossen_the_mechropotent") {
      // overwrite the counters on teklo to just track the number of cards in his soul
      $Hero = new CharacterCard($i, $viewerSlotPlayerID);
      $counters = substr_count($Hero->Subcards(), ",") + 1;
    }
    $goldOrPitchChoice = isset($goldOrPitchChoices["MYCHAR-$i"]);
    $playable = $playerID == $currentPlayer && ($myCharacter[$i + 1] ?? 0) > 0
      && ($isGoldPaymentChoice ? $goldOrPitchChoice : IsPlayable($myChar, $turnPhase, "CHAR", $i, $restriction));
    $border = CardBorderColor($myChar, "CHAR", $playable, $viewerSlotPlayerID);
    if ($myChar == "fyendals_spring_tunic" && ManualTunicSetting($playerID) && $myCharacter[$i + 2] < 3) $border = 0;
    $manualDynamoRefresh = $playerID != 3 && CanManuallyRefreshValiantDynamo($playerID, $i);
    $manualValdaToken = $playerID != 3 && CanManuallyCreateValdaToken($playerID, $i);
    if ($manualValdaToken) $border = 0;
    $type = CardType($myChar);
    $charType = CardTypeExtended($myChar, "-");
    if (DelimStringContains($charType, "D")) $type = "C";
    $sTypeArr = explode(",", CardSubType($myChar, $myCharacter[$i+11] ?? ""));
    $sType = $sTypeArr[0];
    foreach ($sTypeArr as $st) {
      if (isset($equipSlots[$st])) { $sType = $st; break; }
    }
    if (DelimStringContains($charType, "W")) {
      ++$numWeapons;
      if ($numWeapons > 1) {
        $type = "E";
        $sType = "Off-Hand";
      }
      $label = WeaponHasGoAgainLabel($i, $viewerSlotPlayerID) ? "Go Again" : "";
      $weaponPowerModifiers = [];
      if (!$playable) {
          if (MainCharacterPowerModifiers($weaponPowerModifiers, $i, true, $viewerSlotPlayerID) > 0 ||
              CurrentTurnEffectHasUniqueID($myCharacter[$i + 11] ?? "-")) {
              $border = 5;
          }

      }
      $powerCounters = $myCharacter[$i + 3] ?? 0;
    }
    if($i == 0 && !$playable && $viewerSlotPlayerID == $mainPlayer) {
      $heroCard = $myCharacter[$i];
      if (($heroCard == "kassai_of_the_golden_sand" || $heroCard == "kassai") && GetClassState($viewerSlotPlayerID, $CS_NumCardsDrawn) >= 1) {
        $border = 5;
      }
    }
    if (!$playable && HasConditionHighlight($myCharacter, $i, $viewerSlotPlayerID)) $border = 5;
    if (($myCharacter[$i + 9] ?? 0) != 2 && ($myCharacter[$i + 1] ?? 0) != 0 && $playerID != 3) {
      $gem = ($myCharacter[$i + 9] ?? 0) == 1 ? 1 : 2;
    }
    if ($restriction !== "" && str_contains($restriction, ' ')) $restriction = str_replace(' ', '_', $restriction);
    $facing = $isGameOver ? "UP" : ($myCharacter[$i + 12] ?? "-");
    if($playerID == 3 &&( $myCharacter[$i + 12] ?? "-") == "DOWN" && !$isGameOver && !$isReplay) {
      $myCharData[] = JSONRenderedCard(
        $MyCardBack);
    }
    else{
      if(($myCharacter[$i + 1] ?? 0) > 0) {
        [$blockValue, $powerValue] = $i > 0 && $facing != "DOWN" ? CharacterPrintedValues($myChar, $viewerSlotPlayerID) : [NULL, NULL];
        $myCharData[] = JSONRenderedCard(
          $myChar,
          $manualDynamoRefresh ? 40 : ($manualValdaToken ? 41 : ($currentPlayer == $playerID && $playable ? ($goldOrPitchChoice ? 16 : 3) : 0)),
          ($myCharacter[$i + 1] ?? 0) != 2 && $myChar != "DUMMYDISHONORED"? 1 : 0,
          $border,
          ($myCharacter[$i + 1] ?? 0) != 0 ? $counters : 0,
          $goldOrPitchChoice ? "MYCHAR-$i" : strval($i),
          0,
          $myCharacter[$i + 4] ?? "",
          $powerCounters,
          $playerID,
          $type,
          $sType,
          $restriction,
          ($myCharacter[$i + 1] ?? 0) == 0,
          ($myCharacter[$i + 6] ?? 0) == 1,
          ($myCharacter[$i + 8] ?? 0) == 1,
          $gem,
          label: $label,
          facing: $facing,
          numUses: $myCharacter[$i + 5] ?? 0,
          subcard: isSubcardEmpty($myCharacter, $i) ? NULL : ($myCharacter[$i+10] ?? null),
          marked: ($myCharacter[$i + 13] ?? 0) == 1,
          tapped: ($myCharacter[$i + 14] ?? 0) == 1,
          slot: ($myCharacter[$i + 15] ?? "-"),
          uniqueID: $myCharacter[$i + 11] ?? NULL,
          blockValue: $blockValue,
          powerValue: $powerValue);
      }
    }
  }

  $response->playerEquipment = $myCharData;

  //Now display any previous chain links that can be activated
  // attacker's cards
  $attacks = GetCombatChainAttacks();
  $attacksCount = count($attacks);
  $chainLinksPieces = ChainLinksPieces();
  for ($i = 0; $i < $attacksCount; $i += $chainLinksPieces) {
    $linkNum = intdiv($i, $chainLinksPieces);
    $label = "Chain Link " . $linkNum + 1;
    $overlay = 0;
    $action = $currentPlayer == $playerID && IsPlayable($attacks[$i], $turnPhase, "COMBATCHAINATTACKS", $linkNum) ? 38 : 0;
    $border = CardBorderColor($attacks[$i], "BANISH", $action > 0, $playerID);
    $cardID = $attacks[$i];
    if ($action != 0) $response->playerBanish[] = JSONRenderedCard($cardID, $action, borderColor: $border, actionDataOverride: strval($i), label: $label);
  }
  // defender's cards
  for ($linkNum = 0; $linkNum < $chainLinksCount; ++$linkNum) {
    $label = "Chain Link " . $linkNum + 1;
    $Link = $ChainLinks->GetLink($linkNum);
    $linkCardCount = $Link->NumCards();
    for ($i = 1; $i < $linkCardCount; ++$i) {
      $LinkCard = $Link->GetLinkCard($i, true);
      if ($LinkCard->PlayerID() != $currentPlayer || $currentPlayer != $playerID) continue;
      if (!$LinkCard->StillOnChain()) continue;
      $index = $LinkCard->Index() . "-$linkNum";
      $zone = "PASTCHAINLINK";
      $linkCardID = $LinkCard->ID();
      $overlay = 0;
      $action = IsPlayable($linkCardID, $turnPhase, $zone, $index) ? 39 : 0;
      $border = CardBorderColor($linkCardID, "BANISH", $action > 0, $playerID);
      $cardID = $linkCardID;
      if ($action != 0) $response->playerBanish[] = JSONRenderedCard($cardID, $action, borderColor: $border, actionDataOverride: $index, label: $label);
    }
  }

  //Their Arsenal
  $theirArse = [];
  $theirArsenalCount = 0;
  $arsenalPieces = ArsenalPieces();
  if ($theirArsenal != "") {
    $theirArsenalCount = count($theirArsenal);
    for ($i = 0; $i < $theirArsenalCount; $i += $arsenalPieces) {
      if ($isGameOver) $theirArsenal[$i + 1] = "UP";
      $theirArsenalRevealed = $theirArsenal[$i + 1] == "UP" || $playerID == 3 && $isCasterMode || $isGameOver || $isReplay || ($playerID == 3 && $spectatorIsFriendOfP1 && !$hideP1HandFromFriends);
      if ($theirArsenalRevealed || $theirHandOpen) {
        $overlay = 0;
        $border = 0;
        $cardID = $theirArsenal[$i];
        $action = $theirArsenalRevealed && $currentPlayer == $playerID && IsPlayable($cardID, $turnPhase, "THEIRARS", $i) ? 37 : 0;
        $border = CardBorderColor($cardID, "THEIRARS", $action > 0, $playerID);
        $theirArse[] = JSONRenderedCard(
          cardNumber: $theirArsenal[$i],
          action: $action,
          overlay: $overlay,
          borderColor: $border,
          controller: OtherPlayer($playerID),
          facing: $theirArsenal[$i + 1],
          countersMap: (object) ["counters" => $theirArsenal[$i + 3]],
          isFrozen: IsFrozenMZ($theirArsenal, "ARS", $i, $otherPlayer),
          actionDataOverride: strval($i),
          powerCounters: $theirArsenal[$i + 6] ?? 0,
          uniqueID: ArsenalViewID($theirArsenal[$i + 5])
        );
      } else $theirArse[] = JSONRenderedCard(
        cardNumber: $TheirCardBack,
        controller: OtherPlayer($playerID),
        facing: $theirArsenal[$i + 1],
        countersMap: (object) ["counters" => $theirArsenal[$i + 3]],
        isFrozen: IsFrozenMZ($theirArsenal, "ARS", $i, $otherPlayer),
        uniqueID: ArsenalViewID($theirArsenal[$i + 5])
      );
    }
  }
  // During block phase don't show the card removed from arsenal until block is declared (e.g. Ambush)
  if ($turnPhase == "B" && $combatChainCount > $combatChainPieceCount) {
    for ($j = $combatChainPieceCount; $j < $combatChainCount; $j += $combatChainPieceCount) {
      if ($combatChain[$j + 1] == $otherPlayer && $combatChain[$j + 2] == "ARS") {
        $theirArse[] = JSONRenderedCard(
          cardNumber: $TheirCardBack,
          controller: OtherPlayer($playerID),
          facing: "DOWN", // Technically false, but we currently do not store the facing of an arsenal card once it left the arsenal zone. Likely will be reported as bug at some point
          uniqueID: ArsenalViewID($combatChain[$j + 7])
        );
      }
    }
  }
  $response->opponentArse = $theirArse;

  //My Arsenal
  $myArse = [];
  $myArsenalCount = 0;
  if ($myArsenal != "") {
    $myArsenalCount = count($myArsenal);
    for ($i = 0; $i < $myArsenalCount; $i += $arsenalPieces) {
      if ($isGameOver) $myArsenal[$i + 1] = "UP";
      if ($playerID == 3 && !$isCasterMode && $myArsenal[$i + 1] != "UP" && !$isGameOver && !$isReplay && !($spectatorIsFriendOfP2 && !$hideP2HandFromFriends) && !IsOpenHands(2)) {
        $myArse[] = JSONRenderedCard(
          cardNumber: $MyCardBack,
          controller: 2,
          facing: $myArsenal[$i + 1],
          countersMap: (object) ["counters" => $myArsenal[$i + 3]],
          isFrozen: IsFrozenMZ($myArsenal, "ARS", $i, $viewerSlotPlayerID),
          uniqueID: ArsenalViewID($myArsenal[$i + 5])
        );
      } else {
        $playable = $playerID == $currentPlayer && $turnPhase != "P" && IsPlayable($myArsenal[$i], $turnPhase, "ARS", $i, $restriction);
        $border = CardBorderColor($myArsenal[$i], "ARS", $playable, $playerID);
        $actionTypeOut = $currentPlayer == $playerID && $playable == 1 ? 5 : 0;
        if ($restriction !== "" && str_contains($restriction, ' ')) $restriction = str_replace(' ', '_', $restriction);
        $actionDataOverride = ($actionType == 16 || $actionType == 27) ? strval($i) : "";
        $myArse[] = JSONRenderedCard(
          cardNumber: $myArsenal[$i],
          action: $actionTypeOut,
          borderColor: $border,
          actionDataOverride: $actionDataOverride,
          controller: $playerID,
          restriction: $restriction,
          facing: $myArsenal[$i + 1],
          countersMap: (object) ["counters" => $myArsenal[$i + 3]],
          isFrozen: IsFrozenMZ($myArsenal, "ARS", $i, $viewerSlotPlayerID),
          powerCounters: $myArsenal[$i + 6] ?? 0,
          uniqueID: ArsenalViewID($myArsenal[$i + 5])
        );
      }
    }
  }
  $response->playerArse = $myArse;

  //Chain Links
  $chainLinkOutput = [];
  for ($i = 0; $i < $chainLinksCount; ++$i) {
    $Link = $ChainLinks->GetLink($i);
    $damage = $Link->DamageDealt();
    $hasHit = $damage > 0 || $Link->HitOnLink() == 1;
    $isDraconic = DelimStringContains($Link->Talents(), "DRACONIC", $playerID);
    $chainLinkOutput[] = [
      'result' => $hasHit ? "hit" : "no-hit",
      'isDraconic' => $isDraconic,
      'attackingCard' => ['cardNumber' => $chainLinks[$i][0] ?? "-", 'controller' => $chainLinks[$i][1] ?? $mainPlayer]
    ];
  }
  $response->combatChainLinks = $chainLinkOutput;

  //Their Allies
  $theirAlliesOutput = [];
  $theirAllies = GetAllies(OtherPlayer($playerID));
  $theirAlliesCount = count($theirAllies);
  $allyPieces = AllyPieces();
  $theirAurasObj = new Auras(OtherPlayer($playerID));
  $theirAurasObj->BuildBoundIndex();

  $layerTargetHaystack = "";
  $layerScanCount = count($layers);
  for ($li = 0; $li < $layerScanCount; $li += $layerPieces) {
    $layerTargetHaystack .= ($layers[$li + 3] ?? "") . "\x00";
  }
  $effectUIDSet = [];
  $effectScanCount = count($currentTurnEffects);
  $effectScanPieces = CurrentTurnEffectPieces();
  for ($ei = 0; $ei < $effectScanCount; $ei += $effectScanPieces) {
    if (isset($currentTurnEffects[$ei + 2])) $effectUIDSet[(string)$currentTurnEffects[$ei + 2]] = true;
  }
  $attackTargetUID = GetCombatChainState($CCS_AttackTargetUID);

  for ($i = 0; $i + $allyPieces - 1 < $theirAlliesCount; $i += $allyPieces) {
    $label = "";
    $type = CardType($theirAllies[$i]);
    $sType = CardSubType($theirAllies[$i]);
    $uniqueID = $theirAllies[$i+5];
    if(DelimStringContains($attackTargetUID, $uniqueID)) $label = "Targeted";
    else {
      $isTargeted = $layerTargetHaystack !== "" && str_contains($layerTargetHaystack, $uniqueID);
      $hasActiveEffect = isset($effectUIDSet[(string)$uniqueID]);
      if ($isTargeted && $hasActiveEffect) $label = "Targeted/Effect Active";
      elseif ($hasActiveEffect) $label = "Effect Active";
      elseif ($isTargeted) $label = "Targeted";
    }
    $subcards = $theirAllies[$i+4] != "-" ? $theirAllies[$i+4] : NULL;
    $boundAuras = $theirAurasObj->FindBoundAuras($uniqueID);
    $hasBoundAura = $boundAuras !== [];
    if ($hasBoundAura) {
      $boundIDs = [];
      foreach ($boundAuras as $boundAura)
        $boundIDs[] = $boundAura->CardID();
      $boundIDs = implode(",",  $boundIDs);
      $subcards = isset($subcards) ? "$boundIDs,$subcards" : $boundIDs;
    }
    $theirAlliesOutput[] = JSONRenderedCard(
        cardNumber: $theirAllies[$i],
        overlay: $theirAllies[$i + 1] != 2 ? 1 : 0,
        counters: $theirAllies[$i + 6],
        lifeCounters: $theirAllies[$i + 2],
        controller: $otherPlayer,
        type: $type,
        sType: $sType,
        isFrozen: IsFrozenMZ($theirAllies, "ALLY", $i, $otherPlayer),
        hasBoundAura: $hasBoundAura,
        subcard: $subcards,
        powerCounters:$theirAllies[$i+9],
        label: $label,
        tapped: $theirAllies[$i+11] == 1,
        steamCounters: $theirAllies[$i + 12],
        uniqueID: $uniqueID);
  }
  $response->opponentAllies = $theirAlliesOutput;

  //Their Auras
  $theirAurasOutput = [];
  $theirAurasCount = count($theirAuras);
  $auraPieces = AuraPieces();
  static $labeledAurasSet = ["blessing_of_themis_yellow" => true, "leave_em_speechless_blue" => true];
  for ($i = 0; $i + $auraPieces - 1 < $theirAurasCount; $i += $auraPieces) {
    if ($theirAuras[$i + 14] != "-") continue; //display bound auras elsewhere
    $type = CardType($theirAuras[$i]);
    $sType = CardSubType($theirAuras[$i]);
    $gem = $theirAuras[$i + 8] != 2 ? $theirAuras[$i + 8] : NULL;
    $holoCounters = $theirAuras[$i + 13];
    if ($theirAuras[$i] == "extinction_level_event_red") {
      $namedDisease = GamestateUnsanitize($theirAuras[$i + 10]);
      $label = $namedDisease != "-" ? "Named: " . $namedDisease : "";
    }
    elseif(isset($labeledAurasSet[$theirAuras[$i]])) {
      $label = GamestateUnsanitize($theirAuras[$i + 10]);
    }
    elseif ($theirAuras[$i + 4] == 1 && !TypeContains($theirAuras[$i], "T")) {
      $label = "Token Copy";
    }
    else $label = "";
    $theirAurasOutput[] = JSONRenderedCard(cardNumber: $theirAuras[$i],
      actionDataOverride: strval($i),
      overlay: $theirAuras[$i + 1] != 2 ? 1 : 0,
      counters: $theirAuras[$i + 2],
      powerCounters: $theirAuras[$i + 3],
      controller: $otherPlayer,
      type: $type,
      sType: $sType,
      gem: $gem,
      label: $label,
      isFrozen: IsFrozenMZ($theirAuras, "AURAS", $i, $otherPlayer),
      tapped: $theirAuras[$i+12] == "1",
      holoCounters: $holoCounters > 0,
      uniqueID: $theirAuras[$i + 6]
      );
  }
  $response->opponentAuras = $theirAurasOutput;

  //Their Items
  $theirItemsOutput = [];
  $theirItemsCount = count($theirItems);
  $itemPieces = ItemPieces();
  for ($i = 0; $i + $itemPieces - 1 < $theirItemsCount; $i += $itemPieces) {
    $type = CardType($theirItems[$i]);
    $sType = CardSubType($theirItems[$i]);
    $gem = $theirItems[$i + 6] != 2 ? $theirItems[$i + 6] : NULL;
    $itemState = ItemDisplayState($theirItems[$i], $theirItems[$i + 8]);
    $theirItemsOutput[] = JSONRenderedCard(
      cardNumber: $theirItems[$i],
      actionDataOverride: strval($i),
      overlay: ItemOverlay($theirItems[$i], $theirItems[$i + 2], $theirItems[$i + 3]),
      counters: $theirItems[$i + 1],
      controller: $otherPlayer,
      type: $type,
      sType: $sType,
      isFrozen: IsFrozenMZ($theirItems, "ITEMS", $i, $otherPlayer),
      gem: $gem,
      label: $itemState["label"],
      rustCounters: $itemState["rust"],
      verseCounters: $itemState["verse"],
      flowCounters: $itemState["flow"],
      tapped: $theirItems[$i + 10] == 1,
      subcard: $theirItems[$i+11] != "-" ? $theirItems[$i+11] : NULL,
      defCounters: $theirItems[$i + 12],
      onChain: $theirItems[$i + 13] == 1,
      uniqueID: $theirItems[$i + 4]);
  }
  $response->opponentItems = $theirItemsOutput;

  //Their Permanents
  $theirPermanentsOutput = [];
  $theirPermanents = GetPermanents(OtherPlayer($playerID));
  $theirPermanentsCount = count($theirPermanents);
  $permanentPieces = PermanentPieces();
  for ($i = 0; $i + $permanentPieces - 1 < $theirPermanentsCount; $i += $permanentPieces) {
    if($theirPermanents[$i] == "levia_redeemed") continue;
    $type = CardType($theirPermanents[$i]);
    $sType = CardSubType($theirPermanents[$i]);
    $theirPermanentsOutput[] = JSONRenderedCard(cardNumber: $theirPermanents[$i], controller: $otherPlayer, type: $type, sType: $sType);
  }
  $response->opponentPermanents = $theirPermanentsOutput;

  //My Allies
  $myAlliesOutput = [];
  $myAllies = GetAllies($playerID == 1 ? 1 : 2);
  $myAlliesCount = count($myAllies);
  $myAurasObj = new Auras($viewerSlotPlayerID);
  $myAurasObj->BuildBoundIndex();
  for ($i = 0; $i + $allyPieces - 1 < $myAlliesCount; $i += $allyPieces) {
    $label = "";
    $type = CardType($myAllies[$i]);
    $sType = CardSubType($myAllies[$i]);
    $playable = $currentPlayer == $playerID ? IsPlayable($myAllies[$i], $turnPhase, "PLAY", $i, $restriction) && ($myAllies[$i + 1] == 2 || !CheckTapped("MYALLY-".$i, $currentPlayer)) : false;
    $actionType = ($currentPlayer == $playerID && $turnPhase != "P" && $playable) ? 24 : 0;
    $border = CardBorderColor($myAllies[$i], "PLAY", $playable, $playerID);
    $actionDataOverride = $actionType == 24 ? strval($i) : "";
    $uniqueID = $myAllies[$i+5];
    if(DelimStringContains($attackTargetUID, $uniqueID)) $label = "Targeted";
    else {
      $isTargeted = $layerTargetHaystack !== "" && str_contains($layerTargetHaystack, $uniqueID);
      $hasActiveEffect = isset($effectUIDSet[(string)$uniqueID]);
      if ($isTargeted && $hasActiveEffect) $label = "Targeted/Effect Active";
      elseif ($hasActiveEffect) $label = "Effect Active";
      elseif ($isTargeted) $label = "Targeted";
    }
    $subcards = $myAllies[$i+4] != "-" ? $myAllies[$i+4] : NULL;
    $boundAuras = $myAurasObj->FindBoundAuras($uniqueID);
    $hasBoundAura = $boundAuras !== [];
    if ($hasBoundAura) {
      $boundIDs = [];
      foreach ($boundAuras as $boundAura)
        $boundIDs[] = $boundAura->CardID();
      $boundIDs = implode(",",  $boundIDs);
      $subcards = isset($subcards) ? "$boundIDs,$subcards" : $boundIDs;
    }
    $myAlliesOutput[] = JSONRenderedCard(
      cardNumber: $myAllies[$i],
      action: $actionType,
      overlay: $myAllies[$i+1] != 2 ? 1 : 0,
      counters: $myAllies[$i+6],
      borderColor: $border,
      actionDataOverride: $actionDataOverride,
      lifeCounters: $myAllies[$i+2],
      controller: $playerID,
      type: $type,
      sType: $sType,
      isFrozen:IsFrozenMZ($myAllies, "ALLY", $i, $playerID),
      hasBoundAura: $hasBoundAura,
      subcard: $subcards,
      powerCounters: $myAllies[$i+9],
      label: $label,
      tapped: $myAllies[$i + 11] == 1,
      steamCounters: $myAllies[$i + 12],
      uniqueID: $uniqueID
    );
  }
  $response->playerAllies = $myAlliesOutput;

  //My Auras
  $myAurasOutput = [];
  $myAurasCount = count($myAuras);
  for ($i = 0; $i + $auraPieces - 1 < $myAurasCount; $i += $auraPieces) {
    if ($myAuras[$i + 14] != "-") continue; //display bound auras elsewhere
    $playable = $currentPlayer == $playerID ? $myAuras[$i + 1] == 2 && IsPlayable($myAuras[$i], $turnPhase, "PLAY", $i, $restriction) : false;
    if($myAuras[$i] == "restless_coalescence_yellow" && $currentPlayer == $playerID && IsPlayable($myAuras[$i], $turnPhase, "PLAY", $i, $restriction)) $playable = true;
    $border = CardBorderColor($myAuras[$i], "PLAY", $playable, $playerID);
    $counters = $myAuras[$i + 2];
    $powerCounters = $myAuras[$i + 3];
    $action = $currentPlayer == $playerID && $turnPhase != "P" && $playable ? 22 : 0;
    $type = CardType($myAuras[$i]);
    $sType = CardSubType($myAuras[$i]);
    $gem = $myAuras[$i + 7] != 2 ? $myAuras[$i + 7] : NULL;
    $holoCounters = $myAuras[$i + 13];
    if ($myAuras[$i] == "extinction_level_event_red") {
      $namedDisease = GamestateUnsanitize($myAuras[$i + 10]);
      $label = $namedDisease != "-" ? "Named: " . $namedDisease : "";
    }
    elseif(isset($labeledAurasSet[$myAuras[$i]])) {
      $label = GamestateUnsanitize($myAuras[$i + 10]);
    }
    elseif ($myAuras[$i + 4] == 1 && !TypeContains($myAuras[$i], "T")) {
      $label = "Token Copy";
    }
    else $label = "";
    $myAurasOutput[] = JSONRenderedCard(
      cardNumber: $myAuras[$i],
      overlay: $myAuras[$i + 1] != 2 ? 1 : 0,
      counters: $counters,
      powerCounters: $powerCounters,
      action: $action,
      controller: $playerID,
      borderColor: $border,
      type: $type,
      actionDataOverride: strval($i),
      sType: $sType,
      gem: $gem,
      label: $label,
      isFrozen: IsFrozenMZ($myAuras, "AURAS", $i, $playerID),
      tapped: $myAuras[$i + 12] == 1,
      holoCounters: $holoCounters > 0,
      uniqueID: $myAuras[$i + 6]
    );
  }
  $response->playerAuras = $myAurasOutput;

  //My Items
  $myItemsOutput = [];
  $myItemsCount = count($myItems);
  for ($i = 0; $i + $itemPieces - 1 < $myItemsCount; $i += $itemPieces) {
    $type = CardType($myItems[$i]);
    $sType = CardSubType($myItems[$i]);
    $goldOrPitchChoice = isset($goldOrPitchChoices["MYITEMS-$i"]);
    $playable = $currentPlayer == $playerID ? ($isGoldPaymentChoice ? $goldOrPitchChoice : IsPlayable($myItems[$i], $turnPhase, "PLAY", $i, $restriction)) : false;
    $border = CardBorderColor($myItems[$i], "PLAY", $playable, $playerID);
    $actionTypeOut = $currentPlayer == $playerID && $playable == 1 ? ($goldOrPitchChoice ? 16 : 10) : 0;
    if ($restriction !== "" && str_contains($restriction, ' ')) $restriction = str_replace(' ', '_', $restriction);
    $actionDataOverride = $goldOrPitchChoice ? "MYITEMS-$i" : strval($i);
    $gem = $myItems[$i + 5] != 2 ? $myItems[$i + 5] : NULL;
    $itemState = ItemDisplayState($myItems[$i], $myItems[$i + 8]);
    $myItemsOutput[] = JSONRenderedCard(
      cardNumber: $myItems[$i],
      action: $actionTypeOut,
      borderColor: $border,
      actionDataOverride: $actionDataOverride,
      overlay: ItemOverlay($myItems[$i], $myItems[$i + 2], $myItems[$i + 3]),
      counters: $myItems[$i + 1],
      controller: $playerID,
      type: $type,
      sType: $sType,
      isFrozen: IsFrozenMZ($myItems, "ITEMS", $i, $playerID),
      gem: $gem,
      restriction: $restriction,
      label: $itemState["label"],
      rustCounters: $itemState["rust"],
      verseCounters: $itemState["verse"],
      flowCounters: $itemState["flow"],
      tapped: $myItems[$i + 10] == 1,
      subcard: $myItems[$i+11] != "-" ? $myItems[$i+11] : NULL,
      defCounters: $myItems[$i + 12],
      onChain: $myItems[$i + 13] == 1,
      uniqueID: $myItems[$i + 4]);
  }
  $response->playerItems = $myItemsOutput;

  //My Permanents
  $myPermanentsOutput = [];
  $myPermanents = GetPermanents($playerID == 1 ? 1 : 2);
  $myPermanentsCount = count($myPermanents);
  for ($i = 0; $i + $permanentPieces - 1 < $myPermanentsCount; $i += $permanentPieces) {
    $type = CardType($myPermanents[$i]);
    $sType = CardSubType($myPermanents[$i]);
    $playable = $currentPlayer == $playerID ? IsPlayable($myPermanents[$i], $turnPhase, "PLAY", $i, $restriction) : false;
    $border = CardBorderColor($myPermanents[$i], "PLAY", $playable, $playerID);
    $actionTypeOut = $currentPlayer == $playerID && $playable == 1 ? 34 : 0;
    if ($restriction !== "" && str_contains($restriction, ' ')) $restriction = str_replace(' ', '_', $restriction);
    $actionDataOverride = strval($i);
    $myPermanentsOutput[] = JSONRenderedCard(cardNumber: $myPermanents[$i], controller: $playerID, type: $type, sType: $sType, action: $actionTypeOut, borderColor: $border, actionDataOverride: $actionDataOverride, restriction: $restriction);
  }
  $response->playerPermanents = $myPermanentsOutput;

  //My Inventory
  $myInventoryOutput = [];
  $myInventory = &GetInventory($playerID == 1 ? 1 : 2);
  $myInventoryCount = count($myInventory);
  for ($i = 0; $i < $myInventoryCount; ++$i) {
    $myInventoryOutput[] = JSONRenderedCard(cardNumber: $myInventory[$i], controller: $playerID);
  }
  $response->playerInventory = $myInventoryOutput;

  //Landmarks
  $landmarksOutput = [];
  $landmarksCount = count($landmarks);
  $landmarkPieces = LandmarkPieces();
  for ($i = 0; $i + $landmarkPieces - 1 < $landmarksCount; $i += $landmarkPieces) {
    $playable = $currentPlayer == $playerID ? IsPlayable($landmarks[$i], $turnPhase, "PLAY", $i, $restriction) : false;
    $action = $playable && $currentPlayer == $playerID ? 25 : 0;
    $border = CardBorderColor($landmarks[$i], "PLAY", $playable, $playerID);
    $counters = $landmarks[$i + 3];
    $type = CardType($landmarks[$i]);
    $sType = CardSubType($landmarks[$i]);
    $landmarksOutput[] = JSONRenderedCard(
      cardNumber: $landmarks[$i],
      type: $type,
      sType: $sType,
      actionDataOverride: strval($i),
      action: $action,
      borderColor: $border,
      counters: $counters
    );
  }
  $response->landmarks = $landmarksOutput;
  // if ($inactive) WriteLog("The current player may be inactive", highlight:true);
  if ($includeChatLog) $response->chatLog = JSONLog($gameName, $playerID);

  // Current turn effects
  $playerEffects = [];
  $opponentEffects = [];
  $BorderColor = NULL;
  $counters = NULL;
  $friendlyCounts = [];
  $opponentCounts = [];
  $friendlyComponentCounts = [];
  $opponentComponentCounts = [];
  $friendlyRenderedEffects = [];
  $opponentRenderedEffects = [];
  $currentTurnEffectsCount = count($currentTurnEffects);
  $currentTurnEffectsPieces = CurrentTurnEffectsPieces();
  $effectCardIds = [];
  $adminEffectIdx = [];
  $fancyCountersCache = [];
  $friendlyEffectIdx = [];
  $opponentEffectIdx = [];

  for ($i = 0; $i + $currentTurnEffectsPieces - 1 < $currentTurnEffectsCount; $i += $currentTurnEffectsPieces) {
      $raw = $currentTurnEffects[$i];
      $cardIDLength = strcspn($raw, '-,');
      $cardID = $cardIDLength === strlen($raw) ? $raw : substr($raw, 0, $cardIDLength);
      $effectCardIds[$i] = $cardID;
      $isAdmin = AdministrativeEffect($cardID) || $cardID === "luminaris_angels_glow-1" || $cardID === "luminaris_angels_glow-2";
      $adminEffectIdx[$i] = $isAdmin;
      if ($isAdmin) continue;
      if (!isset($fancyCountersCache[$cardID])) {
          $fancyCountersCache[$cardID] = HasFancyCounters($cardID);
      }
      if ($fancyCountersCache[$cardID]) continue;
      $isFriendly = $playerID == $currentTurnEffects[$i + 1] || $playerID == 3 && $otherPlayer != $currentTurnEffects[$i + 1];

      if ($isFriendly) {
          if (!isset($friendlyCounts[$cardID])) $friendlyCounts[$cardID] = 0;
          $friendlyCounts[$cardID]++;
          if (!isset($friendlyComponentCounts[$cardID][$raw])) $friendlyComponentCounts[$cardID][$raw] = 0;
          $friendlyComponentCounts[$cardID][$raw]++;
          $friendlyEffectIdx[$cardID][] = $i;
      } else {
          if (!isset($opponentCounts[$cardID])) $opponentCounts[$cardID] = 0;
          $opponentCounts[$cardID]++;
          if (!isset($opponentComponentCounts[$cardID][$raw])) $opponentComponentCounts[$cardID][$raw] = 0;
          $opponentComponentCounts[$cardID][$raw]++;
          $opponentEffectIdx[$cardID][] = $i;
      }
  }
  if (!empty($staticBuffsArr)) {
    foreach ($staticBuffsArr as $effectID) {
      $cardID = ExtractCardID($effectID);
      if ($cardID != "") {
        $isFriendly = $playerID == $mainPlayer;
        if ($isFriendly) {
          if (!isset($friendlyCounts[$cardID])) $friendlyCounts[$cardID] = 0;
          $friendlyCounts[$cardID]++;
          if (!isset($friendlyComponentCounts[$cardID]["STATIC_BUFF"])) $friendlyComponentCounts[$cardID]["STATIC_BUFF"] = 0;
          $friendlyComponentCounts[$cardID]["STATIC_BUFF"]++;
        } else {
          if (!isset($opponentCounts[$cardID])) $opponentCounts[$cardID] = 0;
          $opponentCounts[$cardID]++;
          if (!isset($opponentComponentCounts[$cardID]["STATIC_BUFF"])) $opponentComponentCounts[$cardID]["STATIC_BUFF"] = 0;
          $opponentComponentCounts[$cardID]["STATIC_BUFF"]++;
        }
      }
    }
  }

  foreach ($friendlyCounts as $cardID => $count) {
    $friendlyCounts[$cardID] = GetEffectUIStackCount($cardID, $count, $friendlyComponentCounts[$cardID] ?? []);
  }
  foreach ($opponentCounts as $cardID => $count) {
    $opponentCounts[$cardID] = GetEffectUIStackCount($cardID, $count, $opponentComponentCounts[$cardID] ?? []);
  }

  $skipStackCache = [];
  for ($i = 0; $i + $currentTurnEffectsPieces - 1 < $currentTurnEffectsCount; $i += $currentTurnEffectsPieces) {
      $cardID = $effectCardIds[$i];
      if ($adminEffectIdx[$i]) continue;
      $isFriendly = $playerID == $currentTurnEffects[$i + 1] || $playerID == 3 && $otherPlayer != $currentTurnEffects[$i + 1];
      $BorderColor = $isFriendly ? "blue" : "red";
      $counters = $isFriendly ? $friendlyCounts[$cardID] ?? 0 : $opponentCounts[$cardID] ?? 0;

      if (!isset($skipStackCache[$cardID])) {
          $skipStackCache[$cardID] = skipEffectUIStacking($cardID);
      }
      $doesStack = !$skipStackCache[$cardID];

      if ($isFriendly) {
          if (!isset($friendlyRenderedEffects[$cardID]) || $doesStack) {
              $card = GetClass($cardID, 0);
              if ($cardID == "shelter_from_the_storm_red" || $cardID == "calming_breeze_red" || ($card != "-" && $card->DisplayRemainingPrevention())) {
                  $counters = $currentTurnEffects[$i + 3];
              }
              elseif ($cardID == "haunting_rendition_red" || $cardID == "mental_block_blue") {
                  $separatorPosition = strrpos($currentTurnEffects[$i], "-");
                  $counters = intval($separatorPosition === false ? $currentTurnEffects[$i] : substr($currentTurnEffects[$i], $separatorPosition + 1));
              }
              elseif ($cardID == "talk_a_big_game_blue") {
                $separatorPosition = strrpos($currentTurnEffects[$i], ",");
                $counters = intval($separatorPosition === false ? $currentTurnEffects[$i] : substr($currentTurnEffects[$i], $separatorPosition + 1));
              }
              $friendlyRenderedEffects[$cardID] = true;
              $ampIdx = $doesStack ? [$i] : ($friendlyEffectIdx[$cardID] ?? [$i]);
              $playerEffects[] = JSONRenderedCard($cardID, borderColor:$BorderColor, type:CardType($cardID) ?: NULL, counters:$counters > 1 ? $counters : NULL, lightningPlayed:"SKIP", showAmpAmount:"Effect-".implode("-", $ampIdx));
          }
      } elseif (!isset($opponentRenderedEffects[$cardID]) && $otherPlayer == $currentTurnEffects[$i + 1] || $doesStack) {
          $card = GetClass($cardID, 0);
          if ($cardID == "shelter_from_the_storm_red" || $cardID == "calming_breeze_red" || ($card != "-" && $card->DisplayRemainingPrevention())) {
              $counters = $currentTurnEffects[$i + 3];
          }
          elseif ($cardID == "haunting_rendition_red" || $cardID == "mental_block_blue") {
              $separatorPosition = strrpos($currentTurnEffects[$i], "-");
              $counters = intval($separatorPosition === false ? $currentTurnEffects[$i] : substr($currentTurnEffects[$i], $separatorPosition + 1));
          }
          elseif ($cardID == "talk_a_big_game_blue") {
            $separatorPosition = strrpos($currentTurnEffects[$i], ",");
            $counters = intval($separatorPosition === false ? $currentTurnEffects[$i] : substr($currentTurnEffects[$i], $separatorPosition + 1));
          }
          $opponentRenderedEffects[$cardID] = true;
          $ampIdx = $doesStack ? [$i] : ($opponentEffectIdx[$cardID] ?? [$i]);
          $opponentEffects[] = JSONRenderedCard($cardID, borderColor:$BorderColor, type:CardType($cardID) ?: NULL, counters:$counters > 1 ? $counters : NULL, lightningPlayed:"SKIP", showAmpAmount:"Effect-".implode("-", $ampIdx));
      }
  }
  if (!empty($staticBuffsArr)) {
    foreach ($staticBuffsArr as $effect) {
      $cardID = ExtractCardID($effect);
      if ($cardID != "") {
        $isFriendly = $playerID == $mainPlayer;
        $BorderColor = $isFriendly ? "blue" : "red";

        $counters = $isFriendly ? $friendlyCounts[$cardID] : $opponentCounts[$cardID];
        if (!isset($skipStackCache[$cardID])) {
          $skipStackCache[$cardID] = skipEffectUIStacking($cardID);
        }
        $buffDoesStack = !$skipStackCache[$cardID];
        if ($isFriendly || $playerID == 3 && !$isFriendly) {
          if (!isset($friendlyRenderedEffects[$cardID]) || $buffDoesStack) {
            $friendlyRenderedEffects[$cardID] = true;
            $playerEffects[] = JSONRenderedCard($cardID, borderColor:$BorderColor, type:CardType($cardID) ?: NULL, counters:$counters > 1 ? $counters : NULL, lightningPlayed:"SKIP");
          }
        }
        elseif (!isset($opponentRenderedEffects[$cardID]) && !$isFriendly || $buffDoesStack) {
          $opponentRenderedEffects[$cardID] = true;
          $opponentEffects[] = JSONRenderedCard($cardID, borderColor:$BorderColor, type:CardType($cardID) ?: NULL, counters:$counters > 1 ? $counters : NULL, lightningPlayed:"SKIP");
        }
      }
    }
  }

  // Mask of Momentum visual effect
  if (FindCharacterIndex($mainPlayer, "mask_of_momentum") != -1) {
    $maskHitStreak = HitsInRow();
    $isFinalizingCurrentLink = !empty($combatChain) && SearchLayersForPhase("FINALIZECHAINLINK") != -1;
    if ($isFinalizingCurrentLink) {
      $currentLinkHit = intval(GetCombatChainState($CCS_DamageDealt) ?? 0) > 0
        || intval(GetCombatChainState($CCS_HitThisLink) ?? 0) > 0;
      $maskHitStreak = $currentLinkHit ? $maskHitStreak + 1 : 0;
    }
    $maskHitStreak = min(3, $maskHitStreak);

    if ($maskHitStreak > 0) {
      $isFriendly = $playerID == $mainPlayer || $playerID == 3 && $otherPlayer != $mainPlayer;
      $maskEffect = JSONRenderedCard(
        cardNumber: "mask_of_momentum",
        borderColor: $isFriendly ? "blue" : "red",
        counters: $maskHitStreak,
        lightningPlayed: "SKIP"
      );
      if ($isFriendly) $playerEffects[] = $maskEffect;
      else $opponentEffects[] = $maskEffect;
    }
  }

  $response->opponentEffects = $opponentEffects;
  $response->playerEffects = $playerEffects;

  //Events
  $newEvents = new stdClass();
  $newEvents->eventArray = [];
  if (!$isGameOver) {
    $eventsCount = count($events);
    $eventPieces = EventPieces();
    for ($i = 0; $i < $eventsCount; $i += $eventPieces) {
      $eventType = $events[$i];
      $eventValue = $events[$i + 1] ?? null;
      if ($isReplay && isset(UndoRequestEventTypes()[$eventType])) continue;
      if ($eventType == "ARSENALFROMDECK") {
        $eventValue = ArsenalFromDeckViewValue($eventValue);
        if ($eventValue === null) continue;
      }
      // CLASHDASH: Dash's own deck reveal skip animation for Dash IO since they already see the top of their decks.
      if ($eventType == "CLASHDASH") {
        $clashParts = explode(":", $eventValue ?? "");
        if (intval($clashParts[0]) == intval($playerID)) continue;
        $eventType = "CLASH";
      }
      if ($eventType == "PEEK" && !$isReplay && intval(explode(":", $eventValue ?? "", 2)[0]) != intval($playerID)) continue;
      $thisEvent = new stdClass();
      $thisEvent->eventType = $eventType;
      $thisEvent->eventValue = $eventValue;
      $newEvents->eventArray[] = $thisEvent;
    }
  }
  $response->newEvents = $newEvents;

  // Phase of the turn
  $publicTurnPhase = $turnPhase;
  $isConcealedHeaveChoice = ($turnPhase == "ARSENALORHEAVE" || (($dqState[3] ?? "-") == "HEAVECHOSEN" && IsDecisionQueueActive()));
  if ($isConcealedHeaveChoice && $currentPlayer != $playerID) $publicTurnPhase = "ARS";
  $turnPhaseObj = new stdClass();
  $turnPhaseObj->turnPhase = $publicTurnPhase;
  if ($layersCount > 0) {
    $turnPhaseObj->layer = $layers[0];
  }
  $isItMeOrThem = $currentPlayer == $playerID ? "Choose " : "Your opponent is choosing ";
  $turnPhaseObj->caption = $isItMeOrThem . TypeToPlay($publicTurnPhase);
  $response->turnPhase = $turnPhaseObj;

  // Do we have priority?
  $response->havePriority = ($currentPlayer == $playerID);

  // For spectators, simulate havePriority as if they were player 1
  if ($playerID == 3) {
    $response->havePriority = ($currentPlayer == 1);
  }

  // opponent and player Action Points
  if ($mainPlayer == $playerID || $playerID == 3 && $mainPlayer != $otherPlayer) {
    $response->opponentAP = 0;
    $response->playerAP = $actionPoints;
  } else {
    $response->opponentAP = $actionPoints;
    $response->playerAP = 0;
  }

  // Last played Card
  $lastPlayedCount = count($lastPlayed);
  $response->lastPlayedCard = ($lastPlayedCount == 0) ?
    JSONRenderedCard($MyCardBack) :
    JSONRenderedCard($lastPlayed[0], controller: $lastPlayed[1]);
  // is the player the active player (is it their turn?)
  $response->amIActivePlayer = ($turn[1] == $playerID) ? true : false;

  $response->turnPlayer = $mainPlayer;
  $response->otherPlayer = OtherPlayer($playerID);
  $response->firstPlayer = $firstPlayer;
  $response->turnNo = $currentTurn;
  $response->clock = $p1TotalTime + $p2TotalTime;

  $playerPrompt = new StdClass();
  $promptButtons = [];
  $helpText = "";
  // Reminder text box highlight thing
  if ($turnPhase != "OVER") {
    $helpText .= $currentPlayer != $playerID ? WaitingMessage($publicTurnPhase) : GetPhaseHelptext();
    if($currentPlayer == $playerID) { 
      if ($turnPhase == "PAYGOLDORPITCH" && ($myResources[0] ?? 0) >= 2) {
        $promptButtons[] = CreateButtonAPI($playerID, "Use resources", 106, 0, "16px");
      }
      if ($turnPhase == "P" || $turnPhase == "CHOOSEHANDCANCEL" || $turnPhase == "CHOOSEDISCARDCANCEL" || $turnPhase == "PAYGOLDORPITCH" || $turnPhase == "CHOOSEGOLDTOPAY") {
        if ($turnPhase == "P") {
          $response->playerPitchCost = intval($myResources[1]);
          $chiOwed = intval($myResources[3] ?? 0);
          $helpText .= " (" . $myResources[0] . " of " . $myResources[1];
          if ($chiOwed > 0) $helpText .= ", " . min(intval($myResources[2] ?? 0), $chiOwed) . " of " . $chiOwed . " chi";
          $helpText .= ")";
        }
        $promptButtons[] = CreateButtonAPI($playerID, "Cancel", 10000, 0, "16px");
      }
      if (CanPassPhase($turnPhase)) {
        if ($turnPhase == "B") {
          $promptButtons[] = CreateButtonAPI($playerID, "Undo Block", 10001, 0, "16px");
          $promptButtons[] = CreateButtonAPI($playerID, "Pass", 99, 0, "16px");
          $promptButtons[] = CreateButtonAPI($playerID, "Pass Block and Reactions", 101, 0, "16px", "", "Reactions will not be skipped if the opponent reacts");
        }
      }
    }
  }

  $playerPrompt->helpText = $helpText;
  $playerPrompt->buttons = $promptButtons;
  $response->playerPrompt = $playerPrompt;

  $response->fullRematchAccepted = $turnPhase == "REMATCH";

  // Build player input popup
  $response->playerInputPopUp = BuildPlayerInputPopup($playerID, $turnPhase, $turn, $gameName);

  $canPassPhaseForPlayer = (CanPassPhase($turnPhase) && $currentPlayer == $playerID) || ($isReplay && $playerID == 3);
  $response->canPassPhase = $canPassPhaseForPlayer;

  $response->preventPassPrompt = "";
  if ($canPassPhaseForPlayer) {
    if ($turnPhase == "ARS" && $myHandCount > 0 && !ArsenalFull($playerID) && !$isReplay) {
      $response->preventPassPrompt = "Are you sure you want to skip arsenal?";
    }
  }

  if ($canPassPhaseForPlayer) {
    if ($turnPhase == "M" && SearchLayersForPhase("RESOLUTIONSTEP") != -1 && $actionPoints > 0 && !$isReplay) {
      global $p1Settings, $p2Settings;
      $pSettings = ($playerID == 1 ? $p1Settings : $p2Settings);
      if (intval($pSettings[0] ?? 0) === 1) {
        $response->preventPassPrompt = "Are you sure you want to close the combat chain?";
      }
    }
  }

  $response->chatEnabled = intval($buildCacheArr[14] ?? 0) == 1 && intval($buildCacheArr[15] ?? 0) == 1;
  $response->isPrivate = (($buildCacheArr[8] ?? "") !== "1");
  $response->isReplay = (($buildCacheArr[9] ?? "") === "1");

  $response->aiHasInfiniteHP = $AIHasInfiniteHP;
  $response->practiceDummyWeaponPower = intval($practiceDummyWeaponPower ?? 4);

  // Opponent typing indicator
  if ($playerID >= 1 && $playerID <= 2) {
    $opponentID = ($playerID == 1) ? 2 : 1;
    $typingCacheKey = "typing_" . md5($gameName) . "_player_" . $opponentID;
    $presenceCacheKey = "presence_" . md5($gameName) . "_player_" . $opponentID;

    $isOpponentTyping = false;
    $opponentPresence = null;
    if (extension_loaded('apcu') && ini_get('apc.enabled')) {
      if (function_exists('apcu_fetch')) {
        $isOpponentTyping = @apcu_fetch($typingCacheKey) !== false;
        $cachedPresence = @apcu_fetch($presenceCacheKey);
        if (is_array($cachedPresence)) $opponentPresence = $cachedPresence;
      }
    }
    $response->opponentIsTyping = $isOpponentTyping;
    $response->opponentPresence = $opponentPresence;
  }

  $inactivityTimeout = InactivityTimeoutMs($buildCacheArr, $gameName);
  $response->inactive = $inactivityTimeout > 0 ? $inactive : false;

  $lastActionTime = intval($buildCacheArr[5] ?? 0);
  if ($lastActionTime > 0 && $inactivityTimeout > 0) {
    $response->inactivityDeadline = $lastActionTime + $inactivityTimeout;
    $response->serverTime = intval(round(microtime(true) * 1000));
  }

  global $autoDeleteGames;
  if ($lastActionTime > 0 && !empty($autoDeleteGames)) {
    $response->gameDeleteDeadline = $lastActionTime + GAME_DELETE_TIMEOUT_MS;
    $response->serverTime = intval(round(microtime(true) * 1000));
  }

  if ($turnPhase == "OVER" && !$isReplay) {
    include_once __DIR__ . "/Libraries/GameResultReporting.php";
    $pendingResult = ReadPendingGameResult(PendingResultDirectory($gameName));
    if ($pendingResult !== null) {
      $now = PendingResultNowMs();
      $takebackRequest = OpenTakebackRequest($pendingResult, $now);
      $response->resultPending = [
        "deadline" => intval($pendingResult["deadline"] ?? 0),
        "requestedBy" => $takebackRequest !== null ? intval($takebackRequest["player"] ?? 0) : 0,
        "requestScope" => $takebackRequest !== null ? (string)($takebackRequest["scope"] ?? "") : "",
        "requestDeadline" => $takebackRequest !== null ? intval($takebackRequest["at"] ?? 0) + TAKEBACK_ANSWER_WINDOW_MS : 0,
        "declines" => intval($pendingResult["declines"] ?? 0),
        "declineLimit" => TAKEBACK_DECLINE_LIMIT,
      ];
      $response->serverTime = $now;
    }
  }

  return $response;
}

function BuildPlayerInputPopup($playerID, $turnPhase, $turn, $gameName) {
  global $myHand, $myPitch, $myDeck, $theirDeck, $myDiscard, $theirDiscard;
  global $myBanish, $theirBanish, $myArsenal, $theirArsenal;
  global $myCharacter, $theirCharacter, $myAuras, $theirAuras;
  global $myItems, $theirItems, $mySoul, $theirSoul;
  global $combatChain, $layers, $dqVars, $currentPlayer;
  global $TheirCardBack, $otherPlayer;

  $playerInputPopup = new stdClass();
  $playerInputButtons = [];
  $playerInputPopup->active = false;

  // This is a placeholder - the full implementation would require copying
  // the entire switch statement from GetNextTurn.php
  // For now, we include the necessary helper function and delegate to it
  include_once "BuildPlayerInputPopup.php";

  if (function_exists('BuildPlayerInputPopupFull')) {
    return BuildPlayerInputPopupFull($playerID, $turnPhase, $turn, $gameName);
  }

  // Fallback minimal implementation
  $playerInputPopup->buttons = $playerInputButtons;
  return $playerInputPopup;
}

function ItemOverlay($item, $isReady, $numUses)
{
  return $item == "micro_processor_blue" && $numUses < 3 || $isReady != 2 ? 1 : 0;
}

function GetPhaseHelptext()
{
  global $turn;
  $defaultText = "Choose " . TypeToPlay($turn[0]);
  $DQText = GetDQHelpText();
  return $DQText != "-" ? GamestateUnsanitize($DQText) : $defaultText;
}

function skipEffectUIStacking($cardID) {
  if (HasFancyCounters($cardID) || $cardID == "shelter_from_the_storm_red" || $cardID == "calming_breeze_red") return false;
  $card = GetClass($cardID, 0);
  if ($card != "-" && $card->DisplayRemainingPrevention()) return false;
  return true;
}

function GetEffectUIStackCount($cardID, $totalEffectCount, $componentCounts) {
  // These cards create multiple internal effects per play. Their UI counter should
  // show copies played instead of the number of total effects
  static $componentAwareCards = [
    "savor_bloodshed_red" => true,
  ];

  if (!isset($componentAwareCards[$cardID]) || empty($componentCounts)) return $totalEffectCount;
  return max($componentCounts);
}
