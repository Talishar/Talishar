<?php

function BanishCardForPlayer($cardID, $player, $from, $mod = "-", $banishedBy = "", $banisher = "-", $created = false, $uniqueID = "-")
{
  global $mainPlayer, $mainPlayerGamestateStillBuilt, $myBanish, $theirBanish, $mainBanish, $defBanish;
  global $myClassState, $theirClassState, $mainClassState, $defClassState;
  global $myStateBuiltFor, $CS_NumCrouchingTigerCreatedThisTurn, $CS_CardsBanished;
  if (!in_array($player, [1, 2, "1", "2"], true)) {
    WriteLog("Something went wrong when trying to banish a card, please submit a bug report", highlight: true);
    return -1;
  }
  $player = intval($player);
  if (CardNameContains($cardID, "Crouching Tiger", $player) && $from == "-") IncrementClassState($player, $CS_NumCrouchingTigerCreatedThisTurn);
  if ($mainPlayerGamestateStillBuilt) {
    if ($player == $mainPlayer) return BanishCard($mainBanish, $mainClassState, $cardID, $mod, $player, $from, $banishedBy, $banisher, $created, $uniqueID);
    else return BanishCard($defBanish, $defClassState, $cardID, $mod, $player, $from, $banishedBy, $banisher, $created, $uniqueID);
  } else {
    if ($player == $myStateBuiltFor) return BanishCard($myBanish, $myClassState, $cardID, $mod, $player, $from, $banishedBy, $banisher, $created, $uniqueID);
    else return BanishCard($theirBanish, $theirClassState, $cardID, $mod, $player, $from, $banishedBy, $banisher, $created, $uniqueID);
  }
}

function BanishCard(&$banish, &$classState, $cardID, $mod, $player = "", $from = "", $banishedBy = "", $banisher = "-", $created = false, $uniqueID = "-")
{
  global $CS_CardsBanished, $actionPoints, $CS_Num6PowBan, $currentPlayer, $mainPlayer, $CS_NumEarthBanished, $EffectContext, $CS_NumBloodDebtBanished;
  global $CS_Num6PowPutIntoBanish, $ChainLinks;
  $rv = -1;
  if ($player == "") $player = $currentPlayer;
  $otherPlayer = 3 - $player;
  $disruptive = !$created && IsDisruptiveBanish($from, $mod);
  $banisher = in_array($banisher, [1, 2, "1", "2"], true) ? intval($banisher) : $player;
  $character = &GetPlayerCharacter($player);
  $characterID = ShiyanaCharacter($character[0]);
  $amount = 1;
  $isFaceDown = isFaceDownMod($mod);
  AddEvent("BANISH", $player . ":" . ($isFaceDown ? "CardBack" : $cardID));
  if ($from == "ARS" && !$isFaceDown) AddEvent("ARSENALBANISH", $player . ":" . $cardID);
  //Effects that change the modifier
  if ($characterID == "blasmophet_levia_consumed" && $character[1] < 3) {
    AddLayer("TRIGGER", $player, $characterID);
    if ($mod != "INT") $mod = "blasmophet_levia_consumed";
  }
  $Auras1 = new Auras(1);
  $Auras2 = new Auras(2);
  $names = NameOverride($cardID, $player);
  $foundThemis = "";
  if (!$created) {
    foreach (explode(" // ", $names) as $name) {
      $sanitizedName = GamestateSanitize($name);
      if ($foundThemis == "") $foundThemis = $Auras1->SearchAurasForModality($sanitizedName, "blessing_of_themis_yellow");
      if ($foundThemis == "") $foundThemis = $Auras2->SearchAurasForModality($sanitizedName, "blessing_of_themis_yellow");
    }
  }
  //Do effects that change where it goes, or banish it if not
  if (str_contains($from, "DECK") && (SearchCharacterActive($player, "data_doll_mkii") || SearchCurrentTurnEffects("data_doll_mkii-SHIYANA", $player)) && SubtypeContains($cardID, "Item", $player) && CardCost($cardID, $from) <= 2) {
    $character = &GetPlayerCharacter($player);
    AddLayer("TRIGGER", $player, $character[0], $cardID);
  }
  if (HasEphemeral($cardID)) {
    if(SearchCurrentTurnEffects("spreading_mist_blue", $player, true) || SearchCurrentTurnEffects("billowing_mist_blue", $player, true)){
      ++$amount;
    }
  }
  if (HasIncarnate($cardID) && $from == "PLAY") // this counts as dying
    return count($banish);
  if (!TypeContains($cardID, "T", $player)) { //If you banish a token, the token ceases to exist.
    if ($cardID == "fangs_a_lot_blue" && $from == "DISCARD") {
      AddPlayerHand($cardID, $player, $from);
    }
    else {
      $toBanish = str_ends_with($cardID, '_equip') ? GetCardIDBeforeTransform($cardID) : $cardID;
      $rv = count($banish);
      for ($i = 0; $i < $amount; ++$i) {
        $uid = GetUniqueId($cardID, $player);
        $banish[] = $toBanish;
        $banish[] = $mod;
        $banish[] = $uid;
        if ($foundThemis != "")
          AddLayer("TRIGGER", $foundThemis->Player(), $foundThemis->CardID(), $player, "FLIP", $uid);
      }
      if ($amount > 1) $rv += ($amount - 1) * BanishPieces();
      
    }
  }
  $classState[$CS_CardsBanished] += $amount;
  if ($created) {
      $ClassState = new ClassState($player);
      $ClassState->SetCreatedCardsThisTurn($ClassState->CreatedCardsThisTurn() + $amount);
  }
  if (SubtypeContains($cardID, "Ally") && $from == "PLAY") { // this counts as dying
    $BanCard = new BanishCard($player, count($banish) - BanishPieces());
    $Character = new PlayerCharacter($player);
    for ($i = 0; $i < $Character->NumCards(); ++$i) {
      $CharacterCard = $Character->Card($i, true);
      $card = GetClass($CharacterCard->CardID(), $player);
      if ($card != "-") $card->PermanentAddBanishAbility($BanCard->Index(), $CharacterCard->Index(), $from, $uniqueID);
    }
    $Allies = new Allies($player);
    for ($i = 0; $i < $Allies->NumAllies(); ++$i) {
      $AllyCard = $Allies->Card($i, true);
      $card = GetClass($AllyCard->CardID(), $player);
      if ($card != "-") $card->PermanentAddBanishAbility($BanCard->Index(), $AllyCard->Index(), $from, $uniqueID);
    }
    $Auras = new Auras($player);
    for ($i = 0; $i < $Auras->NumAuras(); ++$i) {
      $AuraCard = $Auras->Card($i, true);
      $card = GetClass($AuraCard->CardID(), $player);
      if ($card != "-") $card->PermanentAddBanishAbility($BanCard->Index(), $AuraCard->Index(), $from, $uniqueID);
    }
  }
  if ($isFaceDown) {
    if ($disruptive) LogBanishDisruptionStats($player, $cardID, $banisher, $banish, $rv);
    return $rv;
  }
  //Do additional effects
  $card = GetClass($cardID, $player);
  if ($card != "-") $card->GetBanishedEffect($from, $banisher, $banishedBy);
  if ($cardID == "slithering_shadowpede_red" && ($from == "HAND" || $from == "MYHAND") && $mod != "blasmophet_levia_consumed" && ($mod != "NOFEAR" || $player == $mainPlayer)) $banish[count($banish) - 2] = "TT";
  if ($disruptive) LogBanishDisruptionStats($player, $cardID, $banisher, $banish, $rv);
  if (($mod == "BOOST" || $from == "DECK" || $from ==  "THEIRDECK")
  && (TypeContains($EffectContext, "A", $player) || TypeContains($EffectContext, "AA", $player) || GetAbilityType($EffectContext) != "")) {
    $card = GetClass($cardID, $player);
    if ($card != "-") $card->BackAlleyTrigger();
  }
  if (($mod == "BOOST" && $from == "DECK") && str_starts_with($cardID, 'crankshaft_')) {
    WriteLog(CardLink($cardID, $cardID) . " was banished to pay a boost cost. Put a counter on a Hyper Drive you control.");
    AddLayer("TRIGGER", $player, $cardID);
  }
  $pow = -1;
  if ($from != "CC")
    $pow = ModifiedPowerValue($cardID, $player, $from, source: $banishedBy);
  else {
    for ($i = 0; $i < $ChainLinks->NumLinks(); ++$i) {
      $Link = $ChainLinks->GetLink($i);
      $LinkCard = $Link->FindCardUID($uniqueID);
      if ($LinkCard->Index() != -1)
        $pow = $LinkCard->TotalPower();
    }
  }
  // fallback if the power can't be found
  if ($pow == -1) $pow = ModifiedPowerValue($cardID, $player, $from, source: $banishedBy);
  if ($pow >= 6) {
    if ($classState[$CS_Num6PowBan] == 0 && $player == $mainPlayer && ($characterID == "levia_shadowborn_abomination" || $characterID == "levia") && $character[1] == 2) { // Levia
      WriteLog(CardLink($characterID, $characterID) . " banished a card with 6+ power, and won't lose life from Blood Debt this turn.");
    }
    IncrementClassState($banisher, $CS_Num6PowBan);
    IncrementClassState($player, $CS_Num6PowPutIntoBanish);
    $index = FindCharacterIndex($player, "hooves_of_the_shadowbeast");
    if ($index >= 0 && $player == $mainPlayer && IsCharacterAbilityActive($player, $index, checkGem: true) && SearchLayersForCardID("hooves_of_the_shadowbeast") == -1) {
      AddLayer("TRIGGER", $player, $character[$index]);
    }
  }
  if(TalentContains($cardID, "EARTH", $player)) {
    ++$classState[$CS_NumEarthBanished];
  }
  if (HasBloodDebt($cardID)) {
    IncrementClassState($banisher, $CS_NumBloodDebtBanished);
    $Allies = new Allies($banisher);
    $Blasmo = $Allies->FindCardID("blasmophet_the_insatiable_hunger");
    if ($Blasmo->Index() != -1 && GetClassState($banisher, $CS_NumBloodDebtBanished) == 1)
      WriteLog(CardLink("blasmophet_the_insatiable_hunger") . " has been fed and will stay around this turn. 🥩");
  }
  if (TypeContains($cardID, "E", $player) && ($from == "EQUIP" || $from == "CC")) {
    $charIndex = FindCharacterIndex($player, $cardID);
    if ($charIndex == -1) {
      DestroyCharacter($player, $charIndex, skipDestroy: true);
      CharacterBanishEffect($cardID, $player);
    } else DestroyCharacter($player, $charIndex, wasBanished: true);
  }
  if ($cardID == "nitro_mechanoidc" && $from == "CC") {
    $Items = new Items($player);
    $Item = $Items->FindCard($cardID);
    $Item->Destroy(true);
  }
  if ($from == "DECK" && SearchCurrentTurnEffects("syncopated_heart_pump", $otherPlayer))
    AddLayer("TRIGGER", $otherPlayer, "syncopated_heart_pump");
  $banisher = $banisher == "-" ? $mainPlayer : $banisher;
  if ($banishedBy != "" && $banisher != $player) CheckContracts($banisher, $cardID);
  $rv = BanishByEffect($cardID, $player, $banishedBy, $rv);
  return $rv;
}

