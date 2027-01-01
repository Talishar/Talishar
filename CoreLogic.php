<?php

include "CardSetters.php";
include "CardGetters.php";
require_once __DIR__ . "/Libraries/TalentLibrary.php";

function EvaluateCombatChain(&$totalPower, &$totalDefense, &$powerModifiers = [], $secondNeedleCheck = false)
{
  global $CombatChain, $mainPlayer, $currentTurnEffects, $combatChainState, $CCS_WeaponIndex, $CCS_NumPowerCounters, $combatChain, $defPlayer;
  global $turn, $currentPlayer, $CCS_CachedPreBlockValue;
  BuildMainPlayerGameState();
  $attackID = $CombatChain->AttackCard()->ID();
  $attackType = CardType($attackID);
  $canGainAttack = CanGainAttack($attackID);
  $snagActive = SearchCurrentTurnEffects("snag_blue", $mainPlayer) && $attackType == "AA";
  $combatChainPieces = CombatChainPieces();
  $numCardsActiveLink = $CombatChain->NumCardsActiveLink();

  for ($i = 0; $i < $numCardsActiveLink; ++$i) {
    $chainIndex = $i * $combatChainPieces;
    if (($combatChain[$chainIndex + 1] ?? null) == $mainPlayer) {
      if ($i == 0 && $attackType != "W") $power = LinkBasePower();
      else $power = $canGainAttack ? PowerValue($combatChain[$chainIndex] ?? "-", $mainPlayer, "CC") : PowerValue($combatChain[$chainIndex] ?? "-", $mainPlayer, "CC", base: true);
      if ($canGainAttack || $i == 0 || $power < 0) {
        $powerModifiers[] = $combatChain[$chainIndex] ?? "-";
        $powerModifiers[] = $power;
        if ($i == 0) $totalPower += $power;
        else AddPower($totalPower, $power, powerModifiers: $powerModifiers);
      }
      $power = PowerModifier(
        $combatChain[$chainIndex] ?? "-",
        isset($combatChain[$chainIndex + 1]) ? $combatChain[$chainIndex + 2] : null,
        $combatChain[$chainIndex + 3] ?? 0,
        $combatChain[$chainIndex + 4] ?? 0
      ) + ($combatChain[$chainIndex + 5] ?? 0);
      if ($canGainAttack && !$snagActive || $power < 0) {
        $powerModifiers[] = $combatChain[$chainIndex] ?? "-";
        $powerModifiers[] = $power;
        AddPower($totalPower, $power, powerModifiers: $powerModifiers);
      }
    } else {
      $totalDefense += BlockingCardDefense($chainIndex);
    }
  }
  // check +1 counters
  $numPowerCounters = intval(GetCombatChainState($CCS_NumPowerCounters) ?? 0);
  if ($canGainAttack && $numPowerCounters > 0) {
    $powerModifiers[] = "POWERCOUNTER";
    $powerModifiers[] = $numPowerCounters;
    $totalPower += $numPowerCounters;
  }
  //Now check current turn effects
  $currentTurnEffectsCount = count($currentTurnEffects);
  $currentTurnEffectsPieces = CurrentTurnEffectsPieces();
  for ($i = 0; $i < $currentTurnEffectsCount; $i += $currentTurnEffectsPieces) {
    if ($currentTurnEffects[$i + 1] != $mainPlayer) continue;
    $effectID = $currentTurnEffects[$i];
    if (IsCombatEffectActive($effectID, effectIndex:$i) && !IsCombatEffectLimited($i)) {
      $power = EffectPowerModifier($effectID);
      $fromCurrentAttack = ExtractCardID($effectID) == $attackID || IsGrantedBuff($effectID);
      if (($canGainAttack || $power < 0) && !($snagActive && ($fromCurrentAttack || CardType(EffectCardID($effectID)) == "AR"))) {
        $powerModifiers[] = $effectID;
        $powerModifiers[] = $power;
        AddPower($totalPower, $power, source:$effectID, powerModifiers: $powerModifiers);
      }
    }
  }
  // check layer continuous buffs
  if(isset($combatChain[10]) && $combatChain[10] !== "-") {
    $buffs = explode(",", $combatChain[10]);
    foreach ($buffs as $buff) {
      $power = EffectPowerModifier($buff, attached: true);
      if (($canGainAttack || $power < 0) && !($snagActive && ($buff == $attackID || CardType(EffectCardID($buff)) == "AR"))) {
        $powerModifiers[] = $buff;
        $powerModifiers[] = $power;
        AddPower($totalPower, $power, powerModifiers: $powerModifiers);
      }
    }
  }
  $originUniqueID = $CombatChain->AttackCard()->OriginUniqueID();
  if (GetCombatChainState($CCS_WeaponIndex) != -1) {
    $power = 0;
    if (DelimStringContains($attackType, "W")) {
      if (SubtypeContains($attackID, "Item")) {
        $ItemCard = new ItemCard(GetCombatChainState($CCS_WeaponIndex), $mainPlayer);
        // check buffs from subcards
        $subcards = $ItemCard->SubCards();
        if ($subcards != "-") {
          $subcards = explode(",", $subcards);
          foreach ($subcards as $subcard) {
            switch ($subcard) {
              case "galvanic_bender":
                ++$power;
                break;
              default:
                break;
            }
          }
        }
      }
      else {
        $Character = new PlayerCharacter($mainPlayer);
        $CharacterCard = $Character->FindCardUID($originUniqueID);
        $power += $CharacterCard->NumPowerCounters();
      }
      if (filter_var($power, FILTER_VALIDATE_INT) === false) $power = 0;
    } else if (DelimStringContains(CardSubtype($attackID), "Aura")) {
      $Auras = new Auras($mainPlayer);
      $AuraCard = $Auras->FindCardUID($originUniqueID);
      $power = $AuraCard->NumPowerCounters();
    } else if (DelimStringContains(CardSubtype($attackID), "Ally")) {
      $Allies = new Allies($mainPlayer);
      $AllyCard = $Allies->FindCardUID($originUniqueID);
      $power = $AllyCard->PowerCounters();
    }
    if ($canGainAttack || $power < 0) {
      $powerModifiers[] = "POWERCOUNTER"; //Power Counter image ID
      $powerModifiers[] = $power;
      AddPower($totalPower, $power, true, powerModifiers: $powerModifiers);
    }
  }
  $numModifiers = count($powerModifiers);
  $power = MainCharacterPowerModifiers($powerModifiers);
  if ($canGainAttack || $power < 0) {
    AddPower($totalPower, $power, powerModifiers: $powerModifiers);
  }
  else array_splice($powerModifiers, $numModifiers);
  $numModifiers = count($powerModifiers);
  $power = AuraPowerModifiers(0, $powerModifiers);
  if ($canGainAttack || $power < 0) {
    AddPower($totalPower, $power, powerModifiers: $powerModifiers);
  }
  else array_splice($powerModifiers, $numModifiers);
  $numModifiers = count($powerModifiers);
  $power = ArsenalPowerModifier($powerModifiers);
  if ($canGainAttack || $power < 0) {
    AddPower($totalPower, $power, powerModifiers: $powerModifiers);
  }
  else array_splice($powerModifiers, $numModifiers);
  $numModifiers = count($powerModifiers);
  $power = ItemPowerModifiers($powerModifiers);
  if ($canGainAttack || $power < 0) {
    AddPower($totalPower, $power, powerModifiers: $powerModifiers);
  }
  else array_splice($powerModifiers, $numModifiers);
  $numModifiers = count($powerModifiers);
  $power = AllyPowerModifiers($powerModifiers);
  if ($canGainAttack || $power < 0) {
    AddPower($totalPower, $power, powerModifiers: $powerModifiers);
  }
  else array_splice($powerModifiers, $numModifiers);
  if (PowerCantBeModified($attackID)) array_splice($powerModifiers, 2);
  if (!$secondNeedleCheck && isset($combatChain[0])) {
    switch ($combatChain[0]) {
      case "zephyr_needle":
      case "zephyr_needle_r":
        $combatChainCount = count($combatChain);
        $needleChar = GetPlayerCharacter($mainPlayer);
        $needleCharCount = count($needleChar);
        $needleCharPieces = CharacterPieces();
        $charID = -1;
        for ($j = 0; $j < $needleCharCount; $j += $needleCharPieces) {
          if ($needleChar[$j + 11] == $combatChain[8]) { $charID = $j; break; }
        }
        for ($i = $combatChainPieces; $i < $combatChainCount; $i += $combatChainPieces) {
          $uid = $combatChain[$i + 2] == "EQUIP" ? $combatChain[$i + 8] : $combatChain[$i + 7];
          $blockVal = intval(ModifiedBlockValue($combatChain[$i], $defPlayer, "CC", "", $uid)) + BlockModifier($combatChain[$i], "CC", 0, $i) + $combatChain[$i + 6];
          if ($totalDefense > 0 && $blockVal > $totalPower && $combatChain[$i + 1] == $defPlayer) {
            if ($charID == -1) WriteLog("something went wrong, please submit a bug report", highlight: true);
            if (SearchLayersForCardID($combatChain[0]) == -1 && $needleChar[$charID + 7] != "1") {
              AddLayer("TRIGGER", $mainPlayer, $combatChain[0]);
            }
            break;
          }
        }
        break;
      default:
        break;
    }
  }
  if (SubtypeContains($CombatChain->AttackCard()->ID(), "Aura")) {
    // check if the aura got stolen and is now no longer a weapon
    // hacky but should work for now. All buffs no longer apply because the power is now missing, not 0
    $MainAuras = new Auras($mainPlayer);
    $DefAuras = new Auras($defPlayer);
    $uid = $CombatChain->AttackCard()->OriginUniqueID();
    if ($MainAuras->FindCardUID($uid)->Index() == -1 && $DefAuras->FindCardUID($uid)->Index() != -1)
      $totalPower = 0;
  }
  if ($turn[0] == "B" && $currentPlayer == $defPlayer && $CombatChain->NumCardsActiveLink() == 1) {
    SetCombatChainState($CCS_CachedPreBlockValue, $totalPower);
  }
}

// function to recheck if things should trigger after gamestate change (like Lyath losing his ability)
function ReEvalCombatChain() {
  global $combatChain, $CombatChain, $combatChainState, $CCS_CachedTotalPower, $defPlayer;
  if ($CombatChain->HasCurrentLink()) {
    // checking if things should trigger/be modified with the power change
    $totalPower = 0;
    $totalBlock = 0;
    EvaluateCombatChain($totalPower, $totalBlock);
    SetCombatChainState($CCS_CachedTotalPower, $totalPower);
    $combatChainCount = count($combatChain);
    $combatChainPieces = CombatChainPieces();
    for ($i = $combatChainPieces; $i < $combatChainCount; $i += $combatChainPieces) {
      if ($combatChain[$i + 1] == $defPlayer) {
        ProcessPhantasmOnBlock($i);
      }
    }
    ProcessAllMirage();
  }
}

// Effects that modify other buffs but aren't buffs themselves
function FakeBuff($cardID) {
  return match($cardID) {
    "flourish_yellow", "flourish_blue" => true,
    default => false
  };
}

function AddPower(&$totalPower, $amount, $sourceBuff=false, $source="-", &$powerModifiers=[]): void
{
  global $CombatChain, $mainPlayer;
  $attackID = $CombatChain->AttackCard()->ID();
  if (PowerCantBeModified($attackID)) return;
  if (!FakeBuff($source)) { // fake buffs are modifications that can't be modified themselves
    if ($amount > 0 && ($attackID == "amplifying_arrow_yellow" || $attackID == "doubling_season_red")) {
      $amount += 1;
      array_push($powerModifiers, $attackID, 1);
    }
    if (!$sourceBuff && $amount > 0) { //thrive and flourish don't apply to buffs to the attack source
      $num_thrives_active = CountCurrentTurnEffects("thrive_yellow", $mainPlayer); //thrives stack
      if ($num_thrives_active > 0) {
        $amount += $num_thrives_active;
        array_push($powerModifiers, "thrive_yellow", $num_thrives_active);
      }
      ActivateCurrentTurnEffectsMulti(["flourish_yellow-INACTIVE", "flourish_blue-INACTIVE"], $mainPlayer);
    }
  }
  if ($amount > 0 && ($attackID == "back_heel_kick_red" || $attackID == "back_heel_kick_yellow" || $attackID == "back_heel_kick_blue") && ComboActive()) {
    $amount += 1;
    array_push($powerModifiers, $attackID, 1);
  }
  $totalPower += $amount;
}

function SerializeAttackEffect($cardID, $modifier, $keywords = [])
{
  return implode(":", [$cardID, $modifier, implode("+", $keywords)]);
}

function AttackKeywordEffects()
{
  global $currentTurnEffects, $mainPlayer, $defPlayer, $CombatChain;
  $attackID = $CombatChain->AttackCard()->ID();
  $target = IsHeroAttackTarget() ? $defPlayer : "-";
  $dominate = IsDominateActive();
  $overpower = IsOverpowerActive();
  $goAgain = DoesAttackHaveGoAgain();
  $sources = [];
  $count = count($currentTurnEffects);
  $pieces = CurrentTurnEffectsPieces();
  for ($i = 0; $i < $count; $i += $pieces) {
    $effectID = $currentTurnEffects[$i];
    if ($currentTurnEffects[$i + 1] != $mainPlayer) continue;
    if (!IsCombatEffectActive($effectID, effectIndex:$i) || IsCombatEffectLimited($i)) continue;
    $keywords = [];
    if ($dominate && DoesEffectGrantsDominate($effectID, $i)) $keywords[] = "dominate";
    if ($overpower && DoesEffectGrantsOverpower($effectID)) $keywords[] = "overpower";
    if ($goAgain && EffectGrantsGoAgain($effectID)) $keywords[] = "goAgain";
    if (AddEffectHitTrigger($effectID, source:$attackID, target:$target, check:true)) $keywords[] = "onHit";
    if (count($keywords) > 0) $sources[] = [ExtractCardID($effectID), $keywords];
  }
  return $sources;
}

function SerializeAttackEffects($totalPower, $powerModifiers)
{
  global $CombatChain;
  if (!$CombatChain->HasCurrentLink()) return "-";
  $rows = [];
  $unexplained = $totalPower;
  $powerModifiersCount = count($powerModifiers);
  for ($i = 0; $i < $powerModifiersCount; $i += 2) {
    $modifier = intval($powerModifiers[$i + 1]);
    $unexplained -= $modifier;
    $cardID = ExtractCardID($powerModifiers[$i]) ?: "-";
    if ($i == 0 || $modifier != 0) $rows[] = [$cardID, $modifier, []];
  }
  foreach (AttackKeywordEffects() as [$cardID, $keywords]) {
    foreach ($rows as $i => $row) {
      if ($i == 0 || $row[0] != $cardID || count($row[2]) > 0) continue;
      $rows[$i][2] = $keywords;
      continue 2;
    }
    $rows[] = [$cardID, 0, $keywords];
  }
  if ($unexplained != 0) $rows[] = ["-", $unexplained, []];
  return implode("|", array_map(fn($row) => SerializeAttackEffect(...$row), $rows));
}

function AddPastLinkPower($linkNum, $amount, $cardID)
{
  global $chainLinkSummary;
  $index = $linkNum * ChainLinkSummaryPieces();
  if (!isset($chainLinkSummary[$index + 1])) return;
  $chainLinkSummary[$index + 1] += $amount;
  if (($chainLinkSummary[$index + 10] ?? "-") == "-") return;
  $chainLinkSummary[$index + 10] .= "|" . SerializeAttackEffect($cardID, $amount);
}

function BlockingCardDefense($index)
{
  global $defPlayer, $CombatChain;
  $BlockCard = $CombatChain->Card($index);
  $cardID = $BlockCard->ID();
  $canGainBlock = CanGainBlock($cardID, $index);
  $from = $BlockCard->From();
  $baseCost = ($from == "PLAY" || $from == "EQUIP" ? AbilityCost($cardID) : (CardCost($cardID) + SelfCostModifier($cardID, $from)));
  $resourcesPaidValue = $BlockCard->ResourcesPaid();
  $resourcesPaid = is_numeric($resourcesPaidValue) ? intval($resourcesPaidValue) : 0;
  $resourcesPaid += intval($baseCost);
  $uid = ($from == "EQUIP" || $from == "PLAY") ? $BlockCard->OriginUniqueID() : $BlockCard->UniqueID();
  $defense = intval(ModifiedBlockValue($cardID, $defPlayer, "CC", "", $uid));
  $blockCantBeModified = BlockCantBeModified($cardID);
  if (!$blockCantBeModified) {
    $defenseModifier = $BlockCard->DefenseModifier();
    if ($defenseModifier < 0 || $canGainBlock) $defense += $defenseModifier;
    $blockModifier = intval(BlockModifier($cardID, $from, $resourcesPaid, $index));
    $defense += $blockModifier;
  }
  if (SubtypeContains($cardID, "Item", $defPlayer)) {
    $DefItems = new Items($defPlayer);
    $ItemCard = $DefItems->FindCardUID($BlockCard->OriginUniqueID());
    $counters = $ItemCard->NumDefCounters();
    if (!$blockCantBeModified && ($canGainBlock || $counters < 0)) $defense += $counters;
  }
  elseif (TypeContains($cardID, "E", $defPlayer)) {
    $defCharacter = new PlayerCharacter($defPlayer);
    $CharCard = $defCharacter->FindCardUID($uid);
    $counters = $CharCard->NumDefenseCounters();
    if (!$blockCantBeModified && ($canGainBlock || $counters < 0)) $defense += $counters;
  }
  if ($defense < 0) $defense = 0;
  return $defense;
}

function AddCombatChain($cardID, $player, $from, $resourcesPaid, $OriginUniqueID, $defending=false)
{
  global $combatChain, $turn, $ChainLinks, $CS_ResolvingLayerUniqueID;
  $index = count($combatChain);
  if ($index == 0 && $turn[0] != "B") {
    MakeStartChainLinkBackup(); // Copy gamestate.txt while it holds the pre-attack gamestate
  }
  $combatChain[] = $cardID;
  $combatChain[] = $player;
  $combatChain[] = $from;
  $combatChain[] = $resourcesPaid;
  $combatChain[] = RepriseActive();
  $combatChain[] = 0;//Power Modifier
  $combatChain[] = 0;//Defense modifier
  $combatChain[] = ($turn[0] != "B" && !$defending) ? GetClassState($player, $CS_ResolvingLayerUniqueID) : GetUniqueId($cardID, $player);
  $combatChain[] = $OriginUniqueID;
  $combatChain[] = $cardID; //original cardID in case it becomes a copy
  $combatChain[] = "-"; //Added static buffs (comma separated list of SetIDs, see ConvertToSetID/ConvertToCardID)
  $combatChain[] = 0; //Number of times used
  if ($turn[0] == "B" || CardType($cardID) == "DR" || DefendingTerm($turn[0]) || $defending) OnBlockEffects($index, $from);
  CurrentEffectAttackAbility(count($combatChain) - CombatChainPieces());
  if ($index == 0) { // remove any attack proxies from the attacking card from previous chain links 1.4.3c
		$numLinks = $ChainLinks->NumLinks();
		for ($i = 0; $i < $numLinks; ++$i) {
			$AttackCard = $ChainLinks->GetLink($i)->AttackCard();
			if ($AttackCard->OriginUniqueID() == $OriginUniqueID)
				$AttackCard->Remove();
		}
  }
  return $index;
}

function DefendingTerm($term)
{
  switch ($term) {
    case "ADDCARDTOCHAINASDEFENDINGCARD": // Pulsewave Harpoon, Pulsewave Protocol, etc.
    case "PROVOKE":
      return true;
    default:
      return false;
  }
}

function CombatChainPowerModifier($index, $amount, $source="-")
{
  global $combatChain;
  if (str_contains($index, "COMBATCHAINLINK")) $index = (int)substr($index, 16);
  if (!is_numeric($index)) {
    WriteLog("Invalid combat chain index while modifying power.", highlight: true);
    return;
  }
  $index = (int)$index;
  $powerIndex = $index + 5;
  if (!array_key_exists($powerIndex, $combatChain)) {
    WriteLog("Invalid combat chain index while modifying power.", highlight: true);
    return;
  }
  $combatChain[$powerIndex] = (int)$combatChain[$powerIndex] + (int)$amount;
  if ($index == 0) NotifyCurrentAttackPowerModifierApplied($amount, $source);
  ProcessPhantasmOnBlock($index);
  ProcessAllMirage();
}

function CombatChainDefenseModifier($index, $amount, $skipLog = "-", $source = "-")
{
  global $combatChain, $CombatChain;
  if (str_contains($index, "COMBATCHAINLINK")) $index = (int)substr($index, 16);
  if (isset($combatChain[$index])) {
    $CombatChain->Card($index)->ModifyDefense($amount, $source);
    switch ($combatChain[0]) {
      case "zephyr_needle":
      case "zephyr_needle_r":
      EvaluateCombatChain($totalPower, $totalBlock);
    }
    if ($skipLog == "-") {
      if ($amount > 0) WriteLog(CardLink($combatChain[$index]) . " gets +" . $amount . " defense");
      else if ($amount < 0) WriteLog(CardLink($combatChain[$index]) . " gets " . $amount . " defense");
    }
  }
  return $index;
}

function StartTurnAbilities()
{
  global $mainPlayer, $defPlayer, $SET_ShortcutAttackThreshold, $SET_SkipARs, $SET_SkipDRs, $SET_AutoPassTurn;
  ChangeSetting($mainPlayer, $SET_ShortcutAttackThreshold, "0");
  ChangeSetting($defPlayer, $SET_ShortcutAttackThreshold, "0");
  ChangeSetting($mainPlayer, $SET_SkipARs, "0");
  ChangeSetting($mainPlayer, $SET_SkipDRs, "0");
  ChangeSetting($defPlayer, $SET_SkipARs, "0");
  ChangeSetting($defPlayer, $SET_SkipDRs, "0");
  ChangeSetting($mainPlayer, $SET_AutoPassTurn, "0");
  ChangeSetting($defPlayer, $SET_AutoPassTurn, "0");
  $mainCharacter = &GetPlayerCharacter($mainPlayer);
  $defCharacter = &GetPlayerCharacter($defPlayer);
  if($mainCharacter[13] ?? false) AddCurrentTurnEffect("marked", $mainPlayer);  //Marked stays between turns
  if($defCharacter[13] ?? false) AddCurrentTurnEffect("marked", $defPlayer); //Marked stays between turns
  CurrentEffectStartTurnAbilities();
  $charPieces = CharacterPieces();
  $itemPieces = ItemPieces();
  for ($i = count($mainCharacter) - $charPieces; $i >= 0; $i -= $charPieces) {
    CharacterStartTurnAbility($i);
  }
  ArsenalStartTurnAbilities();
  DefCharacterStartTurnAbilities();
  AuraStartTurnAbilities();
  AllyStartTurnAbilities();
  LandmarkStartTurnAbilities();

  $mainItems = &GetItems($mainPlayer);
  for ($i = count($mainItems) - $itemPieces; $i >= 0; $i -= $itemPieces) {
    $mainItems[$i + 2] = "2";
    $mainItems[$i + 3] = ItemUses($mainItems[$i]);
    ItemStartTurnAbility($i);
  }
  $banishPieces = BanishPieces();
  $arsenalPieces = ArsenalPieces();
  $mainBanish = &GetBanish($mainPlayer);
  for ($i = count($mainBanish) - $banishPieces; $i >= 0; $i -= $banishPieces) {
    if($mainBanish[$i + 1] == "RETURNFIRE"){
      if (!ArsenalFull($mainPlayer) ) {
        $arsenal = &GetArsenal($mainPlayer);
        AddArsenal($mainBanish[$i], $mainPlayer, "BANISH", "UP");
        RemoveBanish($mainPlayer, $i);
        AddCurrentTurnEffect("return_fire_red", $mainPlayer, uniqueID:$arsenal[count($arsenal) - $arsenalPieces + 5]);
      }
      else {
        $mainBanish[$i + 1] = "-";
      }
    }
  }
  $defItems = &GetItems($defPlayer);
  $defItemsCount = count($defItems);
  for ($i = 0; $i < $defItemsCount; $i += $itemPieces) {
    $defItems[$i + 2] = "2";
    $defItems[$i + 3] = ItemUses($defItems[$i]);
    if (isset($defItems[$i + 7]) && $defItems[$i + 7] == "1" && !SuperFrozen($mainPlayer, "THEIRITEMS-$i") && !SuperFrozen($defPlayer, "MYITEMS-$i"))
      $defItems[$i + 7] = "0";//Reset Frozen
  }
  $defCharacter = &GetPlayerCharacter($defPlayer);
  $defCharacterCount = count($defCharacter);
  for ($i = 0; $i < $defCharacterCount; $i += $charPieces) {
    if ($defCharacter[$i+8] == "1" && !SuperFrozen($mainPlayer, "THEIRCHAR-$i") && !SuperFrozen($defPlayer, "MYCHAR-$i")) {
      $defCharacter[$i + 8] = "0";//Reset Frozen
    }
  }
  $defAllies = &GetAllies($defPlayer);
  $defAlliesCount = count($defAllies);
  $allyPieces = AllyPieces();
  for ($i = 0; $i < $defAlliesCount; $i += $allyPieces) {
    if (isset($defAllies[$i+3]) && $defAllies[$i+3] == "1" && !SuperFrozen($mainPlayer, "THEIRALLY-$i") && !SuperFrozen($defPlayer, "MYALLY-$i"))
      $defAllies[$i + 3] = "0";//Reset Frozen
  }
  $defAuras = &GetAuras($defPlayer);
  $defAuraCount = count($defAuras);
  $auraPieces = AuraPieces();
  for ($i = 0; $i < $defAuraCount; $i += $auraPieces) {
    if (($defAuras[$i + 11] ?? 0) == "1" && !SuperFrozen($mainPlayer, "THEIRAURAS-$i") && !SuperFrozen($defPlayer, "MYAURAS-$i"))
      $defAuras[$i + 11] = 0;//Reset Frozen
  }
  $defArsenal = &GetArsenal($defPlayer);
  $defArsenalCount = count($defArsenal);
  for ($i = 0; $i < $defArsenalCount; $i += $arsenalPieces) {
    $defArsenal[$i + 4] = "0";//Reset Frozen
  }
  MZStartTurnMayAbilities();
}

function StartActionPhaseAbilities() {
  CurrentEffectBeginningActionPhaseAbilities();
  AuraBeginningActionPhaseAbilities();
  ItemBeginningActionPhaseAbilities();
}

function MZStartTurnMayAbilities()
{
  global $mainPlayer;
  AddDecisionQueue("FINDINDICES", $mainPlayer, "MZSTARTTURN");
  AddDecisionQueue("SETDQCONTEXT", $mainPlayer, "Choose a start of turn ability to activate (or pass)", 1);
  AddDecisionQueue("MAYCHOOSEMULTIZONE", $mainPlayer, "<-", 1);
  AddDecisionQueue("MZSTARTTURNABILITY", $mainPlayer, "-", 1);
}

function MZStartTurnIndices()
{
  global $mainPlayer;
  $graveyard = &GetDiscard($mainPlayer);
  $cards = "";
  $discardPieces = DiscardPieces();
  for ($i = count($graveyard) - $discardPieces; $i >= 0; $i -= $discardPieces) {
    $card = GetClass($graveyard[$i], $mainPlayer);
    if ($card != "-") $card->DiscardStartTurnTrigger($i);
    switch ($graveyard[$i]) {
      case "thaw_red":
        if (ThawIndices($mainPlayer) != "") $cards = CombineSearches($cards, SearchMultiZoneFormat($i, "MYDISCARD"));
        break;
      case "blacktek_whisperers":
      case "mask_of_perdition":
      case "redback_shroud":
      case "shriek_razors":
        SilverBuyback($mainPlayer, $i);
        break;
      case "loyalty_beyond_the_grave_red":
        $foundLoyalties = SearchDiscard($mainPlayer, nameIncludes:"Loyalty,Beyond,the,Grave");
        if (substr_count($foundLoyalties, ",") >= 1) $cards = CombineSearches($cards, SearchMultiZoneFormat($i, "MYDISCARD"));
        break;
      default:
        break;
    }
  }
  return $cards;
}

function FindEmptyEquipmentSlots($player)
{
  $character = &GetPlayerCharacter($player);
  $slots = ["Head", "Chest", "Arms", "Legs"];
  $occupied = [];
  $occupiedCount = 0;
  $characterCount = count($character);
  $characterPieces = CharacterPieces();
  for ($i = 0; $i + $characterPieces - 1 < $characterCount && $occupiedCount < 4; $i += $characterPieces) {
    if (($character[$i + 1] ?? 0) == 0) continue; // destroyed cards don't occupy a slot
    foreach ($slots as $slot) {
      if (!isset($occupied[$slot]) && ($character[$i + 15] ?? "-") == $slot) {
        $occupied[$slot] = true;
        ++$occupiedCount;
        break;
      }
    }
  }
  $available = [];
  foreach ($slots as $slot) {
    if (!isset($occupied[$slot])) $available[] = $slot;
  }
  // off-hand check
  if (NumOccupiedHands($player) < 2) {
    $offHandOpen = true;
    $Character = new PlayerCharacter($player);
    for ($characterIndex = 0; $characterIndex < $characterCount; ++$characterIndex) {
      $CharacterCard = $Character->Card($characterIndex, true);
      $characterSlot = $CharacterCard->Slot();
      if ($characterSlot == "Off-Hand")
        $offHandOpen = False;
    }
    if ($offHandOpen)
      $available[] = "Off-Hand";
  }
  return $available === [] ? "" : implode(",", $available);
}

function ArsenalStartTurnAbilities()
{
  global $mainPlayer;
  $arsenal = &GetArsenal($mainPlayer);
  $arsenalCount = count($arsenal);
  $arsenalPieces = ArsenalPieces();
  for ($i = 0; $i < $arsenalCount; $i += $arsenalPieces) {
    switch ($arsenal[$i]) {
      case "the_librarian":
      case "minerva_themis":
      case "lady_barthimont":
      case "lord_sutcliffe":
      case "hala_goldenhelm":
      case "chief_rukutan":
        if ($arsenal[$i + 1] == "DOWN") {
          AddDecisionQueue("YESNO", $mainPlayer, "if_you_want_to_turn_".CardLink($arsenal[$i], $arsenal[$i])."_face_up");
          AddDecisionQueue("NOPASS", $mainPlayer, "-");
          AddDecisionQueue("TURNARSENALFACEUP", $mainPlayer, $i, 1);
        }
        break;
      case "the_hand_that_pulls_the_strings":
        if ($arsenal[$i + 1] == "UP") {
          AddCurrentTurnEffect("the_hand_that_pulls_the_strings", $mainPlayer);
        }
      default:
        break;
    }
  }
}

