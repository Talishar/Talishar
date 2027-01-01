<?php

include_once __DIR__ . "/BotDefense.php";

const BOT_FALLBACK_WASTED_EQUIPMENT = [
  "boots_of_omnis_ward", "heart_of_bladehold", "flamescale_furnace", "braveforge_bracers", "shock_charmers",
  "gauntlets_of_tyrannical_rex", "ironsong_versus",
];
const BOT_FALLBACK_RESOURCE_EQUIPMENT = ["fyendals_spring_tunic" => 1, "blood_scent" => 1, "garland_of_spring" => 1, "predatory_plating" => 1];
const BOT_FALLBACK_DEFENSIVE_EQUIPMENT = ["well_grounded"];
const BOT_FLIGHT_PATH_MIN_GAIN = 1.0;

function BotValueBreakdown($components = [])
{
  $positive = [
    "damageThreatened", "damagePrevented", "onHitValue", "futureHandValue",
    "arsenalValue", "boardValue", "opponentConversionDenied", "strategicAdjustment",
  ];
  $negative = [
    "equipmentCost", "cardOpportunityCost", "resourceWaste", "overblockCost",
    "lifeThresholdRisk", "fatigueCost",
  ];
  $value = [];
  $total = 0.0;
  foreach ($positive as $key) {
    $value[$key] = floatval($components[$key] ?? 0);
    $total += $value[$key];
  }
  foreach ($negative as $key) {
    $value[$key] = floatval($components[$key] ?? 0);
    $total -= $value[$key];
  }
  $value["total"] = $total;
  return $value;
}

function BotLifeThresholdRisk($lifeAfterDamage, $thresholds = null)
{
  if ($lifeAfterDamage <= 0) return INF;
  $thresholds ??= [
    ["atOrBelow" => 1, "cost" => 4.0],
    ["atOrBelow" => 2, "cost" => 2.5],
    ["atOrBelow" => 4, "cost" => 1.0],
  ];
  usort($thresholds, fn($left, $right) => $left["atOrBelow"] <=> $right["atOrBelow"]);
  foreach ($thresholds as $threshold) {
    if ($lifeAfterDamage <= $threshold["atOrBelow"]) return floatval($threshold["cost"]);
  }
  return 0.0;
}

function BotEvaluateOpponentResponse(
  $rawDamage,
  $opponentLife,
  $opponentHandCount,
  $opponentEquipmentDefense,
  $turnNumber
) {
  $attackThreat = max(0.0, floatval($rawDamage));
  if ($attackThreat == 0.0) {
    return [
      "rawDamage" => 0.0,
      "attackThreat" => 0.0,
      "expectedPrevention" => 0.0,
      "expectedDamage" => 0.0,
      "hitRate" => 1.0,
    ];
  }

  $lethalPressure = $rawDamage >= $opponentLife;
  $lowLife = $opponentLife <= 10;
  $reserveCards = ($lethalPressure || $lowLife) ? 0 : 1;
  $efficientCapacity = max(0, $opponentHandCount - $reserveCards) * 3;
  $maximumCapacity = $opponentHandCount * 3 + $opponentEquipmentDefense;
  $efficientPrevention = min($attackThreat, $efficientCapacity);
  $maximumPrevention = min($attackThreat, $maximumCapacity);
  $efficientWeight = $lethalPressure ? 0.3 : ($turnNumber <= 1 ? 0.2 : 0.55);
  $maximumWeight = $lethalPressure ? 0.6 : ($turnNumber <= 1 ? 0.7 : 0.25);
  $expectedPrevention = $efficientPrevention * $efficientWeight
    + $maximumPrevention * $maximumWeight;
  $expectedDamage = max(0.0, $attackThreat - $expectedPrevention);

  return [
    "rawDamage" => floatval($rawDamage),
    "attackThreat" => $attackThreat,
    "expectedPrevention" => $expectedPrevention,
    "expectedDamage" => $expectedDamage,
    "hitRate" => $expectedDamage / $attackThreat,
  ];
}

function BotResponseWeightedDamage($response)
{
  return floatval($response["rawDamage"] ?? 0) * 0.75
    + floatval($response["expectedDamage"] ?? 0) * 0.25;
}

function BotCardRolesFromStats($cardType, $pitch, $defense, $attack, $hasPrevention = false)
{
  $pitch = max(0, intval($pitch));
  $defense = max(0, intval($defense));
  $attack = max(0, intval($attack));
  $isAttack = $cardType == "AA";
  $isAttackReaction = $cardType == "AR";
  $isDefenseReaction = $cardType == "DR";

  $tags = [];
  if ($isAttack) $tags[] = "attack";
  if ($isAttackReaction) $tags[] = "attack-reaction";
  if ($isDefenseReaction) $tags[] = "defense-reaction";
  if ($hasPrevention || $isDefenseReaction) $tags[] = "prevention";
  if ($pitch == 1 && ($isAttack || $isAttackReaction)) $tags[] = "red-offense";
  if ($pitch == 3 && $defense >= 3) $tags[] = "blue-block-3";

  $colorPlayValue = max(0, 3 - $pitch) * 2;
  $reactionValue = $isDefenseReaction
    ? $defense + 7
    : ($isAttackReaction ? $attack + 6 : 0);
  $preventionValue = in_array("prevention", $tags, true) ? 8 : 0;
  $playValue = max($isAttack ? $attack + $colorPlayValue : 0, $reactionValue, $preventionValue, $pitch);
  $retainValue = $playValue + (($isDefenseReaction || $hasPrevention) ? 4 : 0);

  return [
    "playValue" => floatval($playValue),
    "pitchCost" => floatval($retainValue + ($pitch == 3 ? -2 : ($pitch == 1 ? 3 : 0))),
    "blockCost" => floatval($retainValue + ($defense >= 3 ? -1 : 2)),
    "retainValue" => floatval($retainValue),
    "arsenalValue" => floatval($retainValue + (($isDefenseReaction || $isAttackReaction) ? 4 : 0)),
    "tags" => $tags,
  ];
}

function BotEffectiveCost($cardID, $from, $index, $baseCost)
{
  global $currentTurnEffects, $layers;
  $effectsSnapshot = $currentTurnEffects;
  $layersSnapshot = $layers;
  $cost = BotNumericCost($baseCost)
    + CurrentEffectCostModifiers($cardID, $from, $index)
    + AuraCostModifier($cardID, $from)
    + CharacterCostModifier($cardID, $from, BotNumericCost($baseCost));
  $currentTurnEffects = $effectsSnapshot;
  $layers = $layersSnapshot;
  return max(0, $cost);
}

function BotNumericCost($cost)
{
  if (is_numeric($cost)) return max(0, intval($cost));
  if (!is_string($cost) || $cost === "") return 0;
  $choices = array_values(array_filter(explode(",", $cost), "is_numeric"));
  return count($choices) > 0 ? max(0, intval($choices[0])) : 0;
}

function BotCardRoles($cardID, $playerID = 2)
{
  $type = CardType($cardID);
  $pitch = PitchValue($cardID);
  $defense = BlockValue($cardID, $playerID, "HAND", false);
  $attack = PowerValue($cardID, $playerID, "HAND", -1, false, false);
  return BotCardRolesFromStats($type, $pitch, $defense, $attack);
}

function BotEquipmentDefense($playerID)
{
  $character = &GetPlayerCharacter($playerID);
  $pieces = CharacterPieces();
  $defense = 0;
  for ($index = 0, $count = count($character); $index < $count; $index += $pieces) {
    if (($character[$index + 1] ?? 0) != 2 || ($character[$index + 6] ?? 0) == 1) continue;
    $defense += max(0, intval(BlockValue($character[$index], $playerID, "EQUIP", false)));
  }
  return $defense;
}

function BotShouldPreserveOpeningHandForPlayer($playerID)
{
  global $currentTurn, $mainPlayer, $firstPlayer;
  if ($currentTurn != 0 || $mainPlayer != $playerID || $mainPlayer != $firstPlayer) return false;
  $opponentHand = &GetHand(3 - $playerID);
  return count($opponentHand) > 2 && !BotOpponentRunsManyInstants($playerID);
}

function BotOpponentRunsManyInstants($playerID)
{
  $cards = BotOwnedCards(3 - $playerID);
  if (count($cards) == 0) return false;
  $instants = count(array_filter($cards, fn($cardID) => CardType($cardID) == "I"));
  return $instants / count($cards) >= 0.15;
}