function BanishByEffect($cardID, $player, $banisher, &$rv) {
  global $mainPlayer, $CombatChain, $ChainLinks;

  $otherPlayer = 3 - $player;
  $banish = GetBanish($player);
  // $foundHorrors = SearchCurrentTurnEffects("horrors_of_the_past_yellow", $mainPlayer, returnUniqueID:true);
  // $extraText = $foundHorrors != -1 ? $foundHorrors : "-";
  $extraText = GetHorrorsBuff();
  $attackCard = IsResolutionStep() ? $ChainLinks->LastLink()->AttackCard()->ID() : $CombatChain->AttackCard()->ID();
  $banishEffects = [$banisher];
  if ($banisher == $attackCard) $banishEffects[] = $extraText;

  $banishPieces = BanishPieces();
  $banishCount = count($banish);
  foreach ($banishEffects as $banishedBy) {
    $card = GetClass($banishedBy, $otherPlayer);
    if ($card != "-") $card->BanishByEffect($cardID, $player);
    if ($banishedBy == "nasreth_the_soul_harrower" && TalentContains($cardID, "LIGHT", $player)) {
      GainHealth(1, $otherPlayer);
    }
    if ($banishedBy == "persuasive_prognosis_blue" && ($cardType = CardType($cardID)) && (DelimStringContains($cardType, "A") || $cardType == "AA")) {
      GainHealth(1, $otherPlayer);
    }
    if ($banishedBy == "bonds_of_attraction_red" || $banishedBy == "bonds_of_attraction_yellow" || $banishedBy == "bonds_of_attraction_blue" && $banishCount / $banishPieces >= 2) {
      $count = $banishCount - $banishPieces;
      $sourceKey = "Source-" . $attackCard;
      $cardColor = ColorOverride($cardID, $player);
      $pitchSet = [];
      for ($i = $count - 1; $i >= 0; $i--) {
        if ($banish[$i + 1] == $sourceKey) {
          $pitchSet[ColorOverride($banish[$i], $player)] = true;
        }
      }
      if (isset($pitchSet[$cardColor])) {
        GainHealth(1, $otherPlayer);
      }
    }
    if (str_starts_with($banishedBy, 'bonds_of_memory_') && $banishCount / $banishPieces >= 2) {
      $sourceKey = "Source-" . $banishedBy;
      $cardName = CardName($cardID);
      for ($i = $banishCount - 2 * $banishPieces; $i >= 0; $i -= $banishPieces) {
        if ($banish[$i + 1] == $sourceKey && CardName($banish[$i]) == $cardName) {
          GainHealth(1, $otherPlayer);
          break;
        }
      }
    }
    if (str_starts_with($banishedBy, 'desires_of_flesh_') && TypeContains($cardID, "AA", $player)) {
      GainHealth(1, $otherPlayer);
    }
    if (str_starts_with($banishedBy, 'impulsive_desire_') && (TypeContains($cardID, "AR", $player) || TypeContains($cardID, "DR", $player) || TypeContains($cardID, "I", $player))) {
      GainHealth(1, $otherPlayer);
    }
    if (str_starts_with($banishedBy, 'minds_desire_') && TypeContains($cardID, "A", $player)) {
      GainHealth(1, $otherPlayer);
    }
  }
  return $rv;
}

