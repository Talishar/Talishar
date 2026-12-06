<?php

const BOT_HEXAGORE_MAX_SELF_DAMAGE = 2;
const BOT_WEAPON_PREFERENCE = 0.25;
const BOT_FLAG_SHARPENED = 1;
const BOT_FLAG_CHARGED = 2;
const BOT_FLAG_WEAPON_SWUNG = 4;
const BOT_FLAG_DISCARDED_SIX = 8;
const BOT_FLAG_BLOOD_DEBT_SUPPRESSED = 16;
const BOT_BANISH_SIX_CHANCE = 0.8;
const BOT_FLAG_FLURRY = 32;
const BOT_FLAG_YELLOW_SOUL = 64;
const BOT_FLAG_SOUL = 128;
const BOT_FLAG_LUMINA = 256;
const BOT_FLAG_LIGHTNING_ATTACK = 512;
const BOT_FLAG_BLOODRUSH = 1024;
const BOT_FLAG_NEVER = 1 << 20;
const BOT_LINK_SHIFT = 12;
const BOT_DRAC_SHIFT = 14;
const BOT_RED_SHIFT = 16;
const BOT_COUNTER_MAX = 3;
const BOT_FLAG_LIGHTNING_PLAYED = 1 << 18;
const BOT_FLAG_LAST_EDGE = 1 << 21;
const BOT_FLAG_LAST_TIGER = 1 << 22;
const BOT_COMBO_FLAGS = BOT_FLAG_LAST_EDGE | BOT_FLAG_LAST_TIGER;
const BOT_FLAG_LAST_ACTION_LIGHTNING = 1 << 11;
const BOT_FLAG_INSTANT_CHAIN = 1 << 19;
const BOT_NAA_SHIFT = 23;
const BOT_FLAG_DAGGER_ATTACKED = 1 << 25;
const BOT_FLAG_DAGGER_HIT = 1 << 26;
const BOT_FLAG_DAMAGE_DEALT = 1 << 27;
const BOT_DAGGER_HIT_CHANCE = 0.7;
const BOT_DAMAGE_DEALT_CHANCE = 0.75;
const BOT_PLAYABLE_MELDS = ["arcane_seeds__life_red" => true, "burn_up__shock_red" => true];
const BOT_HALA_SHIFT = 40;
const BOT_HALA_MASK = 15 << 40;
const BOT_FLAG_PATH = 1 << 44;
const BOT_FLAG_SWUNG2 = 1 << 45;
const BOT_CREDIT_SHIFT = 46;
const BOT_CREDIT_MASK = 7 << 46;
const BOT_FAI_RET_SHIFT = 49;
const BOT_FAI_TUT_SHIFT = 51;
const BOT_FLAG_BRANDED = 1 << 53;
const BOT_FLAG_TENET = 1 << 54;
const BOT_FLAG_RAKE = 1 << 55;
const BOT_FLAG_WEAPON_HIT = 1 << 56;
const BOT_FLAG_EXTRA_SWING = 1 << 57;
const BOT_FLAG_BOLTERS_USED = 1 << 58;
const BOT_FLAG_OATH_LOCK = 1 << 59;
const BOT_FLAG_FEALTY_USED = 1 << 60;
const BOT_FLAG_PHOENIX_WAR = 1 << 61;
const BOT_DAWNBLADE_COUNTER_VALUE = 1.5;
const BOT_SALT_HIT_RATE = 0.6;
const BOT_DAWNBLADE_KEEP_VALUE = 1.0;
const BOT_STROKE_REPRISE_VALUE = 0.75;
const BOT_LEVIA_UTILITY_VALUE = 1.0;
const BOT_CARVE_DOMINATE_VALUE = 1.0;
const BOT_EDGE_PLATE_COST = 0.5;
const BOT_DORINTHEA_ENABLERS = [
  "warriors_valor_red" => 6, "warriors_valor_yellow" => 5, "warriors_valor_blue" => 4, "precision_press_red" => 3, "precision_press_yellow" => 3,
  "precision_press_blue" => 3, "hit_and_run_red" => 2, "hit_and_run_yellow" => 2, "hit_and_run_blue" => 2, "trot_along_blue" => 2, "run_through_red" => 1,
  "run_through_yellow" => 1, "run_through_blue" => 1,
];
const BOT_FAI_ARSENAL = [
  "rise_from_the_ashes_red" => 1.5, "rake_over_the_coals_red" => 3.0, "brand_with_cinderclaw_red" => 0.6, "rising_resentment_red" => 0.5,
  "ronin_renegade_red" => 0.4, "fire_tenet_strike_first_red" => 0.4, "display_loyalty_red" => 0.1, "compounding_anger_red" => -0.6,
  "lava_burst_red" => -0.6, "enflame_the_firebrand_red" => -0.3, "mounting_anger_red" => -0.3, "fire_that_burns_within_red" => -0.3,
  "flamecall_awakening_red" => -0.3, "brand_with_cinderclaw_yellow" => -0.5, "brand_with_cinderclaw_blue" => -1.0, "cinderskin_devotion_blue" => -1.0,
  "lava_vein_loyalty_blue" => -1.0, "hot_on_their_heels_red" => 0.1, "soaring_strike_red" => -0.3, "snatch_red" => -0.4,
  "art_of_the_dragon_fire_red" => -0.6, "salt_the_wound_yellow" => -0.6, "dragon_power_blue" => -1.0,
];
const BOT_HALA_FLURRY_KEEP = 2.0;
const BOT_HALA_HONED_VALUE = 1.0;
const BOT_DYNAMO_RESET_VALUE = 1.0;
const BOT_HALA_LATE_DECK = 25;
const BOT_HALA_ARSENAL_PINS = [
  "toe_the_line_red" => 6.0, "edict_of_steel_red" => 5.0, "fate_foreseen_red" => 3.0, "shelter_from_the_storm_red" => 3.0,
  "sink_below_red" => 3.0, "command_and_conquer_red" => 2.5, "edict_of_steel_yellow" => -5.0, "edict_of_steel_blue" => -5.0,
];
const BOT_GRAVE_LIFE = [
  "fiddlers_green_red" => 3, "fiddlers_green_yellow" => 2, "fiddlers_green_blue" => 1,
  "sirens_of_safe_harbor_red" => 1, "sirens_of_safe_harbor_yellow" => 1, "sirens_of_safe_harbor_blue" => 1,
];

const BOT_AGILITY_SETUP_VALUE = 2.5;
const BOT_MIGHT_SETUP_VALUE = 1.0;
const BOT_SOUL_HARVESTER_VALUE = 8.0;
const BOT_LEVIA_HAND_BANISHERS = ["cleave_the_heavens_red" => 0, "fallen_herald_yellow" => 0, "blood_harvest" => 3, "consuming_lash_yellow" => -1];
const BOT_GRAVE_BANISH_PREFIXES = ["endless_maw_", "writhing_beast_hulk_", "convulsions_from_the_bellows_of_hell_", "boneyard_marauder_", "dread_screamer_", "hungering_slaughterbeast_", "unworldly_bellow_", "shadowrealm_horror_"];

function BotCardFactOverrides()
{
  static $overrides = null;
  if ($overrides !== null) return $overrides;
  $sharpen = fn($power) => ["p" => $power, "pt" => "w:sword", "pn" => 1, "sf" => BOT_FLAG_SHARPENED];
  $overrides = [
    "edict_of_steel_red" => ["sf" => BOT_FLAG_SHARPENED | BOT_FLAG_FLURRY] + $sharpen(1), "edict_of_steel_yellow" => $sharpen(1), "edict_of_steel_blue" => $sharpen(1),
    "sharp_incline_red" => $sharpen(1), "sharp_incline_yellow" => $sharpen(1), "sharp_incline_blue" => $sharpen(1),
    "cut_n_carve_red" => $sharpen(1), "cut_n_carve_yellow" => $sharpen(1), "cut_n_carve_blue" => $sharpen(1),
    "drawn_to_the_blade_yellow" => $sharpen(1),
    "honed_for_honor_blue" => $sharpen(1),
    "brimming_blade_red" => $sharpen(2),
    "swordmasters_path_red" => ["pt" => "w:sword"], "swordmasters_path_yellow" => ["pt" => "w:sword"], "swordmasters_path_blue" => ["pt" => "w:sword"],
    "showdown_red" => ["pt" => "w:sword"], "showdown_yellow" => ["pt" => "w:sword"], "showdown_blue" => ["pt" => "w:sword"],
    "big_blinder_red" => ["pt" => "w:sword"], "big_blinder_yellow" => ["pt" => "w:sword"], "big_blinder_blue" => ["pt" => "w:sword"],
    "point_of_escalation_yellow" => ["p" => 2, "pt" => "w:sword"],
    "beckon_steel_blue" => ["p" => 0],
    "ole_blue" => ["p" => 0],
    "and_again_blue" => ["aw" => 1],
    "wild_ride_red" => ["sf" => BOT_FLAG_DISCARDED_SIX], "wild_ride_yellow" => ["sf" => BOT_FLAG_DISCARDED_SIX],
    "bare_fangs_red" => ["sf" => BOT_FLAG_DISCARDED_SIX], "wrecker_romp_blue" => ["sf" => BOT_FLAG_DISCARDED_SIX],
    "wild_ride_blue" => ["sf" => BOT_FLAG_DISCARDED_SIX], "bare_fangs_yellow" => ["sf" => BOT_FLAG_DISCARDED_SIX], "bare_fangs_blue" => ["sf" => BOT_FLAG_DISCARDED_SIX],
    "beckoning_hunger_red" => ["sf" => BOT_FLAG_BLOOD_DEBT_SUPPRESSED], "dread_screamer_red" => ["sf" => BOT_FLAG_BLOOD_DEBT_SUPPRESSED],
    "endless_maw_red" => ["sf" => BOT_FLAG_BLOOD_DEBT_SUPPRESSED], "feeding_frenzy_red" => ["sf" => BOT_FLAG_BLOOD_DEBT_SUPPRESSED],
    "shadowrealm_horror_red" => ["sf" => BOT_FLAG_BLOOD_DEBT_SUPPRESSED],
    "pull_from_beyond_blue" => ["sf" => BOT_FLAG_BLOOD_DEBT_SUPPRESSED],
    "graveling_growl_red" => ["nf" => BOT_FLAG_BLOOD_DEBT_SUPPRESSED], "graveling_growl_yellow" => ["nf" => BOT_FLAG_BLOOD_DEBT_SUPPRESSED], "graveling_growl_blue" => ["nf" => BOT_FLAG_BLOOD_DEBT_SUPPRESSED],
    "pledge_fealty_red" => ["bv" => 2],
    "felling_swing_red" => ["pt" => "w:axe"], "felling_swing_yellow" => ["pt" => "w:axe"], "felling_swing_blue" => ["pt" => "w:axe"],
    "hit_and_run_red" => ["p" => 0, "pga" => 1, "pt" => "w", "pn" => 1],
    "hit_and_run_yellow" => ["p" => 0, "pga" => 1, "pt" => "w", "pn" => 1],
    "hit_and_run_blue" => ["p" => 0, "pga" => 1, "pt" => "w", "pn" => 1],
    "trot_along_blue" => ["p" => 0, "pga" => 1, "pt" => "w", "pn" => 1],
    "driving_blade_blue" => ["pga" => 1],
    "precision_press_blue" => ["p" => 0.5, "pga" => 1, "pt" => "w:sword", "pn" => 1],
    "run_through_red" => ["p" => 3, "pt" => "w:sword", "pn" => 1], "run_through_yellow" => ["p" => 2, "pt" => "w:sword", "pn" => 1],
    "run_through_blue" => ["p" => 1, "pt" => "w:sword", "pn" => 1],
    "warriors_valor_red" => ["goh" => null], "warriors_valor_yellow" => ["goh" => null], "warriors_valor_blue" => ["goh" => null],
    "shove_off_blue" => ["p" => 1.5, "pt" => "w:sword"],
    "fatal_engagement_red" => ["p" => 2], "fatal_engagement_yellow" => ["p" => 1.6], "fatal_engagement_blue" => ["p" => 1.2],
    "ironsong_response_red" => ["p" => 1.5], "ironsong_response_yellow" => ["p" => 1], "ironsong_response_blue" => ["p" => 0.5],
    "bravery_of_the_blade_red" => ["gf" => BOT_FLAG_CHARGED],
    "beaming_bravado_red" => ["ycp" => 1], "beaming_bravado_yellow" => ["ycp" => 1], "beaming_bravado_blue" => ["ycp" => 1],
    "duty_bound_blitz_red" => ["nf" => BOT_FLAG_YELLOW_SOUL], "duty_bound_blitz_yellow" => ["nf" => BOT_FLAG_YELLOW_SOUL], "duty_bound_blitz_blue" => ["nf" => BOT_FLAG_YELLOW_SOUL],
    "courageous_steelhand_red" => ["nf" => BOT_FLAG_CHARGED], "courageous_steelhand_yellow" => ["nf" => BOT_FLAG_CHARGED], "courageous_steelhand_blue" => ["nf" => BOT_FLAG_CHARGED],
    "lumina_ascension_yellow" => ["p" => 0, "bv" => 0.05, "sf" => BOT_FLAG_LUMINA, "nf" => BOT_FLAG_CHARGED],
    "blessing_of_suraya_yellow" => ["bv" => 1.5], "blessing_of_bellona_yellow" => ["bv" => 1.5],
    "beacon_of_victory_yellow" => ["p" => 1, "pt" => "any", "nf" => BOT_FLAG_SOUL],
    "rites_of_nightfall_blue" => ["bv" => 2.0],
    "arc_lightning_yellow" => ["p" => 0, "pga" => 1, "pt" => "aa", "pn" => 1, "bv" => 1.5],
    "arcane_seeds__life_red" => ["bv" => 2.75],
    "burn_up__shock_red" => ["p" => 4 * BOT_HIT_CHANCE, "pt" => "any", "pn" => 1, "bv" => 1.0],
    "glint_the_quicksilver_blue" => ["pga" => 1, "pt" => "w"],
    "blade_flurry_red" => ["pn" => 0, "bv" => 1.0],
    "ancestral_empowerment_red" => ["bv" => BOT_DRAW_VALUE],
    "provoke_blue" => ["pt" => "w", "bv" => 2.0],
    "throw_dagger_blue" => ["bv" => 1.0],
    "crumble_to_eternity_blue" => ["bv" => 2.0],
    "winters_bite_red" => ["bv" => 1.5], "winters_bite_yellow" => ["bv" => 1.5], "winters_bite_blue" => ["bv" => 1.5],
    "channel_lake_frigid_blue" => ["bv" => 2.0],
    "goremass_summoning_blue" => ["bv" => 4.0, "nf" => BOT_FLAG_BLOOD_DEBT_SUPPRESSED],
    "relentless_pursuit_blue" => ["bv" => 1.5],
  ];
  return $overrides;
}

function BotDiscardSixChance($cardID, $playerID)
{
  $others = 0;
  $six = 0;
  $skipped = false;
  foreach (GetHand($playerID) as $handCard) {
    if ($handCard === "") continue;
    if (!$skipped && $handCard == $cardID) { $skipped = true; continue; }
    ++$others;
    if (intval(PowerValue($handCard, $playerID, "HAND", -1, false, false)) >= 6) ++$six;
  }
  $deck = &GetDeck($playerID);
  $deckCards = 0;
  $deckSix = 0;
  for ($i = 0, $count = count($deck), $pieces = DeckPieces(); $i < $count; $i += $pieces) {
    if ($deck[$i] === "") continue;
    ++$deckCards;
    if (intval(PowerValue($deck[$i], $playerID, "HAND", -1, false, false)) >= 6) ++$deckSix;
  }
  return ($six + ($deckCards > 0 ? $deckSix / $deckCards : 0.0)) / ($others + 1);
}

function BotCounter($flags, $shift)
{
  return ($flags >> $shift) & BOT_COUNTER_MAX;
}

function BotCounterAdd($flags, $shift, $amount = 1)
{
  $value = min(BOT_COUNTER_MAX, BotCounter($flags, $shift) + max(0, intval($amount)));
  return ($flags & ~(BOT_COUNTER_MAX << $shift)) | ($value << $shift);
}

function BotComboSourceFlag($cardID)
{
  return match ($cardID) {
    "edge_of_autumn" => BOT_FLAG_LAST_EDGE,
    "crouching_tiger" => BOT_FLAG_LAST_TIGER,
    default => 0,
  };
}