function BotHasAttackInHand($playerID, $exceptCardID = null)
{
  $skipped = false;
  $hand = &GetHand($playerID);
  foreach ($hand as $cardID) {
    if (!$skipped && $exceptCardID !== null && $cardID === $exceptCardID) {
      $skipped = true;
      continue;
    }
    if (CardType($cardID) == "AA") return true;
  }
  return false;
}

function BotHeroAdjustment($cardID, $heroID, $context, $playerID)
{
  global $CS_NumAttacks;
  $adjustment = 0.0;
  $attacksThisTurn = isset($CS_NumAttacks) ? intval(GetClassState($playerID, $CS_NumAttacks)) : 0;

  if (($heroID == "ira_crimson_haze" || $heroID == "ira_scarlet_revenger" || $heroID == "ira") && $context == "Action") {
    if (CardType($cardID) == "AA" && $attacksThisTurn == 1) $adjustment += 3;
    if (str_starts_with($cardID, "flying_kick_") && $attacksThisTurn >= 2) $adjustment += 5;
    if ((str_starts_with($cardID, "soulbead_strike_") || str_starts_with($cardID, "torrent_of_tempo_"))
      && BotHasAttackInHand($playerID, $cardID)) $adjustment += 16;
    if (str_starts_with($cardID, "bittering_thorns_") && BotHasAttackInHand($playerID, $cardID)) {
      $adjustment += 7;
    }
    if (str_starts_with($cardID, "snatch_")) $adjustment += 4;
    if ($cardID == "edge_of_autumn" && $attacksThisTurn == 0) $adjustment += 8;
    if (function_exists("ComboActive") && ComboActive($cardID)) {
      if (str_starts_with($cardID, "seek_vengeance_")) $adjustment += 24;
      if ($cardID == "vengeance_never_rests_blue") $adjustment += 22;
      if ($cardID == "enact_vengeance_red") {
        $opponentArsenal = &GetArsenal(3 - $playerID);
        $adjustment += 10 + (count($opponentArsenal) > 0 ? 8 : 0);
      }
    }
  }

  if (BotIsFai($playerID) && $context == "Action") {
    global $chainLinks;
    return $cardID === $heroID && (BotFaiHeroAdjustment($cardID, $playerID) < 0 || count($chainLinks ?? []) > 0) ? -100.0 : 0.0;
  }

  return $adjustment;
}

function BotEndOfTurnAbilityThreshold()
{
  return 5.0;
}

function BotIsFaiPump($cardID)
{
  return str_starts_with($cardID, "rise_from_the_ashes_");
}

function BotFaiPumpValue($cardID)
{
  return match ($cardID) {
    "rise_from_the_ashes_red" => 4,
    "rise_from_the_ashes_yellow" => 3,
    default => 2,
  };
}

function BotFaiReactionPriority($playerID)
{
  if (BotFaiHeroAdjustment(BotHeroID($playerID), $playerID) < 0 || !BotHeroHasSolverSource(BotHeroID($playerID), $playerID)) return 0.0;
  $context = BotCurrentTurnContext($playerID);
  if (DoesAttackHaveGoAgain()) $context = ["ap" => $context["ap"] + 1, "key" => $context["key"] . ":ga"] + $context;
  $plan = BotSolveHand(BotOffensiveHandCards($playerID), $playerID, $context);
  $value = $plan["first"]["CHAR:" . BotHeroID($playerID)] ?? null;
  if ($value === null || $value < $plan["value"] - 0.01) return 0.0;
  $gain = $value - ($plan["first"]["stop"] ?? 0.0);
  return $gain > 0.05 ? 20 + $gain * 10 : 0.0;
}

function BotFaiHeroAdjustment($cardID, $playerID)
{
  if (SearchDiscardForCard($playerID, "phoenix_flame_red") === "") return -100.0;
  if (SearchCurrentTurnEffects("amnesia_red", $playerID)) return -100.0;
  $hand = &GetHand($playerID);
  $intellect = max(1, intval(CharacterIntellect($cardID)));
  if (count($hand) >= $intellect) return -100.0;
  $cost = BotNumericCost(AbilityCost($cardID));
  if ($cost <= 0) return 8.0;
  $resources = &GetResources($playerID);
  if (max(0, intval($resources[0] ?? 0)) >= $cost) return 2.0;
  return -100.0;
}

function BotHandPitch($playerID, $index, $cardID)
{
  if ($cardID === "") return 0;
  $restrictedBy = "";
  return IsPitchRestricted($cardID, $restrictedBy, "HAND", $index, player: $playerID) ? 0 : max(0, intval(PitchValue($cardID)));
}

function BotAvailablePitch($playerID)
{
  $resources = &GetResources($playerID);
  $total = max(0, intval($resources[0] ?? 0));
  $hand = &GetHand($playerID);
  foreach ($hand as $index => $cardID) $total += BotHandPitch($playerID, $index, $cardID);
  return $total;
}

function BotBestCrouchingTigerPriority($heroID, $playerID)
{
  global $turn;
  $best = null;
  $consider = function ($cardID, $from, $index, $type, $zone) use ($heroID, $playerID, $turn, &$best) {
    if ($cardID === "" || !CardNameContains($cardID, "Crouching Tiger", $playerID)) return;
    if (!IsPlayable($cardID, $turn[0], $from, $index)) return;
    $priority = BotPriority($cardID, $heroID, $type, $playerID, $zone);
    if ($priority > 0 && ($best === null || $priority > $best)) $best = $priority;
  };
  $hand = &GetHand($playerID);
  foreach ($hand as $index => $cardID) $consider($cardID, "HAND", $index, 1, "Hand");
  $arsenal = &GetArsenal($playerID);
  $arsenalPieces = ArsenalPieces();
  for ($index = 0, $count = count($arsenal); $index < $count; $index += $arsenalPieces) {
    if (($arsenal[$index + 4] ?? 0) == 1) continue;
    $consider($arsenal[$index], "ARS", $index, 2, "Arsenal");
  }
  $banish = &GetBanish($playerID);
  $banishPieces = BanishPieces();
  for ($index = 0, $count = count($banish); $index < $count; $index += $banishPieces) {
    $consider($banish[$index], "BANISH", $index, 5, "Banish");
  }
  return $best;
}

function BotTearingShukoPriority($heroID, $playerID)
{
  if (SearchCurrentTurnEffects("tearing_shuko", $playerID)) return 0.0;
  $tigerPriority = BotBestCrouchingTigerPriority($heroID, $playerID);
  return $tigerPriority === null ? 0.0 : $tigerPriority + 0.5;
}

function BotBravoAbilityPriority($cardID, $heroID, $playerID)
{
  global $actionPoints;
  if (intval($actionPoints) < 1) return 0.0;
  $arsenal = &GetArsenal($playerID);
  $arsenalPieces = ArsenalPieces();
  for ($index = 0, $count = count($arsenal); $index < $count; $index += $arsenalPieces) {
    if (($arsenal[$index + 1] ?? "") != "DOWN") continue;
    $arsenalCardID = $arsenal[$index];
    if (($arsenal[$index + 4] ?? 0) == 1 || CardType($arsenalCardID) != "AA" || !HasCrush($arsenalCardID)) return 0.0;
    $abilityCost = BotEffectiveCost($cardID, "CHAR", 0, AbilityCost($cardID));
    $attackCost = BotEffectiveCost($arsenalCardID, "ARS", -1, CardCost($arsenalCardID, "ARS"));
    if ($abilityCost + $attackCost > BotAvailablePitch($playerID)) return 0.0;
    if (BotSpareAfterFunding($playerID, $attackCost) < $abilityCost) return 0.0;
    $attackPriority = BotPriority($arsenalCardID, $heroID, 2, $playerID, "Arsenal");
    return $attackPriority > 0 ? $attackPriority + 0.5 : 0.0;
  }
  return 0.0;
}

function BotSpareAfterFunding($playerID, $cost)
{
  $resources = &GetResources($playerID);
  $floating = max(0, intval($resources[0] ?? 0));
  $pitches = [];
  $hand = &GetHand($playerID);
  foreach ($hand as $index => $cardID) {
    if (($pitch = BotHandPitch($playerID, $index, $cardID)) > 0) $pitches[] = $pitch;
  }
  rsort($pitches);
  foreach ($pitches as $pitch) {
    if ($floating >= $cost) break;
    $floating += $pitch;
  }
  return $floating - $cost;
}

