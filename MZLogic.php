<?php

function MZDestroy($player, $lastResult, $effectController = "", $allArsenal = true)
{
  global $CombatChain, $ChainLinks, $Stack;
  $lastResultArr = explode(",", $lastResult ?? "");
  $otherPlayer = 3 - $player;
  $destroyer = ($effectController !== "" && $effectController != "-") ? $effectController : $player;
  $chainLinksPieces = ChainLinksPieces();
  for ($i = count($lastResultArr) - 1; $i >= 0; $i--) {
    $mzIndex = explode("-", $lastResultArr[$i], 2);
    $destroyedCardID = "";
    switch ($mzIndex[0]) {
      case "MYHAND":
        $lastResult = DiscardCard($player, $mzIndex[1], effectController: $effectController);
        break;
      case "THEIRHAND":
        $lastResult = DiscardCard($otherPlayer, $mzIndex[1], effectController: $effectController);
        break;
      case "MYCHAR":
        $lastResult = DestroyCharacter($player, $mzIndex[1]);
        $destroyedCardID = $lastResult;
        break;
      case "THEIRCHAR":
        $lastResult = DestroyCharacter($otherPlayer, $mzIndex[1], animateDestroy: true);
        $destroyedCardID = $lastResult;
        break;
      case "MYALLY":
        $lastResult = DestroyAlly($player, $mzIndex[1]);
        $destroyedCardID = $lastResult;
        break;
      case "THEIRALLY":
        $lastResult = DestroyAlly($otherPlayer, $mzIndex[1]);
        $destroyedCardID = $lastResult;
        break;
      case "MYAURAS":
        $lastResult = DestroyAura($player, $mzIndex[1], destroyedBy: $destroyer);
        $destroyedCardID = $lastResult;
        break;
      case "THEIRAURAS":
        $lastResult = DestroyAura($otherPlayer, $mzIndex[1], destroyedBy: $destroyer);
        $destroyedCardID = $lastResult;
        break;
      case "MYITEMS":
        $lastResult = DestroyItemForPlayer($player, $mzIndex[1]);
        $destroyedCardID = $lastResult;
        break;
      case "THEIRITEMS":
        $lastResult = DestroyItemForPlayer($otherPlayer, $mzIndex[1]);
        $destroyedCardID = $lastResult;
        break;
      case "MYARS":
        $lastResult = DestroyArsenal($player, $mzIndex[1], $effectController, $allArsenal);
        break;
      case "THEIRARS":
        $lastResult = DestroyArsenal($otherPlayer, $mzIndex[1], $effectController, $allArsenal);
        break;
      case "LANDMARK":
        $lastResult = DestroyLandmark($mzIndex[1]);
        break;
      case "COMBATCHAINLINK":
        $lastResult = $CombatChain->Remove($mzIndex[1]);
        break;
      case "LAYER":
        $lastResult = $Stack->Negate($mzIndex[1]);
        break;
      case "COMBATCHAINATTACKS":
        $ind = intdiv($mzIndex[1], $chainLinksPieces);
        $Link = new ChainLink($ind);
        $LinkCard = $Link->AttackCard();
        $lastResult = $LinkCard->ID();
        $LinkCard->Destroy();
        break;
      case "MYPERM":
        $Perm = new PermanentCard($mzIndex[1], $player);
        $destroyedCardID = $Perm->CardID();
        $Perm->Destroy();
        break;
      case "PASTCHAINLINK":
        $inds = explode("-", $lastResult, 3);
        $linkNum = $inds[2] ?? -1;
        $linkInd = $inds[1] ?? -1;
        if ($linkInd != -1 && $linkNum != -1) {
          $LinkCard = $ChainLinks->GetLink($linkNum)->GetLinkCard($linkInd);
          $LinkCard->Destroy();
        }
        break;
      default:
        break;
    }
    if (is_string($destroyedCardID) && $destroyedCardID !== "" && $destroyedCardID !== "-")
      LogDisruptionStats(str_starts_with($mzIndex[0], "THEIR") ? $otherPlayer : $player, $destroyedCardID, $destroyer);
  }
  return $lastResult;
}