function BotCardConditions($cardID)
{
  static $cache = [];
  if (isset($cache[$cardID])) return $cache[$cardID];
  $base = preg_replace('/_(red|yellow|blue)$/', '', $cardID);
  return $cache[$cardID] = match ($base) {
    "soulbead_strike", "torrent_of_tempo" => ["goh" => true],
    "lava_vein_loyalty", "cinderskin_devotion", "hot_on_their_heels", "mark_with_magma", "searing_emberblade" => ["ga" => "drac2"],
    "blaze_headlong" => ["ga" => "red2"],
    "scar_for_a_scar", "life_for_a_life", "blow_for_a_blow", "pound_for_pound" => ["ga" => "behind"],
    "star_fall" => ["ga" => "lightning", "lgp" => 1],
    "enflame_the_firebrand" => ["ga" => "drac2", "dp" => [4, 2]],
    "flying_kick" => ["lp" => [2, 2]],
    "lava_burst" => ["lp" => [3, 3]],
    "salt_the_wound" => ["slp" => BOT_SALT_HIT_RATE],
    "art_of_the_dragon_fire" => ["atk" => 2],
    "phoenix_flame" => ["dp" => [2, 1]],
    "dragon_power" => ["dpow" => 3],
    "burning_blade_dance", "demonstrate_devotion", "display_loyalty" => ["ga" => "drac2"],
    "cut_through" => ["ga" => "dagger", "dgp" => 1],
    "second_strike" => ["ga" => "dealt"],
    "current_funnel" => ["ga" => "lastLightning"],
    "flittering_charge" => ["ga" => "instant"],
    "skyzyk", "rush_of_power" => ["gap" => 1],
    "path_of_same_ends" => ["ga" => "always", "atk" => 1],
    "pouncing_qi" => ["combo" => BOT_FLAG_LAST_TIGER, "cp" => 1, "cga" => true],
    "seek_vengeance", "vengeance_never_rests" => ["combo" => BOT_FLAG_LAST_EDGE, "cga" => true],
    default => [],
  };
}

function BotKayoHandPowerBonus($playerID)
{
  $character = &GetPlayerCharacter($playerID);
  $heroID = ShiyanaCharacter($character[0] ?? "");
  return ($heroID == "kayo" || $heroID == "kayo_armed_and_dangerous") && intval($character[1] ?? 0) < 3;
}

function BotIsLookTuff($cardID)
{
  return in_array($cardID, ["look_tuff_red", "chest_puff_red", "bluster_buff_red"], true);
}

function BotConditionalPower($attack, $flags)
{
  $cond = $attack["cond"] ?? [];
  $links = BotCounter($flags, BOT_LINK_SHIFT);
  $bonus = !empty($attack["iraSecond"]) && $links == 1 ? 1 : 0;
  if (isset($cond["lp"]) && $links >= $cond["lp"][0]) $bonus += $cond["lp"][1];
  if (isset($cond["slp"])) $bonus += $cond["slp"] * $links;
  if (isset($cond["sixp"]) && ($flags & BOT_FLAG_BLOOD_DEBT_SUPPRESSED)) $bonus += $cond["sixp"];
  $drac = BotIsDracAttack($attack, $flags);
  if (isset($cond["dp"]) && BotCounter($flags, BOT_DRAC_SHIFT) + ($drac ? 1 : 0) >= $cond["dp"][0]) $bonus += $cond["dp"][1];
  if ($drac) $bonus += (isset($cond["dpow"]) ? $cond["dpow"] : 0) + (($flags & BOT_FLAG_TENET) ? 1 : 0) + (($flags & BOT_FLAG_RAKE) ? 1 : 0);
  if ($drac && ($flags & BOT_FLAG_PHOENIX_WAR) && !empty($attack["isAA"])) $bonus += 1;
  if (isset($cond["combo"]) && ($flags & $cond["combo"])) $bonus += $cond["cp"] ?? 0;
  if (isset($cond["lgp"]) && ($flags & BOT_FLAG_LIGHTNING_PLAYED)) $bonus += $cond["lgp"];
  if (isset($cond["dgp"]) && ($flags & BOT_FLAG_DAGGER_HIT)) $bonus += $cond["dgp"];
  if (BotLuminaWeapon($attack, $flags)) $bonus += 1;
  if (!empty($attack["halaCounters"])) $bonus += BotHalaCounters($flags);
  return $bonus;
}

function BotLuminaWeapon($attack, $flags)
{
  return ($flags & BOT_FLAG_LUMINA) && empty($attack["isAA"]) && CardType($attack["id"] ?? "") == "W";
}

function BotConditionalOnHit($attack, $flags)
{
  return BotLuminaWeapon($attack, $flags) ? BotOnHitFactValue(BotCardFacts("lumina_ascension_yellow")["goh"] ?? null) : 0.0;
}

function BotConditionalGoAgain($attack, $flags)
{
  $cond = $attack["cond"] ?? [];
  if (isset($cond["combo"]) && !empty($cond["cga"]) && ($flags & $cond["combo"])) return true;
  return match ($cond["ga"] ?? "") {
    "drac2" => BotCounter($flags, BOT_DRAC_SHIFT) + (BotIsDracAttack($attack, $flags) ? 1 : 0) >= 2,
    "red2" => BotCounter($flags, BOT_RED_SHIFT) + (!empty($attack["red"]) ? 1 : 0) >= 2,
    "lightning" => ($flags & BOT_FLAG_LIGHTNING_PLAYED) != 0,
    "dagger" => ($flags & BOT_FLAG_DAGGER_HIT) != 0,
    "dealt" => ($flags & BOT_FLAG_DAMAGE_DEALT) != 0,
    "lastLightning" => ($flags & BOT_FLAG_LAST_ACTION_LIGHTNING) != 0,
    "instant" => ($flags & BOT_FLAG_INSTANT_CHAIN) != 0,
    "always" => true,
    default => false,
  };
}

function BotConditionalGoAgainChance($attack, $flags)
{
  return match ($attack["cond"]["ga"] ?? "") {
    "dagger" => ($flags & BOT_FLAG_DAGGER_ATTACKED) ? BOT_DAGGER_HIT_CHANCE : 0.0,
    "dealt" => BotCounter($flags, BOT_LINK_SHIFT) > 0 ? BOT_DAMAGE_DEALT_CHANCE : 0.0,
    default => 0.0,
  };
}

function BotPlayedFlags($flags, $item)
{
  if (!empty($item["red"])) $flags = BotCounterAdd($flags, BOT_RED_SHIFT);
  if (!empty($item["lightning"])) $flags |= BOT_FLAG_LIGHTNING_PLAYED;
  if (!empty($item["draconicCard"])) $flags |= BOT_FLAG_FEALTY_SAFE;
  if (($flags & BOT_FLAG_NEXT_DRACONIC) && empty($item["weaponAttack"])) $flags = ($flags | BOT_FLAG_FEALTY_SAFE) & ~BOT_FLAG_NEXT_DRACONIC;
  $kind = $item["kind"] ?? "";
  if ($kind == "action" || !empty($item["isAA"])) $flags = !empty($item["lightning"]) ? $flags | BOT_FLAG_LAST_ACTION_LIGHTNING : $flags & ~BOT_FLAG_LAST_ACTION_LIGHTNING;
  if ($kind == "action") $flags = BotCounterAdd($flags, BOT_NAA_SHIFT) & ~(BOT_COUNTER_MAX << BOT_DRAC_SHIFT);
  if ($kind == "instant") $flags |= BOT_FLAG_INSTANT_CHAIN;
  $id = $item["id"] ?? "";
  if (str_starts_with($id, "rise_from_the_ashes_")) $flags = BotCounterAdd($flags, BOT_FAI_RET_SHIFT);
  else if ($id == "inflame_red" && !empty($item["inflame"]) && BotCounter($flags, BOT_RED_SHIFT) >= 2) $flags = BotCounterAdd($flags, BOT_FAI_RET_SHIFT);
  else if ($id == "flamecall_awakening_red" && BotCounter($flags, BOT_RED_SHIFT) >= 2) $flags = BotCounterAdd($flags, BOT_FAI_TUT_SHIFT);
  else if (str_starts_with($id, "phoenix_bannerman_") && !empty($item["bannerman"])) $flags = BotCounterAdd($flags, BOT_FAI_TUT_SHIFT);
  else if ($id == "compounding_anger_red") $flags = BotWithCredit($flags, BotCredit($flags) + BotCounter($flags, BOT_DRAC_SHIFT));
  else if ($id == "rake_over_the_coals_red") $flags |= BOT_FLAG_RAKE;
  return $flags;
}

function BotIsDracAttack($attack, $flags)
{
  return !empty($attack["dracAttack"]) || (($flags & BOT_FLAG_BRANDED) && (!empty($attack["isAA"]) || !empty($attack["weaponAttack"])));
}

function BotAttackedFlags($flags, $attack)
{
  $drac = BotIsDracAttack($attack, $flags);
  $flags = BotCounterAdd(BotPlayedFlags($flags, $attack), BOT_LINK_SHIFT) & ~BOT_FLAG_TENET;
  if ($drac) $flags = BotCounterAdd($flags, BOT_DRAC_SHIFT);
  $id = $attack["id"] ?? "";
  if (str_starts_with($id, "fire_tenet_strike_first_") || ($id == "ignite_red" && !empty($attack["ignite"]))) $flags |= BOT_FLAG_TENET;
  else if (str_starts_with($id, "brand_with_cinderclaw_")) $flags |= BOT_FLAG_BRANDED;
  if (empty($attack["isAA"]) && str_contains($attack["subtype"] ?? "", "dagger")) $flags |= BOT_FLAG_DAGGER_ATTACKED;
  return ($flags & ~BOT_COMBO_FLAGS) | BotComboSourceFlag($attack["id"] ?? "");
}

function BotChainStartFlags($playerID)
{
  global $CS_NumAttacks, $CS_NumRedPlayed, $CS_NumLightningPlayed, $ChainLinks, $CS_DamageDealt, $CS_ArcaneDamageDealt, $CS_ActionsPlayed, $CS_NumNonAttackCards;
  global $CCS_NumInstantsPlayedByAttackingPlayer, $CCS_FlickedDamage, $chainLinks, $chainLinkSummary, $mainPlayer;
  $flags = BotCounterAdd(0, BOT_LINK_SHIFT, intval(GetClassState($playerID, $CS_NumAttacks)));
  $flags = BotCounterAdd($flags, BOT_DRAC_SHIFT, NumDraconicChainLinks());
  $flags = BotCounterAdd($flags, BOT_RED_SHIFT, intval(GetClassState($playerID, $CS_NumRedPlayed)));
  if (intval(GetClassState($playerID, $CS_NumLightningPlayed)) > 0) $flags |= BOT_FLAG_LIGHTNING_PLAYED;
  if (isset($ChainLinks) && $ChainLinks->NumLinks() > 0) $flags |= BotComboSourceFlag($ChainLinks->LastLink()->AttackCard()->ID());
  if (intval(GetClassState($playerID, $CS_DamageDealt)) + intval(GetClassState($playerID, $CS_ArcaneDamageDealt)) > 0) $flags |= BOT_FLAG_DAMAGE_DEALT;
  $actions = explode(",", strval(GetClassState($playerID, $CS_ActionsPlayed) ?? "-"));
  $lastAction = end($actions);
  if ($lastAction !== false && $lastAction !== "-" && $lastAction !== "" && TalentContains($lastAction, "LIGHTNING", $playerID)) $flags |= BOT_FLAG_LAST_ACTION_LIGHTNING;
  $flags = BotCounterAdd($flags, BOT_NAA_SHIFT, intval(GetClassState($playerID, $CS_NumNonAttackCards)));
  foreach (["red", "yellow", "blue"] as $color) {
    if (SearchCurrentTurnEffects("brand_with_cinderclaw_$color", $playerID)) $flags |= BOT_FLAG_BRANDED;
    if (SearchCurrentTurnEffects("fire_tenet_strike_first_$color", $playerID)) $flags |= BOT_FLAG_TENET;
  }
  if (SearchCurrentTurnEffects("rake_over_the_coals_red", $playerID)) $flags |= BOT_FLAG_RAKE;
  if (SearchCurrentTurnEffects("ignite_red", $playerID)) $flags |= BOT_FLAG_TENET;
  if (SearchCurrentTurnEffects("art_of_the_phoenix_war_red", $playerID)) $flags |= BOT_FLAG_PHOENIX_WAR;
  if ($mainPlayer == $playerID) {
    if (intval(GetCombatChainState($CCS_NumInstantsPlayedByAttackingPlayer)) > 0) $flags |= BOT_FLAG_INSTANT_CHAIN;
    $pieces = ChainLinkSummaryPieces();
    $daggerHit = intval(GetCombatChainState($CCS_FlickedDamage)) > 0;
    for ($i = 0, $count = is_array($chainLinks) ? count($chainLinks) : 0; $i < $count && !$daggerHit; ++$i) {
      if (SubtypeContains($chainLinks[$i][0], "Dagger") && intval($chainLinkSummary[$i * $pieces] ?? 0) > 0) $daggerHit = true;
    }
    if ($daggerHit) $flags |= BOT_FLAG_DAGGER_HIT;
  }
  return $flags;
}

function BotIsBriar($playerID)
{
  $heroID = BotHeroID($playerID);
  return $heroID == "briar" || $heroID == "briar_warden_of_thorns";
}

function BotIsIra($playerID)
{
  $heroID = BotHeroID($playerID);
  return $heroID == "ira_crimson_haze" || $heroID == "ira_scarlet_revenger";
}

function BotKodachiGoAgain($playerID)
{
  if (SearchCount(SearchPitch($playerID, minCost: 0, maxCost: 0)) > 0) return true;
  foreach (GetHand($playerID) as $cardID) {
    if ($cardID !== "" && intval(PitchValue($cardID)) > 0 && BotNumericCost(CardCost($cardID, "HAND")) == 0 && CardType($cardID) != "W") return true;
  }
  return false;
}

function BotHeroID($playerID)
{
  $character = &GetPlayerCharacter($playerID);
  return $character[0] ?? "";
}

function BotIsFai($playerID)
{
  $heroID = BotHeroID($playerID);
  return $heroID == "fai" || $heroID == "fai_rising_rebellion";
}

function BotHexagoreSelfDamage($playerID)
{
  return max(0, 6 - SearchCount(SearchBanish($playerID, "", "", -1, -1, "", "", true)));
}

function BotWeaponSwingAllowed($weaponID, $playerID)
{
  if ($weaponID != "hexagore_the_death_hydra") return true;
  $selfDamage = BotHexagoreSelfDamage($playerID);
  if ($selfDamage >= intval(GetHealth($playerID))) return false;
  if ($selfDamage <= BOT_HEXAGORE_MAX_SELF_DAMAGE) return true;
  return $selfDamage < intval(GetHealth($playerID)) && 6 >= intval(GetHealth(3 - $playerID));
}

function BotWeaponSolverPower($weaponID, $playerID, $power)
{
  return $weaponID == "raydn_duskbane" ? $power + 3 : $power;
}

function BotHeroWeaponPatch($weapon, $playerID)
{
  $weapon["setFlags"] |= BOT_FLAG_WEAPON_SWUNG;
  if ($weapon["id"] == "raydn_duskbane") {
    $weapon["needFlags"] |= BOT_FLAG_CHARGED;
    $weapon["chargedPower"] = true;
  }
  if ($weapon["id"] == "zenith_blade") $weapon["goAgainFlags"] = BOT_FLAG_SHARPENED;
  if ($weapon["id"] == "zenith_blade" && BotIsHala($playerID)) {
    $weapon["power"] = BotHalaZenithBase($playerID);
    $weapon["halaCounters"] = true;
  }
  if ($weapon["id"] == "scorpio_comet_tail") $weapon["needFlags"] |= BOT_FLAG_LIGHTNING_ATTACK;
  if ($weapon["id"] == "mandible_claw" || $weapon["id"] == "mandible_claw_r") $weapon["goAgainFlags"] = BOT_FLAG_DISCARDED_SIX;
  $weapon["draconicGoAgain"] = BotIsObsidianFireVein($weapon["id"]);
  if ($weapon["id"] == "hexagore_the_death_hydra") $weapon["selfCost"] = BotHexagoreSelfDamage($playerID) <= BOT_HEXAGORE_MAX_SELF_DAMAGE ? 0 : BotHexagoreSelfDamage($playerID);
  if (BotHeroID($playerID) == "fang_dracai_of_blades" && str_contains($weapon["subtype"], "dagger") && BotFealtyCount($playerID) >= 3) $weapon["cost"] = max(0, $weapon["cost"] - 1);
  $weapon["cond"] = BotCardConditions($weapon["id"]);
  $weapon["dracAttack"] = TalentContains($weapon["id"], "DRACONIC", $playerID);
  $weapon["iraSecond"] = BotIsIra($playerID);
  if ($weapon["id"] == "harmonized_kodachi" || $weapon["id"] == "harmonized_kodachi_r") $weapon["goAgain"] = $weapon["goAgain"] || BotKodachiGoAgain($playerID);
  if (isset(BOT_PITCH_BONDS[$weapon["id"]])) $weapon["bond"] = BOT_PITCH_BONDS[$weapon["id"]];
  return $weapon;
}

function BotIsObsidianFireVein($cardID)
{
  return $cardID == "obsidian_fire_vein" || $cardID == "obsidian_fire_vein_r";
}

function BotDraconicVeinBonus($cardID, $playerID)
{
  global $CombatChain, $mainPlayer;
  if ($mainPlayer != $playerID || !$CombatChain->HasCurrentLink()) return 0.0;
  if (!BotIsObsidianFireVein($CombatChain->AttackCard()->ID()) || DoesAttackHaveGoAgain()) return 0.0;
  if (!TalentContains($cardID, "DRACONIC", $playerID)) return 0.0;
  $character = &GetPlayerCharacter($playerID);
  $pieces = CharacterPieces();
  for ($i = 0, $count = count($character); $i < $count; $i += $pieces) {
    if (BotIsObsidianFireVein($character[$i]) && intval($character[$i + 1] ?? 0) == 2 && intval($character[$i + 5] ?? 0) > 0) return 3.0;
  }
  return count(BotOffensiveHandCards($playerID)) > 1 ? 3.0 : 1.0;
}