function BotCharacterEnablerPriority($cardID, $heroID, $playerID)
{
  return match ($cardID) {
    "tearing_shuko" => BotTearingShukoPriority($heroID, $playerID),
    "bravo_flattering_showman" => BotBravoAbilityPriority($cardID, $heroID, $playerID),
    default => null,
  };
}

function BotActionPriority($cardID, $heroID, $playerID, $zone = "Hand")
{
  global $currentTurn;
  $heroPriority = BotHeroCardPriority($cardID, $playerID);
  if ($heroPriority !== null) return $heroPriority;
  if (BotIsOpeningTurnFor($playerID)) {
    $solverPriority = BotSolverActionPriority($cardID, $playerID, $zone);
    if ($solverPriority !== null) return max(0.0, $solverPriority);
    if ($zone != "Hand" && $zone != "Arsenal") return 0.0;
    if (in_array(CardType($cardID), ["AA", "W", "E"], true)) return 0.0;
  }
  if ($zone == "Character") {
    $enablerPriority = BotCharacterEnablerPriority($cardID, $heroID, $playerID);
    if ($enablerPriority !== null) return $enablerPriority;
  }
  $solverPriority = BotSolverActionPriority($cardID, $playerID, $zone);
  if ($solverPriority !== null) {
    $isIra = $heroID == "ira_crimson_haze" || $heroID == "ira_scarlet_revenger" || $heroID == "ira";
    return max(0.0, $solverPriority + ($isIra ? 0.0 : BotHeroAdjustment($cardID, $heroID, "Action", $playerID)));
  }
  $type = CardType($cardID);
  $roles = BotCardRoles($cardID, $playerID);
  $isActivatedPermanent = in_array($zone, ["Character", "Item", "Ally"], true);
  $cost = BotNumericCost($isActivatedPermanent ? AbilityCost($cardID) : CardCost($cardID, "HAND"));
  $score = 0.0;

  if ($type == "AA" || $type == "W") {
    $attack = max(0, intval(PowerValue($cardID, $playerID, "HAND", -1, false, false)));
    $opponent = 3 - $playerID;
    $opponentHealth = max(1, intval(GetHealth($opponent)));
    $opponentHand = &GetHand($opponent);
    $response = BotEvaluateOpponentResponse(
      $attack,
      $opponentHealth,
      count($opponentHand),
      BotEquipmentDefense($opponent),
      intval($currentTurn) + 1
    );
    $score = BotResponseWeightedDamage($response) * 10;
    $hasGoAgain = $isActivatedPermanent
      ? AbilityHasGoAgain($cardID, $zone == "Character" ? "EQUIP" : "PLAY")
      : HasGoAgain($cardID, "HAND");
    if ($hasGoAgain) {
      $followUp = BotProjectedDamage(BotWithoutCard(BotOffensiveCards($playerID), $cardID), $playerID);
      $score += $followUp * 8;
    }
    if ($cost == 0) $score += 3;
    if ($type == "W" && $isActivatedPermanent) $score += BotWeaponActivationBonus();
    if ($attack >= $opponentHealth) $score += 100000;
  } else if ($type == "A") {
    $score = $roles["playValue"] + 2 - $cost;
  } else if ($type == "I") {
    $score = 1;
  } else if ($type == "AR" || $type == "DR") {
    return 0.0;
  } else if ($type == "E") {
    $score = BotEquipmentActivationScore($cardID, $playerID);
  } else if ($type == "C" && $zone == "Character") {
    // Active hero abilities are still filtered by Talishar's IsPlayable gate.
    $score = 4;
  } else if ($isActivatedPermanent) {
    $score = 3;
  }

  return max(0.0, $score + BotHeroAdjustment($cardID, $heroID, "Action", $playerID));
}

function BotSolverActionPriority($cardID, $playerID, $zone)
{
  $moveKey = match ($zone) {
    "Hand" => "HAND:" . $cardID,
    "Arsenal" => "ARS:" . $cardID,
    "Character" => CardType($cardID) == "W" ? "W:" . $cardID : (BotHeroHasSolverSource($cardID, $playerID) ? "CHAR:" . $cardID : null),
    "Aura" => $cardID == "gate_to_iarathael" ? "GATE" : ($cardID == "fealty" && BotIsFang($playerID) ? "AURA:fealty" : null),
    "Ally" => $cardID == "blasmophet_the_soul_harvester" ? "W:" . $cardID : null,
    default => null,
  };
  if ($moveKey === null) return null;
  if ($moveKey == "GATE") {
    $plan = BotSolveHand(BotOffensiveHandCards($playerID), $playerID, BotCurrentTurnContext($playerID));
    $best = null;
    foreach ($plan["first"] as $key => $value) {
      if (str_starts_with($key, "GATE:") && ($best === null || $value > $plan["first"][$best])) $best = $key;
    }
    if ($best === null) return 0.0;
    BotGateIntent(substr($best, 5));
    return max(0.0, ($plan["first"][$best] - ($plan["first"]["stop"] ?? 0.0)) * 10);
  }
  $plan = BotSolveHand(BotOffensiveHandCards($playerID), $playerID, BotCurrentTurnContext($playerID));
  $value = $plan["first"][$moveKey] ?? null;
  if (($zone == "Hand" || $zone == "Arsenal") && $value === null && !isset($plan["first"]["BANISH:" . $cardID])) {
    $uses = BotCardUses($cardID, $playerID);
    $modelled = $uses["kind"] == "attack" || (($uses["pump"] > 0 || $uses["pumpGoAgain"]) && ($uses["kind"] == "action" || $uses["pumpNext"])) || ($uses["kind"] == "action" && $uses["bonus"] > 0)
      || (BotIsFang($playerID) && $uses["kind"] == "instant" && ($cardID == "pledge_fealty_red" || $cardID == "lessons_learned_blue"))
      || $cardID == "rake_over_the_coals_red" || $cardID == "art_of_the_phoenix_war_red";
    if (!$modelled) return null;
  }
  $tie = 0.0;
  if ($zone == "Hand" && isset($plan["first"]["BANISH:" . $cardID])) {
    $banish = $plan["first"]["BANISH:" . $cardID];
    $intent = $value === null || $banish > $value;
    BotBanishIntent($cardID, $intent);
    if ($intent) $tie = 1.0;
    $value = max($value ?? -INF, $banish);
  }
  if ($value === null) return 0.0;
  $score = ($value - ($plan["first"]["stop"] ?? 0.0)) * 10 + $tie;
  if ($value >= $plan["value"] - 1e-9 && $plan["damage"] >= intval(GetHealth(3 - $playerID))) $score += 100000;
  return $score;
}

function BotEquipmentWearCost($cardID, $defense)
{
  $defense = max(0, intval($defense));
  if (HasGuardwell($cardID)) return 0.5;
  if (HasBattleworn($cardID)) return 1.0;
  if (HasTemper($cardID)) return $defense <= 1 ? 2.0 : 1.5;
  if (HasBladeBreak($cardID)) return max(2.0, floatval($defense));
  return $defense > 0 ? 2.0 : 0.0;
}

function BotCardOpportunity($cardID, $playerID)
{
  if (BotIsFaiPump($cardID)) return floatval(BotFaiPumpValue($cardID));
  if ($cardID == "phoenix_flame_red") return 1.0;
  $type = CardType($cardID);
  if ($type == "DR") return 5.0;
  if ($type == "AR") return str_starts_with($cardID, "razor_reflex_") ? 7.0 : 5.0;
  if ($type == "AA" || $type == "W") {
    return max(0.0, floatval(PowerValue($cardID, $playerID, "HAND", -1, false, false)));
  }
  return max(1.0, floatval(PitchValue($cardID)));
}

function BotOffensiveCards($playerID)
{
  $cards = [];
  $hand = &GetHand($playerID);
  foreach ($hand as $cardID) {
    if ($cardID !== "") $cards[] = $cardID;
  }
  $arsenal = &GetArsenal($playerID);
  $arsenalPieces = ArsenalPieces();
  for ($index = 0, $count = count($arsenal); $index < $count; $index += $arsenalPieces) {
    if (($arsenal[$index] ?? "") !== "") $cards[] = $arsenal[$index];
  }
  return $cards;
}