function MZRemove($player, $lastResult, $parameter="-")
{
  $lastResultArr = explode(",", $lastResult ?? "");
  $otherPlayer = 3 - $player;
  for ($i = count($lastResultArr) - 1; $i >= 0; --$i) {
    $mzIndex = explode("-", $lastResultArr[$i], 2);
    switch ($mzIndex[0]) {
      case "MYDISCARD":
        $lastResult = RemoveGraveyard($player, $mzIndex[1]);
        break;
      case "THEIRDISCARD":
        $lastResult = RemoveGraveyard($otherPlayer, $mzIndex[1]);
        break;
      case "MYBANISH":
        $lastResult = RemoveBanish($player, $mzIndex[1]);
        break;
      case "THEIRBANISH":
        $lastResult = RemoveBanish($otherPlayer, $mzIndex[1]);
        break;
      case "MYARS":
      case "MYARSENAL":
        NoteDeckPutSource($player, "ARS", $mzIndex[1]);
        $lastResult = RemoveArsenal($player, $mzIndex[1]);
        break;
      case "THEIRARS":
      case "THEIRARSENAL":
        NoteDeckPutSource($otherPlayer, "ARS", $mzIndex[1]);
        $lastResult = RemoveArsenal($otherPlayer, $mzIndex[1]);
        break;
      case "MYPITCH":
        $lastResult = RemovePitch($player, $mzIndex[1]);
        break;
      case "THEIRPITCH":
        $lastResult = RemovePitch($otherPlayer, $mzIndex[1]);
        break;
      case "MYHAND":
        NoteDeckPutSource($player, "HAND", $mzIndex[1]);
        $lastResult = RemoveHand($player, $mzIndex[1]);
        break;
      case "THEIRHAND":
        NoteDeckPutSource($otherPlayer, "HAND", $mzIndex[1]);
        $lastResult = RemoveHand($otherPlayer, $mzIndex[1]);
        break;
      case "MYAURAS":
        $lastResult = RemoveAura($player, $mzIndex[1], $mzIndex[1] + 6);
        break;
      case "THEIRAURAS":
        $lastResult = RemoveAura($otherPlayer, $mzIndex[1], $mzIndex[1] + 6);
        break;
      case "MYSOUL":
        $lastResult = RemoveSoul($player, $mzIndex[1]);
        break;
      case "THEIRSOUL":
        $lastResult = RemoveSoul($otherPlayer, $mzIndex[1]);
        break;
      case "MYDECK":
        $deck = new Deck($player);
        return $deck->Remove($mzIndex[1]);
      case "THEIRDECK":
        $deck = new Deck($otherPlayer);
        return $deck->Remove($mzIndex[1]);
      case "MYITEMS":
        $lastResult = RemoveItem($player, $mzIndex[1]);
        break;
      case "THEIRITEMS":
        $lastResult = RemoveItem($otherPlayer, $mzIndex[1]);
        break;
      case "MYCHAR":
        $lastResult = RemoveCharacter($player, $mzIndex[1]);
        break;
      case "THEIRCHAR":
        $lastResult = RemoveCharacter($otherPlayer, $mzIndex[1]);
        break;
      case "COMBATCHAINATTACKS":
        $lastResult = RemoveCombatChainLink($mzIndex[1]);
        break;
      default:
        break;
    }
  }
  if ($parameter == "WRITELOG") WriteLog(CardLink($lastResult, $lastResult) . " was chosen");
  return $lastResult;
}

function MZDiscard($player, $parameter, $lastResult)
{
  $lastResultArr = explode(",", $lastResult);
  $otherPlayer = 3 - $player;
  $params = explode(",", $parameter);
  $effectController = $params[1] ?? $player;
  for ($i = count($lastResultArr) - 1; $i >= 0; $i--) {
    $mzIndex = explode("-", $lastResultArr[$i], 2);
    if (!isset($mzIndex[1])) continue;
    $cardOwner = (str_starts_with($mzIndex[0], "MY") ? $player : $otherPlayer);
    $zone = &GetMZZone($cardOwner, $mzIndex[0]);
    $cardID = $zone[$mzIndex[1]];
    AddGraveyard($cardID, $cardOwner, $params[0], $effectController);
    if ($player == $cardOwner) CardDiscarded($player, $cardID);
    else {
      if ($mzIndex[0] == "THEIRHAND" || $mzIndex[0] == "THEIRARS") LogDisruptionStats($cardOwner, $cardID, $player);
      WriteLog(CardLink($cardID, $cardID) . " was discarded");
    }
  }
  return $lastResult;
}

function MZReveal($player, $parameter, $lastResult)
{
  $lastResultArr = explode(",", $lastResult);
  $otherPlayer = 3 - $player;
  for ($i = count($lastResultArr) - 1; $i >= 0; $i--) {
    $mzIndex = explode("-", $lastResultArr[$i], 2);
    if (!isset($mzIndex[1])) continue;
    $cardOwner = (str_starts_with($mzIndex[0], "MY") ? $player : $otherPlayer);
    $zone = &GetMZZone($cardOwner, $mzIndex[0]);
    $cardID = $zone[$mzIndex[1]] ?? "-";
    if ($cardID != "-")
      WriteLog("👁️‍🗨️" .CardLink($cardID, $cardID) . " was revealed");
    else
      WriteLog("Nothing was revealed");
  }
  return $lastResult;
}

