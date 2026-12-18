<?php

if (!function_exists('GetCardEffectLabel')) {
  function GetCardEffectLabel($uniqueID, $currentTurnEffects) {
    if ($uniqueID == "" || $uniqueID == "-") return "";

    global $CurrentTurnEffects;
    $Effect = $CurrentTurnEffects->FindEffectUID($uniqueID);
    if ($Effect->Index() == -1) return "";

    $effectName = $Effect->EffectID();

    switch ($effectName) {
      case "beseech_the_demigon_red":
      case "beseech_the_demigon_yellow":
      case "beseech_the_demigon_blue":
      case "painful_passage_red-buff":
      case "blessing_of_qi_red":
      case "blessing_of_qi_yellow":
      case "blessing_of_qi_blue":
        return "Power +" . EffectPowerModifier($effectName);
      case "tear_through_the_portal_red":
      case "tear_through_the_portal_yellow":
      case "tear_through_the_portal_blue":
      case "painful_passage_red-go_again":
        return "Go Again";
      case "gate_to_iarathael":
      case "gate_to_iarathael-CHAOS":
        return "Gated";
      case "shadowrealm_horror_red-PLAY":
        return "Horror";
      default:
        return "";
    }
  }
}

function MZZoneCategory($zoneKey, $index) {
  switch ($zoneKey) {
    case "MYHAND": case "THEIRHAND":
      return "Hand";
    case "MYITEMS": case "THEIRITEMS":
    case "MYAURAS": case "THEIRAURAS":
    case "MYALLY": case "THEIRALLY":
    case "MYPERM": case "THEIRPERM":
    case "LANDMARK":
      return "Arena";
    case "MYCHAR": case "THEIRCHAR":
      return $index == 0 ? "" : "Equipment";
    case "MYARS": case "THEIRARS":
    case "MYARSENAL": case "THEIRARSENAL":
      return "Arsenal";
    case "MYDISCARD": case "THEIRDISCARD":
      return "Graveyard";
    case "MYDECK": case "THEIRDECK":
      return "Deck";
    case "MYBANISH": case "THEIRBANISH":
      return "Banish";
    case "MYPITCH": case "THEIRPITCH":
      return "Pitch";
    case "MYSOUL": case "THEIRSOUL":
      return "Soul";
    case "CC": case "COMBATCHAINLINK": case "COMBATCHAINATTACKS": case "PASTCHAINLINK":
      return "Combat Chain";
    default:
      return "";
  }
}

function PromptChoiceUID($zoneKey, $index, $source) {
  $offset = match(str_starts_with($zoneKey, "THEIR") ? substr($zoneKey, 5) : (str_starts_with($zoneKey, "MY") ? substr($zoneKey, 2) : $zoneKey)) {
    "CHAR" => 11,
    "ALLY" => 5,
    "AURAS" => 6,
    "ITEMS" => 4,
    "BANISH" => 2,
    "DISCARD" => 1,
    "ARS", "ARSENAL" => 5,
    "LAYER" => 5,
    "CC", "COMBATCHAINLINK" => 7,
    default => -1,
  };
  if ($offset < 0 || $index < 0) return NULL;
  $uniqueID = $source[$index + $offset] ?? "-";
  return $uniqueID !== "-" && $uniqueID !== "" ? strval($uniqueID) : NULL;
}

function PromptEffectContext() {
  global $EffectContext, $decisionQueue;
  $dqCount = count($decisionQueue ?? []);
  $dqPieces = DecisionQueuePieces();
  for ($i = 0; $i < $dqCount; $i += $dqPieces) {
    if ($decisionQueue[$i] == "RESUMEPAYING") return explode("-", (string)($decisionQueue[$i + 2] ?? ""), 2)[0] ?: "-";
  }
  return trim((string)$EffectContext);
}

function AddPromptCardContext($popup, $turnPhase, $playerID) {
  global $dqState, $myDeck, $theirDeck;
  global $EffectContext, $turn;
  //KanKan: both players see the shared deck. unset() drops only the global binding, so these become local copies.
  if (IsSharedDeckGame()) {
    unset($myDeck, $theirDeck);
    $myDeck = $theirDeck = GetDeck(1);
  }
  $context = trim((string)$EffectContext);
  if ($turnPhase == "ORDERTRIGGERS") {
    $cardIDs = [];
    foreach (explode(",", (string)($turn[2] ?? "")) as $layer) {
      $parts = explode("|", $layer);
      $cardID = $parts[0] == "USURPED" ? ($parts[2] ?? "") : $parts[0];
      if ($cardID !== "" && $cardID !== "-") $cardIDs[$cardID] = true;
    }
    $cardIDs = array_keys($cardIDs);
    sort($cardIDs);
    $context = count($cardIDs) > 0 ? implode("+", $cardIDs) : "-";
  } else if ($turnPhase == "ARS") {
    $context = "-";
  } else if (GetDQHelpText() == "Choose_a_target_for_the_attack") {
    $context = "ATTACKTARGET";
  } else {
    $context = PromptEffectContext();
  }
  $sourceCard = explode("-", $context, 2)[0];
  $popup->sourceCard = CardName($sourceCard) != "" ? $sourceCard : "";
  [$deckPlayer, $deckTopCard] = array_pad(explode("-", $dqState[9] ?? "", 2), 2, "");
  $deck = $deckPlayer == $playerID ? $myDeck : $theirDeck;
  if ($deckTopCard !== "" && ($deck[0] ?? "") === $deckTopCard) {
    $popup->deckTopCard = $deckTopCard;
    $popup->deckTopIsOpponent = $deckPlayer != $playerID;
  }
}