function RemoveBanish($player, $index)
{
  $banish = &GetBanish($player);
  if($index == -1) return "";
  $cardID = $banish[$index];
  array_splice($banish, $index, BanishPieces());
  return $cardID;
}

//When it matters, make it save this off to a different zone
function TurnBanishFaceDown($player, $index)
{
  $banish = &GetBanish($player);
  if (!is_numeric($index)) return false;
  $index = intval($index);
  if (!array_key_exists($index + 1, $banish)) return false;
  $banish[$index + 1] = "DOWN";
  return true;
}

function TurnDiscardFaceDown($player, $index)
{
  $DiscardCard = new DiscardCard(intval($index), $player);
  $DiscardCard->Flip();
}

function NoteDeckPutSource($player, $zone, $index)
{
  if (TakeDeckPutSkip($player, $zone, $index)) return;
  if ($zone == "HAND") {
    $hand = GetHand($player);
    if (!isset($hand[$index])) return;
    $cardID = $hand[$index];
    $id = HandInstanceIDsFor($player)[$index] ?? "-";
  } else {
    $arsenal = GetArsenal($player);
    if (!isset($arsenal[$index])) return;
    $cardID = $arsenal[$index];
    $id = "-";
    $index = intdiv(intval($index), ArsenalPieces());
  }
  $GLOBALS["deckPutSources"][] = ["player" => $player, "zone" => $zone, "index" => intval($index), "id" => $id, "cardID" => $cardID];
}

function SkipNextDeckPutSource($player, $zone, $index)
{
  $GLOBALS["deckPutSkips"][] = "$player:$zone:" . intval($index);
}

function TakeDeckPutSkip($player, $zone, $index)
{
  $key = array_search("$player:$zone:" . intval($index), $GLOBALS["deckPutSkips"] ?? [], true);
  if ($key === false) return false;
  array_splice($GLOBALS["deckPutSkips"], $key, 1);
  return true;
}

// Records where a card is about to be played from, for zones whose slot index
// PlayCard doesn't receive (the card is removed before PlayCard is called).
function NotePlayCardSource($player, $zone, $index)
{
  $GLOBALS["playCardSource"] = ["player" => $player, "zone" => $zone, "index" => intval($index)];
}

// PLAY_CARD and PITCH_CARD events tell the frontend a card moved from a zone
// to the stack or to its owner's pitch zone, so it can fly the card there.
// Value: player:cardID:zone:zoneOwner:slotIndex:handRef:hidden:targetUID
//   zone is HAND, ARS, DECK, BANISH or GY; zoneOwner is whose zone it left.
//   hidden is ALL (face down to everyone), OPP (face down to the zone owner's opponent) or NONE.
//   targetUID is the layer's unique ID (PLAY_CARD) or the pitch card's (PITCH_CARD).

// Where the card came from, as [zone, owner, slotIndex, handRef, hidden], or
// null when nothing moved (an ability of a card that stays in play).
function CardMoveSource($cardID, $player, $from, $index, $facing)
{
  $note = $GLOBALS["playCardSource"] ?? null;
  unset($GLOBALS["playCardSource"]);
  $owner = $player;
  $ref = "-";
  $hidden = "NONE";
  switch ($from) {
    case "HAND":
      $zone = "HAND";
      $hidden = "OPP";
      $ref = HandInstanceIDBeforeRemoval($player, $index, $cardID);
      break;
    case "ARS":
    case "THEIRARS":
      $zone = "ARS";
      if ($from == "THEIRARS") {
        $owner = 3 - $player;
        $index = intdiv(intval($index), ArsenalPieces());
      } else {
        $index = ($note !== null && $note["player"] == $player && $note["zone"] == "ARS") ? $note["index"] : -1;
      }
      if ($facing == "DOWN") $hidden = "OPP";
      break;
    case "DECK":
      $zone = "DECK";
      $hidden = "ALL";
      $index = 0;
      break;
    case "BANISH":
    case "THEIRBANISH":
      $zone = "BANISH";
      if ($from == "THEIRBANISH") $owner = 3 - $player;
      break;
    case "GY":
      if (ActivatedFromGraveyard($cardID)) return null;
      $zone = "GY";
      break;
    default:
      return null;
  }
  return [$zone, $owner, intval($index), $ref, $hidden];
}

function SendCardMoveEvent($type, $cardID, $player, $source, $targetUID)
{
  if ($source === null) return;
  [$zone, $owner, $index, $ref, $hidden] = $source;
  AddEvent($type, "$player:$cardID:$zone:$owner:$index:$ref:$hidden:$targetUID");
}

function SendPlayCardEvent($cardID, $player, $from, $index, $facing, $layerUID)
{
  SendCardMoveEvent("PLAY_CARD", $cardID, $player, CardMoveSource($cardID, $player, $from, $index, $facing), $layerUID);
}

// The card just added to the top of $player's pitch zone came from $from.
// "NOTED" means it was taken by REMOVEMYHAND, which noted where it was.
function SendPitchCardEvent($cardID, $player, $from, $index = -1)
{
  $pitch = GetPitch($player);
  $pitchUID = $pitch[count($pitch) - 1] ?? "-";
  if ($from == "NOTED") {
    $noted = TakeNotedSource($cardID);
    $source = $noted === null
      ? ["HAND", $player, -1, "-", "OPP"]
      : [$noted["zone"], $noted["player"], $noted["index"], $noted["id"], "OPP"];
  } else {
    $source = CardMoveSource($cardID, $player, $from, $index, "UP");
  }
  SendCardMoveEvent("PITCH_CARD", $cardID, $player, $source, $pitchUID);
}

// Takes the source NoteDeckPutSource recorded for $cardID, if any.
function TakeNotedSource($cardID)
{
  foreach ($GLOBALS["deckPutSources"] ?? [] as $i => $source) {
    if ($source["cardID"] !== $cardID) continue;
    array_splice($GLOBALS["deckPutSources"], $i, 1);
    return $source;
  }
  return null;
}