function BotWithoutCard($cardIDs, $cardID)
{
  $found = array_search($cardID, $cardIDs, true);
  if ($found === false) return $cardIDs;
  array_splice($cardIDs, $found, 1);
  return $cardIDs;
}

function BotBestAttackSequence($attacks, $pitchPool)
{
  $count = count($attacks);
  if ($count == 0) return 0.0;
  $totalPitch = $pitchPool;
  foreach ($attacks as $attack) $totalPitch += $attack["pitch"];

  $best = 0.0;
  $walk = function ($used, $spentPitch, $spentCost, $damage)
    use (&$walk, $attacks, $count, $totalPitch, &$best) {
    if ($damage > $best) $best = $damage;
    for ($index = 0; $index < $count; ++$index) {
      if ($used & (1 << $index)) continue;
      $attack = $attacks[$index];
      $pitch = $spentPitch + $attack["pitch"];
      $cost = $spentCost + $attack["cost"];
      if ($totalPitch - $pitch - $cost < 0) continue;
      $damageAfter = $damage + $attack["power"];
      if ($attack["goAgain"]) $walk($used | (1 << $index), $pitch, $cost, $damageAfter);
      else if ($damageAfter > $best) $best = $damageAfter;
    }
  };
  $walk(0, 0, 0, 0.0);
  return $best;
}

function BotProjectedDamage($cardIDs, $playerID)
{
  static $cache = [];
  $key = $playerID . "|" . implode(",", $cardIDs);
  if (isset($cache[$key])) return $cache[$key];

  $attacks = [];
  $pitchPool = 0;
  $reactionDamage = 0.0;
  foreach ($cardIDs as $cardID) {
    $type = CardType($cardID);
    $power = max(0, intval(PowerValue($cardID, $playerID, "HAND", -1, false, false)));
    if ($type == "AA") {
      $attacks[] = [
        "power" => $power,
        "cost" => BotNumericCost(CardCost($cardID, "HAND")),
        "pitch" => max(0, intval(PitchValue($cardID))),
        "goAgain" => HasGoAgain($cardID, "HAND") ? true : false,
      ];
    } else if ($type == "AR") {
      $reactionDamage += str_starts_with($cardID, "razor_reflex_") ? 3.0 : $power;
    } else {
      $pitchPool += max(0, intval(PitchValue($cardID)));
    }
  }
  return $cache[$key] = $reactionDamage + BotBestAttackSequence($attacks, $pitchPool);
}

function BotStopHitValue()
{
  return function_exists("ActiveOnHits") && ActiveOnHits() ? 3.0 : 0.0;
}

function BotEquipmentBlockRequired()
{
  global $CCS_RequiredEquipmentBlock;
  if (!isset($CCS_RequiredEquipmentBlock)) return false;
  return GetCombatChainState($CCS_RequiredEquipmentBlock) > NumEquipBlock("EQUIP");
}

function BotEquipmentBlockAllowed($playerID, $block, $incoming)
{
  $life = intval(GetHealth($playerID));
  if ($incoming >= $life) return true;
  if (BotLifeThresholdRisk($life - $incoming) > 0) return true;
  return $incoming - $block <= 0 && BotStopHitValue() > 0;
}

function BotEquipmentDefenseCounters($cardID, $playerID)
{
  if (BlockCantBeModified($cardID)) return 0;
  $index = FindCharacterIndex($playerID, $cardID);
  if ($index == -1) return 0;
  $character = &GetPlayerCharacter($playerID);
  return min(0, intval($character[$index + 4] ?? 0));
}

function BotDefenderPowerBacklash($cardID, $playerID, $isEquipment)
{
  global $mainPlayer, $CS_NumCharged;
  if ($isEquipment || $mainPlayer == $playerID) return 0;
  if (CardType($cardID) != "AA") return 0;
  if (!isset($CS_NumCharged) || intval(GetClassState($mainPlayer, $CS_NumCharged)) <= 0) return 0;
  if (NumAttacksBlocking() > 0) return 0;
  $character = &GetPlayerCharacter($mainPlayer);
  $pieces = CharacterPieces();
  for ($index = 0, $count = count($character); $index < $count; $index += $pieces) {
    if (!IsCharacterAbilityActive($mainPlayer, $index)) continue;
    $characterID = ShiyanaCharacter($character[$index], $mainPlayer);
    if ($characterID == "ser_boltyn_breaker_of_dawn" || $characterID == "boltyn") return 1;
  }
  return 0;
}

function BotScoreDefenseCandidate(
  $incoming,
  $life,
  $block,
  $opportunityCost,
  $isEquipment = false,
  $onHitValue = 0.0,
  $offenseLoss = 0.0,
  $equipmentCost = 2.0
) {
  $incoming = max(0, intval($incoming));
  $life = max(0, intval($life));
  $block = max(0, intval($block));
  if ($incoming == 0 || $block == 0) return -1000000.0;

  $prevented = min($incoming, $block);
  $overblock = max(0, $block - $incoming);
  $unprevented = max(0, $incoming - $block);
  $opportunityCost = max(0.0, floatval($opportunityCost));
  $offenseLoss = max(0.0, floatval($offenseLoss));
  $equipmentCost = $isEquipment ? max(0.0, floatval($equipmentCost)) : 0.0;

  if ($incoming >= $life) {
    $preservation = $opportunityCost + $offenseLoss;
    if ($unprevented >= $life) return $block * 100 - $equipmentCost - $preservation;
    return 100000 + $prevented * 10 + $onHitValue * 10
      - $preservation * 10 - $overblock * 2 - $equipmentCost;
  }

  $riskDelta = BotLifeThresholdRisk($life - $incoming) - BotLifeThresholdRisk($life - $unprevented);
  return $prevented
    + ($unprevented == 0 ? $onHitValue : 0.0)
    + $riskDelta
    - $overblock * 1.5
    - $offenseLoss
    - $opportunityCost * 0.1
    - $equipmentCost;
}

function BotDefensePriority($cardID, $playerID, $zone)
{
  if (CardType($cardID) == "DR") return 0.0;
  $isEquipment = ($zone == "Character");
  $block = max(0, intval(BlockValue($cardID, $playerID, $isEquipment ? "EQUIP" : "HAND", false)));
  if ($block == 0) return 0.0;
  $incoming = max(0, intval(CachedTotalPower()) - intval(CachedTotalBlock()));
  if ($incoming == 0) return 0.0;
  $block = max(0, $block - BotDefenderPowerBacklash($cardID, $playerID, $isEquipment));

  if ($isEquipment) $block = max(0, $block + BotEquipmentDefenseCounters($cardID, $playerID));
  if ($isEquipment && BotEquipmentBlockRequired()) return 100000.0 + $block;
  if ($block == 0) return 0.0;
  if ($isEquipment && !BotEquipmentBlockAllowed($playerID, $block, $incoming)) return -1000000.0;

  $offenseLoss = 0.0;
  $opportunity = 0.0;
  if (!$isEquipment) {
    $offenseLoss = BotBlockOffenseLoss($cardID, $playerID);
    $opportunity = BotCardOpportunity($cardID, $playerID);
  }

  return BotScoreDefenseCandidate(
    $incoming,
    intval(GetHealth($playerID)),
    $block,
    $opportunity,
    $isEquipment,
    BotStopHitValue(),
    $offenseLoss,
    $isEquipment ? BotEquipmentWearCost($cardID, $block) : 0.0
  );
}

function BotBlockOffenseLoss($cardID, $playerID)
{
  $offense = BotOffensiveCards($playerID);
  return max(0.0, BotProjectedDamage($offense, $playerID)
    - BotProjectedDamage(BotWithoutCard($offense, $cardID), $playerID));
}

function BotDefenseReactionPriority($cardID, $playerID)
{
  global $mainPlayer;
  if (intval($mainPlayer) == intval($playerID)) return 0.0;
  $incoming = max(0, intval(CachedTotalPower()) - intval(CachedTotalBlock()));
  $defense = max(0, intval(BlockValue($cardID, $playerID, "HAND", false)));
  if ($incoming == 0 || $defense == 0) return 0.0;
  $life = intval(GetHealth($playerID));
  return BotScoreDefenseCandidate(
    $incoming,
    $life,
    $defense,
    BotCardOpportunity($cardID, $playerID),
    false,
    BotStopHitValue(),
    BotBlockOffenseLoss($cardID, $playerID)
  );
}

