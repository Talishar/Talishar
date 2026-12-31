<?php

include_once __DIR__ . "/BotCardFacts.php";
include_once __DIR__ . "/BotHeroRules.php";

const BOT_DRAW_VALUE = 3.25;
const BOT_BANISH_ITEM_CAP = 4;
const BOT_FINISH_PRESSURE = 1.0;
const BOT_SOLVER_TIME_SHARE = 0.4;
const BOT_HIT_CHANCE = 0.6;
const BOT_TERMINAL_FACTOR = 0.6;
const BOT_TYPICAL_INCOMING = 4;
const BOT_BLOCK_USE_RATE = 0.75;
const BOT_PITCH_FUNDING_RATE = 0.75;
const BOT_DISRUPTION_BASE = 0.05;
const BOT_DISRUPTION_CAP = 0.3;
const BOT_DISRUPTION_HIT_CHANCE = 0.5;
const BOT_TYPICAL_ATTACK_POWER = 4;
const BOT_MIN_HIT_CHANCE = 0.05;
const BOT_MAX_HIT_CHANCE = 0.95;
const BOT_DEFAULT_CARD_DEFENSE = 3;
const BOT_DEFAULT_BLOCK_PROPENSITY = 0.5;
const BOT_ARMOR_BLOCK_COST = 0.5;
const BOT_BLOCKING_DECK_CARD_DISCOUNT = 0.7;
const BOT_BLOCK_RESERVE = 1.5;
const BOT_BLOCK_SCALE = 2;
const BOT_BLOCKER_RELIABILITY = 0.9;
const BOT_PRESSURE_LIFE = 15;
const BOT_PITCH_TIE_WEIGHT = 0.01;

function BotCardFacts($cardID)
{
  static $merged = [];
  if (isset($merged[$cardID])) return $merged[$cardID];
  $facts = BotCardFactsData()[$cardID] ?? [];
  $override = BotCardFactOverrides()[$cardID] ?? null;
  return $merged[$cardID] = $override === null ? $facts : array_merge($facts, $override);
}

function BotOnHitFactValue($onHit)
{
  if (!is_array($onHit)) return 0.0;
  return floatval($onHit["s"] ?? 0) + floatval($onHit["d"] ?? 0) * BOT_DRAW_VALUE
    + floatval($onHit["h"] ?? 0) * floatval($onHit["hv"] ?? 0) + floatval($onHit["a"] ?? 0) * 4;
}

function BotCardUses($cardID, $playerID)
{
  static $cache = [];
  $key = $playerID . "|" . $cardID;
  if (isset($cache[$key])) return $cache[$key];
  $facts = BotCardFacts($cardID);
  $kind = isset(BOT_PLAYABLE_MELDS[$cardID]) ? "action" : match (CardType($cardID)) {
    "AA" => "attack",
    "A" => "action",
    "AR" => "attack-reaction",
    "I" => "instant",
    "DR" => "defense-reaction",
    "B" => "block",
    "E" => "equipment",
    "W" => "weapon",
    default => "other",
  };
  $isPlayable = in_array($kind, ["attack", "action", "attack-reaction", "instant"], true);
  return $cache[$key] = [
    "kind" => $kind,
    "power" => $kind == "attack" ? max(0, intval(PowerValue($cardID, $playerID, "HAND", -1, false, false))) : 0,
    "defense" => max(0, intval(BlockValue($cardID, $playerID, "HAND", false))),
    "pitch" => max(0, intval(PitchValue($cardID))),
    "cost" => BotNumericCost(CardCost($cardID, "HAND")),
    "goAgain" => ($kind == "attack" || $kind == "action") && HasGoAgain($cardID, "HAND"),
    "pump" => $isPlayable && $kind != "attack" ? floatval($facts["p"] ?? 0) : 0.0,
    "pumpNext" => !empty($facts["pn"]),
    "pumpTarget" => $facts["pt"] ?? "any",
    "pumpGoAgain" => !empty($facts["pga"]),
    "ambush" => (bool)HasAmbush($cardID, $playerID),
    "arsenalPlay" => !empty($facts["ap"]),
    "alternative" => min(floatval($facts["pr"] ?? 0), BOT_TYPICAL_INCOMING) * BOT_BLOCK_USE_RATE,
    "onHit" => $kind == "attack" ? BotOnHitFactValue($facts["oh"] ?? null) : 0.0,
    "bonus" => floatval($facts["bv"] ?? 0),
    "setFlags" => intval($facts["sf"] ?? 0),
    "charges" => ($kind == "attack" || $kind == "action") && GeneratedHasCharge($cardID),
    "yellowChargePower" => intval($facts["ycp"] ?? 0),
    "needFlags" => intval($facts["nf"] ?? 0),
    "goAgainFlags" => intval($facts["gf"] ?? 0),
    "extraCard" => !$isPlayable ? 0 : (RequiresDiscard($cardID) ? 2 : (RequiresBanish($cardID) || $cardID == "enlightened_strike_red" ? 1 : 0)),
    "graveCost" => $isPlayable ? BotGraveBanishCost($cardID) : 0,
  ];
}

function BotOffenseValue($uses, $hitChance = BOT_HIT_CHANCE)
{
  if ($uses["kind"] == "attack") {
    $onHit = $uses["onHit"] ?? 0.0;
    $chance = is_array($hitChance) ? BotHitChance($uses["power"], $onHit, $hitChance) : floatval($hitChance);
    $value = $uses["power"] + $onHit * $chance;
    return $uses["goAgain"] ? $value : $value * BOT_TERMINAL_FACTOR;
  }
  return $uses["pump"] + ($uses["pumpGoAgain"] ? 2.0 : 0.0) + ($uses["bonus"] ?? 0.0);
}

function BotBlockUseValue($uses)
{
  return min($uses["defense"], BOT_TYPICAL_INCOMING) * ($uses["kind"] == "defense-reaction" ? 0.9 : BOT_BLOCK_USE_RATE);
}

function BotStandaloneValue($uses, $hitChance = BOT_HIT_CHANCE)
{
  return max(BotOffenseValue($uses, $hitChance), BotBlockUseValue($uses), $uses["pitch"] * BOT_PITCH_FUNDING_RATE, $uses["alternative"]);
}

function BotArsenalValue($uses, $discount, $hitChance = BOT_HIT_CHANCE)
{
  switch ($uses["kind"]) {
    case "attack":
    case "attack-reaction":
    case "action":
    case "instant":
      $value = BotOffenseValue($uses, $hitChance);
      if ($value == 0) $value = $uses["pitch"] * 0.25;
      if ($uses["ambush"]) $value = max($value, BotBlockUseValue($uses));
      break;
    case "defense-reaction":
      $value = BotBlockUseValue($uses);
      break;
    case "block":
      if (!$uses["ambush"]) return -BOT_DRAW_VALUE;
      $value = BotBlockUseValue($uses);
      break;
    default:
      return -BOT_DRAW_VALUE;
  }
  $share = $uses["kind"] == "defense-reaction" ? 0.5 : 1.0;
  $stranded = $uses["pitch"] >= 3 && $uses["kind"] != "defense-reaction" && !$uses["ambush"] && !$uses["arsenalPlay"];
  return $value * (1 - $discount * $share) - ($stranded ? BOT_DRAW_VALUE : 0.0);
}

function BotAverageDrawValue($playerID)
{
  static $cache = [];
  $deck = &GetDeck($playerID);
  $profile = BotDefenderProfile($playerID, true);
  $key = $playerID . "|" . count($deck) . "|" . ($deck[0] ?? "") . "|" . $profile["key"];
  if (isset($cache[$key])) return $cache[$key];
  $total = 0.0;
  $count = 0;
  $pieces = DeckPieces();
  for ($i = 0, $deckCount = count($deck); $i < $deckCount; $i += $pieces) {
    if ($deck[$i] === "") continue;
    $total += BotStandaloneValue(BotCardUses($deck[$i], $playerID), $profile);
    ++$count;
  }
  return $cache[$key] = $count > 0 ? $total / $count : BOT_DRAW_VALUE;
}

function BotUnseenCards($playerID)
{
  $cards = [];
  $deck = &GetDeck($playerID);
  $pieces = DeckPieces();
  for ($i = 0, $count = count($deck); $i < $count; $i += $pieces) {
    if ($deck[$i] !== "") $cards[] = $deck[$i];
  }
  $hand = &GetHand($playerID);
  foreach ($hand as $cardID) {
    if ($cardID !== "") $cards[] = $cardID;
  }
  $arsenal = &GetArsenal($playerID);
  $arsenalPieces = ArsenalPieces();
  for ($i = 0, $count = count($arsenal); $i < $count; $i += $arsenalPieces) {
    if (($arsenal[$i + 1] ?? "") == "DOWN") $cards[] = $arsenal[$i];
  }
  return $cards;
}

function BotDisruptionDiscount($playerID)
{
  static $cache = [];
  $opponent = 3 - $playerID;
  $unseen = BotUnseenCards($opponent);
  $key = $playerID . "|" . count($unseen);
  if (isset($cache[$key])) return $cache[$key];
  $total = count($unseen);
  $disruptors = 0;
  foreach ($unseen as $cardID) {
    if (!empty(BotCardFacts($cardID)["da"])) ++$disruptors;
  }
  if ($total == 0 || $disruptors == 0) return $cache[$key] = BOT_DISRUPTION_BASE;
  $character = &GetPlayerCharacter($opponent);
  $draws = min($total, max(1, intval(CharacterIntellect($character[0] ?? ""))));
  $missAll = 1.0;
  for ($i = 0; $i < $draws; ++$i) $missAll *= max(0, $total - $disruptors - $i) / ($total - $i);
  $chance = (1 - $missAll) * BOT_DISRUPTION_HIT_CHANCE;
  return $cache[$key] = max(BOT_DISRUPTION_BASE, min(BOT_DISRUPTION_CAP, $chance));
}

function BotCardOpportunityValue($cardID, $playerID)
{
  return BotStandaloneValue(BotCardUses($cardID, $playerID), BotDefenderProfile($playerID, true)) - BotAverageDrawValue($playerID);
}

function BotHeldCardValue($cardID, $playerID)
{
  return max(0.0, BotCardOpportunityValue($cardID, $playerID));
}

function BotArsenalUses($uses, $cardID)
{
  if (str_starts_with($cardID, "lightning_surge_")) $uses["goAgain"] = true;
  return $uses;
}

function BotArsenalCardValue($cardID, $playerID)
{
  if (BotHeroCardDead($cardID, $playerID)) return -BOT_DRAW_VALUE;
  $uses = BotCardUses($cardID, $playerID);
  $uses = BotPatchedValueUses(BotHeroCardPatch($uses + [
    "id" => $cardID, "zone" => "ARS", "inHand" => false, "held" => 0.0, "raw" => 0.0, "arsenal" => 0.0,
    "isAA" => $uses["kind"] == "attack", "subtype" => strtolower(CardSubType($cardID)),
  ], $playerID, BotNextTurnContext($playerID)));
  return BotArsenalValue(BotArsenalUses($uses, $cardID), BotDisruptionDiscount($playerID), BotDefenderProfile($playerID, true))
    + BotHeroArsenalBonus($cardID, $playerID) + BotHeroArsenalPin($cardID, $playerID);
}