function SendDeckPut($cardID, $deckPlayer, $where)
{
  $source = TakeNotedSource($cardID);
  if ($source === null) return;
  AddEvent("DECK_PUT", $source["player"] . ":" . $source["zone"] . ":" . $source["index"] . ":" . $source["id"] . ":$deckPlayer:$where");
}

function AddBottomDeck($cardID, $player, $from)
{
  $Deck = new Deck($player);
  $Deck->AddBottom($cardID, $from);
}

function AddTopDeck($cardID, $player, $from, $deckIndexModifier = 0)
{
  $Deck = new Deck($player);
  $Deck->AddTop($cardID, $from, $deckIndexModifier);
}

function AddPlayerHand($cardID, $player, $from, $amount = 1, $index=-1, $created=false)
{
  global $CS_NumCrouchingTigerCreatedThisTurn, $EffectContext;
  if (TypeContains($EffectContext, "C", $player) && (PreachModestyActive()) && !str_contains($from, "DISCARD") && !str_contains($from, "BANISH")) {
    WriteLog("🙇 " . CardLink("preach_modesty_red", "preach_modesty_red") . " prevents the creation of " . CardLink($cardID, $cardID));
    return;
  }
  if(TypeContains($cardID, "T", $player)) { // 'T' type indicates the card is a token
    WriteLog(CardLink($cardID, $cardID) . " is a token. So instead of going to hand, it ceases to exist.");
  }
  else {
    $hand = &GetHand($player);
    if (HasEphemeral($cardID)) {
      if(SearchCurrentTurnEffects("spreading_mist_blue", $player, true) || SearchCurrentTurnEffects("billowing_mist_blue", $player, true)){
        ++$amount;
      }
    }     
    if (CardNameContains($cardID, "Crouching Tiger", $player)) IncrementClassState($player, $CS_NumCrouchingTigerCreatedThisTurn, $amount);
    if ($created) {
      $ClassState = new ClassState($player);
      $ClassState->SetCreatedCardsThisTurn($ClassState->CreatedCardsThisTurn() + $amount);
    }
    if ($index == -1) {
      if ($amount == 1) {
        $hand[] = $cardID;
      } else {
        for ($i = 0; $i < $amount; ++$i) {
          $hand[] = $cardID;
        }
      }
    }
    else {
      for ($i = 0; $i < $amount; ++$i) {
        array_splice($hand, $index, 0, $cardID);
      }
      ClearHandCardRemovedNote($player, $index, $cardID);
    }
    if ($from == "CC") {
      $card = GetClass($cardID, $player);
      if ($card != "-") $card->LeavesCombatChainAbility();
    }
  }
}

function RemoveHand($player, $index)
{
  $hand = &GetHand($player);
  if (empty($hand)) return "";
  $cardID = $hand[$index];
  array_splice($hand, $index, HandPieces());
  NoteHandCardRemoved($player, $index, $cardID);
  return $cardID;
}

function RemoveDeck($player, $index)
{
  $deck = &GetDeck($player);
  if (empty($deck)) return "";
  if (!is_numeric($index) || $index < 0) return "";
  $cardID = $deck[$index] ?? "";
  array_splice($deck, (int)$index, DeckPieces());
  return $cardID;
}

//alias for remove graveyard
function RemoveDiscard($player, $index)
{
  return RemoveGraveyard($player, $index);
}

// Resources layout: [0] floating total, [1] total owed while paying,
// [2] floating chi {c} (part of [0]), [3] chi-only part of [1].
function GainResources($amount, $player, $chi = false)
{
  $resources = &GetResources($player);
  $resources[0] += $amount;
  if ($chi) $resources[2] = ($resources[2] ?? 0) + $amount;
}

function GainChi($amount, $player)
{
  GainResources($amount, $player, true);
}

// Adds a pitched card's resources to the pool; Chi cards create {c}.
function GainPitchResources($player, $cardID)
{
  GainResources(PitchValue($cardID), $player, SubtypeContains($cardID, "Chi", $player));
}

// Removes resources from the pool, always spending chi first.
function SpendResources($player, $amount)
{
  $resources = &GetResources($player);
  $amount = max(0, intval($amount));
  $resources[2] = max(0, ($resources[2] ?? 0) - $amount);
  $resources[0] -= $amount;
  if ($resources[0] < 0) $resources[0] = 0;
  if ($resources[2] > $resources[0]) $resources[2] = $resources[0];
}

function FloatingChi($player)
{
  return intval(GetResources($player)[2] ?? 0);
}

// How much chi is still needed for the cost currently being paid.
function ChiOwed($player)
{
  $resources = &GetResources($player);
  return max(0, intval($resources[3] ?? 0) - intval($resources[2] ?? 0));
}

function ClearResourceCost($player)
{
  $resources = &GetResources($player);
  $resources[1] = 0;
  $resources[3] = 0;
}

function AddResourceCost($player, $amount)
{
  $resources = &GetResources($player);
  $resources[1] += $amount;
}

function RemovePitch($player, $index)
{
  $pitch = &GetPitch($player);
  if (!isset($pitch[$index])) {
    return "";
  }
  $cardID = $pitch[$index];
  array_splice($pitch, $index, PitchPieces());
  return $cardID;
}