function BotReactionPriority($cardID, $playerID, $zone = "Hand")
{
  if ($cardID == "fealty" && BotIsFang($playerID)) {
    $value = BotFangReactionValue($cardID, $playerID) ?? 0.0;
    return $value > 0.05 ? 20 + $value * 10 : 0.0;
  }
  if ($cardID == "arcane_polarity_red" && BotIsFai($playerID)) return BotFaiPolarityPriority($playerID);
  $type = CardType($cardID);
  $roles = BotCardRoles($cardID, $playerID);
  if ($type == "DR") return BotDefenseReactionPriority($cardID, $playerID);
  if (($type == "AR" || $type == "I") && $zone != "Character") return BotAttackReactionValue($cardID, $playerID);
  if ($type == "AR") {
    if (str_starts_with($cardID, "razor_reflex_")) return 32;
    if ($cardID == "legacy_of_ikaru_blue") {
      return function_exists("ComboActive") && ComboActive($cardID) ? 18 : 10;
    }
    return 20 + $roles["playValue"];
  }

  if ($zone == "Character") {
    global $combatChain, $mainPlayer;
    if ($mainPlayer != $playerID || count($combatChain) == 0) return 0.0;
    if ($cardID == "snapdragon_scalers") {
      return !DoesAttackHaveGoAgain() && BotHasAttackInHand($playerID) ? 28 : 0;
    }
    if ($cardID == "okana_scar_wraps") {
      $attackID = $combatChain[0] ?? "";
      $isVengeanceAttack = str_contains($attackID, "vengeance");
      return $isVengeanceAttack && CachedTotalPower() >= CachedTotalBlock() ? 22 : 0;
    }
    $character = &GetPlayerCharacter($playerID);
    if ($cardID === ($character[0] ?? "") && BotIsFai($playerID)) return BotFaiReactionPriority($playerID);
    if ($cardID === ($character[0] ?? "") && ($cardID == "ser_boltyn_breaker_of_dawn" || $cardID == "boltyn")) {
      return BotBoltynReactionPriority($playerID);
    }
    if (function_exists("GetResolvedAbilityType") && GetResolvedAbilityType($cardID, "EQUIP", $playerID) == "AR") {
      return 8;
    }
  }
  return 0.0;
}

function BotArsenalPriority($cardID, $playerID)
{
  $value = BotArsenalCardValue($cardID, $playerID);
  if ($value <= 0 && (BotIsLeviaFamily($playerID) || (BotIsFang($playerID) && $cardID == "lessons_learned_blue"))) $value = 0.1;
  return $value > 0 ? 100.0 + $value * 10 : 0.0;
}

function BotGatedSolverPriority($cardID, $playerID)
{
  $banishPlay = in_array($cardID, array_column(BotPlayableBanishCards($playerID), "id"), true);
  if (!$banishPlay && (!BotIsLeviaFamily($playerID) || !SearchCurrentTurnEffects("gate_to_iarathael", $playerID))) return null;
  $plan = BotSolveHand(BotOffensiveHandCards($playerID), $playerID, BotCurrentTurnContext($playerID));
  $value = $plan["first"]["GATED:" . $cardID] ?? null;
  if ($value === null) return $banishPlay ? 0.0 : null;
  $score = ($value - ($plan["first"]["stop"] ?? 0.0)) * 10;
  if ($value >= $plan["value"] - 1e-9 && $plan["damage"] >= intval(GetHealth(3 - $playerID))) $score += 100000;
  return max(0.0, $score);
}

function BotPitchPriority($cardID, $playerID)
{
  if (BotIsFaiPump($cardID)) return 1.0;
  return 100.0 + intval(PitchValue($cardID)) * 10 - BotCardOpportunity($cardID, $playerID) * 2;
}


function BotPriority($cardID, $heroID, $type, $playerID = null, $zone = "Hand")
{
  global $currentPlayer;
  $playerID ??= intval($currentPlayer ?: 2);
  return match (intval($type)) {
    0 => BotDefensePriority($cardID, $playerID, $zone),
    1, 2 => BotActionPriority($cardID, $heroID, $playerID, $zone),
    3, 4 => BotReactionPriority($cardID, $playerID, $zone),
    5 => $zone == "Banish" && $cardID === BotGateIntent() ? 100000.0 : ($zone == "Banish" && ($gated = BotGatedSolverPriority($cardID, $playerID)) !== null ? $gated : BotPitchPriority($cardID, $playerID)),
    6 => BotArsenalPriority($cardID, $playerID),
    7 => max(0.0, BotActionPriority($cardID, $heroID, $playerID, $zone)),
    default => 0.0,
  };
}

function BotCardFromDecisionOption($phase, $option, $playerID)
{
  if ($phase == "CHOOSEDECK" || $phase == "MAYCHOOSEDECK") {
    $deck = &GetDeck($playerID);
    $index = intval($option) * DeckPieces();
    return $deck[$index] ?? null;
  }
  if (str_contains($option, "-")) {
    $cardID = GetMZCard($playerID, $option);
    return $cardID == "-" ? null : $cardID;
  }
  if (is_numeric($option) && str_contains($phase, "HAND")) return GetHand($playerID)[intval($option)] ?? null;
  return null;
}

function BotWeaponActivationBonus()
{
  return 14.0;
}

function BotCurrentAttackPower($playerID)
{
  global $combatChain;
  $power = intval(CachedTotalPower());
  if ($power > 0) return $power;
  $attackID = $combatChain[0] ?? "";
  return $attackID === "" ? 0 : max(0, intval(PowerValue($attackID, $playerID, "CC")));
}

const BOT_OPT_BOTTOM_MARGIN = 1.0;

function BotOptOrder($playerID, $cards)
{
  $average = BotAverageDrawValue($playerID);
  $profile = BotDefenderProfile($playerID, true);
  $top = [];
  $bottom = [];
  foreach ($cards as $cardID) {
    if ($cardID === "" || str_contains($cardID, ";")) continue;
    $value = BotStandaloneValue(BotCardUses($cardID, $playerID), $profile);
    if ($value < $average - BOT_OPT_BOTTOM_MARGIN) $bottom[] = $cardID;
    else $top[] = [$cardID, $value];
  }
  usort($top, fn($left, $right) => $right[1] <=> $left[1]);
  return implode(",", array_column($top, 0)) . ";" . implode(",", $bottom);
}

function BotBlasmophetBanishChoice($options, $playerID)
{
  $soul = IsHeroAttackTarget() && count(GetSoul(3 - intval($playerID))) > 0;
  $suppress = BotLeviaSuppressionNeeded($playerID);
  $hand = &GetHand($playerID);
  $best = null;
  foreach ($options as $option) {
    if (!str_starts_with(strval($option), "MYHAND-")) continue;
    $cardID = $hand[intval(substr(strval($option), 7))] ?? "";
    if ($cardID === "") continue;
    $six = intval(PowerValue($cardID, $playerID, "HAND", -1, false, false)) >= 6;
    if (!$soul && !($suppress && $six)) continue;
    $score = -BotCardRoles($cardID, $playerID)["retainValue"] - (HasBloodDebt($cardID, $playerID) ? 2.0 : 0.0) + ($suppress && $six ? 100 : 0);
    if ($best === null || $score > $best[0]) $best = [$score, strval($option)];
  }
  return $best[1] ?? "PASS";
}

function BotDiscardChoice($options, $playerID)
{
  $hand = &GetHand($playerID);
  $best = null;
  foreach ($options as $option) {
    if (!is_numeric($option) || !isset($hand[intval($option)])) return null;
    $excluded = ["HAND:" . intval($option) => true];
    $value = BotResponseValue($playerID, $excluded);
    if ($best === null || $value > $best[0] + 1e-9) $best = [$value, strval($option)];
  }
  return $best === null ? null : $best[1];
}