function BotPatchedValueUses($item)
{
  if (($item["needFlags"] ?? 0) & BOT_FLAG_NEVER) {
    $item["power"] = 0;
    $item["pump"] = 0.0;
    $item["pumpGoAgain"] = false;
    $item["bonus"] = 0.0;
    $item["onHit"] = 0.0;
  }
  return $item;
}

function BotExperiment($name, $playerID)
{
  global $botExperimentPlayer, $botExperiments, $gameName;
  static $fromFile = null;
  if (empty($botExperiments)) {
    if ($fromFile === null) {
      $fromFile = [[], 2];
      $path = __DIR__ . "/../Games/" . strval($gameName ?? "") . "/botexp.txt";
      if (strval($gameName ?? "") !== "" && is_file($path)) {
        $parts = explode(" ", trim(strval(file_get_contents($path))));
        $fromFile = [array_values(array_filter(explode(",", $parts[0] ?? ""))), intval($parts[1] ?? 2)];
      }
    }
    return in_array($name, $fromFile[0], true) && intval($playerID) == $fromFile[1];
  }
  return in_array($name, $botExperiments, true) && intval($playerID) == intval($botExperimentPlayer ?? 2);
}

function BotFinishPressure($playerID)
{
  $life = intval(GetHealth(3 - intval($playerID)));
  return $life <= 4 ? BOT_FINISH_PRESSURE : ($life <= 8 ? BOT_FINISH_PRESSURE * 0.5 : 0.0);
}

function BotOffensiveHandCards($playerID)
{
  $cards = [];
  $hand = &GetHand($playerID);
  foreach ($hand as $index => $cardID) {
    if ($cardID !== "") $cards[] = ["id" => $cardID, "zone" => "HAND", "index" => $index];
  }
  $arsenal = &GetArsenal($playerID);
  $arsenalPieces = ArsenalPieces();
  for ($i = 0, $count = count($arsenal); $i < $count; $i += $arsenalPieces) {
    if (($arsenal[$i] ?? "") === "" || ($arsenal[$i + 4] ?? 0) == 1) continue;
    $cards[] = ["id" => $arsenal[$i], "zone" => "ARS", "index" => $i];
  }
  return $cards;
}

function BotIsLimitedDiscount($effectID)
{
  return $effectID === "ignite_red" || $effectID === "blood_of_the_dracai_red" || $effectID === "art_of_the_dragon_blood_red" || str_starts_with($effectID, "art_of_the_dragon_blood_red-");
}

function BotLimitedDiscountUses($playerID)
{
  global $currentTurnEffects;
  $uses = 0;
  $pieces = CurrentTurnEffectsPieces();
  for ($i = 0, $count = count($currentTurnEffects ?? []); $i + 1 < $count; $i += $pieces) {
    if (intval($currentTurnEffects[$i + 1]) != intval($playerID) || !BotIsLimitedDiscount(strval($currentTurnEffects[$i]))) continue;
    $uses += $currentTurnEffects[$i] === "ignite_red" ? 1 : max(0, intval($currentTurnEffects[$i + 3] ?? 0));
  }
  if ($uses == 0) return 0;
  $draconic = 0;
  foreach (BotOffensiveHandCards($playerID) as $card) if (TalentContains($card["id"], "DRACONIC", $playerID)) ++$draconic;
  return min($uses, $draconic, 7);
}

function BotCurrentEffectDiscount($cardID, $zone, $index)
{
  global $currentTurnEffects, $layers, $currentPlayer;
  if (empty($currentTurnEffects)) return 0;
  $effectsSnapshot = $currentTurnEffects;
  $layersSnapshot = $layers;
  $pieces = CurrentTurnEffectsPieces();
  for ($i = count($currentTurnEffects) - $pieces; $i >= 0; $i -= $pieces) {
    if (intval($currentTurnEffects[$i + 1]) == intval($currentPlayer) && BotIsLimitedDiscount(strval($currentTurnEffects[$i]))) array_splice($currentTurnEffects, $i, $pieces);
  }
  $modifier = intval(CurrentEffectCostModifiers($cardID, $zone, $index));
  $currentTurnEffects = $effectsSnapshot;
  $layers = $layersSnapshot;
  return max(0, -$modifier);
}

function BotWeaponEffectCost($cardID, $index)
{
  global $currentTurnEffects, $layers;
  $effectsSnapshot = $currentTurnEffects;
  $layersSnapshot = $layers;
  $cost = BotNumericCost(AbilityCost($cardID)) + CurrentEffectCostModifiers($cardID, "EQUIP", $index);
  $currentTurnEffects = $effectsSnapshot;
  $layers = $layersSnapshot;
  return max(0, $cost);
}

function BotSolverWeapons($playerID, $currentTurn)
{
  $weapons = [];
  $character = &GetPlayerCharacter($playerID);
  $pieces = CharacterPieces();
  $bladeDance = SearchAurasForCard("blade_dance", $playerID) !== "";
  for ($i = 0, $count = count($character); $i < $count; $i += $pieces) {
    $cardID = $character[$i];
    if ($cardID === "" || CardType($cardID) != "W") continue;
    $status = intval($character[$i + 1] ?? 0);
    if ($status == 0 || ($currentTurn && ($status != 2 || intval($character[$i + 5] ?? 0) < 1))) continue;
    if ($currentTurn && intval($character[$i + 14] ?? 0) == 1) continue;
    if (!BotWeaponSwingAllowed($cardID, $playerID)) continue;
    $power = BotWeaponSolverPower($cardID, $playerID, max(0, intval(PowerValue($cardID, $playerID, "CHAR", $i, false, false)) + intval($character[$i + 3] ?? 0)));
    if ($power == 0) continue;
    $weapon = BotHeroWeaponPatch([
      "id" => $cardID,
      "power" => $power,
      "cost" => $currentTurn ? BotWeaponEffectCost($cardID, $i) : BotNumericCost(AbilityCost($cardID)),
      "goAgain" => HasGoAgain($cardID) || AbilityHasGoAgain($cardID, "EQUIP"),
      "subtype" => strtolower(CardSubType($cardID)),
      "onHit" => BotOnHitFactValue(BotCardFacts($cardID)["oh"] ?? null),
      "brute" => ClassContains($cardID, "BRUTE", $playerID),
      "setFlags" => 0,
      "needFlags" => 0,
      "goAgainFlags" => 0,
    ], $playerID);
    $heroSwing = BotHeroExtraWeaponSwing($cardID, $playerID, $currentTurn);
    if ($heroSwing) {
      $weapon["hitUnlock"] = true;
      $weapon["bolters"] = BotRefractionBoltersReady($playerID);
    }
    $baseIndex = count($weapons);
    $weapons[] = $weapon;
    if ($heroSwing) {
      $weapons[] = ["onHit" => $cardID == "dawnblade" ? BOT_DAWNBLADE_COUNTER_VALUE : 0.0, "needFlags" => $weapon["needFlags"] | BOT_FLAG_WEAPON_SWUNG | BOT_FLAG_WEAPON_HIT, "hitUnlock" => false, "bolters" => false] + $weapon;
    }
    if (BotHeroBacksideSwing($playerID)) {
      $weapons[] = ["needFlags" => $weapon["needFlags"] | BOT_FLAG_WEAPON_SWUNG | BOT_FLAG_EXTRA_SWING, "goAgainFlags" => 0, "hitUnlock" => false, "bolters" => false] + $weapon;
    }
    if (BotHeroFlurrySwing($cardID, $playerID)) {
      $weapons[] = ["needFlags" => $weapon["needFlags"] | BOT_FLAG_WEAPON_SWUNG | BOT_FLAG_FLURRY, "goAgainFlags" => 0, "hitUnlock" => false, "bolters" => false] + $weapon;
    }
    if ($bladeDance) {
      $weapons[$baseIndex]["goAgain"] = true;
      $bladeDance = false;
    }
    if ($cardID == "raydn_duskbane") {
      $weapons[] = ["needFlags" => $weapon["needFlags"] | BOT_FLAG_WEAPON_SWUNG | BOT_FLAG_LUMINA | BOT_FLAG_CHARGED] + $weapon;
    }
  }
  foreach (BotHeroAllyAttackers($playerID, $currentTurn) as $attacker) $weapons[] = $attacker;
  return $weapons;
}

function BotAbilityItems($playerID, $currentTurn)
{
  $items = [];
  foreach (BotHeroSolverSources($playerID, $currentTurn) as $source) {
    $uses = BotHeroAbilityUses($source["id"]);
    if ($uses === null) continue;
    $items[] = $uses + [
      "id" => $source["id"], "zone" => "CHAR", "inHand" => false, "held" => 0.0, "arsenal" => 0.0,
      "isAA" => false, "subtype" => "",
    ];
  }
  return $items;
}

function BotFrostbiteTax($playerID)
{
  $tax = SearchCount(SearchAurasForCard("frostbite", $playerID));
  $character = &GetPlayerCharacter($playerID);
  $pieces = CharacterPieces();
  for ($i = 0, $count = count($character); $i < $count; $i += $pieces) {
    $status = intval($character[$i + 1] ?? 0);
    if ($character[$i] == "frostbite" && $status > 0 && $status < 3) ++$tax;
  }
  return $tax;
}

function BotPlayableBanishCards($playerID)
{
  $cards = [];
  $banish = &GetBanish($playerID);
  for ($index = 0, $count = count($banish); $index < $count; $index += BanishPieces()) {
    $cardID = strval($banish[$index] ?? "");
    if ($cardID === "") continue;
    $type = CardType($cardID);
    if ($type != "AA" && $type != "A") continue;
    if (!PlayableFromBanish($cardID, strval($banish[$index + 1] ?? ""), false, $playerID, $index)) continue;
    $cards[] = ["id" => $cardID, "zone" => "GATED", "index" => $index, "power" => 0];
  }
  return $cards;
}

function BotOpponentCardTax($playerID)
{
  return SearchCount(SearchAurasForCard("channel_lake_frigid_blue", 3 - $playerID));
}