function AddArsenal($cardID, $player, $from, $facing, $counters = 0, $powerCounters=0)
{
  global $mainPlayer, $EffectContext;
  $arsenal = &GetArsenal($player);
  $character = &GetPlayerCharacter($player);
  $cardSubType = CardSubType($cardID);
  if ($facing == "UP" && $from == "DECK" && $cardSubType == "Arrow" && FindCharacterIndex($player, "sandscour_greatbow") != -1) $counters = 1;

  // cardID, facing, numUses=1, counters, isFrozen="0", uniqueID, numPowerCounters=0
  $arsenal[] = $cardID;
  $arsenal[] = $facing;
  $arsenal[] = 1;
  $arsenal[] = $counters;
  $arsenal[] = "0";
  $arsenal[] = GetUniqueId($cardID, $player);
  $arsenal[] = $powerCounters;
  MarkCodexArsenal($player, $arsenal[count($arsenal) - 2]);
  if ($from == "DECK") AddEvent("ARSENALFROMDECK", $player . ":" . $arsenal[count($arsenal) - 2]);

  $otherPlayer = 3 - $player;
  $effectType = CardType($EffectContext);
  if ($facing == "UP") {
    if ($from == "DECK" && (TypeContains($EffectContext, "A", $player) || TypeContains($EffectContext, "AA", $player) || GetResolvedAbilityType($EffectContext, $from) == "A") || IsStaticType($effectType)) {
      $card = GetClass($cardID, $player);
      if ($card != "-") $card->BackAlleyTrigger();
    }
    if ($from == "DECK" && $cardSubType == "Arrow" && SearchCharacterActive($player, "crows_nest")) {
      AddLayer("TRIGGER", $player, "crows_nest", "-", "-", -1);
    }

    $arsenalCount = count($arsenal);
    $arsenalPieces = ArsenalPieces();
    $index = $arsenalCount - $arsenalPieces;
    $uniqueID = $arsenal[$index + 5];
    $card = GetClass($cardID, $player);
    if ($card != "-") $card->AddArsenalEffect($index);
    switch ($cardID) {
      case "head_shot_red":
      case "head_shot_yellow":
      case "head_shot_blue":
        AddCurrentTurnEffect($cardID, $player, "", $uniqueID);
        break;
      case "ridge_rider_shot_red":
      case "ridge_rider_shot_yellow":
      case "ridge_rider_shot_blue":
        AddLayer("TRIGGER", $player, $cardID);
        break;
      case "spire_sniping_red":
      case "spire_sniping_yellow":
      case "spire_sniping_blue":
        SpireSnipingAbility($player);
        break;
      case "entangling_shot_red":
        $search = (ShouldAutotargetOpponent($player)) ? "THEIRCHAR:type=C" : "THEIRCHAR:type=C&MYCHAR:type=C";
        AddDecisionQueue("MULTIZONEINDICES", $player, $search);
        AddDecisionQueue("SETDQCONTEXT", $player, "Choose a character to tap", 1);
        AddDecisionQueue("CHOOSEMULTIZONE", $player, "<-", 1);
        AddDecisionQueue("ADDTRIGGER", $player, $cardID, 1);
        break;
      case "nettling_shot_red":
        $search = (ShouldAutotargetOpponent($player)) ? "THEIRALLY" : "THEIRALLY&MYALLY";
        AddDecisionQueue("MULTIZONEINDICES", $player, $search);
        AddDecisionQueue("SETDQCONTEXT", $player, "Choose an ally to tap", 1);
        AddDecisionQueue("MAYCHOOSEMULTIZONE", $player, "<-", 1);
        AddDecisionQueue("ADDTRIGGER", $player, $cardID, 1);
        break;
      case "scouting_shot_red":
        LookAtTopCard($player, $cardID, setPlayer:$player);
        break;
      default:
        break;
    }
    return $uniqueID;
  }
  return "-";
}

function ArsenalEndTurn($player)
{
  $arsenal = &GetArsenal($player);
  $arsenalCount = count($arsenal);
  $arsenalPieces = ArsenalPieces();
  for ($i = 0; $i < $arsenalCount; $i += $arsenalPieces) {
    $arsenal[$i + 2] = 1;
  }
}

function SetArsenalFacing($facing, $player)
{
  $arsenal = &GetArsenal($player);
  $arsenalCount = count($arsenal);
  $arsenalPieces = ArsenalPieces();
  for ($i = 0; $i < $arsenalCount; $i += $arsenalPieces) {
    if ($facing == "UP" && $arsenal[$i + 1] != "UP") {
      $arsenal[$i + 1] = "UP";
      $cardID = $arsenal[$i];
      AddEvent("TURNARSENALFACEUP", $player . ":" . $cardID);
      ArsenalTurnFaceUpAbility($cardID, $player);
      $uniqueID = $arsenal[$i + 5];
      return $uniqueID;
    }
  }
  return "";
}

function ArsenalTurnFaceUpAbility($cardID, $player)
{
  switch ($cardID) {
    case "spire_sniping_red":
    case "spire_sniping_yellow":
    case "spire_sniping_blue":
      SpireSnipingAbility($player);
      break;
    default:
      break;
  }
}

function RemoveArsenal($player, $index)
{
  $arsenal = &GetArsenal($player);
  if (count($arsenal) == 0) return "";
  $cardID = $arsenal[$index];
  array_splice($arsenal, $index, ArsenalPieces());
  return $cardID;
}

function DestroyArsenal($player, $index = -1, $effectController = "", $allArsenal = true)
{
  $arsenal = &GetArsenal($player);
  $cardIDArr = [];
  $arsenalPieces = ArsenalPieces();
  for ($i = count($arsenal) - $arsenalPieces; $i >= 0; $i -= $arsenalPieces) {
    if ($index > -1 && $index != $i) continue;
    $cardIDArr[] = $arsenal[$i];
    LogArsenalDisruptionStats($player, $arsenal[$i], $arsenal[$i + 5] ?? "-", $effectController);
    WriteLog(CardLink($arsenal[$i], $arsenal[$i]) . " was destroyed from the arsenal");
    AddGraveyard($arsenal[$i], $player, "ARS", $effectController);
    RemoveArsenal($player, $i);
  }
  $cardIDs = implode(",", $cardIDArr);
  if ($allArsenal) $arsenal = [];
  else $arsenal = array_values($arsenal);

  return $cardIDs;
}

function AddSoul($cardID, $player, $from, $isMainPhase = true)
{
  global $mainPlayer, $mainPlayerGamestateStillBuilt, $combatChain;
  global $mySoul, $theirSoul, $mainSoul, $defSoul;
  AddEvent("SOUL", $player . ":" . $cardID);
  global $CS_NumAddedToSoul, $CS_NumYellowPutSoul;
  global $myStateBuiltFor;
  if ($cardID == "spirit_of_eirina_yellow") {
    WriteLog("📿The spirit of Eirina is inside you, always.");
    PutItemIntoPlayForPlayer($cardID, $player);
  } else {
    if ($mainPlayerGamestateStillBuilt) {
      if ($player == $mainPlayer) AddSpecificSoul($cardID, $mainSoul, $from);
      else AddSpecificSoul($cardID, $defSoul, $from);
    } else {
      if ($player == $myStateBuiltFor) AddSpecificSoul($cardID, $mySoul, $from);
      else AddSpecificSoul($cardID, $theirSoul, $from);
    }
    IncrementClassState($player, $CS_NumAddedToSoul);
    if (ColorContains($cardID, 2, $player)) IncrementClassState($player, $CS_NumYellowPutSoul);
    if ($isMainPhase && str_contains(NameOverride($cardID, $player), "Herald") && (SearchCharacterActive($player, "prism_awakener_of_sol") || SearchCharacterActive($player, "prism_advent_of_thrones"))) {
      $char = GetPlayerCharacter($player);
      if ($from != "CC") {
        AddLayer("TRIGGER", $player, $char[0]);
      } elseif (CardNameContains($combatChain[0], "Herald", $player, true)) {
        AddLayer("TRIGGER", $player, $char[0]);
      }
    }
    if ($player == $mainPlayer)
      if (SearchCharacterAlive($player, "empyrean_rapture") && !SearchCurrentTurnEffects("empyrean_rapture", $player) && CardNameContains($cardID, "Herald", $player, true)) AddCurrentTurnEffect("empyrean_rapture", $player);
    $Auras = new Auras($player);
    $numAuras = $Auras->NumAuras();
    for ($i = 0; $i < $numAuras; ++$i) {
      $card = GetClass($Auras->Card($i, true)->CardID(), $player);
      if ($card != "-") $card->PermanentAddSoulAbility();
    }
  }
  
}

