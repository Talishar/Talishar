<?php

require_once "CoreLibraries.php";

$isReactFE = false;

//0 Card number = card ID (e.g. heart_of_fyendal_blue = Heart of Fyendal)
//1 action = (ProcessInput mode)
//2 overlay = 0 is none, 1 is grayed out/disabled
//3 borderColor = Border Color
//4 Counters = number of counters
//5 actionDataOverride = The value to give to ProcessInput
//6 lifeCounters = Number of life counters
//7 defCounters = Number of defense counters
//8 powerCounters = Number of power counters
//9 controller = Player that controls it
//10 type = card type
//11 sType = card subtype
//12 restriction = something preventing the card from being played (or "" if nothing)
//13 isBroken = 1 if card is destroyed
//14 onChain = 1 if card is on combat chain (mostly for equipment)
//15 isFrozen = 1 if frozen
//16 shows gem = (0, 1, 2) (0 off, 1 active, 2 inactive)
function JSONRenderedCard(
  $cardNumber,
  $action = NULL,
  $overlay = NULL,
  $borderColor = NULL,
  $counters = NULL, // deprecated
  $actionDataOverride = NULL,
  $lifeCounters = NULL, // deprecated
  $defCounters = NULL, // deprecated
  $powerCounters = NULL, // deprecated
  $controller = NULL,
  $type = NULL,
  $sType = NULL,
  $restriction = NULL,
  $isBroken = NULL,
  $onChain = NULL,
  $isFrozen = NULL,
  $gem = NULL,
  $countersMap = NULL, // object containing named counters, allocated only when needed
  $label = NULL,
  $facing = NULL,
  $numUses = NULL,
  $subcard = NULL,
  //Fancy counters
  $steamCounters = NULL,
  $energyCounters = NULL,
  $hauntCounters = NULL,
  $verseCounters = NULL,
  $doomCounters = NULL,
  $lessonCounters = NULL,
  $rustCounters = NULL,
  $flowCounters = NULL,
  $frostCounters = NULL,
  $balanceCounters = NULL,
  $goldCounters = NULL,
  $bindCounters = NULL,
  $stainCounters = NULL,
  $stormCounters = NULL,
  $suspenseCounters = NULL,
  $sandCounters = NULL,
  // ---------------
  $lightningPlayed = NULL,
  $showAmpAmount = false,
  $wateryGraveIcon = false,
  $marked = NULL,
  $tapped = NULL,
  $uniqueID = NULL,
  $isOpponent = NULL,
  $holoCounters = NULL,
  $slot = NULL,
  $hasBoundAura = NULL,
  $goAgain = NULL,
  $blockValue = NULL,
  $powerValue = NULL
) {
  if ($cardNumber === null) $cardNumber = ""; elseif (str_contains($cardNumber, "BLIND")) $cardNumber = substr($cardNumber, 0, -6);
  global $playerID, $CS_NumLightningPlayed, $isReplay;

  // Null coalescing avoids a long comparison chain on the common no-counter
  // path. !== null deliberately treats supplied 0/false values as data.
  $hasCounterData = ($countersMap
    ?? $counters
    ?? $lifeCounters
    ?? $defCounters
    ?? $powerCounters
    ?? $steamCounters
    ?? $energyCounters
    ?? $hauntCounters
    ?? $verseCounters
    ?? $doomCounters
    ?? $lessonCounters
    ?? $rustCounters
    ?? $flowCounters
    ?? $frostCounters
    ?? $balanceCounters
    ?? $bindCounters
    ?? $stainCounters
    ?? $stormCounters
    ?? $goldCounters
    ?? $suspenseCounters
    ?? $sandCounters) !== null
    || $wateryGraveIcon != null;
  if ($hasCounterData) {
    $counters = isset($countersMap->counters) ? $countersMap->counters : $counters;
    if($counters != NULL) {
      $countersMap ??= new stdClass();
      $countersMap->counters = $counters;
    }

    $lifeCounters = isset($countersMap->life) ? $countersMap->life : $lifeCounters;
    if($lifeCounters != NULL) {
      $countersMap ??= new stdClass();
      $countersMap->life = $lifeCounters;
    }

    $defCounters = isset($countersMap->defense) ? $countersMap->defense : $defCounters;
    if($defCounters != NULL) {
      $countersMap ??= new stdClass();
      $countersMap->defense = $defCounters;
    }

    $powerCounters = isset($countersMap->attack) ? $countersMap->attack : $powerCounters;
    if($powerCounters != NULL) {
      $countersMap ??= new stdClass();
      $countersMap->attack = $powerCounters;
    }

    $steamCounters = isset($countersMap->steam) ? $countersMap->steam : $steamCounters;
    if($steamCounters != NULL) {
      $countersMap ??= new stdClass();
      $countersMap->steam = $steamCounters;
    }

    $energyCounters = isset($countersMap->energy) ? $countersMap->energy : $energyCounters;
    if($energyCounters != NULL) {
      $countersMap ??= new stdClass();
      $countersMap->energy = $energyCounters;
    }

    $hauntCounters = isset($countersMap->haunt) ? $countersMap->haunt : $hauntCounters;
    if($hauntCounters != NULL) {
      $countersMap ??= new stdClass();
      $countersMap->haunt = $hauntCounters;
    }

    $verseCounters = isset($countersMap->verse) ? $countersMap->verse : $verseCounters;
    if($verseCounters != NULL) {
      $countersMap ??= new stdClass();
      $countersMap->verse = $verseCounters;
    }

    $doomCounters = isset($countersMap->doom) ? $countersMap->doom : $doomCounters;
    if($doomCounters != NULL) {
      $countersMap ??= new stdClass();
      $countersMap->doom = $doomCounters;
    }

    $lessonCounters = isset($countersMap->lesson) ? $countersMap->lesson : $lessonCounters;
    if($lessonCounters != NULL) {
      $countersMap ??= new stdClass();
      $countersMap->lesson = $lessonCounters;
    }

    $rustCounters = isset($countersMap->rust) ? $countersMap->rust : $rustCounters;
    if($rustCounters != NULL) {
      $countersMap ??= new stdClass();
      $countersMap->rust = $rustCounters;
    }

    $flowCounters = isset($countersMap->flow) ? $countersMap->flow : $flowCounters;
    if($flowCounters != NULL) {
      $countersMap ??= new stdClass();
      $countersMap->flow = $flowCounters;
    }

    $frostCounters = isset($countersMap->frost) ? $countersMap->frost : $frostCounters;
    if($frostCounters != NULL) {
      $countersMap ??= new stdClass();
      $countersMap->frost = $frostCounters;
    }

    $balanceCounters = isset($countersMap->balance) ? $countersMap->balance : $balanceCounters;
    if($balanceCounters != NULL) {
      $countersMap ??= new stdClass();
      $countersMap->balance = $balanceCounters;
    }

    $bindCounters = isset($countersMap->bind) ? $countersMap->bind : $bindCounters;
    if($bindCounters != NULL) {
      $countersMap ??= new stdClass();
      $countersMap->bind = $bindCounters;
    }

    $stainCounters = isset($countersMap->stain) ? $countersMap->stain : $stainCounters;
    if($stainCounters != NULL) {
      $countersMap ??= new stdClass();
      $countersMap->stain = $stainCounters;
    }

    $stormCounters = isset($countersMap->storm) ? $countersMap->storm : $stormCounters;
    if($stormCounters != NULL) {
      $countersMap ??= new stdClass();
      $countersMap->storm = $stormCounters;
    }

    $goldCounters = isset($countersMap->gold) ? $countersMap->gold : $goldCounters;
    if($goldCounters != NULL) {
      $countersMap ??= new stdClass();
      $countersMap->gold = $goldCounters;
    }

    $suspenseCounters = isset($countersMap->suspense) ? $countersMap->suspense : $suspenseCounters;
    if($suspenseCounters != NULL) {
      $countersMap ??= new stdClass();
      $countersMap->suspense = $suspenseCounters;
    }

    $sandCounters = isset($countersMap->sand) ? $countersMap->sand : $sandCounters;
    if($sandCounters != NULL) {
      $countersMap ??= new stdClass();
      $countersMap->sand = $sandCounters;
    }

    $wateryGraveIcon = isset($countersMap->wateryGrave) ? $countersMap->wateryGrave : $wateryGraveIcon;
    if($wateryGraveIcon != NULL) {
      $countersMap ??= new stdClass();
      $countersMap->wateryGrave = $wateryGraveIcon;
    }
  }

  if(isset($countersMap->counters) && $countersMap->counters > 0) {
    $class = CardClass($cardNumber);
    $type = CardType($cardNumber);
    $subtype = CardSubType($cardNumber);
    if ($class == "MECHANOLOGIST" && (str_contains($subtype, "Item") || str_contains($type, "W"))) {
      $countersMap->steam = $countersMap->counters;
      $countersMap->counters = 0;
    } 
    else if(IsEnergyCounters($cardNumber)){
      $countersMap->energy = $countersMap->counters;
      $countersMap->counters = 0;
    } 
    else if(HasHauntCounters($cardNumber)){
      $countersMap->haunt = $countersMap->counters;
      $countersMap->counters = 0;
    } 
    else if(HasVerseCounters($cardNumber)){
      $countersMap->verse = $countersMap->counters;
      $countersMap->counters = 0;
    } 
    else if(HasDoomCounters($cardNumber)) {
      $countersMap->doom = $countersMap->counters;
      $countersMap->counters = 0;
    }
    else if ($type == "M") {
      $countersMap->lesson = $countersMap->counters;
      $countersMap->counters = 0;
    } 
    else if(HasRustCounters($cardNumber)) {
      $countersMap->rust = $countersMap->counters;
      $countersMap->counters = 0;
    }
    else if(HasFlowCounters($cardNumber)) {
      $countersMap->flow = $countersMap->counters;
      $countersMap->counters = 0;
    }
    else if(HasFrostCounters($cardNumber)) {
      $countersMap->frost = $countersMap->counters;
      $countersMap->counters = 0;
    }
    else if(HasBalanceCounters($cardNumber)) {
      $countersMap->balance = $countersMap->counters;
      $countersMap->counters = 0;
    }
    else if(HasBindCounters($cardNumber)) {
      $countersMap->bind = $countersMap->counters;
      $countersMap->counters = 0;
    }
    else if(HasStainCounters($cardNumber)) {
      $countersMap->stain = $countersMap->counters;
      $countersMap->counters = 0;
    }
    else if(HasStormCounters($cardNumber)) {
      $countersMap->storm = $countersMap->counters;
      $countersMap->counters = 0;
    }
    else if(HasGoldCounters($cardNumber)) {
      $countersMap->gold = $countersMap->counters;
      $countersMap->counters = 0;
    }
    else if(HasSuspense($cardNumber)) {
      $countersMap->suspense = $countersMap->counters;
      $countersMap->counters = 0;
    }
    else if(HasSandCounters($cardNumber)) {
      $countersMap->sand = $countersMap->counters;
      $countersMap->counters = 0;
    }
    else if ($type == "E") {
      if (EquipmentsUsingSteamCounter($cardNumber)) {
        $countersMap->steam = $countersMap->counters;
        $countersMap->counters = 0;
      }
    } 
    else if ($subtype == "Arrow" && $showAmpAmount == false) {
      $countersMap->aim = $countersMap->counters;
      $countersMap->counters = 0;
    } 
  }

  if($wateryGraveIcon) {
    $countersMap->wateryGrave = true;
    $countersMap->counters = 0;
  }
  
  //Volzar Amp icon
  if($controller != NULL && $cardNumber == "volzar_the_lightning_rod" && $lightningPlayed == NULL) {
    $otherPlayer = OtherPlayer($playerID);
    if($controller == $playerID) {
      $lightningCount = GetClassState($playerID, $CS_NumLightningPlayed);
      if($lightningCount > 0) {
        $countersMap ??= new stdClass();
        $countersMap->lightning = $lightningCount;
        $countersMap->counters = 0;
      }
    } elseif($controller == $otherPlayer) {
      $lightningCount = GetClassState($otherPlayer, $CS_NumLightningPlayed);
      if($lightningCount > 0) {
        $countersMap ??= new stdClass();
        $countersMap->lightning = $lightningCount;
        $countersMap->counters = 0;
      }
    }
  }

  //Current Turn Effects amp amount
  if($showAmpAmount !== false && str_starts_with($showAmpAmount, "Effect")) {
    $otherPlayer = OtherPlayer($playerID);
    $ampOwn = 0;
    $ampOther = 0;
    foreach (array_slice(explode("-", $showAmpAmount), 1) as $index) {
      $ampOwn += ArcaneModifierAmount($cardNumber, $playerID, $index);
      $ampOther += ArcaneModifierAmount($cardNumber, $otherPlayer, $index);
    }
    if($ampOwn > 0) {
      $countersMap ??= new stdClass();
      $countersMap->amp = $ampOwn;
      $countersMap->counters = 0;
    }
    if($ampOther > 0) {
      $countersMap ??= new stdClass();
      $countersMap->amp = $ampOther;
      $countersMap->counters = 0;
    }
  }
  
  if($gem !== NULL && isset($playerID) && $playerID == 3) $gem = NULL;
  if($subcard != NULL) {
    $subcard = explode(',', $subcard);
  }

  $card = new stdClass();

  if($gem !== NULL) $card->gem = $gem;
  if($cardNumber !== NULL) $card->cardNumber = $cardNumber;
  if($action !== NULL && !(isset($isReplay) ? (bool)$isReplay : IsReplay())) $card->action = $action;
  if($overlay !== NULL) $card->overlay = $overlay;
  if($borderColor !== NULL) $card->borderColor = $borderColor;
  if($counters !== NULL) $card->counters = $counters;
  if($actionDataOverride !== NULL) $card->actionDataOverride = $actionDataOverride;
  if($lifeCounters !== NULL) $card->lifeCounters = $lifeCounters;
  if($defCounters !== NULL) $card->defCounters = $defCounters;
  if($powerCounters !== NULL) $card->powerCounters = $powerCounters;
  if($steamCounters !== NULL) $card->steamCounters = $steamCounters;
  if($controller !== NULL) $card->controller = $controller;
  if($type !== NULL) $card->type = $type;
  if($sType !== NULL) $card->sType = $sType;
  if($restriction !== NULL) $card->restriction = $restriction;
  if($isBroken !== NULL) $card->isBroken = $isBroken;
  if($onChain !== NULL) $card->onChain = $onChain;
  if($isFrozen !== NULL) $card->isFrozen = $isFrozen;
  if($holoCounters !== NULL) $card->holoCounters = $holoCounters;
  if($countersMap !== NULL && !empty((array)$countersMap)) $card->countersMap = $countersMap;
  if($label !== NULL) $card->label = $label;
  if($facing !== NULL) $card->facing = $facing;
  if($numUses !== NULL) $card->numUses = $numUses;
  if($subcard !== NULL) $card->subcards = $subcard;
  if($marked !== NULL) $card->marked = $marked;
  if($tapped !== NULL) $card->tapped = $tapped;
  if($uniqueID !== NULL) $card->uniqueID = $uniqueID;
  if($isOpponent !== NULL) $card->isOpponent = $isOpponent;
  if($slot !== NULL) $card->slot = $slot;
  if($hasBoundAura !== NULL) $card->hasBoundAura = $hasBoundAura;
  if($goAgain !== NULL) $card->goAgain = $goAgain;
  if($blockValue !== NULL) $card->blockValue = $blockValue;
  if($powerValue !== NULL) $card->powerValue = $powerValue;
  return $card;
}