function BotHeroExtraWeaponSwing($weaponID, $playerID, $currentTurn)
{
  global $CS_AttacksWithWeapon;
  if (BotHeroID($playerID) != "dorinthea") return false;
  return !$currentTurn || intval(GetClassState($playerID, $CS_AttacksWithWeapon)) == 0;
}

function BotRefractionBoltersReady($playerID)
{
  $index = FindCharacterIndex($playerID, "refraction_bolters");
  if ($index == -1) return false;
  $character = &GetPlayerCharacter($playerID);
  return intval($character[$index + 1] ?? 0) == 2;
}

function BotRefractionBoltersPays($playerID)
{
  global $CS_AttacksWithWeapon;
  $resources = &GetResources($playerID);
  $hand = GetHand($playerID);
  $funds = intval($resources[0] ?? 0);
  foreach ($hand as $handIndex => $cardID) $funds += BotHandPitch($playerID, $handIndex, $cardID);
  $weaponSwing = BotHeroID($playerID) == "dorinthea" && intval(GetClassState($playerID, $CS_AttacksWithWeapon)) <= 1;
  if (!$weaponSwing && SearchAurasForCard("flurry", $playerID) !== "") $weaponSwing = true;
  if ($weaponSwing && $funds >= 1) return true;
  foreach ($hand as $handIndex => $cardID) {
    if (!TypeContains($cardID, "A", $playerID) && !TypeContains($cardID, "AA", $playerID)) continue;
    if ($funds - BotHandPitch($playerID, $handIndex, $cardID) >= max(0, intval(CardCost($cardID, "HAND")))) return true;
  }
  return false;
}

function BotWeaponSwingReactionValue($cardID, $player, $attack)
{
  global $CS_AttacksWithWeapon, $CS_HitsWithWeapon;
  $runThrough = str_starts_with($cardID, "run_through_");
  if (!$runThrough && $cardID != "backside_of_the_blade_blue") return null;
  if (!$attack["isWeapon"] || ($runThrough && !str_contains($attack["subtype"], "sword"))) return 0.0;
  $uses = BotCardUses($cardID, $player);
  $power = intval(CachedTotalPower());
  $block = intval(CachedTotalBlock());
  $index = FindCharacterIndex($player, $attack["id"]);
  $character = &GetPlayerCharacter($player);
  $base = $index == -1 ? 0 : max(0, intval(PowerValue($attack["id"], $player, "CHAR", $index, false, false)) + intval($character[$index + 3] ?? 0));
  if ($runThrough) {
    if (DoesAttackHaveGoAgain()) return 0.0;
    $extra = BotExtraActionValue($player, $cardID);
    $heroSwing = BotHeroID($player) == "dorinthea" && intval(GetClassState($player, $CS_AttacksWithWeapon)) <= 1 && intval(GetClassState($player, $CS_HitsWithWeapon)) == 0;
    if ($heroSwing) $extra = max($extra, BOT_HIT_CHANCE * ($base + $uses["pump"]));
    $gained = $extra > 0 ? $extra + $uses["pump"] * BOT_HIT_CHANCE : 0.0;
  } else {
    $gained = max(0, $power + 1 - $block) - max(0, $power - $block);
    if (DoesAttackHaveGoAgain()) $gained += 0.8 * $base;
  }
  if ($gained <= 0) return 0.0;
  $resources = &GetResources($player);
  $cost = max(0, BotEffectiveCost($cardID, "HAND", -1, CardCost($cardID, "HAND")) + intval(SelfCostModifier($cardID, "HAND")));
  $value = $gained - BotHeldCardValue($cardID, $player) - max(0, $cost - intval($resources[0] ?? 0)) * BOT_PITCH_FUNDING_RATE;
  return $value > 0 ? 20 + $value * 10 : 0.0;
}

function BotReactionPumpNow($cardID, $pump)
{
  $base = preg_replace('/_(red|yellow|blue)$/', '', $cardID);
  if ($base != "ironsong_response" && $base != "overpower") return $pump;
  $tier = str_ends_with($cardID, "_red") ? 0 : (str_ends_with($cardID, "_yellow") ? 1 : 2);
  $reprise = function_exists("RepriseActive") && RepriseActive();
  if ($base == "ironsong_response") return $reprise ? 3.0 - $tier : 0.0;
  return $reprise ? 6.0 - $tier : 4.0 - $tier;
}

function BotReactionRepriseBonus($cardID)
{
  if (!str_starts_with($cardID, "stroke_of_foresight_")) return 0.0;
  return function_exists("RepriseActive") && RepriseActive() ? BOT_STROKE_REPRISE_VALUE : 0.0;
}

function BotDorintheaHitUnlockValue($player, $attack, $power, $block, $pump, $cardID)
{
  global $CS_HitsWithWeapon, $CS_AttacksWithWeapon, $actionPoints;
  if (BotHeroID($player) != "dorinthea" || !$attack["isWeapon"]) return 0.0;
  if ($power - $block > 0 || $power + $pump - $block <= 0) return 0.0;
  $index = FindCharacterIndex($player, $attack["id"]);
  if ($index == -1) return 0.0;
  $character = &GetPlayerCharacter($player);
  $counters = intval($character[$index + 3] ?? 0);
  $hits = intval(GetClassState($player, $CS_HitsWithWeapon));
  if ($hits >= 1) return $attack["id"] == "dawnblade" && $hits == 1 ? BOT_DAWNBLADE_COUNTER_VALUE : 0.0;
  $value = $attack["id"] == "dawnblade" ? $counters * BOT_DAWNBLADE_KEEP_VALUE : 0.0;
  $valor = false;
  foreach (["warriors_valor_red", "warriors_valor_yellow", "warriors_valor_blue"] as $valorID) {
    if (SearchCurrentTurnEffects($valorID, $player)) $valor = true;
  }
  $apAfter = DoesAttackHaveGoAgain() || $valor || BotRefractionBoltersReady($player) || intval($actionPoints) > 0;
  if (!$apAfter || intval(GetClassState($player, $CS_AttacksWithWeapon)) > 1) return $value;
  $resources = &GetResources($player);
  $funds = intval($resources[0] ?? 0) - max(0, intval(CardCost($cardID, "HAND")));
  $skipped = false;
  foreach (GetHand($player) as $handIndex => $handCard) {
    if (!$skipped && $handCard == $cardID) {
      $skipped = true;
      continue;
    }
    $funds += BotHandPitch($player, $handIndex, $handCard);
  }
  if ($funds < BotNumericCost(AbilityCost($attack["id"]))) return $value;
  $base = max(0, intval(PowerValue($attack["id"], $player, "CHAR", $index, false, false)) + $counters);
  return $value + BOT_HIT_CHANCE * ($base + ($attack["id"] == "dawnblade" ? BOT_DAWNBLADE_COUNTER_VALUE : 0.0));
}

function BotHeroBacksideSwing($playerID)
{
  $heroID = BotHeroID($playerID);
  return BotIsHalaHero($heroID) || $heroID == "dorinthea";
}

function BotHeroCardPatch($item, $playerID, $context)
{
  $item["draconic"] = ($item["kind"] == "attack-reaction" || $item["kind"] == "instant") && TalentContains($item["id"], "DRACONIC", $playerID);
  $item["cond"] = BotCardConditions($item["id"]);
  if ($item["id"] == "diabolic_offering_blue") {
    $item["cond"]["sixp"] = 6;
    $item["needFlags"] |= BOT_FLAG_BLOOD_DEBT_SUPPRESSED;
  }
  if ($item["id"] == "pull_from_beyond_blue" || $item["id"] == "call_to_the_grave_blue") $item["bonus"] = max($item["bonus"] ?? 0.0, BOT_LEVIA_UTILITY_VALUE);
  if ($item["id"] == "beacon_of_victory_yellow") $item["bonus"] = ($item["bonus"] ?? 0.0) + BotBeaconTutorBonus($item["id"], $playerID, false);
  if (str_starts_with($item["id"], "warriors_valor_")) $item["gaOnHit"] = true;
  if (str_starts_with($item["id"], "run_through_")) $item["linkGoAgain"] = true;
  if ($item["id"] == "backside_of_the_blade_blue") $item["extraSwing"] = true;
  $item["dracAttack"] = $item["kind"] == "attack" && TalentContains($item["id"], "DRACONIC", $playerID);
  if ($item["id"] == "art_of_the_dragon_blood_red" && $item["dracAttack"]) $item["goAgain"] = true;
  if ($item["id"] == "ignite_red") $item["ignite"] = true;
  if ($item["id"] == "inflame_red") $item["inflame"] = true;
  if (str_starts_with($item["id"], "phoenix_bannerman_")) {
    $item["bannerman"] = true;
    if ($item["id"] == "phoenix_bannerman_head_red") $item["bonus"] = max($item["bonus"] ?? 0.0, BOT_DRAW_VALUE);
  }
  if ($item["id"] == "art_of_the_phoenix_war_red" && $item["kind"] == "instant") {
    $item["pump"] = 0.0;
    $item["bonus"] = 2 * BOT_DRAW_VALUE;
    $item["setFlags"] |= BOT_FLAG_PHOENIX_WAR;
  }
  if ($item["id"] == "blood_runs_deep_red" && str_starts_with($context["key"] ?? "", "now")) $item["cost"] = max(0, $item["cost"] - NumDraconicChainLinks());
  if (str_starts_with($item["id"], "lightning_surge_") && $item["zone"] == "ARS") $item["goAgain"] = true;
  if ($item["id"] == "rake_over_the_coals_red") {
    $item["rake"] = true;
    $item["pump"] = 0.0;
  }
  $item["red"] = intval(PitchValue($item["id"])) == 1;
  $item["lightning"] = TalentContains($item["id"], "LIGHTNING", $playerID);
  $item["iraSecond"] = $item["kind"] == "attack" && BotIsIra($playerID);
  if (($item["cond"]["ga"] ?? "") == "behind" && PlayerHasLessHealth($playerID)) $item["goAgain"] = true;
  if (BotIsLookTuff($item["id"])) $item["cost"] += 1;
  if ($item["kind"] == "attack" && BotKayoHandPowerBonus($playerID)) $item["power"] = max(0, $item["power"] - 1);
  if ($item["id"] == "hunt_to_the_ends_of_rathe_red" && CheckMarked(3 - $playerID)) $item["power"] += 2;
  if (BotIsEarthBanishPayoff($item["id"]) && BotEarthBanishReady($playerID)) $item["power"] += 4;
  if ($item["id"] == "overcrowded_blue") $item["power"] += BotAuraTokenNames();
  if ($item["id"] == "lumina_ascension_yellow" && !empty($context["opening"])) $item["bonus"] = 0.0;
  if ($item["id"] == "imposing_visage_blue" && BotVisageTargetInDeck($playerID)) {
    $item["cost"] += BotNumericCost(CardCost(BOT_VISAGE_TARGET, "DECK"));
    $item["bonus"] = floatval(BotCardFacts(BOT_VISAGE_TARGET)["bv"] ?? 0);
  }
  if (str_starts_with($item["id"], "wild_ride_") || str_starts_with($item["id"], "bare_fangs_")) {
    $chance = BotDiscardSixChance($item["id"], $playerID);
    if (str_starts_with($item["id"], "wild_ride_")) $item["cond"]["gop"] = $chance;
    else $item["power"] += 2 * $chance;
  }
  if ($item["kind"] == "attack" && TalentContains($item["id"], "LIGHTNING", $playerID)) $item["setFlags"] |= BOT_FLAG_LIGHTNING_ATTACK;
  $item["brute"] = $item["kind"] == "attack" && ClassContains($item["id"], "BRUTE", $playerID);
  if ($item["id"] == "bloodrush_bellow_yellow") {
    $others = 0;
    $short = 0;
    $skipped = false;
    foreach (GetHand($playerID) as $cardID) {
      if (!$skipped && $cardID == $item["id"]) { $skipped = true; continue; }
      ++$others;
      if (intval(PowerValue($cardID, $playerID, "HAND", -1, false, false)) < 6) ++$short;
    }
    $hits = $others > 0 && $short <= 1;
    $item["pump"] = 0.0;
    $item["goAgain"] = $hits;
    $item["bonus"] = $hits ? BOT_DRAW_VALUE : -BOT_DRAW_VALUE;
    $item["setFlags"] |= BOT_FLAG_BLOODRUSH;
  }
  if ($item["id"] == "hunts_end_red" && BotFealtyCount($playerID) < 3 && !BotIsFang($playerID)) $item["pump"] = 0.0;
  $item["draconicCard"] = $item["kind"] != "weapon" && TalentContains($item["id"], "DRACONIC", $playerID);
  if (BotIsFang($playerID)) $item = BotFangCardPatch($item, $playerID);
  if ($item["id"] == "celestial_cataclysm_yellow" && count(GetSoul($playerID)) < 3) $item["needFlags"] |= BOT_FLAG_NEVER;
  if ($item["kind"] == "attack" && BotGraveBanishCost($item["id"]) > 0) {
    [$oneSix, $twoSix, $threeSix] = BotGraveSixOdds($playerID);
    $base = preg_replace('/_(red|yellow|blue)$/', '', $item["id"]);
    if ($base == "dread_screamer") $item["cond"]["gop"] = $oneSix;
    if ($base == "endless_maw") $item["power"] += 3 * $oneSix;
    if ($base == "shadowrealm_horror") {
      $item["power"] += $oneSix + BOT_HORROR_THREE_SIX_VALUE * $threeSix;
      $item["cond"]["gop"] = $twoSix;
    }
  }
  if ($item["id"] == "roaring_beam_yellow" && BotIsBoltyn($playerID)) {
    $item["pump"] = 1.0;
    $item["pumpNext"] = true;
    $item["pumpTarget"] = "any";
    $item["beam"] = true;
  }
  if ($item["id"] == "oath_of_loyalty_red") {
    $item["firstAction"] = true;
    $item["setFlags"] |= BOT_FLAG_OATH_LOCK;
    if (str_starts_with($context["key"] ?? "", "now") && intval(GetClassState($playerID, "NumActionsPlayed")) > 0) $item["needFlags"] |= BOT_FLAG_NEVER;
  }
  $hala = BotIsHala($playerID);
  if ($hala) $item = BotHalaCardPatch($item, $playerID);
  if (!$hala && ($item["id"] == "edict_of_steel_yellow" || $item["id"] == "edict_of_steel_blue")) {
    $zenith = FindCharacterIndex($playerID, "zenith_blade");
    $character = &GetPlayerCharacter($playerID);
    $counters = $zenith == -1 ? 0 : intval($character[$zenith + 3] ?? 0);
    if ($counters + 1 >= ($item["id"] == "edict_of_steel_yellow" ? 2 : 3)) $item["setFlags"] |= BOT_FLAG_FLURRY;
  }
  $item = BotPitchElementPatch($item, $playerID);
  if (empty(BotCardFacts($item["id"])["aw"])) return $item;
  $index = FindCharacterIndex($playerID, "zenith_blade");
  if ($index == -1) return $item;
  $item["kind"] = "attack";
  $character = &GetPlayerCharacter($playerID);
  $item["power"] = max(0, intval(PowerValue("zenith_blade", $playerID, "CHAR", $index, false, false)) + ($hala ? 0 : intval($character[$index + 3] ?? 0)));
  $item["halaCounters"] = $hala;
  $item["andAgain"] = true;
  $item["goAgain"] = false;
  $item["isAA"] = false;
  $item["subtype"] = "sword";
  $item["needFlags"] |= BOT_FLAG_SHARPENED | BOT_FLAG_WEAPON_SWUNG;
  return $item;
}

function BotHeroStartFlags($playerID)
{
  global $CS_NumCharged, $CS_AttacksWithWeapon, $CS_Num6PowDisc, $CS_Num6PowPutIntoBanish;
  $flags = 0;
  if (intval(GetClassState($playerID, $CS_Num6PowPutIntoBanish)) > 0) $flags |= BOT_FLAG_BLOOD_DEBT_SUPPRESSED;
  if (intval(GetClassState($playerID, $CS_Num6PowDisc)) > 0) $flags |= BOT_FLAG_DISCARDED_SIX;
  if (SearchCurrentTurnEffects("SHARPEN", $playerID)) $flags |= BOT_FLAG_SHARPENED;
  if (intval(GetClassState($playerID, $CS_NumCharged)) > 0) $flags |= BOT_FLAG_CHARGED;
  if (intval(GetClassState($playerID, $CS_AttacksWithWeapon)) > 0) $flags |= BOT_FLAG_WEAPON_SWUNG;
  if (intval(GetClassState($playerID, "NumYellowPutSoul")) > 0) $flags |= BOT_FLAG_YELLOW_SOUL;
  if (SearchCurrentTurnEffects("lumina_ascension_yellow", $playerID)) $flags |= BOT_FLAG_LUMINA;
  if (count(GetSoul($playerID)) > 0) $flags |= BOT_FLAG_SOUL;
  if (BotLightningAttackOnChain($playerID)) $flags |= BOT_FLAG_LIGHTNING_ATTACK;
  if (SearchCurrentTurnEffects("bloodrush_bellow_yellow", $playerID)) $flags |= BOT_FLAG_BLOODRUSH;
  if (SearchCurrentTurnEffects("oath_of_loyalty_red", $playerID)) $flags |= BOT_FLAG_OATH_LOCK;
  if (SearchCurrentTurnEffects("fealty", $playerID)) $flags |= BOT_FLAG_FEALTY_USED;
  if (intval(GetClassState($playerID, $CS_AttacksWithWeapon)) >= 2) $flags |= BOT_FLAG_SWUNG2;
  if (BotIsHala($playerID)) $flags |= BotHalaStartFlags($playerID);
  return $flags | BotChainStartFlags($playerID) | BotHeroNextTurnFlags($playerID, true);
}