function AddSpecificSoul($cardID, &$soul, $from)
{
  $soul[] = $cardID;
}

function BanishFromSoul($player, $index = 0)
{
  global $mainPlayer, $mainPlayerGamestateStillBuilt;
  global $mySoul, $theirSoul, $mainSoul, $defSoul;
  global $myStateBuiltFor;
  global $combatChainState; 
  global $CCS_SoulBanishedThisChain;
  if ($mainPlayerGamestateStillBuilt) {
    if ($player == $mainPlayer) BanishFromSpecificSoul($mainSoul, $player, $index);
    else BanishFromSpecificSoul($defSoul, $player, $index);
  } else {
    if ($player == $myStateBuiltFor) BanishFromSpecificSoul($mySoul, $player, $index);
    else BanishFromSpecificSoul($theirSoul, $player, $index);
  }
  if ($player == $mainPlayer) {
    IncrementCombatChainState($CCS_SoulBanishedThisChain);
  }
}

function BanishFromSpecificSoul(&$soul, $player, $index = 0)
{
  if (count($soul) == 0) return;
  $cardID = RemoveSoul($player, $index);
  BanishCardForPlayer($cardID, $player, "SOUL", "SOUL");
}

function RemoveSoul($player, $index)
{
  if ($index != -1) {
    $soul = &GetSoul($player);
    $cardID = $soul[$index];
    array_splice($soul, $index, 1);
    $Hero = new CharacterCard(0, $player);
    if ($Hero->CardID() == "teklovossen_the_mechropotent") {
      // teklo's soul is also tracked as subcards
      $Hero->RemoveSubcard($cardID);
    }
    return $cardID;
  }
  else {
    WriteLog("Something went wrong when trying to remove a card from soul, please submit a bug report.", highlight: true);
    return "";
  }
}

function EffectArcaneBonus($source, $effectInd)
{
  $idArr = explode(",", $source);
  $source = $idArr[0];
  $card = GetClass($source, 0);
  if ($card != "-") return $card->CardEffectArcaneBonus($effectInd);
  return 0;
}

function AssignEffectToCard($cardID, $player, $from, $switch=false) {
  global $CurrentTurnEffects, $Stack, $CombatChain;
  $numEffects = $CurrentTurnEffects->NumEffects();
  $uniqueID = "-";
  if ($switch)
    $uniqueID = $CombatChain->AttackCard()->UniqueID();
  else {
    $TopLayer = $Stack->TopLayer($cardID);
    $uniqueID = IsActivated($cardID, $from) ? $TopLayer->UniqueID() : $TopLayer->LayerUniqueID();
  }
  for ($i = $numEffects - 1; $i >= 0; --$i) {
    $Effect = $CurrentTurnEffects->Effect($i, true);
    if ($Effect->PlayerID() != $player) continue;
    $appliesToUniqueID = $Effect->AppliestoUniqueID();
    if ($appliesToUniqueID != -1 && $appliesToUniqueID != "MISSED") continue;
    $card = GetClass($Effect->EffectID(), $player);
    if ($card != "-") $card->AssignEffectToCard($cardID, $Effect->Index(), $from, $uniqueID);
  }
}

function ConsumeArcaneBonus($player, $noRemove = false)
{
  global $currentTurnEffects, $CS_ResolvingLayerUniqueID;
  $uniqueID = GetClassState($player, $CS_ResolvingLayerUniqueID);
  $totalBonus = 0;
  $activeArcaneCompliance = -1;
  $currentTurnEffectsPieces = CurrentTurnEffectsPieces();
  $currentTurnEffectsCount = count($currentTurnEffects);

  for ($i = $currentTurnEffectsCount - $currentTurnEffectsPieces; $i >= 0; $i -= $currentTurnEffectsPieces) {
    if ($currentTurnEffects[$i] == "arcane_compliance_blue" && $currentTurnEffects[$i+2] == $uniqueID) $activeArcaneCompliance = $i;
  }

  for ($i = $currentTurnEffectsCount - $currentTurnEffectsPieces; $i >= 0; $i -= $currentTurnEffectsPieces) {
    $remove = 0;
    if ($currentTurnEffects[$i + 1] == $player && ($currentTurnEffects[$i + 2] == $uniqueID || DelimStringContains($uniqueID, "MELD", true))) {
      $bonus = EffectArcaneBonus($currentTurnEffects[$i], $i);
      if ($bonus > 0) {
        if ($activeArcaneCompliance == -1) $totalBonus += $bonus;
        if (!$noRemove) $remove = 1;
      }
    }
    if (!$noRemove && $currentTurnEffects[$i] == "arcane_compliance_blue" && $currentTurnEffects[$i+2] == $uniqueID) $remove = 1;
    if ($remove == 1) RemoveCurrentTurnEffect($i);
  }
  return $totalBonus;
}

function ConsumeDamagePrevention($player)
{
  global $CS_NextDamagePrevented;
  $prevention = GetClassState($player, $CS_NextDamagePrevented);
  SetClassState($player, $CS_NextDamagePrevented, 0);
  return $prevention;
}

function IncrementClassState($player, $piece, $amount = 1)
{
  SetClassState($player, $piece, (intval(GetClassState($player, $piece)) + intval($amount)));
}

function AppendClassState($player, $piece, $value)
{
  $currentState = GetClassState($player, $piece);
  if ($currentState == "-") $currentState = "";
  if ($currentState != "") $currentState .= ",";
  $currentState .= $value;
  SetClassState($player, $piece, $currentState);
}

function SetClassState($player, $piece, $value)
{
  global $mainPlayer, $mainPlayerGamestateStillBuilt;
  global $myClassState, $theirClassState, $mainClassState, $defClassState;
  global $myStateBuiltFor;
  if ($mainPlayerGamestateStillBuilt) {
    if ($player == $mainPlayer) {
      if (!isset($mainClassState[$piece]) && IsReplay()) return; //avoid an error
      $mainClassState[$piece] = $value;
    }
    else {
      if (!isset($defClassState[$piece]) && IsReplay()) return; //avoid an error
      $defClassState[$piece] = $value;
    }
  } else {
    if ($player == $myStateBuiltFor) {
      if (!isset($myClassState[$piece]) && IsReplay()) return; //avoid an error
      $myClassState[$piece] = $value;
    }
    else {
      if (!isset($theirClassState[$piece]) && IsReplay()) return; //avoid an error
      $theirClassState[$piece] = $value;
    }
  }
}