function ItemDisplayState($cardID, $itemLabel)
{
  $state = ["label" => "", "rust" => null, "verse" => null, "flow" => null];
  if ($cardID == "micro_processor_blue") {
    if (DelimStringContains($itemLabel, "Opt", true)) $state["verse"] = 1;
    if (DelimStringContains($itemLabel, "Draw_then_top_deck", true)) $state["rust"] = 1;
    if (DelimStringContains($itemLabel, "Banish_top_deck", true)) $state["flow"] = 1;
  }
  else if ($cardID == "null_time_zone_blue") $state["label"] = GamestateUnsanitize($itemLabel);
  if ($state["label"] == "" && DelimStringContains($itemLabel, "Temporary", true)) $state["label"] = "Stolen";
  return $state;
}

function CharacterPrintedValues($cardID, $player)
{
  if ($cardID == "arcanite_fortress" || $cardID == "base_of_the_mountain") return ["*", NULL];
  $cardType = CardTypeExtended($cardID, "-");
  if (DelimStringContains($cardType, "W")) {
    $power = PowerValue($cardID, $player, "CHAR", base: true, attacking: true);
    return [NULL, is_numeric($power) && $power > 0 ? intval($power) : NULL];
  }
  if (DelimStringContains($cardType, "E")) {
    $block = BlockValue($cardID, $player, "CHAR");
    return [is_numeric($block) && $block >= 0 ? intval($block) : NULL, NULL];
  }
  return [NULL, NULL];
}