function ArsenalBeginEndPhaseAbilities()
{
  global $mainPlayer;
  $arsenal = &GetArsenal($mainPlayer);
  $arsenalPieces = ArsenalPieces();
  for ($i = count($arsenal) - $arsenalPieces; $i >= 0; $i -= $arsenalPieces) {
    switch ($arsenal[$i]) {
      case "the_hand_that_pulls_the_strings":
        if ($arsenal[$i + 1] == "UP") {
          if(CountItem("silver", $mainPlayer) >= 1) {
            AddDecisionQueue("PASSPARAMETER", $mainPlayer, "silver-1", 1);
            AddDecisionQueue("FINDANDDESTROYITEM", $mainPlayer, "<-", 1);
          }
          else {
            AddDecisionQueue("PASSPARAMETER", $mainPlayer, "MYARS-" . $i, 1);
            AddDecisionQueue("MZADDZONE", $mainPlayer, "MYBOTDECK", 1);
            AddDecisionQueue("MZREMOVE", $mainPlayer, "-", 1);
            AddDecisionQueue("DRAW", $mainPlayer, "-", 1);
          }
        }
        break;
      default:
        break;
    }
  }
}


function ArsenalAttackAbilities()
{
  global $CombatChain, $mainPlayer;
  $attackID = $CombatChain->AttackCard()->ID();
  $arsenal = GetArsenal($mainPlayer);
  $arsenalCount = count($arsenal);
  $arsenalPieces = ArsenalPieces();
  for ($i = 0; $i < $arsenalCount; $i += $arsenalPieces) {
    switch ($arsenal[$i]) {
      case "chief_rukutan":
        if (CardType($attackID) == "AA" && ModifiedPowerValue($attackID, $mainPlayer, "CC", source: $arsenal[$i]) >= 6 && $arsenal[$i + 1] == "UP") ChiefRukutanAbility($mainPlayer, $i);
        break;
      default:
        break;
    }
  }
}

function ArsenalPowerModifier(&$powerModifiers)
{
  global $CombatChain, $mainPlayer;
  $attackID = $CombatChain->AttackCard()->ID();
  $arsenal = GetArsenal($mainPlayer);
  $modifier = 0;
  $arsenalCount = count($arsenal);
  $arsenalPieces = ArsenalPieces();
  for ($i = 0; $i < $arsenalCount; $i += $arsenalPieces) {
    switch ($arsenal[$i]) {
      case "minerva_themis":
        $modifier += ($arsenal[$i + 1] == "UP" && TypeContains($attackID, "W", $mainPlayer) && Is1H($attackID) ? 1 : 0);
        $powerModifiers[] = $arsenal[$i];
        $powerModifiers[] = $modifier;
        break;
      default:
        break;
    }
  }
  return $modifier;
}

function ArsenalHitEffects($check = false): bool
{
  global $CombatChain, $mainPlayer;
  $attackID = $CombatChain->AttackCard()->ID();
  $arsenal = GetArsenal($mainPlayer);
  $arsenalCount = count($arsenal);
  $arsenalPieces = ArsenalPieces();
  for ($i = 0; $i < $arsenalCount; $i += $arsenalPieces) {
    switch ($arsenal[$i]) {
      case "minerva_themis":
        if ($arsenal[$i + 1] == "UP" && TypeContains($attackID, "W", $mainPlayer)) {
          if ($check) return true;
          MinervaThemisAbility($mainPlayer, $i);
        }
        break;
      case "hala_goldenhelm":
        if ($arsenal[$i + 1] == "UP" && TypeContains($attackID, "W", $mainPlayer) && CardSubType($attackID) == "Sword") {
          if ($check) return true;
          HalaGoldenhelmAbility($mainPlayer, $i);
        }
        break;
      default:
        break;
    }
  }
  return false;
}

function ArsenalPlayAttackTriggers()
{
  global $currentPlayer;
  $arsenal = GetArsenal($currentPlayer);
  $arsenalCount = count($arsenal);
  $arsenalPieces = ArsenalPieces();
  for ($i = 0; $i < $arsenalCount; $i += $arsenalPieces) {
    switch ($arsenal[$i]) {
      case "lady_barthimont":
        if ($arsenal[$i + 1] == "UP") AddLayer("TRIGGER", $currentPlayer, $arsenal[$i], uniqueID: $arsenal[$i + 5]);
        break;
      default:
        break;
    }
  }
}

function ArsenalPlayCardAbilities($cardID)
{
  global $currentPlayer;
  $cardType = CardType($cardID);
  $arsenal = GetArsenal($currentPlayer);
  $arsenalCount = count($arsenal);
  $arsenalPieces = ArsenalPieces();
  for ($i = 0; $i < $arsenalCount; $i += $arsenalPieces) {
    switch ($arsenal[$i]) {
      case "lord_sutcliffe":
        if ($arsenal[$i + 1] == "UP" && DelimStringContains($cardType, "A")) LordSutcliffeAbility($currentPlayer, $i);
        break;
      default:
        break;
    }
  }
}

function HasIncreasedAttack()
{
  global $CombatChain, $mainPlayer, $combatChain;
  if ($CombatChain->HasCurrentLink()) {
    $power = CachedTotalPower();
    if (SearchCharacterActive($mainPlayer, "cosmo_scroll_of_ancestral_tapestry") && HasWard($combatChain[0], $mainPlayer) && SubtypeContains($combatChain[0], "Aura", $mainPlayer)) {
      if ($power > WardAmount($combatChain[0], $mainPlayer)) return true;
      else return false;
    }
    if ($power > LinkBasePower()) return true;
  }
  return false;
}

function HasDecreasedAttack()
{
  global $CombatChain, $mainPlayer, $combatChain;
  if ($CombatChain->HasCurrentLink()) {
    $power = CachedTotalPower();
    if (SearchCharacterActive($mainPlayer, "cosmo_scroll_of_ancestral_tapestry") && HasWard($combatChain[0], $mainPlayer) && SubtypeContains($combatChain[0], "Aura", $mainPlayer)) {
      if ($power < WardAmount($combatChain[0], $mainPlayer)) return true;
      else return false;
    }
    if ($power < LinkBasePower()) return true;
  }
  return false;
}

function DamageTrigger($player, $damage, $type, $source, $playerSource)
{
  PrependDecisionQueue("DEALDAMAGE", $player, "MYCHAR-0", 1);
  PrependDecisionQueue("PASSPARAMETER", $player, $damage . "-" . $source . "-" . $type . "-" . $playerSource);
  return $damage;
}

function CanDamageBePrevented($player, $damage, $type, $source = "-")
{
  global $mainPlayer, $CombatChain;
  $extraText = GetHorrorsBuff();
  if ($type == "ARCANE") {
    if (SearchCurrentTurnEffects("swarming_gloomveil_red", $player)) return false;
    if ($source == "deny_redemption_red" && SearchCurrentTurnEffects("deny_redemption_red-PREVENTION", $mainPlayer)) return false;
  }
  if ($source == "runechant" && SearchCurrentTurnEffectsAny(["vynnset", "vynnset_iron_maiden"], $mainPlayer)) return false;
  if (SearchCurrentTurnEffects("beat_of_the_ironsong_blue-PREVENT", $mainPlayer) && $type == "COMBAT") return false;
  if (ShukoActive() && $source == $CombatChain->AttackCard()->ID()) return false;
  if ($type == "COMBAT" && SearchCurrentTurnEffectsAny(["chorus_of_ironsong_yellow", "jagged_edge_red"], $mainPlayer)) return false;
  static $unpreventable = ["rok" => true, "malign_red" => true, "malign_yellow" => true, "malign_blue" => true, "murkmire_grapnel_red" => true, "murkmire_grapnel_yellow" => true, "murkmire_grapnel_blue" => true];
  if (isset($unpreventable[$source]) || isset($unpreventable[$extraText])) return false;
  static $pickToPieces = ["pick_to_pieces_red" => true, "pick_to_pieces_yellow" => true, "pick_to_pieces_blue" => true];
  if ((isset($pickToPieces[$source]) || isset($pickToPieces[$extraText])) && NumAttackReactionsPlayed() > 0) return false;
  if ($source == "war_cry_of_bellona_yellow") return false;
  if ($damage >= 4 && $source == "batter_to_a_pulp_red") return false;
  if (SearchCurrentTurnEffects("step_between_red-PREVENT", $mainPlayer) && $type == "COMBAT") return false;
  return true;
}

function GetDamagePreventionWarning($player, $damage, $type, $source = "-", $separator = "")
{
  if (CanDamageBePrevented($player, $damage, $type, $source)) return "<br>";
  return $separator . "<span style='font-size: 0.8em; color:red;'>**WARNING: THIS DAMAGE IS UNPREVENTABLE**</span><br>";
}

function DealDamageAsync($player, $damage, $type, $source, $playerSource)
{
  global $combatChain, $CS_ArcaneDamagePrevention, $dqVars, $dqState, $mainPlayer, $CombatChain, $CS_ResolvingLayerUniqueID;
  $classState = &GetPlayerClassState($player);
  if ($type == "COMBAT" || $type == "ATTACKHIT") {
    $source = $combatChain[0];
    $uid = TypeContains($source, "AA") ? $CombatChain->AttackCard()->UniqueID() : $CombatChain->AttackCard()->OriginUniqueID();
    SetClassState(1, $CS_ResolvingLayerUniqueID, $uid);
    SetClassState(2, $CS_ResolvingLayerUniqueID, $uid);
  }
  $otherPlayer = 3 - $player;
  $damage = $damage > 0 ? $damage : 0;
  $preventable = CanDamageBePrevented($player, $damage, $type, $source);
  if ($damage > 0) $damage += CurrentEffectDamageModifiers($player, $source, $type);
  if ($damage > 0) $damage += CombatChainDamageModifiers($player, $source, $type);
  $origDamage = $damage;
  if ($preventable) {
    if (ConsumeDamagePrevention($player)) {//If damage can be prevented outright, don't use up your limited damage prevention
      if ($damage > 0) LogDamagePreventedStats($player, $damage);
      return 0;
    }
    if ($type == "ARCANE") {
      if ($damage <= $classState[$CS_ArcaneDamagePrevention]) {
        $classState[$CS_ArcaneDamagePrevention] -= $damage;
        $damage = 0;
      } else {
        $damage -= $classState[$CS_ArcaneDamagePrevention];
        $classState[$CS_ArcaneDamagePrevention] = 0;
      }
      SearchCurrentTurnEffects("enchanted_quiver", $player, remove:true);
    }
  }
  //else: CR 2.0 6.4.10h If damage is not prevented, damage prevention effects are not consumed
  $damage = $damage > 0 ? $damage : 0;
  //Prevention always checked and happens without user selection
  $damage = AuraTakeDamageAbilities($player, $damage, $type, $source);
  $damage = CombatChainTakeDamageAbilities($player, $damage, $type, $source);
  $damage = StackTakeDamageAbilities($player, $damage, $type, $source);

  $dqVars[0] = $damage;
  if ($type == "COMBAT") {
    $dqState[6] = $damage;
    $playerSource = $mainPlayer;
  }
  PrependDecisionQueue("FINALIZEDAMAGE", $player, "$damage,$type,$source,$playerSource");
  //Prevention happens with user selection
  if ($damage > 0) AddDamagePreventionSelection($player, $damage, $type, $preventable, $source);
  if ($source == "runechant") {
    SearchCurrentTurnEffects("vynnset", $otherPlayer, true);
    SearchCurrentTurnEffects("vynnset_iron_maiden", $otherPlayer, true);
  }
  if ($source == "deny_redemption_red") {
    SearchCurrentTurnEffects("deny_redemption_red-PREVENTION", $otherPlayer, true);
  }
  if($damage < $origDamage) LogDamagePreventedStats($player, $origDamage - $damage);

  
  return $damage;
}

function ResetAuraStatus($player)
{
  $auras = &GetAuras($player);
  $aurasCount = count($auras);
  $aurasPieces = AuraPieces();
  for ($i = 0; $i < $aurasCount; $i += $aurasPieces) {
    switch ($auras[$i]) {
      case "runeblood_barrier_yellow":
        $auras[$i + 1] = 2;
        break;
      default:
        break;
    }
  }
}

function AddDamagePreventionSelection($player, $damage, $type, $preventable, $source)
{
  PrependDecisionQueue("PROCESSDAMAGEPREVENTION", $player, $damage . "-" . $preventable . "-" . $type . "-" . $source, 1);
  PrependDecisionQueue("CHOOSEMULTIZONE", $player, "<-", 1);
  PrependDecisionQueue("SETDQCONTEXT", $player, "Choose a card to prevent damage: " . $damage . " damage left", 1);
  PrependDecisionQueue("FINDINDICES", $player, "DAMAGEPREVENTION,$type,$damage,$preventable,$source");
}

function FinalizeDamage($player, $damage, $damageThreatened, $type, $source, $playerSource)
{
  global $otherPlayer, $CS_DamageTaken, $combatChainState, $CCS_AttackTotalDamage, $CS_ArcaneDamageTaken, $defPlayer, $mainPlayer;
  global $CS_DamageDealt, $CS_PowDamageDealt, $CS_DamageDealtToOpponent, $combatChain, $CS_ArcaneDamageDealtToOpponent;
  global $CurrentTurnEffects, $CCS_AttackDamageDealtToHero, $CombatChain, $dqVars, $CS_AllDamageDealtToOpponent;
  $classState = &GetPlayerClassState($player);
  $otherPlayer = 3 - $player;
  if ($damage > 0) {
    if ($source != "NA") {
      $otherCharacter = &GetPlayerCharacter($otherPlayer);
      $characterID = ShiyanaCharacter($otherCharacter[0]);
      DamageDealtAbilities($player, $damage, $type, $source);
      if (($characterID == "briar_warden_of_thorns" || $characterID == "briar") && $otherCharacter[1] == "2" && CardType($source) == "AA") {
        $otherCharacter[1] = 1;
        if ($type != "COMBAT" || !HitEffectsArePrevented($source))
          AddLayer("TRIGGER", $otherPlayer, $characterID, "-", "DAMAGE");
      }
      if ($source == "cryptic_crossing_yellow" && SearchCurrentTurnEffects("cryptic_crossing_yellow", $mainPlayer, true)) {
        WriteLog("Player " . $mainPlayer . " drew a card and Player " . $otherPlayer . " must discard a card");
        Draw($mainPlayer);
        PummelHit();
      }
    }
    AuraDamageTakenAbilities($player, $damage, $source, $playerSource);
    ItemDamageTakenAbilities($player, $damage);
    AuraDamageDealtAbilities($otherPlayer, $damage, $playerSource);
    if (SearchAuras("ode_to_wrath_yellow", $otherPlayer)) {
      LoseHealth(CountAura("ode_to_wrath_yellow", $otherPlayer), $player);
      WriteLog("Lost life from " . CardLink("ode_to_wrath_yellow", "ode_to_wrath_yellow"));
    }
    $classState[$CS_DamageTaken] += $damage;
    if($type == "ARCANE") $dqVars["ARCANEDEALT"] = $damage;
    if ($playerSource == $otherPlayer) IncrementClassState($otherPlayer, $CS_DamageDealtToOpponent, $damage);
    if (IsAllyAttacking()) {
      $allyInd = SearchAlliesForUniqueID($combatChain[8], $otherPlayer);
      $allies = &GetAllies($otherPlayer);
      if($allyInd != -1) $allies[$allyInd + 10] += $damage;
    }
    if ($playerSource == $otherPlayer) IncrementClassState($otherPlayer, $CS_AllDamageDealtToOpponent, $damage);
    // add ally tracking  here
    if ($type !== "COMBAT") SetClassState($playerSource, $CS_DamageDealt, GetClassState($playerSource, $CS_DamageDealt) + $damage);
    else SetClassState($otherPlayer, $CS_PowDamageDealt, GetClassState($otherPlayer, $CS_PowDamageDealt) + $damage);
    if ($player == $defPlayer && $type == "COMBAT" || $type == "ATTACKHIT") IncrementCombatChainState($CCS_AttackTotalDamage, $damage);
    if ($type == "ARCANE") $classState[$CS_ArcaneDamageTaken] += $damage;
    CurrentEffectDamageEffects($player, $source, $type, $damage, $playerSource);
    
    if ($source == $CombatChain->AttackCard()->ID()) {
      AttackDamageAbilitiesTrigger($damage);
      IncrementCombatChainState($CCS_AttackDamageDealtToHero, $damage);
    }
  }
  if ($damage > 0 && ($type == "COMBAT" || $type == "ATTACKHIT") && SearchCurrentTurnEffects("ice_storm_red-2", $otherPlayer) && IsHeroAttackTarget()) {
    for ($i = 0; $i < $damage; ++$i) PlayAura("frostbite", $player, effectController:$otherPlayer);
  }
  if ($playerSource != $player) LogDamageStats($player, $damageThreatened, $damage);
  else LogLifeLossStats($player, $damage); //Self inflicting damage e.g. Flick Knives, Hexagore, etc.
  if ($damage > 0 && $source != "NA" && TypeContains($source, "T")) LogCreatedCardStats(3 - $player, $source, "damage", $damage);
  if ($type == "ARCANE" && $player != $playerSource) IncrementClassState($playerSource, $CS_ArcaneDamageDealtToOpponent, $damage);
  //I believe IncrementClassState resets every turn and is used to activate effects that check if arcane was dealt that turn so I added line below
  if ($type == "ARCANE" && $player != $playerSource) LogArcaneDamageStats($player, $damage);
  WriteLog("Player $player took $damage damage");
  PlayerLoseHealth($damage, $player);
  // mark once per damage instance effects as usable again
  $numCurrentTurnEffects = $CurrentTurnEffects->NumEffects();
  for ($i = 0; $i < $numCurrentTurnEffects; ++$i) {
    $Effect = $CurrentTurnEffects->Effect($i, true);
    if ($Effect->PlayerID() != $player) continue;
    $effectArr = explode("-", $Effect->EffectID());
    switch ($effectArr[0]) {
      case "shelter_from_the_storm_red":
      case "calming_breeze_red":
        if ($effectArr[1] == $Effect->NumUses() + 1)
          $Effect->Replace("$effectArr[0]-" . $Effect->NumUses());
        break;
      default:
        break;
    }
  }
  SetDamageSourceUID("-");
  return $damage;
}

function DamageDealtAbilities($target, $damage, $type, $source)
{
  global $mainPlayer, $combatChainState, $CCS_AttackFused, $EffectContext;
  if (($source == "explosive_growth_red" || $source == "explosive_growth_yellow" || $source == "explosive_growth_blue") && GetCombatChainState($CCS_AttackFused)) AddCurrentTurnEffect($source, $mainPlayer);
  if ($source == "suraya_archangel_of_knowledge") GainHealth($damage, $mainPlayer);
  $EffectContext = $source;
  $card = GetClass($source, $mainPlayer);
  if ($card != "-") $card->DamageDealtAbilities($target, $damage, $type);
}

function DoQuell($targetPlayer, $damage, $preventable = true)
{
  global $CS_PreventionCache;
  $quellChoices = QuellChoices($targetPlayer, $damage);
  if ($quellChoices != "0") {
    PrependDecisionQueue("INCREMENTCLASSSTATEBY", $targetPlayer, $CS_PreventionCache, 1);
    if ($preventable) {
      PrependDecisionQueue("PAYRESOURCES", $targetPlayer, "<-", 1);
      PrependDecisionQueue("AFTERQUELL", $targetPlayer, "-", 1);
    }
    else {
      PrependDecisionQueue("PASSPARAMETER", $targetPlayer, 0, 1);
      PrependDecisionQueue("PAYRESOURCES", $targetPlayer, "<-", 1);
    }
    PrependPayPrompt("BUTTONINPUT", $targetPlayer, $quellChoices);
    PrependDecisionQueue("SETDQCONTEXT", $targetPlayer, "Choose an amount to pay for Quell");
  } else {
    PrependDecisionQueue("PASSPARAMETER", $targetPlayer, "0"); //If no quell, we need to discard the previous last result
  }
}

function DoMbrioBaseVizier($player, $damage)
{
  if ($damage > 0) {
    PrependDecisionQueue("ADDTOLASTRESULT", $player, "{0}", 1);
    PrependDecisionQueue("PASSPARAMETER", $player, 1, 1); //prevent 1 damage
    PrependDecisionQueue("MZREMOVECOUNTER", $player, "<-", 1);
    PrependDecisionQueue("MAYCHOOSEMULTIZONE", $player, "<-", 1);
    PrependDecisionQueue("SETDQCONTEXT", $player, "Choose a ". Cardlink("hyper_driver", "hyper_driver")." to remove a steam counter to prevent one arcane", 1);
    PrependDecisionQueue("MULTIZONEINDICES", $player, "MYITEMS:isSameName=hyper_driver_red");
    PrependDecisionQueue("SETDQVAR", $player, "0", 1); // current damage prevention
  }
}

function PreventLethal($targetPlayer, $damage)
{
  global $CS_NextDamagePrevented;
  if (SearchHandForCard($targetPlayer, "minerva_themis") != "") {
    MZMoveCard($targetPlayer, "MYHAND", "MYBANISH,HAND'-");
    SetClassState($targetPlayer, $CS_NextDamagePrevented, $damage);
  }
  if (SearchArsenalForCard($targetPlayer, "minerva_themis") != "") {
    MZMoveCard($targetPlayer, "MYARS", "MYBANISH,ARS,-");
    SetClassState($targetPlayer, $CS_NextDamagePrevented, $damage);
  }
}

function ProcessDealDamageEffect($cardID)
{
  $set = CardSet($cardID);
  if ($set == "UPR") {
    return UPRDealDamageEffect($cardID);
  }
}

function ArcaneDamagePrevented($player, $cardMZIndex)
{
  $prevented = 0;
  $params = explode("-", $cardMZIndex);
  $zone = $params[0];
  if (!isset($params[1])) return $prevented;
  $index = $params[1];
  $source = match ($zone) {
    "MYCHAR" => GetPlayerCharacter($player),
    "MYITEMS" => GetItems($player),
    "MYAURAS" => GetAuras($player),
    "MYALLY" => GetAllies($player),
    default => [],
  };
  if (!isset($source[$index])) {
    WriteLog("Please report this bug to the developers. " . $zone . " " . $index, highlight:true);
    return $prevented;
  }
  if ($zone == "MYCHAR" && ($source[$index + 1] ?? 0) == 0) return $prevented;
  $cardID = $source[$index];
  $spellVoidAmount = SpellVoidAmount($cardID, $player, $index);
  if ($spellVoidAmount > 0) {
    if ($zone == "MYCHAR") DestroyCharacter($player, $index);
    else if ($zone == "MYITEMS") DestroyItemForPlayer($player, $index);
    else if ($zone == "MYAURAS") DestroyAura($player, $index, destroyedBy: $player);
    else if ($zone == "MYALLY") DestroyAlly($player, $index);
    $prevented += $spellVoidAmount;
    WriteLog(CardLink($cardID, $cardID) . " was destroyed and prevented " . $spellVoidAmount . " arcane damage.");
  }
  return $prevented;
}

function CurrentEffectDamageModifiers($player, $source, $type, $check="-")
{
  global $currentTurnEffects;
  $modifier = 0;
  $currentTurnEffectsPieces = CurrentTurnEffectsPieces();
  if ($type == "ARCANE" && $check != "ARCANE") return $modifier; // arcane only needs to be handled once
  for ($i = count($currentTurnEffects) - $currentTurnEffectsPieces; $i >= 0; $i -= $currentTurnEffectsPieces) {
    $remove = 0;
    $effectID = $currentTurnEffects[$i];
    $card = GetClass($effectID, $currentTurnEffects[$i + 1]);
    if ($card != "-") $modifier += $card->CurrentEffectDamageBuffs($source, $type, $i, $remove, $player);
    switch ($effectID) {
      case "frazzle_red":
      case "frazzle_yellow":
      case "frazzle_blue":
        if ($type == "COMBAT" || $type == "ATTACKHIT") ++$modifier;
        break;
      default:
        break;
    }
    if ($remove == 1) RemoveCurrentTurnEffect($i);
  }
  return $modifier;
}

function CombatChainDamageModifiers($player, $source, $type)
{
  global $chainLinks, $CombatChain;
  $modifier = 0;
  if($type == "ARCANE") return $modifier; //It's already checked upfront for Arcane
  if ($CombatChain->HasCurrentLink()) {
    switch ($CombatChain->AttackCard()->ID()) {
      case "ball_lightning_red":
      case "ball_lightning_yellow":
      case "ball_lightning_blue":
        if (TalentContainsAny($source, "LIGHTNING,ELEMENTAL", $player) && (TypeContains($source, "A") || TypeContains($source, "AA"))) ++$modifier;
        break;
      default:
        break;
    }
  }
  $chainLinksCount = count($chainLinks);
  for ($i = 0; $i < $chainLinksCount; ++$i) {
    if (($chainLinks[$i][2] ?? 0) == 1) {
      switch ($chainLinks[$i][0]) {
        case "ball_lightning_red":
        case "ball_lightning_yellow":
        case "ball_lightning_blue":
          if (TalentContainsAny($source, "LIGHTNING,ELEMENTAL", $player) && (TypeContains($source, "A") || TypeContains($source, "AA"))) ++$modifier;
          break;
        default:
          break;
      }
    }
  }
  return $modifier;
}

function CurrentEffectDamageEffects($target, $source, $type, $damage, $playerSource)
{
  global $currentTurnEffects, $EffectContext, $CombatChain, $CS_ResolvingLayerUniqueID, $mainPlayer;
  $otherPlayer = (OtherPlayer($target));
  $sourceType = CardType($source);
  if ($sourceType == "AA" && (SearchAuras("stamp_authority_blue", 1) || SearchAuras("stamp_authority_blue", 2))) return;
  $AttackCard = $CombatChain->AttackCard();
  $currentTurnEffectsPieces = CurrentTurnEffectsPieces();
  $attackCardID = $AttackCard->ID();
  $isCombat = $type == "COMBAT";
  for ($i = count($currentTurnEffects) - $currentTurnEffectsPieces; $i >= 0; $i -= $currentTurnEffectsPieces) {
    $effectPlayer = $currentTurnEffects[$i + 1];
    if ($effectPlayer != $playerSource) {
      continue;
    }
    if ($isCombat && HitEffectsArePrevented($source)) {
      continue;
    }
    $effectID = $currentTurnEffects[$i];
    if ($source == $attackCardID && !IsCombatEffectActive($effectID, effectIndex:$i)) continue;
    $remove = 0;
    $EffectContext = $effectID;
    $card = GetClass($effectID, $effectPlayer);
    if ($card != "-") $card->CurrentEffectDamageEffect($target, $source, $type, $damage, $remove);
    switch ($effectID) {
      case "blizzard_bolt_red":
      case "blizzard_bolt_yellow":
      case "blizzard_bolt_blue":
      case "chilling_icevein_red":
      case "chilling_icevein_yellow":
      case "chilling_icevein_blue":
        if (IsHeroAttackTarget() && CardType($source) == "AA")
          AddLayer("TRIGGER", $otherPlayer, $effectID, $target, "DAMAGEEFFECT");
        break;
      case "blossoming_spellblade_red":
        if ($source == "blossoming_spellblade_red" && (IsHeroAttackTarget() || $type != "COMBAT"))
          MZMoveCard(OtherPlayer($target), "MYDISCARD:type=A", "MYBANISH,GY,blossoming_spellblade_red", may: true);
        break;
      case "sigil_of_permafrost_red":
      case "sigil_of_permafrost_yellow":
      case "sigil_of_permafrost_blue":
        if ((IsHeroAttackTarget() || IsHeroAttackTarget() == "" && $source != "frostbite") && $type == "ARCANE") {
          PlayAura("frostbite", $target, $damage, effectController:$otherPlayer);
          $remove = 1;
        }
        break;
      case "staff_of_verdant_shoots":
        if ($type == "ARCANE") {
          AddLayer("TRIGGER", $effectPlayer, $effectID);
          $remove = 1;
        }
        break;
      default:
        break;
    }
    if ($remove == 1) RemoveCurrentTurnEffect($i);
  }
  $damageContextUID = GetClassState(1, $CS_ResolvingLayerUniqueID);
  if ($damageContextUID == $AttackCard->UniqueID()) {
    $effects = explode(",",$AttackCard->StaticBuffs());
    foreach ($effects as $effect) {
      $card = GetClass($effect, $mainPlayer);
      if ($card != "-") $card->CurrentEffectDamageEffect($target, $source, $type, $damage, $remove, attached:true);
    }
  }
}

function AttackDamageAbilitiesTrigger($damageDone)
{
  global $combatChain, $defPlayer, $mainPlayer;
  $attackID = $combatChain[0] ?? "";
  switch ($attackID) {
    case "light_it_up_yellow":
      if (IsHeroAttackTarget() && $damageDone >= NumEquipment($defPlayer)) {
        AddLayer("TRIGGER", $defPlayer, $attackID, $damageDone, "COMBAT");
      }
      break;
    case "jolly_bludger_yellow":
      if (IsHeroAttackTarget() && $damageDone > 0) {
        AddLayer("TRIGGER", $mainPlayer, $attackID, $damageDone, "COMBAT");
      }
      break;
    default:
      break;
  }
}

// The only difference between LoseHealth and PlayerLoseHealth is that LoseHealth logs the life lost as damage for the end games stats. 
// For effects like Toxicity, Remorseless, Arakni Tarantula, etc
function LoseHealth($amount, $player)
{
  LogDamageStats($player, $amount, $amount);
  PlayerLoseHealth($amount, $player);
}