function BotLightningAttackOnChain($playerID)
{
  global $ChainLinks;
  if (!isset($ChainLinks)) return false;
  for ($i = 0, $count = $ChainLinks->NumLinks(); $i < $count; ++$i) {
    $attack = $ChainLinks->GetLink($i)->AttackCard();
    if ($attack->StillOnChain() && TalentContains($attack->ID(), "LIGHTNING", $playerID)) return true;
  }
  return false;
}

function BotHeroNextTurnFlags($playerID, $currentTurn = false)
{
  $flags = 0;
  if (SearchAurasForCard("flurry", $playerID) !== "") $flags |= BOT_FLAG_FLURRY;
  if (!$currentTurn && BotIsBoltyn($playerID)) {
    if (count(GetSoul($playerID)) > 0) $flags |= BOT_FLAG_SOUL;
    if (SearchAurasForCard("blessing_of_suraya_yellow", $playerID) !== "" || SearchAurasForCard("blessing_of_bellona_yellow", $playerID) !== "") $flags |= BOT_FLAG_YELLOW_SOUL | BOT_FLAG_SOUL;
  }
  return $flags;
}

function BotIsBoltyn($playerID)
{
  $heroID = BotHeroID($playerID);
  return $heroID == "ser_boltyn_breaker_of_dawn" || $heroID == "boltyn";
}

function BotBeaconTutorBonus($cardID, $playerID, $now)
{
  global $CS_NumCharged;
  if ($cardID != "beacon_of_victory_yellow" || !BotIsBoltyn($playerID)) return 0.0;
  if ($now && intval(GetClassState($playerID, $CS_NumCharged)) <= 0) return 0.0;
  return BOT_BEACON_TUTOR_VALUE;
}

function BotVanguardChargeContext($playerID, $charges, $charged)
{
  $resources = &GetResources($playerID);
  $character = &GetPlayerCharacter($playerID);
  $ap = $charges > 0 && intval($character[1] ?? 0) == 2 ? 1 : 0;
  $context = BotSolverContext($playerID, $ap, max(0, intval($resources[0] ?? 0)), true);
  $context["pending"] = array_values(array_filter($context["pending"], fn($pump) => empty($pump["chain"])));
  if ($charges > 0) {
    $context["pending"][] = ["key" => "van" . $charges, "power" => floatval($charges), "target" => "any", "goAgain" => false, "chain" => true];
    $context["flags"] |= BOT_FLAG_CHARGED | BOT_FLAG_SOUL;
  }
  $context["key"] .= ":vg$charges:" . ($charged ?? "-");
  return $context;
}

function BotVanguardChargeChoice($options, $playerID)
{
  global $CS_NumCharged;
  $charges = CountCurrentTurnEffects("v_of_the_vanguard_yellow", $playerID);
  $hand = &GetHand($playerID);
  $cards = BotOffensiveHandCards($playerID);
  $base = BotSolveHand($cards, $playerID, BotVanguardChargeContext($playerID, $charges, null))["value"];
  $best = null;
  foreach ($options as $option) {
    if (!is_numeric($option) || !isset($hand[intval($option)])) continue;
    $cardID = $hand[intval($option)];
    if (!TalentContains($cardID, "LIGHT", $playerID) || (BotCardUses($cardID, $playerID)["needFlags"] & BOT_FLAG_CHARGED)) continue;
    $rest = array_values(array_filter($cards, fn($card) => !($card["zone"] == "HAND" && intval($card["index"]) == intval($option))));
    $value = BotSolveHand($rest, $playerID, BotVanguardChargeContext($playerID, $charges + 1, $option))["value"] + 1.0
      + ($charges > 0 || intval(GetClassState($playerID, $CS_NumCharged)) > 0 ? BOT_VANGUARD_SOUL_VALUE : BOT_CHARGE_SETUP_VALUE);
    if ($best === null || $value > $best[0]) $best = [$value, strval($option)];
  }
  return $best !== null && $best[0] > $base + 1e-6 ? $best[1] : "PASS";
}

function BotHeroStartPending($playerID, $currentTurn)
{
  $pending = [];
  $auras = &GetAuras($playerID);
  $pieces = AuraPieces();
  for ($i = 0, $count = count($auras); $i < $count; $i += $pieces) {
    if ($auras[$i] == "embodiment_of_lightning") {
      $pending[] = ["key" => "embodiment" . $i, "power" => 0.0, "target" => "aa", "goAgain" => true];
    } else if (!$currentTurn && $auras[$i] == "might") {
      $pending[] = ["key" => "might" . $i, "power" => 1.0, "target" => "any", "goAgain" => false];
    } else if (!$currentTurn && $auras[$i] == "agility") {
      $pending[] = ["key" => "agility" . $i, "power" => 0.0, "target" => "any", "goAgain" => true];
    }
  }
  if ($currentTurn) {
    if (SearchCurrentTurnEffects("might", $playerID)) $pending[] = ["key" => "might", "power" => 1.0, "target" => "any", "goAgain" => false];
    if (SearchCurrentTurnEffects("agility", $playerID)) $pending[] = ["key" => "agility", "power" => 0.0, "target" => "any", "goAgain" => true];
    if (BotIsStarvo($playerID) && SearchCurrentTurnEffects("bravo_star_of_the_show", $playerID)) $pending[] = BOT_STARVO_PUMP;
    if (BotIsBoltyn($playerID) && ($vanguard = CountCurrentTurnEffects("v_of_the_vanguard_yellow", $playerID)) > 0) {
      $pending[] = ["key" => "van" . $vanguard, "power" => floatval($vanguard), "target" => "any", "goAgain" => false, "chain" => true];
    }
    $pending = [...$pending, ...BotPlayedPumpPending($playerID)];
    global $CombatChain;
    if (BotIsFai($playerID) && !$CombatChain->HasCurrentLink()) {
      foreach (["red" => 3.0, "yellow" => 2.0, "blue" => 1.0] as $color => $power) {
        if (SearchCurrentTurnEffects("rise_from_the_ashes_$color", $playerID)) $pending[] = ["key" => "rise$color", "power" => $power, "target" => "aa", "goAgain" => false];
      }
    }
  }
  return $pending;
}

const BOT_STARVO_PUMP = ["key" => "starvo", "power" => 2.0, "target" => "c3", "goAgain" => true];

function BotPlayedPumpPending($playerID)
{
  global $currentTurnEffects, $CombatChain;
  if ($CombatChain->HasCurrentLink()) return [];
  $pending = [];
  $pieces = CurrentTurnEffectPieces();
  for ($i = 0, $count = count($currentTurnEffects); $i < $count; $i += $pieces) {
    if (intval($currentTurnEffects[$i + 1]) != intval($playerID) || intval($currentTurnEffects[$i + 2]) != -1) continue;
    $effectID = $currentTurnEffects[$i];
    $cardID = explode("-", $effectID)[0];
    if (in_array($cardID, ["might", "agility", "bravo_star_of_the_show"], true) || str_starts_with($cardID, "rise_from_the_ashes_")) continue;
    $uses = BotCardUses($cardID, $playerID);
    if (empty($uses["pumpNext"]) || ($uses["pump"] <= 0 && empty($uses["pumpGoAgain"]))) continue;
    $pending[] = ["key" => "cte" . $i, "power" => floatval(EffectPowerModifier($effectID)), "target" => $uses["pumpTarget"], "goAgain" => !empty($uses["pumpGoAgain"])];
  }
  return $pending;
}

function BotIsStarvo($playerID)
{
  return BotHeroID($playerID) == "bravo_star_of_the_show";
}

function BotStarvoRevealReady($cardIDs, $playerID)
{
  $elements = [];
  foreach ($cardIDs as $cardID) {
    foreach (["EARTH", "ICE", "LIGHTNING"] as $element) if (TalentContains($cardID, $element, $playerID)) $elements[$element] = true;
  }
  return count($elements) == 3;
}

function BotHeroNextTurnResources($playerID)
{
  return SearchCount(SearchAurasForCard("vigor", $playerID));
}

function BotAbilityUses($kind, $cost, $goAgain, $pump, $pumpTarget, $pumpGoAgain, $setFlags = 0, $needFlags = 0)
{
  return [
    "kind" => $kind, "power" => 0, "defense" => 0, "pitch" => 0, "cost" => $cost, "goAgain" => $goAgain,
    "pump" => floatval($pump), "pumpNext" => true, "pumpTarget" => $pumpTarget, "pumpGoAgain" => $pumpGoAgain,
    "ambush" => false, "arsenalPlay" => false, "alternative" => 0.0, "onHit" => 0.0,
    "setFlags" => $setFlags, "needFlags" => $needFlags, "goAgainFlags" => 0,
  ];
}

function BotHeroAbilityUses($heroID)
{
  return match ($heroID) {
    "scabskin_leathers" => BotAbilityUses("scab", 0, false, 0, "any", false),
    "hala_bladesaint_of_the_vow", "hala" => ["sharpen" => 1] + BotAbilityUses("action", 3, true, 1, "w:sword", false, BOT_FLAG_SHARPENED),
    "aurora_legacy_of_tempest" => BotAbilityUses("instant", 2, false, 0, "aa", true),
    "ser_boltyn_breaker_of_dawn" => ["pumpNext" => false] + BotAbilityUses("attack-reaction", 0, false, 0, "w|pumped", true, 0, BOT_FLAG_SOUL),
    "fai", "fai_rising_rebellion" => BotAbilityUses("faiHero", 3, false, 0, "any", false),
    "edge_laden_plate" => BotAbilityUses("plate", 0, false, 0, "any", false, 0, BOT_FLAG_SHARPENED),
    default => null,
  };
}

function BotHeroSolverSources($playerID, $currentTurn)
{
  return [...BotHeroOwnSolverSources($playerID, $currentTurn), ...BotEquipmentSolverSources($playerID, $currentTurn)];
}

function BotEquipmentSolverSources($playerID, $currentTurn)
{
  global $turn;
  $sources = [];
  $character = &GetPlayerCharacter($playerID);
  $pieces = CharacterPieces();
  for ($i = $pieces, $count = count($character); $i < $count; $i += $pieces) {
    $cardID = $character[$i];
    if (($cardID != "scabskin_leathers" && $cardID != "edge_laden_plate") || intval($character[$i + 1] ?? 0) != 2) continue;
    if ($cardID == "edge_laden_plate" && !BotIsHala($playerID)) continue;
    if ($currentTurn && $cardID != "edge_laden_plate" && !IsPlayable($cardID, $turn[0], "CHAR", $i)) continue;
    $sources[] = ["id" => $cardID, "zone" => "CHAR", "index" => $i];
  }
  return $sources;
}

function BotHeroOwnSolverSources($playerID, $currentTurn)
{
  global $turn;
  $heroID = BotHeroID($playerID);
  if (BotHeroAbilityUses($heroID) === null) return [];
  $character = &GetPlayerCharacter($playerID);
  if ($heroID == "ser_boltyn_breaker_of_dawn") return intval($character[1] ?? 0) == 2 ? array_fill(0, min(3, count(GetSoul($playerID)) + 1), ["id" => $heroID, "zone" => "CHAR", "index" => 0]) : [];
  if ($currentTurn && (intval($character[1] ?? 0) != 2 || !IsPlayable($heroID, $turn[0], "CHAR", 0))) return [];
  if (BotIsHalaHero($heroID) && FindCharacterIndex($playerID, "zenith_blade") == -1) return [];
  if ($heroID == "aurora_legacy_of_tempest" && SearchAurasForCard("lightning_flow", $playerID) === "") return [];
  if (BotIsFai($playerID) && (SearchDiscardForCard($playerID, "phoenix_flame_red") === "" || SearchCurrentTurnEffects("amnesia_red", $playerID))) return [];
  return [["id" => $heroID, "zone" => "CHAR", "index" => 0]];
}

function BotFaiFlames($playerID)
{
  if (!BotIsFai($playerID)) return [0, 0];
  $grave = SearchDiscardForCard($playerID, "phoenix_flame_red");
  $deck = SearchDeckForCard($playerID, "phoenix_flame_red");
  return [$grave === "" ? 0 : min(2, SearchCount($grave)), $deck === "" ? 0 : min(2, SearchCount($deck))];
}

function BotHeroHasSolverSource($cardID, $playerID)
{
  foreach (BotHeroSolverSources($playerID, true) as $source) {
    if ($source["id"] === $cardID) return true;
  }
  return false;
}

function BotRoaringBeamValue($playerID)
{
  global $CS_NumCharged;
  if (count(GetSoul($playerID)) > 0) return 0.0;
  $value = BOT_COURAGE_VALUE + (intval(GetClassState($playerID, $CS_NumCharged)) == 0 ? BOT_BEAM_CHARGE_VALUE : 0.0) - BotHeldCardValue("roaring_beam_yellow", $playerID);
  return $value > 0 ? 20 + $value * 10 : 0.0;
}

function BotBoltynReactionPriority($playerID)
{
  global $mainPlayer, $actionPoints;
  if ($mainPlayer != $playerID || DoesAttackHaveGoAgain() || !HasIncreasedAttack()) return 0.0;
  if (count(GetSoul($playerID)) == 0 || intval($actionPoints) > 0) return 0.0;
  $budget = BotAvailablePitch($playerID);
  foreach (BotOffensiveHandCards($playerID) as $card) {
    if (CardType($card["id"]) != "AA") continue;
    $cost = BotEffectiveCost($card["id"], $card["zone"], $card["index"], CardCost($card["id"], $card["zone"]));
    $pitch = $card["zone"] == "HAND" ? intval(PitchValue($card["id"])) : 0;
    if ($cost <= $budget - $pitch) return 24.0;
  }
  $raydn = FindCharacterIndex($playerID, "raydn_duskbane");
  $character = &GetPlayerCharacter($playerID);
  if ($raydn != -1 && intval($character[$raydn + 1] ?? 0) == 2 && intval($character[$raydn + 5] ?? 0) > 0) return 24.0;
  return 0.0;
}

function BotHeroFlagValues($playerID)
{
  if (!BotIsLevia($playerID)) return [];
  $drain = BotLeviaDrain($playerID);
  return $drain > 0 ? [BOT_FLAG_BLOOD_DEBT_SUPPRESSED => $drain * BOT_BANISH_SIX_CHANCE] : [];
}

function BotLeviaDrain($playerID)
{
  return SearchCount(SearchBanish($playerID, "", "", -1, -1, "", "", true));
}

function BotFealtyCount($playerID)
{
  return SearchCount(SearchAurasForCard("fealty", $playerID));
}

function BotHeroFlurrySwing($weaponID, $playerID)
{
  $heroID = BotHeroID($playerID);
  return ($weaponID == "zenith_blade" && BotIsHalaHero($heroID)) || $heroID == "dorinthea" || ($weaponID == "raydn_duskbane" && BotIsBoltyn($playerID));
}

function BotIsHalaHero($heroID)
{
  return $heroID == "hala_bladesaint_of_the_vow" || $heroID == "hala";
}

function BotIsHala($playerID)
{
  return BotIsHalaHero(BotHeroID($playerID)) && FindCharacterIndex($playerID, "zenith_blade") != -1;
}

function BotShoveOffPump()
{
  global $CombatChain;
  if (!$CombatChain->HasCurrentLink() || !SubtypeContains($CombatChain->AttackCard()->ID(), "Sword")) return 0.0;
  $best = 0;
  for ($i = 1; $i < $CombatChain->NumCardsActiveLink(); ++$i) {
    $cardID = $CombatChain->Card($i, true)->ID();
    if (!TypeContains($cardID, "E")) $best = max($best, intval(BlockValue($cardID)));
  }
  return floatval($best);
}

function BotHalaCounters($flags)
{
  return ($flags >> BOT_HALA_SHIFT) & 15;
}

function BotHalaWithCounters($flags, $count)
{
  $count = max(0, min(15, intval($count)));
  return ($flags & ~BOT_HALA_MASK) | ($count << BOT_HALA_SHIFT);
}

function BotHalaSharpen($flags, $amount)
{
  if ($flags & BOT_FLAG_PATH) {
    ++$amount;
    $flags &= ~BOT_FLAG_PATH;
  }
  return BotHalaWithCounters($flags, BotHalaCounters($flags) + $amount) | BOT_FLAG_SHARPENED;
}

function BotCredit($flags)
{
  return ($flags >> BOT_CREDIT_SHIFT) & 7;
}

function BotWithCredit($flags, $credit)
{
  return ($flags & ~BOT_CREDIT_MASK) | (max(0, min(7, intval($credit))) << BOT_CREDIT_SHIFT);
}

function BotHalaZenithCounters($playerID)
{
  $index = FindCharacterIndex($playerID, "zenith_blade");
  if ($index == -1) return 0;
  $character = &GetPlayerCharacter($playerID);
  return intval($character[$index + 3] ?? 0);
}