function CreateButtonAPI($playerID, $caption, $mode, $input, $size = null, $image = null, $tooltip = null, $fullRefresh = false, $fullReload = false, $prompt = null)
{
  $button = new stdClass();
  $button->mode = $mode;
  $button->buttonInput = $input;
  $button->fullRefresh = $fullRefresh;
  $button->prompt = $prompt;
  $button->imgURL = $image;
  $button->tooltip = $tooltip;
  $button->caption = $caption;
  $button->sizeOverride = $size;
  $button->fullReload = $fullReload;
  return $button;
}

function ProcessInputLink($player, $mode, $input, $event = 'onmousedown', $fullRefresh = false, $prompt = "")
{
  $jsCode = "SubmitInput(\"" . $mode . "\", \"&buttonInput=" . $input . "\", " . $fullRefresh . ");";
  // If a prompt is given, surround the code with a "confirm()" call
  if ($prompt != "")
    $jsCode = "if (confirm(\"" . $prompt . "\")) { " . $jsCode . " }";

  return " " . $event . "='" . $jsCode . "'";
}

function CreateCheckboxAPI($input, $value, $immediateSubmitMode = -1, $defaultChecked = false, $label = "&nbsp;", $fullRefresh = false)
{
  $option = new stdClass();
  global $playerID;
  $submitLink = "";
  if ($immediateSubmitMode != -1) $submitLink = ProcessInputLink($playerID, $immediateSubmitMode, $input, "onchange", $fullRefresh);
  $option->submitLink = $submitLink;
  $option->input = $input;
  $option->value = $value;
  $option->check = $defaultChecked;
  $option->label = $label;
  return $option;
}