function GainHealth($amount, $player, $silent = false, $preventable = true, $fromCardEffect = true)
{
  global $mainPlayer, $CS_HealthGained;
  $otherPlayer = 3 - $player;
  $health = &GetHealth($player);
  $otherHealth = &GetHealth($otherPlayer);
  $p2Char = &GetPlayerCharacter($otherPlayer);
  if ($preventable && SearchCurrentTurnEffects("dread_scythe", $player)) {
    WriteLog(CardLink("dread_scythe") . " prevented you from gaining life");
    return false;
  }
  if ($preventable && SearchCurrentTurnEffectsEitherPlayer("deny_redemption_red")) {
    WriteLog(CardLink("deny_redemption_red", "deny_redemption_red") . " prevented you from gaining life");
    return false;
  }
  if ($preventable && (SearchCharacterForCard($player, "reaping_blade") || SearchCharacterForCard($otherPlayer, "reaping_blade")) && $health > $otherHealth) {
    WriteLog("<span style='color:red;'>🗡️ " . CardLink("reaping_blade", "reaping_blade") . " prevented Player " . $player . " from gaining " . $amount . " life</span>");
    return false;
  }
  if ($preventable && (SearchAurasForCard("parched_terrain_red", 1) != "" || SearchAurasForCard("parched_terrain_red", 2) != "")) {
    WriteLog(CardLink("parched_terrain_red", "parched_terrain_red") . " prevents heroes from gaining " . ($amount == 1 ? "health" : $amount . " health"));
    return false;
  }
  if ((SearchCurrentTurnEffects("poison_the_well_blue", 1, remove: true) || SearchCurrentTurnEffects("poison_the_well_blue", 2, remove: true)) && $preventable) {
    WriteLog("<span style='color:green;'>🧪 Somebody poisoned the water hole.</span>");
    LoseHealth($amount, $player);
    return false;
  }
  if ((SearchCharacterActive($otherPlayer, "vestige_of_flagellation", setInactive:true)) && $preventable) {
    WriteLog("<span style='color:red;'>🩸 My pain gives me vigor!</span>");
    LoseHealth($amount, $otherPlayer);
    PlayAura("vigor", $otherPlayer, $amount);
    return false;
  }
  if (!$silent) WriteLog("💚 Player " . $player . " gained " . $amount . " life");
  IncrementClassState($player, $CS_HealthGained, $amount);
  if($p2Char[0] != "DUMMY" || $player == 1) $health += $amount;
  LogLifeGainedStats($player, $amount);

  if ($player == $mainPlayer) {
    $char = &GetPlayerCharacter($player);
    $charCount = count($char);
    $charPieces = CharacterPieces();
    for ($i = 0; $i < $charCount; $i += $charPieces) {
      if (intval($char[$i + 1]) != 2) continue;
      switch ($char[$i]) {
        case "verdance_thorn_of_the_rose":
          $results = SearchCount(SearchMultiZone($player, "MYBANISH:talent=EARTH"));
          if ($results >= 8) {
            SetArcaneTarget($mainPlayer, $char[$i], 3);
            AddDecisionQueue("SHOWSELECTEDTARGET", $mainPlayer, "<-", 1);
            AddDecisionQueue("ADDTRIGGER", $mainPlayer, $char[$i], 1);
          }
          break;
        case "verdance":
          $results = SearchCount(SearchMultiZone($player, "MYBANISH:talent=EARTH"));
          if ($results >= 4) {
            SetArcaneTarget($mainPlayer, $char[$i], 3);
            AddDecisionQueue("SHOWSELECTEDTARGET", $mainPlayer, "<-", 1);
            AddDecisionQueue("ADDTRIGGER", $mainPlayer, $char[$i], 1);
          }
          break;
        default:
          break;
      }
    }
  }
  return true;
}

// The only difference between LoseHealth and PlayerLoseHealth is that LoseHealth logs the life lost as damage for the end games stats.
function PlayerLoseHealth($amount, $player, $logStats = false)
{
  global $CS_HealthLost, $AIHasInfiniteHP;
  $health = &GetHealth($player);
  $amount = AuraLoseHealthAbilities($player, $amount);
  if($logStats) LogLifeLossStats($player, $amount); //Log the life lost in stats for effects that remove your own life like Beast Within, Flail of Agony, Blooddebt, etc
  if(!$AIHasInfiniteHP) $health -= $amount;
  IncrementClassState($player, $CS_HealthLost, $amount);
}

function IsGameOver()
{
  global $inGameStatus, $GameStatus_Over;
  return $inGameStatus == $GameStatus_Over;
}

function PlayerWon($playerID, $conceded = false, $lethal = false)
{
  //NOTE: These globals might appear to be unused. It's because they're written by ParseGamefile.
  global $winner, $turn, $gameName, $p1id, $p2id, $p1uid, $p2uid, $p1IsChallengeActive, $p2IsChallengeActive, $currentTurn;
  global $p1DeckLink, $p2DeckLink, $inGameStatus, $GameStatus_Over, $firstPlayer, $p1deckbuilderID, $p2deckbuilderID, $CS_SkipAllRunechants, $gameGUID;
  if (IsGameOver()) return;
  $holdResult = $lethal && !IsReplay();
  include_once __DIR__ . "/MenuFiles/ParseGamefile.php";
  SetClassState(1, $CS_SkipAllRunechants, 0);
  SetClassState(2, $CS_SkipAllRunechants, 0);
  SetCachePiece($gameName, 14, 99);//$MGS_GameOver
  $inGameStatus = $GameStatus_Over;
  $turn[0] = "OVER";
  $winner = $playerID;
  if ($playerID == 1 && $p1uid != "") WriteLog("Player 1 (" . substr($p1uid, 0, 20) . ") won! 🎉", $playerID);
  else if ($playerID == 2 && $p2uid != "") WriteLog("Player 2 (" . substr($p2uid, 0, 20) . ") won! 🎉", $playerID);
  elseif ($playerID == 0) {
    WriteLog("The game is a draw! no match stats reported");
  }
  else WriteLog("Player " . $winner . " won! 🎉");
  include_once __DIR__ . "/Libraries/GameResultReporting.php";
  include_once __DIR__ . "/includes/functions.inc.php";
  $gameDirectory = PendingResultDirectory($gameName);
  FinalizePendingGameResult($gameDirectory, true);
  if ($holdResult) {
    $result = null;
    try {
      $result = CompletedGameResult($conceded);
    } catch (Throwable $e) {
      error_log("PlayerWon: CompletedGameResult threw: " . $e->getMessage());
    }
    $matchHistory = [];
    if (!isPlayerAI(2)) {
      try {
        include_once __DIR__ . "/Libraries/MatchHistory.php";
        $matchHistory = MatchHistoryEntries();
      } catch (Throwable $e) {
        error_log("PlayerWon: MatchHistoryEntries threw: " . $e->getMessage());
      }
    }
    StartPendingGameResult($gameDirectory, $result, $matchHistory);
  }
  else {
    try {
      include_once __DIR__ . "/Libraries/GameHealthLog.php";
      FlushGameHealthLog($gameName);
    } catch (Throwable $e) {
      error_log("PlayerWon: FlushGameHealthLog threw: " . $e->getMessage());
    }
  }
  if (isPlayerAI(2)) return;
  try {
    include_once __DIR__ . "/Libraries/HeroMastery.php";
    AwardHeroMastery($conceded);
  } catch (Throwable $e) {
    error_log("PlayerWon: AwardHeroMastery threw: " . $e->getMessage());
  }
  if ($holdResult) return;
  try {
    include_once __DIR__ . "/Libraries/MatchHistory.php";
    RecordMatchHistory();
  } catch (Throwable $e) {
    error_log("PlayerWon: RecordMatchHistory threw: " . $e->getMessage());
  }
  try {
    logCompletedGameStats($conceded);
  } catch (Exception $e) {
    error_log("PlayerWon: logCompletedGameStats threw: " . $e->getMessage());
  }
}

function UnsetChainLinkBanish()
{
  $p1Banish = new Banish(1);
  $p1Banish->UnsetBanishModifier("TCL");
  $p2Banish = new Banish(2);
  $p2Banish->UnsetBanishModifier("TCL");
}

function UnsetCombatChainBanish()
{
  static $combatChainModifiers = ["TCL" => true, "TCC" => true, "TCCGorgonsGaze" => true];
  $p1Banish = new Banish(1);
  $p1Banish->UnsetBanishModifiers($combatChainModifiers);
  $p2Banish = new Banish(2);
  $p2Banish->UnsetBanishModifiers($combatChainModifiers);
}

function ReplaceBanishModifier($player, $oldMod, $newMod)
{
  $banish = new Banish($player);
  $banish->UnsetBanishModifier($oldMod, $newMod);
}

//TT = This Turn
//NT = Next Turn
//INT = Intimidated
function UnsetTurnBanish()
{
  global $defPlayer, $mainPlayer;
  static $turnModifiers = [
    "TT" => true, "INST" => true, "sonic_boom_yellow" => true, "blossoming_spellblade_red" => true,
    "TTFromOtherPlayer" => true, "REMOVEGRAVEYARD" => true, "BOOST" => true,
    "TCL" => true, "TCC" => true, "TCCGorgonsGaze" => true,
    "shadowrealm_horror_red" => true, "spew_shadow_red" => true, "send_packing_yellow" => true,
  ];
  $p1Banish = new Banish(1);
  $p1Banish->UnsetBanishModifiers($turnModifiers);
  $p2Banish = new Banish(2);
  $p2Banish->UnsetBanishModifiers($turnModifiers);
  ReplaceBanishModifier($defPlayer, "NT", "TT");
  ReplaceBanishModifier($defPlayer, "NTSTONERAIN", "STONERAIN");
  ReplaceBanishModifier($defPlayer, "TRAPDOOR", "DOWN");
  ReplaceBanishModifier($mainPlayer, "NTFromOtherPlayer", "TTFromOtherPlayer");
}

function ResetStolenCardsEOT()
{
  global $mainPlayer;
  UnsetItemModifier($mainPlayer, "Temporary-EOT");
  UnsetAllyModifier($mainPlayer, "Temporary-EOT");
  UnsetAuraModifier($mainPlayer, "Temporary-EOT");
}

function ResetStolenCardsEndAction()
{
  global $mainPlayer;
  UnsetItemModifier($mainPlayer, "Temporary");
  UnsetAllyModifier($mainPlayer, "Temporary");
  UnsetAuraModifier($mainPlayer, "Temporary");
}


function UnsetItemModifier($player, $modifier, $newMod = "-") {
  $Items = new Items($player);
  $otherPlayer = 3 - $player;
    for($i = $Items->NumItems() - 1; $i >= 0; --$i) {
      $ItemCard = $Items->Card($i, true);
      $cardModifier = $ItemCard->Modalities();
      if(DelimStringContains($cardModifier, $modifier)) {
        if ($cardModifier == $modifier) $ItemCard->SetModalities("-");
        else {
          $mods = explode(",", $cardModifier);
          $newMods = [];
          foreach ($mods as $mod) {
            if ($mod != $modifier) $newMods[] = $mod;
          }
          $ItemCard->SetModalities(implode(",", $newMods));
        }
        StealItem($player, $ItemCard->Index(), $otherPlayer, "THEIRITEM");
      }
    }
}

function UnsetAllyModifier($player, $modifier, $newMod = "-") {
  $allies = &GetAllies($player);
  $otherPlayer = 3 - $player;
  $allyCount = count($allies);
  $allyPieces = AllyPieces();
  for ($i = 0; $i < $allyCount; $i += $allyPieces) {
    $cardModifier = $allies[$i+14] ?? "-";
    if ($cardModifier == $modifier) {
      $allies[$i+14] = "-";
      StealAlly($player, $i, $otherPlayer, "THEIRALLY", tapState:"-");
    }
  }
}

function UnsetAuraModifier($player, $modifier, $newMod = "-") {
  $auras = &GetAuras($player);
  $otherPlayer = 3 - $player;
  $auraCount = count($auras);
  $auraPieces = AuraPieces();
  for ($i = 0; $i < $auraCount; $i += $auraPieces) {
    $cardModifier = $auras[$i+10] ?? "-";
    if (DelimStringContains($cardModifier, $modifier)) {
      $auras[$i+10] = "-";
      StealAura($player, $i, $otherPlayer, "THEIRAURAS");
    }
  }
}

function GetChainLinkCards($playerID = "", $cardType = "", $exclCardTypes = "", $nameContains = "", $subType = "", $exclCardSubTypes = "", $asMZInd = false, $color = "")
{
  global $combatChain;
  $piecesArr = [];
  $exclCardTypes = explode(",", $exclCardTypes) ?? [];
  // $exclTypeSet = $exclCardTypes !== "" ? array_flip() : [];
  $exclCardSubTypeArray = $exclCardSubTypes !== "" ? explode(",", $exclCardSubTypes) : [];
  $exclCardSubTypeCount = count($exclCardSubTypeArray);

  $combatChainCount = count($combatChain);
  $combatChainPieces = CombatChainPieces();
  for ($i = 0; $i < $combatChainCount; $i += $combatChainPieces) {
    if ($color != "" && !ColorContains($combatChain[$i], $color, $combatChain[$i+1])) continue;
    if ($playerID != "" && $combatChain[$i + 1] != $playerID) continue;
    if ($cardType != "" && !TypeContains($combatChain[$i], $cardType, $playerID)) continue;
    if ($subType != "" && !SubtypeContains($combatChain[$i], $subType)) continue;
    if ($nameContains != "" && !CardNameContains($combatChain[$i], $nameContains, $playerID, partial: true)) continue;
    foreach ($exclCardTypes as $exclCardType) {
      if (TypeContains($combatChain[$i], $exclCardType)) continue 2;
    }
    $excluded = false;
    for ($k = 0; $k < $exclCardSubTypeCount; ++$k) {
      if (SubtypeContains($combatChain[$i], $exclCardSubTypeArray[$k])) { $excluded = true; break; }
    }
    if ($excluded) continue;
    $piecesArr[] = !$asMZInd ? $i : "COMBATCHAINLINK-$i";
    }
  return implode(",", $piecesArr);
}

function GetPastChainLinkCards($playerID = "", $cardType = "", $exclCardTypes = "", $nameContains = "", $subType = "", $exclCardSubTypes = "", $asMZInd = false, $blockingClass = "", $color = "", $subtype = "") {
  global $chainLinks, $mainPlayer;
  $ret = [];
  $exclTypeSet = $exclCardTypes !== "" ? array_flip(explode(",", $exclCardTypes)) : [];
  $exclCardSubTypeArray = $exclCardSubTypes !== "" ? explode(",", $exclCardSubTypes) : [];
  $exclCardSubTypeCount = count($exclCardSubTypeArray);
  $chainLinksCount = count($chainLinks);
  $chainLinksPieces = ChainLinksPieces();
  $needsType = $cardType !== "" || $exclTypeSet !== [];
  $needsSubType = $subType !== "" || $exclCardSubTypeCount > 0;
  for ($i = 0; $i < $chainLinksCount; ++$i) {
    if ($blockingClass != "" && !ClassContains($chainLinks[$i][0], $blockingClass, $mainPlayer)) continue;
    $chainLinkICount = count($chainLinks[$i]);
    for ($j = 0; $j < $chainLinkICount; $j += $chainLinksPieces) {
      $cardID = $chainLinks[$i][$j];
      if ($color != "" && !ColorContains($cardID, $color, $chainLinks[$i][$j + 1])) continue;
      if ($subType != "" && !SubtypeContains($cardID, $subType)) continue;
      $thisType = $needsType ? CardType($cardID) : "";
      $thisSubType = $needsSubType ? CardSubType($cardID) : "";
      if ($playerID != "" && $chainLinks[$i][$j + 1] != $playerID) continue;
      if ($cardType != "" && $thisType != $cardType) continue;
      if ($subType != "" && $thisSubType != $subType) continue;
      if ($nameContains != "" && !CardNameContains($cardID, $nameContains, $playerID, partial: true)) continue;
      if (isset($exclTypeSet[$thisType])) continue;
      $excluded = false;
      if ($thisSubType !== "") {
        for ($k = 0; $k < $exclCardSubTypeCount; ++$k) {
          if (DelimStringContains($thisSubType, $exclCardSubTypeArray[$k])) { $excluded = true; break; }
        }
      }
      if ($excluded) continue;
      if (!$asMZInd) $ret[] = "$j-$i";
      else $ret[] = "PASTCHAINLINK-$j-$i";
    }
  }
  return implode(",", $ret);
}

function GetChainLinkCardIDs($playerID = "", $cardType = "", $exclCardTypes = "", $nameContains = "", $subType = "", $exclCardSubTypes = "")
{
  global $combatChain;
  $cardIDsArr = [];
  $exclTypeSet = $exclCardTypes !== "" ? array_flip(explode(",", $exclCardTypes)) : [];
  $exclCardSubTypeArray = $exclCardSubTypes !== "" ? explode(",", $exclCardSubTypes) : [];
  $exclCardSubTypeCount = count($exclCardSubTypeArray);
  $combatChainCount = count($combatChain);
  $combatChainPieces = CombatChainPieces();
  $needsType = $cardType !== "" || $exclTypeSet !== [];
  $needsSubType = $subType !== "" || $exclCardSubTypeCount > 0;
  for ($i = 0; $i < $combatChainCount; $i += $combatChainPieces) {
    if ($playerID != "" && $combatChain[$i + 1] != $playerID) continue;
    $thisType = $needsType ? CardType($combatChain[$i]) : "";
    $thisSubType = $needsSubType ? CardSubType($combatChain[$i]) : "";
    if ($cardType != "" && $thisType != $cardType) continue;
    if ($subType != "" && $thisSubType != $subType) continue;
    if ($nameContains != "" && !CardNameContains($combatChain[$i], $nameContains, $playerID, partial: true)) continue;
    if (isset($exclTypeSet[$thisType])) continue;
    $excluded = false;
    if ($thisSubType !== "") {
      for ($k = 0; $k < $exclCardSubTypeCount; ++$k) {
        if (DelimStringContains($thisSubType, $exclCardSubTypeArray[$k])) { $excluded = true; break; }
      }
    }
    if ($excluded) continue;
    $cardIDsArr[] = $combatChain[$i];
  }
  return implode(",", $cardIDsArr);
}

function ChainLinkResolvedEffects()
{
  global $mainPlayer, $CCS_WeaponIndex;
  $allies = GetAllies($mainPlayer);
  if (IsAllyAttacking()) {
    $weaponIndex = GetCombatChainState($CCS_WeaponIndex);
    if (isset($allies[$weaponIndex + 2]) && $allies[$weaponIndex + 2] <= 0) {
      DestroyAlly($mainPlayer, $weaponIndex);
    }
  }
}

function ResolutionStepEffectTriggers()
{
  global $currentTurnEffects;
  $currentTurnEffectsPieces = CurrentTurnEffectsPieces();
  static $classExistsCache = [];
  for ($i = count($currentTurnEffects) - $currentTurnEffectsPieces; $i >= 0; $i -= $currentTurnEffectsPieces) {
    $effectID = $currentTurnEffects[$i];
    $dashPos = strpos($effectID, '-');
    if ($dashPos !== false) {
      $effectClass = substr($effectID, 0, $dashPos);
      $parameter = substr($effectID, $dashPos + 1);
    } else {
      $effectClass = $effectID;
      $parameter = '-';
    }
    if (!isset($classExistsCache[$effectClass])) {
      $classExistsCache[$effectClass] = class_exists($effectClass);
    }
    if ($classExistsCache[$effectClass]) {
      $card = new $effectClass($currentTurnEffects[$i + 1]);
      if ($card->ResolutionStepEffectTriggers($parameter, $i)) RemoveCurrentTurnEffect($i);
    }
  }
}

function ResolutionStepCharacterTriggers()
{
  global $mainPlayer, $combatChain, $CombatChain;
  $character = &GetPlayerCharacter($mainPlayer);
  $characterCount = count($character);
  $characterPieces = CharacterPieces();
  for ($i = 0; $i < $characterCount; $i += $characterPieces) {
    $charID = $character[$i];
    switch ($charID) {
      case "nuu_alluring_desire":
      case "nuu":
        if ($CombatChain->HasCurrentLink() && HasStealth($combatChain[0]) && $character[$i + 1] < 3) {
          AddLayer("TRIGGER", $mainPlayer, $charID, $combatChain[0]);
        }
        break;
      default:
        break;
    }
  }
}

function ResolutionStepAttackTriggers()
{
  global $mainPlayer, $defPlayer, $combatChain, $CombatChain, $CS_Transcended;
  if ($CombatChain->HasCurrentLink()) {
    $card = GetClass($combatChain[0], $mainPlayer);
    if ($card != "-") return $card->ResolutionStepAttackTriggers();
    switch ($combatChain[0]) {
      case "virulent_touch_red":
      case "virulent_touch_yellow":
      case "virulent_touch_blue":
        $ccPieces = CombatChainPieces();
        $ccCount = count($combatChain);
        for ($i = $ccPieces; $i < $ccCount; $i += $ccPieces) {
          if ($combatChain[$i + 1] != $defPlayer || $combatChain[$i + 2] != "HAND") continue;
          AddLayer("TRIGGER", $mainPlayer, $combatChain[0]);
          break;
        }
        break;
      case "second_tenet_of_chi_moon_blue":
        if (GetClassState($mainPlayer, $CS_Transcended) > 0) {
          AddLayer("TRIGGER", $mainPlayer, $combatChain[0]);
        }
        break;
      default:
        break;  
    }
  }
}

function ResolutionStepBlockTriggers() {
  global $defPlayer, $CombatChain, $combatChain;
  if ($CombatChain->HasCurrentLink()) {
    $combatChainPieces = CombatChainPieces();
    for ($i = intdiv(count($combatChain), $combatChainPieces) - 1; $i > 0 ; --$i) {
      $chainIndex = $i * $combatChainPieces;
      if (($combatChain[$chainIndex + 1] ?? null) != $defPlayer) continue;
      $card = GetClass($combatChain[$chainIndex] ?? "-", $defPlayer);
      if ($card != "-") $card->ResolutionStepBlockTrigger($i);
    }
  }
}

function CombatChainClosedMainCharacterEffects()
{
  global $chainLinks, $mainPlayer;
  $character = &GetPlayerCharacter($mainPlayer);
  $chainLinksPieces = ChainLinksPieces();
  foreach ($chainLinks as $chainLink) {
    if (!is_array($chainLink)) continue;
    $chainLinkICount = count($chainLink);
    for ($j = 0; $j < $chainLinkICount; $j += $chainLinksPieces) {
      if (!isset($chainLink[$j], $chainLink[$j + 1])) continue;
      if ($chainLink[$j + 1] != $mainPlayer) continue;
      $charIndex = FindCharacterIndex($mainPlayer, $chainLink[$j]);
      if ($charIndex == -1) continue;
      switch ($chainLink[$j]) {
        case "zephyr_needle":
        case "zephyr_needle_r":
          if ($character[$charIndex + 7] == "1") DestroyCharacter($mainPlayer, $charIndex);
          break;
        default:
          break;
      }
    }
  }
}

function CombatChainClosedItemEffects() {
  global $ChainLinks, $defPlayer, $chainLinks;

  $numLinks = $ChainLinks->NumLinks();
  $chainLinkPieces = ChainLinksPieces();
  for ($i = 0; $i < $numLinks; ++$i) {
    $Link = $ChainLinks->GetLink($i);
    $nervesOfSteelActive = $Link->TotalAttack() <= 2 && SearchAuras("nerves_of_steel_blue", $defPlayer);
    $numCards = $Link->NumCards();
    for ($j = 0; $j < $numCards; ++$j) {
      $linkIndex = $j * $chainLinkPieces;
      if (($chainLinks[$i][$linkIndex + 1] ?? "-") != $defPlayer) continue;
      if (!$nervesOfSteelActive) {
        if (HasTemper($chainLinks[$i][$linkIndex] ?? "-")) {
          // there will be issues if nitro mechanoid is blocking on the combat chain and gets stolen
          $defItems = new Items($defPlayer);
          $blockingItem = $defItems->FindCardUID($chainLinks[$i][$linkIndex + 8] ?? "");
          $blockingItem->AddDefCounters(-1);
          $blockingItem->ToggleOnChain(0);
          $blockingItemID = $blockingItem->CardID();
          if (ModifiedBlockValue($blockingItemID, $defPlayer, "CC", "", $blockingItem->UniqueID()) + $blockingItem->NumDefCounters() + BlockModifier($blockingItemID, "CC", 0, "$i,$j") + ($chainLinks[$i][$linkIndex + 5] ?? 0) <= 0) {
            $blockingItem->Destroy();
          }
        }
      }
    }
  }
}

function CombatChainClosedCharacterEffects()
{
  global $chainLinks, $defPlayer, $chainLinkSummary, $mainPlayer, $ChainLinks;
  $character = &GetPlayerCharacter($defPlayer);
  $mainChar = &GetPlayerCharacter($mainPlayer);
  $chainLinksCount = count($chainLinks);
  $chainLinksPieces = ChainLinksPieces();
  $chainLinkSummaryPieces = ChainLinkSummaryPieces();
  for ($i = 0; $i < $chainLinksCount; ++$i) {
    if (!isset($chainLinks[$i]) || !is_array($chainLinks[$i])) continue;
    $Link = $ChainLinks->GetLink($i);
    $nervesOfSteelActive = $Link->TotalAttack() <= 2 && SearchAuras("nerves_of_steel_blue", $defPlayer);
    $chainLinkICount = count($chainLinks[$i]);
    for ($j = 0; $j < $chainLinkICount; $j += $chainLinksPieces) {
      if ($chainLinks[$i][$j + 1] != $defPlayer) continue;
      $charIndex = FindCharacterIndexUniqueID($defPlayer, $chainLinks[$i][$j + 8]);
      if ($charIndex == -1) {
        $charIndex = SearchCharacterForUniqueID($chainLinks[$i][$j + 8], $mainPlayer);
        if ($charIndex == -1) continue;
        $equipCharacter = &$mainChar;
        $equipPlayer = $mainPlayer;
      }
      else {
        $equipCharacter = &$character;
        $equipPlayer = $defPlayer;
      }
      // Looks like sometimes the origin unique ID of cards blocking from hand can get mixed up
      if ($equipCharacter[$charIndex] != $chainLinks[$i][$j]) continue;
      if ($chainLinks[$i][$j] == "carrion_husk") {
        $character[$charIndex + 1] = 0;
        BanishCardForPlayer($chainLinks[$i][$j], $defPlayer, "EQUIP", "NA");
      }
      if (!$nervesOfSteelActive) {
        if (HasTemper($chainLinks[$i][$j])) {
          if (SubtypeContains($chainLinks[$i][$j], "Item")) {
            // there will be issues if nitro mechanoid is blocking on the combat chain and gets stolen
            $defItems = new Items($defPlayer);
            $blockingItem = $defItems->FindCardUID($chainLinks[$i][$j + 8]);
            $blockingItem->AddDefCounters(-1);
            $blockingItem->ToggleOnChain(0);
            $blockingItemID = $blockingItem->CardID();
            if (ModifiedBlockValue($blockingItemID, $defPlayer, "CC", "", $blockingItem->UniqueID()) + $blockingItem->NumDefCounters() + BlockModifier($blockingItemID, "CC", 0, "$i,$j") + $chainLinks[$i][$j + 5] <= 0) {
              $blockingItem->Destroy();
            }
          }
          else {
            if ($equipCharacter[$charIndex + 1] != 0 && $equipCharacter[$charIndex + 6] != 0) {
              $equipCharacter[$charIndex + 4] -= 1; //Add -1 block counter
              $equipCharacter[$charIndex + 6] = 0;
            }
            if (ModifiedBlockValue($equipCharacter[$charIndex], $defPlayer, "CC", "", $chainLinks[$i][$j + 8]) + $equipCharacter[$charIndex + 4] + BlockModifier($equipCharacter[$charIndex], "CC", 0, "$i,$j") + $chainLinks[$i][$j + 5] <= 0) {
              DestroyCharacter($equipPlayer, $charIndex, animateDestroy: true);
            }
          }
        }
        elseif (HasBattleworn($chainLinks[$i][$j]) && $equipCharacter[$charIndex + 1] != 0) {
          $equipCharacter[$charIndex + 4] -= 1;//Add -1 block counter
        }
      }
      if (HasGuardwell($chainLinks[$i][$j]) && $equipCharacter[$charIndex + 1] != 0) {

        $blockModifier = ModifiedBlockValue($equipCharacter[$charIndex], $defPlayer, "CC", "", $chainLinks[$i][$j + 8]) + $equipCharacter[$charIndex + 4] + BlockModifier($equipCharacter[$charIndex], "CC", 0, "$i,$j") + $chainLinks[$i][$j + 5];//Add -block value counter
        if (IsWeapon($chainLinks[$i][0], "PLAY") && match($chainLinks[$i][$j]) {
          "blade_beckoner_helm", "blade_beckoner_plating", "blade_beckoner_gauntlets", "blade_beckoner_boots" => true,
          default => false
        }) {
          $blockModifier += 1;
        }
        $blockModifier = $blockModifier < 0 ? 0 : $blockModifier;
        $equipCharacter[$charIndex + 4] -= $blockModifier;
      } 
      elseif (HasBladeBreak($chainLinks[$i][$j]) && $equipCharacter[$charIndex + 1] != 0) {
        DestroyCharacter($equipPlayer, $charIndex, animateDestroy: true);
      }
      switch ($chainLinks[$i][$j]) {
        case "phantasmal_footsteps":
          if (!DelimStringContains($chainLinkSummary[$i * $chainLinkSummaryPieces + 3], "ILLUSIONIST") && $chainLinkSummary[$i * $chainLinkSummaryPieces + 1] >= 6) {
            DestroyCharacter($defPlayer, FindCharacterIndex($defPlayer, "phantasmal_footsteps"), animateDestroy: true);
          }
          break;
        case "ironhide_helm":
        case "ironhide_plate":
        case "ironhide_gauntlet":
        case "ironhide_legs":
          $charIndex = FindCharacterIndex($defPlayer, $chainLinks[$i][$j]);
          if (SearchCurrentTurnEffects($chainLinks[$i][$j], $defPlayer, true)) DestroyCharacter($defPlayer, $charIndex, animateDestroy: true); //Ironhide
          break;
        case "bone_vizier":
          $deck = new Deck($defPlayer);
          if ($deck->Reveal() && ModifiedPowerValue($deck->Top(), $defPlayer, "DECK", source: "bone_vizier") < 6) {
            $card = $deck->AddBottom($deck->Top(remove: true), "DECK");
            WriteLog("⬇️ " . CardLink("bone_vizier", "bone_vizier") . " put " . CardLink($card, $card) . " on the bottom of your deck");
          }
          break;
        default:
          break;
      }
    }
  }
}