function BotSolverContext($playerID, $ap, $resources, $currentTurn)
{
  $weapons = BotSolverWeapons($playerID, $currentTurn);
  $profile = BotDefenderProfile($playerID, !$currentTurn);
  $abilities = BotAbilityItems($playerID, $currentTurn);
  $pending = BotHeroStartPending($playerID, $currentTurn);
  $flags = $currentTurn ? BotHeroStartFlags($playerID) : BotHeroNextTurnFlags($playerID);
  $fang = BotIsFang($playerID);
  if ($fang) {
    $flags |= BotFangStartFlags($playerID, $currentTurn);
    $weapons = [...$weapons, ...BotFangExtraSwings($playerID, $currentTurn, $weapons)];
  }
  if ($currentTurn) {
    $limited = BotLimitedDiscountUses($playerID);
    if ($limited > 0) $flags = BotWithCredit($flags, BotCredit($flags) + $limited);
  }
  $flagValues = BotHeroFlagValues($playerID);
  $gates = BotHeroGateCards($playerID);
  $gated = array_flip(array_column($gates, "index"));
  $banished = [];
  foreach (BotPlayableBanishCards($playerID) as $card) {
    if (isset($gated[$card["index"]])) continue;
    $card["power"] = intval(PowerValue($card["id"], $playerID, "BANISH", -1, false, false));
    $banished[] = $card;
  }
  usort($banished, fn($left, $right) => $right["power"] <=> $left["power"]);
  $gates = [...$gates, ...array_slice($banished, 0, BOT_BANISH_ITEM_CAP)];
  $briar = BotIsBriar($playerID);
  global $mainPlayer;
  $tax = $currentTurn || intval($mainPlayer) != intval($playerID) ? BotFrostbiteTax($playerID) : 0;
  $cardTax = BotOpponentCardTax($playerID);
  $opening = $currentTurn && BotIsOpeningTurnFor($playerID);
  $chargeBonus = BotIsBoltyn($playerID) ? BOT_CHARGE_SETUP_VALUE : 0.0;
  $hala = BotIsHala($playerID);
  $rere = $hala ? BotRerebraceDefense($playerID) : 0;
  if ($currentTurn && $rere > 0 && !CanPayResources($playerID)) $rere = 0;
  $dynamo = $currentTurn && BotDynamoDamaged($playerID);
  $zenithBase = $hala ? BotHalaZenithBase($playerID) : 0;
  $faiFlames = BotFaiFlames($playerID);
  $grave = min(9, (new Discard($playerID))->NumCards() + ($currentTurn ? 0 : 3));
  return [
    "grave" => $grave,
    "faiFlames" => $faiFlames,
    "hala" => $hala,
    "rere" => $rere,
    "dynamo" => $dynamo,
    "zenithBase" => $zenithBase,
    "opening" => $opening,
    "chargeBonus" => $chargeBonus,
    "tax" => $tax,
    "cardTax" => $cardTax,
    "briar" => $briar,
    "gates" => $gates,
    "ap" => $ap,
    "resources" => $resources,
    "weapons" => $weapons,
    "profile" => $profile,
    "abilities" => $abilities,
    "pending" => $pending,
    "flags" => $flags,
    "flagValues" => $flagValues,
    "fang" => $fang,
    "key" => ($currentTurn ? "now" : "next") . ":$ap:$resources:" . implode(",", array_map(fn($weapon) => $weapon["id"] . $weapon["needFlags"] . ($weapon["needWeapon"] ?? "") . "c" . $weapon["cost"], $weapons))
      . ":" . $profile["key"] . ":" . implode(",", array_column($abilities, "id")) . ":" . count($pending) . implode("", array_map(fn($pump) => empty($pump["chain"]) ? "" : $pump["key"], $pending)) . ":$flags:" . json_encode($flagValues)
      . ":" . implode(",", array_column($gates, "id")) . ($briar ? ":briar" : "") . ($tax ? ":tax$tax" : "") . ($cardTax ? ":ct$cardTax" : "") . ($opening ? ":open" : "") . ($chargeBonus ? ":chg" : "") . ($fang ? ":fang" : "") . ($hala ? ":hala$rere.$zenithBase" : "") . ($dynamo ? ":dyn" : "") . ":fai" . implode(".", $faiFlames) . ":g$grave",
  ];
}

function BotContextStateKey($playerID, $currentTurn)
{
  global $actionPoints, $currentTurnEffects, $turn;
  $opponent = 3 - $playerID;
  $parts = [
    $playerID, $currentTurn ? 1 : 0, implode(" ", GetPlayerCharacter($playerID)), implode(" ", GetAuras($playerID)), implode(" ", GetAllies($playerID)),
    count(GetBanish($playerID)), count(GetHand($opponent)), GetHealth($opponent), implode(" ", GetPlayerCharacter($opponent)), count(GetDiscard($playerID)),
  ];
  if ($currentTurn) {
    array_push($parts, $actionPoints, implode(" ", GetResources($playerID)), implode(" ", $currentTurnEffects), $turn[0] ?? "",
      implode(" ", GetHand($playerID)), json_encode($GLOBALS["p" . $playerID . "ClassState"] ?? []), BotChainStartFlags($playerID));
  }
  return md5(implode("|", $parts));
}

function BotNextTurnContext($playerID)
{
  static $cache = [];
  $key = BotContextStateKey($playerID, false);
  if (count($cache) > 64) $cache = [];
  return $cache[$key] ??= BotSolverContext($playerID, 1, BotHeroNextTurnResources($playerID), false);
}

function BotCurrentTurnContext($playerID)
{
  global $actionPoints;
  static $cache = [];
  $key = BotContextStateKey($playerID, true);
  if (count($cache) > 64) $cache = [];
  $resources = &GetResources($playerID);
  return $cache[$key] ??= BotSolverContext($playerID, max(0, intval($actionPoints)), max(0, intval($resources[0] ?? 0)), true);
}

function BotPumpApplies($targets, $attack)
{
  foreach (explode("|", $targets) as $target) {
    if ($target == "any") return true;
    if ($target == "pumped") {
      if (!empty($attack["pumped"])) return true;
      continue;
    }
    if ($attack["isAA"]) {
      if ($target == "aa") return true;
      if ($target == "c0" && $attack["cost"] == 0) return true;
      if ($target == "c1" && $attack["cost"] <= 1) return true;
      if ($target == "c2" && $attack["cost"] >= 2) return true;
      if ($target == "c3" && $attack["cost"] >= 3) return true;
    } else if (str_starts_with($target, "w")) {
      if ($target == "w") return true;
      foreach (explode(",", substr($target, 2)) as $subtype) {
        if (str_contains($attack["subtype"], $subtype)) return true;
      }
    }
  }
  return false;
}

function BotKeepsArsenalOverNonEnder($playerID)
{
  return BotHeroID($playerID) != "kayo";
}

function BotSolverOutOfTime()
{
  static $start = null;
  static $budget = 0.0;
  static $calls = 0;
  static $expired = false;
  if ($expired) return true;
  if ($start !== null && (++$calls & 31)) return false;
  $usage = getrusage();
  $now = $usage["ru_utime.tv_sec"] + $usage["ru_stime.tv_sec"] + ($usage["ru_utime.tv_usec"] + $usage["ru_stime.tv_usec"]) / 1e6;
  if ($start === null) {
    $start = $now;
    $budget = BOT_SOLVER_TIME_SHARE * intval(ini_get("max_execution_time"));
  }
  return $expired = $budget > 0 && $now - $start > $budget;
}