function BotBlizzardPays($playerID)
{
  $resources = &GetResources($playerID);
  $floating = intval($resources[0] ?? 0);
  $context = BotCurrentTurnContext($playerID);
  $keep = BotSolveHand(BotOffensiveHandCards($playerID), $playerID, ["ap" => 0, "key" => $context["key"] . ":bzk"] + $context)["value"];
  $pitch = BotCheapestPitch($playerID, 2 - $floating, [], $context);
  if ($pitch === null) return false;
  $hand = &GetHand($playerID);
  $excluded = [];
  $total = $floating;
  foreach ($pitch as $index) {
    $excluded["HAND:" . $index] = true;
    $total += intval(PitchValue($hand[$index] ?? ""));
  }
  $left = max(0, $total - 2);
  $pay = BotSolveHand(BotRemainingOffense($playerID, $excluded), $playerID, ["ap" => 1, "resources" => $left, "key" => $context["key"] . ":bzp" . $left] + $context)["value"];
  return $pay > $keep + 0.5;
}

function BotAttackTargetScore($option, $playerID)
{
  $opponent = 3 - $playerID;
  $power = BotCurrentAttackPower($playerID);
  if (str_starts_with($option, "THEIRCHAR")) {
    return $power >= max(1, intval(GetHealth($opponent))) ? 100000.0 : 10.0;
  }
  if (str_starts_with($option, "THEIRALLY")) {
    $allies = &GetAllies($opponent);
    $index = intval(substr($option, strrpos($option, "-") + 1));
    return $power >= max(1, intval($allies[$index + 2] ?? 0)) ? 30.0 : 9.0;
  }
  if (str_starts_with($option, "THEIRAURAS")) return 12.0;
  return 1.0;
}

function BotWarOrPeace($playerID)
{
  $cards = BotOffensiveCards($playerID);
  $attackValue = BotProjectedDamage($cards, $playerID);
  $nonAttackValue = 0.0;
  foreach ($cards as $cardID) {
    if (CardType($cardID) == "A") $nonAttackValue += BotCardRoles($cardID, $playerID)["playValue"];
  }
  return $attackValue >= $nonAttackValue ? "War" : "Peace";
}

function BotFangDaggerTarget($options, $playerID, $mark)
{
  global $CombatChain;
  $character = &GetPlayerCharacter($playerID);
  $current = $CombatChain->HasCurrentLink() ? $CombatChain->AttackCard()->ID() : "";
  $fresh = null;
  $used = null;
  $attacking = null;
  foreach ($options as $option) {
    $parts = explode("-", strval($option));
    if (($parts[0] ?? "") != "MYCHAR" || !isset($parts[1])) continue;
    $index = intval($parts[1]);
    $ready = intval($character[$index + 1] ?? 0) == 2 && intval($character[$index + 5] ?? 0) > 0;
    if ($character[$index] === $current && !$ready && $attacking === null) $attacking = $option;
    else if ($ready && $fresh === null) $fresh = $option;
    else if (!$ready && $used === null) $used = $option;
  }
  if (!$mark) return $used ?? $attacking ?? $fresh;
  $markNow = BotFealtyCount($playerID) == 2 || $fresh === null;
  return $markNow ? ($attacking ?? $fresh) : $fresh;
}

function BotModeOptionScore($option, $playerID)
{
  if ($option == "Buff_Power" && BotBuffMakesLinkLethal($playerID, 2)) return 10.0;
  if (BotIsFang($playerID)) {
    $online = BotFealtyCount($playerID) >= 3;
    if ($option == "Mark") return $online ? (BotFangPayoffShare($playerID) > 0 ? 2.5 : 1.0) : 4.0;
    if ($option == "Additional_Attack") return $online || BotAvailablePitch($playerID) >= 1 ? 3.0 : 0.5;
  }
  $hasAttack = BotHasAttackInHand($playerID);
  return match ($option) {
    "Go_Again" => $hasAttack && count(BotOffensiveHandCards($playerID)) >= 2 ? 3.0 : 0.5,
    "Buff_Power" => 2.0,
    "Draw_a_Card" => 1.0,
    "Create_an_Embodiment_of_Lightning" => 3.0,
    "Buff_your_next_attack" => $hasAttack ? 2.0 : 0.5,
    "Search_for_Skyzyk" => $hasAttack ? 1.0 : 2.5,
    "Additional_Attack" => BotAvailablePitch($playerID) >= 1 ? 3.0 : 0.5,
    "Mark" => BotFealtyCount($playerID) < 3 ? 2.5 : 1.0,
    "Attack" => 2.0,
    "Ability" => (BotBanishIntent(BotPendingAbilityTypeCard()) ?? BotLeviaSuppressionNeeded($playerID)) ? 3.0 : 1.0,
    "Both" => 4.0,
    default => null,
  };
}

function BotBuffMakesLinkLethal($playerID, $buff)
{
  global $CombatChain, $mainPlayer;
  if (intval($mainPlayer) != intval($playerID) || !$CombatChain->HasCurrentLink()) return false;
  $life = intval(GetHealth(3 - intval($playerID)));
  $damage = max(0, intval(CachedTotalPower()) - intval(CachedTotalBlock()));
  return $damage < $life && $damage + $buff >= $life;
}

function BotStarvoRevealChoice($options, $playerID)
{
  $hand = &GetHand($playerID);
  $count = count($options);
  $best = null;
  for ($mask = 1; $mask < (1 << $count); ++$mask) {
    $chosen = [];
    $elements = [];
    for ($i = 0; $i < $count; ++$i) {
      if (!($mask & (1 << $i))) continue;
      $chosen[] = $options[$i];
      $cardID = $hand[intval($options[$i])] ?? "";
      foreach (["EARTH", "ICE", "LIGHTNING"] as $element) {
        if (TalentContains($cardID, $element, $playerID)) $elements[$element] = true;
      }
    }
    if (count($chosen) > 3 || count($elements) < 3) continue;
    if ($best === null || count($chosen) < count($best)) $best = $chosen;
  }
  return $best ?? [];
}

function BotChooseMultiOptions($phase, $param, $playerID, $context = "")
{
  global $decisionQueue;
  $params = explode("-", strval($param));
  $max = intval($params[0]);
  $options = ($params[1] ?? "") === "" ? [] : explode(",", $params[1]);
  $min = count($params) > 2 ? intval($params[2]) : -1;
  $pieces = DecisionQueuePieces();
  for ($i = 0, $count = min(count($decisionQueue), $pieces * 3); $i < $count; $i += $pieces) {
    if ($decisionQueue[$i] == "BRAVOSTARSHOW") return BotStarvoRevealChoice($options, $playerID);
  }
  $zone = match (true) {
    str_ends_with($phase, "HAND") => GetHand($playerID),
    str_ends_with($phase, "DISCARD") => GetDiscard($playerID),
    str_ends_with($phase, "BANISH") => GetBanish($playerID),
    str_ends_with($phase, "DECK") => GetDeck($playerID),
    default => null,
  };
  $context = strtolower(str_replace("_", " ", strval($context) . " " . GetDQHelpText()));
  $spending = preg_match('/discard|bottom|banish|remove|destroy|reveal|pay/', $context) == 1;
  $want = $spending ? max(0, $min) : ($min > 0 ? $min : (str_starts_with($phase, "MAY") ? 0 : $max));
  $want = min($want, $max, count($options));
  if ($want <= 0) return [];
  $scored = [];
  foreach ($options as $position => $option) {
    $cardID = $zone === null ? null : ($zone[intval($option)] ?? null);
    $value = $cardID === null ? (BotModeOptionScore($option, $playerID) ?? 0.0) : BotCardRoles($cardID, $playerID)["retainValue"];
    $scored[] = [$spending ? -$value : $value, $position, $option];
  }
  usort($scored, fn($left, $right) => $right[0] <=> $left[0] ?: $left[1] <=> $right[1]);
  return array_map(fn($entry) => $entry[2], array_slice($scored, 0, $want));
}

function BotHandTopBottomChoice($playerID)
{
  $hand = &GetHand($playerID);
  $profile = BotDefenderProfile($playerID, true);
  $best = null;
  foreach ($hand as $cardID) {
    if ($cardID === "") continue;
    $value = BotStandaloneValue(BotCardUses($cardID, $playerID), $profile);
    if ($best === null || $value < $best[1]) $best = [$cardID, $value];
  }
  return $best === null ? null : [$best[0], $best[1] >= BotAverageDrawValue($playerID)];
}