function CreatePopupAPI($id, $fromArr, $canClose, $defaultState = 0, $title = "", $arrElements = 1, $customInput = "", $path = "./", $big = false, $overCombatChain = false, $additionalComments = "", $size = 0, $cardsArray = [], $topCards = [], $bottomCards = [] )
{
  $result = new stdClass();
  $result->size = $size;
  $result->big = $big;
  $result->overCombatChain = $overCombatChain;
  $result->id = $id;
  $result->title = $title;
  $result->canClose = $canClose;
  $result->additionalComments = $additionalComments;
  $cards = [];
  $fromArrCount = count($fromArr);
  for ($i = 0; $i < $fromArrCount; $i += $arrElements) {
    $cards[] = JSONRenderedCard($fromArr[$i]);
  }
  if (!empty($cardsArray)) {
    $cards = $cardsArray;
  }
  $result->cards = $cards;
  $result->topCards = $topCards;
  $result->bottomCards = $bottomCards;
  $result->customInput = $customInput;
  return $result;
}

function CardBorderColor($cardID, $from, $isPlayable, $playerID, $mod = "-", $index = -1, $zonePlayable = null)
{
  global $turn, $dqState;
  
  //WriteLog($dqState[4] . " - " . $turn[0]);
  // Early exits for global conditions

  $isOwnGoldPaymentZone = $from == "HAND" || $from == "PLAY" || $from == "CHAR";
  if ($isPlayable && $isOwnGoldPaymentZone && ($turn[0] == "PAYGOLDORPITCH" || $turn[0] == "CHOOSEGOLDTOPAY")) return 8;

  switch ($cardID) {
    case "florian_rotwood_harbinger":
    case "verdance_thorn_of_the_rose":
      $results = SearchCount(SearchMultiZone($playerID, "MYBANISH:talent=EARTH"));
      if ($results >= 8) {
        return 10;
      }
      break;
    case "florian":
    case "verdance":
      $results = SearchCount(SearchMultiZone($playerID, "MYBANISH:talent=EARTH"));
      if ($results >= 4) {
        return 10;
      }
      break;
    default:
      break;
  }
  if ($from == "HAND" && $isPlayable) {
    static $handHighlightStates = [
      "Choose_a_card_to_charge" => true,
      "Choose_which_cards_to_put_on_top_of_your_deck_(or_pass)" => true,
      "Choose_a_card_to_sink" => true,
      "Choose_a_card_to_sink_(or_Pass)" => true,
    ];
    static $handHighlightTurns = [
      "ARS" => true,
      "P" => true,
      "PAYGOLDORPITCH" => true,
      "CHOOSEHANDCANCEL" => true,
    ];
    static $handDiscardStates = [
      "Choose_a_card_to_discard_(or_pass_and_lose_2_health)" => true,
      "Choose_a_card_from_your_hand_to_discard." => true,
      "Choose_a_card_to_discard" => true,
      "Choose_a_card_to_banish" => true,
    ];
    if (isset($handHighlightStates[$dqState[4]]) || isset($handHighlightTurns[$turn[0]])) return 8;
    if (isset($handDiscardStates[$dqState[4]])) return 9;
  }
  if ($turn[0] == "B" && $isPlayable && $from != "THEIRCHAR") return $isPlayable ? 8 : 0;

  // Zone-specific logic
  if ($from == "BANISH") {
    if (HasBloodDebt($cardID, $playerID)) return 2;
    if (!$isPlayable && !($zonePlayable ?? PlayableFromBanish($cardID, $mod, index:$index))) return 0;
    if ($isPlayable && HasReprise($cardID) && RepriseActive()) return 3;
    if ($isPlayable && ComboActive($cardID)) return 3;
    if ($isPlayable && HasRupture($cardID) && RuptureActive(true)) return 3;
    return 7; 
  }
  
  if ($from == "GY") {
    if ($isPlayable || ($zonePlayable ?? PlayableFromGraveyard($cardID, player:$playerID, index:$index))) return 7;
    $hero = GetPlayerCharacter($playerID)[0];
    if (($hero == "gravy_bones" || $hero == "gravy_bones_shipwrecked_looter") && HasWateryGrave($cardID)) return 7;
    if (SearchCurrentTurnEffects("cries_of_encore_red", $playerID) && HasSuspense($cardID)) return 7;
    return 0;
  }

  if (!$isPlayable) return 0;
  if (HasReprise($cardID) && RepriseActive()) return 3;
  if (ComboActive($cardID)) return 3;
  if (HasRupture($cardID) && RuptureActive(true, CardType($cardID) != "AA")) return 3;
  if (HasEffectActive($cardID)) return 3;
  if($from == "THEIRCHAR") return 0;
  return 6;
}