function BotSolveHand($cards, $playerID, $context = null)
{
  static $cache = [];
  $context ??= BotNextTurnContext($playerID);
  $ids = [];
  foreach ($cards as $card) $ids[] = $card["zone"] . ":" . $card["id"];
  sort($ids);
  $damageOnly = !empty($context["damageOnly"]);
  $lethalCheck = !$damageOnly && empty($context["lethalChecked"]) && !isset($context["rootChain"]) && str_starts_with($context["key"], "now") && empty($context["opening"]);
  $opponentLife = $lethalCheck ? intval(GetHealth(3 - intval($playerID))) : 0;
  $cacheKey = $playerID . "|" . $context["key"] . "|" . implode(",", $ids) . ($lethalCheck ? "|L$opponentLife" : "");
  $pressure = !$damageOnly && empty($context["opening"]) && str_starts_with($context["key"], "now") ? BotFinishPressure($playerID) : 0.0;
  if ($pressure > 0) $cacheKey .= "|P" . $pressure;
  if (str_starts_with($context["key"], "now")) $cacheKey .= "|E" . BotPitchTalentCount($playerID, "EARTH") . "I" . BotPitchTalentCount($playerID, "ICE") . "|C" . count($GLOBALS["currentTurnEffects"] ?? []);
  if (isset($cache[$cacheKey])) return $cache[$cacheKey];
  if ($lethalCheck) {
    $normal = BotSolveHand($cards, $playerID, ["lethalChecked" => true, "key" => $context["key"] . ":normal"] + $context);
    $safeAbilities = array_values(array_filter($context["abilities"] ?? [], fn($ability) => ($ability["kind"] ?? "") != "scab"));
    if (count($safeAbilities) < count($context["abilities"] ?? [])) {
      foreach ([[], ["damageOnly" => true]] as $mode) {
        $safe = BotSolveHand($cards, $playerID, $mode + ["lethalChecked" => true, "abilities" => $safeAbilities, "key" => $context["key"] . ":safe" . count($mode)] + $context);
        if ($safe["damage"] >= $opponentLife) return $cache[$cacheKey] = $safe;
      }
    }
    if ($normal["damage"] >= $opponentLife) return $cache[$cacheKey] = $normal;
    $lethal = BotSolveHand($cards, $playerID, ["lethalChecked" => true, "damageOnly" => true, "key" => $context["key"] . ":dmg"] + $context);
    return $cache[$cacheKey] = $lethal["damage"] >= $opponentLife ? $lethal : $normal;
  }

  $average = BotAverageDrawValue($playerID);
  $discount = BotDisruptionDiscount($playerID);
  $futureProfile = BotDefenderProfile($playerID, true);
  $profile = $context["profile"];
  $items = [];
  $arsenalOpen = true;
  $opening = !empty($context["opening"]);
  $chargeBonus = $context["chargeBonus"] ?? 0.0;
  $nowSolve = str_starts_with($context["key"], "now");
  foreach ($cards as $card) {
    $uses = BotCardUses($card["id"], $playerID);
    if ($card["zone"] == "ARS") $arsenalOpen = false;
    $item = BotHeroCardPatch($uses + [
      "id" => $card["id"],
      "zone" => $card["zone"],
      "inHand" => $card["zone"] == "HAND",
      "held" => 0.0,
      "raw" => 0.0,
      "arsenal" => 0.0,
      "isAA" => $uses["kind"] == "attack",
      "subtype" => strtolower(CardSubType($card["id"])),
    ], $playerID, $context);
    $valueUses = BotPatchedValueUses($item);
    $item["raw"] = BotStandaloneValue($valueUses, $futureProfile);
    $item["held"] = max(0.0, $item["raw"] - $average) + BotHeroHeldBonus($card["id"], $playerID);
    $item["arsenal"] = BotArsenalValue(BotArsenalUses($valueUses, $card["id"]), $discount, $futureProfile) + BotHeroArsenalBonus($card["id"], $playerID);
    if ($card["zone"] == "HAND" && $item["kind"] == "defense-reaction") $item["held"] = 0.0;
    if ($card["zone"] == "ARS") {
      $item["arsenal"] = $item["kind"] == "defense-reaction" ? $item["arsenal"] * 0.5 : max(0.0, $item["arsenal"] - max(0, $item["cost"]) * BOT_PITCH_FUNDING_RATE);
    }
    $item["pitchPenalty"] = BotHeroPitchPenalty($card["id"], $playerID, $opening);
    if ($nowSolve && $item["kind"] != "other") $item["cost"] = max(0, intval($item["cost"]) - BotCurrentEffectDiscount($card["id"], $card["zone"], $card["index"] ?? -1));
    if ($nowSolve && $item["inHand"]) $item["pitch"] = BotHandPitch($playerID, $card["index"] ?? -1, $card["id"]);
    $items[] = $item;
  }
  $faiIndex = -1;
  $faiBlues = 0;
  $faiStarter = false;
  foreach ($items as $item) {
    if (!empty($item["inHand"]) && intval($item["pitch"] ?? 0) == 3) ++$faiBlues;
    if ((!empty($item["inHand"]) || ($item["zone"] ?? "") == "ARS") && $item["kind"] == "attack" && intval($item["cost"]) == 0 && !empty($item["goAgain"])) $faiStarter = true;
  }
  $faiFree = $faiBlues >= 2 || !$faiStarter;
  foreach ($context["abilities"] as $ability) {
    if ($ability["kind"] == "faiHero") $faiIndex = count($items);
    $items[] = $ability;
    $cards[] = ["id" => $ability["id"], "zone" => "CHAR", "index" => 0];
  }
  [$graveFlames, $deckFlames] = $context["faiFlames"] ?? [0, 0];
  $flameRetrievers = $faiIndex >= 0 ? 1 : 0;
  $flamecalls = 0;
  foreach ($items as $item) {
    if (str_starts_with($item["id"], "rise_from_the_ashes_") || !empty($item["inflame"])) ++$flameRetrievers;
    if ($item["id"] == "flamecall_awakening_red" || !empty($item["bannerman"])) ++$flamecalls;
  }
  $graveFlames = min($graveFlames, $flameRetrievers);
  $deckFlames = min($deckFlames, $flamecalls);
  $graveFlameStart = count($items);
  for ($i = 0; $i < $graveFlames + $deckFlames; ++$i) {
    $uses = BotCardUses("phoenix_flame_red", $playerID);
    $items[] = BotHeroCardPatch($uses + [
      "id" => "phoenix_flame_red", "zone" => "GRAVE", "inHand" => false, "held" => 0.0, "raw" => 0.0, "arsenal" => 0.0,
      "isAA" => true, "subtype" => strtolower(CardSubType("phoenix_flame_red")),
    ], $playerID, $context) + ($i < $graveFlames ? ["graveFlame" => $i] : ["deckFlame" => $i - $graveFlames]);
    $cards[] = ["id" => "phoenix_flame_red", "zone" => "GRAVE", "index" => 0];
  }
  if (!empty($context["fang"]) && BotFealtyBits($context["flags"]) > 0) {
    $items[] = BotAbilityUses("fealtyToken", 0, false, 0, "any", false) + ["id" => "fealty", "zone" => "AURA", "inHand" => false, "held" => 0.0, "arsenal" => 0.0, "isAA" => false, "subtype" => ""];
    $cards[] = ["id" => "fealty", "zone" => "AURA", "index" => 0];
  }
  $rereIndex = -1;
  if (!empty($context["hala"]) && ($context["rere"] ?? 0) > 0) {
    $rereIndex = count($items);
    $items[] = BotAbilityUses("rere", 1, false, 0, "any", false) + ["id" => "reverent_rerebrace", "zone" => "CHAR", "inHand" => false, "held" => 0.0, "raw" => 0.0, "arsenal" => 0.0, "isAA" => false, "subtype" => ""];
    $cards[] = ["id" => "reverent_rerebrace", "zone" => "CHAR", "index" => 0];
  }
  foreach ($context["gates"] ?? [] as $gate) {
    $uses = BotCardUses($gate["id"], $playerID);
    $items[] = BotHeroCardPatch($uses + [
      "id" => $gate["id"], "zone" => $gate["zone"], "inHand" => false, "held" => 0.0, "raw" => 0.0, "arsenal" => 0.0,
      "isAA" => $uses["kind"] == "attack", "subtype" => strtolower(CardSubType($gate["id"])),
    ], $playerID, $context);
    if ($gate["zone"] == "GATE") $items[count($items) - 1]["cost"] += 1;
    $items[count($items) - 1]["cost"] += max(0, BotNumericCost(CardCost($gate["id"], "BANISH")) - BotNumericCost(CardCost($gate["id"], "HAND")));
    $cards[] = $gate;
  }
  $cardTax = $context["cardTax"] ?? 0;
  if ($cardTax > 0) {
    foreach ($items as $index => $item) if (in_array($item["zone"] ?? "", ["HAND", "ARS", "GRAVE", "GATE", "GATED"], true)) $items[$index]["cost"] += $cardTax;
  }
  $actionMask = 0;
  foreach ($items as $index => $item) if ($item["kind"] == "attack" || $item["kind"] == "action") $actionMask |= 1 << $index;
  $twinBits = [];
  foreach ($items as $index => $item) {
    $twin = BotHeroBanishTwin($item, $playerID);
    if ($twin === null) continue;
    $twinIndex = count($items);
    $items[$index]["twin"] = $twinIndex;
    $items[] = $twin + ["twin" => $index];
    $cards[] = ["id" => $item["id"], "zone" => "BANISH", "index" => $cards[$index]["index"] ?? 0];
    $twinBits[$twinIndex] = $index;
  }
  $usedMask = function ($mask) use ($twinBits) {
    foreach ($twinBits as $twin => $original) if ($mask & (1 << $twin)) $mask |= 1 << $original;
    return $mask;
  };
  $weapons = $context["weapons"];
  $resources = $context["resources"];
  $tax = $context["tax"] ?? 0;
  if (isset($context["paidFree"])) {
    $paid = $context["paidFree"];
    if (str_starts_with($paid, "W:")) {
      foreach ($weapons as $wIndex => $weapon) if ("W:" . $weapon["id"] == $paid) { $weapons[$wIndex]["cost"] = 0; break; }
    } else {
      $paidIndex = -1;
      foreach ($items as $index => $item) if ($item["zone"] . ":" . $item["id"] == $paid) $paidIndex = $index;
      if ($paidIndex >= 0) $items[$paidIndex]["cost"] = 0;
    }
  }
  $count = count($items);

  $elementRules = false;
  foreach ($items as $item) if (isset($item["bond"]) || isset($item["channel"]) || isset($item["fuse"]) || isset($item["emptyHand"])) $elementRules = true;
  foreach ($context["weapons"] as $weapon) if (isset($weapon["bond"])) $elementRules = true;
  $upkeep = str_starts_with($context["key"], "now") ? BotChannelUpkeep($playerID) : [];
  if ($upkeep !== []) $elementRules = true;
  $pitchZone = $elementRules && str_starts_with($context["key"], "now")
    ? ["EARTH" => BotPitchTalentCount($playerID, "EARTH"), "ICE" => BotPitchTalentCount($playerID, "ICE")] : ["EARTH" => 0, "ICE" => 0];
  $leftoverMemo = [];
  $arsLossMemo = [];
  $arsRule = $nowSolve && BotKeepsArsenalOverNonEnder($playerID);
  $arsFlurry = [];
  if ($arsRule) foreach ($weapons as $weapon) if (($weapon["id"] ?? "") !== "" && BotHeroFlurrySwing($weapon["id"], $playerID)) $arsFlurry[$weapon["id"]] = true;
  $grave = $context["grave"] ?? 9;
  $leftover = function ($mask, $weaponMask, $credit = 0) use (&$leftoverMemo, &$arsLossMemo, $arsRule, $items, $weapons, $resources, $count, $arsenalOpen, $usedMask, $tax, $opening, $damageOnly, $elementRules, $pitchZone, $upkeep, $grave) {
    $key = $mask . ":" . $weaponMask . ":" . $credit;
    if (array_key_exists($key, $leftoverMemo)) return $leftoverMemo[$key];
    $cost = 0;
    foreach ($items as $index => $item) if ($mask & (1 << $index)) $cost += $item["cost"];
    foreach ($weapons as $index => $weapon) if ($weaponMask & (1 << $index)) $cost += $weapon["cost"];
    $need = max(0, $cost + ($mask || $weaponMask ? $tax : 0) - $resources - $credit);
    $played = $mask;
    $mask = $usedMask($mask);
    $elementBonus = 0.0;
    if ($elementRules) {
      $pick = BotElementPitchChoice($items, $weapons, $played, $mask, $weaponMask, $need, $pitchZone, $upkeep);
      if ($pick === null) return $leftoverMemo[$key] = null;
      [$pitched, $elementBonus] = $pick;
    } else {
      $best = [0 => [0.0, 0]];
      for ($s = 1; $s <= $need; ++$s) $best[$s] = [INF, 0];
      foreach ($items as $index => $item) {
        if (($mask & (1 << $index)) || !$item["inHand"] || $item["pitch"] == 0) continue;
        for ($s = $need; $s >= 0; --$s) {
          if ($best[$s][0] === INF) continue;
          $to = min($need, $s + $item["pitch"]);
          $loss = $best[$s][0] + $item["held"] + ($item["pitchPenalty"] ?? 0.0) + $item["raw"] * BOT_PITCH_TIE_WEIGHT;
          if ($loss < $best[$to][0]) $best[$to] = [$loss, $best[$s][1] | (1 << $index)];
        }
      }
      if ($best[$need][0] === INF) return $leftoverMemo[$key] = null;
      $pitched = $best[$need][1];
    }
    $extraNeed = 0;
    $chosenNeed = 0;
    $graveNeed = 0;
    foreach ($items as $index => $item) {
      if (!($played & (1 << $index))) continue;
      $extraNeed += empty($item["extraCard"]) ? 0 : 1;
      $chosenNeed += ($item["extraCard"] ?? 0) == 1 ? 1 : 0;
      $graveNeed += $item["graveCost"] ?? 0;
    }
    if ($graveNeed > $grave) return $leftoverMemo[$key] = null;
    if ($extraNeed > 0) {
      $spare = [];
      foreach ($items as $index => $item) {
        if (!($mask & (1 << $index)) && !($pitched & (1 << $index)) && $item["inHand"]) $spare[$index] = $item["held"];
      }
      if (count($spare) < $extraNeed) return $leftoverMemo[$key] = null;
      asort($spare);
      foreach (array_slice(array_keys($spare), 0, $chosenNeed) as $index) $pitched |= 1 << $index;
    }
    if ($damageOnly) return $leftoverMemo[$key] = 0.0;
    $value = 0.0;
    $arsenalGain = 0.0;
    $reserve = 0.0;
    $slotOpen = $arsenalOpen;
    foreach ($items as $index => $item) {
      if ($item["zone"] == "ARS" && ($mask & (1 << $index))) $slotOpen = true;
    }
    for ($index = 0; $index < $count; ++$index) {
      if ($mask & (1 << $index) || $pitched & (1 << $index)) continue;
      $item = $items[$index];
      if ($item["zone"] == "CHAR" || $item["zone"] == "BANISH" || $item["zone"] == "GATE" || $item["zone"] == "GATED" || $item["zone"] == "GRAVE") continue;
      if (!$item["inHand"]) {
        $value += $item["arsenal"];
        continue;
      }
      $value += $item["held"];
      if ($slotOpen) $arsenalGain = max($arsenalGain, $item["arsenal"] - $item["held"]);
      if ($slotOpen && $opening) $reserve = BOT_OPENING_RESERVE_VALUE;
    }
    foreach ($items as $index => $item) if (($pitched & (1 << $index)) && !empty($item["pitchPenalty"])) $value -= $item["pitchPenalty"];
    if ($arsRule && $slotOpen && !($need == 0 && $cost > 0 && $resources > 0)) {
      $keptArs = 0.0;
      $usedArs = 0.0;
      $pitchedArs = 0.0;
      foreach ($items as $index => $item) {
        if (!$item["inHand"]) continue;
        if (($mask | $pitched) & (1 << $index)) $usedArs = max($usedArs, $item["arsenal"]);
        else $keptArs = max($keptArs, $item["arsenal"]);
        if ($pitched & (1 << $index)) $pitchedArs = max($pitchedArs, $item["arsenal"]);
      }
      $arsLossMemo[$key] = [max(0.0, $usedArs - $keptArs), max(0.0, $pitchedArs - $keptArs)];
    }
    return $leftoverMemo[$key] = $value + $arsenalGain + $reserve + $elementBonus;
  };

  $shortfallMemo = [];
  $shortfall = function ($mask, $weaponMask) use (&$shortfallMemo, $items, $weapons, $tax, $resources, $usedMask) {
    if (isset($shortfallMemo[$mask][$weaponMask])) return $shortfallMemo[$mask][$weaponMask];
    $cost = $mask || $weaponMask ? $tax : 0;
    $pitch = 0;
    $used = $usedMask($mask);
    foreach ($items as $index => $item) {
      if ($mask & (1 << $index)) $cost += $item["cost"];
      if (!($used & (1 << $index)) && $item["inHand"]) $pitch += $item["pitch"];
    }
    foreach ($weapons as $index => $weapon) if ($weaponMask & (1 << $index)) $cost += $weapon["cost"];
    return $shortfallMemo[$mask][$weaponMask] = $cost - $resources - $pitch;
  };
  $flagsMet = fn($flags, $needed) => ($flags & $needed) == $needed;
  $flagValues = $context["flagValues"] ?? [];
  $briar = !empty($context["briar"]);
  $conditions = [];
  foreach (array_merge($items, $weapons) as $entry) $conditions[$entry["cond"]["ga"] ?? ""] = true;
  $keyMask = ~0;
  if (!isset($conditions["lastLightning"])) $keyMask &= ~BOT_FLAG_LAST_ACTION_LIGHTNING;
  if (!isset($conditions["instant"])) $keyMask &= ~BOT_FLAG_INSTANT_CHAIN;
  if (!isset($conditions["dagger"])) $keyMask &= ~(BOT_FLAG_DAGGER_ATTACKED | BOT_FLAG_DAGGER_HIT);
  if (!isset($conditions["dealt"])) $keyMask &= ~BOT_FLAG_DAMAGE_DEALT;
  if (!$briar) $keyMask &= ~(BOT_COUNTER_MAX << BOT_NAA_SHIFT);
  $vanguard = BotIsBoltyn($playerID);
  $actionPending = function ($pending, $flags, $nextFlags, $closes = true) use ($briar) {
    if ($closes) $pending = array_values(array_filter($pending, fn($pump) => empty($pump["chain"])));
    if ($briar && BotCounter($flags, BOT_NAA_SHIFT) == 1 && BotCounter($nextFlags, BOT_NAA_SHIFT) == 2) {
      $pending[] = ["key" => "briarEmbodiment", "power" => 0.0, "target" => "aa", "goAgain" => true];
    }
    return $pending;
  };

  $fang = !empty($context["fang"]);
  $startOnline = $fang && ($context["flags"] & BOT_FLAG_ONLINE);
  $hala = !empty($context["hala"]);
  $rereDefense = intval($context["rere"] ?? 0);
  $dynamoReset = !empty($context["dynamo"]);
  $zenithBase = intval($context["zenithBase"] ?? 0);
  $flurryCopy = -1;
  foreach ($weapons as $wIndex => $weapon) if (($weapon["id"] ?? "") == "zenith_blade" && ($weapon["needFlags"] & BOT_FLAG_FLURRY)) $flurryCopy = $wIndex;
  $itemAttacks = [];
  foreach ($items as $index => $item) {
    if ($item["kind"] != "attack") continue;
    $itemAttacks[$index] = [
      "key" => "c" . $index, "power" => $item["power"], "goAgain" => $item["goAgain"], "isAA" => $item["isAA"],
      "cost" => $item["cost"], "subtype" => $item["subtype"], "onHit" => $item["onHit"],
      "setFlags" => $item["setFlags"], "goAgainFlags" => $item["goAgainFlags"], "draconicGoAgain" => false, "brute" => $item["brute"] ?? false,
      "id" => $item["id"], "cond" => $item["cond"] ?? [], "dracAttack" => $item["dracAttack"] ?? false, "red" => $item["red"] ?? false,
      "lightning" => $item["lightning"] ?? false, "iraSecond" => $item["iraSecond"] ?? false,
      "fang" => $item["fang"] ?? "", "draconicCard" => $item["draconicCard"] ?? false,
      "halaCounters" => $item["halaCounters"] ?? false, "weaponAttack" => !empty($item["andAgain"]), "ignite" => $item["ignite"] ?? false, "inflame" => $item["inflame"] ?? false,
    ];
  }
  $weaponAttacks = [];
  foreach ($weapons as $index => $weapon) {
    $weaponAttacks[$index] = [
      "key" => "w" . $index, "power" => $weapon["power"], "goAgain" => $weapon["goAgain"], "isAA" => false,
      "cost" => $weapon["cost"], "subtype" => $weapon["subtype"], "onHit" => $weapon["onHit"],
      "setFlags" => $weapon["setFlags"], "goAgainFlags" => $weapon["goAgainFlags"], "draconicGoAgain" => $weapon["draconicGoAgain"] ?? false,
      "chargedPower" => $weapon["chargedPower"] ?? false, "selfCost" => $weapon["selfCost"] ?? 0, "brute" => $weapon["brute"] ?? false,
      "id" => $weapon["id"], "cond" => $weapon["cond"] ?? [], "dracAttack" => $weapon["dracAttack"] ?? false, "iraSecond" => $weapon["iraSecond"] ?? false,
      "clearFlags" => $weapon["clearFlags"] ?? 0, "weaponAttack" => true, "halaCounters" => $weapon["halaCounters"] ?? false,
      "hitUnlock" => $weapon["hitUnlock"] ?? false, "bolters" => $weapon["bolters"] ?? false,
    ];
  }
  $memo = [];
  $roots = [];
  $expand = null;
  $search = function ($mask, $weaponMask, $ap, $chain, $pending, $flags, $depth) use (&$expand, &$memo, $keyMask, $fang) {
    $key = "$mask:$weaponMask:$ap:" . ($flags & $keyMask) . ":" . ($chain === null ? "-" : $chain["key"] . ($chain["ga"] ? "g" : "") . (empty($chain["gaHit"]) ? "" : "h")
      . ($fang ? ":" . ($chain["linkPower"] ?? "") . (empty($chain["markOnHit"]) ? "" : "m") . (empty($chain["draw"]) ? "" : "d") . (empty($chain["resolved"]) ? "" : "r") : "")) . ":";
    foreach ($pending as $pump) $key .= $pump["key"] . ",";
    if ($depth > 0 && isset($memo[$key])) return $memo[$key];
    return $expand($mask, $weaponMask, $ap, $chain, $pending, $flags, $depth, $key);
  };
  $expand = function ($mask, $weaponMask, $ap, $chain, $pending, $flags, $depth, $key)
    use ($search, &$memo, &$roots, &$leftoverMemo, &$arsLossMemo, &$shortfallMemo, $itemAttacks, $weaponAttacks, $arsRule, $arsFlurry, $vanguard, $items, $weapons, $count, $leftover, $shortfall, $profile, $flagsMet, $flagValues, $usedMask, $actionPending, $opening, $chargeBonus, $playerID, $fang, $startOnline, $hala, $rereIndex, $rereDefense, $dynamoReset, $zenithBase, $flurryCopy, $graveFlames, $faiIndex, $graveFlameStart, $actionMask, $faiFree, $pressure) {
    $open = $fang && $chain !== null && empty($chain["resolved"]) && ($chain["key"] == "root" || BotFangLinkMatters($chain, $flags));
    if ($open) {
      $best = [0.0, 0.0, 0.0, 0.0];
      foreach (BotFangLinkOutcomes($chain, $flags, $profile) as [$chance, $outcomeFlags, $gain]) {
        if ($chance <= 0) continue;
        $outcome = $search($mask, $weaponMask, $ap, ["resolved" => true] + $chain, $pending, $outcomeFlags, $depth + 1);
        if ($outcome[0] === -INF) { $best = [-INF, 0.0, 0.0, 0.0]; break; }
        $best = [$best[0] + $chance * ($outcome[0] + $gain), $best[1] + $chance * $outcome[1], $best[2] + $chance * $outcome[2], $best[3] + $chance * ($outcome[3] ?? 0.0)];
      }
    } else {
      $credit = BotCredit($flags);
      $stopKey = $mask . ":" . $weaponMask . ":" . $credit;
      $stop = $leftoverMemo[$stopKey] ?? $leftover($mask, $weaponMask, $credit);
      if ($stop !== null && $arsRule && $depth > 0) {
        $arsLoss = $arsLossMemo[$stopKey] ?? [0.0, 0.0];
        if ($ap > 0) $stop -= $arsLoss[0];
        else if ($chain !== null && !empty($chain["weaponAttack"]) && empty($chain["isAA"]) && !isset($arsFlurry[$chain["id"] ?? ""])) $stop -= $arsLoss[1];
      }
      if ($stop !== null && $fang) $stop += BotFangEndValue($flags, $playerID);
      $best = $stop === null ? [-INF, 0.0, 0.0, 0.0] : [$stop, 0.0, $stop, ($flags & BOT_FLAG_SWUNG2) ? 1.0 : 0.0];
    }
    if ($depth == 0) $roots["stop"] = $best[0];
    else if (BotSolverOutOfTime()) return $best;

    $consider = function ($moveKey, $value, $damage, $nextMask, $nextWeaponMask, $nextAp, $nextChain, $nextPending, $nextFlags, $alt = null)
      use ($search, &$best, &$roots, &$shortfallMemo, $depth, $shortfall, $flags, $flagValues) {
      if (($shortfallMemo[$nextMask][$nextWeaponMask] ?? $shortfall($nextMask, $nextWeaponMask)) > BotCredit($nextFlags)) return;
      foreach ($flagValues as $bit => $bonus) if (($nextFlags & ~$flags) & $bit) $value += $bonus;
      $result = $search($nextMask, $nextWeaponMask, $nextAp, $nextChain, $nextPending, $nextFlags, $depth + 1);
      if ($result[0] === -INF) return;
      if ($alt !== null) {
        [$chance, $altAp, $altChain] = $alt;
        $other = $search($nextMask, $nextWeaponMask, $altAp, $altChain, $nextPending, $alt[3] ?? $nextFlags, $depth + 1);
        if ($other[0] !== -INF) {
          $result = [$chance * $result[0] + (1 - $chance) * $other[0], $chance * $result[1] + (1 - $chance) * $other[1], $chance * $result[2] + (1 - $chance) * $other[2], $chance * ($result[3] ?? 0.0) + (1 - $chance) * ($other[3] ?? 0.0)];
        }
      }
      $total = $value + $result[0];
      if ($depth == 0) $roots[$moveKey] = max($roots[$moveKey] ?? -INF, $total);
      if ($total > $best[0]) $best = [$total, $damage + $result[1], $result[2], $result[3] ?? 0.0];
    };

    $attack = function ($attackInfo, $moveKey, $nextMask, $nextWeaponMask, $extraFlags = 0, $baseFlags = null) use ($ap, $pending, $flags, $consider, $profile, $flagsMet, $opening, $chargeBonus, $playerID, $fang, $startOnline, $dynamoReset, $pressure) {
      $flagsNow = ($baseFlags ?? $flags) | $extraFlags;
      $power = $attackInfo["power"] + (!empty($attackInfo["brute"]) && ($flags & BOT_FLAG_BLOODRUSH) ? 2 : 0) + BotConditionalPower($attackInfo, $flagsNow);
      $goAgain = $attackInfo["goAgain"] || ($attackInfo["goAgainFlags"] > 0 && $flagsMet($flagsNow, $attackInfo["goAgainFlags"])) || BotConditionalGoAgain($attackInfo, $flagsNow);
      $remaining = [];
      $draws = false;
      $gaOnHit = false;
      foreach ($pending as $pump) {
        if (!empty($pump["chain"])) {
          $power += $pump["power"];
          $remaining[] = $pump;
        } else if (BotPumpApplies($pump["target"], $attackInfo)) {
          $power += $pump["power"];
          if ($pump["goAgain"]) $goAgain = true;
          if (!empty($pump["gaOnHit"])) $gaOnHit = true;
          if (!empty($pump["draw"])) $draws = true;
        } else {
          $remaining[] = $pump;
        }
      }
      if (!empty($attackInfo["chainPump"])) $remaining[] = ["key" => "van" . $attackInfo["chainPump"], "power" => floatval($attackInfo["chainPump"]), "target" => "any", "goAgain" => false, "chain" => true];
      if ($goAgain && !empty($attackInfo["cond"]["gap"])) $power += $attackInfo["cond"]["gap"];
      $onHit = $attackInfo["onHit"] + BotConditionalOnHit($attackInfo, $flagsNow);
      $value = $power + ($onHit > 0 ? $onHit * BotHitChance($power, $onHit, $profile) : 0.0) - ($attackInfo["selfCost"] ?? 0) + ($attackInfo["cond"]["atk"] ?? 0);
      if (!empty($attackInfo["weaponAttack"]) && empty($attackInfo["isAA"]) && !($flagsNow & BOT_FLAG_WEAPON_SWUNG)) $value += BOT_WEAPON_PREFERENCE;
      if ($opening) $value = BotOpeningAttackValue($attackInfo, $value, $playerID);
      $value += $power * $pressure;
      if ($extraFlags & BOT_FLAG_CHARGED) $value += $chargeBonus;
      $nextFlags = BotAttackedFlags($flagsNow | $attackInfo["setFlags"], $attackInfo) | (!empty($attackInfo["cond"]["atk"]) ? BOT_FLAG_DAMAGE_DEALT : 0);
      if (!empty($attackInfo["weaponAttack"]) && ($flagsNow & BOT_FLAG_WEAPON_SWUNG) && !($flagsNow & BOT_FLAG_SWUNG2)) {
        $nextFlags |= BOT_FLAG_SWUNG2;
        if ($dynamoReset) $value += BOT_DYNAMO_RESET_VALUE;
      }
      $fangInfo = [];
      if ($fang) {
        [$fangPower, $markOnHit, $nextFlags, $isDagger] = BotFangAttackEffects($attackInfo, $flagsNow, $nextFlags);
        $power += $fangPower;
        $value += $fangPower;
        if ($isDagger && !$startOnline && ($flagsNow & BOT_FLAG_ONLINE) && $attackInfo["cost"] > 0) $value += 1.0;
        $fangInfo = ["linkPower" => $power, "visiblePower" => $power, "visibleMark" => $markOnHit, "markOnHit" => $markOnHit, "draw" => $draws, "dagger" => $isDagger, "resolved" => false];
      }
      $chain = $fangInfo + $attackInfo + ["ga" => $goAgain, "hpower" => $power, "pumped" => $power > $attackInfo["power"] || !empty($attackInfo["chargedPower"]) || !empty($attackInfo["pumpedBase"])];
      $hitFlags = 0;
      if (!empty($attackInfo["hitUnlock"]) && !($flagsNow & BOT_FLAG_WEAPON_HIT)) $hitFlags |= BOT_FLAG_WEAPON_HIT;
      if (!empty($attackInfo["bolters"]) && !$goAgain && !$gaOnHit && !($flagsNow & BOT_FLAG_BOLTERS_USED)) {
        $gaOnHit = true;
        $hitFlags |= BOT_FLAG_BOLTERS_USED;
      }
      if ($hitFlags || ($gaOnHit && !$goAgain)) {
        $hitChance = BotHitChance($power, $onHit + (($hitFlags & BOT_FLAG_WEAPON_HIT) ? $attackInfo["power"] : 0.0), $profile);
        $hitAp = $ap - 1 + ($goAgain || $gaOnHit ? 1 : 0);
        $consider($moveKey, $value, $power, $nextMask, $nextWeaponMask, $hitAp, ["gaHit" => $gaOnHit] + $chain, $remaining, $nextFlags | $hitFlags,
          [$hitChance, $ap - 1 + ($goAgain ? 1 : 0), $chain, $nextFlags]);
        return;
      }
      $chance = null;
      if (!$goAgain && !empty($attackInfo["cond"]["goh"])) $chance = BotHitChance($power, $onHit, $profile);
      else if (!$goAgain && isset($attackInfo["cond"]["gop"])) $chance = floatval($attackInfo["cond"]["gop"]);
      else if (!$goAgain && ($conditional = BotConditionalGoAgainChance($attackInfo, $flagsNow)) > 0) $chance = $conditional;
      if ($chance !== null) {
        $consider($moveKey, $value, $power, $nextMask, $nextWeaponMask, $ap, ["ga" => true] + $chain, $remaining, $nextFlags, [$chance, $ap - 1, $chain]);
        return;
      }
      $consider($moveKey, $value, $power, $nextMask, $nextWeaponMask, $ap - 1 + ($goAgain ? 1 : 0), $chain, $remaining, $nextFlags);
    };

    for ($index = 0; $index < $count; ++$index) {
      if ($mask & (1 << $index)) continue;
      $item = $items[$index];
      if (isset($item["twin"]) && ($mask & (1 << $item["twin"]))) continue;
      if ($open && $item["kind"] != "attack-reaction" && $item["kind"] != "instant" && $item["kind"] != "fealtyToken") continue;
      if ($item["needFlags"] > 0 && !$flagsMet($flags, $item["needFlags"])) continue;
      if (!empty($item["firstAction"]) && (($mask & $actionMask) || ($flags & BOT_FLAG_WEAPON_SWUNG))) continue;
      if (($flags & BOT_FLAG_OATH_LOCK) && !($flags & (BOT_FLAG_FEALTY_USED | BOT_FLAG_BRANDED)) && $item["kind"] == "attack" && empty($item["dracAttack"]) && $item["inHand"]) continue;
      if (isset($item["graveFlame"]) && BotCounter($flags, BOT_FAI_RET_SHIFT) <= $item["graveFlame"]) continue;
      if (isset($item["deckFlame"]) && BotCounter($flags, BOT_FAI_TUT_SHIFT) <= $item["deckFlame"]) continue;
      $nextMask = $mask | (1 << $index);
      $moveKey = "c" . $index;
      $isPump = $item["pump"] > 0 || $item["pumpGoAgain"];
      if ($hala && !empty($item["sharpen"])) {
        if ($item["kind"] != "action" || $ap < 1) continue;
        $nextAp = $ap - 1 + ($item["goAgain"] ? 1 : 0);
        $base = BotPlayedFlags($flags, $item) | ($item["setFlags"] & ~BOT_FLAG_FLURRY);
        $plain = BotHalaCounters(BotHalaSharpen($base, $item["sharpen"]));
        $variants = [[$nextMask, 0, 0.0]];
        if ($rereIndex >= 0 && !($mask & (1 << $rereIndex))) $variants[] = [$nextMask | (1 << $rereIndex), 1, -0.75 * $rereDefense];
        foreach ($variants as [$variantMask, $extra, $variantValue]) {
          $nextFlags = BotHalaSharpen($base, $item["sharpen"] + $extra);
          $after = BotHalaCounters($nextFlags);
          if ($extra > 0 && !BotHalaRereUseful($item, $plain, $after, $rereDefense)) continue;
          if (isset($item["flurryAt"]) && $after >= $item["flurryAt"]) $nextFlags |= BOT_FLAG_FLURRY;
          if (isset($item["creditAt"]) && $after >= $item["creditAt"]) $nextFlags = BotWithCredit($nextFlags, BotCredit($nextFlags) + 1);
          if (isset($item["honedAt"]) && $after >= $item["honedAt"]) $variantValue += $item["honedValue"] ?? 0.0;
          $consider($moveKey, $variantValue, 0.0, $variantMask, $weaponMask, $nextAp, null, $actionPending($pending, $flags, $nextFlags), $nextFlags);
        }
      } else if ($hala && (!empty($item["beckon"]) || !empty($item["ole"]))) {
        if ($chain === null || !empty($chain["resolved"]) || ($chain["id"] ?? "") != "zenith_blade" || empty($chain["weaponAttack"])) continue;
        $played = BotPlayedFlags($flags, $item);
        if (!empty($item["ole"])) {
          if (BotHalaCounters($flags) < 1 || $chain["ga"]) continue;
          $flurryValue = ($flags & BOT_FLAG_FLURRY) && $flurryCopy >= 0 && !($weaponMask & (1 << $flurryCopy)) ? 0.0 : BOT_HALA_FLURRY_KEEP;
          $nextChain = ["hpower" => ($chain["hpower"] ?? $chain["power"]) - 1] + $chain;
          $consider($moveKey, BOT_DRAW_VALUE + $flurryValue - 1.0, -1.0, $nextMask, $weaponMask, $ap, $nextChain, $pending, BotHalaWithCounters($played, BotHalaCounters($flags) - 1) | BOT_FLAG_FLURRY);
          continue;
        }
        $hit = BotHitChance($chain["hpower"] ?? $chain["power"], 0.0, $profile);
        $hitFlags = BotHalaSharpen($played, 1);
        $free = 0.0;
        if (BotHalaCounters($hitFlags) >= 3) {
          $free = $zenithBase + BotHalaCounters($hitFlags);
          if (!($hitFlags & BOT_FLAG_SWUNG2)) {
            $hitFlags |= BOT_FLAG_SWUNG2;
            if ($dynamoReset) $free += BOT_DYNAMO_RESET_VALUE;
          }
        }
        $onHit = $search($nextMask, $weaponMask, $ap, $chain, $pending, $hitFlags, $depth + 1);
        $onMiss = $search($nextMask, $weaponMask, $ap, $chain, $pending, $played, $depth + 1);
        if ($onHit[0] === -INF || $onMiss[0] === -INF) continue;
        $expect = [];
        for ($k = 0; $k < 4; ++$k) $expect[$k] = $hit * ($onHit[$k] ?? 0.0) + (1 - $hit) * ($onMiss[$k] ?? 0.0);
        $expect[0] += $hit * $free;
        $expect[1] += $hit * $free;
        if ($depth == 0) $roots[$moveKey] = max($roots[$moveKey] ?? -INF, $expect[0]);
        if ($expect[0] > $best[0]) $best = $expect;
      } else if ($item["kind"] == "scab") {
        if ($ap < 1) continue;
        $expect = [0.0, 0.0, 0.0, 0.0];
        foreach ([[1 / 6, -1], [1 / 3, 0], [1 / 3, 1], [1 / 6, 2]] as [$chance, $delta]) {
          $outcome = $search($nextMask, $weaponMask, $ap + $delta, null, $pending, $flags, $depth + 1);
          if ($outcome[0] === -INF) continue 2;
          for ($k = 0; $k < 4; ++$k) $expect[$k] += $chance * ($outcome[$k] ?? 0.0);
        }
        if ($depth == 0) $roots[$moveKey] = max($roots[$moveKey] ?? -INF, $expect[0]);
        if ($expect[0] > $best[0]) $best = $expect;
      } else if ($item["kind"] == "faiHero") {
        if (BotCounter($flags, BOT_FAI_RET_SHIFT) >= $graveFlames) continue;
        if (!$faiFree && BotCounter($flags, BOT_DRAC_SHIFT) < 2) continue;
        $consider($moveKey, 0.0, 0.0, $nextMask, $weaponMask, $ap, $chain, $pending,
          BotWithCredit(BotCounterAdd($flags, BOT_FAI_RET_SHIFT), BotCredit($flags) + min(3, BotCounter($flags, BOT_DRAC_SHIFT))));
      } else if (!empty($item["rake"])) {
        if ($flags & BOT_FLAG_RAKE) continue;
        $gain = !$opening && $chain !== null && empty($chain["resolved"]) && BotIsDracAttack($chain, $flags) ? 1.0 : 0.0;
        $consider($moveKey, $gain, $gain, $nextMask, $weaponMask, $ap, $chain, $pending, BotPlayedFlags($flags, $item) | $item["setFlags"]);
      } else if ($item["kind"] == "fealtyToken") {
        $oathUnlock = ($flags & BOT_FLAG_OATH_LOCK) && !($flags & BOT_FLAG_FEALTY_USED);
        if ((!$oathUnlock && ($flags & (BOT_FLAG_FEALTY_SAFE | BOT_FLAG_NEXT_DRACONIC))) || BotFealtyBits($flags) < 1) continue;
        $consider($moveKey, -BOT_FANG_TOKEN_COST, 0.0, $nextMask, $weaponMask, $ap, $chain, $pending, BotWithFealty($flags, BotFealtyBits($flags) - 1) | BOT_FLAG_NEXT_DRACONIC | BOT_FLAG_FEALTY_USED);
      } else if ($item["kind"] == "plate") {
        $consider($moveKey, -BOT_EDGE_PLATE_COST, 0.0, $nextMask, $weaponMask, $ap, $chain, $pending, BotWithCredit($flags, BotCredit($flags) + 1));
      } else if ($item["kind"] == "banish") {
        $consider($moveKey, $item["bonus"], 0.0, $nextMask, $weaponMask, $ap, $chain, $pending, $flags | $item["setFlags"]);
      } else if ($item["kind"] == "attack" && $ap > 0) {
        $attackInfo = $itemAttacks[$index];
        $attack($attackInfo, $moveKey, $nextMask, $weaponMask);
        if ($item["id"] == "fire_that_burns_within_red") {
          $burns = ["power" => $attackInfo["power"] + 2, "selfCost" => -BOT_DRAW_VALUE] + $attackInfo;
          $fuel = -1;
          foreach ($items as $other => $candidate) {
            if ($other == $index || ($nextMask & (1 << $other)) || $candidate["id"] != "phoenix_flame_red" || $candidate["zone"] == "ARS") continue;
            if (isset($candidate["graveFlame"]) && BotCounter($flags, BOT_FAI_RET_SHIFT) <= $candidate["graveFlame"]) continue;
            if (isset($candidate["deckFlame"]) && BotCounter($flags, BOT_FAI_TUT_SHIFT) <= $candidate["deckFlame"]) continue;
            $fuel = $other;
            break;
          }
          $returned = BotCounter($flags, BOT_FAI_RET_SHIFT);
          if ($fuel >= 0) {
            $attack($burns, $moveKey, $nextMask | (1 << $fuel), $weaponMask);
          } else if ($faiIndex >= 0 && !($mask & (1 << $faiIndex)) && $returned < $graveFlames
            && ($faiFree || BotCounter($flags, BOT_DRAC_SHIFT) + (BotIsDracAttack($attackInfo, $flags) ? 1 : 0) >= 2)) {
            $credit = min(3, BotCounter($flags, BOT_DRAC_SHIFT) + (BotIsDracAttack($attackInfo, $flags) ? 1 : 0));
            $attack($burns, $moveKey, $nextMask | (1 << $faiIndex) | (1 << ($graveFlameStart + $returned)), $weaponMask, 0,
              BotWithCredit(BotCounterAdd($flags, BOT_FAI_RET_SHIFT), BotCredit($flags) + $credit));
          }
        }
        if ($vanguard && $item["id"] == "v_of_the_vanguard_yellow") {
          $used = $usedMask($nextMask);
          $fuels = [];
          foreach ($items as $other => $fuel) {
            if (($used & (1 << $other)) || !$fuel["inHand"] || ($fuel["needFlags"] & BOT_FLAG_CHARGED) || !TalentContains($fuel["id"], "LIGHT", $playerID)) continue;
            $fuels[] = $other;
          }
          usort($fuels, fn($left, $right) => $items[$left]["raw"] <=> $items[$right]["raw"]);
          $fuelMask = 0;
          $yellowSoul = 0;
          foreach (array_slice($fuels, 0, BOT_VANGUARD_MAX_CHARGES) as $charged => $other) {
            $fuelMask |= 1 << $other;
            if ($items[$other]["pitch"] == 2) $yellowSoul = BOT_FLAG_YELLOW_SOUL;
            $charges = $charged + 1;
            $chargedInfo = ["power" => $attackInfo["power"] + $charges, "pumpedBase" => true, "chainPump" => $charges,
              "selfCost" => ($attackInfo["selfCost"] ?? 0) - BOT_VANGUARD_SOUL_VALUE * $charged] + $attackInfo;
            $attack($chargedInfo, $moveKey, $nextMask | $fuelMask, $weaponMask, BOT_FLAG_CHARGED | BOT_FLAG_SOUL | $yellowSoul);
          }
        }
        if (!empty($item["charges"])) {
          $chargedKinds = [];
          $used = $usedMask($nextMask);
          foreach ($items as $other => $fuel) {
            if (($used & (1 << $other)) || !$fuel["inHand"] || ($fuel["needFlags"] & BOT_FLAG_CHARGED)) continue;
            $yellow = $fuel["pitch"] == 2;
            $flurryFuel = $fuel["id"] == "banneret_of_swordsmanship_yellow";
            $chargeKind = $flurryFuel ? "flurry" : ($yellow ? "yellow" : "other");
            if (isset($chargedKinds[$chargeKind])) continue;
            $chargedKinds[$chargeKind] = true;
            $chargedInfo = $attackInfo;
            if ($yellow && !empty($item["yellowChargePower"])) {
              $chargedInfo["power"] += $item["yellowChargePower"];
              $chargedInfo["pumpedBase"] = true;
            }
            $attack($chargedInfo, $moveKey, $nextMask | (1 << $other), $weaponMask, BOT_FLAG_CHARGED | BOT_FLAG_SOUL | ($yellow ? BOT_FLAG_YELLOW_SOUL : 0) | ($flurryFuel ? BOT_FLAG_FLURRY : 0));
          }
        }
      } else if (!$isPump && $item["kind"] == "action" && ($item["bonus"] ?? 0.0) > 0 && $ap > 0) {
        $nextFlags = BotPlayedFlags($flags, $item) | $item["setFlags"];
        $consider($moveKey, $item["bonus"], 0.0, $nextMask, $weaponMask, $ap - 1 + ($item["goAgain"] ? 1 : 0), null, $actionPending($pending, $flags, $nextFlags), $nextFlags);
      } else if ($isPump && ($item["pumpNext"] || $item["kind"] == "action")) {
        if ($item["kind"] == "action" && $ap < 1) continue;
        if ($item["kind"] == "attack-reaction" && ($chain === null || !empty($chain["resolved"]))) continue;
        if (!empty($item["linkGoAgain"]) && !BotPumpApplies($item["pumpTarget"], $chain)) continue;
        $linkGoAgain = !empty($item["linkGoAgain"]) && !$chain["ga"] && empty($chain["gaHit"]);
        $nextAp = $item["kind"] == "action" ? $ap - 1 + ($item["goAgain"] ? 1 : 0) : $ap + ($linkGoAgain ? 1 : 0);
        $nextPending = $pending;
        $nextPending[] = ["key" => $moveKey, "power" => $item["pump"], "target" => $item["pumpTarget"], "goAgain" => $item["pumpGoAgain"], "draw" => ($item["fang"] ?? "") == "draw", "gaOnHit" => !empty($item["gaOnHit"])];
        $nextFlags = BotPlayedFlags($flags, $item) | $item["setFlags"];
        if (!empty($item["beam"]) && !($flags & BOT_FLAG_SOUL)) $nextFlags |= BOT_FLAG_CHARGED | BOT_FLAG_SOUL;
        $nextChain = $item["kind"] == "action" ? null : ($linkGoAgain ? ["ga" => true] + $chain : $chain);
        $consider($moveKey, $item["bonus"] ?? 0.0, 0.0, $nextMask, $weaponMask, $nextAp, $nextChain, $actionPending($nextPending, $flags, $nextFlags, $item["kind"] == "action"), $nextFlags);
      } else if ($item["kind"] == "instant" && ($item["setFlags"] & BOT_FLAG_PHOENIX_WAR)) {
        if ($flags & BOT_FLAG_PHOENIX_WAR) continue;
        $fuel = -1;
        foreach ($items as $other => $candidate) {
          if ($other == $index || ($nextMask & (1 << $other)) || $candidate["id"] != "phoenix_flame_red" || empty($candidate["inHand"])) continue;
          $fuel = $other;
          break;
        }
        if ($fuel < 0) continue;
        $consider($moveKey, $item["bonus"], 0.0, $nextMask | (1 << $fuel), $weaponMask, $ap, $chain, $pending, BotPlayedFlags($flags, $item) | $item["setFlags"]);
      } else if ($fang && $item["kind"] == "instant" && !$isPump && (($item["bonus"] ?? 0.0) > 0 || ($item["fang"] ?? "") == "fealty") && ($chain === null || !empty($chain["resolved"]))) {
        foreach (BotFangReactionMoves($item, [], BotPlayedFlags($flags, $item) | $item["setFlags"]) as [$moveGain, $moveFlags, $moveMark]) {
          $consider($moveKey, ($item["bonus"] ?? 0.0) + $moveGain, 0.0, $nextMask, $weaponMask, $ap, $chain, $pending, $moveFlags);
        }
      } else if (($item["kind"] == "attack-reaction" || $item["kind"] == "instant") && $chain !== null && empty($chain["resolved"])) {
        $playedFlags = BotPlayedFlags($flags, $item) | $item["setFlags"];
        $lwl = $fang && ($item["fang"] ?? "") == "lwl";
        $applies = !$lwl && $isPump && BotPumpApplies($item["pumpTarget"], $chain);
        $veinLink = !empty($item["draconic"]) && $chain["draconicGoAgain"] && !$chain["ga"];
        $fangMoves = $fang ? BotFangReactionMoves($item, $chain, $playedFlags) : [[0.0, $playedFlags, false]];
        $fangUseful = $fang && (($lwl && count($fangMoves) > 0) || ($item["fang"] ?? "") == "fealty" || (($item["fang"] ?? "") == "affirm" && $fangMoves[0][1] != $playedFlags) || (($item["bonus"] ?? 0.0) > 0 && !$isPump));
        if (!$applies && !$veinLink && !$fangUseful) continue;
        $holdMark = false;
        if ($fang && BotFealtyBits($flags) < 2 && !empty($chain["dagger"])) {
          foreach ($weapons as $wIndex => $weapon) {
            if (($weaponMask & (1 << $wIndex)) || !str_contains($weapon["subtype"] ?? "", "dagger") || $weapon["needFlags"] > 0 || isset($weapon["needWeapon"])) continue;
            $swing = $ap + (((($applies && $item["pumpGoAgain"]) || $veinLink) && !$chain["ga"]) ? 1 : 0);
            if ($swing < 1 && !$chain["ga"]) {
              foreach ($items as $other => $otherItem) {
                if ($other == $index || ($nextMask & (1 << $other))) continue;
                if (($otherItem["kind"] == "attack-reaction" || $otherItem["kind"] == "instant") && ((!empty($otherItem["pumpGoAgain"]) && BotPumpApplies($otherItem["pumpTarget"], $chain)) || (!empty($otherItem["draconic"]) && $chain["draconicGoAgain"]))) { $swing = 1; break; }
              }
            }
            if ($swing < 1) continue;
            if ($shortfall($nextMask, $weaponMask | (1 << $wIndex)) > 0) continue;
            $holdMark = true;
            break;
          }
        }
        foreach ($fangMoves as [$moveGain, $moveFlags, $moveMark]) {
          if ($holdMark) $moveMark = false;
          $pumpGain = $applies ? $item["pump"] : 0.0;
          $gain = ($opening ? 0.0 : $pumpGain + $moveGain + ($veinLink ? 1.0 : 0.0)) + ($item["bonus"] ?? 0.0);
          $nextAp = $ap;
          $nextChain = $chain;
          if (($applies && $item["pump"] > 0) || $moveGain > 0) $nextChain["pumped"] = true;
          if ($fang) {
            $nextChain["linkPower"] = ($chain["linkPower"] ?? 0) + $pumpGain + $moveGain;
            if ($moveMark && ($applies || $lwl)) $nextChain["markOnHit"] = true;
          }
          if ((($applies && $item["pumpGoAgain"]) || $veinLink) && !$chain["ga"]) {
            if (empty($chain["gaHit"])) ++$nextAp;
            $nextChain["ga"] = true;
          }
          if (!empty($item["extraSwing"]) && $applies && !empty($chain["weaponAttack"]) && $chain["ga"]) $moveFlags |= BOT_FLAG_EXTRA_SWING;
          if ($hala && $applies) {
            if (!empty($item["display"]) && ($flags & BOT_FLAG_SHARPENED) && ($chain["id"] ?? "") == "zenith_blade") {
              $gain += 1.0;
              $moveFlags = BotHalaWithCounters($moveFlags, BotHalaCounters($moveFlags) + 1);
            }
            if (!empty($item["shine"])) $moveFlags = BotWithCredit($moveFlags, BotCredit($moveFlags) + min(3, BotHalaCounters($flags)));
            $nextChain["hpower"] = ($chain["hpower"] ?? $chain["power"]) + $gain;
          }
          $consider($moveKey, $gain, $gain, $nextMask, $weaponMask, $nextAp, $nextChain, $pending, $moveFlags);
        }
      }
    }
    if ($ap > 0 && !$open) {
      foreach ($weapons as $index => $weapon) {
        if ($weaponMask & (1 << $index)) continue;
        if ($weapon["needFlags"] > 0 && !$flagsMet($flags, $weapon["needFlags"])) continue;
        if (isset($weapon["needWeapon"]) && !($weaponMask & (1 << $weapon["needWeapon"]))) continue;
        $moveKey = "w" . $index;
        $attack($weaponAttacks[$index], $moveKey, $mask, $weaponMask | (1 << $index));
      }
    }
    if ($depth > 0) $memo[$key] = $best;
    return $best;
  };

  $startPending = $context["pending"];
  if (str_starts_with($context["key"], "next") && BotIsStarvo($playerID)
    && BotStarvoRevealReady(array_column(array_filter($cards, fn($card) => $card["zone"] == "HAND"), "id"), $playerID)) $startPending[] = BOT_STARVO_PUMP;
  $result = $search(0, 0, $context["ap"], $context["rootChain"] ?? null, $startPending, $context["flags"], 0);
  if ($result[0] === -INF) $result = [0.0, 0.0, 0.0, 0.0];
  $firstMoves = [];
  foreach ($roots as $moveKey => $value) {
    if ($moveKey == "stop") {
      $firstMoves["stop"] = $value;
    } else if ($moveKey[0] == "w") {
      $weaponKey = "W:" . $weapons[intval(substr($moveKey, 1))]["id"];
      $firstMoves[$weaponKey] = max($firstMoves[$weaponKey] ?? -INF, $value);
    } else {
      $card = $cards[intval(substr($moveKey, 1))];
      $firstMoves[$card["zone"] . ":" . $card["id"]] = max($firstMoves[$card["zone"] . ":" . $card["id"]] ?? -INF, $value);
    }
  }
  if (count($cache) > 512) $cache = [];
  return $cache[$cacheKey] = [
    "value" => $result[0],
    "damage" => $result[1],
    "leftover" => $result[2],
    "swings2" => $result[3] ?? 0.0,
    "first" => $firstMoves,
  ];
}