function BuildPlayerInputPopupFull($playerID, $turnPhase, $turn, $gameName) {
  global $myHand, $myPitch, $myDeck, $theirDeck, $myDiscard, $theirDiscard;
  global $myBanish, $theirBanish, $myArsenal, $theirArsenal;
  global $myCharacter, $theirCharacter, $myAuras, $theirAuras;
  global $myItems, $theirItems, $mySoul, $theirSoul;
  global $combatChain, $layers, $dqVars, $currentPlayer;
  global $TheirCardBack, $MyCardBack, $otherPlayer, $mainPlayer;
  //KanKan: both players see the shared deck. unset() drops only the global binding, so these become local copies.
  if (IsSharedDeckGame()) {
    unset($myDeck, $theirDeck);
    $myDeck = $theirDeck = GetDeck(1);
  }
  global $combatChainState, $CCS_AttackTargetUID, $CCS_WeaponIndex;
  global $CombatChain, $chainLinks, $landmarks, $currentTurnEffects;
  global $theirHand, $myPermanents, $theirPermanents, $myPitch, $theirPitch;
  global $theirAllies, $myAllies, $attackQueue, $EffectContext, $decisionQueue;
  global $Stack;

  $playerInputPopup = new stdClass();
  $playerInputButtons = [];
  $playerInputPopup->active = false;

  switch ($turnPhase) {
    case "BUTTONINPUT":
    case "BUTTONINPUTNOPASS":
    case "CHOOSEARCANE":
    case "CHOOSETRIGGERS":
    case "ARSENALORHEAVE":
      if ($turn[1] == $playerID) {
        $playerInputPopup->active = true;
        $options = explode(",", $turn[2]);
        $caption = "";
        $runechantsLeft = 0;
        $runechantPrompt = false;
        if ($turnPhase == "CHOOSEARCANE") {
          $vars = explode("-", $dqVars[0]);
          $runechantsLeft = $vars[1] == "runechant" ? PendingRunechantDamage($playerID) + 1 : 0;
          $runechantPrompt = $runechantsLeft > 0 && RunechantBarrierAmount($turn[2], $vars[0]) > 0;
          $caption .= "Source: " . CardLink($vars[1], $vars[1]) . "&nbsp | &nbspTotal Damage: " . $vars[0];
          if ($runechantPrompt && $runechantsLeft > 1) $caption .= "&nbsp | &nbspRunechants&nbsp;left:&nbsp;$runechantsLeft";
          $caption .= GetDamagePreventionWarning($playerID, $vars[0], "ARCANE", $vars[1], "&nbsp | &nbsp ");
        }

        if ($runechantPrompt) {
          $playerInputButtons[] = CreateButtonAPI($playerID, "Don't prevent", 17, "0", "24px");
          foreach (RunechantPreventCounts($runechantsLeft) as $count) {
            $label = "Pitch $count";
            $button = CreateButtonAPI($playerID, $label, 113, strval($count), "24px", tooltip: "Pitch to prevent Runechants. You get asked again if anything else happens in between.");
            $button->group = "RUNECHANTPREVENT";
            $playerInputButtons[] = $button;
          }
          if ($runechantsLeft > 1) $playerInputButtons[] = CreateButtonAPI($playerID, "Skip all Runechants", 105, 0, "24px");
        }
        else {
          $passDefault = $turnPhase == "BUTTONINPUT" ? ButtonInputPassDefault() : "";
          foreach ($options as $option) {
            $tooltip = $option === $passDefault ? ($option === "0" ? "Pass (Space) pays 0" : "Pass (Space) plays " . GamestateUnsanitize($option)) : null;
            $playerInputButtons[] = CreateButtonAPI($playerID, str_replace("_", " ", $option), 17, strval($option), "24px", tooltip: $tooltip);
          }
          if (($vars[1] ?? "") == "runechant") {
            $playerInputButtons[] = CreateButtonAPI($playerID, "Skip All Runechants", 105, 0, "24px");
          }
        }

        $popupType = $turnPhase == "ARSENALORHEAVE" ? "ARSENALORHEAVE" : "BUTTONINPUT";
        $playerInputPopup->popup = CreatePopupAPI($popupType, [], 0, 1, $caption . ($caption != "" && !str_ends_with($caption, "<br>") ? "<br>" : "") . GetPhaseHelptext(), 1, "");
        AddPromptCardContext($playerInputPopup->popup, $turnPhase, $playerID);
      }
      break;

    case "YESNO":
    case "DOCRANK":
      if ($turn[1] == $playerID) {
        $playerInputPopup->active = true;
        $playerInputButtons[] = CreateButtonAPI($playerID, "Yes", 20, "YES", "20px");
        $playerInputButtons[] = CreateButtonAPI($playerID, "No", 20, "NO", "20px");
        $snoozeIndex = PromptSnoozeSourceIndex($playerID);
        if ($snoozeIndex >= 0) $playerInputButtons[] = CreateButtonAPI($playerID, "Not this turn", 115, strval($snoozeIndex), "20px");
        $playerInputPopup->popup = CreatePopupAPI("YESNO", [], 0, 1, GetPhaseHelptext(), 1, "");
        AddPromptCardContext($playerInputPopup->popup, $turnPhase, $playerID);
      }
      break;

    case "PDECK":
      if ($currentPlayer == $playerID) {
        $playerInputPopup->active = true;
        $pitchingCards = [];
        $myPitchCount = count($myPitch);
        $pitchPieces = PitchPieces();
        for ($i = 0; $i < $myPitchCount; $i += $pitchPieces) {
          $card = $myPitch[$i] ?? "-";
          $uniqueID = $myPitch[$i+1] ?? "-";
          $pitchingCards[] = JSONRenderedCard($card, action: 6, actionDataOverride: $card, uniqueID:$uniqueID);
        }
        $playerInputPopup->popup = CreatePopupAPI("PITCH", [], 0, 1, "Choose a card to place on the bottom of your deck, or pass to shortcut", 1, cardsArray: $pitchingCards);
      }
      break;

    case "DYNPITCH":
    case "CHOOSENUMBER":
      if ($turn[1] == $playerID) {
        $playerInputPopup->active = true;
        $options = explode(",", $turn[2]);
        foreach ($options as $option) {
          $playerInputButtons[] = CreateButtonAPI($playerID, $option, 7, $option, "24px");
        }
        $playerInputPopup->popup = CreatePopupAPI($turn[0], [], 0, 1, GetPhaseHelptext(), 1, "");
      }
      break;

    case "NUMBERINPUT":
      if ($turn[1] == $playerID) {
        $playerInputPopup->active = true;
        $options = explode(",", $turn[2]);
        foreach ($options as $option) {
          $playerInputButtons[] = CreateButtonAPI($playerID, $option, 7, $option, "24px");
        }
        $playerInputPopup->popup = CreatePopupAPI("NUMBERINPUT", [], 0, 1, GetPhaseHelptext(), 1, "");
      }
      break;

    case "OK":
      if ($turn[1] == $playerID) {
        $playerInputPopup->active = true;
        $playerInputButtons[] = CreateButtonAPI($playerID, "Ok", 99, "OK", "20px");
        $playerInputPopup->popup = CreatePopupAPI("OK", [], 0, 1, GetPhaseHelptext(), 1, "");
        AddPromptCardContext($playerInputPopup->popup, $turnPhase, $playerID);
      }
      break;

    case "CHOOSETOP":
    case "CHOOSEBOTTOM":
    case "CHOOSECARD":
    case "MAYCHOOSECARD":
      if ($turn[1] == $playerID) {
        $playerInputPopup->active = true;
        $options = array_filter(explode(",", $turn[2] ?? ""), fn($option) => $option !== "");
        $optCards = [];
        $buttonText = match($turn[0]) {
          "CHOOSETOP" => "Top",
          "CHOOSEBOTTOM" => "Bottom",
          default => "Choose"
        };
        $buttonAction = match($turn[0]) {
          "CHOOSETOP" => 8,
          "CHOOSEBOTTOM" => 9,
          default => 23
        };
        foreach ($options as $option) {
          $optCards[] = JSONRenderedCard($option, action: 0);
          $playerInputButtons[] = CreateButtonAPI($playerID, $buttonText, $buttonAction, $option, "20px");
        }
        $playerInputPopup->popup = CreatePopupAPI("OPT", [], 0, 1, GetPhaseHelptext(), 1, "", cardsArray: $optCards);
      }
      break;

    case "OPT":
      if ($turn[1] == $playerID) {
        $playerInputPopup->active = true;
        $options = explode(";", $turn[2]);
        $topOptCards = [];
        foreach (explode(",", $options[0] ?? "") as $option) {
          if ($option !== "") $topOptCards[] = JSONRenderedCard($option, action: 0);
        }
        $bottomOptCards = [];
        foreach (explode(",", $options[1] ?? "") as $option) {
          if ($option !== "") $bottomOptCards[] = JSONRenderedCard($option, action: 0);
        }
        $playerInputPopup->popup = CreatePopupAPI("NEWOPT", [], 0, 1, GetPhaseHelptext(), 1, "", topCards: $topOptCards, bottomCards: $bottomOptCards);
      }
      break;

    case "COERCIVE":
      if ($turn[1] == $playerID) {
        $playerInputPopup->active = true;
        $options = explode(";", $turn[2]);
        $topOptCards = [];
        foreach (explode(",", $options[0] ?? "") as $option) {
          if ($option !== "") $topOptCards[] = JSONRenderedCard($option, action: 0);
        }
        $playerInputPopup->popup = CreatePopupAPI("REARRANGETOP", [], 0, 1, GetPhaseHelptext(), 1, "", topCards: $topOptCards);
      }
      break;

    case "ORDERTRIGGERS":
      if ($turn[1] == $playerID) {
        $playerInputPopup->active = true;
        $orderedLayers = [];
        $layersList = array_filter(explode(",", $turn[2] ?? ""));
        foreach($layersList as $layer) {
          $layerParts = explode("|", $layer);
          $ID = $layerParts[0] ?? "-";
          $UID = $layerParts[1] ?? "-";
          $additionalCosts = $layerParts[2] ?? "-";
          $label = NULL;
          if ($ID == "USURPED") {
            $ID = "$additionalCosts-USURPED";
            $label = "Usurped";
          }
          elseif (str_ends_with($ID, "-USURPED")) {
            $label = "Usurped";
          }
          $orderedLayers[] = JSONRenderedCard($ID, uniqueID:$UID, action: 0, label:$label);
        }

        $playerInputPopup->popup = CreatePopupAPI("TRIGGERORDER", [], 0, 1, GetPhaseHelptext(), 1, "Order your triggers. The rightmost trigger will resolve first.", topCards: $orderedLayers);
      }
      break;

    case "CHOOSETOPOPPONENT":
      if ($turn[1] == $playerID) {
        $playerInputPopup->active = true;
        $otherPlayer = OtherPlayer($playerID);
        $options = explode(",", $turn[2]);
        $optCards = [];
        foreach ($options as $option) {
          $optCards[] = JSONRenderedCard($option, action: 0, isOpponent: true);
          $playerInputButtons[] = CreateButtonAPI($otherPlayer, "Top", 29, $option, "20px");
        }
        $playerInputPopup->popup = CreatePopupAPI("CHOOSETOPOPPONENT", [], 0, 1, GetPhaseHelptext(), 1, "", cardsArray: $optCards);
      }
      break;

    case "INPUTCARDNAME":
      if ($turn[1] == $playerID) {
        $playerInputPopup->active = true;
        $playerInputPopup->popup = CreatePopupAPI("INPUTCARDNAME", [], 0, 1, "Name a card", 1, "");
      }
      break;

    case "HANDTOPBOTTOM":
      if ($turn[1] == $playerID) {
        $playerInputPopup->active = true;
        $cardsArray = [];
        foreach ($myHand as $card) {
          $cardsArray[] = JSONRenderedCard($card, action: 0);
          $playerInputButtons[] = CreateButtonAPI($playerID, "Top", 12, $card, "20px");
          $playerInputButtons[] = CreateButtonAPI($playerID, "Bottom", 13, $card, "20px");
        }
      $playerInputPopup->popup = CreatePopupAPI("HANDTOPBOTTOM", [], 0, 1, GetPhaseHelptext(), 1, "", cardsArray: $cardsArray);
    }
    break;

    case "CHOOSECARDID":
      if ($turn[1] == $playerID) {
        $playerInputPopup->active = true;
        $options = explode(",", $turn[2]);
        $cardList = [];
        $optionsCount = count($options);
        for ($i = 0; $i < $optionsCount; ++$i) {
          $cardList[] = JSONRenderedCard($options[$i], action: 16, actionDataOverride: strval($options[$i]));
        }
        $playerInputPopup->popup = CreatePopupAPI("CHOOSEZONE", [], 0, 1, GetPhaseHelptext(), 1, "", cardsArray: $cardList);
      }
      break;

    case "MAYCHOOSEDECK":
    case "CHOOSEDECK":
      if ($turn[1] == $playerID) {
        $playerInputPopup->active = true;
        $dqHint = GetDQHelpText();
        $caption = ($dqHint !== "-") ? GamestateUnsanitize($dqHint) : "Choose a card from your deck:";
        $playerInputPopup->popup = ChoosePopup($myDeck, $turn[2] ?? "", 11, $caption, "(You can click your deck to see its content during this card resolution)", searchable: true);
      }
      break;

    case "MAYCHOOSETHEIRDECK":
    case "CHOOSETHEIRDECK":
      if ($turn[1] == $playerID) {
        $playerInputPopup->active = true;
        $dqHint = GetDQHelpText();
        $caption = ($dqHint !== "-") ? GamestateUnsanitize($dqHint) : "Choose a card from your opponent deck:";
        $playerInputPopup->popup = ChoosePopup($theirDeck, $turn[2] ?? "", 11, $caption, isOpponent: true, searchable: true);
      }
      break;

    case "CHOOSEBANISH":
      if ($turn[1] == $playerID) {
        $playerInputPopup->active = true;
        $dqHint = GetDQHelpText();
        $caption = ($dqHint !== "-") ? GamestateUnsanitize($dqHint) : "Choose a card from your banish:";
        $playerInputPopup->popup = ChoosePopup($myBanish, $turn[2] ?? "", 16, $caption, zoneKey: "MYBANISH");
      }
      break;

    case "MAYCHOOSEARSENAL":
    case "CHOOSEARSENAL":
    case "CHOOSEARSENALCANCEL":
      if ($turn[1] == $playerID) {
        $playerInputPopup->active = true;
        $dqHint = GetDQHelpText();
        $caption = ($dqHint !== "-") ? GamestateUnsanitize($dqHint) : "Choose a card from your arsenal:";
        $playerInputPopup->popup = ChoosePopup($myArsenal, $turn[2] ?? "", 16, $caption, "", "ARSENAL", zoneKey: "MYARS");
      }
      break;

    case "CHOOSEPERMANENT":
    case "MAYCHOOSEPERMANENT":
      if ($turn[1] == $playerID) {
        $myPermanents = &GetPermanents($playerID);
        $playerInputPopup->active = true;
        $playerInputPopup->popup = ChoosePopup($myPermanents, $turn[2] ?? "", 16, GetPhaseHelptext());
      }
      break;

    case "CHOOSETHEIRHAND":
      if ($turn[1] == $playerID) {
        $playerInputPopup->active = true;
        $dqHint = GetDQHelpText();
        $caption = ($dqHint !== "-") ? GamestateUnsanitize($dqHint) : "Choose a card from your opponent's hand:";
        $playerInputPopup->popup = ChoosePopup($theirHand, $turn[2] ?? "", 16, $caption, isOpponent: true);
      }
      break;

    case "CHOOSEMYAURA":
      if ($turn[1] == $playerID) {
        $playerInputPopup->active = true;
        $dqHint = GetDQHelpText();
        $caption = ($dqHint !== "-") ? GamestateUnsanitize($dqHint) : "Choose one of your auras:";
        $playerInputPopup->popup = ChoosePopup($myAuras, $turn[2] ?? "", 16, $caption, zoneKey: "MYAURAS");
      }
      break;

    case "CHOOSEDISCARD":
    case "MAYCHOOSEDISCARD":
    case "CHOOSEDISCARDCANCEL":
      if ($turn[1] == $playerID) {
        $playerInputPopup->active = true;
        $dqHint = GetDQHelpText();
        $caption = ($dqHint !== "-") ? GamestateUnsanitize($dqHint) : "Choose a card from your graveyard:";
        $playerInputPopup->popup = ChoosePopup($myDiscard, $turn[2] ?? "", 16, $caption, zoneKey: "MYDISCARD");
      }
      break;

    case "MAYCHOOSETHEIRDISCARD":
      if ($turn[1] == $playerID) {
        $playerInputPopup->active = true;
        $dqHint = GetDQHelpText();
        $caption = ($dqHint !== "-") ? GamestateUnsanitize($dqHint) : "Choose a card from your opponent's graveyard:";
        $playerInputPopup->popup = ChoosePopup($theirDiscard, $turn[2] ?? "", 16, $caption, isOpponent: true, zoneKey: "THEIRDISCARD");
      }
      break;

    case "CHOOSECOMBATCHAIN":
    case "MAYCHOOSECOMBATCHAIN":
      if ($turn[1] == $playerID) {
        $playerInputPopup->active = true;
        $dqHint = GetDQHelpText();
        $caption = ($dqHint !== "-") ? GamestateUnsanitize($dqHint) : "Choose a card from the combat chain:";
        $playerInputPopup->popup = ChoosePopup($combatChain, $turn[2], 16, $caption, zoneKey: "CC");
      }
      break;

    case "CHOOSECHARACTER":
      if ($turn[1] == $playerID) {
        $playerInputPopup->active = true;
        $dqHint = GetDQHelpText();
        $caption = ($dqHint !== "-") ? GamestateUnsanitize($dqHint) : "Choose a card from your character/equipment:";
        $playerInputPopup->popup = ChoosePopup($myCharacter, $turn[2] ?? "", 16, $caption, zoneKey: "MYCHAR");
      }
      break;

    case "CHOOSETHEIRCHARACTER":
      if ($turn[1] == $playerID) {
        $playerInputPopup->active = true;
        $dqHint = GetDQHelpText();
        $caption = ($dqHint !== "-") ? GamestateUnsanitize($dqHint) : "Choose a card from your opponent character/equipment:";
        $playerInputPopup->popup = ChoosePopup($theirCharacter, $turn[2] ?? "", 16, $caption, isOpponent: true, zoneKey: "THEIRCHAR");
      }
      break;

    case "MULTICHOOSETHEIRDISCARD":
    case "MULTICHOOSEDISCARD":
    case "MULTICHOOSEHAND":
    case "MAYMULTICHOOSEHAND":
    case "MULTICHOOSEDECK":
    case "MULTICHOOSETEXT":
    case "MAYMULTICHOOSETEXT":
    case "MULTICHOOSETHEIRDECK":
    case "MULTICHOOSEBANISH":
    case "MULTICHOOSEITEMS":
    case "MULTICHOOSESUBCARDS":
      if ($currentPlayer == $playerID) {
      $playerInputPopup->active = true;
      $formOptions = new stdClass();
      $cardsArray = [];

      $content = "";
      $turnData2 = $turn[2] ?? "";
      $params = explode("-", $turnData2);
      $options = isset($params[1]) ? explode(",", $params[1]) : [];
      $maxNumber = intval($params[0]);
      $minNumber = $params[2] ?? 0;
      $title = "Choose " . ($minNumber > 0 ? $maxNumber : "up to " . $maxNumber ) . " card" . ($maxNumber > 1 ? "s and click Submit:" : " and click Submit:");
      $subtitles = "";

      if($turnPhase == "MULTICHOOSEDECK"){
        $subtitles = "(You can click your deck to see its content during this card resolution)";
      }

      $dqHint = GetDQHelpText();
      $caption = ($dqHint !== "-") ? GamestateUnsanitize($dqHint) : $title;

      $formOptions->playerID = $playerID;
      $formOptions->caption = "Submit";
      $formOptions->mode = 19;
      $optionsCount = count($options);
      $formOptions->maxNo = min($maxNumber, $optionsCount);
      $formOptions->minNo = min(intval($minNumber), $formOptions->maxNo);
      $playerInputPopup->formOptions = $formOptions;

      $choiceOptions = "checkbox";
      $playerInputPopup->choiceOptions = $choiceOptions;

      if ($turnPhase == "MULTICHOOSETEXT" || $turnPhase == "MAYMULTICHOOSETEXT") {
        $defaultChecked = CheckboxDefaultState($options, $minNumber, $maxNumber);
        $multiChooseText = [];
        for ($i = 0; $i < $optionsCount; ++$i) {
          $multiChooseText[] = CreateCheckboxAPI($i, $i, -1, $defaultChecked, GamestateUnsanitize(strval($options[$i])));
        }
        $playerInputPopup->popup =  CreatePopupAPI("MULTICHOOSE", [], 0, 1, $caption, 1, $content);
        $playerInputPopup->multiChooseText = $multiChooseText;
      } else {
        $isMultiChooseDiscard  = ($turnPhase === "MULTICHOOSEDISCARD");
        $isMultiChooseSubcards = ($turnPhase === "MULTICHOOSESUBCARDS");
        $isMultiChooseItems    = ($turnPhase === "MULTICHOOSEITEMS");
        $multiZoneRef = null;
        $uniqueIDOffset = -1;
        if (!$isMultiChooseDiscard && !$isMultiChooseSubcards && !$isMultiChooseItems) {
          $multiZoneRef = match($turnPhase) {
            "MULTICHOOSETHEIRDISCARD" => $theirDiscard,
            "MULTICHOOSEHAND", "MAYMULTICHOOSEHAND" => $myHand,
            "MULTICHOOSEDECK" => $myDeck,
            "MULTICHOOSETHEIRDECK" => $theirDeck,
            "MULTICHOOSEBANISH" => $myBanish,
            default => null,
          };
          $uniqueIDOffset = match($turnPhase) {
            "MULTICHOOSETHEIRDISCARD" => 1,
            "MULTICHOOSEBANISH" => 2,
            default => -1,
          };
        }

        for ($i = 0; $i < $optionsCount; ++$i) {
          if ($options[$i] != "" && $options[$i] != "PASS" && $options[$i] != "NOPASS") {
            if ($isMultiChooseDiscard) {
              if (!isset($myDiscard[$options[$i]])) continue;
              $wateryGraveCounter = SearchLayersForTargetUniqueID($myDiscard[$options[$i]+1]) != -1;
              $cardsArray[] = JSONRenderedCard($myDiscard[$options[$i]], actionDataOverride: $i, wateryGraveIcon: $wateryGraveCounter, uniqueID: PromptChoiceUID("MYDISCARD", intval($options[$i]), $myDiscard));
            } else if ($isMultiChooseSubcards) {
              $cardsArray[] = JSONRenderedCard($options[$i], actionDataOverride: $i);
            } else if ($isMultiChooseItems) {
              $itemIndex = intval($options[$i]);
              $itemState = ItemDisplayState($myItems[$itemIndex], $myItems[$itemIndex + 8]);
              $cardsArray[] = JSONRenderedCard($myItems[$itemIndex], overlay: ItemOverlay($myItems[$itemIndex], $myItems[$itemIndex + 2], $myItems[$itemIndex + 3]), counters: $myItems[$itemIndex + 1], actionDataOverride: $i, label: $itemState["label"], rustCounters: $itemState["rust"], verseCounters: $itemState["verse"], flowCounters: $itemState["flow"], tapped: $myItems[$itemIndex + 10] == 1, uniqueID: PromptChoiceUID("MYITEMS", $itemIndex, $myItems));
            } else if ($multiZoneRef !== null) {
              $isTheirZone = $turnPhase == "MULTICHOOSETHEIRDISCARD" || $turnPhase == "MULTICHOOSETHEIRDECK";
              $uniqueID = $uniqueIDOffset >= 0 ? ($multiZoneRef[$options[$i]+$uniqueIDOffset] ?? "") : "";
              $label = $uniqueID !== "" && SearchLayersForTargetUniqueID($uniqueID) != -1 ? "Targeted" : "";
              $cardsArray[] = JSONRenderedCard($multiZoneRef[$options[$i]], actionDataOverride: $i, isOpponent: $isTheirZone, label:$label, uniqueID: $uniqueID !== "" && $uniqueID !== "-" ? strval($uniqueID) : NULL);
            }
          }
        }
        $contextCard = GetClass($EffectContext, $playerID);
        if ($contextCard != "-") {
          $defaultChecked = $contextCard->DefaultMultiChooseIndices($options);
          if (count($defaultChecked) > 0) $formOptions->defaultChecked = $defaultChecked;
        }
        $playerInputPopup->popup = CreatePopupAPI("MULTICHOOSE", [], 0, 1, $caption, 1, additionalComments: $subtitles, cardsArray: $cardsArray);
      }
      break;
    }

    case "MULTISHOWCARDSDECK":
      if ($turn[1] == $playerID) {
        $playerInputPopup->active = true;
        $cardsToShow = [];
        $options = explode(",", $turn[2]);
        $dqHint = GetDQHelpText();
        $caption = $dqHint !== "-" ? GamestateUnsanitize($dqHint) : "Cards from deck:";

      $optCount = count($options);
      for ($i = 0; $i < $optCount; $i++) {
        $cardsToShow[] = JSONRenderedCard($myDeck[$i], borderColor: 0, actionDataOverride: $i);
      }

      $playerInputPopup->popup = CreatePopupAPI("OK", [], 0, 1, $caption, 1, cardsArray: $cardsToShow);
        $playerInputButtons[] = CreateButtonAPI($playerID, "Ok", 99, "OK", "20px");
      }
      break;

    case "MULTISHOWCARDSTHEIRDECK":
      if ($turn[1] == $playerID) {
        $playerInputPopup->active = true;
        $cardsToShow = [];
        $options = explode(",", $turn[2]);
        $dqHint = GetDQHelpText();
        $caption = $dqHint !== "-" ? GamestateUnsanitize($dqHint) : "Cards from opponent's deck:";

      $optCount = count($options);
      for ($i = 0; $i < $optCount; $i++) {
        $cardsToShow[] = JSONRenderedCard($theirDeck[$i], borderColor: 0, actionDataOverride: $i, isOpponent: true);
      }

        $playerInputPopup->popup = CreatePopupAPI("OK", [], 0, 1, $caption, 1, cardsArray: $cardsToShow);
        $playerInputButtons[] = CreateButtonAPI($playerID, "Ok", 99, "OK", "20px");
      }
      break;

    case "CHOOSEMYSOUL":
    case "MAYCHOOSEMYSOUL":
      if ($turn[1] == $playerID) {
        $playerInputPopup->active = true;
        $dqHint = GetDQHelpText();
        $caption = ($dqHint !== "-") ? GamestateUnsanitize($dqHint) : "Choose one of your soul:";
        $playerInputPopup->popup = ChoosePopup($mySoul, $turn[2], 16, $caption);
      }
      break;

    case "MAYCHOOSEMULTIZONE":
    case "CHOOSEMULTIZONE":
      if ($turn[1] == $playerID) {
        $playerInputPopup->active = true;
        $turnData = $turn[2] ?? "";
        $options = $turnData != "" ? explode(",", $turnData) : [];
        $otherPlayer = $playerID == 2 ? 1 : 2;
        $theirAllies = &GetAllies($otherPlayer);
        $myAllies = &GetAllies($playerID);
        $cardsMultiZone = [];
        $maxCount = 0;
        $minCount = 0;
        $countOffset = 0;
        $subtitles = "";
        $source = [];
        $optionsCount = count($options);
        $zoneCategories = [];
        $optionCategories = [];
        for ($j = 0; $j < $optionsCount; ++$j) {
          $optParts = explode("-", $options[$j], 3);
          $category = MZZoneCategory($optParts[0], intval($optParts[1] ?? 0));
          $optionCategories[$j] = $category;
          if ($category != "") $zoneCategories[$category] = true;
        }
        $showZoneLabels = count($zoneCategories) >= 2;
        static $attackingPermanentsSet = ['THEIRALLY' => true, 'THEIRAURAS' => true, 'MYALLY' => true, 'MYAURAS' => true];
        $layerCheckCount = count($layers);
        $turnDataStartsWithMyDeck = (substr($turnData, 0, 6) === "MYDECK");
        $singleMyDeckInTurnData = (substr_count($turnData, "MYDECK") == 1);
        $hasCombatChainLink = $CombatChain->HasCurrentLink();
        $weaponIndexValue = intval(GetCombatChainState($CCS_WeaponIndex));
        $chainAttackLabels = [];
        $showUsedCharOverlay = true;
        if (str_contains($turnData, "CHAR-")) {
          static $noUsedCharOverlaySources = ["long_whisker_loyalty_red" => true, "perforate_yellow" => true, "evo_thruster_yellow_equip" => true];
          $showUsedCharOverlay = !isset($noUsedCharOverlaySources[explode("-", PromptEffectContext(), 2)[0]]);
          if ($hasCombatChainLink) $chainAttackLabels[$CombatChain->AttackCard()->OriginUniqueID()] = "Attacking";
          $numChainLinks = count($chainLinks);
          for ($j = $numChainLinks - 1; $j >= 0; --$j) {
            if (($chainLinks[$j][2] ?? 0) && !isset($chainAttackLabels[$chainLinks[$j][8] ?? "-"]))
              $chainAttackLabels[$chainLinks[$j][8] ?? "-"] = "Chain link " . ($j + 1);
          }
        }
        $layerPieces = LayerPieces();
        $auraPieces = AuraPieces();
        $layersActive = ($layerCheckCount > 0 && $layers[0] != "");
        $isMayChooseMultizone = ($turnPhase === "MAYCHOOSEMULTIZONE");
        $hideTopDeckCard = $isMayChooseMultizone
          && $singleMyDeckInTurnData
          && str_contains(GetDQHelpText(), "destroy_from_the_top_of_your_deck");
        $decomposeCandidates = $isMayChooseMultizone && ($decisionQueue[0] ?? "") == "DECOMPOSEBANISH" ? DecomposeCandidates($playerID) : null;
        for ($i = 0; $i < $optionsCount; ++$i) {
          $option = explode("-", $options[$i], 3);
          $option0 = $option[0]; // cache zone key — accessed 30+ times per iteration
          $isMyPrefix = str_starts_with($option0, "MY");
          $cardController = $isMyPrefix ? $playerID : $otherPlayer;
          $optionIndex = intval($option[1] ?? 0);
          $isTheirPrefix = str_starts_with($option0, "THEIR");
          switch($option0) {
            case "MYAURAS":
              $source = $myAuras;
              break;
            case "THEIRAURAS":
              $source = $theirAuras;
              break;
            case "MYCHAR":
              $source = $myCharacter;
              break;
            case "THEIRCHAR":
              $source = $theirCharacter;
              break;
            case "MYITEMS":
              $source = $myItems;
              break;
            case "THEIRITEMS":
              $source = $theirItems;
              break;
            case "LAYER":
              $source = $layers;
              break;
            case "MYHAND":
              $source = $myHand;
              break;
            case "THEIRHAND":
              $source = $theirHand;
              break;
            case "MYARSENAL":
              $source = $myArsenal;
              break;
            case "THEIRARSENAL":
              $source = $theirArsenal;
              break;
            case "MYDISCARD":
              $source = $myDiscard;
              break;
            case "THEIRDISCARD":
              $source = $theirDiscard;
              break;
            case "MYBANISH":
              $source = $myBanish;
              break;
            case "THEIRBANISH":
              $source = $theirBanish;
              break;
            case "MYALLY":
              $source = $myAllies;
              break;
            case "THEIRALLY":
              $source = $theirAllies;
              break;
            case "MYARS":
              $source = $myArsenal;
              break;
            case "THEIRARS":
              $source = $theirArsenal;
              break;
            case "MYPERM":
              $source = $myPermanents;
              break;
            case "THEIRPERM":
              $source = $theirPermanents;
              break;
            case "MYPITCH":
              $source = $myPitch;
              break;
            case "THEIRPITCH":
              $source = $theirPitch;
              break;
            case "MYDECK":
              $source = $myDeck;
              break;
            case "THEIRDECK":
              $source = $theirDeck;
              break;
            case "MYSOUL":
              $source = $mySoul;
              break;
            case "THEIRSOUL":
              $source = $theirSoul;
              break;
            case "LANDMARK":
              $source = $landmarks;
              break;
            case "CC":
              $source = $combatChain;
              break;
            case "COMBATCHAINLINK":
              $source = $combatChain;
              break;
            case "COMBATCHAINATTACKS":
              $source = GetCombatChainAttacks();
              break;
            case "PASTCHAINLINK":
              $source = $chainLinks[$option[2]];
              break;
            case "PRELAYERS":
              $source = GetPreLayers();
              break;
            case "MAXCOUNT":
              $maxCount = intval($option[1]);
              $countOffset++;
              continue 2;
            case "MINCOUNT":
              $minCount = intval($option[1]);
              $countOffset++;
              continue 2;
            case "CURRENTTURNEFFECTS":
              $source = $currentTurnEffects;
              break;
            case "ATTACKQUEUE":
              $source = $attackQueue;
              break;
            case "CARDID":
              break;
            default:
              // WriteLog("An unexpected input $option0 was sent to CHOOSEMULTIZONE, please submit a bug report", highlight:true);
              break;
          }
          $objectSource = $optionIndex == -1 ? [] : $source;
          $counters = 0;
          $lifeCounters = 0;
          $enduranceCounters = 0;
          $powerCounters = 0;
          $steamCounters = 0;
          $borderColor = 0;
          $uniqueIDIndex = -1;
          $label = "";
          $tapped = false;
          $overlay = 0;
          $holoCounters = null;
          $bindsOverlay = null;
          $subcards = null;
          //Add indication for token copies
          if (str_contains($option0, "AURAS")) {
            if (($objectSource[$optionIndex + 4] ?? 0) && !TypeContains($objectSource[$optionIndex] ?? "-", "T")) $label = "Token Copy";
          }
          
          //Add indication for attacking Allies and Auras with an open combat chain
          $permanentController = $isTheirPrefix ? $otherPlayer : $playerID;
          if (isset($attackingPermanentsSet[$option0]) && $optionIndex == $weaponIndexValue && $hasCombatChainLink && $permanentController == $mainPlayer) {
            $AttackingCard = $CombatChain->AttackCard();
            $uniqueIDOffset = str_contains($option0, "ALLY") ? 5 : 6;
            if ($AttackingCard->OriginUniqueID() == ($objectSource[$optionIndex + $uniqueIDOffset] ?? "-"))
              $label = "Attacking";
          }

          //Add indication for attacking Allies and Auras in the layer step
          if ($layersActive && (DelimStringContains($option0, "ALLY", true) || DelimStringContains($option0, "AURAS", true))) {
            $searchType = str_contains($option0, "ALLY") ? "Ally" : "Aura";
            $index = explode(",", SearchLayer($permanentController, subtype: $searchType));
            if (count($index) > 0) {
              $params = explode("|", $layers[intval($index[0]) + 2]);
              $originUID = $params[3] ?? "-";
              $uniqueIDOffset = str_contains($option0, "ALLY") ? 5 : 6;
              if ($originUID == ($objectSource[$optionIndex + $uniqueIDOffset] ?? "-")) {
                $label = "Attacking";
              }
            }
          }
          //Add indication for allies that are the attack target
          if (DelimStringContains($option0, "ALLY", true)) {
            $AllyCard = new AllyCard($optionIndex, $cardController);
            $attackTarget = "-";
            if (IsLayerStep())
              $attackTarget = explode("-", $Stack->BottomLayer()->Target())[1] ?? "-";
            else
              $attackTarget = GetCombatChainState($CCS_AttackTargetUID);
            if ($AllyCard->UniqueID() == $attackTarget)
              $label = "Attack Target";
          }
          //Add indication for layers targets
          if ($layersActive && ($option0 == "MYDISCARD" || $option0 == "THEIRDISCARD")) {
            $target = $option0."-".($option[1] ?? "");
            $cardID = GetMZCard($currentPlayer, $target);
            $isMyDiscard = ($option0 == "MYDISCARD");
            for ($j = 0; $j < $layerCheckCount; $j += $layerPieces) {
              $params = explode("-", $layers[$j + 3], 2);
              if(isset($params[1])) {
                $uniqueIDIndex = $isMyDiscard ? SearchDiscardForUniqueID($params[1], $currentPlayer) : SearchDiscardForUniqueID($params[1], $layers[$j + 1]);
              }
              if($uniqueIDIndex != -1 && isset($source[$uniqueIDIndex]) && $cardID == $source[$uniqueIDIndex]) {
                $label = "Targeted";
                break;
              }
            }
          }

          if ($layersActive && $option0 == "LAYER" && $option[1] == 0) {
            // $params = explode("-", $layers[$j + 3]);
            $params = explode("-", $layers[3], 2);
            $target = $option0."-".$option[1];
            $cardID = GetMZCard($currentPlayer, $target);
            if($cardID == "runechant") {
              $label = "Amp " . CurrentEffectArcaneModifier($source, $otherPlayer, skipRemove:true);
            }
          }

          //Add indication for past chain links
          if ($option0 == "PASTCHAINLINK") $label = "Chain link " . ($option[2] + 1) . (($objectSource[$optionIndex + 3] ?? "-") == "EQUIP" && !TypeContains($objectSource[$optionIndex] ?? "-", "W") ? ", Equipped" : "");
          if ($option0 == "COMBATCHAINATTACKS") $label = "Chain link " . (intdiv($optionIndex, ChainLinksPieces()) + 1);
          //Add indication for the attack and equipped cards defending on the current chain link
          if ($option0 == "COMBATCHAINLINK") {
            $Object = new ChainCard($optionIndex);
            if ($optionIndex == 0) $label = "Attacking";
            else if ($Object->From() == "EQUIP" && !TypeContains($Object->ID(), "W")) $label = "Equipped";
          }
          //Add indication for Attacking Mechanoid
          if ($option0 == "CC" || $option0 == "LAYER") {
            $mzCardID = GetMZCard($currentPlayer, $options[$i]);
            if ($mzCardID == "nitro_mechanoida" || $mzCardID == "teklovossen_the_mechropotenta") $label = "Attacking";
          }

          $index = $optionIndex;
          $card = ($option0 != "CARDID" && isset($source[$index])) ? $source[$index] : ($option[1] ?? 0);
          if (($option0 == "LAYER" || $option0 == "PRELAYERS") && ($card == "TRIGGER" || $card == "MELD" || $card == "PRETRIGGER" || $card == "ABILITY" || $card == "ATTACK")) $card = $source[$index + 2];

          if ($option0 == "THEIRBANISH") {
            $mod = explode("-", $theirBanish[$index + 1], 2)[0];
            $action = IsPlayable($card, $turn[0], "BANISH", $index, player:$otherPlayer) ? 14 : 0;
            $borderColor = CardBorderColor($card, "BANISH", $action > 0, $playerID, $mod);
            $label = GetCardEffectLabel($theirBanish[$index + 2], $currentTurnEffects);
            if ($label == "" && $borderColor == 7) $label = "Playable";
            if (isFaceDownMod($source[$index + 1])) $card = $TheirCardBack;
          }
          else if ($isMyPrefix) $borderColor = 1;
          else if ($isTheirPrefix) $borderColor = 2;
          else if ($option0 == "CC") $borderColor = $combatChain[$index + 1] == $playerID ? 1 : 2;
          else if ($option0 == "LAYER" || $option0 == "PRELAYERS") {
            $borderColor = $source[$index + 1] == $playerID ? 1 : 2;
          }
          else if ($option0 == "COMBATCHAINATTACKS") {
            $borderColor = 1;
          }
          if ($option0 == "COMBATCHAINLINK"){
            $borderColor = $combatChain[$index + 1] == $playerID ? 1 : 2;
            if ($combatChain[$index + 6] > 0) $enduranceCounters = $combatChain[$index + 6];
          }

          if ($option0 == "THEIRCHAR" || $option0 == "MYCHAR") {
            $isTheirChar = ($option0 == "THEIRCHAR");
            $charArr = $isTheirChar ? $theirCharacter : $myCharacter;
            $tapped = ($charArr[$index + 14] ?? 0) == 1;
            $powerCounters = $charArr[$index + 3] ?? 0;
            $overlay = $showUsedCharOverlay && ($charArr[$index + 1] ?? 2) != 2;
            $charController = $isTheirChar ? $otherPlayer : $playerID;
            if ($label == "" && $charController == $mainPlayer) $label = $chainAttackLabels[$charArr[$index + 11] ?? "-"] ?? "";
          }
          if ($option0 == "THEIRARS" && $theirArsenal[$index + 1] == "DOWN" || $option0 == "THEIRCHAR" && $theirCharacter[$option[1] + 12] == "DOWN") {
            $card = $TheirCardBack;
            switch ($option0) {
              case "THEIRARS":
                $label = "Arsenal";
                break;
              case "THEIRCHAR":
                $label = "Equip-".CardSubType($theirCharacter[$option[1]]);
                break;
              default:
                break;
            }
          }

          if($option0 == "CURRENTTURNEFFECTS") {
            $cardID = explode("-", $source[$index], 2)[0];
            $card = $cardID;
          }

          //Show Life and Def counters on allies in the popups
          if ($option0 == "THEIRALLY" || $option0 == "MYALLY") {
            $isTheirAlly = ($option0 == "THEIRALLY");
            $allyArr = $isTheirAlly ? $theirAllies : $myAllies;
            $player = $isTheirAlly ? $otherPlayer : $playerID;
            $index = intval($option[1]);
            $lifeCounters = $allyArr[$index + 2] ?? 0;
            $enduranceCounters = $allyArr[$index + 6] ?? 0;
            $powerCounters = $allyArr[$index + 9] ?? 0;
            $uniqueID = $allyArr[$index + 5] ?? "-";
            $tapped = ($allyArr[$index + 11] ?? 0) == 1;
            if (SearchCurrentTurnEffectsForUniqueID($uniqueID) != -1) {
              $modifier = EffectPowerModifier(SearchUniqueIDForCurrentTurnEffects($uniqueID));
              if ($modifier > 0) $powerCounters = $modifier + PowerValue($allyArr[$index], $player, "ALLY");
              else $label = "Effect Active";
            }
            //Show binds overlay and bound auras as subcards on allies in the popups
            $allyAuraArr = $isTheirPrefix ? $theirAuras : $myAuras;
            $allyAuraCount = count($allyAuraArr);
            $boundIDs = [];
            $boundTarget = "MYALLY-" . ($objectSource[$index + 5] ?? "-");
            for ($j = 0; $j < $allyAuraCount; $j += $auraPieces) {
              if (isset($allyAuraArr[$j + 14]) && $allyAuraArr[$j + 14] == $boundTarget) {
                $boundIDs[] = $allyAuraArr[$j] ?? "-";
              }
            }
            $bindsOverlay = $boundIDs !== [];
            $subcards = ($allyArr[$index + 4] ?? "-") != "-" ? $allyArr[$index + 4] : NULL;
            if ($bindsOverlay) {
              $boundIDs = implode(",", $boundIDs);
              $subcards = isset($subcards) ? "$boundIDs,$subcards" : $boundIDs;
            }
          }

          if ($option0 == "THEIRAURAS" || $option0 == "MYAURAS") {
            $auraArr = $isTheirPrefix ? $theirAuras : $myAuras;
            $auraData = $index == -1 ? [] : $auraArr;
            //Show power counters on Auras in the popups
            $powerCounters = $auraData[$index + 3] ?? 0;
            //Show various counters on Auras in the popups
            $counters = $auraData[$index + 2] ?? 0;
            //Show holo counters on Auras in the popups
            $holoCounters = ($auraData[$index + 13] ?? 0) > 0 ? true : null;
            //Show "stolen" modifier
            if (($auraData[$index + 10] ?? "-") == "Temporary") $label = "stolen";
            //Show if it's been targeted
            for ($j = 3; $j < $layerCheckCount; $j += $layerPieces) {
              if (str_contains($layers[$j] ?? "-", $auraData[$index + 6] ?? "-")) {
                $label = "Targeted";
                break;
              }
            }
          }
          //Show Steam Counters on items
          $itemState = null;
          if ($option0 == "THEIRITEMS" || $option0 == "MYITEMS") {
            $isTheirItems = ($option0 == "THEIRITEMS");
            $itemArr = $isTheirItems ? $theirItems : $myItems;
            $steamCounters = $itemArr[$index + 1];
            $tapped = $itemArr[$index + 10] == 1;
            $overlay = ItemOverlay($itemArr[$index] ?? "-", $itemArr[$index + 2] ?? 2, $itemArr[$index + 3] ?? 0);
            $itemState = ItemDisplayState($itemArr[$index] ?? "-", $itemArr[$index + 8] ?? "-");
            if ($itemState["label"] != "") $label = $itemState["label"];
          }
          $uniqueID = PromptChoiceUID($option0, $optionIndex, $objectSource);

          if ($option0 == "MYBANISH") {
            $index = intval($option[1]);
            $cardID = GetMZCard($currentPlayer, $option0."-".$option[1]);
            $uniqueID = $myBanish[$index + 2];
            $label = GetCardEffectLabel($uniqueID, $currentTurnEffects);
          }
          
          //Show Subtitles on MyDeck
          if($turnDataStartsWithMyDeck && $turnData != "MYDECK-0"){
            $subtitles = "(You can click your deck to see its content during this card resolution)";
          }

          if($option0 == "MYDECK" && $option[1] == "0" && $hideTopDeckCard) {
            $card = $MyCardBack;
          }
          if ($showZoneLabels && $label == "") {
            $label = $optionCategories[$i];
          }
          $isCheckbox = $maxCount >= 2;
          $cardJSON = JSONRenderedCard($card, action: $isCheckbox ? NULL : 16, overlay: $overlay, borderColor: $isCheckbox ? NULL : $borderColor, counters: $counters, actionDataOverride: $isCheckbox ? $i - $countOffset : $options[$i], lifeCounters: $lifeCounters, defCounters: $enduranceCounters, powerCounters: $powerCounters, controller: $isCheckbox ? NULL : $borderColor, label: $label, steamCounters: $steamCounters, rustCounters: $itemState["rust"] ?? NULL, verseCounters: $itemState["verse"] ?? NULL, flowCounters: $itemState["flow"] ?? NULL, tapped: $tapped, uniqueID: $uniqueID, isOpponent: $isTheirPrefix, holoCounters: $holoCounters, hasBoundAura: $bindsOverlay, subcard: $subcards);
          if (!$isCheckbox)
            $cardsMultiZone[] = $cardJSON;
          else {
            if ($decomposeCandidates !== null) {
              [$earthCards, $actionCards] = $decomposeCandidates;
              $isEarth = isset($earthCards[$options[$i]]);
              $cardJSON->section = $isEarth ? "Earth" : "Non-Earth actions";
              if (!$isEarth) $cardJSON->limitGroup = "nonEarth";
              elseif (!isset($actionCards[$options[$i]])) $cardJSON->limitGroup = "nonAction";
            }
            $cardsMultiZone[] = $cardJSON;
          }
        }
        if ($maxCount >= 2) {
          $formOptions = new stdClass();
          $formOptions->playerID = $playerID;
          $formOptions->caption = "Submit";
          $formOptions->mode = 19;
          $formOptions->maxNo = count($options);
          if ($decomposeCandidates !== null) {
            $formOptions->minNo = 3;
            $formOptions->maxNo = 3;
            $formOptions->groupLimits = ["nonEarth" => 1, "nonAction" => 2];
          }
          $playerInputPopup->formOptions = $formOptions;
          $choiceOptions = "checkbox";
          $playerInputPopup->choiceOptions = $choiceOptions;
        }
        $playerInputPopup->popup = CreatePopupAPI("CHOOSEMULTIZONE", [], 0, 1, GetPhaseHelptext(), 1, additionalComments: $subtitles,cardsArray: $cardsMultiZone);
    }
    break;
  }

  $playerInputPopup->buttons = $playerInputButtons;
  return $playerInputPopup;
}