function HasConditionHighlight($character, $index, $player)
{
  $cardID = $character[$index] ?? "-";
  if ($index == 0) $cardID = ShiyanaCharacter($cardID, $player);
  return match ($cardID) {
    "dead_threads" => DeadThreadsHighlight($character, $index, $player),
    "gold_baited_hook" => GoldBaitedHookHighlight($character, $index, $player),
    "scorpio_comet_tail" => ScorpioCometTailHighlight($character, $index, $player),
    "boltyn", "ser_boltyn_breaker_of_dawn" => BoltynHighlight($player),
    "levia", "levia_shadowborn_abomination" => LeviaHighlight($character, $player),
    default => false,
  };
}

function DeadThreadsHighlight($character, $index, $player)
{
  return ($character[$index + 1] ?? 0) == 2 && ($character[$index + 14] ?? 0) != 1
    && GetClassState($player, "NumAllyPutInGraveyard") > 0;
}

function GoldBaitedHookHighlight($character, $index, $player)
{
  global $mainPlayer;
  return ($character[$index + 1] ?? 0) != 0 && $player == $mainPlayer
    && GetClassState($player, "NumGoldCreated") > 0;
}

function ScorpioCometTailHighlight($character, $index, $player)
{
  global $mainPlayer;
  if (($character[$index + 1] ?? 0) == 0 || $player != $mainPlayer) return false;
  $card = GetClass("scorpio_comet_tail", $player);
  $restriction = "";
  return $card != "-" && !$card->IsPlayRestricted($restriction, "CHAR", $index);
}