function BotHalaZenithBase($playerID)
{
  $index = FindCharacterIndex($playerID, "zenith_blade");
  return $index == -1 ? 0 : max(0, intval(PowerValue("zenith_blade", $playerID, "CHAR", $index, false, false)));
}

function BotHalaPathPending($playerID)
{
  foreach (["red", "yellow", "blue"] as $color) {
    if (SearchCurrentTurnEffects("swordmasters_path_$color-SHARP", $playerID)) return true;
  }
  return false;
}

function BotHalaStartFlags($playerID)
{
  $flags = BotHalaWithCounters(0, BotHalaZenithCounters($playerID));
  if (BotHalaPathPending($playerID)) $flags |= BOT_FLAG_PATH;
  return $flags;
}

function BotRerebraceDefense($playerID)
{
  $index = FindCharacterIndex($playerID, "reverent_rerebrace");
  if ($index == -1) return 0;
  $character = &GetPlayerCharacter($playerID);
  if (intval($character[$index + 1] ?? 0) == 0) return 0;
  return max(0, intval(BlockValue("reverent_rerebrace", $playerID, "EQUIP", false)) + min(0, intval($character[$index + 4] ?? 0)));
}

function BotDynamoDamaged($playerID)
{
  $index = FindCharacterIndex($playerID, "valiant_dynamo");
  if ($index == -1) return false;
  $character = &GetPlayerCharacter($playerID);
  return intval($character[$index + 1] ?? 0) != 0 && intval($character[$index + 4] ?? 0) < 0;
}

function BotGraveLifeGain($cardID)
{
  return BOT_GRAVE_LIFE[$cardID] ?? 0;
}

function BotHalaRereUseful($item, $before, $after, $rereDefense)
{
  foreach (["flurryAt", "honedAt", "creditAt"] as $field) {
    if (isset($item[$field]) && $before < $item[$field] && $after >= $item[$field]) return true;
  }
  return $rereDefense <= 1;
}

function BotHalaCardPatch($item, $playerID)
{
  $id = $item["id"];
  $sharpen = match (true) {
    str_starts_with($id, "edict_of_steel_") => 1,
    str_starts_with($id, "sharp_incline_") => 1,
    str_starts_with($id, "cut_n_carve_") => 1,
    $id == "brimming_blade_red" => 2,
    $id == "honed_for_honor_blue" => 1,
    default => 0,
  };
  if ($sharpen > 0) {
    $item["sharpen"] = $sharpen;
    $item["setFlags"] &= ~BOT_FLAG_FLURRY;
  }
  if (str_starts_with($id, "edict_of_steel_")) $item["flurryAt"] = match ($id) { "edict_of_steel_red" => 1, "edict_of_steel_yellow" => 2, default => 3 };
  $threshold = str_ends_with($id, "_red") ? 1 : (str_ends_with($id, "_yellow") ? 2 : 3);
  if (str_starts_with($id, "sharp_incline_")) $item["creditAt"] = $threshold;
  if (str_starts_with($id, "cut_n_carve_")) {
    $item["honedAt"] = $threshold;
    $item["honedValue"] = BOT_CARVE_DOMINATE_VALUE;
  }
  if ($id == "honed_for_honor_blue") {
    $item["honedAt"] = 3;
    $item["honedValue"] = SearchCount(SearchMultiZone($playerID, "MYDISCARD:type=AR")) > 0 ? BOT_HALA_HONED_VALUE : 0.0;
  }
  if ($id == "beckon_steel_blue") $item["beckon"] = true;
  if ($id == "ole_blue") $item["ole"] = true;
  if (str_starts_with($id, "display_of_craftsmanship_")) $item["display"] = true;
  if (str_starts_with($id, "swordmasters_shine_")) $item["shine"] = true;
  if (str_starts_with($id, "swordmasters_path_")) $item["setFlags"] |= BOT_FLAG_PATH;
  if ($id == "donkey_blue" && count(GetArsenal($playerID)) > 0) $item["needFlags"] |= BOT_FLAG_NEVER;
  return $item;
}

function BotHalaArsenalPin($cardID, $playerID)
{
  if (isset(BOT_HALA_ARSENAL_PINS[$cardID])) return BOT_HALA_ARSENAL_PINS[$cardID];
  if (str_starts_with($cardID, "swordmasters_path_")) {
    $hand = GetHand($playerID);
    return in_array("edict_of_steel_yellow", $hand, true) ? 4.0 : 1.0;
  }
  if ($cardID == "beckon_steel_blue") return count(GetDeck($playerID)) / DeckPieces() <= BOT_HALA_LATE_DECK ? 3.5 : 0.5;
  return 0.0;
}

function BotHalaRerebraceChoice($playerID)
{
  global $CS_ActionsPlayed, $CS_AttacksWithWeapon, $CombatChain;
  $rereDefense = BotRerebraceDefense($playerID);
  $before = BotHalaZenithCounters($playerID) + BotHalaQueuedSharpen();
  $after = $before + 1;
  $thresholds = [];
  $actions = explode(",", strval(GetClassState($playerID, $CS_ActionsPlayed) ?? ""));
  $last = end($actions);
  if ($last == "edict_of_steel_yellow") $thresholds[] = 2;
  if ($last == "edict_of_steel_blue" || $last == "honed_for_honor_blue") $thresholds[] = 3;
  if ($CombatChain->HasCurrentLink() && $CombatChain->AttackCard()->ID() == "zenith_blade" && SearchCurrentTurnEffects("beckon_steel_blue", $playerID)) $thresholds[] = 3;
  foreach (BotOffensiveHandCards($playerID) as $card) {
    if ($card["id"] == "beckon_steel_blue" && $before + 1 < 3 && $after + 1 >= 3) return true;
  }
  foreach ($thresholds as $threshold) if ($before < $threshold && $after >= $threshold) return true;
  $swung = intval(GetClassState($playerID, $CS_AttacksWithWeapon));
  $swingsLeft = max(0, ($swung == 0 ? 1 : 0) + (SearchAurasForCard("flurry", $playerID) !== "" || $last == "edict_of_steel_red" ? 1 : 0));
  $base = BotHalaZenithBase($playerID);
  $life = intval(GetHealth(3 - $playerID));
  if ($swingsLeft > 0 && ($base + $after) * $swingsLeft >= $life && ($base + $before) * $swingsLeft < $life) return true;
  return $rereDefense <= 1 && $swingsLeft >= 2;
}

function BotHalaQueuedSharpen()
{
  global $decisionQueue;
  $pieces = DecisionQueuePieces();
  for ($i = $pieces, $count = count($decisionQueue); $i < $count; $i += $pieces) {
    if ($decisionQueue[$i] == "SETDQVAR" && $decisionQueue[$i + 2] == "num" && $decisionQueue[$i - $pieces] == "PASSPARAMETER") return max(1, intval($decisionQueue[$i - $pieces + 2]));
  }
  return 1;
}

function BotVigorPayKeepsLine($playerID)
{
  global $actionPoints;
  $context = BotCurrentTurnContext($playerID);
  $ap = max(0, intval($actionPoints)) + (DoesAttackHaveGoAgain() ? 1 : 0);
  $cards = BotOffensiveHandCards($playerID);
  $keep = BotSolveHand($cards, $playerID, ["ap" => $ap, "lethalChecked" => true, "key" => $context["key"] . ":vk$ap"] + $context);
  $paid = BotSolveHand($cards, $playerID, ["ap" => $ap, "resources" => max(0, $context["resources"] - 1), "lethalChecked" => true, "key" => $context["key"] . ":vp$ap"] + $context);
  return $paid["value"] + 1.0 >= $keep["value"] - 1e-9;
}

function BotHalaGrainsPay($playerID)
{
  global $actionPoints;
  if (!BotIsHala($playerID)) return false;
  $hand = GetHand($playerID);
  if (count($hand) != 1 || count(GetArsenal($playerID)) == 0) return false;
  if (DoesAttackHaveGoAgain() || intval($actionPoints) > 0) return false;
  $type = CardType($hand[0]);
  return $type != "DR" && $type != "I" && intval(PitchValue($hand[0])) > 0;
}

function BotHalaReactionValue($cardID, $player)
{
  global $CombatChain, $defPlayer;
  if (!BotIsHala($player)) return null;
  if (!in_array($cardID, ["beckon_steel_blue", "ole_blue", "donkey_blue"], true)) return null;
  if (!$CombatChain->HasCurrentLink() || $CombatChain->AttackCard()->ID() != "zenith_blade") return 0.0;
  $power = intval(CachedTotalPower());
  $block = intval(CachedTotalBlock());
  $counters = BotHalaZenithCounters($player);
  if ($cardID == "donkey_blue") {
    if (count(GetArsenal($player)) > 0) return 0.0;
    $value = max(0, $power + 1 - $block) - max(0, $power - $block) - BotHeldCardValue($cardID, $player);
    if ($power - $block < intval(GetHealth($defPlayer)) && $power + 1 - $block >= intval(GetHealth($defPlayer))) $value += 100000;
    return $value > 0 ? 20 + $value * 10 : 0.0;
  }
  if ($cardID == "beckon_steel_blue") {
    if ($power - $block < 1) return 0.0;
    $after = $counters + 1 + (BotHalaPathPending($player) ? 1 : 0);
    if ($after < 3) return 0.0;
    return 20 + (BotHalaZenithBase($player) + $after) * 10;
  }
  $resources = &GetResources($player);
  if ($counters < 1 || DoesAttackHaveGoAgain() || intval($resources[0] ?? 0) < 1) return 0.0;
  if ($power - $block >= intval(GetHealth($defPlayer)) && $power - 1 - $block < intval(GetHealth($defPlayer))) return 0.0;
  return 20 + (BOT_DRAW_VALUE - 1) * 10;
}

function BotToeTheLineNode($player)
{
  global $mainPlayer, $turn;
  if (intval($mainPlayer) == intval($player) || !(BotIsHala($player) || BotHeroID($player) == "dorinthea")) return null;
  $instants = ["toe_the_line_red", "take_the_lead_red"];
  foreach ($instants as $instant) if (SearchCurrentTurnEffects($instant, $player)) return null;
  if (intval(CachedTotalPower()) - intval(CachedTotalBlock()) < 1) return null;
  $restriction = "";
  $arsenal = &GetArsenal($player);
  for ($i = 0, $count = count($arsenal), $pieces = ArsenalPieces(); $i < $count; $i += $pieces) {
    if (in_array($arsenal[$i], $instants, true) && IsPlayable($arsenal[$i], $turn[0], "ARS", $i, $restriction, $player) && BotCanAffordNode($player, $arsenal[$i], "ARS", $i)) return [$arsenal[$i], "Arsenal", $i, 1];
  }
  foreach (GetHand($player) as $index => $cardID) {
    if (in_array($cardID, $instants, true) && IsPlayable($cardID, $turn[0], "HAND", $index, $restriction, $player) && BotCanAffordNode($player, $cardID, "HAND", $index)) return [$cardID, "Hand", $index, 1];
  }
  return null;
}

function BotArcanePolarityNode($player)
{
  global $mainPlayer, $turn, $CS_ArcaneDamageTaken;
  static $tried = [];
  if (intval($mainPlayer) == intval($player) || intval(GetClassState($player, $CS_ArcaneDamageTaken)) <= 0) return null;
  if (!BotExperiment("ap1", $player)) return null;
  $nodes = [];
  $arsenal = &GetArsenal($player);
  for ($i = 0, $count = count($arsenal), $pieces = ArsenalPieces(); $i < $count; $i += $pieces) $nodes[] = [$arsenal[$i], "Arsenal", $i, "ARS"];
  foreach (GetHand($player) as $index => $cardID) $nodes[] = [$cardID, "Hand", $index, "HAND"];
  $restriction = "";
  foreach ($nodes as [$cardID, $zone, $index, $from]) {
    if (!str_starts_with(strval($cardID), "arcane_polarity_")) continue;
    $key = $from . ":" . $index . ":" . $cardID . ":" . count(GetHand($player)) . ":" . GetHealth($player);
    if (isset($tried[$key])) continue;
    if (!IsPlayable($cardID, $turn[0], $from, $index, $restriction, $player) || !BotCanAffordNode($player, $cardID, $from, $index)) continue;
    $tried[$key] = true;
    return [$cardID, $zone, $index, 1];
  }
  return null;
}

const BOT_SOMERSAULT_MIN_COST =["electromagnetic_somersault_red" => 0, "electromagnetic_somersault_yellow" => 1, "electromagnetic_somersault_blue" => 2];

function BotSomersaultInHand($player, $excluded = [])
{
  $best = null;
  foreach (GetHand($player) as $index => $cardID) {
    if (!isset(BOT_SOMERSAULT_MIN_COST[$cardID]) || isset($excluded["HAND:" . $index])) continue;
    if (BotEffectiveCost($cardID, "HAND", $index, CardCost($cardID, "HAND")) > 0) continue;
    if ($best === null || BOT_SOMERSAULT_MIN_COST[$cardID] < $best[1]) $best = [$index, BOT_SOMERSAULT_MIN_COST[$cardID], $cardID];
  }
  return $best;
}

function BotSomersaultReturning($player, $set, $consumed)
{
  $somersault = BotSomersaultInHand($player, $consumed);
  if ($somersault === null) return [];
  $returning = [];
  foreach ($set as $card) {
    if ($card["zone"] != "HAND" || empty($card["isAA"]) || BotNumericCost(CardCost($card["id"])) < $somersault[1]) continue;
    $returning[BotCardKey($card)] = true;
    if (count($returning) == 2) break;
  }
  return count($returning) < 2 ? [] : $returning + ["somersault" => "HAND:" . $somersault[0]];
}

function BotSomersaultNode($player)
{
  global $mainPlayer, $turn, $combatChain;
  if (intval($mainPlayer) == intval($player)) return null;
  $somersault = BotSomersaultInHand($player);
  if ($somersault === null) return null;
  $targets = 0;
  for ($i = CombatChainPieces(), $count = count($combatChain); $i < $count; $i += CombatChainPieces()) {
    if (intval($combatChain[$i + 1] ?? 0) == intval($player) && CardType($combatChain[$i]) == "AA" && BotNumericCost(CardCost($combatChain[$i])) >= $somersault[1]) ++$targets;
  }
  $restriction = "";
  if ($targets < 2 || !IsPlayable($somersault[2], $turn[0], "HAND", $somersault[0], $restriction, $player)) return null;
  return [$somersault[2], "Hand", $somersault[0], 1];
}

function BotSomersaultChoice($options, $player)
{
  global $combatChain;
  foreach ($options as $option) {
    if (!str_starts_with($option, "COMBATCHAINLINK-")) continue;
    $index = intval(substr($option, strlen("COMBATCHAINLINK-")));
    if (intval($combatChain[$index + 1] ?? 0) == intval($player)) return $option;
  }
  return "PASS";
}

function BotSigilEndTurnNode($playerID)
{
  global $turn;
  foreach (GetHand($playerID) as $index => $cardID) {
    if (!str_starts_with($cardID, "sigil_of_solace_")) continue;
    $restriction = "";
    if (IsPlayable($cardID, $turn[0], "HAND", $index, $restriction, $playerID) && BotCanAffordNode($playerID, $cardID, "HAND", $index)) return [$cardID, "Hand", $index, 1];
  }
  return null;
}

function BotCanAffordNode($player, $cardID, $from, $index)
{
  $resources = &GetResources($player);
  $budget = intval($resources[0] ?? 0);
  foreach (GetHand($player) as $handIndex => $handCard) {
    if ($from == "HAND" && $handIndex == $index) continue;
    $budget += BotHandPitch($player, $handIndex, $handCard);
  }
  return BotEffectiveCost($cardID, $from, $index, CardCost($cardID, $from)) <= $budget;
}

function BotArsenalThreatened($player)
{
  global $mainPlayer;
  if (intval($mainPlayer) == intval($player) || count(GetArsenal($player)) == 0) return false;
  $attack = BotAttackInfo();
  if ($attack === null) return false;
  return !empty((BotCardFacts($attack["id"])["oh"] ?? [])["a"]);
}

function BotLeviaSuppressionNeeded($playerID)
{
  global $CS_Num6PowPutIntoBanish;
  if (!BotIsLevia($playerID)) return false;
  if (intval(GetClassState($playerID, $CS_Num6PowPutIntoBanish)) > 0) return false;
  return BotLeviaDrain($playerID) >= 2;
}

function BotLeviaRedeemedNode($playerID, $endOfTurn = false)
{
  global $turn, $CS_Num6PowPutIntoBanish;
  if (!BotIsLevia($playerID)) return null;
  $life = intval(GetHealth($playerID));
  if ($life > 13) return null;
  $suppressed = intval(GetClassState($playerID, $CS_Num6PowPutIntoBanish)) > 0;
  $fatal = !$suppressed && BotLeviaDrain($playerID) >= $life;
  if ($endOfTurn ? (!$fatal && $life >= 8) : (!$fatal || BotLeviaBanisherNode($playerID) !== null)) return null;
  $opponent = 3 - intval($playerID);
  $opponentCards = count(array_filter(GetHand($opponent), fn($c) => $c !== "")) + intdiv(count(GetArsenal($opponent)), ArsenalPieces());
  if (!$endOfTurn && $opponentCards <= 1 && BotSolveHand(BotOffensiveHandCards($playerID), $playerID, BotCurrentTurnContext($playerID))["damage"] >= intval(GetHealth($opponent))) return null;
  $permanents = &GetPermanents($playerID);
  $pieces = PermanentPieces();
  for ($i = 0, $count = count($permanents); $i < $count; $i += $pieces) {
    if ($permanents[$i] != "levia_redeemed" || !IsPlayable("levia_redeemed", $turn[0], "PLAY", $i)) continue;
    if (BotEffectiveCost("levia_redeemed", "PLAY", $i, AbilityCost("levia_redeemed")) > BotAvailablePitch($playerID)) continue;
    return ["levia_redeemed", "Permanent", $i, 1];
  }
  return null;
}