function MZAddZone($player, $parameter, $lastResult)
{
  $obj = MZIndexToObject($player, $lastResult);
  if ($obj != "") {
    if (method_exists($obj, "IsToken") && $obj->IsToken())
      return $lastResult;
  }
  $lastResultArr = explode(",", $lastResult);
  $otherPlayer = 3 - $player;
  $params = explode(",", $parameter);
  $deckIndexModifier = 0;
  if (str_contains($params[0], "-")) {
    $explodeArray = explode("-", $params[0], 2);
    $deckIndexModifier = $explodeArray[1];
    $params[0] = $explodeArray[0];
  }
  $cardIDs = [];
  $cardOwners = [];
  for ($i = count($lastResultArr) - 1; $i >= 0; $i--) {
    $mzIndex = explode("-", $lastResultArr[$i], 2);
    $cardOwner = (str_starts_with($mzIndex[0], "MY") ? $player : $otherPlayer);
    $zone = &GetMZZone($cardOwner, $mzIndex[0]);
    if (!isset($mzIndex[1])) {
      WriteLog("There was an error, please submit a bug report.");
    }
    else if(isset($zone[$mzIndex[1]])) {
      $cardIDs[] = $zone[$mzIndex[1]];
      $cardOwners[] = $cardOwner;
      $sourceZone = str_ends_with($mzIndex[0], "HAND") ? "HAND" : (str_contains($mzIndex[0], "ARS") ? "ARS" : "");
      if ($sourceZone != "" && in_array($params[0], ["MYTOPDECK", "MYBOTDECK", "THEIRBOTDECK", "OWNERSBOTDECK"])) {
        NoteDeckPutSource($cardOwner, $sourceZone, $mzIndex[1]);
        SkipNextDeckPutSource($cardOwner, $sourceZone, $mzIndex[1]);
      }
    }
  }
  $cardCount = count($cardIDs);
  $paramsCount = count($params);
  for ($i = 0; $i < $cardCount; ++$i) {
    switch ($params[0]) {
      case "MYBANISH":
        if ($paramsCount < 4) {
          $params[] = $player;
          ++$paramsCount;
        }
        BanishCardForPlayer($cardIDs[$i], $player, $params[1], $params[2] ?? "-", $params[3] ?? "", $params[4] ?? "-");
        WriteLog(CardLink($cardIDs[$i], $cardIDs[$i]) . " was banished.");
        break;
      case "THEIRBANISH":
        if ($paramsCount < 4) {
          $params[] = $player;
          ++$paramsCount;
        }
        BanishCardForPlayer($cardIDs[$i], $otherPlayer, $params[1], $params[2] ?? "-", $params[3] ?? "", $params[4] ?? "");
        WriteLog(CardLink($cardIDs[$i], $cardIDs[$i]) . " was banished.");
        break;
      case "MYHAND":
        AddPlayerHand($cardIDs[$i], $player, $params[1] ?? "-");
        break;
      case "MYTOPDECK":
        AddTopDeck($cardIDs[$i], $player, $params[1] ?? "-", $deckIndexModifier);
        break;
      case "MYBOTDECK":
        AddBottomDeck($cardIDs[$i], $player, $params[1] ?? "-");
        break;
      case "THEIRBOTDECK":
        AddBottomDeck($cardIDs[$i], $otherPlayer, $params[1] ?? "-");
        break;
      case "OWNERSBOTDECK":
        AddBottomDeck($cardIDs[$i], $cardOwners[$i], $params[1] ?? "-");
        break;
      case "MYDISCARD":
        AddGraveyard($cardIDs[$i], $player, $params[1] ?? "-", $player);
        break;
      case "THEIRDISCARD":
        AddGraveyard($cardIDs[$i], $otherPlayer, $params[1] ?? "-", $player);
        break;
      case "MYARS":
        AddArsenal($cardIDs[$i], $player, $params[1], $params[2], isset($params[3]) && is_numeric($params[3]) ? $params[3] : "0");
        break;
      case "THEIRARS":
        AddArsenal($cardIDs[$i], $otherPlayer, $params[1], $params[2], isset($params[3]) && is_numeric($params[3]) ? $params[3] : "0");
        break;
      case "MYPERMANENTS":
        PutPermanentIntoPlay($player, $cardIDs[$i]);
        break;
      case "MYSOUL":
        AddSoul($cardIDs[$i], $player, $params[1]);
        break;
      case "MYITEMS":
        PutItemIntoPlayForPlayer($cardIDs[$i], $player);
        break;
      case "MYAURAS":
        PlayAura($cardIDs[$i], $player);
        PlayAbility($cardIDs[$i], "-", 0);
        break;
      case "THEIRHAND":
        AddPlayerHand($cardIDs[$i], $otherPlayer, "-");
        break;
      default:
        break;
    }
  }
  return $lastResult;
}

function MZUndestroy($player, $parameter, $lastResult)
{
  $lastResultArr = explode(",", $lastResult);
  $params = explode(",", $parameter);
  $otherPlayer = 3 - $player;
  for ($i = count($lastResultArr) - 1; $i >= 0; $i--) {
    $mzIndex = explode("-", $lastResultArr[$i], 2);
    switch ($mzIndex[0]) {
      case "MYCHAR":
        UndestroyCharacter($player, $mzIndex[1]);
        break;
      default:
        break;
    }
  }
  return $lastResult;
}