function CheckboxDefaultState($options, $minNumber = 0, $maxNumber = 0) {
  static $presets = [
    "blood_on_her_hands" => [
      "min" => 0,
      "max" => 6,
      "options" => ["Buff_Weapon", "Buff_Weapon", "Go_Again", "Go_Again", "Attack_Twice", "Attack_Twice"]
    ],
    "battlefield_beacon_yellow" => [
      "min" => 9,
      "max" => 9,
      "options" => ["Create_a_Courage_token", "Create_a_Courage_token", "Create_a_Courage_token", "Create_a_Toughness_token", "Create_a_Toughness_token", "Create_a_Toughness_token", "Create_a_Vigor_token", "Create_a_Vigor_token", "Create_a_Vigor_token"]
    ],
  ];

  $optionsCount = count($options);
  foreach ($presets as $preset) {
    if ($maxNumber === $preset["max"] && $minNumber === $preset["min"] && $optionsCount === count($preset["options"])) {
      return true;
    }
  }

  return false;
}

/**
 * Helper for creating popups
 */
function ChoosePopup($zone, $options, $mode, $caption = "", $additionalComments = "", $MZName = "", $label = "", $isOpponent = false, $searchable = false, $zoneKey = "")
{
  $options = explode(",", $options);
  $optionsCount = count($options);
  $cardList = [];
  for ($i = 0; $i < $optionsCount; ++$i) {
    $zoneIdx = (int)$options[$i];
    if($MZName == "ARSENAL" && isset($zone[$zoneIdx + 1]) && $zone[$zoneIdx + 1] == "DOWN") $label = "Face Down";
    if (isset($zone[$zoneIdx])) {
      $cardList[] = JSONRenderedCard($zone[$zoneIdx], action: $mode, actionDataOverride: strval($options[$i]), label: $label, isOpponent: $isOpponent, uniqueID: PromptChoiceUID($zoneKey, $zoneIdx, $zone));
    }
  }

  $customInput = $searchable ? "SEARCHABLE" : "";
  return CreatePopupAPI("CHOOSEZONE", [], 0, 1, $caption, 1, $customInput, additionalComments: $additionalComments, cardsArray: $cardList);
}