function CountDefendingCards(callable $counter)
{
  global $CombatChain, $defPlayer;
  $num = 0;
  $numCards = $CombatChain->NumCardsActiveLink();
  for ($i = 0; $i < $numCards; ++$i) {
    $chainCard = $CombatChain->Card($i, cardNumber: true);
    if ($chainCard->PlayerID() == $defPlayer) $num += (int)$counter($chainCard);
  }
  return $num;
}

function NumDefendedFromHand()
{
  // this used to explicitly exclude instant cards and I don't know why, removing for now
  return CountDefendingCards(fn($chainCard) => $chainCard->From() == "HAND");
}

function NumCardsBlocking()
{
  // for some reason this explicitly excluded instants, not sure why, removing for now
  return CountDefendingCards(fn($chainCard) => CardType($chainCard->ID()) != "C");
}

function NumCardsNonEquipBlocking()
{
  return CountDefendingCards(fn($chainCard) => !TypeContains($chainCard->ID(), "E"));
}

function NumAttacksBlocking()
{
  return CountDefendingCards(fn($chainCard) => CardType($chainCard->ID()) == "AA");
}

function NumActionsBlocking()
{
  return CountDefendingCards(function ($chainCard) {
    $count = 0;
    $chainCardID = $chainCard->ID();
    $type = CardType($chainCardID);
    if (DelimStringContains($type, "A") || $type == "AA") ++$count;
    if (DelimStringContains($type, "E")) {
      if (SubtypeContains($chainCardID, "Evo") && $chainCardID != "teklovossen_the_mechropotentb" && $chainCardID != "nitro_mechanoidb") {
        if (CardType(GetCardIDBeforeTransform($chainCardID)) == "A") ++$count;
      }
    }
    return $count;
  });
}

function NumDefendedMatchingColor($cardID) {
  global $CombatChain, $defPlayer;
  $count = 0;
  for ($i = 1; $i < $CombatChain->NumCardsActiveLink(); ++$i) {
    $ChainCard = $CombatChain->Card($i, true);
    if (ColorContains($ChainCard->ID(), ColorOverride($cardID, $defPlayer), $defPlayer))
      ++$count;
  }
  return $count;
}

function NumNonBlocksDefending()
{
  return CountDefendingCards(fn($chainCard) => !TypeContains($chainCard->ID(), "B"));
}

function GetCardIDBeforeTransform($cardID)
{
  $pos = strrpos($cardID, "_");
  return $pos !== false ? substr($cardID, 0, $pos) : $cardID;
}

function PlayerHasLessHealth($player)
{
  $otherPlayer = 3 - $player;
  $playerHealth = GetHealth($player);
  $otherPlayerHealth = GetHealth($otherPlayer);
  $playerHasLineCrossers = FindCharacterIndex($player, "line_crossers") != -1;
  $otherPlayerHasLineCrossers = FindCharacterIndex($otherPlayer, "line_crossers") != -1;
  if ($playerHealth == $otherPlayerHealth) {
    if ($playerHasLineCrossers && $otherPlayerHasLineCrossers) return true;
    if ($playerHasLineCrossers && !$otherPlayerHasLineCrossers) return false;
    if (!$playerHasLineCrossers && $otherPlayerHasLineCrossers) return true;
  }
  return $playerHealth < $otherPlayerHealth;
}

function GetIndices($count, $add = 0, $pieces = 1, $zone="")
{
  $indices = [];
  if ($zone == "") {
    for ($i = 0; $i < $count; $i += $pieces) {
      $indices[] = $i + $add;
    }
  } else {
    for ($i = 0; $i < $count; $i += $pieces) {
      $indices[] = "$zone-" . $i + $add;
    }
  }
  return implode(",", $indices);
}

function RollDie($player, $fromDQ = false, $subsequent = false, $reroll = false, $forcedRoll = 0)
{
  global $CS_DieRoll;
  if ($forcedRoll > 0) {
    WriteLog("🎲<b>" . $forcedRoll . "</b> was rolled.");
    AddEvent("ROLL", $forcedRoll);
    SetClassState($player, $CS_DieRoll, $forcedRoll);
    AfterDieRoll($player);
    return;
  }
  $otherPlayer = 3 - $player;
  $numRolls = 1 + CountCurrentTurnEffects("ready_to_roll_blue", $player);
  $highRoll = 0;
  for ($i = 0; $i < $numRolls; ++$i) {
    $roll = GetRandom(1, 6, $reroll);
    WriteLog("🎲<b>" . $roll . "</b> was rolled.");
    if ($roll > $highRoll) $highRoll = $roll;
  }
  AddEvent("ROLL", $highRoll);
  SetClassState($player, $CS_DieRoll, $highRoll);
  $playerHasGamblersGloves = HasGamblersGloves($player);
  $otherPlayerHasGamblersGloves = HasGamblersGloves($otherPlayer);
  if (($playerHasGamblersGloves || $otherPlayerHasGamblersGloves) && !$reroll) {
    if ($fromDQ && !$subsequent) PrependDecisionQueue("AFTERDIEROLL", $player, "-");
    if ($playerHasGamblersGloves) GamblersGlovesReroll($player, $player); // reroll your own
    if ($otherPlayerHasGamblersGloves) GamblersGlovesReroll($otherPlayer, $player); //reroll ops
    if (!$fromDQ && !$subsequent) AddDecisionQueue("AFTERDIEROLL", $player, "-");
  } else if (!$reroll) {
    AfterDieRoll($player);
  }
}

function AfterDieRoll($player)
{
  global $CS_DieRoll, $CS_HighestRoll;
  $roll = GetClassState($player, $CS_DieRoll);
  $skullCrusherIndex = FindCharacterIndex($player, "skull_crushers");
  if ($skullCrusherIndex > -1 && IsCharacterAbilityActive($player, $skullCrusherIndex)) {
    if ($roll == 1) {
      WriteLog(CardLink("skull_crushers", "skull_crushers") . " was destroyed");
      DestroyCharacter($player, $skullCrusherIndex);
    }
    if ($roll == 5 || $roll == 6) {
      WriteLog(CardLink("skull_crushers", "skull_crushers") . " gives +1 this turn");
      AddCurrentTurnEffect("skull_crushers", $player);
    }
  }
  if ($roll > GetClassState($player, $CS_HighestRoll)) SetClassState($player, $CS_HighestRoll, $roll);
}

function HasGamblersGloves($player)
{
  $gamblersGlovesIndex = FindCharacterIndex($player, "gamblers_gloves");
  return $gamblersGlovesIndex != -1 && IsCharacterAbilityActive($player, $gamblersGlovesIndex);
}

function IsCharacterAbilityActive($player, $index, $checkGem = false)
{
  $character = &GetPlayerCharacter($player);
  if (!isset($character[$index])) return false;
  if ($checkGem && ($character[$index + 9] ?? 0) == 0) return false;
  if (($character[$index + 12] ?? "DOWN") == "DOWN") return false;
  return $character[$index + 1] == 2;
}

function PromptSnoozeSourceIndex($player)
{
  global $turn, $EffectContext, $decisionQueue;
  if (($turn[0] ?? "") != "YESNO" || ($turn[1] ?? 0) != $player) return -1;
  $character = &GetPlayerCharacter($player);
  $characterCount = count($character);
  $characterPieces = CharacterPieces();
  $source = trim((string)$EffectContext);
  if ($source != "" && $source != "-" && !in_array("RESUMEPAYING", $decisionQueue ?? [], true)) {
    for ($i = 0; $i < $characterCount; $i += $characterPieces) {
      if ($character[$i] != $source || ($character[$i + 1] ?? 0) == 0) continue;
      if (($character[$i + 9] ?? 2) == 1 || TypeContains($source, "E", $player)) return $i;
    }
  }
  $text = (string)($turn[2] ?? "") . " " . (string)GetDQHelpText();
  preg_match_all("/WebpImages\/([^.'\"]+)\.webp|\{\{([^|}]+)\|/", $text, $matches);
  $linked = [];
  foreach (array_merge($matches[1], $matches[2]) as $cardID) {
    if ($cardID !== "") $linked[str_replace(" ", "_", $cardID)] = true;
  }
  $found = -1;
  for ($i = 0; $i < $characterCount; $i += $characterPieces) {
    if (!isset($linked[$character[$i]]) || ($character[$i + 1] ?? 0) == 0 || !TypeContains($character[$i], "E", $player)) continue;
    if ($found >= 0) return -1;
    $found = $i;
  }
  return $found;
}

function IsPromptGemSnoozable($player, $index)
{
  $character = &GetPlayerCharacter($player);
  return ($character[$index + 9] ?? 2) == 1 && CharacterDefaultActiveState($character[$index]) == 1;
}

function IsPromptSnoozed($player)
{
  global $currentTurnEffects;
  $index = PromptSnoozeSourceIndex($player);
  if ($index < 0) return false;
  $character = &GetPlayerCharacter($player);
  $uniqueID = $character[$index + 11] ?? "-";
  $effectCount = count($currentTurnEffects);
  $effectPieces = CurrentTurnEffectsPieces();
  for ($i = 0; $i < $effectCount; $i += $effectPieces) {
    if (($currentTurnEffects[$i] == "GEMSNOOZE" || $currentTurnEffects[$i] == "PROMPTSNOOZE")
      && $currentTurnEffects[$i + 1] == $player && $currentTurnEffects[$i + 2] == $uniqueID) return true;
  }
  return false;
}

function ClearGemSnooze($player, $uniqueID)
{
  global $currentTurnEffects;
  $effectPieces = CurrentTurnEffectsPieces();
  for ($i = count($currentTurnEffects) - $effectPieces; $i >= 0; $i -= $effectPieces) {
    if ($currentTurnEffects[$i] == "GEMSNOOZE" && $currentTurnEffects[$i + 1] == $player && $currentTurnEffects[$i + 2] == $uniqueID) RemoveCurrentTurnEffect($i);
  }
}

function GetDieRoll($player)
{
  global $CS_DieRoll;
  return GetClassState($player, $CS_DieRoll);
}

function ClearDieRoll($player)
{
  global $CS_DieRoll;
  return SetClassState($player, $CS_DieRoll, 0);
}


function GetBanishModifier($index)
{
  global $currentPlayer;
  $banish = GetBanish($currentPlayer);
  if (isset($banish[$index + 1])) {
    $meta = $banish[$index + 1];
    $dashPos = strpos($meta, '-');
    return $dashPos !== false ? substr($meta, 0, $dashPos) : $meta;
  }
  return "";
}

function CanPlayAsInstant($cardID, $index = -1, $from = "", $secondCheck = false, $skipAbilities = false)
{
  global $currentPlayer, $CS_NextWizardNAAInstant, $CS_NextNAAInstant, $CS_CharacterIndex, $CS_ArcaneDamageTaken, $CS_NumWizardNonAttack;
  global $mainPlayer, $CS_PlayedAsInstant, $CS_HealthLost, $CS_NumAddedToSoul, $layers, $CombatChain;
  global $CCS_EclecticMag, $CS_ArcaneDamageDealt, $currentTurnEffects, $CurrentTurnEffects;
  $otherPlayer = 3 - $currentPlayer;

  // cards whose ability lets you play them at instant speed
  $card = GetClass($cardID, $currentPlayer);
  if ($card != "-" && $card->CanPlayAsInstant($index, $from)) return true;
  switch ($cardID) {
    case "snapback_red":
    case "snapback_yellow":
    case "snapback_blue":
      if (GetClassState($currentPlayer, $CS_NumWizardNonAttack)) return true;
      break;
    case "rejuvenate_red":
    case "rejuvenate_yellow":
    case "rejuvenate_blue":
      if (PlayerHasFused($currentPlayer)) return true;
      break;
    case "blessing_of_salvation_red":
    case "blessing_of_salvation_yellow":
    case "blessing_of_salvation_blue":
    case "cleansing_light_red":
    case "cleansing_light_yellow":
    case "cleansing_light_blue":
      if (GetClassState($currentPlayer, $CS_NumAddedToSoul) > 0) return true;
      break;
    case "rattle_bones_red":
      if (GetClassState($otherPlayer, $CS_ArcaneDamageTaken) > 0) return true;
      break;
    case "funeral_moon_red":
    case "requiem_for_the_damned_red":
    case "cull_red":
      if (str_contains($from, "THEIR")) return false; //only the owner can play it at instant speed
      if (GetClassState($currentPlayer, $CS_HealthLost) > 0 || GetClassState($otherPlayer, $CS_HealthLost) > 0) return true;
      break;
    case "astral_etchings_red":
    case "astral_etchings_yellow":
    case "astral_etchings_blue":
      if (SearchAuras("spectral_shield", $currentPlayer)) return true;
      break;
    case "succumb_to_temptation_yellow":
      if (GetClassState($currentPlayer, $CS_ArcaneDamageDealt) > 0) return true;
      break;
    default:
      break;
  }

  if (SearchItemForIndex("spirit_of_eirina_yellow", $currentPlayer) != -1 && CardNameContains($cardID, "Lumina Ascension", $currentPlayer)) return true;
  $cardType = CardType($cardID);
  $subtype = CardSubType($cardID);
  $cardTypeIsAction = DelimStringContains($cardType, "A");
  $subtypeIsAura = DelimStringContains($subtype, "Aura");
  $isStaticType = IsStaticType($cardType, $from, $cardID);
  if ($cardTypeIsAction && GetClassState($currentPlayer, $CS_NextWizardNAAInstant) && ClassContains($cardID, "WIZARD", $currentPlayer)) return true;
  if (!$isStaticType && $cardTypeIsAction && GetClassState($currentPlayer, $CS_NextNAAInstant)) return true;
  if ($cardTypeIsAction && $currentPlayer == $mainPlayer && GetCombatChainState($CCS_EclecticMag)) return true;
  if ($cardType == "C" || $cardType == "E" || $cardType == "W") {
    if ($index == -1) $index = GetClassState($currentPlayer, $CS_CharacterIndex);
    if (SearchCharacterEffects($currentPlayer, $index, "INSTANT")) return true;
  }
  if ($from == "BANISH") {
    $mod = GetBanishModifier($index);
    if (DelimStringContains($cardType, "I") && ($mod == "TCL" || $mod == "TT" || $mod == "TCC" || $mod == "NT" || $mod == "spew_shadow_red") || $mod == "INST" || $mod == "sonic_boom_yellow" || $mod == "blossoming_spellblade_red") return true;
    static $huxley = ["huxley" => true, "huxley_racketeer" => true];
    if ($CurrentTurnEffects->HasAnyEffectID($huxley)) {
      $banishCard = new BanishCard($currentPlayer, $index);
      if ($CurrentTurnEffects->HasAnySpecificEffect($huxley, $banishCard->UniqueID(), $currentPlayer)) return true;
    }
  }
  if (GetClassState($currentPlayer, $CS_PlayedAsInstant) == "1") return true;
  if (SearchCurrentTurnEffects("meridian_pathway", $currentPlayer) && SubtypeContains($cardID, "Aura", $currentPlayer) && $from != "PLAY") return true;
  if (DelimStringContains($subtype, "Evo") && GetResolvedAbilityType($cardID, $from, $currentPlayer) != "AA") {
    if (SearchCurrentTurnEffectsAny(["teklovossen_esteemed_magnate", "teklovossen"], $currentPlayer)) return true;
    if (SearchCurrentTurnEffectsForCycle("scrap_compactor_red", "scrap_compactor_yellow", "scrap_compactor_blue", $currentPlayer)) return true;
  }
  if ($from == "ARS" && $cardTypeIsAction && $currentPlayer != $mainPlayer) {
    $otherCharacter = &GetPlayerCharacter($otherPlayer);
    if (ColorContains($cardID, 3, $currentPlayer) && (SearchCharacterActive($currentPlayer, "iyslander") || SearchCharacterActive($currentPlayer, "iyslander_stormbind") || SearchCharacterActive($currentPlayer, "shiyana_diamond_gemini") && SearchCurrentTurnEffects($otherCharacter[0] . "-SHIYANA", $currentPlayer) && IsIyslander($otherCharacter[0]))) return true;
    $arsenal = &GetArsenal($currentPlayer);
    $arsenalCount = count($arsenal);
    $arsenalPieces = ArsenalPieces();
    $currentTurnEffectsPieces = CurrentTurnEffectsPieces();
    $currentTurnEffectsCount = count($currentTurnEffects);
    $chainReactionUIDs = [];
    for ($j = 0; $j < $currentTurnEffectsCount; $j += $currentTurnEffectsPieces) {
      if ($currentTurnEffects[$j + 1] == $currentPlayer) {
        $eff = $currentTurnEffects[$j];
        if (str_starts_with($eff, "chain_reaction_yellow-")) {
          $chainReactionUIDs[substr($eff, 22)] = true;
        }
      }
    }
    if (!empty($chainReactionUIDs)) {
      for ($i = 0; $i < $arsenalCount; $i += $arsenalPieces) {
        if (isset($chainReactionUIDs[$arsenal[$i + 5]])) return true;
      }
      $layersCount = count($layers);
      $layersPieces = LayerPieces();
      for ($i = 0; $i < $layersCount; $i += $layersPieces) {
        if (isset($chainReactionUIDs[$layers[$i + 5]])) return true;
      }
    }
  }
  if ($subtypeIsAura && ClassContains($cardID, "ILLUSIONIST", $currentPlayer)) {
    $cardCost = CardCost($cardID, $from);
    $currentTurnEffectsPieces = CurrentTurnEffectsPieces();
    $currentTurnEffectsCount = count($currentTurnEffects);
    for ($j = 0; $j < $currentTurnEffectsCount; $j += $currentTurnEffectsPieces) {
      if ($currentTurnEffects[$j + 1] != $currentPlayer) continue;
      $effect = $currentTurnEffects[$j];
      if ($effect === "vengeful_apparition_red-INST" && $cardCost <= 2) return true;
      if ($effect === "vengeful_apparition_yellow-INST" && $cardCost <= 1) return true;
      if ($effect === "vengeful_apparition_blue-INST" && $cardCost <= 0) return true;
    }
  }
  if ($subtypeIsAura && SearchCurrentTurnEffects("fluttersteps", $currentPlayer)) return true;
  $isReactionPhase = IsReactionPhase();
  $abilityType = "-";
  if ($isStaticType && $isReactionPhase) $abilityType = GetAbilityType($cardID, $index, $from);
  if (($cardType == "AR" || $abilityType == "AR" && $isStaticType) && $isReactionPhase && $currentPlayer == $mainPlayer) return true;
  if (($cardType == "DR" || $abilityType == "DR" && $isStaticType) && $isReactionPhase && $currentPlayer != $mainPlayer && IsDefenseReactionPlayable($cardID, $from)) return true;
  if ($from == "DECK" && (SearchCharacterActive($currentPlayer, "dash_io") || SearchCharacterActive($currentPlayer, "dash_database"))) return true;

  if (!$skipAbilities && (!$secondCheck || ($layers[0] ?? "-") == "ABILITY")) { // when checking if something *was* played at instant speed, this check only makes sense if the ability was used
    if ($card != "-") return $card->CanActivateAsInstant($index, $from); //rename this function to "CanActivateAsInstant"
    // cards that can be *activated* at instant speed
    if (in_array($cardID, WINDUP_STYLE_CARDS, true) || in_array($cardID, ARCANE_ABILITY_ACTION_CARDS, true)) {
      switch ($cardID) { // group members with extra activation conditions
        case "burn_bare":
          if ($from != "HAND") return false;
          return IsPhantasmActive();
        case "fearless_confrontation_blue":
          if ($from != "HAND") return false;
          if ($CombatChain->HasCurrentLink()) return true;
          if (IsLayerStep()) return true;
          if (IsResolutionStep()) return true;
          return false;
        default:
          return $from == "HAND";
      }
    }
    switch ($cardID) {
      case "haunting_rendition_red":
      case "mental_block_blue":
      case "shelter_from_the_storm_red":
      case "war_cry_of_themis_yellow":
      case "war_cry_of_bellona_yellow":
        return $from == "HAND";
      case "light_up_the_leaves_red":
        return $from == "HAND" && SearchCount(SearchHand($currentPlayer, talent: "EARTH")) > 1;
      default:
        break;
    }
  }
  return false;
}

function ClassOverride($cardID, $player, $owner="-")
{
  global $currentTurnEffects;
  if (!is_numeric($player) || (int)$player < 1 || (int)$player > 2) return CardClass($cardID);
  $player = (int)$player;
  $owner = $owner == "-" ? $player : $owner;
  $ownerCharacter = GetPlayerCharacter($owner);
  $heroID = $ownerCharacter[0] ?? "-";
  if (($heroID == "min_mad" || $heroID == "min_half_mad") && ($ownerCharacter[1] ?? 0) < 3)
    return "";
  $prefix = "";
  // With the rules as of today it's correct. HVY Release Notes Disclaimer. CR2.6 - 6.3.6. Continuous effects that remove a property, or part of a property, from an object do not removeproperties, or parts of properties, that were added by another effect.
  if (HasUniversal($cardID)) { //Universal
    $mainCharacter = GetPlayerCharacter($player);
    $prefix = CardClass($mainCharacter[0]) . ",";
  }
  if (($heroID == "min_genius" || $heroID == "min_half_genius") && ($ownerCharacter[1] ?? 0) < 3)
    $prefix = "MECHANOLOGIST,";
  if (SearchCurrentTurnEffectsForIndex("phantasmal_symbiosis_yellow", $player) != -1
    && SearchCurrentTurnEffects("phantasmal_symbiosis_yellow-" . GamestateSanitize(CardName($cardID)), $player)) { //Phantasmal Symbiosis
    $prefix .= "ILLUSIONIST,";
  }

  $count = count($currentTurnEffects);
  $eraseFaceRed = false;
  if ($count > 0) {
    $pieces = CurrentTurnEffectPieces();
    $otherCharacter = GetPlayerCharacter(3 - $player);
    $shiyanaTarget = $otherCharacter[0] . "-SHIYANA";
    $shiyanaFound = false;
    for ($i = 0; $i < $count; $i += $pieces) {
      if (!isset($currentTurnEffects[$i + 1]) || $currentTurnEffects[$i + 1] != $player) continue;
      $effectID = $currentTurnEffects[$i];
      switch ($effectID) {
        case "phantasmify_red":
        case "phantasmify_yellow":
        case "phantasmify_blue":
        case "veiled_intentions_red":
        case "veiled_intentions_yellow":
        case "veiled_intentions_blue":
        case "transmogrify_red":
        case "transmogrify_yellow":
        case "transmogrify_blue":
          $prefix .= "ILLUSIONIST,";
          break;
        case "erase_face_red":
          $eraseFaceRed = true;
          break;
        default:
          if ($effectID === $shiyanaTarget) $shiyanaFound = true;
          break;
      }
    }
    if ($shiyanaFound) $prefix .= CardClass($otherCharacter[0]) . ",SHAPESHIFTER,";
  }

  if ($prefix === "") return $eraseFaceRed ? "NONE" : CardClass($cardID);
  if ($eraseFaceRed) return substr($prefix, 0, -1);
  return $prefix . CardClass($cardID);
}

function NameOverride($cardID, $player = "")
{
  $name = CardName($cardID);
  if (SearchCurrentTurnEffects("amnesia_red", $player)) $name = "";
  return $name;
}

function ColorOverride($cardID, $player = "")
{
  global $CurrentTurnEffects, $currentTurnEffects;
  $pitch = PitchValue($cardID);
  if ($cardID == "goldfin_harpoon_yellow") $pitch = 2;
  $currentTurnEffectsCount  = count($currentTurnEffects);
  $currentTurnEffectsPieces = CurrentTurnEffectPieces();
  $blanched  = false;
  for ($j = 0; $j < $currentTurnEffectsCount; $j += $currentTurnEffectsPieces) {
    if (!isset($currentTurnEffects[$j + 1]) || $currentTurnEffects[$j + 1] != $player) continue;
    $eff = $currentTurnEffects[$j];
    if ($eff === "blanch_red" || $eff === "blanch_yellow" || $eff === "blanch_blue") {
      $blanched = true;
      break;
    }
  }
  if ($blanched) $pitch = 0;

  // Skip a big loop if there is no Become the Cup in play since right now it's the only effect that care about that, but it's checked non-stop.
  if ($cardID != "become_the_cup_red" && $cardID != "become_the_cup_yellow" && $cardID != "become_the_cup_blue") return $pitch;
  $numCurrentTurnEffects = $CurrentTurnEffects->NumEffects();
  for ($i = 0; $i < $numCurrentTurnEffects; ++$i) {
    $Effect = $CurrentTurnEffects->Effect($i, true);
    $effectID = $Effect->EffectID();
    $dashPos = strpos($effectID, '-');
    $effectBase = $dashPos !== false ? substr($effectID, 0, $dashPos) : $effectID;
    $effectParam = $dashPos !== false ? substr($effectID, $dashPos + 1) : "-";
    switch ($effectBase) {
      case "become_the_cup_red":
      case "become_the_cup_yellow":
      case "become_the_cup_blue":
        if ($cardID != $effectBase) break;
        $pitchToAdd = match ($effectParam) {
        "Red" => 1, "Yellow" => 2, "Blue" => 3, "Purple" => 4, default => 0
        };
        if ($pitchToAdd != 0) {
          if ($pitch == 0) $pitch = $pitchToAdd;
          else $pitch = "$pitch,$pitchToAdd";
        }
        break;
      default:
      break;
    }
  }
  return $pitch;
}

function ClassContains($cardID, $class, $player)
{
  $cardClass = ClassOverride($cardID, $player);
  if (DelimStringContains($cardClass, $class)) return true;
  return $cardClass != "GENERIC" && $player != "" && PermanentsContainCard($player, "shapeshifter");
}

function ColorContains($cardID, $color, $player)
{
  $pitchValue = match($color) {
    "Red" => 1, "Yellow" => 2, "Blue" => 3, "Purple" => 4,
    default => $color,
  };
  $cardColor = ColorOverride($cardID, $player);
  return DelimStringContains($cardColor, $pitchValue);
}

function ArsenalHasColor($player, $color)
{
  $arsenal = &GetArsenal($player);
  $arsenalCount = count($arsenal);
  $arsenalPieces = ArsenalPieces();
  for ($i = 0; $i < $arsenalCount; $i += $arsenalPieces) {
    if ($arsenal[$i + 1] == "UP" && ColorContains($arsenal[$i], $color, $player)) return true;
  }
  return false;
}

function PitchContains($cardID, $pitch)
{
  $cardPitch = PitchValue($cardID);
  return $cardPitch == $pitch;
}

function TypeContains($cardID, $type, $player = "", $partial = false, $from = "-", $index = -1)
{
  if ($type == "T" && $from == "AURAS" && $player != "" && $index != -1) {
    $AuraCard = new AuraCard($index, $player);
    if ($AuraCard->IsToken()) return true;
  }
  $cardType = CardTypeExtended($cardID, $from, $index);
  return DelimStringContains($cardType, $type, $partial);
}

function SubtypeContains($cardID, $subtype, $player = "", $uniqueID = "")
{
  return DelimStringContains(CardSubtype($cardID), $subtype);
}

function CardNameContains($cardID, $name, $player = "", $partial = false)
{
  // $partial is retained for compatibility; all card-name matches follow CR 2.7.5.
  // 2.7.5 A name or part of a name is equal to another name or part of a name only if it is an exact case-insensitive match of each whole word in order.
  global $currentTurnEffects;
  $cardName = NameOverride($cardID, $player);
  if (StringContainsWholeWords($cardName, $name)) return true;
  $currentTurnEffectsCount = count($currentTurnEffects);
  $currentTurnEffectPieces = CurrentTurnEffectPieces();
  for ($i = 0; $i < $currentTurnEffectsCount; $i += $currentTurnEffectPieces) {
    if (!isset($currentTurnEffects[$i + 1]) || $currentTurnEffects[$i + 1] != $player) continue;
    $eff = $currentTurnEffects[$i];
    $dashPos = strpos($eff, '-');
    $effectBase = $dashPos !== false ? substr($eff, 0, $dashPos) : $eff;
    $effectParam = $dashPos !== false ? GamestateUnsanitize(substr($eff, $dashPos + 1)) : "N/A";
    $modName = CurrentEffectNameModifier($effectBase, $effectParam, $player, $cardID);
    //You have to do this at the end, or you might have a recursive loop -- e.g. with head_leads_the_tail_red
    if ($modName != "" && StringContainsWholeWords($modName, $name)) return true;
  }
  // The unmodified card name was already checked before the effect loop.
  return false;
}

function TalentOverride($cardID, $player = "", $zone="-", $dedupe = false, $from="-", $owner="-")
{
  global $currentTurnEffects;

  $owner = $owner == "-" ? $player : $owner;
  $ownerCharacter = GetPlayerCharacter($owner);
  $heroID = $ownerCharacter[0] ?? "-";
  if (($heroID == "min_mad" || $heroID == "min_half_mad") && ($ownerCharacter[1] ?? 0) < 3)
    return "";
  if ($cardID === "colors_of_aria_red" && ($zone === "HAND" || $zone === "DECK")) return "ELEMENTAL";

  $count = count($currentTurnEffects);
  $pieces = CurrentTurnEffectPieces();
  $draconic = 0;
  $erasedFace = false;

  for ($i = 0; $i < $count; $i += $pieces) {
    if (!isset($currentTurnEffects[$i + 1]) || $currentTurnEffects[$i + 1] != $player) continue;
    switch ($currentTurnEffects[$i]) {
      case "brand_with_cinderclaw_red":
      case "brand_with_cinderclaw_yellow":
      case "brand_with_cinderclaw_blue":
      case "enflame_the_firebrand_red":
        if ($dedupe && $draconic !== 0) break;
        if (GetResolvedAbilityType($cardID, $from, $player) == "AA") ++$draconic;
        elseif (TypeContains($cardID, "AA") || TypeContains($cardID, "W") || SubtypeContains($cardID, "Ally")) ++$draconic;
        break;
      case "blessing_of_vynserakai_red":
        if ($dedupe && $draconic !== 0) break;
        ++$draconic;
        break;
      case "fealty":
        if ($dedupe && $draconic !== 0) break;
        if (!TypeContains($cardID, "W") && !TypeContains($cardID, "AA") && !IsStaticType(CardType($cardID))) ++$draconic; // We'll need to add cases for Allies and Emperor Attacking
        break;
      case "fealty-ATTACK":
        if ($dedupe && $draconic !== 0) break;
        if (!TypeContains($cardID, "W") && TypeContains($cardID, "AA")) ++$draconic;
        break;
      case "erase_face_red":
        $erasedFace = true;
        break;
    }
  }

  if ($draconic === 0) return $erasedFace ? "NONE" : CardTalent($cardID, $zone);
  if ($erasedFace) return $draconic === 1 ? "DRACONIC" : substr(str_repeat("DRACONIC,", $draconic), 0, -1);
  return str_repeat("DRACONIC,", $draconic) . CardTalent($cardID, $zone);
}