function MZBanish($player, $parameter, $lastResult)
{
  $lastResultArr = explode(",", $lastResult);
  $params = explode(",", $parameter);
  $otherPlayer = 3 - $player;
  $paramCount = count($params);
  $modifier = $paramCount > 1 ? $params[1] : "-";
  $banishedBy = $paramCount > 2 ? $params[2] : "";
  $banisher = $params[3] ?? "-";
  $banishedCards = [];
  for ($i = count($lastResultArr) - 1; $i >= 0; $i--) {
    $mzIndex = explode("-", $lastResultArr[$i], 2);
    if (!isset($mzIndex[1]) || !is_numeric($mzIndex[1])) {
      WriteLog("Something went wrong when trying to banish a card, please submit a bug report", highlight: true);
      continue;
    }
    $index = (int)$mzIndex[1];
    $cardOwner = (str_starts_with($mzIndex[0], "MY") ? $player : $otherPlayer);
    $zone = &GetMZZone($cardOwner, $mzIndex[0]);
    if ($mzIndex[0] == "COMBATCHAINATTACKS") {
      $attacks = GetCombatChainAttacks();
      if (!isset($attacks[$index + 1])) continue;
      $cardOwner = $attacks[$index + 1];
    }
    if (!in_array($cardOwner, [1, 2, "1", "2"], true)) {
      WriteLog("Something went wrong when trying to banish a card, please submit a bug report", highlight: true);
      continue;
    }
    $cardOwner = intval($cardOwner);
    if($params[0] == "-") {
      if (str_starts_with($mzIndex[0], "MY")) {
        $params[0] = substr($mzIndex[0], 2);
      } elseif (str_starts_with($mzIndex[0], "THEIR")) {
        $params[0] = substr($mzIndex[0], 5);
      } else {
        $params[0] = $mzIndex[0];
      }
    }
    if (!is_array($zone) || !array_key_exists($index, $zone)) {
      WriteLog("Something went wrong when trying to banish a card, please submit a bug report", highlight: true);
      continue;
    }
    $cardID = $zone[$index];
    $banishedCards[] = $cardID;
    if (IsDisruptablePermanentZone($mzIndex[0]))
      LogDisruptionStats($cardOwner, $cardID, str_starts_with($mzIndex[0], "THEIR") ? $player : $banisher);
    BanishCardForPlayer($cardID, $cardOwner, $params[0], $modifier, $banishedBy, $banisher);
  }
  if ($paramCount <= 3 && count($banishedCards) > 0) {
    $cardID = $banishedCards[count($banishedCards) - 1];
    WriteLog(CardLink($cardID, $cardID) . " was banished.");
  }
  return $lastResult;
}

function MZGainControl($player, $target, $temporary=0, $realSteal=true)
{
  global $CombatChain, $Stack;
  $targetArr = explode("-", $target, 2);
  $otherPlayer = 3 - $player;
  switch ($targetArr[0]) {
    case "MYITEMS":
    case "THEIRITEMS":
      StealItem($otherPlayer, $targetArr[1], $player, $targetArr[0], $temporary, $realSteal);
      break;
    case "MYALLY":
    case "THEIRALLY":
      StealAlly($otherPlayer, $targetArr[1], $player, $targetArr[0], $temporary);
      break;
    case "MYAURAS":
    case "THEIRAURAS":
      StealAura($otherPlayer, $targetArr[1], $player, $targetArr[0]);
      break;
    case "COMBATCHAINLINK":
      $ChainCard = $CombatChain->Card($targetArr[1]);
      $cardID = $ChainCard->ID();
      $from = $ChainCard->From();
      $uniqueID = $ChainCard->OriginUniqueID();
      if ($cardID != "-" && DelimStringContains(CardSubType($cardID), "Aura")) {
        $CombatChain->Remove($targetArr[1]);
        PlayAura($cardID, $player, from:"THEIR$from", effectController:$player, uniqueID:$uniqueID);
      }
      break;
    case "LAYER":
      $Layer = $Stack->Card($targetArr[1]);
      if ($Layer->ID() != "" && DelimStringContains(CardSubType($Layer->ID()), "Aura")) {
        $Layer->SetPlayerID($player);
      }
      break;
    default:
      break;
  }
}

function MZBounce($player, $lastResult, $allArsenal = true)
{
  $lastResultArr = explode(",", $lastResult);
  $otherPlayer = 3 - $player;
  for ($i = count($lastResultArr) - 1; $i >= 0; $i--) {
    $mzIndex = explode("-", $lastResultArr[$i], 2);
    switch ($mzIndex[0]) {
      case "MYAURAS":
        $auras = &GetAuras($player);
        $cardID = $auras[$mzIndex[1]];
        $cardOwner = str_starts_with($auras[$mzIndex[1]+9], "THEIR") ? $otherPlayer : $player;
        $lastResult = RemoveAura($player, $mzIndex[1]);
        AddPlayerHand($cardID, $cardOwner, "-");
        break;
      case "THEIRAURAS":
        $auras = &GetAuras($otherPlayer);
        $cardID = $auras[$mzIndex[1]];
        $cardOwner = str_starts_with($auras[$mzIndex[1]+9], "THEIR") ? $player : $otherPlayer;
        $lastResult = RemoveAura($otherPlayer, $mzIndex[1]);
        AddPlayerHand($cardID, $cardOwner, "-");
        break;
      default:
        break;
    }
  }
  return $lastResult;
}