function BoltynHighlight($player)
{
  return GetClassState($player, "NumCharged") > 0 && IsCharacterAbilityActive($player, 0);
}

function LeviaHighlight($character, $player)
{
  global $mainPlayer;
  if ($player != $mainPlayer) return false;
  if (IsImmuneToBloodDebt($player)) return true;
  return ($character[1] ?? 0) == 3 && HeroWakesAtEndPhase($player)
    && GetClassState($player, "Num6PowPutIntoBanish") > 0;
}

function HeroWakesAtEndPhase($player)
{
  return SearchCurrentTurnEffects("lobotomy_red", $player) || SearchCurrentTurnEffects("wind_slicer_blue-NOHERO", $player);
}

function CardLink($caption, $cardNumber="-", $recordMenu = false)
{
  global $darkMode, $playerID, $isReactFE;
  $cardNumber = $cardNumber == "-" ? $caption : $cardNumber;
  if ($isReactFE) {
    return "{{" . $cardNumber . "|" . CardName($cardNumber) . "|" . (int)PitchValue($cardNumber) . "}}";
  }

  $name = CardName($cardNumber);
  if ($name == "") return "";
  $pitchValue = PitchValue($cardNumber);
  $pitchText = "";
  if ($recordMenu) {
    $color = "#DDD";
  } else {
    switch ($pitchValue) {
      case 3:
        $color = "#009ddf";
        $pitchText = " (3)";
        break;
      case 2:
        $color = "#daa520";
        $pitchText = " (2)";
        break;
      case 1:
        $color = "#af1518";
        $pitchText = " (1)";
        break;
      default:
        if ($darkMode) {
          $color = "#1a1a1a";
          break;
        } else {
          $color = "#696969";
          break;
        }
    }
  }
  if (function_exists("IsColorblindMode") && !IsColorblindMode($playerID) && !IsColorblindMode(OtherPlayer($playerID))) $pitchText = "";
  $file = "'./" . "WebpImages" . "/" . $cardNumber . ".webp'";
  return "<b><span style='color:" . $color . "; cursor:default;' onmouseover=\"ShowDetail(event," . $file . ")\" onmouseout='HideCardDetail()'>" . $name . $pitchText . "</span></b>";
}