function BotResponseValue($playerID, $excluded = [])
{
  $cards = [];
  foreach (BotOffensiveHandCards($playerID) as $card) {
    if (!isset($excluded[$card["zone"] . ":" . $card["index"]])) $cards[] = $card;
  }
  return BotSolveHand($cards, $playerID)["value"];
}

function BotOwnedCards($player)
{
  $cards = [];
  $zones = [[GetDeck($player), DeckPieces()], [GetHand($player), 1], [GetArsenal($player), ArsenalPieces()],
    [GetDiscard($player), DiscardPieces()], [GetPitch($player), PitchPieces()], [GetBanish($player), BanishPieces()]];
  foreach ($zones as [$zone, $pieces]) {
    for ($i = 0, $count = count($zone); $i < $count; $i += $pieces) {
      if (($zone[$i] ?? "") !== "") $cards[] = $zone[$i];
    }
  }
  return $cards;
}

function BotDeckStyle($player)
{
  static $cache = [];
  if (isset($cache[$player])) return $cache[$player];
  $total = 0;
  $reactions = 0;
  $attacks = 0;
  $blues = 0;
  $defended = 0;
  $defense = 0;
  foreach (BotOwnedCards($player) as $cardID) {
    ++$total;
    $type = CardType($cardID);
    if ($type == "DR") ++$reactions;
    if ($type == "AA") ++$attacks;
    if (intval(PitchValue($cardID)) == 3) ++$blues;
    $printed = GeneratedBlockValue($cardID);
    if (is_numeric($printed) && intval($printed) >= 0) {
      ++$defended;
      $defense += intval($printed);
    }
  }
  if ($total == 0) return $cache[$player] = ["blockPropensity" => BOT_DEFAULT_BLOCK_PROPENSITY, "cardDefense" => BOT_DEFAULT_CARD_DEFENSE];
  $share = fn($part) => $part / $total;
  $cardDefense = $defended > 0 ? $defense / $defended : BOT_DEFAULT_CARD_DEFENSE;
  $propensity = BOT_DEFAULT_BLOCK_PROPENSITY + 2 * ($share($reactions) - 0.1) + 0.8 * ($share($blues) - 0.35)
    - 0.8 * ($share($attacks) - 0.5) + 0.15 * ($cardDefense - BOT_DEFAULT_CARD_DEFENSE);
  return $cache[$player] = ["blockPropensity" => max(0.0, min(1.0, $propensity)), "cardDefense" => $cardDefense];
}