function BotGraveSixOdds($playerID)
{
  static $cache = [];
  $discard = &GetDiscard($playerID);
  $key = $playerID . "|" . md5(implode(" ", $discard));
  if (isset($cache[$key])) return $cache[$key];
  if (count($cache) > 64) $cache = [];
  $cards = 0;
  $six = 0;
  for ($i = 0, $count = count($discard), $pieces = DiscardPieces(); $i < $count; $i += $pieces) {
    if ($discard[$i] === "" || ($discard[$i + 2] ?? "") == "DOWN") continue;
    ++$cards;
    if (intval(PowerValue($discard[$i], $playerID, "GY", -1, false, false)) >= 6) ++$six;
  }
  if ($cards < 3) return $cache[$key] = [0.0, 0.0, 0.0];
  $choose = fn($n, $k) => $k < 0 || $k > $n ? 0 : ($k == 0 ? 1 : ($k == 1 ? $n : ($k == 2 ? $n * ($n - 1) / 2 : $n * ($n - 1) * ($n - 2) / 6)));
  $total = $choose($cards, 3);
  $exact = [];
  for ($k = 0; $k <= 3; ++$k) $exact[$k] = $choose($six, $k) * $choose($cards - $six, 3 - $k) / $total;
  return $cache[$key] = [1 - $exact[0], $exact[2] + $exact[3], $exact[3]];
}

function BotGraveBanishCost($cardID)
{
  foreach (BOT_GRAVE_BANISH_PREFIXES as $prefix) if (str_starts_with($cardID, $prefix)) return 3;
  return 0;
}

function BotIsLeviaFamily($playerID)
{
  return BotIsLevia($playerID) || BotHeroID($playerID) == "blasmophet_levia_consumed";
}

function BotIsLevia($playerID)
{
  $heroID = BotHeroID($playerID);
  return $heroID == "levia_shadowborn_abomination" || $heroID == "levia";
}

function BotWindupSetupValue($cardID, $playerID)
{
  if (str_starts_with($cardID, "agile_windup_")) return SearchAurasForCard("agility", $playerID) === "" ? BOT_AGILITY_SETUP_VALUE : 0.0;
  if (str_starts_with($cardID, "mighty_windup_")) return BOT_MIGHT_SETUP_VALUE;
  return 0.0;
}

function BotHeroBanishTwin($item, $playerID)
{
  if ($item["inHand"] && ($setup = BotWindupSetupValue($item["id"], $playerID)) > 0) {
    return [
      "kind" => "banish", "power" => 0, "defense" => 0, "pitch" => 0, "cost" => BotEffectiveCost($item["id"], "HAND", -1, 0), "goAgain" => false,
      "pump" => 0.0, "pumpNext" => false, "pumpTarget" => "any", "pumpGoAgain" => false, "ambush" => false, "arsenalPlay" => false,
      "alternative" => 0.0, "onHit" => 0.0, "bonus" => $setup, "setFlags" => 0, "needFlags" => 0, "goAgainFlags" => 0,
      "id" => $item["id"], "zone" => "BANISH", "inHand" => false, "held" => 0.0, "raw" => 0.0, "arsenal" => 0.0, "isAA" => false, "subtype" => "",
    ];
  }
  if (!$item["inHand"] || !isset(BOT_LEVIA_HAND_BANISHERS[$item["id"]]) || !BotIsLevia($playerID)) return null;
  $certainty = BotLeviaDrain($playerID) * (1 - BOT_BANISH_SIX_CHANCE);
  return [
    "kind" => "banish", "power" => 0, "defense" => 0, "pitch" => 0, "cost" => BotEffectiveCost($item["id"], "HAND", -1, 0) - BOT_LEVIA_HAND_BANISHERS[$item["id"]], "goAgain" => false,
    "pump" => 0.0, "pumpNext" => false, "pumpTarget" => "any", "pumpGoAgain" => false, "ambush" => false, "arsenalPlay" => false,
    "alternative" => 0.0, "onHit" => 0.0, "bonus" => $certainty, "setFlags" => BOT_FLAG_BLOOD_DEBT_SUPPRESSED, "needFlags" => 0, "goAgainFlags" => 0,
    "id" => $item["id"], "zone" => "BANISH", "inHand" => false, "held" => 0.0, "raw" => 0.0, "arsenal" => 0.0, "isAA" => false, "subtype" => "",
  ];
}

function BotHeroGateCards($playerID)
{
  if (!BotIsLeviaFamily($playerID)) return [];
  $banish = &GetBanish($playerID);
  $unlocked = [];
  if (SearchCurrentTurnEffects("gate_to_iarathael", $playerID)) {
    global $currentTurnEffects;
    $effectPieces = CurrentTurnEffectPieces();
    $uids = [];
    for ($i = 0, $count = count($currentTurnEffects); $i < $count; $i += $effectPieces) {
      if ($currentTurnEffects[$i] != "gate_to_iarathael" || intval($currentTurnEffects[$i + 1] ?? 0) != intval($playerID)) continue;
      foreach (explode(",", strval($currentTurnEffects[$i + 2] ?? "")) as $uid) $uids[$uid] = true;
    }
    for ($index = 0, $count = count($banish); $index < $count; $index += BanishPieces()) {
      if (!isset($uids[strval($banish[$index + 2] ?? "-")])) continue;
      $unlocked[] = ["id" => $banish[$index], "zone" => "GATED", "index" => $index, "power" => 0];
    }
  }
  $gates = SearchCount(SearchAurasForCard("gate_to_iarathael", $playerID));
  if ($gates == 0) return $unlocked;
  $candidates = [];
  foreach (explode(",", SearchBanish($playerID, "", "", -1, -1, "", "", true)) as $index) {
    if ($index === "") continue;
    $cardID = $banish[intval($index)] ?? "";
    $type = CardType($cardID);
    if ($type != "AA" && $type != "A") continue;
    $candidates[$cardID] = ["id" => $cardID, "zone" => "GATE", "index" => intval($index), "power" => intval(PowerValue($cardID, $playerID, "BANISH", -1, false, false))];
  }
  usort($candidates, fn($left, $right) => $right["power"] <=> $left["power"]);
  return [...$unlocked, ...array_slice(array_values($candidates), 0, min($gates, 2))];
}

function BotHeroAllyAttackers($playerID, $currentTurn)
{
  if (!BotIsLeviaFamily($playerID)) return [];
  $attackers = [];
  $allies = &GetAllies($playerID);
  $pieces = AllyPieces();
  for ($i = 0, $count = count($allies); $i < $count; $i += $pieces) {
    if ($allies[$i] != "blasmophet_the_soul_harvester" || ($currentTurn && intval($allies[$i + 1] ?? 0) != 2)) continue;
    $attackers[] = [
      "id" => $allies[$i], "power" => 6, "cost" => 0, "goAgain" => false, "subtype" => "demon", "onHit" => 0.0,
      "setFlags" => 0, "needFlags" => 0, "goAgainFlags" => 0,
    ];
  }
  return $attackers;
}

const BOT_GUARDIAN_BIG_ATTACK = 6;
const BOT_GUARDIAN_BIG_DR_BONUS = 8.0;

function BotHeroHeldBonus($cardID, $playerID)
{
  if ($cardID == "lumina_ascension_yellow" && BotIsBoltyn($playerID) && BotIsOpeningTurnFor($playerID)) return BOT_LUMINA_ARSENAL_BONUS;
  if ($cardID == "arcane_polarity_red" && BotIsFai($playerID)) return 1.5;
  if ($cardID != "doomsday_blue" || !BotIsLeviaFamily($playerID)) return 0.0;
  $allies = &GetAllies($playerID);
  return in_array("blasmophet_the_soul_harvester", $allies, true) ? 0.0 : BOT_SOUL_HARVESTER_VALUE;
}

const BOT_OPENING_GRAVEYARD_VALUE = 1.5;
const BOT_OPENING_RESERVE_VALUE = 2.5;
const BOT_HORROR_THREE_SIX_VALUE = 3.0;
const BOT_COURAGE_VALUE = 1.0;
const BOT_BEAM_CHARGE_VALUE = 2.5;
const BOT_DORINTHEA_REACTION_ARSENAL_BONUS = 1.5;
const BOT_CHARGE_SETUP_VALUE = 2.0;
const BOT_VANGUARD_MAX_CHARGES = 3;
const BOT_VANGUARD_SOUL_VALUE = 0.5;
const BOT_VANGUARD_FUEL_PENALTY = 6.0;
const BOT_BEACON_TUTOR_VALUE = 2.5;
const BOT_BELLOW_ARSENAL_BONUS = 3.0;
const BOT_GUARDIAN_ARSENAL_BONUS = 2.0;
const BOT_GUARDIAN_ARSENAL_MIN_POWER = 4;
const BOT_LUMINA_ARSENAL_BONUS = 10.0;
const BOT_LUMINA_PITCH_PENALTY = 3.0;
const BOT_BOLTYN_ARSENAL = ["saving_grace_yellow" => 1.5, "bolt_of_courage_red" => -1.5, "bolt_of_courage_yellow" => -1.5, "bolt_of_courage_blue" => -1.5];
const BOT_VISAGE_TARGET = "channel_lake_frigid_blue";

function BotIsOpeningTurnFor($playerID)
{
  global $currentTurn, $mainPlayer, $firstPlayer;
  if (!BotIsBoltyn($playerID)) return false;
  return intval($currentTurn) == 0 && intval($mainPlayer) == intval($playerID) && intval($firstPlayer) == intval($playerID);
}

function BotOpeningAttackValue($attack, $value, $playerID)
{
  if (!$attack["isAA"]) return 0.0;
  if (HasDominate($attack["id"])) return $value;
  if ($attack["cost"] >= 3 && BotHeroID($playerID) == "bravo_star_of_the_show" && SearchCurrentTurnEffects("bravo_star_of_the_show", $playerID)) return $value;
  if (BotIsLeviaFamily($playerID) && $attack["power"] >= 6) return BOT_OPENING_GRAVEYARD_VALUE;
  return 0.0;
}

function BotHeroArsenalBonus($cardID, $playerID)
{
  if (BotIsFang($playerID)) return BotFangArsenalBonus($cardID, $playerID);
  if (BotIsFai($playerID)) return BOT_FAI_ARSENAL[$cardID] ?? 0.0;
  if ($cardID == "bloodrush_bellow_yellow" && BotIsLeviaFamily($playerID)) return BOT_BELLOW_ARSENAL_BONUS;
  if (BotIsBoltyn($playerID)) return BOT_BOLTYN_ARSENAL[$cardID] ?? 0.0;
  if (BotHeroID($playerID) == "dorinthea") {
    $opponent = 3 - intval($playerID);
    $guardian = ClassContains(BotHeroID($opponent), "GUARDIAN", $opponent);
    if (CardType($cardID) == ($guardian ? "DR" : "AR")) return BOT_DORINTHEA_REACTION_ARSENAL_BONUS;
  }
  if (ClassContains(BotHeroID($playerID), "GUARDIAN", $playerID)) {
    $type = CardType($cardID);
    if ($type == "DR") return BOT_GUARDIAN_ARSENAL_BONUS;
    if ($type == "AA" && intval(PitchValue($cardID)) == 1) {
      $power = intval(PowerValue($cardID, $playerID, "ARS", -1, false, false));
      if ($power >= BOT_GUARDIAN_ARSENAL_MIN_POWER) return BOT_GUARDIAN_ARSENAL_BONUS + 0.1 * $power;
    }
  }
  return 0.0;
}

function BotIsEarthBanishPayoff($cardID)
{
  return $cardID == "felling_of_the_crown_red" || $cardID == "plow_under_yellow" || str_starts_with($cardID, "strength_of_four_seasons_");
}

function BotEarthBanishReady($playerID)
{
  $banished = SearchCount(SearchMultiZone($playerID, "MYBANISH:talent=EARTH"));
  if ($banished >= 4) return true;
  if ($banished < 2) return false;
  $earth = SearchCount(SearchMultiZone($playerID, "MYDISCARD:talent=EARTH"));
  $actions = SearchCount(SearchMultiZone($playerID, "MYDISCARD:type=A&MYDISCARD:type=AA"));
  return $earth >= 2 && $actions >= 3;
}

const BOT_PITCH_BONDS = [
  "ancient_earth_oak_red" => ["EARTH", 2.0],
  "ice_aged_oak_blue" => ["ICE", 1.5],
  "redwood_hammer" => ["EARTH", 1.0],
];
const BOT_CHANNELS = ["channel_the_skybreaker_yellow" => "EARTH", "channel_lake_frigid_blue" => "ICE", "channel_mount_isen_blue" => "ICE"];
const BOT_CHANNEL_UPKEEP_VALUE = 1.5;
const BOT_CHANNEL_KEEP_VALUES = ["channel_the_skybreaker_yellow" => 2.0, "channel_lake_frigid_blue" => 2.0, "channel_mount_isen_blue" => 1.0];

function BotChannelUpkeep($playerID)
{
  $upkeep = [];
  $auras = GetAuras($playerID);
  for ($i = 0, $n = count($auras); $i < $n; $i += AuraPieces()) {
    $talent = BOT_CHANNELS[$auras[$i]] ?? null;
    if ($talent !== null) $upkeep[] = [$talent, intval($auras[$i + 2] ?? 0) + 1, BOT_CHANNEL_KEEP_VALUES[$auras[$i]]];
  }
  return $upkeep;
}
const BOT_OAKEN_FUSE_VALUE = 3.0;
const BOT_FELLING_EMPTY_HAND_VALUE = 1.5;

function BotPitchElementPatch($item, $playerID)
{
  $item["earth"] = TalentContains($item["id"], "EARTH", $playerID);
  $item["ice"] = TalentContains($item["id"], "ICE", $playerID);
  if (isset(BOT_PITCH_BONDS[$item["id"]])) $item["bond"] = BOT_PITCH_BONDS[$item["id"]];
  if (isset(BOT_CHANNELS[$item["id"]])) $item["channel"] = BOT_CHANNELS[$item["id"]];
  if ($item["id"] == "oaken_old_red") {
    $item["fuse"] = BOT_OAKEN_FUSE_VALUE;
    $item["onHit"] = 0.0;
  }
  if ($item["id"] == "felling_of_the_crown_red" && count(GetHand(3 - intval($playerID))) > 0) $item["emptyHand"] = BOT_FELLING_EMPTY_HAND_VALUE;
  return $item;
}

function BotElementPitchChoice($items, $weapons, $played, $used, $weaponMask, $need, $pitchZone, $upkeep = [])
{
  $bonds = ["EARTH" => [], "ICE" => []];
  $channels = [];
  $fuse = 0.0;
  $emptyHand = 0.0;
  foreach ($items as $index => $item) {
    if (!($played & (1 << $index))) continue;
    if (isset($item["bond"])) $bonds[$item["bond"][0]][] = $item["bond"][1];
    if (isset($item["channel"])) $channels[] = $item["channel"];
    $fuse += $item["fuse"] ?? 0.0;
    $emptyHand += $item["emptyHand"] ?? 0.0;
  }
  foreach ($weapons as $index => $weapon) {
    if (($weaponMask & (1 << $index)) && isset($weapon["bond"])) $bonds[$weapon["bond"][0]][] = $weapon["bond"][1];
  }
  rsort($bonds["EARTH"]);
  rsort($bonds["ICE"]);
  $states = ["0:0:0" => [0.0, 0]];
  foreach ($items as $index => $item) {
    if (($used & (1 << $index)) || !$item["inHand"] || $item["pitch"] == 0) continue;
    $earth = empty($item["earth"]) ? 0 : 1;
    $ice = empty($item["ice"]) ? 0 : 1;
    $loss = $item["held"] + $item["raw"] * BOT_PITCH_TIE_WEIGHT;
    $next = $states;
    foreach ($states as $stateKey => [$stateLoss, $pitchedMask]) {
      [$s, $e, $i] = array_map("intval", explode(":", $stateKey));
      if ($s >= $need) continue;
      $key = min($need, $s + $item["pitch"]) . ":" . min(3, $e + $earth) . ":" . min(3, $i + $ice);
      $total = $stateLoss + $loss;
      if (!isset($next[$key]) || $total < $next[$key][0]) $next[$key] = [$total, $pitchedMask | (1 << $index)];
    }
    $states = $next;
  }
  $best = null;
  foreach ($states as $stateKey => [$stateLoss, $pitchedMask]) {
    [$s, $e, $i] = array_map("intval", explode(":", $stateKey));
    if ($s < $need) continue;
    $count = ["EARTH" => $e, "ICE" => $i];
    foreach ($channels as $talent) if ($count[$talent] + $pitchZone[$talent] < 1) continue 2;
    $bonus = array_sum(array_slice($bonds["EARTH"], 0, $e)) + array_sum(array_slice($bonds["ICE"], 0, $i));
    foreach ($upkeep as [$talent, $required, $keep]) if ($count[$talent] + $pitchZone[$talent] >= $required) $bonus += $keep;
    if ($fuse > 0 || $emptyHand > 0) {
      $kept = 0;
      $keptEarth = false;
      $keptIce = false;
      foreach ($items as $index => $item) {
        if (($used & (1 << $index)) || ($pitchedMask & (1 << $index)) || !$item["inHand"]) continue;
        ++$kept;
        if (!empty($item["earth"])) $keptEarth = true;
        if (!empty($item["ice"])) $keptIce = true;
      }
      if ($keptEarth && $keptIce) $bonus += $fuse;
      if ($kept == 0) $bonus += $emptyHand;
    }
    if ($best === null || $stateLoss - $bonus < $best[0]) $best = [$stateLoss - $bonus, $pitchedMask, $bonus];
  }
  return $best === null ? null : [$best[1], $best[2]];
}