function MZBottom($player, $lastResult, $allArsenal = true)
{
  $lastResultArr = explode(",", $lastResult);
  $otherPlayer = 3 - $player;
  for ($i = count($lastResultArr) - 1; $i >= 0; $i--) {
    $mzIndex = explode("-", $lastResultArr[$i], 2);
    switch ($mzIndex[0]) {
      case "MYAURAS":
        $auras = &GetAuras($player);
        $cardID = $auras[$mzIndex[1]];
        $lastResult = RemoveAura($player, $mzIndex[1]);
        if (DelimStringContains(CardSubType($cardID), "Affliction")) {
          $player = 3 - $player;
        }
        AddBottomDeck($cardID, $player, "-");
        break;
      case "THEIRAURAS":
        $auras = &GetAuras($otherPlayer);
        $cardID = $auras[$mzIndex[1]];
        $lastResult = RemoveAura($otherPlayer, $mzIndex[1]);
        if (DelimStringContains(CardSubType($cardID), "Affliction")) {
          $otherPlayer = 3 - $otherPlayer;
        }
        AddBottomDeck($cardID, $otherPlayer, "-");
        break;
      case "MYDISCARD":
        $discard = GetDiscard($player);
        $cardID = $discard[$mzIndex[1]];
        $lastResult = RemoveGraveyard($player, $mzIndex[1]);
        AddBottomDeck($cardID, $player, "-");
        break;
      case "THEIRDISCARD":
        $discard = GetDiscard($otherPlayer);
        $cardID = $discard[$mzIndex[1]];
        $lastResult = RemoveGraveyard($otherPlayer, $mzIndex[1]);
        AddBottomDeck($cardID, $otherPlayer, "-");
        break;
      default:
        break;
    }
  }
  return $lastResult;
}

function MZFreeze($target, $player="-", $freezeState=1)
{
  global $currentPlayer;
  if ($player == "-") $player = $currentPlayer;
  $pieces = explode("-", $target, 2);
  $player = (str_starts_with($pieces[0], "MY") ? $player : (OtherPlayer($player)));
  $zone = &GetMZZone($player, $pieces[0]);
  if (!is_numeric($pieces[1] ?? "-"))
    return;
  switch ($pieces[0]) {
    case "THEIRCHAR":
    case "MYCHAR":
      $zone[$pieces[1] + 8] = $freezeState;
      break;
    case "THEIRALLY":
    case "MYALLY":
      $zone[$pieces[1] + 3] = $freezeState;
      break;
    case "THEIRARS":
    case "MYARS":
      $zone[$pieces[1] + 4] = $freezeState;
      break;
    case "THEIRITEMS":
    case "MYITEMS":
      $zone[$pieces[1] + 7] = $freezeState;
      break;
    case "MYAURAS":
    case "THEIRAURAS":
      $zone[$pieces[1] + 11] = $freezeState;
      break;
    default:
      break;
  }
}

function IsFrozenMZ(&$array, $zone, $i, $player)
{
  $offset = FrozenOffsetMZ($zone);
  if ($offset == -1) return false;
  if (($array[$i + $offset] ?? "-") == "1") return true;
  return $zone == "ARS" && IcelochActive($player);
}

function UnfreezeMZ($player, $zone, $index)
{
  $offset = FrozenOffsetMZ($zone);
  if ($offset == -1) return false;
  $array = &GetMZZone($player, $zone);
  $array[$index + $offset] = "0";
}

function FrozenOffsetMZ($zone)
{
  static $offsets = [
    "ARS" => 4, "MYARS" => 4, "THEIRARS" => 4,
    "ALLY" => 3, "MYALLY" => 3, "THEIRALLY" => 3,
    "CHAR" => 8, "MYCHAR" => 8, "THEIRCHAR" => 8,
    "AURAS" => 11, "MYAURAS" => 11, "THEIRAURAS" => 11,
    "ITEMS" => 7, "MYITEMS" => 7, "THEIRITEMS" => 7,
  ];
  return $offsets[$zone] ?? -1;
}

function DefCounterOffsetMZ($zone) {
  return match($zone) {
    "CHAR", "MYCHAR", "THEIRCHAR" => 4,
		"ITEMS", "MYITEMS", "THEIRITEMS" => 12,
		default => -1
  };
}

function MZIsPlayer($MZIndex)
{
  $indexArr = explode("-", $MZIndex, 2);
  if($indexArr[1] == 0 && (str_starts_with($indexArr[0], "MYCHAR") || str_starts_with($indexArr[0], "THEIRCHAR"))) return true;
  return false;
}

function MZPlayerID($me, $MZIndex)
{
  $indexArr = explode("-", $MZIndex, 2);
  if (str_starts_with($indexArr[0], "MYCHAR")) return $me;
  if (str_starts_with($indexArr[0], "THEIRCHAR")) return OtherPlayer($me);
  return -1;
}

function GetMZCard($player, $MZIndex)
{
  $params = explode("-", $MZIndex ?? "", 3);
  if (count($params) < 2) return "";
  if (str_starts_with($params[0], "THEIR")) $player = 3 - $player;
  if (str_ends_with($params[0], "UID")) {
    switch ($params[0]) {
      case "THEIRCHARUID":
      case "MYCHARUID":
        $index = SearchCharacterForUniqueID($params[1], $player);
        $char = GetPlayerCharacter($player);
        return $char[$index];
      default:
        return "";
    }
  }
  else {
    $zoneDS = &GetMZZone($player, $params[0]);
    $index = $params[1];
    $index2 = $params[2] ?? 0;
    if (isset($zoneDS[$index]) && ($zoneDS[$index] == "TRIGGER" || $zoneDS[$index] == "MELD" || $zoneDS[$index] == "ABILITY")) $index += 2;
    if ($index == "" || !isset($zoneDS[$index]) && $params[0] != "PASTCHAINLINK") return "";
    if ($params[0] == "PASTCHAINLINK") return $zoneDS[$index2][$index];
    else return $zoneDS[$index];
  }
}