function BotDefenderProfile($playerID, $nextTurn = false)
{
  static $cache = [];
  $opponent = 3 - $playerID;
  $character = &GetPlayerCharacter($opponent);
  $handCount = count(GetHand($opponent));
  $cacheKey = $playerID . ($nextTurn ? "n" : "c") . $handCount . "|" . GetHealth($opponent) . "|" . implode(" ", $character);
  if (isset($cache[$cacheKey])) return $cache[$cacheKey];
  if (count($cache) > 64) $cache = [];
  if ($nextTurn) $handCount = max($handCount, intval(CharacterIntellect($character[0] ?? "")));
  $armor = 0;
  $pieces = CharacterPieces();
  for ($i = 0, $count = count($character); $i < $count; $i += $pieces) {
    if (intval($character[$i + 1] ?? 0) != 2 || ($character[$i + 6] ?? 0) == 1 || CardType($character[$i]) != "E") continue;
    $armor = max($armor, intval(BlockValue($character[$i], $opponent, "EQUIP", false)) + min(0, intval($character[$i + 4] ?? 0)));
  }
  $life = intval(GetHealth($opponent));
  return $cache[$cacheKey] = ["handCount" => $handCount, "life" => $life, "armor" => $armor, "key" => "$handCount.$life.$armor"] + BotDeckStyle($opponent);
}

function BotHitChance($power, $onHit, $profile)
{
  if ($power <= 0) return BOT_MIN_HIT_CHANCE;
  $fromHand = max(0, $power - $profile["armor"]);
  $cards = intval(ceil($fromHand / max(1, $profile["cardDefense"])));
  if ($cards > $profile["handCount"]) return BOT_MAX_HIT_CHANCE;
  $cardCost = BOT_DRAW_VALUE * (1 - BOT_BLOCKING_DECK_CARD_DISCOUNT * $profile["blockPropensity"]);
  $cost = $cards * $cardCost + ($profile["armor"] > 0 ? BOT_ARMOR_BLOCK_COST : 0);
  $pressure = 1 + max(0, BOT_PRESSURE_LIFE - $profile["life"]) / BOT_PRESSURE_LIFE;
  $margin = ($power + $onHit) * $pressure - $cost - BOT_BLOCK_RESERVE;
  $blocks = $power + $onHit >= $profile["life"] ? 1 : 1 / (1 + exp(-$margin / BOT_BLOCK_SCALE));
  return max(BOT_MIN_HIT_CHANCE, min(BOT_MAX_HIT_CHANCE, 1 - $blocks * BOT_BLOCKER_RELIABILITY ** $cards));
}