function BotPitchTalentCount($playerID, $talent)
{
  $count = 0;
  $pitch = GetPitch($playerID);
  for ($i = 0, $n = count($pitch); $i < $n; $i += PitchPieces()) {
    if (TalentContains($pitch[$i], $talent, $playerID)) ++$count;
  }
  return $count;
}

function BotChannelPitchNeeds($playerID, $paying = "")
{
  $needs = [];
  $auras = GetAuras($playerID);
  for ($i = 0, $n = count($auras); $i < $n; $i += AuraPieces()) {
    $talent = BOT_CHANNELS[$auras[$i]] ?? null;
    if ($talent !== null) $needs[$talent] = ($needs[$talent] ?? 0) + intval($auras[$i + 2] ?? 0) + 1;
  }
  if (isset(BOT_CHANNELS[$paying])) $needs[BOT_CHANNELS[$paying]] = ($needs[BOT_CHANNELS[$paying]] ?? 0) + 1;
  return $needs;
}

function BotPitchedForCurrentPlayHas($playerID, $talent)
{
  global $CS_AdditionalCosts;
  foreach (explode(",", strval(GetClassState($playerID, $CS_AdditionalCosts))) as $cardID) {
    if ($cardID !== "" && $cardID !== "-" && TalentContains($cardID, $talent, $playerID)) return true;
  }
  return false;
}

function BotPitchSetBonus($playerID, $selected)
{
  global $turn;
  if (($turn[0] ?? "") != "P") return 0.0;
  $paying = strval($turn[3] ?? "");
  $hand = GetHand($playerID);
  $pitched = [];
  foreach ($selected as $index) $pitched[] = $hand[$index] ?? "";
  $count = fn($talent, $cards) => count(array_filter($cards, fn($cardID) => $cardID !== "" && TalentContains($cardID, $talent, $playerID)));
  $bonus = 0.0;
  if (isset(BOT_PITCH_BONDS[$paying])) {
    [$talent, $value] = BOT_PITCH_BONDS[$paying];
    if (!BotPitchedForCurrentPlayHas($playerID, $talent) && $count($talent, $pitched) > 0) $bonus += $value;
  }
  foreach (BotChannelPitchNeeds($playerID, $paying) as $talent => $need) {
    $have = BotPitchTalentCount($playerID, $talent);
    if ($have < $need) $bonus += BOT_CHANNEL_UPKEEP_VALUE * min($need - $have, $count($talent, $pitched));
  }
  if ($paying == "oaken_old_red") {
    $kept = array_values(array_diff_key($hand, array_flip($selected)));
    if ($count("EARTH", $kept) > 0 && $count("ICE", $kept) > 0) $bonus += BOT_OAKEN_FUSE_VALUE;
  }
  $sixPayoff = BotRandomDiscardSixPayoff($paying);
  if ($sixPayoff > 0) {
    $kept = array_values(array_filter(array_diff_key($hand, array_flip($selected)), fn($cardID) => $cardID !== ""));
    $bonus += $sixPayoff * BotKeptSixChance($kept, $playerID, $paying != "bloodrush_bellow_yellow");
  }
  return $bonus;
}

function BotRandomDiscardSixPayoff($cardID)
{
  if ($cardID == "bloodrush_bellow_yellow") return 2 * BOT_DRAW_VALUE + BOT_TYPICAL_ATTACK_POWER;
  if (str_starts_with($cardID, "wild_ride_")) return BOT_TYPICAL_ATTACK_POWER;
  if (str_starts_with($cardID, "bare_fangs_")) return 2.0;
  return 0.0;
}

function BotKeptSixChance($kept, $playerID, $drawsFirst)
{
  $six = 0;
  foreach ($kept as $cardID) if (intval(PowerValue($cardID, $playerID, "HAND", -1, false, false)) >= 6) ++$six;
  if (!$drawsFirst) return count($kept) > 0 ? $six / count($kept) : 0.0;
  $deck = &GetDeck($playerID);
  $deckCards = 0;
  $deckSix = 0;
  for ($i = 0, $n = count($deck), $pieces = DeckPieces(); $i < $n; $i += $pieces) {
    if ($deck[$i] === "") continue;
    ++$deckCards;
    if (intval(PowerValue($deck[$i], $playerID, "HAND", -1, false, false)) >= 6) ++$deckSix;
  }
  return ($six + ($deckCards > 0 ? $deckSix / $deckCards : 0.0)) / (count($kept) + 1);
}

function BotDecomposeSource()
{
  global $decisionQueue;
  $pieces = DecisionQueuePieces();
  for ($i = 0, $count = min(count($decisionQueue), $pieces * 4); $i < $count; $i += $pieces) {
    if ($decisionQueue[$i] == "SPECIFICCARD") return explode("-", strval($decisionQueue[$i + 2]))[0];
  }
  return "";
}

function BotDecomposeWanted($source, $playerID)
{
  $opponent = 3 - intval($playerID);
  $banished = SearchCount(SearchMultiZone($playerID, "MYBANISH:talent=EARTH"));
  if ($source == "FELLINGOFTHECROWN") {
    if (count(GetHand($playerID)) == 0) return count(GetHand($opponent)) > 0 || $banished < 4;
    return $banished < 4 && count(GetHand($opponent)) > 0;
  }
  if ($source == "PLOWUNDER") {
    $mine = count(GetArsenal($playerID)) > 0;
    $theirs = count(GetArsenal($opponent)) > 0;
    if (!$mine) return $theirs || $banished < 4;
    return $theirs && $banished < 4;
  }
  return true;
}

function BotDecomposeChoice($options, $playerID)
{
  if (!BotDecomposeWanted(BotDecomposeSource(), $playerID)) return "PASS";
  [$earth, $actions] = DecomposeCandidates($playerID);
  $cards = array_values(array_filter($options, fn($option) => isset($earth[$option]) || isset($actions[$option])));
  $value = fn($option) => intval(PowerValue(GetMZCard($playerID, $option), $playerID, "GY"));
  usort($cards, fn($left, $right) => $value($left) <=> $value($right));
  $pick = null;
  foreach ($cards as $option) if (isset($actions[$option]) && !isset($earth[$option])) { $pick = $option; break; }
  if ($pick === null) foreach ($cards as $option) if (isset($actions[$option])) { $pick = $option; break; }
  if ($pick === null) return "PASS";
  $chosen = [$pick];
  foreach ($cards as $option) {
    if ($option !== $pick && isset($earth[$option])) $chosen[] = $option;
    if (count($chosen) == 3) return implode(",", $chosen);
  }
  return "PASS";
}

function BotShelterIntent($set = null)
{
  static $intent = false;
  if ($set !== null) $intent = $set;
  return $intent;
}

function BotShelterFuturePrevention($ctx)
{
  return 2.0 * (1 - $ctx["stopProbability"]);
}

function BotVisageTargetInDeck($playerID)
{
  return in_array(BOT_VISAGE_TARGET, GetDeck($playerID), true);
}

function BotAuraTokenNames()
{
  $names = [];
  $pieces = AuraPieces();
  for ($player = 1; $player <= 2; ++$player) {
    $auras = GetAuras($player);
    for ($i = 0, $count = count($auras); $i < $count; $i += $pieces) {
      if (TypeContains($auras[$i], "T") || ($auras[$i + 4] ?? 0) == 1) $names[NameOverride($auras[$i], $player)] = true;
    }
  }
  return count($names);
}

function BotHeroPitchPenalty($cardID, $playerID, $opening)
{
  if ($opening || $cardID != "lumina_ascension_yellow" || !BotIsBoltyn($playerID)) return 0.0;
  return BOT_LUMINA_PITCH_PENALTY;
}

function BotHeroArsenalPin($cardID, $playerID)
{
  if (BotIsHala($playerID)) return BotHalaArsenalPin($cardID, $playerID);
  return $cardID == "lumina_ascension_yellow" && BotIsBoltyn($playerID) ? BOT_LUMINA_ARSENAL_BONUS : 0.0;
}

function BotLeviaKeepsAttacker($cardID, $playerID)
{
  if (!BotIsLeviaFamily($playerID) || ($cardID != "dread_screamer_red" && $cardID != "shadowrealm_horror_red")) return false;
  return BotGraveSixOdds($playerID)[0] > 0;
}

function BotHeroBlockReserved($cardID, $playerID)
{
  if (BotLeviaKeepsAttacker($cardID, $playerID)) return true;  if (BotHeroID($playerID) == "dorinthea") return in_array($cardID, BotDorintheaKeptPair($playerID), true);
  if (BotHeroID($playerID) == "kayo") return $cardID === BotKayoKeptBlue($playerID);
  return $cardID == "lumina_ascension_yellow" && BotIsBoltyn($playerID) && count(GetHand($playerID)) > 1;
}

function BotKayoKeptBlue($playerID)
{
  $blue = null;
  $needsPayment = false;
  foreach (GetHand($playerID) as $cardID) {
    $pitch = intval(PitchValue($cardID));
    if ($pitch == 3 && $blue === null) $blue = $cardID;
    if ($pitch < 3 && CardType($cardID) == "AA") $needsPayment = true;
  }
  return $needsPayment ? $blue : null;
}

function BotDorintheaKeptPair($playerID)
{
  $hand = GetHand($playerID);
  $enabler = null;
  foreach ($hand as $cardID) {
    if (isset(BOT_DORINTHEA_ENABLERS[$cardID]) && ($enabler === null || BOT_DORINTHEA_ENABLERS[$cardID] > BOT_DORINTHEA_ENABLERS[$enabler])) $enabler = $cardID;
  }
  $trick = null;
  $trickValue = -INF;
  $skipped = false;
  foreach ($hand as $cardID) {
    if ($cardID == $enabler && !$skipped) {
      $skipped = true;
      continue;
    }
    $uses = BotCardUses($cardID, $playerID);
    if ($uses["kind"] != "attack-reaction") continue;
    $value = $uses["pump"] - BotNumericCost(CardCost($cardID));
    if ($value > $trickValue) {
      $trickValue = $value;
      $trick = $cardID;
    }
  }
  if ($trick !== null) return $enabler === null ? [$trick] : [$enabler, $trick];
  if ($enabler === null) return [];
  $pump = null;
  $best = 0.0;
  $skipped = false;
  foreach ($hand as $cardID) {
    if ($cardID == $enabler && !$skipped) {
      $skipped = true;
      continue;
    }
    $uses = BotCardUses($cardID, $playerID);
    if (!in_array($uses["kind"], ["action", "attack-reaction"], true) || $uses["pump"] <= $best) continue;
    $best = $uses["pump"];
    $pump = $cardID;
  }
  return $pump === null ? [] : [$enabler, $pump];
}

function BotHeroCardDead($cardID, $playerID)
{
  return $cardID == "celestial_cataclysm_yellow" && count(GetSoul($playerID)) < 3;
}

function BotHeroCardPriority($cardID, $playerID)
{
  if ($cardID == "doomsday_blue" && BotIsLeviaFamily($playerID)) return 60.0;
  if ($cardID == "spirit_of_eirina_yellow") return 0.0;
  if (BotIsFai($playerID)) {
    if ($cardID == "pouncing_paws") return BotFaiTigerPriority($playerID);
    if ($cardID == "arcane_polarity_red") return BotFaiPolarityPriority($playerID);
  }
  return null;
}

function BotFaiPolarityPriority($playerID)
{
  global $CS_ArcaneDamageTaken;
  return intval(GetClassState($playerID, $CS_ArcaneDamageTaken)) > 0 ? 40.0 : 0.0;
}

function BotFaiTigerPriority($playerID)
{
  global $actionPoints;
  if (intval($actionPoints) < 1) return 0.0;
  $plan = BotSolveHand(BotOffensiveHandCards($playerID), $playerID, BotCurrentTurnContext($playerID));
  foreach ($plan["first"] as $key => $value) {
    if ($key != "stop" && $value > ($plan["first"]["stop"] ?? 0.0) + 0.05) return 0.0;
  }
  return intval(GetHealth(3 - $playerID)) <= 6 || intval(GetHealth($playerID)) <= 10 ? 1.0 : 0.0;
}

function BotGateIntent($cardID = null)
{
  static $intent = null;
  if ($cardID !== null) $intent = $cardID === "" ? null : $cardID;
  return $intent;
}

function BotBanishIntent($cardID, $intent = null)
{
  static $intents = [];
  if ($intent !== null) $intents[$cardID] = $intent;
  return $intents[$cardID] ?? null;
}

function BotPendingAbilityTypeCard()
{
  global $decisionQueue;
  return ($decisionQueue[0] ?? "") == "SETABILITYTYPE" ? strval($decisionQueue[2] ?? "") : "";
}

function BotFangLessonsSlotNode($playerID)
{
  global $turn;
  if (!BotIsFang($playerID)) return null;
  $arsenal = &GetArsenal($playerID);
  $index = -1;
  for ($i = 0, $count = count($arsenal); $i < $count; $i += ArsenalPieces()) if ($arsenal[$i] == "lessons_learned_blue") $index = $i;
  if ($index < 0 || !IsPlayable("lessons_learned_blue", $turn[0], "ARS", $index)) return null;
  $resources = &GetResources($playerID);
  if (BotEffectiveCost("lessons_learned_blue", "ARS", $index, 0) > intval($resources[0] ?? 0)) return null;
  $keep = max(0.5, BotArsenalCardValue("lessons_learned_blue", $playerID));
  foreach (GetHand($playerID) as $cardID) if (BotArsenalCardValue($cardID, $playerID) > $keep) return ["lessons_learned_blue", "Arsenal", $index, 1];
  return null;
}

function BotHeroEndTurnNode($playerID)
{
  global $turn;
  if (($sigil = BotSigilEndTurnNode($playerID)) !== null) return $sigil;
  if (($lessons = BotFangLessonsSlotNode($playerID)) !== null) return $lessons;
  if (BotLeviaSuppressionNeeded($playerID) && ($banisher = BotLeviaBanisherNode($playerID)) !== null) {
    BotBanishIntent($banisher[0], true);
    return $banisher;
  }
  return BotLeviaRedeemedNode($playerID, true);
}

function BotLeviaBanisherNode($playerID)
{
  global $turn;
  if (!BotIsLevia($playerID)) return null;
  $hand = &GetHand($playerID);
  $resources = &GetResources($playerID);
  foreach (BOT_LEVIA_HAND_BANISHERS as $cardID => $gain) {
    foreach ($hand as $index => $handCard) {
      if ($handCard != $cardID || !IsPlayable($cardID, $turn[0], "HAND", $index)) continue;
      $pitch = intval($resources[0] ?? 0);
      foreach ($hand as $other => $otherCard) if ($other != $index) $pitch += BotHandPitch($playerID, $other, $otherCard);
      if (BotEffectiveCost($cardID, "HAND", $index, 0) + max(0, -$gain) > $pitch) continue;
      return [$cardID, "Hand", $index, 1];
    }
  }
  return null;
}

const BOT_FLAG_MARKED = 1 << 28;
const BOT_FEALTY_SHIFT = 29;
const BOT_FEALTY_MASK = 7 << 29;
const BOT_FLAG_FEALTY_SAFE = 1 << 32;
const BOT_FLAG_ONLINE = 1 << 33;
const BOT_FLAG_FORGE = 1 << 34;
const BOT_FLAG_EXTRA_DAGGER = 1 << 35;
const BOT_FLAG_MARK_NEXT_DAGGER = 1 << 36;
const BOT_FLAG_FB = 1 << 37;
const BOT_FLAG_NEXT_DRACONIC = 1 << 38;
const BOT_FLAG_MARK_FRESH = 1 << 39;
const BOT_FANG_FRESH_MARK_PENALTY = 2.0;
const BOT_FANG_TOKEN_COST = 0.5;
const BOT_FANG_FEALTY_STEPS = [2.0, 2.0, 3.0, 1.2, 0.5, 0.1, 0.0];
const BOT_FANG_ROOT_HIT = 0.9;
const BOT_FANG_ROOT_MISS = 0.05;
const BOT_FANG_NEXT_HIT = 0.7;
const BOT_FANG_LESSONS_PER_AR = 1.0;
const BOT_FANG_OFFLINE_MARK_BONUS = 1.2;
const BOT_FANG_ONLINE_DRAW = 4.0;
const BOT_FANG_DAGGER_REACTIONS = [
  "affirm_loyalty_red" => true, "scar_tissue_red" => true, "scar_tissue_yellow" => true, "scar_tissue_blue" => true,
  "searing_gaze_red" => true, "smoldering_steel_red" => true, "hunts_end_red" => true, "fire_and_brimstone_red" => true,
  "savor_bloodshed_red" => true, "cut_from_the_same_cloth_red" => true, "cut_from_the_same_cloth_yellow" => true,
  "cut_from_the_same_cloth_blue" => true, "fresh_from_the_forge_red" => true,
];