function GetMZCards($player, $MZIndices)
{
  $ret = [];
  foreach(explode(",", $MZIndices) as $MZIndex) {
    $ret[] = GetMZCard($player, $MZIndex);
  }
  return implode(",", $ret);
}

function GetMZUID($player, $MZIndex)
{
  $mzArr = explode("-", $MZIndex, 2);
  $zone = &GetMZZone($player, $mzArr[0]);
  switch ($mzArr[0]) {
    case "ALLY":
    case "MYALLY":
    case "THEIRALLY":
      return $zone[$mzArr[1] + 5] ?? "-";
    case "BANISH":
    case "MYBANISH":
    case "THEIRBANISH":
      return $zone[$mzArr[1] + 2] ?? "-";
    case "AURAS":
    case "MYAURAS":
    case "THEIRAURAS":
      return $zone[$mzArr[1] + 6] ?? "-";
    case "LAYER":
      return $zone[$mzArr[1] + 5] ?? "-";
    case "COMBATCHAINATTACKS":
      return $zone[$mzArr[1] + 8] ?? "-";
    case "COMBATCHAINLINK":
      return $zone[$mzArr[1] + 7] ?? "-";
    case "CHAR":
    case "MYCHAR":
    case "THEIRCHAR":
      return $zone[$mzArr[1] + 11] ?? "-";
    case "ITEMS":
    case "MYITEMS":
    case "THEIRITEMS":
      return $zone[$mzArr[1] + 4] ?? "-";
    default:
      return "-1";
  }
}

function MZStartTurnAbility($player, $MZIndex)
{
  $cardID = GetMZCard($player, $MZIndex);
  switch ($cardID) {
    case "thaw_red":
      AddDecisionQueue("PASSPARAMETER", $player, $MZIndex);
      AddDecisionQueue("MZREMOVE", $player, "-", 1);
      AddDecisionQueue("MULTIBANISH", $player, "GY,-", 1);
      AddDecisionQueue("FINDINDICES", $player, "thaw_red");
      AddDecisionQueue("CHOOSEMULTIZONE", $player, "<-", 1);
      AddDecisionQueue("AFTERTHAW", $player, "<-", 1);
      break;
    case "loyalty_beyond_the_grave_red":
      AddDecisionQueue("PASSPARAMETER", $player, $MZIndex);
      AddDecisionQueue("MZREMOVE", $player, "-", 1);
      AddDecisionQueue("MULTIBANISH", $player, "GY,-", 1);
      MZMoveCard($player, "MYDISCARD:isSameName=loyalty_beyond_the_grave_red", "MYBANISH", DQContext:"Choose a card named Loyalty Beyond the Grave to banish", isSubsequent:true);
      AddDecisionQueue("DRAW", $player, "$cardID,1,0", 0);
      break;
    default:
      break;
  }
}

function MZMoveCard($player, $search, $where, $may = false, $isReveal = false, $silent = false, $isSubsequent = false, $DQContext = "", $logText = "", $passSearch = true, $choice = "")
{
  $otherPlayer = 3 - $player;
  if ($logText == "") $logText = "Card chosen: <0>";
  if (str_contains($search, "DECK") && (SearchAurasForCard("channel_the_bleak_expanse_blue", $otherPlayer) != "" || SearchAurasForCard("channel_the_bleak_expanse_blue", $player) != "")) {
    WriteLog("Deck search prevented by " . CardLink("channel_the_bleak_expanse_blue", "channel_the_bleak_expanse_blue"));
    return "";
  }
  if ($choice != "") AddDecisionQueue("PASSPARAMETER", $player, $choice, $isSubsequent ? 1 : 0);
  else {
    AddDecisionQueue("MULTIZONEINDICES", $player, $search, $isSubsequent ? 1 : 0);
    if ($DQContext != "") AddDecisionQueue("SETDQCONTEXT", $player, $DQContext);
    if ($may) AddDecisionQueue("MAYCHOOSEMULTIZONE", $player, "<-", 1);
    else AddDecisionQueue("CHOOSEMULTIZONE", $player, "<-", 1);
  }
  AddDecisionQueue("MZSETDQVAR", $player, "0", 1);

  if ($silent);
  else if ($isReveal)
    AddDecisionQueue("REVEALCARDS", $player, "-", 1);
  else AddDecisionQueue("WRITELOG", $player, $logText, 1);

  //may need to set passSearch = false to make a banish not trigger contracts
  $parameter = $passSearch ? "$where,$search" : "$where,";
  if ($where != "") AddDecisionQueue("MZADDZONE", $player, $parameter, 1);
  AddDecisionQueue("MZREMOVE", $player, "-", 1);
}

function MZChooseAndDestroy($player, $search, $may = false, $context = "Choose a card to destroy")
{
  AddDecisionQueue("MULTIZONEINDICES", $player, $search);
  AddDecisionQueue("SETDQCONTEXT", $player, $context);
  if ($may) AddDecisionQueue("MAYCHOOSEMULTIZONE", $player, "<-", 1);
  else AddDecisionQueue("CHOOSEMULTIZONE", $player, "<-", 1);
  AddDecisionQueue("MZDESTROY", $player, "-", 1);
}