function TalentContains($cardID, $talent, $player = "", $from = "-")
{
  $cardTalent = TalentOverride($cardID, $player, "-", true, $from);
  if (DelimStringContains($cardTalent, $talent)) return true;
  return $cardTalent != "NONE" && $player != "" && PermanentsContainCard($player, "shapeshifter");
}

//talents = comma delimited list of talents to check
function TalentContainsAny($cardID, $talents, $player = "", $zone="-")
{
  $cardTalent = TalentOverride($cardID, $player, $zone, true);
  if (strpos($cardTalent, ",") === false) return DelimStringContains($talents, $cardTalent);
  if (strpos($talents, ",") === false) return DelimStringContains($cardTalent, $talents);
  foreach (explode(",", $talents) as $t) {
    if (DelimStringContains($cardTalent, $t)) return true;
  }
  return false;
}

function RevealCards($cards, $player = "", $look=false, $fullReveal=true)
{
  global $currentPlayer;
  if ($player == "") $player = $currentPlayer;
  if (!$look && !CanRevealCards($player)) return false;
  if ($cards == "") return true;
  $cardArray = explode(",", $cards);
  $cardArrayCount = count($cardArray);
  $string = "👁️‍🗨️";
  for ($i = 0; $i < $cardArrayCount; ++$i) {
    if ($string != "👁️‍🗨️") $string .= ", ";
    if (CardName($cardArray[$i]) == "") { //in case the card gets passed as an MZIndex
      $card = GetMZCard($player, $cardArray[$i]);
    }
    else $card = $cardArray[$i];
    $string .= CardLink($card, $card);
    AddEvent("REVEAL", $player . ":" . $card);
  }
  $string .= ($cardArrayCount == 1 ? " is" : " are");
  $string .= " revealed";
  WriteLog($string);
  if ($player != "" && SearchLandmark("korshem_crossroad_of_elements") && !$look && $fullReveal) {
    KorshemRevealAbility($player);
  }
  return true;
}

function RevealHand($player) {
  $hand = &GetHand($player);
  if (empty($hand)) return true;
  $handCount = count($hand);
  $handPieces = HandPieces();
  $cardsArr = [];
  for ($i = 0; $i < $handCount; $i += $handPieces) {
    if (isset($hand[$i])) $cardsArr[] = $hand[$i];
  }
  return RevealCards(implode(",", $cardsArr), $player);
}

function DoesAttackHaveGoAgain($attackIDOverride = "", $fromOverride = "")
{
  global $CombatChain, $combatChainState, $CCS_CurrentAttackGainedGoAgain, $mainPlayer, $defPlayer, $CS_Num6PowDisc;
  global $CS_NumAuras, $CS_ArcaneDamageTaken, $CS_AnotherWeaponGainedGoAgain, $CS_NumRedPlayed, $CS_NumNonAttackCards;
  global $CS_NumItemsDestroyed, $CCS_WeaponIndex, $CS_NumCharged, $CS_NumCardsDrawn, $CS_Transcended;
  global $CS_NumLightningPlayed, $CCS_NumInstantsPlayedByAttackingPlayer, $CS_ActionsPlayed, $CS_FealtyCreated;
  global $chainLinks, $chainLinkSummary, $CCS_FlickedDamage, $defPlayer, $CS_NumStealthAttacks, $combatChain;
  global $CS_ArcaneDamageDealt, $CurrentTurnEffects, $CS_NumBloodDebtAttacksPlayed;
  $isPreview = $attackIDOverride !== "";
  $attackID = $isPreview ? $attackIDOverride : $CombatChain->AttackCard()->ID();
  $from = $isPreview ? $fromOverride : ($combatChain[2] ?? "CC");
  $attackType = CardType($attackID);
  $attackSubtype = CardSubType($attackID);
  $isAura = DelimStringContains($attackSubtype, "Aura");

  //Prevention Natural Go Again
  if (CurrentEffectPreventsGoAgain($attackID, $from)) return false;
  if (SearchCurrentTurnEffectsAny(["blizzard_blue", "rainbow_goo_trap_red"], $mainPlayer)) return false;

  //Natural Go Again
  if (!$isAura && HasGoAgain($attackID, "ATTACK")) return true;

  //Prevention Grant Go Again
  if (SearchAuras("hypothermia_blue", $mainPlayer)) return false;
  //Grant go Again
  $auras = &GetAuras($mainPlayer);
  $Auras = new Auras($mainPlayer);
  if (SearchCharacterForCard($mainPlayer, "luminaris") && SearchPitchForColor($mainPlayer, 2) > 0 && ClassContains($attackID, "ILLUSIONIST", $mainPlayer)) return true;
  if ($isAura && SearchCharacterForCard($mainPlayer, "iris_of_reality") && ClassContains($attackID, "ILLUSIONIST", $mainPlayer)) return true;
  if (!$isPreview && $isAura && SearchCharacterForCard($mainPlayer, "cosmo_scroll_of_ancestral_tapestry")) {
    // $cosmoIndex = GetCombatChainState($CCS_WeaponIndex) + 3;
    $attack = $CombatChain->AttackCard();
    $AuraCard = $Auras->FindCardUID($attack->OriginUniqueID());
    if ($AuraCard->NumPowerCounters() > 0) return true;
  }
  if ((!$isPreview && GetCombatChainState($CCS_CurrentAttackGainedGoAgain) == 1)
    || CurrentEffectGrantsGoAgain($isPreview ? $attackID : "") || MainCharacterGrantsGoAgain()) {
    if (!$isPreview) SetCombatChainState($CCS_CurrentAttackGainedGoAgain, 1);
    return true;
  }

  if ($attackType == "AA" && SearchAuras("ode_to_wrath_yellow", $mainPlayer) && ClassContains($attackID, "ILLUSIONIST", $mainPlayer)) return true;
  if (DelimStringContains($attackSubtype, "Dragon") && GetClassState($mainPlayer, $CS_NumRedPlayed) > 0 && (SearchCharacterActive($mainPlayer, "dromai_ash_artist") || SearchCharacterActive($mainPlayer, "dromai") || SearchCurrentTurnEffectsAny(["dromai_ash_artist-SHIYANA", "dromai-SHIYANA"], $mainPlayer))) return true;
  if (SearchItemsForCard("mhz_script_yellow", $mainPlayer) != "" && $attackType == "AA" && ClassContains($attackID, "MECHANOLOGIST", $mainPlayer)) return true;
  if (SearchCurrentTurnEffectsForCycle("engaged_swiftblade_red", "engaged_swiftblade_yellow", "engaged_swiftblade_blue", $mainPlayer) && ClassContains($attackID, "WARRIOR", $mainPlayer) && NumAttacksBlocking() > 0) return true;

  if (SearchCurrentTurnEffects("first_tenet_of_chi_wind_blue", $mainPlayer) && PitchValue($attackID) == 3 && $from != "PLAY") return true;
  if (SearchCurrentTurnEffects("spreading_mist_blue-GOAGAIN", $mainPlayer) && $from != "PLAY") return true;

  if (SearchAuras("sharpened_senses_yellow", $mainPlayer) && IsWeaponGreaterThanTwiceBasePower() && IsWeaponAttack()) return true;
  if (SearchCurrentTurnEffects("goldkiss_rum", $mainPlayer)) return true;
  //the last action in numActions is going to be the current chain link
  //so we want the second to last to be current funnel, and 3rd to last to be lightning
  $character = &GetPlayerCharacter($mainPlayer);
  $characterCount = count($character);
  $characterPieces = CharacterPieces();
  for ($i = 0; $i < $characterCount; $i += $characterPieces) {
    if ($character[$i + 1] != 2) continue;
    $characterID = ShiyanaCharacter($character[$i]);
    $card = GetClass($characterID, $mainPlayer);
    if ($card != "-" && $card->PermanentGivesAttackGoAgain($attackID)) return true;
  }
  $otherPlayerCharacter = &GetPlayerCharacter($defPlayer);
  $otherCharCount = count($otherPlayerCharacter);
  for ($j = 0; $j < $otherCharCount; $j += $characterPieces) {
    if ($otherPlayerCharacter[$j + 1] != 2) continue;
    $card = GetClass($otherPlayerCharacter[$j], $defPlayer);
    if ($card != "-" && $card->DefPermanentGivesAttackGoAgain($attackID)) return true;
  }
  $mainPitch = &GetPitch($mainPlayer);
   if (HasHighTide($attackID) && HighTideConditionMet($mainPlayer)) {
    switch ($attackID) {
      case "conqueror_of_the_high_seas_red":
      case "swiftwater_sloop_red":
      case "swiftwater_sloop_yellow":
      case "swiftwater_sloop_blue":
        return true;
      default:
        return false;
    }
  }
  $card = GetClass($attackID, $mainPlayer);
  if ($card != "-") return $card->DoesAttackHaveGoAgain();
  switch ($attackID) {
    case "harmonized_kodachi":
    case "harmonized_kodachi_r":
      return SearchCount(SearchPitch($mainPlayer, minCost: 0, maxCost: 0)) > 0;
    case "last_ditch_effort_blue":
      $deck = new Deck($mainPlayer);
      return $deck->Empty();
    case "vigor_rush_red":
    case "vigor_rush_yellow":
    case "vigor_rush_blue":
      return GetClassState($mainPlayer, $CS_NumNonAttackCards) > 0;
    case "blistering_assault_red":
    case "blistering_assault_yellow":
    case "blistering_assault_blue":
      return SearchPitchForColor($mainPlayer, 2) > 0;
    case "soul_cleaver_red":
    case "soul_cleaver_yellow":
    case "soul_cleaver_blue":
      return count(GetSoul($defPlayer)) > 0;
    case "mandible_claw":
    case "mandible_claw_r":
      return GetClassState($mainPlayer, $CS_Num6PowDisc) > 0;
    case "barraging_big_horn_red":
    case "barraging_big_horn_yellow":
    case "barraging_big_horn_blue":
      if (NumCardsNonEquipBlocking() < 2) return true;
    case "mugenshi_release_yellow":
    case "hurricane_technique_yellow":
    case "open_the_center_red":
    case "open_the_center_yellow":
    case "open_the_center_blue":
    case "rising_knee_thrust_red":
    case "rising_knee_thrust_yellow":
    case "rising_knee_thrust_blue":
    case "whelming_gustwave_red":
    case "whelming_gustwave_yellow":
    case "whelming_gustwave_blue":
    case "crane_dance_red":
    case "crane_dance_yellow":
    case "crane_dance_blue":
    case "rushing_river_red":
    case "rushing_river_yellow":
    case "rushing_river_blue":
    case "tiger_swipe_red":
    case "pouncing_qi_red":
    case "pouncing_qi_yellow":
    case "pouncing_qi_blue":
    case "chase_the_tail_red":
    case "aspect_of_tiger_body_red":
    case "aspect_of_tiger_soul_yellow":
    case "aspect_of_tiger_mind_blue":
    case "breed_anger_red":
    case "breed_anger_yellow":
    case "breed_anger_blue":
    case "gustwave_of_the_second_wind_red":
    case "seek_vengeance_red":
    case "seek_vengeance_blue":
    case "vengeance_never_rests_blue":
    case "bonds_of_ancestry_red":
    case "bonds_of_ancestry_yellow":
    case "bonds_of_ancestry_blue":
      return ComboActive($attackID);
    case "meat_and_greet_red":
    case "meat_and_greet_yellow":
    case "meat_and_greet_blue":
    case "rip_through_reality_red":
    case "rip_through_reality_yellow":
    case "rip_through_reality_blue":
      return GetClassState($defPlayer, $CS_ArcaneDamageTaken) > 0;
    case "battlefield_blitz_red":
    case "battlefield_blitz_yellow":
    case "battlefield_blitz_blue":
    case "take_flight_red":
    case "take_flight_yellow":
    case "take_flight_blue":
      return GetClassState($mainPlayer, $CS_NumCharged) > 0;
    case "soul_reaping_red":
    case "ursur_the_soul_reaper":
      return count(GetSoul($defPlayer)) > 0 && IsHeroAttackTarget();
    case "pulping_red":
    case "pulping_yellow":
    case "pulping_blue":
      return NumCardsNonEquipBlocking() < 2;
    case "out_muscle_red":
    case "out_muscle_yellow":
    case "out_muscle_blue":
      return SearchHighestAttackDefended() < CachedTotalPower();
    case "zealous_belting_red":
    case "zealous_belting_yellow":
    case "zealous_belting_blue":
      return SearchPitchHighestAttack($mainPitch) > PowerValue($attackID, $mainPlayer, "CC");
    case "rites_of_lightning_red":
    case "rites_of_lightning_yellow":
    case "rites_of_lightning_blue":
      return GetClassState($mainPlayer, $CS_ArcaneDamageDealt) > 0;
    case "boltn_shot_red":
    case "boltn_shot_yellow":
    case "boltn_shot_blue":
      return CachedTotalPower() > LinkBasePower();
    case "swarming_gloomveil_red":
    case "runerager_swarm_red":
    case "runerager_swarm_yellow":
    case "runerager_swarm_blue":
      return GetClassState($mainPlayer, $CS_NumAuras) > 0;
    case "searing_emberblade":
    case "cinderskin_devotion_red":
    case "cinderskin_devotion_yellow":
    case "cinderskin_devotion_blue":
    case "lava_vein_loyalty_red":
    case "lava_vein_loyalty_yellow":
    case "lava_vein_loyalty_blue":
    case "hot_on_their_heels_red":
    case "mark_with_magma_red":
      return NumDraconicChainLinks() >= 2;
    case "phoenix_form_red":
      return NumChainLinksWithName("Phoenix Flame") >= 1;
    case "blaze_headlong_red":
      return GetClassState($mainPlayer, $CS_NumRedPlayed) > 1;
    case "quicksilver_dagger":
    case "quicksilver_dagger_r":
      return GetClassState($mainPlayer, $CS_AnotherWeaponGainedGoAgain) != "-";
    case "teklo_leveler":
      return EvoUpgradeAmount($mainPlayer) >= 3;
    case "soup_up_red":
    case "soup_up_yellow":
    case "soup_up_blue":
      return GetClassState($mainPlayer, $CS_NumItemsDestroyed) > 0;
    case "hot_streak":
      $attackUID = $CombatChain->AttackCard()->OriginUniqueID();
      $FoundEffect = $CurrentTurnEffects->FindSpecificEffect($attackID, $attackUID);
      return $FoundEffect->Index() != -1;
    case "cintari_sellsword":
      return true;
    case "second_tenet_of_chi_wind_blue":
      return GetClassState($mainPlayer, $CS_Transcended) > 0;
    case "rising_speed_red":
    case "rising_speed_yellow":
    case "rising_speed_blue":
      return GetClassState($mainPlayer, $CS_NumCardsDrawn) > 0;
    case "photon_rush_red":
    case "photon_rush_blue":
    case "star_fall":
      return GetClassState($mainPlayer, $CS_NumLightningPlayed) > 0;
    case "current_funnel_blue":
      //the last action in numActions is going to be the current chain link
      //so we want the second to last
      $actionsPlayed = explode(",", GetClassState($mainPlayer, $CS_ActionsPlayed) ?? "");
      $numActions = count($actionsPlayed);
      return $numActions > 1 && TalentContains($actionsPlayed[$numActions-2], "LIGHTNING", $mainPlayer);
    case "flittering_charge_red":
    case "flittering_charge_yellow":
    case "flittering_charge_blue":
      return GetCombatChainState($CCS_NumInstantsPlayedByAttackingPlayer) > 0;
    case "art_of_the_dragon_blood_red":
      $attackUniqueID = $CombatChain->AttackCard()->UniqueID();
      return SearchCurrentTurnEffects("art_of_the_dragon_blood_red-$attackUniqueID", $mainPlayer);
    case "grow_wings_red":
    case "grow_wings_yellow":
    case "grow_wings_blue":
      return isPreviousLinkDraconic();
    case "march_of_loyalty_red":
      return GetClassState($mainPlayer, $CS_FealtyCreated) > 0;
    case "cut_through_red":
    case "cut_through_yellow":
    case "cut_through_blue":
      $numDaggerHits = 0;
      $chainLinksCount = count($chainLinks);
      $chainLinkSummaryPieces = ChainLinkSummaryPieces();
        for($i=0; $i<$chainLinksCount; ++$i)
        {
          if(SubtypeContains($chainLinks[$i][0], "Dagger") && $chainLinkSummary[$i*$chainLinkSummaryPieces] > 0) ++$numDaggerHits;
        }
        $numDaggerHits += GetCombatChainState($CCS_FlickedDamage);
      return $numDaggerHits > 0;
    case "retrace_the_past_blue":
      return SearchCurrentTurnEffectsForIndex("retrace_the_past_blue", $mainPlayer) != -1;
    default:
      return false;
  }
}

function LayerCardHasGoAgain($cardID, $from)
{
  global $mainPlayer;
  $isAttack = TypeContains($cardID, "AA", $mainPlayer, from: $from)
    || GetResolvedAbilityType($cardID, $from, $mainPlayer) == "AA";
  if (!$isAttack) return false;
  return DoesAttackHaveGoAgain($cardID, $from) ? true : false;
}

function DestroyCurrentWeapon()
{
  global $combatChainState, $CCS_WeaponIndex, $mainPlayer;
  $index =  GetCombatChainState($CCS_WeaponIndex);
  $char = &GetPlayerCharacter($mainPlayer);
  $char[$index + 7] = "1";
}

function BlockCardDestroyed($cardID, $player)
{
  global $defPlayer;
  $card = GetClass($cardID, $player);
  if ($card != "-") $card->BlockCardDestroyed();
  switch ($cardID) {
    default:
      break;
  }
  MercifulTriggers($defPlayer, $cardID);
}

function AttackDestroyed($attackID)
{
  global $mainPlayer;
  $card = GetClass($attackID, $mainPlayer);
  if ($card != "-") $card->DestroyEffect();
  switch ($attackID) {
    case "phantasmal_haze_red":
    case "phantasmal_haze_yellow":
    case "phantasmal_haze_blue":
      PlayAura("spectral_shield", $mainPlayer);
      break;
    case "dunebreaker_cenipai_red":
    case "dunebreaker_cenipai_yellow":
    case "dunebreaker_cenipai_blue":
    case "embermaw_cenipai_red":
    case "embermaw_cenipai_yellow":
    case "embermaw_cenipai_blue":
      PutPermanentIntoPlay($mainPlayer, "ash");
      break;
    default:
      break;
  }
  AttackDestroyedEffects($attackID);
  CharacterAttackDestroyedAbilities($attackID);
  MercifulTriggers($mainPlayer, $attackID);
}

function AttackDestroyedEffects($attackID)
{
  global $currentTurnEffects, $mainPlayer;
  $currentTurnEffectsCount = count($currentTurnEffects);
  $currentTurnEffectsPieces = CurrentTurnEffectPieces();
  for ($i = 0; $i < $currentTurnEffectsCount; $i += $currentTurnEffectsPieces) {
    switch ($currentTurnEffects[$i]) {
      case "veiled_intentions_red":
      case "veiled_intentions_yellow":
      case "veiled_intentions_blue":
        Draw($mainPlayer);
        break;
      default:
        break;
    }
  }
}

function IsReactionLayer($Layer)
{
  $cardID = $Layer->ID();
  if ($cardID == "" || isAdministrativeStep($cardID) || $cardID == "TRIGGER" || $cardID == "PRETRIGGER" || $cardID == "ABILITY") return false;
  $params = explode("|", $Layer->Parameter());
  $from = $params[0];
  $abilityIndex = $params[2] ?? "-";
  $abilityTypes = GetAbilityTypes($cardID, -1, $from);
  if ($abilityTypes != "" && is_numeric($abilityIndex)) $type = explode(",", $abilityTypes)[intval($abilityIndex)] ?? "";
  elseif ($from == "PLAY" || $from == "EQUIP") $type = GetAbilityType($cardID, -1, $from, $Layer->PlayerID());
  else return TypeContains($cardID, "DR") || TypeContains($cardID, "AR");
  return $type == "AR" || $type == "DR";
}

function CloseCombatChain($chainClosed = true)
{
  global $turn, $currentPlayer, $mainPlayer, $combatChainState, $CCS_AttackTarget, $layers, $Stack;

  if (count($layers) <= LayerPieces() && isset($layers[0]) && isPriorityStep($layers[0])) $layers = [];//In case there's another combat chain related layer like defense step
  $steps = ["ATTACKSTEP", "DEFENDSTEP"];
  foreach ($steps as $step) {
    $Step = $Stack->FindCardID($step);
    if ($Step != "") $Step->Negate();
  }
  for ($i = $Stack->NumLayers() - 1; $i >= 0; --$i) { //7.7.3, backwards so negating doesn't skip the next layer
    $Layer = $Stack->Card($i, true);
    if (!IsReactionLayer($Layer)) continue;
    $from = $Layer->From();
    $Layer->Negate($from == "PLAY" || $from == "EQUIP" ? "-" : "GY");
  }
  $resolutionStep = $Stack->FindCardID("FINALIZECHAINLINK");
  $closeStep = $Stack->FindCardID("CLOSESTEP");
  if(!$chainClosed) FinalizeChainLink(!$chainClosed);
  elseif ($resolutionStep == "" && $closeStep == "") PrependLayer("CLOSESTEP", $mainPlayer, $chainClosed);
  $turn[0] = "M";
  $currentPlayer = $mainPlayer;
  SetCombatChainState($CCS_AttackTarget, "NA");
}

function UndestroyCharacter($player, $index, $resetCounters=true)
{
  $char = &GetPlayerCharacter($player);
  $char[$index + 1] = 2;
  if ($resetCounters) $char[$index + 4] = 0;
}

function DestroyCharacter($player, $index, $skipDestroy = false, $wasBanished = false, $skipClose = false, $animateDestroy = false)
{
  if ($index == -1) return "";
  global $CombatChain;
  $char = &GetPlayerCharacter($player);
  $linkedEffect = $char[$index] . "-" . $char[$index + 11];
  SearchCurrentTurnEffects($linkedEffect, $player, true);
  $char[$index + 1] = 0;
  $char[$index + 2] = 0;
  $char[$index + 3] = 0;
  $char[$index + 4] = 0;
  $char[$index + 7] = "0"; //avoid it getting double destroyed
  $cardID = $char[$index];
  if ($char[$index + 6] == 1) $CombatChain->Remove(GetCombatChainIndex($cardID, $player));
  $char[$index + 6] = 0;
  if (!isSubcardEmpty($char, $index) && !$skipDestroy) {
    $subcards = explode(',', $char[$index + 10]);
    $subcardsCount = count($subcards);
    for ($i = 0; $i < $subcardsCount; $i++) {
      AddGraveyard($subcards[$i], $player, "CHAR");
    }
  }
  $char[$index + 10] = "-";
  if (!$skipDestroy) {
    $destroyedSlot = $char[$index + 15] ?? "-";
    if ($animateDestroy && $index != 0 && $destroyedSlot != "-" && $destroyedSlot != "Hero") {
      AddEvent("EQUIPDESTROY", $player . ":" . $cardID . ":" . $destroyedSlot);
    }
    if (HasWard($cardID, $player)) WardPoppedAbility($player, $char[$index]);
    if (HasWard($cardID, $player) && ClassContains($cardID, "ILLUSIONIST", $player)) PhantomTidemawDestroy($player);
    if (!$wasBanished) AddGraveyard($cardID, $player, "CHAR");
    CharacterDestroyEffect($cardID, $player);
  }
  RemoveCharacter($player, $index, skipClose:$skipClose);
  return $cardID;
}

function RemoveCharacter($player, $index, $skipClose=false)
{
  global $combatChainState, $CCS_WeaponIndex;
  if ($index == -1) return "";
  if (GetCombatChainState($CCS_WeaponIndex) > $index) { //account for shifting down
    IncrementCombatChainState($CCS_WeaponIndex, -CharacterPieces());
  }
  $char = &GetPlayerCharacter($player);
  $ret = $char[$index];
  $card = GetClass($ret, $player);
  if ($card != "-") $card->LeavesPlayAbility($index, $char[$index+11], "CHAR", true);
  $CharCard =  new CharacterCard($index, $player);
  if (!AfterDamage()) {
    if (IsSpecificWeaponAttacking($player, $CharCard->UniqueID()) && !$skipClose) {
      CloseCombatChain();
    }
  }
  if (TypeContains($CharCard->CardID(), "C")) { // player lost their hero
    WriteLog("Player $player has lost their hero!", highlight:true);
    LoseHealth(GetHealth($player), $player);
  }
  array_splice($char, $index, CharacterPieces());
  
  return $ret;
}

function RemoveCharacterAndAddAsSubcardToCharacter($player, $index, &$newCharactersSubcardIndex)
{
  global $CombatChain;
  $char = &GetPlayerCharacter($player);
  $cardID = $char[$index];
  if ($cardID != "NONE00") { //bit of a bandaid fix
    if ($char[0] == "teklovossen_the_mechropotent") AddSoul($cardID, $player, "-");
    if ($char[$index + 6] == 1) $CombatChain->Remove(GetCombatChainIndex($cardID, $player));
    if (!isSubcardEmpty($char, $index)) {
      $subcards = explode(',', $char[$index + 10]);
      $subcardsCount = count($subcards);
      for ($i = 0; $i < $subcardsCount; $i++) {
        if ($char[0] == "teklovossen_the_mechropotent") AddSoul($subcards[$i], $player, "-");
        if (isSubcardEmpty($char, $newCharactersSubcardIndex)) $char[$newCharactersSubcardIndex + 10] = $subcards[$i];
        else $char[$newCharactersSubcardIndex + 10] .= "," . $subcards[$i];
      }
    }
    CharacterDestroyEffect($cardID, $player);
    if (isSubcardEmpty($char, $newCharactersSubcardIndex)) $char[$newCharactersSubcardIndex + 10] = $cardID;
    else $char[$newCharactersSubcardIndex + 10] .= "," . $cardID;
    $characterPieces = CharacterPieces();
    if ($newCharactersSubcardIndex > $index) $newCharactersSubcardIndex -= $characterPieces;
    array_splice($char, $index, $characterPieces);
    UpdateSubcardCounterCount($player, $newCharactersSubcardIndex);
  }
}

function RemoveItemAndAddAsSubcardToCharacter($player, $itemIndex, $newCharactersSubcardIndex)
{
  $items = &GetItems($player);
  $char = &GetPlayerCharacter($player);
  $itemPieces = ItemPieces();
  $cardID = $items[$itemIndex];
  if (isSubcardEmpty($char, $newCharactersSubcardIndex)) $char[$newCharactersSubcardIndex + 10] = $cardID;
  else $char[$newCharactersSubcardIndex + 10] .= "," . $cardID;
  array_splice($items, $itemIndex, $itemPieces);
  if ($char[$newCharactersSubcardIndex] == "nitro_mechanoida") UpdateSubcardCounterCount($player, $newCharactersSubcardIndex);
}

function UpdateSubcardCounterCount($player, $index)
{
  $char = &GetPlayerCharacter($player);

  if (empty($char[$index + 10])) $char[$index + 2] = 0;
  else $char[$index + 2] = substr_count($char[$index + 10], ",") + 1;
}

function RemoveArsenalEffects($player, $cardToReturn, $uniqueID)
{
  $otherPlayer = 3 - $player;
  if ($uniqueID == SearchCurrentTurnEffects("dreadbore", $player, returnUniqueID: true)) SearchCurrentTurnEffects("dreadbore", $player, true);
  if ($uniqueID == SearchCurrentTurnEffects("bulls_eye_bracers", $player, returnUniqueID: true)) SearchCurrentTurnEffects("bulls_eye_bracers", $player, true);
  if ($uniqueID == SearchCurrentTurnEffects("glidewell_fins", $player, returnUniqueID: true)) SearchCurrentTurnEffects("glidewell_fins", $player, true);
  if ($uniqueID == SearchCurrentTurnEffects("remorseless_red", $otherPlayer, returnUniqueID: true)) SearchCurrentTurnEffects("remorseless_red", $otherPlayer, true); 
  if (match($cardToReturn) {
    "head_shot_red", "head_shot_yellow", "head_shot_blue", "dry_powder_shot_red", "swift_shot_red" => true,
    default => false
  }) {
    $index = SearchCurrentTurnEffectsForUniqueID($uniqueID);
    if ($index != -1) RemoveCurrentTurnEffect($index);
  }
}

function LookAtHand($player, $look=true)
{
  $hand = &GetHand($player);
  $cardParts = [];
  $handCount = count($hand);
  $handPieces = HandPieces();
  for ($i = 0; $i < $handCount; $i += $handPieces) {
    $cardParts[] = $hand[$i];
  }
  RevealCards(implode(",", $cardParts), $player, look:$look);
}

function LookAtArsenal($player, $look=true)
{
  $arsenal = &GetArsenal($player);
  $arsenalCount = count($arsenal);
  $arsenalPieces = ArsenalPieces();
  for ($i = 0; $i < $arsenalCount; $i += $arsenalPieces) {
    if ($arsenal[$i + 1] == "DOWN") {
      RevealCards($arsenal[$i], $player, look:$look);
    }
  }
}

function GainActionPoints($amount = 1, $player = 0)
{
  global $actionPoints, $mainPlayer, $currentPlayer;
  if ($player == 0) $player = $currentPlayer;
  if ($player == $mainPlayer) $actionPoints += $amount;
}

function AddCharacterUses($player, $index, $numToAdd)
{
  $character = &GetPlayerCharacter($player);
  if ($character[$index + 1] == 0) return;
  $character[$index + 1] = 2;
  $character[$index + 5] += $numToAdd;
}