function BotChooseDecisionOption($phase, $options, $playerID, $context = "")
{
  $options = array_values(array_filter($options, fn($option) => $option !== ""));
  if (count($options) == 0) return "PASS";

  if ($phase == "CHOOSEARCANE") return BotChooseArcaneBarrier($playerID, $options);
  if (str_starts_with(strval($context), "electromagnetic_somersault_")) return BotSomersaultChoice($options, $playerID);
  if ($phase == "MAYCHOOSEHAND" && strval($context) == "v_of_the_vanguard_yellow" && BotIsBoltyn($playerID)) return BotVanguardChargeChoice($options, $playerID);
  if ($phase == "MAYCHOOSEMULTIZONE" && strval($context) == "blasmophet_the_soul_harvester") return BotBlasmophetBanishChoice($options, $playerID);
  global $decisionQueue;
  if ($phase == "MAYCHOOSEMULTIZONE" && ($decisionQueue[0] ?? "") == "DECOMPOSEBANISH") return BotDecomposeChoice($options, $playerID);
  if ($phase == "BUTTONINPUT" && ($decisionQueue[0] ?? "") == "SETABILITYTYPE" && ($decisionQueue[2] ?? "") == "shelter_from_the_storm_red" && BotShelterIntent()) {
    BotShelterIntent(false);
    foreach ($options as $option) if (GamestateUnsanitize($option) == "Ability") return $option;
  }
  if ($phase == "CHOOSEHANDCANCEL" || $phase == "CHOOSEHAND") {
    $need = BotQueuedPitchNeed();
    $index = $need === null ? null : BotChoosePitchIndex($playerID, $need);
    if ($index !== null && in_array(strval($index), array_map("strval", $options), true)) return strval($index);
  }
  if ($phase == "CHOOSEHAND" && intval($GLOBALS["mainPlayer"] ?? 0) != intval($playerID) && str_contains(strtolower(strval(GetDQHelpText())), "discard")) {
    $discard = BotDiscardChoice($options, $playerID);
    if ($discard !== null) return $discard;
  }

  if ($phase == "BUTTONINPUT" && strval($context) == "beacon_of_victory_yellow" && is_numeric($options[0])) {
    $needed = intval(GetHealth(3 - intval($playerID))) - max(0, intval(CachedTotalPower()) - intval(CachedTotalBlock()));
    return $needed >= 1 && in_array(strval($needed), $options, true) ? strval($needed) : $options[0];
  }
  if ($phase == "BUTTONINPUT" && in_array("0", $options, true) && in_array("2", $options, true)
    && str_contains(strtolower(strval(GetDQHelpText())), "lose_and_can't_gain_go_again")) {
    return BotBlizzardPays($playerID) ? "2" : "0";
  }
  $modeDefault = AbilityModePassDefault();
  if ($modeDefault !== "" && GamestateUnsanitize($modeDefault) != "Ability") return $modeDefault;

  $context = strtolower(str_replace("_", " ", strval($context)));
  $normalized = array_map(fn($option) => strtolower(trim(strval($option))), $options);
  $warIndex = array_search("war", $normalized, true);
  $peaceIndex = array_search("peace", $normalized, true);
  if ($warIndex !== false && $peaceIndex !== false) {
    return $options[BotWarOrPeace($playerID) == "War" ? $warIndex : $peaceIndex];
  }

  $helpText = strtolower(str_replace("_", " ", strval(GetDQHelpText())));
  if (BotIsFang($playerID) && (str_contains($helpText, "on-hit mark") || str_contains($helpText, "additional attack"))) {
    $choice = BotFangDaggerTarget($options, $playerID, str_contains($helpText, "on-hit mark"));
    if ($choice !== null) return $choice;
  }
  $visage = str_contains($context, "imposing visage");
  if ($phase == "DYNPITCH" && ($visage || ($options[0] ?? "") === "3" && end($options) === "15")) {
    $total = 3 + BotNumericCost(CardCost(BOT_VISAGE_TARGET, "DECK"));
    $resources = &GetResources($playerID);
    $budget = BotAvailablePitch($playerID);
    return BotVisageTargetInDeck($playerID) && $budget >= $total && in_array(strval($total), $options, true) ? strval($total) : $options[0];
  }
  if ($visage && str_ends_with($phase, "CHOOSEDECK")) {
    foreach ($options as $option) if (BotCardFromDecisionOption($phase, $option, $playerID) === BOT_VISAGE_TARGET) return $option;
  }
  $charging = str_contains($helpText, "to charge");
  $alwaysCharge = $charging && BotIsBoltyn($playerID);
  if ($charging && !$alwaysCharge && str_starts_with($phase, "MAY") && BotSkipExtraCharge($playerID)) return "PASS";
  if (str_contains($helpText, "target for the attack")) {
    $bestTarget = 0;
    $bestTargetScore = -INF;
    foreach ($options as $index => $option) {
      $score = BotAttackTargetScore(trim(strval($option)), $playerID);
      if ($score > $bestTargetScore) {
        $bestTargetScore = $score;
        $bestTarget = $index;
      }
    }
    return $options[$bestTarget];
  }

  if (str_contains($helpText, "choose a target for") && in_array("THEIRCHAR-0", $options, true) && HasMeld(strval($GLOBALS["dqVars"][0] ?? ""))) return "THEIRCHAR-0";

  $yesIndex = array_search("yes", $normalized, true);
  $noIndex = array_search("no", $normalized, true);
  if ($yesIndex !== false && $noIndex !== false) {
    $resources = &GetResources($playerID);
    if (trim($context) === "" || trim($context) === "-") $context = $helpText;
    if (str_contains($context, "magmatic carapace")) return $options[intval($resources[0] ?? 0) >= 1 && BotVigorPayKeepsLine($playerID) ? $yesIndex : $noIndex];
    if (str_contains($context, "sharpen an additional time") && BotIsHala($playerID)) return $options[BotHalaRerebraceChoice($playerID) ? $yesIndex : $noIndex];
    if (str_contains($context, "refraction bolters")) return $options[BotRefractionBoltersPays($playerID) ? $yesIndex : $noIndex];
    if (str_contains($context, "sink the revealed card")) {
      $revealed = strval($GLOBALS["dqVars"][0] ?? "");
      if ($revealed !== "" && $revealed !== "-") {
        $value = BotStandaloneValue(BotCardUses($revealed, $playerID), BotDefenderProfile($playerID, true));
        return $options[$value < BotAverageDrawValue($playerID) - BOT_OPT_BOTTOM_MARGIN ? $yesIndex : $noIndex];
      }
    }
    $floatPays = (str_contains($context, "vigor") || str_contains($context, "losing 1 power")) && intval($resources[0] ?? 0) >= 1;
    if (str_contains($context, "vigor") && $floatPays && !BotVigorPayKeepsLine($playerID)) $floatPays = false;
    if (str_contains($context, "vigor") && BotHalaGrainsPay($playerID)) $floatPays = true;
    if (preg_match('/pay (\d+) to avoid discarding/', $context, $avoid) && intval($resources[0] ?? 0) >= intval($avoid[1]) && count(GetHand($playerID)) > 0) $floatPays = true;
    $decline = str_contains($context, "pay") && !$floatPays;
    return $options[$decline ? $noIndex : $yesIndex];
  }

  $bestIndex = 0;
  $bestScore = -INF;
  foreach ($options as $index => $option) {
    $normalizedOption = strtolower(trim(strval($option)));
    $cardID = BotCardFromDecisionOption($phase, $option, $playerID);
    if ($cardID !== null) {
      $roles = BotCardRoles($cardID, $playerID);
      $spendingChoice = preg_match("/discard|bottom|banish|charge|sink|remove/", $context . " " . $helpText) == 1;
      $score = $spendingChoice ? -$roles["retainValue"] : $roles["playValue"];
      if ($charging && intval(PitchValue($cardID)) == 2) $score += BotIsBoltyn($playerID) ? 5.0 : 0.01;
      if ($charging && (BotCardUses($cardID, $playerID)["needFlags"] & BOT_FLAG_CHARGED)) $score -= 20.0;
      if ($alwaysCharge) $score += 50.0;
      if ($alwaysCharge && ($cardID == "banneret_of_swordsmanship_yellow" || $cardID == "spirit_of_eirina_yellow")) $score += 10.0;
      if ($alwaysCharge && $cardID == "v_of_the_vanguard_yellow") $score -= BOT_VANGUARD_FUEL_PENALTY;
      if (str_contains($helpText, "banish") && BotLeviaSuppressionNeeded($playerID) && intval(PowerValue($cardID, $playerID, "GY")) >= 6) $score += 100;
      if (str_starts_with(strval($option), "MYBANISH") && $cardID === BotGateIntent()) $score += 1000;
      if (str_starts_with(strval($option), "MYARS") && BotArsenalThreatened($playerID)) $score += 1000;
    } else if ($normalizedOption == "pass" || $normalizedOption == "no") {
      $score = -2;
    } else if (preg_match('/^pay[ _-]?(\d+)$/i', strval($option), $matches)) {
      $score = intval($matches[1]) * 20;
    } else {
      $score = BotModeOptionScore(trim(strval($option)), $playerID) ?? 1;
    }
    if ($score > $bestScore) {
      $bestScore = $score;
      $bestIndex = $index;
    }
  }
  if ($charging && str_starts_with($phase, "MAY") && BotIsBoltyn($playerID)) {
    $bestCard = BotCardFromDecisionOption($phase, $options[$bestIndex], $playerID);
    if ($bestCard !== null && (BotCardUses($bestCard, $playerID)["needFlags"] & BOT_FLAG_CHARGED)) return "PASS";
  }
  return $options[$bestIndex];
}