function BotIsFang($playerID)
{
  $heroID = BotHeroID($playerID);
  return $heroID == "fang_dracai_of_blades" || $heroID == "fang";
}

function BotFealtyBits($flags)
{
  return ($flags >> BOT_FEALTY_SHIFT) & 7;
}

function BotWithFealty($flags, $count)
{
  $count = max(0, min(7, intval($count)));
  $flags = ($flags & ~BOT_FEALTY_MASK) | ($count << BOT_FEALTY_SHIFT);
  return $count >= 3 ? $flags | BOT_FLAG_ONLINE : $flags & ~BOT_FLAG_ONLINE;
}

function BotAddFealty($flags, $amount = 1)
{
  return BotWithFealty($flags, BotFealtyBits($flags) + $amount) | BOT_FLAG_FEALTY_SAFE;
}

function BotFangStartFlags($playerID, $currentTurn)
{
  global $CS_FealtyCreated, $CS_NumDraconicPlayed;
  $flags = BotWithFealty(0, BotFealtyCount($playerID));
  if (CheckMarked(3 - $playerID)) $flags |= BOT_FLAG_MARKED;
  if (!$currentTurn) return $flags;
  if (($flags & BOT_FLAG_MARKED) && SearchCurrentTurnEffects("marked", 3 - $playerID)) $flags |= BOT_FLAG_MARK_FRESH;
  if (intval(GetClassState($playerID, $CS_FealtyCreated)) + intval(GetClassState($playerID, $CS_NumDraconicPlayed)) > 0) $flags |= BOT_FLAG_FEALTY_SAFE;
  if (SearchCurrentTurnEffects("fresh_from_the_forge_red", $playerID)) $flags |= BOT_FLAG_FORGE;
  return $flags;
}

function BotFangCardPatch($item, $playerID)
{
  $id = $item["id"];
  if (isset(BOT_FANG_DAGGER_REACTIONS[$id])) $item["pumpTarget"] = "w:dagger";
  $base = preg_replace('/_(red|yellow|blue)$/', '', $id);
  $item["fang"] = match ($base) {
    "scar_tissue" => "mark",
    "searing_gaze" => "gaze",
    "fresh_from_the_forge" => "forge",
    "long_whisker_loyalty" => "lwl",
    "affirm_loyalty" => "affirm",
    "pledge_fealty" => "fealty",
    "for_the_dracai" => "dracai",
    "hunt_the_hunter" => "hunter",
    "savor_bloodshed" => "draw",
    "fire_and_brimstone" => "fb",
    default => "",
  };
  if ($id == "hunts_end_red") $item["needFlags"] |= BOT_FLAG_ONLINE;
  if ($id == "pledge_fealty_red") $item["bonus"] = 0.0;
  if ($id == "fresh_from_the_forge_red") $item["pump"] = 1.0;
  if ($id == "long_whisker_loyalty_red") $item["pumpTarget"] = "any";
  if ($id == "lessons_learned_blue") $item["bonus"] = BotFealtyCount($playerID) >= 3 ? BotFangLessonsValue($playerID) : 0.0;
  return $item;
}

function BotFangLessonsValue($playerID)
{
  $count = 0;
  $discard = &GetDiscard($playerID);
  $pieces = DiscardPieces();
  $seen = [];
  for ($i = 0, $total = count($discard); $i < $total; $i += $pieces) {
    $cardID = $discard[$i];
    if ($cardID === "" || isset($seen[$cardID]) || !TypeContains($cardID, "AR")) continue;
    $seen[$cardID] = true;
    ++$count;
  }
  return min(3, $count) * BOT_FANG_LESSONS_PER_AR;
}

function BotFangFealtyEndValue($count)
{
  $value = 0.0;
  for ($i = 0; $i < $count; ++$i) $value += BOT_FANG_FEALTY_STEPS[min($i, count(BOT_FANG_FEALTY_STEPS) - 1)];
  return $value;
}

function BotFangPayoffShare($playerID)
{
  static $cache = [];
  $deck = &GetDeck($playerID);
  $key = $playerID . "|" . count($deck) . "|" . implode(",", GetHand($playerID));
  if (isset($cache[$key])) return $cache[$key];
  if (count($cache) > 32) $cache = [];
  $online = BotFealtyCount($playerID) >= 3;
  $payoffs = 0;
  $cards = 0;
  $pieces = DeckPieces();
  for ($i = 0, $total = count($deck); $i < $total; $i += $pieces) {
    if ($deck[$i] === "") continue;
    ++$cards;
    if ($deck[$i] == "savor_bloodshed_red" || (!$online && $deck[$i] == "for_the_dracai_red")) ++$payoffs;
  }
  $inHand = 0;
  foreach (GetHand($playerID) as $cardID) {
    if ($cardID == "savor_bloodshed_red" || (!$online && $cardID == "for_the_dracai_red")) $inHand = 1;
  }
  $intellect = max(1, intval(CharacterIntellect(BotHeroID($playerID))));
  $share = $inHand ? 1.0 : ($cards > 0 ? min(1.0, $payoffs * $intellect / $cards) : 0.0);
  return $cache[$key] = $share;
}

function BotFangEndValue($flags, $playerID)
{
  $count = ($flags & BOT_FLAG_FEALTY_SAFE) ? BotFealtyBits($flags) : 0;
  $value = BotFangFealtyEndValue($count);
  if ($flags & BOT_FLAG_MARKED) {
    $next = BOT_FANG_FEALTY_STEPS[min($count, count(BOT_FANG_FEALTY_STEPS) - 1)];
    $value += BOT_FANG_NEXT_HIT * $next + BotFangPayoffShare($playerID) * BOT_FANG_ONLINE_DRAW * BOT_FANG_NEXT_HIT + ($count < 2 ? BOT_FANG_OFFLINE_MARK_BONUS : 0.0);
  }
  return $value;
}

function BotFangLinkMatters($chain, $flags)
{
  return ($flags & BOT_FLAG_MARKED) || !empty($chain["markOnHit"]);
}

function BotFangLinkOutcomes($chain, $flags, $profile)
{
  $power = floatval($chain["linkPower"] ?? $chain["power"] ?? 0);
  $marked = ($flags & BOT_FLAG_MARKED) != 0;
  if (isset($chain["block"])) {
    $hit = $power > $chain["block"] ? BOT_FANG_ROOT_HIT : BOT_FANG_ROOT_MISS;
  } else {
    $onHit = ($marked ? 2.0 : 0.0) + (!empty($chain["visibleMark"]) ? 1.5 : 0.0) + (!empty($chain["draw"]) && $marked ? BOT_DRAW_VALUE : 0.0);
    $hit = BotHitChance(floatval($chain["visiblePower"] ?? $power), $onHit, $profile);
  }
  $hitFlags = $marked ? BotAddFealty($flags) : $flags;
  $hitFlags = !empty($chain["markOnHit"]) ? $hitFlags | BOT_FLAG_MARKED | BOT_FLAG_MARK_FRESH : $hitFlags & ~(BOT_FLAG_MARKED | BOT_FLAG_MARK_FRESH);
  $draw = !empty($chain["draw"]) && $marked ? BOT_DRAW_VALUE : 0.0;
  if ($marked && ($flags & BOT_FLAG_MARK_FRESH) && BotFealtyBits($flags) < 2) $draw -= BOT_FANG_FRESH_MARK_PENALTY;
  return [[$hit, $hitFlags, $draw], [1 - $hit, $flags, 0.0]];
}

function BotFangReactionMoves($item, $chain, $flags)
{
  $dagger = !empty($chain["dagger"]);
  $drac = BotCounter($flags, BOT_DRAC_SHIFT);
  switch ($item["fang"] ?? "") {
    case "mark":
      return [[0.0, $flags, $dagger]];
    case "gaze":
      return [[0.0, $flags, $dagger && $drac >= 2]];
    case "forge":
      return [[0.0, $flags | BOT_FLAG_FORGE, $dagger]];
    case "affirm":
      return [[0.0, $drac >= 2 ? BotAddFealty($flags) : $flags, false]];
    case "fealty":
      return [[0.0, BotAddFealty($flags), false]];
    case "fb":
      return [[0.0, $flags | BOT_FLAG_FB, false]];
    case "lwl":
      $modes = min($dagger ? 3 : 2, $drac);
      if ($modes <= 0) return [];
      $options = $dagger ? ["buff", "extra", "mark"] : ["extra", "mark"];
      $moves = [];
      $count = count($options);
      for ($subset = 1; $subset < (1 << $count); ++$subset) {
        if (substr_count(decbin($subset), "1") != $modes) continue;
        $gain = 0.0;
        $next = $flags;
        $marks = false;
        for ($i = 0; $i < $count; ++$i) {
          if (!($subset & (1 << $i))) continue;
          if ($options[$i] == "buff") $gain += 2.0;
          if ($options[$i] == "extra") $next |= BOT_FLAG_EXTRA_DAGGER;
          if ($options[$i] == "mark") $marks = true;
        }
        if (!$marks) $moves[] = [$gain, $next, false];
        else {
          $moves[] = [$gain, $next | BOT_FLAG_MARK_NEXT_DAGGER, false];
          if ($dagger) $moves[] = [$gain, $next, true];
        }
      }
      return $moves;
    default:
      return [[0.0, $flags, false]];
  }
}

function BotFangAttackEffects($attack, $flagsNow, $nextFlags)
{
  $dagger = empty($attack["isAA"]) && str_contains($attack["subtype"] ?? "", "dagger");
  $power = 0.0;
  $markOnHit = false;
  if ($dagger && ($flagsNow & BOT_FLAG_FORGE)) {
    $power += 1.0;
    $markOnHit = true;
  }
  if ($dagger && ($nextFlags & BOT_FLAG_MARK_NEXT_DAGGER)) {
    $markOnHit = true;
    $nextFlags &= ~BOT_FLAG_MARK_NEXT_DAGGER;
  }
  if (!empty($attack["clearFlags"])) $nextFlags &= ~$attack["clearFlags"];
  $fang = $attack["fang"] ?? "";
  if ($fang == "dracai" && ($flagsNow & BOT_FLAG_MARKED)) $nextFlags = BotAddFealty($nextFlags);
  if ($fang == "hunter" && BotCounter($nextFlags, BOT_RED_SHIFT) >= 2) $nextFlags |= BOT_FLAG_MARKED | BOT_FLAG_MARK_FRESH;
  return [$power, $markOnHit, $nextFlags, $dagger];
}

function BotFangExtraSwings($playerID, $currentTurn, $weapons)
{
  $extra = [];
  foreach ($weapons as $index => $weapon) {
    if (!str_contains($weapon["subtype"] ?? "", "dagger") || isset($weapon["needWeapon"])) continue;
    $extra[] = ["needFlags" => $weapon["needFlags"] | BOT_FLAG_FB, "needWeapon" => $index] + $weapon;
    $extra[] = ["needFlags" => $weapon["needFlags"] | BOT_FLAG_EXTRA_DAGGER, "needWeapon" => $index, "clearFlags" => BOT_FLAG_EXTRA_DAGGER] + $weapon;
  }
  return $extra;
}

function BotFangCurrentChain($playerID)
{
  global $CombatChain, $actionPoints;
  if (!$CombatChain->HasCurrentLink()) return null;
  $attackID = $CombatChain->AttackCard()->ID();
  $isAA = CardType($attackID) == "AA";
  $subtype = strtolower(CardSubType($attackID));
  $dagger = !$isAA && str_contains($subtype, "dagger");
  $flags = BotHeroStartFlags($playerID);
  $markOnHit = false;
  foreach (["scar_tissue_red", "scar_tissue_yellow", "scar_tissue_blue", "long_whisker_loyalty_red-MARK"] as $effect) {
    if (SearchCurrentTurnEffects($effect, $playerID)) $markOnHit = true;
  }
  if (SearchCurrentTurnEffects("searing_gaze_red", $playerID) && NumDraconicChainLinks() >= 2) $markOnHit = true;
  if ($dagger && ($flags & BOT_FLAG_FORGE)) $markOnHit = true;
  $goAgain = DoesAttackHaveGoAgain();
  return [
    "chain" => [
      "key" => "root", "id" => $attackID, "power" => intval(CachedTotalPower()), "linkPower" => intval(CachedTotalPower()),
      "block" => intval(CachedTotalBlock()), "isAA" => $isAA, "subtype" => $subtype, "cost" => 0, "goAgain" => $goAgain, "ga" => $goAgain,
      "draconicGoAgain" => BotIsObsidianFireVein($attackID), "dagger" => $dagger, "markOnHit" => $markOnHit,
      "draw" => SearchCurrentTurnEffects("savor_bloodshed_red-HIT", $playerID) ? true : false, "pumped" => HasIncreasedAttack(),
    ],
    "ap" => max(0, intval($actionPoints)) + ($goAgain ? 1 : 0),
  ];
}

function BotFangReactionValue($cardID, $player)
{
  $root = BotFangCurrentChain($player);
  if ($root === null) return null;
  $context = BotCurrentTurnContext($player);
  $context = ["rootChain" => $root["chain"], "ap" => $root["ap"], "lethalChecked" => true,
    "key" => $context["key"] . ":root:" . md5(json_encode($root))] + $context;
  $plan = BotSolveHand(BotOffensiveHandCards($player), $player, $context);
  $best = null;
  foreach (["HAND:", "ARS:", "AURA:"] as $zone) {
    if (isset($plan["first"][$zone . $cardID])) $best = max($best ?? -INF, $plan["first"][$zone . $cardID]);
  }
  if ($best === null) return 0.0;
  return $best - ($plan["first"]["stop"] ?? 0.0);
}

function BotFangControl($playerID)
{
  return intval(GetHealth($playerID)) + 10 <= intval(GetHealth(3 - $playerID));
}

const BOT_FANG_DYNAMO_WEAR = 0.25;
const BOT_FANG_CONTROL_WEIGHT = 0.8;
const BOT_FANG_AGGRESSOR_WEIGHT = 1.15;
const BOT_FANG_STARTER_ARSENAL = 2.0;
const BOT_FANG_REACTION_ARSENAL = 1.5;
const BOT_FANG_SINK_ARSENAL = 2.0;

function BotFangDynamoAllowed($playerID)
{
  global $mainPlayer, $actionPoints;
  $index = FindCharacterIndex($playerID, "valiant_dynamo");
  if ($index == -1) return false;
  $character = &GetPlayerCharacter($playerID);
  if (intval($character[$index + 4] ?? 0) < 0) return false;
  if (!DoesAttackHaveGoAgain() && intval($actionPoints) <= 0) return true;
  $cards = count(GetHand($mainPlayer)) + intdiv(count(GetArsenal($mainPlayer)), ArsenalPieces());
  return $cards <= 1;
}

function BotFangBalanceNode($playerID)
{
  global $mainPlayer, $turn;
  if (intval($mainPlayer) == intval($playerID) || !BotIsFang($playerID)) return null;
  $index = FindCharacterIndex($playerID, "balance_of_justice");
  if ($index == -1) return null;
  $character = &GetPlayerCharacter($playerID);
  if (intval($character[$index + 1] ?? 0) != 2) return null;
  $restriction = "";
  if (!IsPlayable("balance_of_justice", $turn[0], "CHAR", $index, $restriction, $playerID)) return null;
  return ["balance_of_justice", "Character", $index, 1];
}

function BotFangDenMarkValue($playerID, $package)
{
  global $mainPlayer;
  if (!BotIsFang($playerID) || CheckMarked($mainPlayer) || !HasIncreasedAttack()) return 0.0;
  foreach ($package["cards"] ?? [] as $card) {
    if ($card["id"] == "den_of_the_spider_red") return BotFangEndValue(BotWithFealty(BOT_FLAG_MARKED | BOT_FLAG_FEALTY_SAFE, BotFealtyCount($playerID)), $playerID)
      - BotFangEndValue(BotWithFealty(BOT_FLAG_FEALTY_SAFE, BotFealtyCount($playerID)), $playerID);
  }
  return 0.0;
}

function BotFangArsenalBonus($cardID, $playerID)
{
  $online = BotFealtyCount($playerID) >= 3;
  $bonus = 0.0;
  if (!$online && ($cardID == "oath_of_loyalty_red" || $cardID == "hunt_the_hunter_red")) $bonus += BOT_FANG_STARTER_ARSENAL;
  if ($online && CardType($cardID) == "AR") $bonus += BOT_FANG_REACTION_ARSENAL;
  if (!$online && $cardID == "hunts_end_red") $bonus -= BOT_FANG_REACTION_ARSENAL;
  if ($cardID == "sink_below_red" && in_array("pledge_fealty_red", GetDeck($playerID), true)) $bonus += BOT_FANG_SINK_ARSENAL;
  return $bonus;
}