function HaveUnblockedEquip($player)
{
  $restriction = ""; // This just needs to exist cause IsBlockRestricted uses a reference op on it.
  $char = &GetPlayerCharacter($player);
  $mechanoidIndex = SearchItemForIndex("nitro_mechanoidc", $player);
  if ($mechanoidIndex != -1) {
    $items = &GetItems($player);
    if ($items[$mechanoidIndex + 13] == 0) return true;
  }
  $charPieces = CharacterPieces();
  $charCount = count($char);
  for ($i = $charPieces; $i < $charCount; $i += $charPieces) {
    if ($char[$i + 1] == 0) continue;//If broken
    if ($char[$i + 6] == 1) continue;//On combat chain
    if ($char[$i + 12] == "DOWN") continue; //Face-down
    if (!TypeContains($char[$i], "E", $player)) continue;
    if (BlockValue($char[$i]) == -1) continue;
    if (IsBlockRestricted($char[$i], $restriction, $player)) continue; //If restricted via something like stasis cell
    return true;
  }
  return false;
}

function NumEquipBlock($from="-")
{
  global $combatChain, $defPlayer, $combatChainState, $CCS_RequiredEquipmentBlock;
  $numEquipBlock = 0;
  $combatChainPieces = CombatChainPieces();
  $combatChainCount = count($combatChain);
  for ($i = $combatChainPieces; $i < $combatChainCount; $i += $combatChainPieces) {
    if ($from != "-" && (!isset($combatChain[$i + 1]) || $combatChain[$i + 2] != $from)) continue;
    if (DelimStringContains(CardSubType($combatChain[$i]), "Evo") && $combatChain[$i + 1] == $defPlayer && GetCombatChainState($CCS_RequiredEquipmentBlock) < 1) ++$numEquipBlock; // Working, but technically wrong until we get CardTypeContains
    else if (TypeContains($combatChain[$i], "E", $defPlayer) && $combatChain[$i + 1] == $defPlayer) ++$numEquipBlock;
  }
  return $numEquipBlock;
}

function HaveUnblockedNegCounterEquip($player)
{
  $char = &GetPlayerCharacter($player);
  $charPieces = CharacterPieces();
  $charCount = count($char);
  for ($i = $charPieces; $i < $charCount; $i += $charPieces) {
    if ($char[$i + 1] == 0) continue;//If broken
    if ($char[$i + 4] == 0) continue;//No negative counters
    if ($char[$i + 6] == 1) continue;//On combat chain
    if ($char[$i + 12] == "DOWN") continue; //Face-down
    if (!TypeContains($char[$i], "E", $player)) continue;
    if (BlockValue($char[$i]) == -1) continue;
    return true;
  }
  return false;
}

function NumNegCounterEquipBlock()
{
  global $combatChain, $defPlayer;
  $numNegCounterEquipBlock = 0;
  $defChar = GetPlayerCharacter($defPlayer);
  $combatChainPieces = CombatChainPieces();
  $combatChainCount = count($combatChain);
  for ($i = $combatChainPieces; $i < $combatChainCount; $i += $combatChainPieces) {
    if ($combatChain[$i + 2] == "EQUIP" && TypeContains($combatChain[$i], "E", $defPlayer) && $combatChain[$i+1] == $defPlayer) {
      $uid = $combatChain[$i + 8];
      $charIndex = SearchCharacterForUniqueID($uid, $defPlayer);
      if ($charIndex != -1 && $defChar[$charIndex + 4] < 0) ++$numNegCounterEquipBlock;
    }
  }
  return $numNegCounterEquipBlock;
}

// Pass on a play-mode choice plays the reaction when one is offered, otherwise the ability.
function AbilityModePassDefault()
{
  global $turn, $decisionQueue;
  if (($turn[0] ?? "") != "BUTTONINPUT" || ($decisionQueue[0] ?? "") != "SETABILITYTYPE") return "";
  $options = explode(",", (string)($turn[2] ?? ""));
  foreach (["Defense Reaction", "Attack Reaction", "Ability"] as $mode) {
    foreach ($options as $option) {
      if (GamestateUnsanitize($option) == $mode) return $option;
    }
  }
  return "";
}

function AbilityModeCardPassDefault()
{
  global $turn, $decisionQueue;
  static $cardModes = [
    "voltbound_duality_red" => "Attack", "voltbound_duality_yellow" => "Attack", "voltbound_duality_blue" => "Attack"
  ];
  if (($decisionQueue[0] ?? "") != "SETABILITYTYPE") return "";
  $mode = $cardModes[$decisionQueue[2] ?? ""] ?? "";
  if ($mode === "") return "";
  foreach (explode(",", (string)($turn[2] ?? "")) as $option) {
    if (GamestateUnsanitize($option) == $mode) return $option;
  }
  return "";
}

function ButtonInputPassDefault()
{
  global $turn, $EffectContext;
  if (($turn[0] ?? "") != "BUTTONINPUT") return "";
  if ($EffectContext == "blizzard_blue" && GetDQHelpText() == "Choose_to_pay_2_or_you_lose_and_can't_gain_go_again"
      && in_array("0", explode(",", (string)($turn[2] ?? "")), true)) return "0";
  return AbilityModeCardPassDefault() ?: AbilityModePassDefault();
}

// Triggers whose resolution order cannot change the outcome go on the stack without the ordering prompt.
function TriggerOrderIrrelevant($cardIDs)
{
  static $commuting = null;
  if ($commuting === null) {
    $commuting = [];
    $pairs = [
      ["BLOODDEBT", "DECAY"], ["BLOODDEBT", "frailty"], ["BLOODDEBT", "frostbite"], ["BLOODDEBT", "INTIMIDATE"],
      ["danse_macabre", "vox_necropolis"],
      ["malice_domina_of_the_dead", "restless_templar_red"], ["malice_domina_of_the_dead", "mark_of_ushering_blue"],
      ["malice_domina_of_the_dead", "restless_outlaw_red"], ["mark_of_ushering_blue", "restless_templar_red"],
      ["mark_of_ushering_blue", "restless_outlaw_red"], ["restless_outlaw_red", "restless_templar_red"],
      ["courage", "flurry"], ["courage", "quicken"], ["banneret_of_swordsmanship_yellow", "courage"],
    ];
    foreach ($pairs as [$a, $b]) {
      $commuting["$a|$b"] = true;
      $commuting["$b|$a"] = true;
    }
    $repeatable = ["BLOODDEBT", "DECAY", "frailty", "frostbite", "INTIMIDATE", "malice_domina_of_the_dead", "restless_templar_red",
      "mark_of_ushering_blue", "restless_outlaw_red", "courage", "flurry", "quicken"];
    foreach ($repeatable as $cardID) $commuting["$cardID|$cardID"] = true;
  }
  $counts = array_count_values($cardIDs);
  $uniqueIDs = array_keys($counts);
  $uniqueCount = count($uniqueIDs);
  for ($i = 0; $i < $uniqueCount; ++$i) {
    if ($counts[$uniqueIDs[$i]] > 1 && !isset($commuting["$uniqueIDs[$i]|$uniqueIDs[$i]"])) return false;
    for ($j = $i + 1; $j < $uniqueCount; ++$j) {
      if (!isset($commuting["$uniqueIDs[$i]|$uniqueIDs[$j]"])) return false;
    }
  }
  return true;
}

function CanPassPhase($phase)
{
  global $combatChainState, $CCS_RequiredEquipmentBlock, $currentPlayer, $CCS_RequiredNegCounterEquipmentBlock;
  if ($phase == "BUTTONINPUT") return ButtonInputPassDefault() !== "" ? 1 : 0;
  if ($phase == "YESNO" && RequireYesNoAnswerSetting($currentPlayer)) return 0;
  if ($phase == "PAYGOLDORPITCH") {
    $resources = &GetResources($currentPlayer);
    return ($resources[0] ?? 0) >= 2;
  }
  if ($phase == "B" && HaveUnblockedEquip($currentPlayer) && NumEquipBlock("EQUIP") < GetCombatChainState($CCS_RequiredEquipmentBlock)) {
    return false;
  }
  if ($phase == "B" && HaveUnblockedNegCounterEquip($currentPlayer) && NumNegCounterEquipBlock() < GetCombatChainState($CCS_RequiredNegCounterEquipmentBlock)) {
    return false;
  }
  switch ($phase) {
    case "P":
    case "CHOOSEDECK":
    case "CHOOSETHEIRDECK":
    case "HANDTOPBOTTOM":
    case "CHOOSECOMBATCHAIN":
    case "CHOOSECHARACTER":
    case "CHOOSEHAND":
    case "CHOOSEHANDCANCEL":
    case "MULTICHOOSEDISCARD":
    case "CHOOSEDISCARDCANCEL":
    case "CHOOSEARSENAL":
    case "CHOOSEDISCARD":
    case "MULTICHOOSEHAND":
    case "CHOOSEMULTIZONE":
    case "CHOOSEBANISH":
    case "MULTICHOOSEBANISH":
    case "BUTTONINPUTNOPASS":
    case "ARSENALORHEAVE":
    case "CHOOSEFIRSTPLAYER":
    case "MULTICHOOSEDECK":
    case "CHOOSEPERMANENT":
    case "MULTICHOOSETEXT":
    case "CHOOSEMYSOUL":
    case "CHOOSEMYAURA":
    case "CHOOSECARD":
    case "CHOOSECARDID":
    case "OVER":
    case "NUMBERINPUT":
    case "INPUTCARDNAME":
    case "MULTICHOOSETHEIRDISCARD":
    case "CHOOSEGOLDTOPAY":
      return 0;
    default:
      return 1;
  }
}

function CanUnblockFrom($from)
{
  return $from == "HAND" || $from == "EQUIP" || $from == "ARS" || $from == "PLAY";
}

//Returns true if done for that player
function EndTurnPitchHandling($player)
{
  global $currentPlayer, $turn;
  $pitch = &GetPitch($player);
  if (count($pitch) == 0) return true;
  else if (count($pitch) == PitchPieces()) {
    PitchDeck($player, 0);
    return true;
  } else {
    $allSame = true; // don't ask player for input if all cards are the same
    $firstCard = $pitch[0];
    $pitchPieces = PitchPieces();
    $pitchCount = count($pitch);
    for ($i = $pitchPieces; $i < $pitchCount; $i += $pitchPieces) {
      if ($pitch[$i] !== $firstCard) { $allSame = false; break; }
    }
    if ($allSame) {
      while ($pitch !== []) PitchDeck($player, 0);
      return true;
    }
    $currentPlayer = $player;
    $turn[0] = "PDECK";
    return false;
  }
}

function ResolveGoAgain($cardID, $player, $from="", $additionalCosts="-", $uniqueID="-")
{
  global $CS_NextNAACardGoAgain, $actionPoints, $mainPlayer, $CS_ActionsPlayed, $CS_AdditionalCosts, $CS_NumWateryGrave;
  global $CurrentTurnEffects;
  $actionsPlayed = explode(",", GetClassState($player, $CS_ActionsPlayed) ?? "");
  $cardType = CardType($cardID, additionalCosts:$additionalCosts);
  $goAgainPrevented = CurrentEffectPreventsGoAgain($cardID, $from, $additionalCosts);
  if (IsStaticType($cardType, $from, $cardID)) {
    $hasGoAgain = AbilityHasGoAgain($cardID, $from);
    if (GetResolvedAbilityType($cardID, $from) == "A") $hasGoAgain = CurrentEffectGrantsNonAttackActionGoAgain($cardID, $from, $uniqueID) || $hasGoAgain;
  } else {
    $hasMeld = HasMeld($cardID);
    $cardTypeIsAction = DelimStringContains($cardType, "A");
    $cardTypeIsInstant = DelimStringContains($cardType, "I");
    $hasGoAgain = $hasMeld ? 0 : HasGoAgain($cardID, $from);
    if (GetClassState($player, $CS_NextNAACardGoAgain) && ($cardTypeIsAction || $from == "MELD")) {
      $hasGoAgain = true;
      SetClassState($player, $CS_NextNAACardGoAgain, 0);
      SearchCurrentTurnEffects("mage_master_boots", $player, true);
    }
    $character = &GetPlayerCharacter($player);
    $characterCount = count($character);
    $characterPieceSize = CharacterPieces();
    for ($i = 0; $i < $characterCount; $i += $characterPieceSize) {
      if ($character[$i + 1] != 2) continue;
      switch ($character[$i]) {
        case "silversheen_needle":
          if (CardNameContains($cardID, "Fabric", $player, true)) $hasGoAgain = true;
          break;
        case "compass_of_sunken_depths":
          if (GetClassState($player, $CS_NumWateryGrave) == 1 && HasWateryGrave($cardID) && $from=="GY") {
            $hasGoAgain = true;
          }
          break;
        case "shield_beater":
          if (CardNameContains($cardID, "Visit Anvilheim", $player)) $hasGoAgain = true;
          break;
        default:
          break;
      }
    }
    $numActionsPlayed = count($actionsPlayed);
    if ($numActionsPlayed > 2 && TalentContains($actionsPlayed[$numActionsPlayed-3], "LIGHTNING", $mainPlayer) && $actionsPlayed[$numActionsPlayed-2] == "current_funnel_blue" && $cardTypeIsAction) {
      if (SearchCurrentTurnEffects("current_funnel_blue", $mainPlayer, remove: true)) $hasGoAgain = true;
    }
    if ($cardType == "AA" && SearchCurrentTurnEffectsAny(["blizzard_blue", "rainbow_goo_trap_red"], $player)) $hasGoAgain = false;
    if ($cardTypeIsAction) $hasGoAgain = CurrentEffectGrantsNonAttackActionGoAgain($cardID, $from, $uniqueID) || $hasGoAgain;
    if ($cardTypeIsAction && $hasGoAgain && (SearchAuras("fog_down_yellow", 1) || SearchAuras("fog_down_yellow", 2))) $hasGoAgain = false;
    if ($cardTypeIsInstant && !$hasMeld){
      $hasGoAgain = $hasGoAgain || CurrentEffectGrantsInstantGoAgain($cardID, $from);
    }
    elseif ($cardTypeIsInstant && $from != "MELD" && IsMeldInstantName($additionalCosts)){
      // handles case of only right side
      $hasGoAgain = $hasGoAgain || CurrentEffectGrantsInstantGoAgain($cardID, $from);
    }
    elseif ($from == "MELD" && $additionalCosts == "MELD"){
      // handles case of left side resolving after melding
      $hasGoAgain = $hasGoAgain || HasGoAgain($cardID) || CurrentEffectGrantsInstantGoAgain($cardID, $from);
    }
    elseif ($from == "MELD"){
      // handles case of only left side
      $hasGoAgain = $hasGoAgain || HasGoAgain($cardID);
    }
  }
  if ($player == $mainPlayer && $hasGoAgain && !$goAgainPrevented) {
    if(SearchCurrentTurnEffects("arc_lightning_yellow", $player)) {
      $numEffects = $CurrentTurnEffects->NumEffects();
      for ($i = 0; $i < $numEffects; ++$i) {
        $Effect = $CurrentTurnEffects->Effect($i, true);
        if ($Effect->EffectID() == "arc_lightning_yellow") {
          SetArcaneTarget($mainPlayer, $Effect->EffectID(), "any");
          Await($mainPlayer, "AddTrigger", lastResultName:"target", cardID:$Effect->EffectID(), uniqueID:$Effect->AppliestoUniqueID());
        }
      }
    }
    ++$actionPoints;
  }}

function PitchDeck($player, $index)
{
  $deck = new Deck($player);
  $cardID = RemovePitch($player, $index);
  $deck->AddBottom($cardID, "PITCH");
}

function GetUniqueId($cardID = "", $player = "")
{
  global $permanentUniqueIDCounter;
  ++$permanentUniqueIDCounter;
  return $player . ";" . $cardID . ";" . $permanentUniqueIDCounter;
}

function IsHeroAttackTarget()
{
  global $combatChainState, $CCS_AttackTarget;
  $MZTarget = GetCombatChainState($CCS_AttackTarget);
  if ($MZTarget == "NA") return false;
  foreach (explode(",", $MZTarget) as $target) {
    if (str_starts_with($target, "THEIRCHAR-") || $target === "THEIRCHAR") return true;
  }
  return false;
}

// Damage callbacks pass the player number when a hero was damaged, and a zone string ("ALLY", "THEIRALLY-0") otherwise.
function IsHeroDamageTarget($target)
{
  return is_numeric($target) && (intval($target) === 1 || intval($target) === 2);
}

function IsHeroLightning($player)
{
  $char = &GetPlayerCharacter($player);
  if(TalentContains($char[0], "LIGHTNING", $player)) return true;
  return false;
}

function IsSpecificAllyAttackTarget($player, $index, $uniqueID)
{
  global $combatChainState, $CCS_AttackTargetUID;
  $mzTarget = GetAttackTarget();
  foreach(explode(",", $mzTarget) as $target) {
    $mzArr = explode("-", $target);
    if ($mzArr[0] == "ALLY" || $mzArr[0] == "MYALLY" || $mzArr[0] == "THEIRALLY") {
      if ($index == intval($mzArr[1]) && $uniqueID == GetCombatChainState($CCS_AttackTargetUID)) return true;
    }
  }
  return false;
}

function IsSpecificAuraAttackTarget($player, $index, $uniqueID)
{
  global $combatChainState, $CCS_AttackTargetUID;
  $mzTarget = GetAttackTarget();
  foreach(explode(",", $mzTarget) as $target) {
    $mzArr = explode("-", $target);
    if ($mzArr[0] == "AURAS" || $mzArr[0] == "MYAURAS" || $mzArr[0] == "THEIRALLYAURAS") {
      if ($index == intval($mzArr[1]) && $uniqueID == GetCombatChainState($CCS_AttackTargetUID)) return true;
    }
  }
  return false;
}

function IsAllyAttacking()
{
  global $combatChain;
  if (empty($combatChain)) return false;
  return DelimStringContains(CardSubtype($combatChain[0]), "Ally");
}

function IsSpecificAllyAttacking($player, $index)
{
  global $combatChain, $combatChainState, $CCS_WeaponIndex, $mainPlayer, $CombatChain;
  if (count($combatChain) == 0) return false;
  if ($mainPlayer != $player) return false;
  $AllyCard = new AllyCard($index, $player);
  $AttackCard = $CombatChain->AttackCard();
  if ($AttackCard->OriginUniqueID() != $AllyCard->UniqueID()) return false;
  return true;
}

function IsSpecificAuraAttacking($player, $uniqueID)
{
  global $CombatChain, $mainPlayer;
  if (!$CombatChain->HasCurrentLink()) return false;
  if ($mainPlayer != $player) return false;
  if (!DelimStringContains(CardSubtype($CombatChain->AttackCard()->ID()), "Aura")) return false;
  if ($CombatChain->AttackCard()->OriginUniqueID() != $uniqueID) return false;
  return true;
}

function IsSpecificWeaponAttacking($player, $uniqueID)
{
  global $CombatChain, $mainPlayer;
  if (!$CombatChain->HasCurrentLink()) return false;
  if ($mainPlayer != $player) return false;
  if (!TypeContains($CombatChain->AttackCard()->ID(), "W")) return false;
  if ($CombatChain->AttackCard()->OriginUniqueID() != $uniqueID) return false;
  return true;
}

function CanRevealCards($player)
{
  $otherPlayer = 3 - $player;
  if (SearchAurasForCard("channel_the_bleak_expanse_blue", $player) != "" || SearchAurasForCard("channel_the_bleak_expanse_blue", $otherPlayer) != "") {
    WriteLog("Reveal prevented by " . CardLink("channel_the_bleak_expanse_blue", "channel_the_bleak_expanse_blue"));
    return false;
  }
  return true;
}

function GetDamagePreventionIndices($player, $type, $damage, $preventable=true, $source = "")
{
  global $currentTurnEffects, $CombatChain, $ChainLinks, $Stack;
  $rv = "";
  $auras = &GetAuras($player);
  $indicesArr = [];
  $auraCount = count($auras);
  $auraPieces = AuraPieces();

  for ($i = 0; $i < $auraCount; $i += $auraPieces) {
    if (AuraDamagePreventionAmount($player, $i, $type, check: true, preventable: $preventable) > 0 || HasWard($auras[$i], $player)) {
      $indicesArr[] = $i;
    }
  }
  $mzIndices = SearchMultiZoneFormat(implode(",", $indicesArr), "MYAURAS");

  $permanents = &GetPermanents($player);
  $indicesArr = [];
  $permsCount = count($permanents);
  $permsPieces = PermanentPieces();
  for ($i = 0; $i < $permsCount; $i += $permsPieces) {
    if (PermanentDamagePreventionAmount($player, $i, $damage) > 0) {
      $indicesArr[] = $i;
    }
  }
  $mzIndices = CombineSearches($mzIndices, SearchMultiZoneFormat(implode(",", $indicesArr), "MYPERM"));

  $char = &GetPlayerCharacter($player);
  $indicesArr = [];
  $charCount = count($char);
  $charPieces = CharacterPieces();
  for ($i = 0; $i < $charCount; $i += $charPieces) {
    if ($char[$i + 1] != 0 && (WardAmount($char[$i], $player) > 0 || CharacterDamagePreventionAmount($player, $i, $damage, $preventable) > 0) && $char[$i + 12] == "UP") {
      $indicesArr[] = $i;
    }
  }
  $mzIndices = CombineSearches($mzIndices, SearchMultiZoneFormat(implode(",", $indicesArr), "MYCHAR"));

  $items = &GetItems($player);
  $itemCount = count($items);
  $itemPieces = ItemPieces();
  $indicesArr = [];
  for ($i = 0; $i < $itemCount; $i += $itemPieces) {
    if (ItemDamagePreventionAmount($player, $i, $damage, $preventable) > 0) {
      $indicesArr[] = $i;
    }
  }
  $mzIndices = CombineSearches($mzIndices, SearchMultizoneFormat(implode(",", $indicesArr), "MYITEMS"));

  $allies = &GetAllies($player);
  $indices = [];
  $alliesCount = count($allies);
  $allyPieces = AllyPieces();
  for ($i = 0; $i + $allyPieces - 1 < $alliesCount; $i += $allyPieces) {
    if (($allies[$i + 1] ?? 0) != 0 && WardAmount($allies[$i] ?? "-", $player) > 0)
      $indices[] = $i;
  }
  $indices = SearchMultiZoneFormat(implode(",", $indices), "MYALLY");
  $mzIndices = CombineSearches($mzIndices, $indices);

  $indexParts = [];
  $cteCount = count($currentTurnEffects);
  $ctePieces = CurrentTurnEffectsPieces();
  for ($i = 0; $i < $cteCount; $i += $ctePieces) {
    if (($currentTurnEffects[$i + 1] == $player || IsBreakOfDawn($currentTurnEffects[$i])) && CurrentTurnEffectDamagePreventionAmount($player, $i, $damage, $type, $source, $preventable) > 0) {
      $indexParts[] = $i;
    }
  }
  $indices = SearchMultiZoneFormat(implode(",", $indexParts), "CURRENTTURNEFFECTS");
  $mzIndices = CombineSearches($mzIndices, $indices);

  $rv = $mzIndices;
  return $rv;
}

function GetDamagePreventionTargetIndices()
{
  global $combatChain, $currentPlayer, $Stack, $ChainLinks, $chainLinks;
  $otherPlayer = 3 - $currentPlayer;
  $rv = [];
  $numLayers = $Stack->NumLayers();
  for ($i = 0; $i < $numLayers; ++$i) {
    $Layer = $Stack->Card($i, true);
    // non-card layers are not valid damage sources
    if ($Layer->IsCardLayer()) $rv[] = "LAYER-" . $Layer->Index();
  }
  $rv = implode(",", $rv);
  if (count($combatChain) > 0 && CardType($combatChain[0]) != "W" && !SubtypeContains($combatChain[0], "Ally")) {
    //don't find weapons and allies here, they're handled elsewhere
    $rv = CombineSearches($rv, "CC-0");
  }
  $rv = CombineSearches($rv, SearchMultiZoneFormat(SearchCharacter($otherPlayer, type: "W"), "THEIRCHAR"));
  $rv = CombineSearches($rv, SearchMultiZoneFormat(SearchAllies($otherPlayer), "THEIRALLY"));
  $rv = CombineSearches($rv, SearchMultiZoneFormat(SearchAura($otherPlayer), "THEIRAURAS"));
  $rv = CombineSearches($rv, SearchMultiZoneFormat(SearchAura($currentPlayer), "MYAURAS"));
  $rv = CombineSearches($rv, SearchMultiZoneFormat(SearchItems($otherPlayer), "THEIRITEMS"));
  if (ArsenalHasFaceUpCard($otherPlayer)) $rv = CombineSearches($rv, SearchMultiZoneFormat(SearchArsenal($otherPlayer), "THEIRARS"));
  $rv = CombineSearches($rv, SearchMultiZoneFormat(SearchCharacter($otherPlayer, type: "C"), "THEIRCHAR"));
  $chainLinksCount = $ChainLinks->NumLinks();
  for ($i = 0; $i < $chainLinksCount; ++$i) {
    if (($chainLinks[$i][2] ?? 0))
      $rv = CombineSearches($rv, "PASTCHAINLINK-0-$i");
  }
  return $rv;
}

function SelfCostModifier($cardID, $from)
{
  global $CS_NumCharged, $currentPlayer, $combatChain, $layers, $CS_NumVigorDestroyed, $CS_NumCardsDrawn;
  global $CS_CheeredThisTurn, $mainPlayer;
  $otherPlayer = ($currentPlayer == 1) ? 2 : 1;
  $card = GetClass($cardID, $currentPlayer);
  if ($card != "-") return $card->SelfCostModifier($from);
  switch ($cardID) {
    case "ninth_blade_of_the_blood_oath_yellow":
    case "reduce_to_runechant_red":
    case "reduce_to_runechant_yellow":
    case "reduce_to_runechant_blue":
    case "amplify_the_arknight_red":
    case "amplify_the_arknight_yellow":
    case "amplify_the_arknight_blue":
    case "drawn_to_the_dark_dimension_red":
    case "drawn_to_the_dark_dimension_yellow":
    case "drawn_to_the_dark_dimension_blue":
    case "rune_flash_red":
    case "rune_flash_yellow":
    case "rune_flash_blue":
    case "runic_reckoning_red":
    case "sonata_galaxia_red":
      return -1 * NumRunechants($currentPlayer);
    case "bolting_blade_yellow":
      return -1 * (2 * GetClassState($currentPlayer, $CS_NumCharged));
    case "blinding_beam_red":
    case "blinding_beam_yellow":
    case "blinding_beam_blue":
      $targetIndex = $layers[3] ?? -1;
      if (!is_numeric($targetIndex) || !isset($combatChain[(int)$targetIndex])) return 0;
      return TalentContains($combatChain[(int)$targetIndex], "SHADOW") ? -1 : 0;
    case "jump_start_red":
    case "jump_start_yellow":
    case "jump_start_blue":
    case "rev_up_red":
    case "rev_up_yellow":
    case "rev_up_blue":
      return SearchMultizone($currentPlayer, "MYITEMS:isSameName=hyper_driver_red") != "" ? -1 : 0;
    case "bonds_of_ancestry_red":
    case "bonds_of_ancestry_yellow":
    case "bonds_of_ancestry_blue":
      return ComboActive($cardID) ? -2 : 0;
    case "descendent_gustwave_red":
    case "descendent_gustwave_yellow":
    case "descendent_gustwave_blue":
      return ComboActive($cardID) ? -1 : 0;
    case "bleed_out_red":
    case "bleed_out_yellow":
    case "bleed_out_blue":
      return -1 * DamageDealtBySubtype("Dagger");
    case "dimenxxional_vortex":
    case "grim_feast_red":
    case "grim_feast_yellow":
    case "grim_feast_blue":
    case "vile_inquisition_red":
    case "vile_inquisition_yellow":
    case "vile_inquisition_blue":
      return $from == "BANISH" ? -2 : 0;
    case "liquid_cooled_mayhem_red":
    case "liquid_cooled_mayhem_yellow":
    case "liquid_cooled_mayhem_blue":
      return EvoUpgradeAmount($currentPlayer) * -1;
    case "annihilator_engine_red":
    case "terminator_tank_red":
    case "war_machine_red":
      return EvoUpgradeAmount($currentPlayer) >= 2 ? -3 : 0;
    case "quickfire_red":
    case "quickfire_yellow":
    case "quickfire_blue":
      return SearchCount(SearchMultizone($currentPlayer, "MYITEMS:isSameName=hyper_driver_red")) * -1;
    case "primed_to_fight_red":
      if (GetClassState($currentPlayer, $CS_NumVigorDestroyed) > 0 || CountAura("vigor", $currentPlayer) > 0) return -1;
      else return 0;
    case "stains_of_the_redback_red":
    case "stains_of_the_redback_yellow":
    case "stains_of_the_redback_blue":
      return (CheckMarked(player: $otherPlayer)) ? -1 : 0;
    case "rising_energy_red":
    case "rising_energy_yellow":
    case "rising_energy_blue":
      return GetClassState($currentPlayer, $CS_NumCardsDrawn) > 0 ? -1 : 0;
    case "wrath_of_retribution_red":
    case "blood_drop_red":
    case "blood_line_red":
    case "blood_runs_deep_red":
    case "fire_and_brimstone_red":
    case "dynastic_dedication_red":
    case "imperial_intent_red":
      return -1 * NumDraconicChainLinks();
    case "compounding_anger_red":
    case "bubble_to_the_surface_red":
    case "drop_of_dragon_blood_red":
      return $currentPlayer == $mainPlayer ? (-1 * NumDraconicChainLinks()) : 0;
    case "solid_ground_blue":
      return -1 * NumSeismicSurge($currentPlayer);
    case "gold_hunter_ketch_yellow":
      $myNumGold = CountItem("gold", $currentPlayer);
      $theirNumGold = CountItem("gold", $otherPlayer);
      return $myNumGold < $theirNumGold ? -2 : 0;
    default:
      return 0;
  }
}