function isFaceDownMod($mod)
{
  static $faceDownMods = ["INT" => true, "DOWN" => true, "UZURI" => true, "NTSTONERAIN" => true, "STONERAIN" => true, "TRAPDOOR" => true];
  return isset($faceDownMods[$mod]);
}

function BanishPile($cardID, $mod, $player)
{
  static $playMods = ["TT" => true, "TCC" => true, "TCL" => true, "INST" => true, "TTFromOtherPlayer" => true];
  static $playNextMods = ["NT" => true, "NTFromOtherPlayer" => true];
  if ($mod == "INT" || $mod == "TRAPDOOR") return $mod;
  if (isFaceDownMod($mod)) return "DOWN";
  if (isset($playMods[$mod])) return "PLAY";
  if (isset($playNextMods[$mod])) return "PLAYNEXT";
  if ($mod !== "" && ctype_lower($mod[0])) {
    $name = CardName($mod);
    if ($name !== "") return $name;
  }
  if (HasBloodDebt($cardID, $player)) return "BLOODDEBT";
  return "";
}

function GraveyardPileHero($heroID, $player)
{
  static $leviaHeroes = ["levia" => true, "levia_shadowborn_abomination" => true, "blasmophet_levia_consumed" => true, "levia_redeemed" => true];
  $heroID = ShiyanaCharacter($heroID, $player);
  if ($heroID === "") return ["shadowBrute" => false, "earth" => false];
  $talent = CardTalent($heroID);
  return [
    "shadowBrute" => isset($leviaHeroes[$heroID]) || (DelimStringContains(CardClass($heroID), "BRUTE") && DelimStringContains($talent, "SHADOW")),
    "earth" => DelimStringContains($talent, "EARTH") || GeneratedHasEssenceOfEarth($heroID),
  ];
}

function GraveyardPile($cardID, $player, $pileHero)
{
  if ($pileHero["shadowBrute"]) {
    if (ModifiedPowerValue($cardID, $player, "GY") >= 6) return "POWER6";
    if (HasBloodDebt($cardID, $player)) return "BLOODDEBT";
  }
  if ($pileHero["earth"] && TalentContains($cardID, "EARTH", $player)) return "EARTH";
  return "";
}

function IsNecromancerHero($heroID, $player)
{
  return DelimStringContains(CardClass(ShiyanaCharacter($heroID, $player)), "NECROMANCER");
}

  function GetElementColorCode($element)
  {
    // Return color codes in the format {{element|name|colorCode}}
    // These will be styled by the frontend
    switch(strtoupper($element))
    {
      case "ICE": return "1";        // Ice - Cyan/Blue
      case "LIGHTNING": return "2";  // Lightning - Yellow
      case "EARTH": return "3";      // Earth - Green
      case "RAINBOW": return "4";    // Rainbow - Multicolor
      default: return "0";
    }
  }