function IncrementCombatChainState($piece, $amount=1) {
  if (GetCombatChainState($piece) != "")
    SetCombatChainState($piece, GetCombatChainState($piece) + $amount);
}

function AppendCombatChainState($piece, $value) {
  if (GetCombatChainState($piece) != "")
    SetCombatChainState($piece, GetCombatChainState($piece) . $value);
}

function SetCombatChainState($piece, $value) {
  global $combatChainState;
  if (!isset($combatChainState[$piece]) && IsReplay()) return; //avoid an error
  $combatChainState[$piece] = $value;
}

function AddCharacterEffect($player, $index, $effect)
{
  global $mainPlayer, $mainPlayerGamestateStillBuilt;
  global $myCharacterEffects, $theirCharacterEffects, $mainCharacterEffects, $defCharacterEffects;
  global $myStateBuiltFor;
  if ($mainPlayerGamestateStillBuilt) {
    if ($player == $mainPlayer) {
      $mainCharacterEffects[] = $index;
      $mainCharacterEffects[] = $effect;
    } else {
      $defCharacterEffects[] = $index;
      $defCharacterEffects[] = $effect;
    }
  } else {
    if ($player == $myStateBuiltFor) {
      $myCharacterEffects[] = $index;
      $myCharacterEffects[] = $effect;
    } else {
      $theirCharacterEffects[] = $index;
      $theirCharacterEffects[] = $effect;
    }
  }
}

function AddGraveyard($cardID, $player, $from, $effectController = "", $cardController = "", $additionalCosts = "-", $uniqueID = "-")
{
  global $mainPlayer, $mainPlayerGamestateStillBuilt, $CS_NumAllyPutInGraveyard;
  global $myDiscard, $theirDiscard, $mainDiscard, $defDiscard, $CurrentTurnEffects;
  global $myStateBuiltFor, $CS_CardsEnteredGY, $EffectContext, $CS_NumInstantsPutInGrave, $Stack;
  if (str_contains($from, "DECK") && (TypeContains($EffectContext, "A", $player) || TypeContains($EffectContext, "AA", $player) || TypeContains($EffectContext, "E", $player))) {
    $card = GetClass($cardID, $player);
    if ($card != "-") $card->BackAlleyTrigger();
  }
  if ($uniqueID != "-" && $CurrentTurnEffects->FindSpecificEffect("under_the_trap_door_blue", $uniqueID)->Index() != -1) {
    BanishCardForPlayer($cardID, $player, $from, banisher:$effectController, uniqueID:$uniqueID);
    return;
  }
  $char = GetPlayerCharacter($player);
  $hero = $char[0];
  if (!SearchCurrentTurnEffects($hero, $player) && ColorContains($cardID, 3, $player) && ($hero == "gravy_bones_shipwrecked_looter" || $hero == "gravy_bones")) {
    AddCurrentTurnEffect($hero, $player);
  }
  if (TypeContains($cardID, "I", $player, from:$from)) {
    // 3.0.7a, meld cards aren't instants put into the grave if they are played unless melded
    if ($additionalCosts == "-" || !HasMeld($cardID) || !IsMeldActionName($additionalCosts))
      IncrementClassState($player, $CS_NumInstantsPutInGrave);
  }
  // Code for equipped evos+ going to GY, then Scrapped and it makes them unplayable.
  // this may not be required anymore
  if ($from == "CHAR" && str_ends_with($cardID, '_equip')) {
    $cardID = GetCardIDBeforeTransform($cardID);
  }
  if (HasEphemeral($cardID) || TypeContains($cardID, "T", $player) || $cardID == "goldfin_harpoon_yellow" || (HasIncarnate($cardID) && str_contains($from, "PLAY"))) return;
  if (SubtypeContains($cardID, "Ally", $player)) {
    IncrementClassState($player, $CS_NumAllyPutInGraveyard);
  }
  if (SubtypeContains($cardID, "Zombie", $player) && SearchCurrentTurnEffects("drop_dead_bodice", $player))
    AddLayer("TRIGGER", $player, "drop_dead_bodice");
  $card = GetClass($cardID, $player);
  $ret = false;
  if ($card != "-") $ret = $card->AddGraveyardEffect($from, $effectController, $cardController);
  if ($ret) return;
  switch ($cardID) {
    case "mark_of_the_beast_yellow":
      if ($cardController == "" || $player == $cardController) // only if it goes to *your* graveyard
        BanishCardForPlayer($cardID, $player, $from, "NA", uniqueID:$uniqueID);
      return;
    case "beast_within_yellow":
      if ($from != "CC" && $from != "COMBATCHAINLINK") AddLayer("TRIGGER", $player, $cardID);
      break;
    case "drone_of_brutality_red":
    case "drone_of_brutality_yellow":
    case "drone_of_brutality_blue":
      AddBottomDeck($cardID, $player, $from);
      return;
    case "nasty_surprise_blue":
      if ($effectController != $player && $from != "CC") AddLayer("TRIGGER", $player, $cardID);
      break;
    case "fiddlers_green_red": case "fiddlers_green_yellow": case "fiddlers_green_blue":
    case "sirens_of_safe_harbor_red": case "sirens_of_safe_harbor_yellow": case "sirens_of_safe_harbor_blue":
      if ($cardController == "" || $player == $cardController) // only if it goes to *your* graveyard
        AddLayer("TRIGGER", $player, $cardID);
      break;
    case "sea_legs_yellow": case "fools_gold_yellow":
      if(str_contains($from, "HAND")) {
        AddLayer("TRIGGER", $player, $cardID);
      }
    default:
      break;
  }
  // $mods = (HasWateryGrave($cardID) && $from == "PLAY") ? "DOWN" : "-";
  $mods = "-";
  IncrementClassState($player, $CS_CardsEnteredGY);
  if ($mainPlayerGamestateStillBuilt) {
    if ($player == $mainPlayer) AddSpecificGraveyard($cardID, $mainDiscard, $from, $mods);
    else AddSpecificGraveyard($cardID, $defDiscard, $from, $mods);
  } else {
    if ($player == $myStateBuiltFor) AddSpecificGraveyard($cardID, $myDiscard, $from, $mods);
    else AddSpecificGraveyard($cardID, $theirDiscard, $from, $mods);
  }
  $grave = GetDiscard($player);
  $graveLastIndex = count($grave) - DiscardPieces() + 1;
  $DisCard = new DiscardCard(count($grave) - DiscardPieces(), $player);
  if ((HasWateryGrave($cardID) && $from == "PLAY") || ($cardID == "beneath_the_surface_yellow" && $from == "CC")) {
    AddLayer("TRIGGER", $player, "WATERYGRAVE", target:$DisCard->UniqueID());
  }
  // "dies" triggers belong to whoever controlled the permanent, which isn't always the graveyard's owner
  $hookPlayer = ($cardController != "" && str_contains($from, "PLAY")) ? $cardController : $player;
  $hookFrom = $from == "THEIRPLAY" ? "PLAY" : $from;
  $Character = new PlayerCharacter($hookPlayer);
  for ($i = 0; $i < $Character->NumCards(); ++$i) {
    $CharacterCard = $Character->Card($i, true);
    $card = GetClass($CharacterCard->CardID(), $hookPlayer);
    if ($card != "-") $card->PermanentAddGraveyardAbility($DisCard->Index(), $CharacterCard->Index(), $hookFrom, $uniqueID, $player);
  }
  $Allies = new Allies($hookPlayer);
  for ($i = 0; $i < $Allies->NumAllies(); ++$i) {
    $AllyCard = $Allies->Card($i, true);
    $card = GetClass($AllyCard->CardID(), $hookPlayer);
    if ($card != "-") $card->PermanentAddGraveyardAbility($DisCard->Index(), $AllyCard->Index(), $hookFrom, $uniqueID, $player);
  }
  $Auras = new Auras($hookPlayer);
  for ($i = 0; $i < $Auras->NumAuras(); ++$i) {
    $AuraCard = $Auras->Card($i, true);
    $card = GetClass($AuraCard->CardID(), $hookPlayer);
    if ($card != "-") $card->PermanentAddGraveyardAbility($DisCard->Index(), $AuraCard->Index(), $hookFrom, $uniqueID, $player);
  }
  
  return $grave[$graveLastIndex];
}