function BotSkipExtraCharge($playerID)
{
  global $CS_NumCharged;
  return intval(GetClassState($playerID, $CS_NumCharged)) > 0 && count(GetHand($playerID)) < 3;
}

function BotActionStateSignature($player)
{
  global $actionPoints, $turn, $combatChain, $layers, $decisionQueue, $currentPlayer;
  return md5(json_encode([GetHand($player), GetArsenal($player), GetResources($player), intval($actionPoints), $turn, $combatChain ?? [],
    GetPlayerCharacter($player), count($decisionQueue ?? []), intval($currentPlayer), GetPitch($player), count(GetBanish($player))]));
}

function BotActionRefused($node, $signature, $mark = false)
{
  static $refused = [];
  $key = $signature . "|" . $node[1] . ":" . $node[2] . ":" . $node[0];
  if ($mark) $refused[$key] = true;
  return isset($refused[$key]);
}

function BotActionAttempt($signature, $node = null)
{
  static $last = null;
  if ($node !== null) {
    $last = [$signature, $node];
    return;
  }
  if ($last !== null && $last[0] === $signature) BotActionRefused($last[1], $signature, true);
  $last = null;
}

function BotEquipmentActivationScore($cardID, $playerID)
{
  if (in_array($cardID, ["flat_trackers", "knucklehead", "savage_sash"], true)) return 0.0;
  $resources = &GetResources($playerID);
  if (in_array($cardID, BOT_FALLBACK_WASTED_EQUIPMENT, true)) return 0.0;
  if ($cardID == "gauntlets_of_the_boreal_domain" && !str_contains(implode(",", [...GetHand($playerID), ...GetArsenal($playerID)]), "mangle_")) return 0.0;
  $tax = BotFrostbiteTax($playerID);
  if (BotNumericCost(AbilityCost($cardID)) + $tax > intval($resources[0] ?? 0)) return 0.0;
  global $mainPlayer;
  if (isset(BOT_FALLBACK_RESOURCE_EQUIPMENT[$cardID])) return BotGainChangesPlan($playerID, BOT_FALLBACK_RESOURCE_EQUIPMENT[$cardID] - BotNumericCost(AbilityCost($cardID)) - $tax) ? 1.0 : 0.0;
  if (in_array($cardID, BOT_FALLBACK_DEFENSIVE_EQUIPMENT, true) && $mainPlayer == $playerID) return 0.0;
  if ($cardID == "iris_of_the_blossom" && !BotIrisCanFollow($playerID, BotNumericCost(AbilityCost($cardID)) + $tax)) return 0.0;
  if ($cardID == "warband_of_bellona" && !BotGainEnablesPlay($playerID, -BotNumericCost(AbilityCost($cardID)) - $tax, true)) return 0.0;
  if ($cardID == "dragonscaler_flight_path" && !BotFlightPathPays($playerID, BotNumericCost(AbilityCost($cardID)) + $tax)) return 0.0;
  return 1.0;
}

function BotFlightPathPays($playerID, $cost)
{
  global $actionPoints, $mainPlayer;
  if ($mainPlayer != $playerID || intval($actionPoints) > 0 || DoesAttackHaveGoAgain()) return false;
  $resources = &GetResources($playerID);
  $plan = BotSolveHand(BotOffensiveHandCards($playerID), $playerID, BotSolverContext($playerID, 1, max(0, intval($resources[0] ?? 0) - $cost), true));
  return $plan["value"] > ($plan["first"]["stop"] ?? 0.0) + BOT_FLIGHT_PATH_MIN_GAIN;
}

function BotGainChangesPlan($playerID, $gain)
{
  global $actionPoints, $mainPlayer;
  if ($gain <= 0 || $mainPlayer != $playerID || intval($actionPoints) < 1) return false;
  $resources = &GetResources($playerID);
  $cards = BotOffensiveHandCards($playerID);
  $base = BotSolveHand($cards, $playerID, BotCurrentTurnContext($playerID));
  $plan = BotSolveHand($cards, $playerID, BotSolverContext($playerID, intval($actionPoints), max(0, intval($resources[0] ?? 0)) + $gain, true));
  $stop = $plan["first"]["stop"] ?? 0.0;
  foreach ($plan["first"] as $move => $value) {
    if ($move != "stop" && $value > $stop + 0.5 && $plan["value"] > $base["value"] + 0.5) return true;
  }
  return false;
}

function BotIrisCanFollow($playerID, $abilityCost)
{
  global $actionPoints, $mainPlayer;
  if ($mainPlayer != $playerID || intval($actionPoints) < 1) return false;
  $hand = GetHand($playerID);
  if (count($hand) < 2) return false;
  $pitches = [];
  foreach ($hand as $index => $cardID) $pitches[] = BotHandPitch($playerID, $index, $cardID);
  $budget = BotAvailablePitch($playerID) - min($pitches) - $abilityCost;
  return $budget >= BotNumericCost(CardCost("whirling_mist_blossom_yellow", "BANISH"));
}

function BotGainEnablesPlay($playerID, $gain, $attackOnly = false)
{
  global $actionPoints, $mainPlayer, $turn;
  if ($mainPlayer != $playerID || intval($actionPoints) < 1) return false;
  $resources = &GetResources($playerID);
  $floating = max(0, intval($resources[0] ?? 0));
  $pitch = BotAvailablePitch($playerID) - $floating;
  foreach (BotOffensiveHandCards($playerID) as $card) {
    $type = CardType($card["id"]);
    if ($type != "AA" && ($attackOnly || $type != "A")) continue;
    $cost = BotEffectiveCost($card["id"], $card["zone"], $card["index"], CardCost($card["id"], $card["zone"]));
    $own = $card["zone"] == "HAND" ? BotHandPitch($playerID, $card["index"], $card["id"]) : 0;
    $budget = $floating + $pitch - $own;
    if ($cost <= $budget + $gain && ($gain <= 0 || $cost > $budget) && IsPlayable($card["id"], $turn[0], $card["zone"] == "HAND" ? "HAND" : "ARS", $card["index"])) return true;
  }
  foreach (BotSolverWeapons($playerID, true) as $weapon) {
    $cost = intval($weapon["cost"] ?? 0);
    if ($cost <= $floating + $pitch + $gain && ($gain <= 0 || $cost > $floating + $pitch)) return true;
  }
  return false;
}

function BotBaitNode($playerID)
{
  global $turn, $mainPlayer, $CombatChain;
  if (intval($mainPlayer) != intval($playerID) || ($turn[0] != "M" && $turn[0] != "A")) return null;
  $attackUID = $turn[0] == "A" ? $CombatChain->AttackCard()->OriginUniqueID() : null;
  $auras = &GetAuras($playerID);
  for ($i = 0, $count = count($auras), $pieces = AuraPieces(); $i < $count; $i += $pieces) {
    if ($auras[$i] != "bait" || ($attackUID !== null && $auras[$i + 6] != $attackUID)) continue;
    if (!IsPlayable("bait", $turn[0], "PLAY", $i)) continue;
    $cost = BotEffectiveCost("bait", "PLAY", $i, AbilityCost("bait"));
    if (BotCheapestPitch($playerID, $cost - intval(GetResources($playerID)[0] ?? 0), []) === null) continue;
    return ["bait", "Aura", $i, 1];
  }
  return null;
}

?>