function MZChooseAndBanish($player, $search, $fromMod, $may = false, $context = "Choose a card to banish")
{
  global $CS_AdditionalCosts;
  AddDecisionQueue("MULTIZONEINDICES", $player, $search);
  AddDecisionQueue("SETDQCONTEXT", $player, $context);
  if ($may) AddDecisionQueue("MAYCHOOSEMULTIZONE", $player, "<-", 1);
  else AddDecisionQueue("CHOOSEMULTIZONE", $player, "<-", 1);
  AddDecisionQueue("SETCLASSSTATE", $player, "<-", 1);
  $persistCard = $CS_AdditionalCosts;
  AddDecisionQueue("MZBANISH", $player, $fromMod, 1);
  AddDecisionQueue("MZREMOVE", $player, "-", 1);
  AddDecisionQueue("SETCLASSSTATE", $player, $persistCard, 1);
}

function MZChooseAndBounce($player, $search, $may = false, $context = "Choose a card to bounce")
{
  AddDecisionQueue("MULTIZONEINDICES", $player, $search);
  AddDecisionQueue("SETDQCONTEXT", $player, $context);
  if ($may) AddDecisionQueue("MAYCHOOSEMULTIZONE", $player, "<-", 1);
  else AddDecisionQueue("CHOOSEMULTIZONE", $player, "<-", 1);
  AddDecisionQueue("MZBOUNCE", $player, "-", 1); //Goes the the Owner's hand
}

function MZLastIndex($player, $zone)
{
  switch ($zone) {
    case "MYBANISH":
      $banish = &GetBanish($player);
      return "MYBANISH-" . count($banish) - BanishPieces();
    default:
      return "";
  }
}

function MZSwitchPlayer($zoneStr)
{
  $zoneArr = explode(",", $zoneStr);
  foreach ($zoneArr as &$zone) {
    if (str_starts_with($zone, "MY")) $zone = "THEIR" . substr($zone, 2);
    elseif (str_starts_with($zone, "THEIR")) $zone = "MY" . substr($zone, 5);
  }
  return implode(",", $zoneArr);
}

function GetZoneObject($player,  $zone) {
  global $Stack, $CombatChain, $ChainLinks, $AttackQueue;
  $otherPlayer = 3 - $player;
  if (str_ends_with($zone, "UID"))
    $zone = substr($zone, 0, -3);
  return match($zone) {
    "LAYER" => $Stack,
    "MYDISCARD" => new Discard($player),
    "THEIRDISCARD" => new Discard($otherPlayer),
    "MYBANISH" => new Banish($player),
    "THEIRBANISH" => new Banish($otherPlayer),
    "MYAURAS" => new Auras($player),
    "THEIRAURAS" => new Auras($otherPlayer),
    "MYCHAR" => new PlayerCharacter($player),
    "THEIRCHAR" => new PlayerCharacter($otherPlayer),
    "COMBATCHAIN" => $CombatChain,
    "MYALLY" => new Allies($player),
    "THEIRALLY" => new Allies($otherPlayer),
    "MYITEMS", "ITEMS" => new Items($player),
    "THEIRITEMS" => new Items($otherPlayer),
    "COMBATCHAINLINK", "CC" => $CombatChain,
    "ATTACKQUEUE" => $AttackQueue,
    "MYARS" => new Arsenal($player),
    "THEIRARS" => new Arsenal($otherPlayer),
    default => ""
  };
}

function MZIndexToObject($player, $MZIndex) {
  global $ChainLinks;
  $parts = explode("-", $MZIndex, 3);
  $zone = $parts[0];
  $ind = $parts[1] ?? -1;
  if (!is_numeric($ind)) return CleanTargetToObject($player, $MZIndex);
  if ($zone == "COMBATCHAINATTACKS") { //this zone is wonky, handle separately
    $linkNum = intdiv($ind, ChainLinksPieces());
    return $ChainLinks->GetLink($linkNum)->AttackCard();
  }
  elseif ($zone == "PASTCHAINLINK") {
    $linkInd = $parts[2] ?? -1;
    if ($linkInd == -1) return "";
    return $ChainLinks->GetLink($linkInd)->GetLinkCard($ind);
  }
  $Zone = GetZoneObject($player, $zone);
  return $Zone == "" ? "" : $Zone->Card($ind);
}

function CleanTargetToObject($player, $cleanTarget) {
  if ($cleanTarget === null || $cleanTarget === "" || $cleanTarget === "-") return "";
  $targArr = explode("-", $cleanTarget, 2);
  if ($targArr[0] == "COMBATCHAINATTACKS")
    return MZIndexToObject($player, $cleanTarget);
  $zone = GetZoneObject($player, $targArr[0]);
  $uid = $targArr[1] ?? "-";
  return $zone != "" ? $zone->FindCardUID($uid) : "";
}