function IsAlternativeCostPaid($cardID, $from)
{
  global $currentTurnEffects, $currentPlayer, $combatChainState, $CCS_WasRuneGate, $CS_BanishPlayMode;
  $isAlternativeCostPaid = false;
  $currentTurnEffectsPieces = CurrentTurnEffectsPieces();
  for ($i = count($currentTurnEffects) - $currentTurnEffectsPieces; $i >= 0; $i -= $currentTurnEffectsPieces) {
    $remove = false;
    $card = GetClass($currentTurnEffects[$i], $currentPlayer);
    if ($card != "-") $isAlternativeCostPaid = $isAlternativeCostPaid || $card->CurrentTurnEffectPaid($cardID, $from, $remove, $i);
    if ($currentTurnEffects[$i + 1] == $currentPlayer) {
      switch ($currentTurnEffects[$i]) {
        case "cash_in_yellow":
        case "soul_reaping_red":
        case "rise_above_red":
        case "life_of_the_party_red":
        case "life_of_the_party_yellow":
        case "life_of_the_party_blue":
        case "double_down_red-PAID":
        case "10000_year_reunion_red":
          $isAlternativeCostPaid = true;
          $remove = true;
          break;
        default:
          break;
      }
      if ($remove) RemoveCurrentTurnEffect($i);
    }
  }
  if ($from == "BANISH" && GetClassState($currentPlayer, $CS_BanishPlayMode) == "Runegate"
      && HasRunegate($cardID) && NumRunechants($currentPlayer) >= CardCost($cardID, $from)) {
    SetCombatChainState($CCS_WasRuneGate, 1);
    return true;
  }
  return $isAlternativeCostPaid;
}

function BanishCostModifier($from, $index, $cost)
{
  global $currentPlayer;
  $otherPlayer = (OtherPlayer($currentPlayer));
  if ($from != "BANISH" && $from != "THEIRBANISH") return 0;
  $from == "BANISH" ? $banish = GetBanish($currentPlayer) : $banish = GetBanish($otherPlayer);
  $mod = explode("-", $banish[$index + 1]);
  return match ($mod[0]) {
    "sonic_boom_yellow" => -1 * intval($mod[1]),
    "TCCGorgonsGaze" => -1 * intval($cost),
    default => 0,
  };
}

function IsCurrentAttackName($name)
{
  return in_array($name, GetCurrentAttackNames());
}

function IsCardNamed($player, $cardID, $name)
{
  global $currentTurnEffects;
  if (CardName($cardID) == $name) return true;
  $currentTurnEffectsCount = count($currentTurnEffects);
  $currentTurnEffectPieces = CurrentTurnEffectPieces();
  for ($i = 0; $i < $currentTurnEffectsCount; $i += $currentTurnEffectPieces) {
    if (!isset($currentTurnEffects[$i + 1]) || $currentTurnEffects[$i + 1] != $player) continue;
    $effectArr = explode("-", $currentTurnEffects[$i], 2);
    $givenNames = CurrentEffectNameModifier($effectArr[0], isset($effectArr[1]) ? GamestateUnsanitize($effectArr[1]) : "N/A", $player, $cardID);
    //You have to do this at the end, or you might have a recursive loop -- e.g. with head_leads_the_tail_red
    if ($givenNames != "" && DelimStringContains($givenNames, $name)) return true;
  }
  return false;
}

function GetCurrentAttackNames()
{
  global $combatChain, $currentTurnEffects, $mainPlayer;
  $names = [];
  if (count($combatChain) == 0) return $names;
  $names[] = CardName($combatChain[0]);
  $currentTurnEffectsCount = count($currentTurnEffects);
  $currentTurnEffectPieces = CurrentTurnEffectPieces();
  for ($i = 0; $i < $currentTurnEffectsCount; $i += $currentTurnEffectPieces) {
    if (!isset($currentTurnEffects[$i + 1]) || $currentTurnEffects[$i + 1] != $mainPlayer) continue;
    $effectArr = explode("-", $currentTurnEffects[$i], 2);
    $name = CurrentEffectNameModifier($effectArr[0], isset($effectArr[1]) ? GamestateUnsanitize($effectArr[1]) : "N/A", $mainPlayer, $combatChain[0]);
    //You have to do this at the end, or you might have a recursive loop -- e.g. with head_leads_the_tail_red
    if ($name != "" && IsCombatEffectActive($effectArr[0], effectIndex:$i) && !IsCombatEffectLimited($i)) {
      if (str_contains($name, ","))
        array_push($names, ...explode(",", $name));
      else $names[] = $name;
    }
  }
  return $names;
}

function SerializeCurrentAttackNames()
{
  $names = GetCurrentAttackNames();
  foreach ($names as $index => $name) $names[$index] = GamestateSanitize($name);
  return implode(",", $names);
}

function HasAttackName($name)
{
  global $chainLinkSummary;
  $chainLinkSummaryCount = count($chainLinkSummary);
  $chainLinkSummaryPieces = ChainLinkSummaryPieces();
  for ($i = 0; $i < $chainLinkSummaryCount; $i += $chainLinkSummaryPieces) {
    $names = explode(",", $chainLinkSummary[$i + 4]);
    $namesCount = count($names);
    for ($j = 0; $j < $namesCount; ++$j) {
      if ($name == GamestateUnsanitize($names[$j])) return true;
    }
  }
  return false;
}

function HitEffectsArePrevented($cardID)
{
  global $combatChainState, $CCS_ChainLinkHitEffectsPrevented, $mainPlayer, $defPlayer;
  if (SearchCurrentTurnEffects("gallow_end_of_the_line_yellow", $mainPlayer)) return true;
  if (SearchCurrentTurnEffects("dense_blue_mist_blue-HITPREVENTION", $defPlayer)) return true;
  if (TypeContains($cardID, "AA") && SearchCurrentTurnEffects("tarpit_trap_yellow", $defPlayer)) return true;
  return GetCombatChainState($CCS_ChainLinkHitEffectsPrevented);
}

function HitEffectsPreventedThisLink()
{
  global $combatChainState, $CCS_ChainLinkHitEffectsPrevented;
  SetCombatChainState($CCS_ChainLinkHitEffectsPrevented, 1);
}

function HitsInRow()
{
  global $chainLinkSummary;
  $numHits = 0;
  $summaryPieces = ChainLinkSummaryPieces();
  for ($i = count($chainLinkSummary) - $summaryPieces; $i >= 0 && intval($chainLinkSummary[$i + 5]) > 0; $i -= $summaryPieces) {
    ++$numHits;
  }
  return $numHits;
}

function HitsInCombatChain()
{
  global $chainLinkSummary, $combatChainState, $CCS_HitThisLink, $CCS_DamageDealt;
  $numHits = intval(GetCombatChainState($CCS_HitThisLink)); //track flicks
  if (GetCombatChainState($CCS_DamageDealt) > 0) $numHits += 1; //tracks during thhe damage step
  $summaryPieces = ChainLinkSummaryPieces();
  for ($i = count($chainLinkSummary) - $summaryPieces; $i >= 0; $i -= $summaryPieces) {
    $numHits += intval($chainLinkSummary[$i + 5]);
  }
  return $numHits;
}

function NumAttacksHit()
{
  global $chainLinkSummary;
  $numHits = 0;
  $summaryPieces = ChainLinkSummaryPieces();
  for ($i = count($chainLinkSummary) - $summaryPieces; $i >= 0; $i -= $summaryPieces) {
    if ($chainLinkSummary[$i] > 0) ++$numHits;
  }
  return $numHits;
}

function NumChainLinks()
{
  global $chainLinkSummary, $combatChain;
  $numLinks = count($chainLinkSummary) / ChainLinkSummaryPieces();
  if (!empty($combatChain)) ++$numLinks;
  return $numLinks;
}

function ClearGameFiles($gameName, $isRematch = false)
{
  if ($isRematch) {
    // For rematch, reset the undo backups with beginTurnGamestate
    global $filepath;
    $filepath = "./Games/" . $gameName . "/";
    include_once "ParseGamestate.php";
    ResetUndoBackupsForRematch();
  } else {
    // For normal cleanup, just unlink the files
    @unlink("./Games/" . $gameName . "/gamestateBackup.txt");
    @unlink("./Games/" . $gameName . "/beginTurnGamestate.txt");
    @unlink("./Games/" . $gameName . "/lastTurnGamestate.txt");
    @unlink("./Games/" . $gameName . "/startChainLinkGamestate.txt");
  }
}

function PlayAbility($cardID, $from, $resourcesPaid, $target = "-", $additionalCosts = "-")
{
  global $currentPlayer, $CS_NumCrouchingTigerPlayedThisTurn, $currentTurnEffects, $CombatChain;
  $cardID = ShiyanaCharacter($cardID);
  $set = CardSet($cardID);
  $class = CardClass($cardID);
  // clean up targets. Make this its own function?
  if ($target != "-") {
    $targets = explode(",", $target);
    $cleanedTargets = [];
    foreach ($targets as $targ) {
      $targetArr = explode("-", $targ);
      switch ($targetArr[0]) {
        case "LAYERUID":
          if (!HasMeld($cardID)) { // skip this for null//shock
            $targetArr[0] = "LAYER";
            $targetArr[1] = SearchLayersForUniqueID($targetArr[1]);
          }
          break;
        case "COMBATCHAINLINK":
          if (!is_numeric($targetArr[1])) {
            $targetCard = $CombatChain->FindCardUID($targetArr[1]);
            $targetArr[1] = $targetCard != "" ? $targetCard->Index() : -1;
          }
          break;
      }
      if ($targetArr[0] == "PASTCHAINLINK") {
        $cleanedTarget = implode("-", $targetArr);
      }
      elseif (isset($targetArr[1])) $cleanedTarget = $targetArr[0] . "-" . $targetArr[1];
      else $cleanedTarget = $targetArr[0];
      $cleanedTargets[] = $cleanedTarget;
    }
    $target = implode(",", $cleanedTargets);
  }
  if (($set == "ELE" || $set == "UPR") && $additionalCosts != "-" && HasFusion($cardID)) {
    FuseAbility($cardID, $currentPlayer, $additionalCosts);
  }
  if (IsCardNamed($currentPlayer, $cardID, "Crouching Tiger")) IncrementClassState($currentPlayer, $CS_NumCrouchingTigerPlayedThisTurn);
  if (HasMeld($cardID)) {
    AddDecisionQueue("PASSPARAMETER", $currentPlayer, $additionalCosts, 1);
    AddDecisionQueue("APPENDLASTRESULT", $currentPlayer, "|$target|$from", 1);
    AddDecisionQueue("MELD", $currentPlayer, $cardID, 1);
    return "";
  }
  $card = GetClass($cardID, $currentPlayer);
  if ($card != "-") return $card->PlayAbility($from, $resourcesPaid, $target, $additionalCosts);
  if ($set == "WTR") return WTRPlayAbility($cardID, $from, $resourcesPaid, $target, $additionalCosts);
  else if ($set == "ARC") {
    return match ($class) {
      "MECHANOLOGIST" => ARCMechanologistPlayAbility($cardID, $from, $resourcesPaid, $target, $additionalCosts),
      "RANGER" => ARCRangerPlayAbility($cardID, $from, $resourcesPaid, $target, $additionalCosts),
      "RUNEBLADE" => ARCRunebladePlayAbility($cardID, $from, $resourcesPaid, $target, $additionalCosts),
      "WIZARD" => ARCWizardPlayAbility($cardID, $from, $resourcesPaid, $target, $additionalCosts),
      "GENERIC" => ARCGenericPlayAbility($cardID, $from, $resourcesPaid, $target, $additionalCosts),
      default => "",
    };
  } else if ($set == "CRU") return CRUPlayAbility($cardID, $from, $resourcesPaid, $target, $additionalCosts);
  else if ($set == "MON") {
    return match ($class) {
      "BRUTE" => MONBrutePlayAbility($cardID, $from, $resourcesPaid, $target, $additionalCosts),
      "ILLUSIONIST" => MONIllusionistPlayAbility($cardID, $from, $resourcesPaid, $target, $additionalCosts),
      "RUNEBLADE" => MONRunebladePlayAbility($cardID, $from, $resourcesPaid, $target, $additionalCosts),
      "WARRIOR" => MONWarriorPlayAbility($cardID, $from, $resourcesPaid, $target, $additionalCosts),
      "GENERIC" => MONGenericPlayAbility($cardID, $from, $resourcesPaid, $target, $additionalCosts),
      "NONE" => MONTalentPlayAbility($cardID, $from, $resourcesPaid, $target, $additionalCosts),
      default => "",
    };
  } else if ($set == "ELE") {
    return match ($class) {
      "GUARDIAN" => ELEGuardianPlayAbility($cardID, $from, $resourcesPaid, $target, $additionalCosts),
      "RANGER" => ELERangerPlayAbility($cardID, $from, $resourcesPaid, $target, $additionalCosts),
      "RUNEBLADE" => ELERunebladePlayAbility($cardID, $from, $resourcesPaid, $target, $additionalCosts),
      default => ELETalentPlayAbility($cardID, $from, $resourcesPaid, $target, $additionalCosts),
    };
  } else if ($set == "EVR") return EVRPlayAbility($cardID, $from, $resourcesPaid, $target, $additionalCosts);
  else if ($set == "UPR") return UPRPlayAbility($cardID, $from, $resourcesPaid, $target, $additionalCosts);
  else if ($set == "DVR") return DVRPlayAbility($cardID);
  else if ($set == "RVD") return RVDPlayAbility($cardID);
  else if ($set == "DYN") return DYNPlayAbility($cardID, $from, $resourcesPaid, $target, $additionalCosts);
  else if ($set == "OUT") return OUTPlayAbility($cardID, $from, $resourcesPaid, $target, $additionalCosts);
  else if ($set == "DTD") return DTDPlayAbility($cardID, $from, $resourcesPaid, $target, $additionalCosts);
  else if ($set == "TCC") return TCCPlayAbility($cardID, $from, $resourcesPaid, $target, $additionalCosts);
  else if ($set == "EVO") return EVOPlayAbility($cardID, $from, $resourcesPaid, $target, $additionalCosts);
  else if ($set == "HVY") return HVYPlayAbility($cardID, $from, $resourcesPaid, $target, $additionalCosts);
  else if ($set == "AKO") return AKOPlayAbility($cardID, $from, $resourcesPaid, $target, $additionalCosts);
  else if ($set == "MST") return MSTPlayAbility($cardID, $from, $resourcesPaid, $target, $additionalCosts);
  else if ($set == "ASB") return ASBPlayAbility($cardID, $from, $resourcesPaid, $target, $additionalCosts);
  else if ($set == "AAZ") return AAZPlayAbility($cardID, $from, $resourcesPaid, $target, $additionalCosts);
  else if ($set == "ROS") return ROSPlayAbility($cardID, $from, $resourcesPaid, $target, $additionalCosts);
  else if ($set == "TER") return TERPlayAbility($cardID, $from, $resourcesPaid, $target, $additionalCosts);
  else if ($set == "AUR") return AURPlayAbility($cardID, $from, $resourcesPaid, $target, $additionalCosts);
  else if ($set == "AIO") return AIOPlayAbility($cardID, $from, $resourcesPaid, $target, $additionalCosts);
  else if ($set == "AJV") return AJVPlayAbility($cardID, $from, $resourcesPaid, $target, $additionalCosts);
  else if ($set == "HNT") return HNTPlayAbility($cardID, $from, $resourcesPaid, $target, $additionalCosts);
  else if ($set == "AST") return ASTPlayAbility($cardID, $from, $resourcesPaid, $target, $additionalCosts);
  else if ($set == "AMX") return AMXPlayAbility($cardID, $from, $resourcesPaid, $target, $additionalCosts);
  else if ($set == "SEA") return SEAPlayAbility($cardID, $from, $resourcesPaid, $target, $additionalCosts);
  else if ($set == "MPG") return MPGPlayAbility($cardID, $from, $resourcesPaid, $target, $additionalCosts);
  else if ($set == "ASR") return ASRPlayAbility($cardID, $from, $resourcesPaid, $target, $additionalCosts);
  else if ($set == "AGB") return AGBPlayAbility($cardID, $from, $resourcesPaid, $target, $additionalCosts);
  else if ($set == "SUP") return SUPPlayAbility($cardID, $from, $resourcesPaid, $target, $additionalCosts);
  else if ($set == "APS") return APSPlayAbility($cardID, $from, $resourcesPaid, $target, $additionalCosts);
  else if ($set == "ARR") return ARRPlayAbility($cardID, $from, $resourcesPaid, $target, $additionalCosts);
  else if ($set == "AAC") return AACPlayAbility($cardID, $from, $resourcesPaid, $target, $additionalCosts);
  else if ($set == "PEN") return PENPlayAbility($cardID, $from, $resourcesPaid, $target, $additionalCosts);
  else {
    switch ($cardID) {
      case "jack_o_lantern_red":
      case "jack_o_lantern_yellow":
      case "jack_o_lantern_blue":
        $deck = new Deck($currentPlayer);
        if (!$deck->Empty()) if (ColorContains($deck->BanishTop(), PitchValue($cardID), $currentPlayer)) PlayAura("runechant", $currentPlayer, 1, true);
        return "";
      case "blaze_firemind":
        $index = SearchCurrentTurnEffectsForIndex("blaze_firemind", $currentPlayer);
        $dynCost = explode("-", $currentTurnEffects[$index], 2);
        MZMoveCard($currentPlayer, "MYHAND:type=A;class=WIZARD;arcaneDamage=" . $dynCost[1], "MYBANISH,HAND,INST," . $cardID . "," . $currentPlayer);
        return "";
      case "magrar":
          PlayAura("zen_state", $currentPlayer);
          PlayAura("inertia", $currentPlayer);
        return "";
      case "fabric_of_spring_yellow":
        if (!SearchCharacterAliveSubtype($currentPlayer, "Chest")) {
          //I'm not bothering with the double sided stuff
          EquipEquipment($currentPlayer, "fyendals_spring_tunic", "Chest");
        }
        return "";
      case "venomback_fabric_yellow":
        if (!SearchCharacterAliveSubtype($currentPlayer, "Legs")) {
          //I'm not bothering with the double sided stuff
          EquipEquipment($currentPlayer, "scabskin_leathers", "Legs");
        }
        return "";
      case "bravo_flattering_showman":
        $Arsenal = new Arsenal($currentPlayer);
        if (!ArsenalHasFaceDownCard($currentPlayer)) return "";
        $arsenalCardUID = SetArsenalFacing("UP", $currentPlayer);
        $ArsenalCard = $Arsenal->FindCardUID($arsenalCardUID);
        if(HasCrush($ArsenalCard->CardID())) {
          AddCurrentTurnEffect($cardID, $currentPlayer, uniqueID:$arsenalCardUID);
        }
        return "";
      default:
        break;
    }
  }
  return "";
}

function PitchAbility($cardID, $from="HAND", $index=-1)
{
  global $currentPlayer, $CS_NumAddedToSoul, $actionPoints, $mainPlayer;
  $pitch = GetPitch($currentPlayer);
  if ($index == -1)
    $index = count($pitch) - PitchPieces();
  $pitchValue = PitchValue($cardID);
  if (GetClassState($currentPlayer, $CS_NumAddedToSoul) > 0 && SearchCharacterActive($currentPlayer, "vestige_of_sol") && TalentContains($cardID, "LIGHT", $currentPlayer)) {
    GainResources(1, $currentPlayer);
    LogPlayCardStats($currentPlayer, "vestige_of_sol", "EQUIP", "PASSIVE");
  }
  if ($pitchValue == 1) {
    $talismanOfRecompenseIndex = SearchItemForIndex("talisman_of_recompense_yellow", $currentPlayer);
    if ($talismanOfRecompenseIndex > -1) {
      WriteLog(CardLink("talisman_of_recompense_yellow", "talisman_of_recompense_yellow") . " gained 3 instead of 1");
      DestroyItemForPlayer($currentPlayer, $talismanOfRecompenseIndex);
      GainResources(2, $currentPlayer);
    }
    if (ColorContains($cardID, 1, $currentPlayer)) {
      $char = GetPlayerCharacter($currentPlayer);
      if ($char[1] < 3) {
        switch ($char[0]) {
          case "dromai_ash_artist":
          case "dromai":
            AddLayer("TRIGGER", $currentPlayer, $char[0]);
            break;
          default:
            break;
        }
      } 
    }
  }
  CharacterPitchCardAbilities($currentPlayer, $index);
  if (SubtypeContains($cardID, "Chi", $currentPlayer)
    && SearchCharacterAlive($currentPlayer, "meridian_pathway")
    && SearchCharacterForCard($currentPlayer, "meridian_pathway")
    && GetCharacterGemState($currentPlayer, "meridian_pathway") == 1
    && !SearchCurrentTurnEffects("MERIDIANWARD", $currentPlayer)) {
    AddLayer("TRIGGER", $currentPlayer, "meridian_pathway");
  }
  $card = GetClass($cardID, $currentPlayer);
  if ($card != "-") {
    $card->PitchAbility($from);
    if ($from == "DECK") $card->BackAlleyTrigger();
  }
  switch ($cardID) {
    case "heart_of_fyendal_blue":
    case "eye_of_ophidia_blue":
    case "arknight_shard_blue":
    case "plague_hive_yellow":
    case "light_of_sol_yellow":
    case "schism_of_chaos_blue":
    case "riches_of_tropal_dhani_yellow":
    case "master_cog_yellow":
      AddLayer("TRIGGER", $currentPlayer, $cardID);
      break;
    case "blood_of_the_dracai_red":
      AddCurrentTurnEffect($cardID, $currentPlayer);
      break;
    default:
      break;
  }
}

function UnityEffect($cardID)
{
  global $defPlayer;
  $card = GetClass($cardID, $defPlayer);
  if ($card != "-") $card->UnityEffect();
  switch ($cardID) {
    case "united_we_stand_yellow"://United We Stand
      $char = &GetPlayerCharacter($defPlayer);
      $unityHeroes = [
        "courage" => ["ser_boltyn_breaker_of_dawn", "boltyn", "dorinthea_ironsong", "dorinthea", "dorinthea_quicksilver_prodigy"],
        "seismic_surge" => ["bravo_showstopper", "bravo", "bravo_star_of_the_show", "bravo_flattering_showman"],
        "embodiment_of_earth" => ["briar_warden_of_thorns", "briar"],
        "embodiment_of_lightning" => ["lexi_livewire", "lexi"],
        "spellbane_aegis" => ["oldhim_grandfather_of_eternity", "oldhim"],
        "spectral_shield" => ["prism_sculptor_of_arc_light", "prism", "prism_awakener_of_sol", "prism_advent_of_thrones"],
        "eloquence" => ["shiyana_diamond_gemini"],
      ];
      foreach ($unityHeroes as $token => $heroes) {
        if (in_array($char[0], $heroes)) PlayAura($token, $defPlayer);
      }
      break;
    case "anthem_of_spring_blue"://Anthem of Spring
      PlayAura("embodiment_of_earth", $defPlayer);
      break;
    case "northern_winds_blue"://Northern Winds
      AddDecisionQueue("SETDQCONTEXT", $defPlayer, "Choose which heroes create a " . CardLink("spellbane_aegis") . " under their control");
      AddDecisionQueue("BUTTONINPUT", $defPlayer, "Yourself,Opponent,Both,Neither");
      Await($defPlayer, "NorthernWindsUnity", final:true);
      break;
    case "call_down_the_lightning_yellow":
      PlayAura("embodiment_of_lightning", $defPlayer);
      break;
    case "star_struck_yellow":
      PlayAura("seismic_surge", $defPlayer);
      break;
    case "bastion_of_unity":
      AddCurrentTurnEffect("bastion_of_unity", $defPlayer);
      break;
    case "chorus_of_ironsong_yellow":
      PlayAura("courage", $defPlayer);
      break;
    case "alluring_inducement_yellow":
      PlayAura("eloquence", $defPlayer);
      break;
    default:
      break;
  }
}

function IsActionPhase() {
  return SearchLayersForPhase("STARTTURN") == -1 && SearchLayersForPhase("ENDPHASE") == -1;
}

function Draw($player, $mainPhase = true, $fromCardEffect = true, $effectSource = "-", $num=1)
{
  global $EffectContext, $mainPlayer, $CS_NumCardsDrawn, $currentTurnEffects;
  //main phase argument is deprecated
  if ($mainPhase == true) $mainPhase = IsActionPhase();
  $otherPlayer = 3 - $player;
  if ($mainPhase && $player != $mainPlayer) {
    $talismanOfTithes = SearchItemsForCard("talisman_of_tithes_blue", $otherPlayer);
    if ($talismanOfTithes != "") {
      $indices = explode(",", $talismanOfTithes);
      DestroyItemForPlayer($otherPlayer, $indices[0]);
      WriteLog(CardLink("talisman_of_tithes_blue", "talisman_of_tithes_blue") . " prevented a draw");
      --$num;
    }
  }
  if ($num == 0) return "";
  if ($mainPhase && (SearchAurasForCard("sigil_of_the_muse_red", $otherPlayer) != "" || SearchAurasForCard("sigil_of_the_muse_red", $player) != "")) {
    WriteLog("Draw replaced with " . CardLink("ponder") . " creation by " . CardLink("sigil_of_the_muse_red"));
    PlayAura("ponder", $player, $num, effectSource:$effectSource);
    return "";
  }
  if ($fromCardEffect && (SearchAurasForCard("channel_the_bleak_expanse_blue", $otherPlayer) != "" || SearchAurasForCard("channel_the_bleak_expanse_blue", $player) != "")) {
    WriteLog("Draw prevented by " . CardLink("channel_the_bleak_expanse_blue", "channel_the_bleak_expanse_blue"));
    return "";
  }
  if ($mainPhase && (SearchAurasForCard("by_the_book_blue", $otherPlayer) != "" || SearchAurasForCard("by_the_book_blue", $player) != "")) {
    WriteLog("Draw prevented by " . CardLink("by_the_book_blue"));
    return "";
  }
  if ($effectSource == "gold" && SearchCurrentTurnEffects("myrkhellir_helm", $player, true))
    ++$num;
  if ($effectSource == "gold" && SearchCurrentTurnEffects("not_so_fast_yellow", $otherPlayer, true)){
    --$num;
    Draw($otherPlayer, effectSource:"gold");
    WriteLog("💰 NOT SO FAST");
    if ($num == 0) return "";
  }
  $deck = new Deck($player);
  $hand = &GetHand($player);
  if ($deck->Empty()) return -1;
  if (CurrentEffectPreventsDraw($player, $mainPhase)) return -1;

  for ($j = 0; $j < $num; ++$j) {
    $cardID = $deck->Top(remove: true);
    if ($mainPhase && (SearchAurasForCard("chains_of_mephetis_blue", 1) != "" || SearchAurasForCard("chains_of_mephetis_blue", 2) != "")) {
      WriteLog("⛓️ Your draw was banished by " . CardLink("chains_of_mephetis_blue", "chains_of_mephetis_blue"));
      BanishCardForPlayer($cardID, $player, "DECK", "TT", $player);
      continue;
      //It's unclear whether chains of mephetis should skip draw triggerrs. 8.5.6c suggests it should not, but the rules team
      //thinks it does due do specific wording of the effect
    } 
    else {
      $hand[] = $cardID;
      IncrementClassState($player, $CS_NumCardsDrawn);
      if ($fromCardEffect) AddEvent("DRAW", $player . ":" . (count($hand) - 1));
    }
    // triggers for whenever you "draw a card"
    if ($mainPhase && $player == $mainPlayer && (SearchCharacterActive($player, "marlynn_treasure_hunter"))) AddLayer("TRIGGER", $player, "marlynn_treasure_hunter");
    if ($mainPhase && $player == $mainPlayer && (SearchCharacterActive($player, "marlynn"))) AddLayer("TRIGGER", $player, "marlynn");
    if ($mainPhase) {
      $numBrainstorm = CountCurrentTurnEffects("brainstorm_blue", $player);
      if ($numBrainstorm > 0) {
        $character = &GetPlayerCharacter($player);
        for ($i = 0; $i < $numBrainstorm; ++$i) {
          DealArcane(1, 2, "TRIGGER", $character[0]);
        }
      }
    }
  }

  $currentTurnEffectPieces = CurrentTurnEffectPieces(); 
  for ($i = count($currentTurnEffects) - $currentTurnEffectPieces; $i >= 0; $i -= $currentTurnEffectPieces) {
    if ($currentTurnEffects[$i + 1] != $player) continue;
    switch ($currentTurnEffects[$i]) {
      case "anka_drag_under_yellow":
        if ($mainPhase){
          WriteLog("🦈 You are being dragged under by " . CardLink($currentTurnEffects[$i], $currentTurnEffects[$i]));
          AddLayer("TRIGGER", $player, $currentTurnEffects[$i]);
          RemoveCurrentTurnEffect($i);
        }
        break;
      default:
        break;
    }
  }
  //triggers for whenever you draw "one or more cards"
  if ($mainPhase && (SearchCharacterActive($otherPlayer, "valda_brightaxe") || SearchCurrentTurnEffects("valda_brightaxe-SHIYANA", $otherPlayer) && SearchCharacterActive($otherPlayer, "shiyana_diamond_gemini"))) {
    QueueValdaSeismicSurge($otherPlayer, "valda_brightaxe", $num);
  }
  if ($mainPhase && (SearchCharacterActive($otherPlayer, "valda_seismic_impact") || SearchCurrentTurnEffects("valda_seismic_impact-SHIYANA", $otherPlayer) && SearchCharacterActive($otherPlayer, "shiyana_diamond_gemini"))) {
    QueueValdaSeismicSurge($otherPlayer, "valda_seismic_impact", $num);
  }
  if (SearchCharacterActive($player, "earthlore_bounty")) {
    $context = $effectSource != "-" ? $effectSource : $EffectContext;
    if ($context != "-") {
      $cardType = CardType($context);
      if (DelimStringContains($cardType, "A") || $cardType == "AA") PlayAura("seismic_surge", $player, $num, effectSource:"earthlore_bounty");
    }
  }
  $auraPieces = AuraPieces();
  $myAuras = GetAuras($player);
  for ($i = count($myAuras) - $auraPieces; $i >= 0; $i -= $auraPieces) {
    switch ($myAuras[$i]) {
      case "escalate_bloodshed_red":
        if ($mainPhase) AddLayer("TRIGGER", $player, $myAuras[$i], "-", $num, "MYAURAS-" . $myAuras[$i + 6]);
        break;
      default:
        break;
    }
  }
  $theirAuras = GetAuras($otherPlayer);
  for ($i = count($theirAuras) - $auraPieces; $i >= 0; $i -= $auraPieces) {
    switch ($theirAuras[$i]) {
      case "escalate_bloodshed_red":
        if ($mainPhase) AddLayer("TRIGGER", $player, $theirAuras[$i], "-", $num, "THEIRAURAS-" . $theirAuras[$i + 6]);
        break;
      default:
        break;
    }
  }
  $index = count($hand) - 1 ;
  if ($effectSource == "tectonic_instability_blue") {
    //indicates that the draw resolved without getting replaced or prevented
    return 1;
  }
  return $index >= 0 ? $hand[$index] : -1;
}