function RemoveGraveyard($player, $index, $resetGraveyard=true)
{
  $discard = &GetDiscard($player);
  $cardID = "";
  if (isset($discard[$index])) {
    $cardID = $discard[$index];
    $count = CountAura("sigil_of_gravespawning_blue", $player);
    if($count > 0) {
      for($i = 0; $i < $count; ++$i) {
        SetArcaneTarget($player, "sigil_of_gravespawning_blue", 0);
        AddDecisionQueue("SHOWSELECTEDTARGET", $player, "<-", 1);
        AddDecisionQueue("ADDTRIGGER", $player, "sigil_of_gravespawning_blue", 1);
      }
    }
    if ($resetGraveyard) {
      array_splice($discard, $index, DiscardPieces());
    } else {
      $discardPieces = DiscardPieces();
      for ($i = $discardPieces - 1; $i >= 0; --$i) {
        unset($discard[$index + $i]);
      }
    }
  }
  return $cardID;
}

function SearchCharacterAddUses($player, $uses, $type = "", $subtype = "")
{
  $character = &GetPlayerCharacter($player);
  $countCharacter = count($character);
  $characterPieces = CharacterPieces();
  for ($i = 0; $i < $countCharacter; $i += $characterPieces) {
    if ($character[$i + 1] != 0 && ($type == "" || CardType($character[$i]) == $type) && ($subtype == "" || $subtype == CardSubtype($character[$i]))) {
      $character[$i + 1] = 2;
      $character[$i + 5] += $uses;
    }
  }
}

function SearchCharacterAddEffect($player, $effect, $type = "", $subtype = "")
{
  $character = &GetPlayerCharacter($player);
  $countCharacter = count($character);
  $characterPieces = CharacterPieces();
  for ($i = 0; $i < $countCharacter; $i += $characterPieces) {
    if ($character[$i + 1] != 0 && ($type == "" || CardType($character[$i]) == $type) && ($subtype == "" || $subtype == CardSubtype($character[$i]))) {
      AddCharacterEffect($player, $i, $effect);
    }
  }
}

function RemoveCharacterEffects($player, $index, $effect)
{
  $effects = &GetCharacterEffects($player);
  $characterEffectPieces = CharacterEffectPieces();
  for ($i = count($effects) - $characterEffectPieces; $i >= 0; $i -= $characterEffectPieces) {
    if ($effects[$i] == $index && $effects[$i + 1] == $effect) {
      array_splice($effects, $i, $characterEffectPieces);
    }
  }
  return false;
}

function AddSpecificGraveyard($cardID, &$graveyard, $from, $mods="-")
{
  $graveyard[] = $cardID;
  $graveyard[] = GetUniqueId();
  $graveyard[] = $mods;
}

function NegateLayer($MZIndex, $goesWhere = "GY")
{
  global $layers;
  $params = explode("-", $MZIndex, 2);
  $index = filter_var($params[1] ?? null, FILTER_VALIDATE_INT);
  $layerPieces = LayerPieces();
  if ($index === false || $index < 0 || $index % $layerPieces != 0 || $index + $layerPieces > count($layers)) return;
  $cardID = $layers[$index];
  $player = $layers[$index + 1];
  if (!in_array($player, [1, 2, "1", "2"], true)) return;
  $player = intval($player);
  $otherPlayer = 3 - $player;
  array_splice($layers, $index, $layerPieces);
  if ($goesWhere != "-") {
    ResolveGoesWhere($goesWhere, $cardID, $player, "LAYER", $otherPlayer);
  }
}

function AddAdditionalCost($player, $value)
{
  global $CS_AdditionalCosts;
  AppendClassState($player, $CS_AdditionalCosts, $value);
}

function ClearAdditionalCosts($player)
{
  global $CS_AdditionalCosts;
  SetClassState($player, $CS_AdditionalCosts, "-");
}

function FaceDownArsenalBotDeck($player)
{
  if (ArsenalHasFaceDownCard($player)) {
    AddDecisionQueue("FINDINDICES", $player, "ARSENALDOWN");
    AddDecisionQueue("CHOOSEARSENAL", $player, "<-", 1);
    AddDecisionQueue("REMOVEARSENAL", $player, "-", 1);
    AddDecisionQueue("ADDBOTDECK", $player, "-", 1);
  }
}

function RemoveInventory($player, $index)
{
  $index = intval($index);
  $inventory = &GetInventory($player);
  $cardID = $inventory[$index];
  array_splice($inventory, $index, InventoryPieces());
  return $cardID;
}

function IsAltCard($cardID)
{
  switch ($cardID) {
    case "the_librarian":
    case "minerva_themis":
    case "lady_barthimont":
    case "lord_sutcliffe":
    case "the_hand_that_pulls_the_strings":
      return true;
  }
  return false;
}

function MaySearchDeck($player, $search, $dest, $isReveal=1, $mod="-", $context="", $may=true) {
  if ($isReveal & !CanRevealCards($player)) return false;
  if ($context != "") AddDecisionQueue("SETDQCONTEXT", $player, $context);
  if ($may) AddDecisionQueue("BUTTONINPUT", $player, "Search,No_search");
  else AddDecisionQueue("PASSPARAMETER", $player, "Search");
  AddDecisionQueue("MAYSEARCHDECK", $player, "$search,$dest,$isReveal,$mod", 1);
  return true;
}