function CleanTarget($player, $lastResult) { //converts a target to use unique ids
  global $layers, $CombatChain;
  $targetArr = explode("-", $lastResult, 2);
  $otherPlayer = 3 - $player;
  switch($targetArr[0]) {
    case "LAYER":
      $cleanTarget = "LAYERUID-" . $layers[intval($targetArr[1]) + 6];
      break;
    case "THEIRDISCARD":
      $discard = GetDiscard($otherPlayer);
      $cleanTarget = "THEIRDISCARDUID-" . $discard[$targetArr[1] + 1];
      break;
    case "MYDISCARD":
      $discard = GetDiscard($player);
      $cleanTarget = "MYDISCARDUID-" . $discard[$targetArr[1] + 1];
      break;
    case "THEIRBANISH":
      $BanishCard= new BanishCard($otherPlayer, $targetArr[1]);
      $cleanTarget = "THEIRBANISH-" . $BanishCard->UniqueID();
      break;
    case "MYBANISH":
      $BanishCard= new BanishCard($player, $targetArr[1]);
      $cleanTarget = "MYBANISH-" . $BanishCard->UniqueID();
      break;
    case "THEIRAURAS":
      $auras = GetAuras($otherPlayer);
      $cleanTarget = "THEIRAURASUID-" . $auras[$targetArr[1] + 6];
      break;
    case "MYAURAS":
      $auras = GetAuras($player);
      $cleanTarget = "MYAURASUID-" . $auras[$targetArr[1] + 6];
      break;
    case "MYCHAR":
      $char = GetPlayerCharacter($player);
      $cleanTarget = "MYCHAR-" . ($char[$targetArr[1] + 11] ?? "-");
      break;
    case "THEIRCHAR":
      $char = GetPlayerCharacter($otherPlayer);
      $cleanTarget = "THEIRCHAR-" . ($char[$targetArr[1] + 11] ?? "-");
      break;
    case "COMBATCHAINATTACKS":
    case "PASTCHAINLINK":
      $cleanTarget = $lastResult;
      break;
    case "COMBATCHAIN":
      $cleanTarget = "COMBATCHAIN-" . $CombatChain->AttackCard()->UniqueID();
      break;
    case "MYALLY":
      $allies = GetAllies($player);
      $cleanTarget = "MYALLY-" . $allies[$targetArr[1] + 5];
      break;
    case "THEIRALLY":
      $allies = GetAllies($otherPlayer);
      $cleanTarget = "THEIRALLY-" . $allies[$targetArr[1] + 5];
      break;
    case "MYPERM":
      $permanents = GetPermanents($player);
      $cleanTarget = "MYPERM-" . $permanents[$targetArr[1] + 3];
      break;
    case "COMBATCHAINLINK":
      $cleanTarget = "COMBATCHAINLINK-" . $CombatChain->Card($targetArr[1] ?? 0)->UniqueID();
      break;
    case "MYITEMS":
      $items = GetItems($player);
      $cleanTarget = "MYITEMS-" . $items[$targetArr[1] + 4];
      break;
    case "THEIRITEMS":
      $items = GetItems($otherPlayer);
      $cleanTarget = "THEIRITEMS-" . $items[$targetArr[1] + 4];
      break;
    default:
      $cleanTarget = "";
      break;
  }
  $target = $cleanTarget != "" ? $cleanTarget : $lastResult;
  return $target;
}

function CleanTargetToIndex($player, $target) {
  $targetArr = explode("-", $target, 2);
  $zone = $targetArr[0];
  $uid = $targetArr[1];
  if (is_numeric($uid)) return $target; //it's already an mzindex
  if (str_ends_with($zone, "UID")) $zone = substr($zone, 0, -3);
  $Zone = GetZoneObject($player, $zone);
  if ($Zone == "") return  "";
  $Card = $Zone->FindCardUID($uid);
  if ($Card == "") return "";
  return "$zone-" . $Card->Index();
}

function MultiZoneIndices($player, $parameter) {
  $searches = [];
  foreach (explode("&", $parameter) as $search) { //allow searching for stuff in unusual zones for its type
    $newSearch = $search;
    $conds = explode(":", $search, 2)[1] ?? "";
    if (str_contains($search, "MYALLY")) {
      $newSearch = "MYCHAR:subtype=Ally;$conds&$newSearch";
    }
    if (str_contains($search, "THEIRALLY")) {
      $newSearch = "THEIRCHAR:subtype=Ally;$conds&$newSearch";
    }
    if (str_contains($search, "THEIRCHAR:type=E")) {
      $newSearch = "THEIRITEMS:$conds&$newSearch";
    }
    if (str_contains($search, "MYCHAR:type=E")) {
      $newSearch = "MYITEMS:$conds&$newSearch";
    }
    if (str_contains($search, "MYAURAS")) {
      $newSearch = "MYCHAR:subtype=Aura;$conds&$newSearch";
    }
    if (str_contains($search, "THEIRAURAS")) {
      $newSearch = "THEIRCHAR:subtype=Aura;$conds&$newSearch";
    }
    $searches[] = $newSearch;
  }
  $parameter = implode("&", $searches);
  $rv = SearchMultizone($player, $parameter);
  // deduplicatess
  $rv = implode(",", array_keys(array_flip(explode(",", $rv))));
  return $rv == "" ? "PASS" : $rv;
}

function ChooseAndProcess($player, $search, $context, $cardID, $may=false, $exp_may=false) {
  Await($player, "MultiZoneIndices", search:$search, may:$may, exp_may:$exp_may, subsequent:0);
  Await($player, "ChooseMultizone", context:$context);
  Await($player, $cardID, final:true);
}