function CanPayResources($player)
{
  $resources = &GetResources($player);
  if ($resources[0] > 0) return true;
  $hand = &GetHand($player);
  $handCount = count($hand);
  $handPieces = HandPieces();
  for ($i = 0; $i < $handCount; $i += $handPieces) {
    if (PitchValue($hand[$i]) > 0) return true;
  }
  return false;
}

function AutoPayResult($phase)
{
  return $phase == "YESNO" ? "NO" : "0";
}

function AddPayPrompt($phase, $player, $parameter, $subsequent = 0, $makeCheckpoint = 0)
{
  if (CanPayResources($player)) AddDecisionQueue($phase, $player, $parameter, $subsequent, $makeCheckpoint);
  else AddDecisionQueue("PASSPARAMETER", $player, AutoPayResult($phase), $subsequent);
}

function PrependPayPrompt($phase, $player, $parameter, $subsequent = 0, $makeCheckpoint = 0)
{
  if (CanPayResources($player)) PrependDecisionQueue($phase, $player, $parameter, $subsequent, $makeCheckpoint);
  else PrependDecisionQueue("PASSPARAMETER", $player, AutoPayResult($phase), $subsequent);
}

function ChooseToPay($player, $cardID, $amounts)
{
  AddDecisionQueue("SETDQCONTEXT", $player, "Choose how much to pay for " . CardLink($cardID, $cardID));
  AddPayPrompt("BUTTONINPUT", $player, $amounts);
  AddDecisionQueue("PAYRESOURCES", $player, "<-", 1);
  AddDecisionQueue("LESSTHANPASS", $player, "1", 1);
}

function WardPoppedAbility($player, $cardID)
{
  if (SearchCharacterActive($player, "diadem_of_dreamstate", setInactive: true) || $cardID == "diadem_of_dreamstate") {
    AddPayPrompt("YESNO", $player, "if_you_want_to_pay_1_to_create_a_".CardLink("ponder", "ponder"));
    AddDecisionQueue("NOPASS", $player, "-");
    AddDecisionQueue("PAYRESOURCES", $player, "1", 1);
    AddDecisionQueue("PLAYAURA", $player, "ponder-1", 1);
  }
  if ($cardID == "fluttersteps") {
    AddCurrentTurnEffect("fluttersteps", $player);
  }
}

function BanishHand($player)
{
  $hand = &GetHand($player);
  $banishedParts = [];
  $handCount = count($hand);
  for ($i = 0; $i < $handCount; ++$i) {
    $banishedParts[] = $hand[$i];
    BanishCardForPlayer($hand[$i], $player, "HAND", "-", $player);
  }
  $hand = [];
  return implode(",", $banishedParts);
}

function EvoOnPlayHandling($player)
{
  if (SearchCurrentTurnEffects("teklovossen_esteemed_magnate", $player, true) || SearchCurrentTurnEffects("teklovossen", $player, true)) {
    AddLayer("TRIGGER", $player, "teklovossen_esteemed_magnate");
  }
}

function EvoHandling($cardID, $player, $from)
{
  global $dqVars, $CombatChain, $ChainLinks;
  $char = &GetPlayerCharacter($player);
  $slot = "";
  $otherPlayer = 3 - $player;
  if (SubtypeContains($cardID, "Head")) $slot = "Head";
  else if (SubtypeContains($cardID, "Chest")) $slot = "Chest";
  else if (SubtypeContains($cardID, "Arms")) $slot = "Arms";
  else if (SubtypeContains($cardID, "Legs")) $slot = "Legs";
  $replaced = 0;
  $charCount = count($char);
  $charPieces = CharacterPieces();
  for ($i = 0; $i < $charCount; $i += $charPieces) {
    $CharacterCard = new CharacterCard($i, $player);
    if (!$replaced && $CharacterCard->Slot() == $slot) {
      if (SubtypeContains($char[$i], "Base") && $CharacterCard->Status() != 0) {
        $ChainCard = $CombatChain->FindCardOriginUID($CharacterCard->UniqueID());
        $ChainCard->Remove();
        $ChainLinks->RemoveOriginUID($CharacterCard->UniqueID());
        CharacterAddSubcard($player, $i, $CharacterCard->CardID());
        $fromCardID = $CharacterCard->CardID();
        $char[$i + 2] = 0;//Reset counters
        $char[$i + 4] = 0;//Reset defense counters
        $char[$i + 6] = 0;//Not on chain anymore
        $char[$i] = $cardID . "_equip";
        $char[$i + 7] = 0;//Should not be flagged for destruction
        $char[$i + 8] = 0;//Should not be frozen
        $char[$i + 9] = ApplyGemsOffDefault(CharacterDefaultActiveState($char[$i]), $player);
        $char[$i + 11] = GetUniqueId($char[$i], $player);//new object, so old effects shouldn't track it
        $char[$i + 12] = "UP"; // should be faceup
        $char[$i + 13] = 0; // removes mark
        $char[$i + 14] = 0; // untaps
        $dqVars[1] = $i;
        EvoTransformAbility($char[$i], $fromCardID, $player);
        $replaced = 1;
      }
    }
  }
  if ($replaced) {
    $card = GetClass($cardID, $player);
    if ($card != "-") $card->TransformAbility();
  }
  else {
    if (substr($from, 0, 5) != "THEIR") AddGraveyard($cardID, $player, "HAND", $player);
    else AddGraveyard($cardID, $otherPlayer, "GRAVEYARD", $player);
    WriteLog("<b>🚫 *ERR0R* // No base of that type equipped //</b>");
  }
}

function CharacterAddSubcard($player, $index, $card)
{
  $char = &GetPlayerCharacter($player);
  if (isSubcardEmpty($char, $index)) $char[$index + 10] = $card;
  else $char[$index + 10] .= "," . $card;
}

function BuildSubcardChooseData($subcards)
{
  $subcardsCount = count($subcards);
  $chooseMultizoneData = "";
  for ($i = 0; $i < $subcardsCount; $i++) {
    if ($chooseMultizoneData == "") $chooseMultizoneData = "CARDID-" . $subcards[$i];
    else $chooseMultizoneData .= ",CARDID-" . $subcards[$i];
  }
  return $chooseMultizoneData;
}

function CharacterChooseSubcard($player, $index, $fromDQ = false, $count = 1, $isMandatory = true, $actionName = "banish", $isSubsequent=false)
{
  $character = &GetPlayerCharacter($player);
  $chooseMultizoneData = BuildSubcardChooseData(explode(",", $character[$index + 10]));
  if ($chooseMultizoneData != "") {
    if ($count == 1) {
      AddDecisionQueue("SETDQCONTEXT", $player, "Choose a subcard to $actionName from " . CardName($character[$index]), $isSubsequent);
      if ($isMandatory) AddDecisionQueue("CHOOSEMULTIZONE", $player, $chooseMultizoneData, $isSubsequent);
      else AddDecisionQueue("MAYCHOOSEMULTIZONE", $player, $chooseMultizoneData, $isSubsequent);
      AddDecisionQueue("MZOP", $player, "GETCARDINDEX", 1);
      if ($character[0] == "teklovossen_the_mechropotent") AddDecisionQueue("REMOVESOUL", $player, $index, 1);
      else AddDecisionQueue("REMOVESUBCARD", $player, $index, 1);
    } else {
      AddDecisionQueue("SETDQCONTEXT", $player, "Choose " . $count . " subcards to $actionName from " . CardName($character[$index]));
      AddDecisionQueue("MULTICHOOSESUBCARDS", $player, $count . "-" . str_replace("CARDID-", "", $chooseMultizoneData) . "-" . $count);
      if ($character[0] == "teklovossen_the_mechropotent") AddDecisionQueue("REMOVESOUL", $player, $index);
      else AddDecisionQueue("REMOVESUBCARD", $player, $index);
    }
  }
}

function ItemChooseaAndRemoveSubcard($player, $index, $fromDQ = false, $count = 1, $isMandatory = true, $actionName = "banish", $isSubsequent=false) {
  $ItemCard = new ItemCard($index, $player);
  $chooseMultizoneData = BuildSubcardChooseData(explode(",", $ItemCard->SubCards()));
  if ($chooseMultizoneData != "") {
    if ($count == 1) {
      AddDecisionQueue("SETDQCONTEXT", $player, "Choose a subcard to $actionName from " . CardName($ItemCard->CardID()), $isSubsequent);
      if ($isMandatory) AddDecisionQueue("CHOOSEMULTIZONE", $player, $chooseMultizoneData, $isSubsequent);
      else AddDecisionQueue("MAYCHOOSEMULTIZONE", $player, $chooseMultizoneData, $isSubsequent);
      AddDecisionQueue("MZOP", $player, "GETCARDINDEX", 1);
      AddDecisionQueue("REMOVEITEMSUBCARD", $player, $index, 1);
    } else {
      AddDecisionQueue("SETDQCONTEXT", $player, "Choose " . $count . " subcards to $actionName from " . CardName($ItemCard->CardID()));
      AddDecisionQueue("MULTICHOOSESUBCARDS", $player, $count . "-" . str_replace("CARDID-", "", $chooseMultizoneData) . "-" . $count);
      AddDecisionQueue("REMOVEITEMSUBCARD", $player, $index);
    }
  }
}

function EvoHasUnderCard($player, $index)
{
  $char = &GetPlayerCharacter($player);
  return $char[$index + 10] != "" && $char[$index + 10] != "-";
}

function EvoTransformAbility($toCardID, $fromCardID, $player = "")
{
  global $CombatChain;
  $otherPlayer = 3 - $player;
  $card = GetClass($toCardID, $player);
  if ($card != "-") $card->EquipAbilities();
  switch ($toCardID) {
    case "evo_steel_soul_memory_blue":
    case "evo_steel_soul_memory_blue_equip":
      if (SubtypeContains($fromCardID, "Evo", $player) && CardName($fromCardID) != CardName($toCardID)) {
        AddLayer("TRIGGER", $player, "evo_steel_soul_memory_blue");
      }
      break;
    case "evo_steel_soul_processor_blue":
    case "evo_steel_soul_processor_blue_equip":
      if (SubtypeContains($fromCardID, "Evo", $player) && CardName($fromCardID) != CardName($toCardID)) {
        AddLayer("TRIGGER", $player, "evo_steel_soul_processor_blue");
      }
      break;
    case "evo_steel_soul_controller_blue":
    case "evo_steel_soul_controller_blue_equip":
      if (SubtypeContains($fromCardID, "Evo", $player) && CardName($fromCardID) != CardName($toCardID)) {
        AddLayer("TRIGGER", $player, "evo_steel_soul_controller_blue");
      }
      break;
    case "evo_steel_soul_tower_blue":
    case "evo_steel_soul_tower_blue_equip":
      if (SubtypeContains($fromCardID, "Evo", $player) && CardName($fromCardID) != CardName($toCardID)) {
        AddLayer("TRIGGER", $player, "evo_steel_soul_tower_blue");
      }
      break;
    case "evo_zoom_call_yellow":
    case "evo_zoom_call_yellow_equip":
      MZChooseAndBanish($player, "MYHAND", "HAND,-", may: true);
      AddDecisionQueue("DRAW", $player, "-", 1);
      break;
    case "evo_buzz_hive_yellow":
    case "evo_buzz_hive_yellow_equip":
      GainResources(1, $player);
      break;
    case "evo_whizz_bang_yellow":
    case "evo_whizz_bang_yellow_equip":
      if ($CombatChain->HasCurrentLink() || IsLayerStep()) {
        AddCurrentTurnEffect("evo_whizz_bang_yellow", $player);
      }
      break;
    case "evo_zip_line_yellow":
    case "evo_zip_line_yellow_equip":
      if ($CombatChain->HasCurrentLink() || IsLayerStep()) {
        AddDecisionQueue("YESNO", $player, "if you want to give the current attack go again");
        AddDecisionQueue("NOPASS", $player, "-");
        AddDecisionQueue("GIVEACTIONGOAGAIN", $player, "AA", 1);
      }
      break;
    case "evo_recall_blue":
    case "evo_recall_blue_equip":
      MZMoveCard($player, "MYBANISH:type=AA;class=MECHANOLOGIST&MYBANISH:type=A;class=MECHANOLOGIST", "MYTOPDECK", true, true);
      break;
    case "evo_heartdrive_blue":
    case "evo_heartdrive_blue_equip":
      AddCurrentTurnEffect("evo_heartdrive_blue", $player);
      break;
    default:
      break;
  }
  switch ($fromCardID) {
    case "evo_steel_soul_memory_blue_equip":
      if (TypeContains($toCardID, "C", $player)) {
        AddLayer("TRIGGER", $player, "evo_steel_soul_memory_blue");
        AddLayer("TRIGGER", $player, "evo_steel_soul_memory_blue");
      } else if (SubtypeContains($toCardID, "Evo", $player) && CardName($fromCardID) != CardName($toCardID)) {
        AddLayer("TRIGGER", $player, "evo_steel_soul_memory_blue");
      }
      break;
    case "evo_steel_soul_processor_blue_equip":
      if (TypeContains($toCardID, "C", $player)) {
        AddLayer("TRIGGER", $player, "evo_steel_soul_processor_blue");
        AddLayer("TRIGGER", $player, "evo_steel_soul_processor_blue");
      } else if (SubtypeContains($toCardID, "Evo", $player) && CardName($fromCardID) != CardName($toCardID)) {
        AddLayer("TRIGGER", $player, "evo_steel_soul_processor_blue");
      }
      break;
    case "evo_steel_soul_controller_blue_equip":
      if (TypeContains($toCardID, "C", $player)) {
        AddLayer("TRIGGER", $player, "evo_steel_soul_controller_blue");
        AddLayer("TRIGGER", $player, "evo_steel_soul_controller_blue");
      } else if (SubtypeContains($toCardID, "Evo", $player) && CardName($fromCardID) != CardName($toCardID)) {
        AddLayer("TRIGGER", $player, "evo_steel_soul_controller_blue");
      }
      break;
    case "evo_steel_soul_tower_blue_equip":
      if (TypeContains($toCardID, "C", $player)) {
        AddLayer("TRIGGER", $player, "evo_steel_soul_tower_blue");
        AddLayer("TRIGGER", $player, "evo_steel_soul_tower_blue");
      } else if (SubtypeContains($toCardID, "Evo", $player) && CardName($fromCardID) != CardName($toCardID)) {
        AddLayer("TRIGGER", $player, "evo_steel_soul_tower_blue");
      }
      break;
    default:
      break;
  }
}

function EvoUpgradeAmount($player)
{
  $amount = 0;
  $amount += SearchCount(SearchCharacter($player, subtype: "Evo"));
  if (FindCharacterIndex($player, "teklovossen_the_mechropotent") != -1) $amount += 2; //Only +2 as we already find teklovossen_the_mechropotent and teklovossen_the_mechropotentb counted in the search SearchCount(SearchCharacter($player, subtype:"Evo"))
  return $amount;
}

function EquipmentsUsingSteamCounter($charID)
{
  switch ($charID) {
    case "cogwerx_base_head":
    case "cogwerx_base_chest":
    case "cogwerx_base_arms":
    case "cogwerx_base_legs":
      return true;
    default:
      return false;
  }
}

function CheckIfConstructNitroMechanoidConditionsAreMet($currentPlayer)
{
  $hasHead = false;
  $hasChest = false;
  $hasArms = false;
  $hasLegs = false;
  $hasWeapon = false;
  $char = new PlayerCharacter($currentPlayer);
  $characterCount = $char->NumCards();
  for ($i = 0; $i < $characterCount; $i += 1) {
    $characterCard = $char->Card($i, true);
    if ($characterCard->Status() == 0) continue;
    $cardID = $characterCard->CardID();
    if (!ClassContains($cardID, "MECHANOLOGIST", $currentPlayer)) continue;
    if (CardType($cardID) == "W") $hasWeapon = true;
    else {
      if ($characterCard->Slot() == "Head") $hasHead = true;
      if ($characterCard->Slot() == "Chest") $hasChest = true;
      if ($characterCard->Slot() == "Arms") $hasArms = true;
      if ($characterCard->Slot() == "Legs") $hasLegs = true;
    }
  }
  if (!$hasHead || !$hasChest || !$hasArms || !$hasLegs || !$hasWeapon) return "You do not meet the equipment requirement";
  if (SearchCount(SearchMultizone($currentPlayer, "MYITEMS:isSameName=hyper_driver")) < 3) return "You don't meet the ".CardLink("hyper_driver", "hyper_driver_red")." requirement";
  return "";
}

function CheckIfSingularityConditionsAreMet($currentPlayer)
{
  $hasWeapon = false;
  $evoCount = 0;
  $char = &GetPlayerCharacter($currentPlayer);
  $charCount = count($char);
  $charPieces = CharacterPieces();
  for ($i = 0; $i < $charCount; $i += $charPieces) {
    if ($char[$i + 1] == 0) continue;
    if (CardType($char[$i]) == "W") $hasWeapon = true;
    if (SubtypeContains($char[$i], "Evo")) $evoCount++;
  }
  if (!$hasWeapon) return "You do not meet the weapon requirement";
  if ($evoCount < 4) return "You do not meet the Evo requirement";
  return "";
}

function CanOnlyTargetHeroes($cardID)
{
  return match ($cardID) {
    "apocalypse_automaton_red" => true,
    default => false,
  };
}

// Are there any legal attack targets other than $player's hero?
function HasNonHeroAttackTarget($player)
{
  $auras = &GetAuras($player);
  $auraPieces = AuraPieces();
  $countAuras = count($auras);
  for ($i = 0; $i < $countAuras; $i += $auraPieces) {
    if (HasSpectra($auras[$i])) return true;
  }
  $allies = &GetAllies($player);
  return count($allies) > 0;
}

// A Moment's Peace stops the weapon attacking its controller, but not their allies
function MomentsPeaceStopsWeapon($index, $player, $cardID = "-")
{
  global $CurrentTurnEffects;
  if (!is_numeric($index) || $index < 0) return false;
  $Weapon = new CharacterCard($index, $player);
  if ($cardID != "-" && $Weapon->CardID() != $cardID) return false;
  if (!SubtypeContains($Weapon->CardID(), "Sword", $player)) return false;
  return $CurrentTurnEffects->FindSpecificEffect("a_moments_peace_blue", $Weapon->UniqueID())->Index() != -1;
}

function NonHitEffects($cardID)
{
  global $mainPlayer, $defPlayer, $currentTurnEffects;
  // NOTE: count($currentTurnEffects) is NOT cached here because this loop's can call RemoveCurrentTurnEffect()
  $currentTurnEffectsPieces = CurrentTurnEffectPieces();
  for ($i = 0; $i < count($currentTurnEffects); $i += $currentTurnEffectsPieces) {
    if ($currentTurnEffects[$i] == $cardID && $currentTurnEffects[$i + 1] == $mainPlayer) {
      switch ($currentTurnEffects[$i]) {
        case "send_packing_yellow":
          RemoveCurrentTurnEffect($i);
          $banish = new Banish($defPlayer);
          $banishedCard = $banish->FirstCardWithModifier($cardID);
          if ($banishedCard == null) break;
          $banishIndex = $banishedCard->Index();
          if ($banishIndex > -1) AddPlayerHand($banish->Remove($banishIndex), $defPlayer, "BANISH");
          break;
        default:
          break;
      }
    }
  }
}

function MentorTrigger($player, $index, $specificCard = "")
{
  $cardID = RemoveArsenal($player, $index);
  BanishCardForPlayer($cardID, $player, "ARS", "-");
  if ($specificCard != "") AddDecisionQueue("MULTIZONEINDICES", $player, "MYDECK:cardID=$specificCard");
  else AddDecisionQueue("MULTIZONEINDICES", $player, "MYDECK:specOnly=true");
  AddDecisionQueue("MAYCHOOSEMULTIZONE", $player, "<-", 1);
  AddDecisionQueue("MZADDZONE", $player, "MYARS,DECK,UP", 1);
  AddDecisionQueue("MZREMOVE", $player, "-", 1);
  AddDecisionQueue("SHUFFLEDECK", $player, "-");
}

function ResolvePermanent($cardID, $from, $additionalCosts) {
  global $currentPlayer, $turn, $CS_ResolvingLayerUniqueID, $CurrentTurnEffects;
  if (!GoesOnCombatChain($turn[0], $cardID, $from, $currentPlayer) && $from != "PLAY" && $from != "EQUIP" && $from != "COMBATCHAINATTACKS" && $cardID != "quickdodge_flexors") {
    $cardSubtype = CardSubType($cardID);
    $uniqueID = GetClassState($currentPlayer, $CS_ResolvingLayerUniqueID);
    if (DelimStringContains($cardSubtype, "Aura")) {
      $holoCounters = 0;
      $Veil = $CurrentTurnEffects->FindSpecificEffect("starfield_veil", $uniqueID);
      if ($Veil->Index() != -1) {
        ++$holoCounters;
        $Veil->Remove();
      }
      PlayAura($cardID, $currentPlayer, from: $from, additionalCosts: $additionalCosts, holoCounters:$holoCounters, uniqueID:$uniqueID);
    }
    else if (DelimStringContains($cardSubtype, "Ally")) PlayAlly($cardID, $currentPlayer, from: $from);
    else if (DelimStringContains($cardSubtype, "Item")) PutItemIntoPlayForPlayer($cardID, $currentPlayer, from: $from);
    else if ($cardSubtype == "Landmark") PlayLandmark($cardID, $currentPlayer, $from);
    else if (DelimStringContains($cardSubtype, "Figment")) PutPermanentIntoPlay($currentPlayer, $cardID, from: $from);
    else if (DelimStringContains($cardSubtype, "Evo")) EvoHandling($cardID, $currentPlayer, $from);
  }
}

//handles moving a card to where it's supposed to go *after* it resolves
function ResolveCard($cardID, $from, $definedCardType, $additionalCosts, $uniqueID) {
  global $currentPlayer, $turn;
  if (!GoesOnCombatChain($turn[0], $cardID, $from, $currentPlayer) && $from != "PLAY" && $from != "EQUIP" && $from != "COMBATCHAINATTACKS" && $from != "PASTCHAINLINK" && $cardID != "quickdodge_flexors") {
    $cardSubtype = CardSubType($cardID);
    if (DelimStringContains($cardSubtype, "Aura")); //permanents handled elsewhere
    else if (DelimStringContains($cardSubtype, "Ally"));
    else if (DelimStringContains($cardSubtype, "Item"));
    else if ($cardSubtype == "Landmark");
    else if (DelimStringContains($cardSubtype, "Figment"));
    else if (DelimStringContains($cardSubtype, "Evo")); 
    else if ($definedCardType != "C" && $definedCardType != "E" && $definedCardType != "W" && $definedCardType != "Macro") {
      $goesWhere = GoesWhereAfterResolving($cardID, $from, $currentPlayer, additionalCosts: $additionalCosts, uniqueID:$uniqueID);
      // make sure the card goes to the graveyard after it resolves
      Await($currentPlayer, "ResolveGoesWhere", cardID:$cardID, goesWhere:$goesWhere, from:$from, additionalCosts:$additionalCosts, final:true, subsequent:false);
    }
  }
  Await($currentPlayer, "AfterResolveEffects", subsequent:0, final:true);
}

function ResolveGoesWhere($goesWhere, $cardID, $player, $from, $effectController = "", $modifier = "NA", $additionalCosts = "-", $uniqueID="-")
{
  if($effectController == "") $effectController = $player;
  $otherPlayer = 3 - $player;
  switch ($goesWhere) {
    case "BOTDECK":
      AddBottomDeck($cardID, $player, $from);
      break;
    case "HAND":
      AddPlayerHand($cardID, $player, $from);
      break;
    case "GY":
      $destPlayer = $player;
      if ($from == "CC") break; //Things that would go to the GY stay on till the chain is closing and the close step.
      if ($from == "CHAINCLOSING") $from = "CC";
      if (DelimStringContains(CardSubType($cardID), "Affliction") && $from != "CC") $destPlayer = $otherPlayer;
      return AddGraveyard($cardID, $destPlayer, $from, $effectController, $player, $additionalCosts, uniqueID:$uniqueID);
    case "SOUL":
      AddSoul($cardID, $player, $from);
      break;
    case "BANISH":
      BanishCardForPlayer($cardID, $player, $from, $modifier, uniqueID:$uniqueID);
      break;
    case "THEIRHAND":
      AddPlayerHand($cardID, $otherPlayer, $from);
      break;
    case "THEIRBANISH":
      BanishCardForPlayer($cardID, $otherPlayer, $from, $modifier, uniqueID:$uniqueID);
      break;
    case "THEIRDISCARD":
      return AddGraveyard($cardID, $otherPlayer, $from, $effectController, $player, uniqueID:$uniqueID);
    case "THEIRBOTDECK":
      AddBottomDeck($cardID, $otherPlayer, $from);
      break;
    default:
      break;
  }
  return "-";
}

function isPreviousLinkDraconic()
{
  global $chainLinkSummary;
  $count = count($chainLinkSummary);
  if ($count == 0) return false;
  $talents = explode(",", $chainLinkSummary[$count - ChainLinkSummaryPieces() + 2]);
  return in_array("DRACONIC", $talents);
}

function NumSeismicSurge($player)
{
  $auras = &GetAuras($player);
  $count = 0;
  $auraCount = count($auras);
  $auraPieces = AuraPieces();
  for ($i = 0; $i < $auraCount; $i += $auraPieces) {
    if (CardNameContains($auras[$i], "Seismic Surge", $player)) ++$count;
  }
  return $count;
}

function Pitch($cardID, $player)
{
  $pitch = &GetPitch($player);
  WriteLog("Player " . $player . " pitched " . CardLink($cardID, $cardID));
  $pitch[] = $cardID;
  $pitch[] = GetUniqueId($cardID, $player);
  SendPitchCardEvent($cardID, $player, "DECK");
  PitchAbility($cardID, "DECK", count($pitch) - PitchPieces());
  GainPitchResources($player, $cardID);
}

function IsPlayed($cardID, $from="", $player=-1, $index=0) {
  global $layers;

  $cardType = CardType($cardID, $from, $player);
  if (IsStaticType($cardType, $from, $cardID)) return false;
  if (isset($layers[$index])) {
    if ($layers[$index] != $cardID) return false;
    else return true;
  }
  else {
    // below is an alternate implementation. The two should be equivalent, but for now above is simpler.
    // use this as a fallback in case something goes wrong with the above
    $abilityTypes = GetAbilityTypes($cardID, $index, $from);
    if ($abilityTypes == "") return true;
    $resolvedAbilityType = GetResolvedAbilityType($cardID, $from, $player);
    if ($resolvedAbilityType != $cardType) return false;
    return true;
  }
}

function TurnArsenalFaceUp($player) {
  $arsenal = &GetArsenal($player);
  $arsenalCount = count($arsenal);
  $arsenalPieces = ArsenalPieces();
  for ($i = 0; $i < $arsenalCount; $i += $arsenalPieces) {
    if ($arsenal[$i + 1] == "DOWN") {
      $arsenal[$i + 1] = "UP";
      ArsenalTurnFaceUpAbility($arsenal[$i], $player);
    }
  }
}

function SetTargets($player, $cardID, $search, $N=1, $may=false, $playCard=true, $context="") {
  for ($i = 0; $i < $N; ++$i) {
    $nLeft = $N - $i;
    if ($context == "") {
      if ($N == 1) {
        $message = "Choose a target for " . CardLink($cardID);
        if ($may) $message .= " or pass";
      }
      elseif ($nLeft == 1) {
        if ($may) $message = "Choose up to one more target";
        else $message = "Choose one more target";
      }
      else {
        if ($may) $message = "Choose up to $nLeft more targets";
        else $message = "Choose $nLeft more targets";
      }
    }
    else
      $message = $context;
    Await($player, "MultiTargetIndices", "indices", search:$search, subsequent:$i != 0);
    Await($player, "ChooseMultiZone", "index", may:$may, context:$message);
    if ($playCard) Await($player, "SetLayerTarget", "currentTargets", layerID:$cardID, final:$nLeft == 1);
    else AddDecisionQueue("SHOWSELECTEDTARGET", $player, "<-", 1);
  }
}

function SetTargetsChoices($player, $cardID, $choices, $context="", $prepend=false) {
  if ($prepend) {
    PrependDecisionQueue("SHOWSELECTEDTARGET", $player, "<-", 1);
    PrependDecisionQueue("SETLAYERTARGET", $player, $cardID, 1);
    PrependDecisionQueue("CHOOSEMULTIZONE", $player, "<-", 1);
    if ($context != "") PrependDecisionQueue("SETDQCONTEXT", $player, $context);
    PrependDecisionQueue("PASSPARAMETER", $player, $choices);
  }
  else {
    AddDecisionQueue("PASSPARAMETER", $player, $choices);
    if ($context != "") AddDecisionQueue("SETDQCONTEXT", $player, $context);
    AddDecisionQueue("CHOOSEMULTIZONE", $player, "<-", 1);
    AddDecisionQueue("SETLAYERTARGET", $player, $cardID, 1);
    AddDecisionQueue("SHOWSELECTEDTARGET", $player, "<-", 1);
  }
}

//Parameters:
//target =
//0: My Hero + Their Hero
//1: Their Hero only
//2: Any Target
//3: Their Hero + Their Allies
//4: My Hero only (For afflictions)
function SetTargetsArcane($player, $cardID, $targetType=0) {
  SetArcaneTarget($player, $cardID, $targetType);
  AddDecisionQueue("SHOWSELECTEDTARGET", $player, "-", 1);
  AddDecisionQueue("SETLAYERTARGET", $player, $cardID, 1);
}

// returns true if the given $from zone is a zone where a player "controls" a card
function Controls($from) {
  return match($from) {
    "CC", "AURAS", "ITEMS", "CHAR", "EQUIP", "PLAY", "LAYERS", "COMBATCHAIN" => true,
    default => false
  };
}
