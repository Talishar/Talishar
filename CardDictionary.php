<?php

function StripCardIDSuffix($cardID, &$suffix = null)
{
  $pos = strpos($cardID, ",");
  if ($pos === false) return $cardID;
  $suffix = substr($cardID, $pos + 1);
  return substr($cardID, 0, $pos);
}

include_once "Constants.php";
include "CardDictionaries/WelcomeToRathe/WTRShared.php";
include "CardDictionaries/ArcaneRising/ARCShared.php";
include "CardDictionaries/ArcaneRising/ARCGeneric.php";
include "CardDictionaries/ArcaneRising/ARCMechanologist.php";
include "CardDictionaries/ArcaneRising/ARCRanger.php";
include "CardDictionaries/ArcaneRising/ARCRuneblade.php";
include "CardDictionaries/ArcaneRising/ARCWizard.php";
include "CardDictionaries/CrucibleOfWar/CRUShared.php";
include "CardDictionaries/Monarch/MONShared.php";
include "CardDictionaries/Monarch/MONGeneric.php";
include "CardDictionaries/Monarch/MONBrute.php";
include "CardDictionaries/Monarch/MONIllusionist.php";
include "CardDictionaries/Monarch/MONRuneblade.php";
include "CardDictionaries/Monarch/MONWarrior.php";
include "CardDictionaries/Monarch/MONTalent.php";
include "CardDictionaries/TalesOfAria/ELEShared.php";
include "CardDictionaries/TalesOfAria/ELEGuardian.php";
include "CardDictionaries/TalesOfAria/ELERanger.php";
include "CardDictionaries/TalesOfAria/ELERuneblade.php";
include "CardDictionaries/TalesOfAria/ELETalent.php";
include "CardDictionaries/Everfest/EVRShared.php";
include "CardDictionaries/Uprising/UPRShared.php";
include "CardDictionaries/card_names.php";
include "CardDictionaries/PlayAbilities.php";
include "CardDictionaries/HitEffects.php";
include "CardDictionaries/CurrentEffects.php";
include "CardDictionaries/ActivatedAbilities.php";
include "CardDictionaries/Keywords.php";
include "CardDictionaries/ClassicBattles/DVRShared.php";
include "CardDictionaries/ClassicBattles/RVDShared.php";
include "CardDictionaries/Dynasty/DYNShared.php";
include "CardDictionaries/Outsiders/OUTShared.php";
include "CardDictionaries/DuskTillDawn/DTDShared.php";
include "CardDictionaries/FirstStrike/AURShared.php";
include "CardDictionaries/FirstStrike/TERShared.php";
include "CardDictionaries/PartTheMistveil/MSTShared.php";
include "CardDictionaries/ArmoryDecks/AAZShared.php";
include "CardDictionaries/Rosetta/ROSShared.php";
include "CardDictionaries/ArmoryDecks/AIOShared.php";
include "CardDictionaries/ArmoryDecks/AJVShared.php";
include "CardDictionaries/Hunted/HNTShared.php";
include "CardDictionaries/ArmoryDecks/ASTShared.php";
include "CardDictionaries/ArmoryDecks/AMXShared.php";
include "CardDictionaries/HighSeas/SEAShared.php";
include "CardDictionaries/MasteryPacks/MPGShared.php";
include "CardDictionaries/ArmoryDecks/AGBShared.php";
include "CardDictionaries/ArmoryDecks/ASRShared.php";
include "GeneratedCode/GeneratedCardDictionaries.php";
include "CardDictionaries/SuperSlam/SUPShared.php";
include "CardDictionaries/CompendiumOfRathe/PENShared.php";
include "CardDictionaries/ArmoryDecks/APSShared.php";
include "CardDictionaries/ArmoryDecks/AACShared.php";
include "CardDictionaries/ArmoryDecks/ARRShared.php";
include "CardDictionaries/ArmoryDecks/AHAShared.php";
include "CardDictionaries/OmensOfTheThirdAge/OMNShared.php";
include "CardDictionaries/IARShared.php";
include "CardDictionaries/MasteryPacks/MPWShared.php";
include "CardDictionaries/MasteryPacks/MPAShared.php";
include "CardDictionaries/OBKShared.php";


$CID_BloodRotPox = "bloodrot_pox";
$CID_Frailty = "frailty";
$CID_Inertia = "inertia";

$CID_TekloHead = "teklo_base_head";
$CID_TekloChest = "teklo_base_chest";
$CID_TekloArms = "teklo_base_arms";
$CID_TekloLegs = "teklo_base_legs";

function CardType($cardID, $from="", $controller="-", $additionalCosts="-", $index=-1)
{
  if ($cardID === null) $cardID = ""; elseif (str_contains($cardID, "BLIND")) $cardID = substr($cardID, 0, -6);

  static $adminCards = [
    "TRIGGER" => 1, "-" => 1, "FINALIZECHAINLINK" => 1, "RESOLUTIONSTEP" => 1,
    "ENDTURN" => 1, "DEFENDSTEP" => 1, "CLOSINGCHAIN" => 1, "STARTTURN" => 1,
    "ATTACKSTEP" => 1, "ABILITY" => 1,
  ];
  if (!$cardID || isset($adminCards[$cardID])) return "";

  static $meldCards = [
    "thistle_bloom__life_yellow" => 1, "arcane_seeds__life_red" => 1,
    "burn_up__shock_red" => 1, "pulsing_aether__life_red" => 1,
    "comet_storm__shock_red" => 1, "regrowth__shock_blue" => 1,
    "everbloom__life_blue" => 1, "consign_to_cosmos__shock_yellow" => 1,
  ];

  if ($cardID == "MELD") {
    if ($index == -1) return "I"; // safest bet if the index isn't provided
    $LayerCard = new Layer($index);
    $sourceID = $LayerCard->Parameter();
    return isset($meldCards[$sourceID]) ? "A,I" : "I";
  }
  if (isset($meldCards[$cardID])) {
    if ($from == "DECK" || $from == "DISCARD" || $from == "BANISH" || $from == "HAND" || $from == "ARS" || $from == "CC") return "A,I";
    if ($index == -1) {
      if (function_exists("GetClassState")) {
        global $CS_AdditionalCosts, $currentPlayer;
        $controller = $controller == "-" ? $currentPlayer : $controller;
        $additionalCosts = $additionalCosts == "-" ? GetClassState($controller, $CS_AdditionalCosts) : $additionalCosts;
      }
      else $additionalCosts = "-";
    }
    else {
      global $Stack;
      $Layer = $Stack->Card($index);
      $additionalCosts = $Layer->AdditionalCosts();
    }
    if ($additionalCosts == "Both") return "A,I";
    if (IsMeldInstantName($additionalCosts)) return "I";
    if (IsMeldActionName($additionalCosts)) return "A";
    return "A,I";
  }

  static $typeCache = [];
  if (isset($typeCache[$cardID])) return $typeCache[$cardID];

  // Handle special cases
  static $specialCases = [
    "UPR551" => "-",
    "nitro_mechanoida" => "W",
    "nitro_mechanoidb" => "E",
    "teklovossen_the_mechropotentb" => "E",
    "teklovossen_the_mechropotent" => "C,E",
    "levia_redeemed" => "D",
    "blasmophet_levia_consumed" => "D",
    "suraya_archangel_of_knowledge" => "-",
    "DUMMY" => "C",
    "DUMMYDISHONORED" => "C",
    "tusk" => "W", // AI custom weapon
    "wrenchtastic" => "W", // AI custom weapon
    "aegis_archangel_of_protection" => "-",
    "avalon_archangel_of_rebirth" => "-",
    "bellona_archangel_of_war" => "-",//hardcoded for now
    "metis_archangel_of_tenacity" => "-",
    "sekem_archangel_of_ravages" => "-",
    "suraya_archangel_of_erudition" => "-",
    "themis_archangel_of_judgment" => "-",
    "victoria_archangel_of_triumph" => "-",
    "suraya_archangel_of_endless_hope" => "-",
    "azvolai" => "-",
    "cromai" => "-",
    "dominia" => "-",
    "kyloria" => "-",
    "miragai" => "-",
    "nekria" => "-",
    "ouvia" => "-",
    "themai" => "-",
    "tomeltai" => "-",
    "vynserakai" => "-",
    "yendurai" => "-",
    "dracona_optimai" => "-",
  ];
  $card = GetClass($cardID, 0);
  if ($card != "-") {
    $specialType = $card->SpecialType();
    if ($specialType != "-") return $typeCache[$cardID] = $specialType;
  }
  if (isset($specialCases[$cardID])) {
    return $typeCache[$cardID] = $specialCases[$cardID];
  }
  return $typeCache[$cardID] = GeneratedCardType($cardID);
}

function CardTypeExtended($cardID, $from="", $index=-1) // used to handle evos
{
  if ($cardID === null) $cardID = ""; elseif (str_contains($cardID, "BLIND")) $cardID = substr($cardID, 0, -6);
  static $evoTypes = [
    "evo_steel_soul_memory_blue" => "A,E",
    "evo_steel_soul_processor_blue" => "A,E",
    "evo_steel_soul_controller_blue" => "A,E",
    "evo_steel_soul_tower_blue" => "A,E",
    "evo_steel_soul_memory_blue_equip" => "A,E",
    "evo_steel_soul_processor_blue_equip" => "A,E",
    "evo_steel_soul_controller_blue_equip" => "A,E",
    "evo_steel_soul_tower_blue_equip" => "A,E",
    
    "evo_data_mine_yellow" => "A,E",
    "evo_battery_pack_yellow" => "A,E",
    "evo_cogspitter_yellow" => "A,E",
    "evo_charging_rods_yellow" => "A,E",
    "evo_data_mine_yellow_equip" => "A,E",
    "evo_battery_pack_yellow_equip" => "A,E",
    "evo_cogspitter_yellow_equip" => "A,E",
    "evo_charging_rods_yellow_equip" => "A,E",
    
    "evo_command_center_yellow" => "A,E",
    "evo_engine_room_yellow" => "A,E",
    "evo_smoothbore_yellow" => "A,E",
    "evo_thruster_yellow" => "A,E",
    "evo_command_center_yellow_equip" => "A,E",
    "evo_engine_room_yellow_equip" => "A,E",
    "evo_smoothbore_yellow_equip" => "A,E",
    "evo_thruster_yellow_equip" => "A,E",
    
    "evo_magneto_blue" => "A,E",
    "evo_magneto_blue_equip" => "A,E",
    
    "evo_circuit_breaker_red" => "I,E",
    "evo_atom_breaker_red" => "I,E",
    "evo_face_breaker_red" => "I,E",
    "evo_mach_breaker_red" => "I,E",
    "evo_circuit_breaker_red_equip" => "I,E",
    "evo_atom_breaker_red_equip" => "I,E",
    "evo_face_breaker_red_equip" => "I,E",
    "evo_mach_breaker_red_equip" => "I,E",
    
    "evo_zoom_call_yellow" => "I,E",
    "evo_buzz_hive_yellow" => "I,E",
    "evo_whizz_bang_yellow" => "I,E",
    "evo_zip_line_yellow" => "I,E",
    "evo_zoom_call_yellow_equip" => "I,E",
    "evo_buzz_hive_yellow_equip" => "I,E",
    "evo_whizz_bang_yellow_equip" => "I,E",
    "evo_zip_line_yellow_equip" => "I,E",
    
    "evo_recall_blue" => "I,E",
    "evo_heartdrive_blue" => "I,E",
    "evo_shortcircuit_blue" => "I,E",
    "evo_speedslip_blue" => "I,E",
    "evo_recall_blue_equip" => "I,E",
    "evo_heartdrive_blue_equip" => "I,E",
    "evo_shortcircuit_blue_equip" => "I,E",
    "evo_speedslip_blue_equip" => "I,E",

    "evo_beta_base_arms_blue" => "A,E",
    "evo_beta_base_legs_blue" => "A,E",
    "evo_beta_base_head_blue" => "A,E",
    "evo_beta_base_chest_blue" => "A,E",

    "evo_beta_base_arms_blue_equip" => "A,E",
    "evo_beta_base_legs_blue_equip" => "A,E",
    "evo_beta_base_head_blue_equip" => "A,E",
    "evo_beta_base_chest_blue_equip" => "A,E",

    "arcbane_grasp_blue" => "I,E",
    "arcbane_grasp_blue_equip" => "I,E",
  ];

  return $evoTypes[$cardID] ?? CardType($cardID, $from, index:$index);
}

function SetID($cardID)
{
  $cardID = BlindCard($cardID, true);
  static $specialCases = null;
  if ($specialCases === null) {
    $specialCases = [
      "teklovossen_the_mechropotentb" => GeneratedSetID("teklovossen_the_mechropotent"),
      "nitro_mechanoida" => GeneratedSetID("nitro_mechanoid"),
      "nitro_mechanoidb" => GeneratedSetID("nitro_mechanoid"),
      "nitro_mechanoidc" => GeneratedSetID("nitro_mechanoid"),
      "the_hand_that_pulls_the_strings" => "HNT407",
      "tusk" => "DUM", // AI custom weapon
      "wrenchtastic" => "DUM", // AI custom weapon
      "UPR551" => "UPR551", //ghostly touch
    ];
  }

  return $specialCases[$cardID] ?? GeneratedSetID($cardID);
}

//converts cardIDs to setIDs, retaining any trailing tags
function ConvertToSetID($cardID) {
  $cardID = BlindCard($cardID, true);
  $bareCardID = ExtractCardID($cardID);
  $tags = substr($cardID, strlen($bareCardID));
  return SetID($bareCardID) . $tags;
}

function SetIDtoCardID($setID)
{
  return match($setID) {
    "IAR040" => "battle_clearing_bellow_blue",
    "MPA031" => "outbreak_blue",
    default => GeneratedSetIDtoCardID($setID)
  };
}

function ConvertToCardID($setID) {
  $bareSetID = substr($setID, 0, 6);
  $tags = substr($setID, strlen($bareSetID));
  $setID = SetIDtoCardID($bareSetID);
  if ($setID == "") return "";
  return $setID . $tags;
}

function CardSubType($cardID, $uniqueID = -1)
{
  if ($cardID === null) $cardID = ""; elseif (str_contains($cardID, "BLIND")) $cardID = substr($cardID, 0, -6);
  if (!$cardID) return "";
  switch ($cardID) {
    case "sanctuary_of_aria"://Technically false, but helps with Rosetta Limited
      return "Item";
    case "omens_of_arcana":
    case "mortimers_lab":
      return "Landmark"; //Technically false, but helps with OMN Limited
    case "UPR439":
    case "UPR440":
    case "UPR441": //resolved sand cover
      return "Ash";
    case "UPR551":
    case "polly_cranka_ally":
    case "sticky_fingers_ally":
      return "Ally";
    case "blasmophet_levia_consumed":
      return "Demon";
    case "teklovossen_the_mechropotent":
      return "Evo";
    case "kiss_of_death_red":
      return "Dagger,Attack";
    case "cogwerx_gyrostriders": //temporary
    case "feverpitch_boots":
    case "ill_intent_steps":
    case "prescription_pacers":
    case "plaguespreader_boots":
      return "Legs";
    case "brainwave_reformer":
    case "feverpitch_eye":
    case "ill_intent_illuminators":
    case "prescription_perceptors":
    case "plaguespreader_hood":
      return "Head";
    case "syncopated_heart_pump":
    case "feverpitch_carapace":
    case "ill_intent_transfuser":
    case "prescription_pulmonic":
    case "plaguespreader_carapace":
    case "investments_of_providence":
      return "Chest";
    case "quickdigit_assemblers":
    case "bluster_thrusters":
    case "point_drawers":
    case "grease_knockers":
    case "exchange_pleasantries":
      return "Arms";
    default:
      break;
  }
  //equipment that could go in any zone
  if ($uniqueID > -1 && (IsModular($cardID))) {
    global $mainPlayer, $defPlayer;
    $subtype = "";
    foreach ([$mainPlayer, $defPlayer] as $player) {
      $mainChar = new PlayerCharacter($player);
      $foundEquip = $mainChar->FindCardUID($uniqueID);
      if ($foundEquip->Index() != -1) $subtype = $foundEquip->Slot();
    }
    if ($cardID == "adaptive_dissolver" || $cardID == "adaptive_alpha_mold")
      return "$subtype,Base";
    else
      return $subtype;
  }
  static $subTypeCache = [];
  if (isset($subTypeCache[$cardID])) return $subTypeCache[$cardID];
  $set = CardSet($cardID);
  if ($set != "DUM") {
    $setID = SetID($cardID);
    $number = intval(substr($setID, 3));
    $card = GetClass($cardID, 0);
    if ($number < 400) {
      if ($card != "-" && is_a($card, "Card")) return $subTypeCache[$cardID] = $card->SpecialSubType();
      return $subTypeCache[$cardID] = GeneratedCardSubtype($cardID);
    }
    else if (
      $set != "MON" && $set != "DYN" && $cardID != "UPR551" && $cardID != "nitro_mechanoidc" && $cardID != "teklovossen_the_mechropotent" && $cardID != "teklovossen_the_mechropotentb")
      return $subTypeCache[$cardID] = GeneratedCardSubtype($cardID);
  }
  return $subTypeCache[$cardID] = match ($cardID) {
    "UPR551" => "Ally",
    "nitro_mechanoidb" => "Chest", // Technically not true, but needed to work.
    "nitro_mechanoidc" => "Item",
    "teklovossen_the_mechropotentb" => "Chest,Evo",
    default => "",
  };
}

// CR 2.13: comma delimited, e.g. "Agent of Chaos"
function CardTraits($cardID)
{
  $cardID = BlindCard($cardID, true);
  if (!$cardID) return "";
  return GeneratedCardTraits($cardID);
}

function TraitContains($cardID, $trait)
{
  return DelimStringContains(CardTraits($cardID), $trait);
}

// CR 2.13.4: every card with the trait, in a fixed order
function CardsWithTrait($trait)
{
  $cardList = GeneratedTraitCards($trait);
  return $cardList == "" ? [] : explode(",", $cardList);
}

// CR 2.6.6: the hero moniker(s) a card is restricted to, e.g. "Puffin"
function CardHeroMetatype($cardID)
{
  $cardID = BlindCard($cardID, true);
  if (!$cardID) return "";
  return GeneratedCardHeroMetatype($cardID);
}

function CharacterHealth($cardID)
{
  $cardID = BlindCard($cardID, true);
  static $healthCache = [];
  if (isset($healthCache[$cardID])) return $healthCache[$cardID];
  switch ($cardID) {
    case "valda_seismic_impact":
      return $healthCache[$cardID] = 40;
    default:
      break;
  }
  $set = CardSet($cardID);
  $card = GetClass($cardID, 0);
  if ($card != "-") return $healthCache[$cardID] = $card->SpecialHealth();
  if ($set != "DUM") return $healthCache[$cardID] = GeneratedCharacterHealth($cardID);
  return $healthCache[$cardID] = match ($cardID) {
    "DUMMY" => 40,
    default => 20,
  };
}

function CharacterIntellect($cardID)
{
  $cardID = BlindCard($cardID, true);
  $cardID = ShiyanaCharacter($cardID);
  return GeneratedCharacterIntellect($cardID);
}

function CardSet($cardID)
{
  if ($cardID === null) $cardID = ""; elseif (str_contains($cardID, "BLIND")) $cardID = substr($cardID, 0, -6);
  if (!$cardID) return "";
  if (str_starts_with($cardID, "DUM")) return "DUM";
  static $setCache = [];
  if (isset($setCache[$cardID])) return $setCache[$cardID];
  switch ($cardID) {
    case "kunai_of_retribution_r"://these cards are from promo packs, this is needed to find their code
    case "obsidian_fire_vein_r":
    case "mark_of_the_huntsman_r":
    case "hunters_klaive_r":
      return $setCache[$cardID] = "HNT";
    case "valda_seismic_impact":
    case "draw_a_crowd_blue":
    case "promising_terrain_blue":
    case "batter_to_a_pulp_red":
      return $setCache[$cardID] = "MPG";
    case "polly_cranka": case "polly_cranka_ally":
    case "sticky_fingers": case "sticky_fingers_ally":
      return $setCache[$cardID] = "SEA";
    case "okana_scar_wraps": case "iris_of_the_blossom":
      return $setCache[$cardID] = "ASR";
    case "clambering_corpses_blue":
    case "otherworldly_ossuary_blue":
    case "drop_dead_bodice":
    case "shadowrealm_strength_blue":
      return $setCache[$cardID] = "AMA";
    case "figment_of_hope_yellow":
    case "herald_of_hope_red":
    case "herald_of_hope_yellow":
    case "herald_of_hope_blue":
      return $setCache[$cardID]= "SAT";
    default:
      $setID = SetID(ExtractCardID($cardID));
      return $setCache[$cardID] = substr($setID, 0, 3);
  }
}

function CardClass($cardID)
{
  global $currentPlayer, $CS_AdditionalCosts;
  $cardID = BlindCard($cardID, true);
  if (!$cardID) return "";
  switch ($cardID) {
    case "thistle_bloom__life_yellow":
    case "arcane_seeds__life_red":
    case "vaporize__shock_yellow":
    case "burn_up__shock_red":
    case "regrowth__shock_blue":
      if(function_exists("GetClassState")) {
        if (IsMeldInstantName(GetClassState($currentPlayer, $CS_AdditionalCosts))) return "NONE";
      }
      return "RUNEBLADE";
    case "rampant_growth__life_yellow":
    case "pulsing_aether__life_red":
    case "null__shock_yellow":
    case "comet_storm__shock_red":
    case "consign_to_cosmos__shock_yellow":
      if(function_exists("GetClassState")) {
        if (IsMeldInstantName(GetClassState($currentPlayer, $CS_AdditionalCosts))) return "NONE";
      }
      return "WIZARD";
    case "everbloom__life_blue":
      return "NONE";
    default:
      break;
  }
  static $classCache = [];
  if (isset($classCache[$cardID])) return $classCache[$cardID];
  $setID = SetID($cardID);
  $number = intval(substr($setID, 3));
  if ($number >= 400) {
    $set = substr($setID, 0, 3);
    switch ($set) {
      case "MON":
        if ($number == 404) return $classCache[$cardID] = "ILLUSIONIST";
        else if ($number == 405) return $classCache[$cardID] = "WARRIOR";
        else if ($number == 406) return $classCache[$cardID] = "BRUTE";
        else if ($number == 407) return $classCache[$cardID] = "RUNEBLADE";
        else return $classCache[$cardID] = "NONE";
      case "UPR":
        if ($number >= 406 && $number <= 417) return $classCache[$cardID] = "ILLUSIONIST";
        else if ($number >= 439 && $number <= 441) return $classCache[$cardID] = "ILLUSIONIST";
        else if ($number == 551) return $classCache[$cardID] = "ILLUSIONIST";
        else return $classCache[$cardID] = "NONE";
    }
  }
  switch ($cardID) {
    case "nitro_mechanoida":
    case "nitro_mechanoidb":
    case "nitro_mechanoidc":
    case "teklovossen_the_mechropotentb":
      return $classCache[$cardID] = "MECHANOLOGIST";
    default:
      break;
  }
  $card = GetClass($cardID, 0);
  if ($card != "-") {
    $specialClass = $card->SpecialClass();
    if ($specialClass != "-") return $classCache[$cardID] = $specialClass;
  }
  return $classCache[$cardID] = GeneratedCardClass($cardID);
}

function CardTalent($cardID, $from="-")
{
  global $currentPlayer, $CS_AdditionalCosts;
  $cardID = BlindCard($cardID, true);
  if (!$cardID) return "";
  switch ($cardID) {
    case "thistle_bloom__life_yellow":
    case "arcane_seeds__life_red":
    case "rampant_growth__life_yellow":
    case "pulsing_aether__life_red":
      if(function_exists("GetClassState") && $from == "-") {
        if(IsMeldLeftSideName(GetClassState($currentPlayer, $CS_AdditionalCosts))) return "NONE";
        return "EARTH";
      }
      return "EARTH";
    case "vaporize__shock_yellow":
    case "burn_up__shock_red":
    case "null__shock_yellow":
    case "comet_storm__shock_red":
      if(function_exists("GetClassState") && $from == "-") {
        if(IsMeldLeftSideName(GetClassState($currentPlayer, $CS_AdditionalCosts))) return "NONE";
        return "LIGHTNING";        
      }
      return "LIGHTNING";
    case "regrowth__shock_blue":
      if(function_exists("GetClassState")) {
        if (IsMeldRightSideName(GetClassState($currentPlayer, $CS_AdditionalCosts))) return "LIGHTNING";
        elseif (IsMeldLeftSideName(GetClassState($currentPlayer, $CS_AdditionalCosts))) return "EARTH";
      }
      return "EARTH,LIGHTNING";
    case "consign_to_cosmos__shock_yellow":
      return "LIGHTNING";
    case "everbloom__life_blue":
      return "EARTH";
    default:
      break;
  }
  static $talentCache = [];
  if (isset($talentCache[$cardID])) return $talentCache[$cardID];
  $setID = SetID($cardID);
  $set = substr($setID, 0, 3);
  $number = intval(substr($setID, 3));
  if ($number >= 400) {
    switch ($set) {
      case "MON":
        return $talentCache[$cardID] = ($number == 520 ? "SHADOW" : "NONE");
      case "UPR":
        if ($number >= 406 && $number <= 417) return $talentCache[$cardID] = "DRACONIC";
        else if ($number >= 439 && $number <= 441) return $talentCache[$cardID] = "DRACONIC";
        else return $talentCache[$cardID] = "NONE";
      case "DYN":
        return $talentCache[$cardID] = ($number == 612 ? "LIGHT" : "NONE");
    }
  }
  switch ($cardID) {
    case "teklovossen_the_mechropotent":
    case "teklovossen_the_mechropotentb":
    case "levia_redeemed":
    case "blasmophet_levia_consumed":
      return $talentCache[$cardID] = "SHADOW";
    default:
      break;
  }
  $card = GetClass($cardID, 0);
  if ($card != "-") {
    $specialTalent = $card->SpecialTalent();
    if ($specialTalent != "-") return $talentCache[$cardID] = $specialTalent;
  }
  return $talentCache[$cardID] = GeneratedCardTalent($cardID);
}

//Minimum cost of the card
function CardCost($cardID, $from="-", $index=-1, $base=false)
{
  $cardID = BlindCard($cardID, true);
  $cardID = ShiyanaCharacter($cardID);
  static $generatedCostCache = [];
  if (isset($generatedCostCache[$cardID])) return $generatedCostCache[$cardID];
  $set = CardSet($cardID);
  switch ($cardID) {
    case "imposing_visage_blue":
      return 3;
    case "mighty_windup_red":
    case "mighty_windup_yellow":
    case "mighty_windup_blue":
    case "agile_windup_red":
    case "agile_windup_yellow":
    case "agile_windup_blue":
    case "vigorous_windup_red":
    case "vigorous_windup_yellow":
    case "fruits_of_the_forest_blue":
    case "fruits_of_the_forest_yellow":
    case "fruits_of_the_forest_red":
    case "vigorous_windup_blue":
    case "bam_bam_yellow":
    case "outside_interference_blue":
    case "fearless_confrontation_blue":
    case "burn_bare":
    case "light_up_the_leaves_red":
      if ($base) return 3;
      if (GetResolvedAbilityType($cardID, "HAND") == "I" && $from == "HAND") return 0;
      return 3;
    case "MST000_inner_chi_blue":
    case "MST010_inner_chi_blue":
    case "MST032_inner_chi_blue":
    case "MST053_inner_chi_blue":
    case "MST095_inner_chi_blue":
    case "MST096_inner_chi_blue":
    case "MST097_inner_chi_blue":
    case "MST098_inner_chi_blue":
    case "MST099_inner_chi_blue":
    case "MST100_inner_chi_blue":
    case "MST101_inner_chi_blue":
    case "MST102_inner_chi_blue":
    case "nitro_mechanoidc":
      return -1;
    case "trip_the_light_fantastic_blue":
    case "trip_the_light_fantastic_yellow":
    case "trip_the_light_fantastic_red":
    case "tip_off_red":
    case "tip_off_yellow":
    case "tip_off_blue":
      if (GetResolvedAbilityType($cardID, "HAND") == "I" && $from == "HAND") return 0;
      return 1;
    case "haunting_rendition_red":
    case "mental_block_blue":
      if (GetResolvedAbilityType($cardID, "HAND") == "I" && $from == "HAND") return 0;
      return -1;
    case "chorus_of_the_amphitheater_red":
    case "chorus_of_the_amphitheater_yellow":
    case "chorus_of_the_amphitheater_blue":
      if (GetResolvedAbilityType($cardID, "HAND") == "I") return 0;
      return 2;
    case "photon_splicing_red":
    case "photon_splicing_yellow":
    case "photon_splicing_blue":
      if (GetResolvedAbilityType($cardID, "HAND") == "I") return 0;
      return 1;
    case "two_sides_to_the_blade_red":
    case "roiling_fissure_blue":
      return 1;
    case "spark_of_genius_yellow":
      if ($from == "LAYER") {
        $Layer = new Layer($index);
        return $Layer->DynCost();
      }
      else return 0;
    default:
      break;
  }
  $card = GetClass($cardID, 0);
  if ($card != "-") {
    $specialCost = $card->SpecialCost();
    if ($specialCost != -1) return $specialCost;
    return $card->CardCost($from, $base);
  }
  if ($set != "DUM") {
    return $generatedCostCache[$cardID] = GeneratedCardCost($cardID);
  }
}

function AbilityCost($cardID)
{
  global $currentPlayer, $phase;
  $cardID = ShiyanaCharacter($cardID);
  $set = CardSet($cardID);
  $class = CardClass($cardID);
  $subtype = CardSubtype($cardID);
  if ($cardID == "restless_coalescence_yellow") {
    $abilityType = GetResolvedAbilityType($cardID, "PLAY");
    if ($abilityType == "I") return 0;
  }
  $auraAttackCosts = AuraAttackCosts($currentPlayer, $cardID);
  if ($auraAttackCosts != -1) return $auraAttackCosts;
  if (GetResolvedAbilityType($cardID, "PLAY") == "AA") {
    $allyAttackCosts = AllyAttackCosts($currentPlayer, $cardID);
    if ($allyAttackCosts != -1) return $allyAttackCosts;
  }
  if (DelimStringContains($subtype, "Dragon") && SearchCharacterActive($currentPlayer, "storm_of_sandikai")) return 0;
  $card = GetClass($cardID, $currentPlayer);
  if ($card != "-") {
    $cost = $card->AbilityCost();
    return $cost;
  }
  static $setCostFunctions = [
    "WTR" => "WTRAbilityCost", "ARC" => "ARCAbilityCost", "CRU" => "CRUAbilityCost",
    "MON" => "MONAbilityCost", "ELE" => "ELEAbilityCost", "EVR" => "EVRAbilityCost",
    "UPR" => "UPRAbilityCost", "DVR" => "DVRAbilityCost", "RVD" => "RVDAbilityCost",
    "DYN" => "DYNAbilityCost", "OUT" => "OUTAbilityCost", "DTD" => "DTDAbilityCost",
    "TCC" => "TCCAbilityCost", "EVO" => "EVOAbilityCost", "HVY" => "HVYAbilityCost",
    "AKO" => "AKOAbilityCost", "MST" => "MSTAbilityCost", "ROS" => "ROSAbilityCost",
    "TER" => "TERAbilityCost", "AIO" => "AIOAbilityCost", "AJV" => "AJVAbilityCost",
    "HNT" => "HNTAbilityCost", "AMX" => "AMXAbilityCost", "SEA" => "SEAAbilityCost",
    "AST" => "ASTAbilityCost", "AGB" => "AGBAbilityCost", "MPG" => "MPGAbilityCost",
    "SUP" => "SUPAbilityCost", "APS" => "APSAbilityCost", "ARR" => "ARRAbilityCost",
    "AAC" => "AACAbilityCost", "PEN" => "PENAbilityCost",
  ];
  if (isset($setCostFunctions[$set])) return $setCostFunctions[$set]($cardID);
  switch ($cardID) {
    case "riggermortis_yellow": return 1;
    case "bravo_flattering_showman": return 2;
    default: return 0;
  }
}

function DynamicCost($cardID)
{
  global $currentPlayer, $Stack;
  $otherPlayer = 3 - $currentPlayer;
  $cardID = BlindCard($cardID, true);
  $card = GetClass($cardID, $currentPlayer);
  if ($card != "-") return $card->DynamicCost();
  switch ($cardID) {
    case "spark_of_genius_yellow":
      return "0,2,4,6,8,10,12";
    case "imposing_visage_blue":
      return "3,4,5,6,7,8,9,10,11,12,13,14,15";
    case "hyper_scrapper_blue":
      $myItemsCount = SearchCount(SearchDiscard($currentPlayer, "", "Item"));
      return GetIndices($myItemsCount + 1);
    case "moonshot_yellow":
      return "0,2,4,6,8,10,12,14,16,18,20";
    case "meganetic_lockwave_blue":
      return "0,3,6,9,12,15,18,21,24,27,30";
    case "system_reset_yellow":
      return "0,1,2,3,4,5,6,7,8,9,10,11,12,13,14,15,16,17,18,19,20";
    case "tectonic_rift_blue":
    case "up_the_ante_blue":
    case "visit_anvilheim_blue":
      return "0,1,2,3,4,5,6,7,8,9,10,11,12,13,14,15";
    case "sonata_fantasmia_blue":
    case "germinate_blue":
      if(SearchCurrentTurnEffectsAny(["bloodsheath_skeleta-NAA", "bloodsheath_skeleta-AA"], $currentPlayer)) {
        return "0,2,4,6,8,10,12,14,16,18,20,22,24,26,28,30,32,34,36,38,40,42,44,46,48,50,52,54,56,58,60,62,64,66,68,70,72,74,76,78,80,82,84,86,88,90,92,94,96,98,100,102,104,106,108,110";
      }
      return "0,2,4,6,8,10,12,14,16,18,20";
    case "reel_in_blue":
      return "0,1,2,3,4,5,6,7,8,9,10,11,12";
    case "sonata_galaxia_red":
      if(SearchCurrentTurnEffectsAny(["bloodsheath_skeleta-NAA", "bloodsheath_skeleta-AA"], $currentPlayer)) {
        return "0,2,4,6,8,10,12,14,16,18,20,22,24,26,28,30,32,34,36,38,40,42,44,46,48,50,52,54,56,58,60,62,64,66,68,70,72,74,76,78,80,82,84,86,88,90,92,94,96,98,100,102,104,106,108,110";
      }
      return "0,2,4,6,8,10,12,14,16,18,20,22,24,26,28,30,32,34,36,38,40,42,44,46,48,50,52,54,56,58,60";
    case "supercell_blue":
      return GetIndices(SearchCount(SearchItemsByName($currentPlayer, "Hyper Driver")) + 1);
    case "roiling_fissure_blue":
      return "1,2,3,4,5,6,7,8,9,10,11,12,13,14,15";
    default:
      return "";
  }
}

function PitchValue($cardID)
{
  $cardID = BlindCard($cardID, true);
  if (!$cardID) return "";
  static $pitchCache = [];
  if (isset($pitchCache[$cardID])) return $pitchCache[$cardID];
  if ($cardID == "goldfin_harpoon_yellow") return $pitchCache[$cardID] = -1;
  $cardType = CardType($cardID);
  if ($cardType == "M" || CardSubType($cardID) == "Landmark") return $pitchCache[$cardID] = -1;
  $set = CardSet($cardID);
  switch ($cardID) {
    case "MST000_inner_chi_blue":
    case "MST010_inner_chi_blue":
    case "MST032_inner_chi_blue":
    case "MST053_inner_chi_blue":
    case "MST095_inner_chi_blue":
    case "MST096_inner_chi_blue":
    case "MST097_inner_chi_blue":
    case "MST098_inner_chi_blue":
    case "MST099_inner_chi_blue":
    case "MST100_inner_chi_blue":
    case "MST101_inner_chi_blue":
    case "MST102_inner_chi_blue":
      return 3;
    case "nitro_mechanoida":
      return -1;
    default:
      break;
  }
  if ($set == "LGS") {
    switch ($cardID) {
      case "jack_o_lantern_red":
        return 1;
      case "jack_o_lantern_yellow":
        return 2;
      case "jack_o_lantern_blue":
        return 3;
      default:
        break;
    }
  }
  $card = GetClass($cardID, 0);
  if ($card != "-") {
    $specialPitch = $card->SpecialPitch();
    if ($specialPitch != -1) return $pitchCache[$cardID] = $specialPitch;
  }
  if ($set != "DUM") {
    return $pitchCache[$cardID] = GeneratedPitchValue($cardID);
  }
}

function BlockValue($cardID, $player="-", $from="-", $blocking=true)
{
  global $defPlayer, $combatChain, $CS_Num6PowPutIntoBanish;
  $lyathActive = false;
  $lyathShoes = false;
  static $skipLyathFroms = ["HAND"=>true,"DECK"=>true,"ARS"=>true,"DISCARD"=>true,"BANISH"=>true,"PITCH"=>true,"GY"=>true];
  if (!isset($skipLyathFroms[$from])) {
    $lyathActive = !$blocking && (SearchCharacterActive($player, "lyath_goldmane_vile_savant")
      || SearchCharacterActive($player, "lyath_goldmane")
      || SearchCurrentTurnEffects("lyath_goldmane_vile_savant-SHIYANA", $player)
      || (SearchCurrentTurnEffects("lyath_goldmane-SHIYANA", $player) && SearchCharacterActive($player, GetPlayerCharacter($player)[0])));
    $lyathShoes = SearchCurrentTurnEffects("walk_in_my_shoes_yellow", $player) && TypeContains($cardID, "AA");
  }
  $block = -2;
  $cardID = BlindCard($cardID, true);
  switch ($cardID) { //cards with a mistake in GeneratedBlockValue
    case "the_librarian":
      $block = 2;
      break;
    case "gallow_end_of_the_line_yellow":
    case "boo_resident_spook_yellow":
    case "bubba_lubba_run_aground_yellow":
      $block = -1;
      break;
    default:
      break;
  }
  $card = GetClass($cardID, 0);
  if ($card != "-") {
    $specialBlock = $card->SpecialBlock();
    if ($specialBlock != -1) {
      $block = $specialBlock;
      if ($block == -2) $block = -1; // let -2 force a null block value
    }
  }
  if (!$cardID) return "";
  $set = CardSet($cardID);
  switch ($cardID) {
    case "mutated_mass_blue":
      $block = SearchPitchForNumCosts($defPlayer) * 2;
      break;
    case "arcanite_fortress":
      $block = SearchCount(SearchMultiZone($defPlayer, "MYCHAR:type=E;nameIncludes=Arcanite"));
      break;
    case "base_of_the_mountain":
      $blockVal = 0;
      $countCombatChain = count($combatChain);
      $combatChainPieces = CombatChainPieces();
      for ($i = 0; $i < $countCombatChain; $i += $combatChainPieces) {
        if ((TypeContains($combatChain[$i], "A") || TypeContains($combatChain[$i], "AA")) && $combatChain[$i + 1] == $defPlayer) ++$blockVal;
      }
      $block = $blockVal;
      break;
    case "diabolic_offering_blue":
      $block = GetClassState($player, $CS_Num6PowPutIntoBanish) > 0 ? 6 : 0;
    default:
      break;
  }
  if ($block == -2) { //it hasn't been set yet
    if ($set != "DUM") {
      if ($set != "MON" && $set != "DYN" && $set != "MST" && $set != "HNT" && $cardID != "teklovossen_the_mechropotent" && $cardID != "teklovossen_the_mechropotentb" || intval(substr(SetID($cardID), 3)) < 400) $block = GeneratedBlockValue($cardID);
    }
  }
  if ($block == -2) { //it hasn't been set yet
    switch ($cardID) {
      case "minerva_themis":
      case "lady_barthimont":
      case "lord_sutcliffe":
        $block = 3;
        break;
      case "nitro_mechanoidb":
        $block = 5;
        break;
      case "teklovossen_the_mechropotentb":
        $block = 6;
        break;
      case "nitro_mechanoida":
      case "teklovossen_the_mechropotent":
      case "DUMMYDISHONORED":
      case "MST000_inner_chi_blue":
      case "MST010_inner_chi_blue":
      case "MST032_inner_chi_blue":
      case "MST053_inner_chi_blue":
      case "MST095_inner_chi_blue":
      case "MST096_inner_chi_blue":
      case "MST097_inner_chi_blue":
      case "MST098_inner_chi_blue":
      case "MST099_inner_chi_blue":
      case "MST100_inner_chi_blue":
      case "MST101_inner_chi_blue":
      case "MST102_inner_chi_blue":
        $block = -1;
        break;
      case "evo_recall_blue_equip":
      case "evo_heartdrive_blue_equip":
      case "evo_shortcircuit_blue_equip":
        $block = 0;
        break;
      case "the_hand_that_pulls_the_strings":
        $block = 4;
        break;
      default:
        return 3;
    }
  }
  if ($block == -1 || $block == -2) return -1; //it should never be -2, but being careful
  elseif ($lyathActive && !$blocking) $block = ceil($block / 2); // lyath debuff handled elsewhere when a card is defending
  if ($lyathShoes) $block = ceil($block / 2);
  return $block;
}

function PowerValue($cardID, $player="-", $from="CC", $index=-1, $base=false, $attacking=false)
{
  global $mainPlayer, $CS_NumNonAttackCards, $CS_Num6PowDisc, $CS_NumAuras, $CS_NumCardsDrawn, $CS_Num6PowPutIntoBanish;
  global $practiceDummyWeaponPower;
  if (!$cardID) return 0;
  $set = CardSet($cardID);
  $subtype = CardSubtype($cardID);
  $defPlayer = OtherPlayer($mainPlayer);
  $player = $player == "-" ? $mainPlayer : $player;
  $lyathActive = false;
  $lyathShoes = false;
  static $skipLyathFromsPow = ["HAND"=>true,"DECK"=>true,"ARS"=>true,"DISCARD"=>true,"BANISH"=>true,"PITCH"=>true,"GY"=>true];
  if (!$attacking && !isset($skipLyathFromsPow[$from])) {
    $lyathActive = SearchCharacterActive($player, "lyath_goldmane_vile_savant")
      || SearchCharacterActive($player, "lyath_goldmane")
      || SearchCurrentTurnEffects("lyath_goldmane_vile_savant-SHIYANA", $player)
      || (SearchCurrentTurnEffects("lyath_goldmane-SHIYANA", $player) && SearchCharacterActive($player, GetPlayerCharacter($player)[0]));
    $lyathShoes = SearchCurrentTurnEffects("walk_in_my_shoes_yellow", $player) && TypeContains($cardID, "AA");
  }
  //Only weapon that gains power, NOT on their attack
  if (!$base) {
    $basePower = PowerValue($cardID, $player, $from, $index, true);
    $card = GetClass($cardID, $player);
    if ($card != "-") return $card->WeaponPowerModifier($basePower, $from);
    switch ($cardID) {
      case "summit_the_unforgiving": return CheckHeavy($mainPlayer) ? $basePower + 2 : $basePower;
      case "nebula_blade": return GetClassState($mainPlayer, $CS_NumNonAttackCards) > 0 ? $basePower+3 : $basePower;
      case "titans_fist": return SearchCount(SearchPitch($mainPlayer, minCost: 3)) >= 1 ? $basePower+1 : $basePower;
      case "hammer_of_havenhold": return SearchPitchForCard($mainPlayer, "chivalry_blue") > -1 ? $basePower+1 : $basePower;
      case "ball_breaker": return GetClassState($mainPlayer, $CS_Num6PowDisc) >= 1 ? $basePower+1 : $basePower;
      case "high_riser": return GetClassState($mainPlayer, $CS_NumCardsDrawn) >= 1 ? $basePower+1 : $basePower;
      case "rotwood_reaper": return GetClassState($mainPlayer, $CS_NumAuras) > 0 ? $basePower+2 : $basePower;
      default: break;
    }
  }
  $cardID = BlindCard($cardID, true);
  $basePower = -1;
  if (DelimStringContains($subtype, "Aura") && ($from == "CC" || $from == "PLAY" || $from == "LAYER") && ClassContains($cardID, "ILLUSIONIST", $player)) {
    if (SearchCharacterForCard($mainPlayer, "luminaris")) $basePower = 1;
    if (SearchCharacterForCard($mainPlayer, "iris_of_reality")) $basePower = 4;
    if (SearchCharacterForCard($mainPlayer, "reality_refractor")) $basePower = 5;
    if (SearchCharacterForCard($mainPlayer, "cosmo_scroll_of_ancestral_tapestry")) {
      if ($index != -1) {
        $basePower = WardAmount($cardID, $mainPlayer, $index);
      }
    }
  }
  switch ($cardID) { // cards with * base power
    case "mutated_mass_blue":
      $basePower = SearchPitchForNumCosts($mainPlayer) * 2;
      break;
    case "spectral_procession_red":
      $basePower = CountAura("spectral_shield", $mainPlayer);
      break;
    case "diabolic_offering_blue":
      $basePower = GetClassState($mainPlayer, $CS_Num6PowPutIntoBanish) > 0 ? 6 : 0;
      break;
    case "tough_as_a_rok_blue":
      $basePower = PlayerHasLessHealth($player) ? 6 : 0;
      break;
    case "rockyard_rodeo_blue":
      $basePower = GetHighestBaseWeaponPower($player);
      break;
    case "blasmophets_boon_blue":
      $basePower = ControlsBlasmo($player) ? 6 : 0;
    default:
      break;
  }
  if ($set != "DUM") {
    if ($set != "MON" && $set != "DYN" || intval(substr(SetID($cardID), 3)) < 400)
    $basePower = $basePower == -1 ? GeneratedPowerValue($cardID) : $basePower;
  }
  $basePower = match ($cardID) {
    "nitro_mechanoidc" => 5,
    "suraya_archangel_of_knowledge" => 4,
    "teklovossen_the_mechropotent" => 6,
    "tusk" => 2, // AI custom weapon
    "wrenchtastic" => isset($practiceDummyWeaponPower) ? intval($practiceDummyWeaponPower) : 4, // AI custom weapon
    "teklovossen_the_mechropotentb" => 6,
    default => $basePower,
  };
  $card = GetClass($cardID, $player);
  if ($card != "-") {
    $specialPower = $card->SpecialPower();
    if ($specialPower != -1) $basePower = $specialPower;
  }
  // Lyath ability is handled elsewhere while attacking
  if ($lyathActive && !$attacking) $basePower = ceil($basePower / 2);
  if ($lyathShoes && !$attacking) $basePower = ceil($basePower / 2);
  if (!is_numeric($basePower)) return -1;
  return $basePower;
}

function HasGoAgain($cardID, $from="-"): bool|int
{
  $card = GetClass($cardID, 0);
  if ($card != "-") return $card->HasGoAgain($from);

  static $goAgainTrue = [
    "spiders_bite" => 1, "nerve_scalpel" => 1, "orbitoclast" => 1, "hunters_klaive" => 1,
    "beckoning_mistblade" => 1, "shifting_winds_of_the_mystic_beast_blue" => 1,
    "wind_chakra_red" => 1, "wind_chakra_yellow" => 1, "wind_chakra_blue" => 1,
    "companion_of_the_claw_red" => 1, "companion_of_the_claw_yellow" => 1, "companion_of_the_claw_blue" => 1,
    "harmony_of_the_hunt_red" => 1, "harmony_of_the_hunt_yellow" => 1, "harmony_of_the_hunt_blue" => 1,
    "tiger_form_incantation_red" => 1, "tiger_form_incantation_yellow" => 1, "tiger_form_incantation_blue" => 1,
    "first_tenet_of_chi_moon_blue" => 1, "first_tenet_of_chi_tide_blue" => 1, "first_tenet_of_chi_wind_blue" => 1,
    "spectral_manifestations_red" => 1, "spectral_manifestations_yellow" => 1, "spectral_manifestations_blue" => 1,
    "tiger_taming_khakkara" => 1,
    "biting_breeze_red" => 1, "biting_breeze_yellow" => 1, "biting_breeze_blue" => 1,
    "untamed_red" => 1, "untamed_yellow" => 1, "untamed_blue" => 1,
    "water_the_seeds_red" => 1, "water_the_seeds_yellow" => 1, "water_the_seeds_blue" => 1,
    "line_it_up_yellow" => 1, "arcane_seeds__life_red" => 1, "burn_up__shock_red" => 1,
    "heartbeat_of_candlehold_blue" => 1, "channel_the_millennium_tree_red" => 1, "earths_embrace_blue" => 1,
    "fry_red" => 1, "fry_yellow" => 1, "fry_blue" => 1,
    "sizzle_red" => 1, "sizzle_yellow" => 1,
    "flourish_yellow" => 1, "thrive_yellow" => 1, "flourish_blue" => 1,
    "harvest_season_red" => 1, "harvest_season_yellow" => 1, "harvest_season_blue" => 1,
    "strong_yield_red" => 1, "strong_yield_yellow" => 1, "strong_yield_blue" => 1,
    "sigil_of_earth_blue" => 1,
    "condemn_to_slaughter_red" => 1, "condemn_to_slaughter_yellow" => 1, "condemn_to_slaughter_blue" => 1,
    "machinations_of_dominion_blue" => 1, "succumb_to_temptation_yellow" => 1,
    "malefic_incantation_red" => 1, "malefic_incantation_yellow" => 1, "malefic_incantation_blue" => 1,
    "sigil_of_the_arknight_blue" => 1,
    "arcane_cussing_red" => 1, "arcane_cussing_yellow" => 1, "arcane_cussing_blue" => 1,
    "deadwood_dirge_red" => 1, "deadwood_dirge_yellow" => 1, "deadwood_dirge_blue" => 1,
    "sigil_of_deadwood_blue" => 1,
    "exploding_aether_red" => 1, "exploding_aether_yellow" => 1, "exploding_aether_blue" => 1,
    "call_to_the_grave_blue" => 1, "sigil_of_cycles_blue" => 1, "sigil_of_fyendal_blue" => 1,
    "unsheathed_red" => 1, "regrowth__shock_blue" => 1, "heavy_industry_power_plant" => 1,
    "channel_mount_isen_blue" => 1, "hunters_klaive_r" => 1,
    "orb_weaver_spinneret_red" => 1, "orb_weaver_spinneret_yellow" => 1, "orb_weaver_spinneret_blue" => 1,
    "kunai_of_retribution" => 1, "kunai_of_retribution_r" => 1,
    "ignite_red" => 1, "wrath_of_retribution_red" => 1,
    "blood_drop_red" => 1, "blood_line_red" => 1, "blood_runs_deep_red" => 1,
    "devotion_never_dies_red" => 1,
    "fire_tenet_strike_first_red" => 1, "fire_tenet_strike_first_yellow" => 1, "fire_tenet_strike_first_blue" => 1,
    "grow_claws_red" => 1, "grow_claws_yellow" => 1, "grow_claws_blue" => 1,
    "tag_the_target_red" => 1, "tag_the_target_yellow" => 1, "tag_the_target_blue" => 1,
    "trap_and_release_red" => 1, "trap_and_release_yellow" => 1, "trap_and_release_blue" => 1,
    "sharpened_senses_yellow" => 1,
    "twist_and_turn_red" => 1, "twist_and_turn_yellow" => 1, "twist_and_turn_blue" => 1,
    "agility_stance_yellow" => 1, "flurry_stance_red" => 1, "power_stance_blue" => 1,
    "cut_deep_red" => 1, "cut_deep_yellow" => 1, "cut_deep_blue" => 1,
    "hunt_a_killer_red" => 1, "hunt_a_killer_yellow" => 1, "hunt_a_killer_blue" => 1,
    "knife_through_butter_red" => 1, "knife_through_butter_yellow" => 1, "knife_through_butter_blue" => 1,
    "point_of_engagement_red" => 1, "point_of_engagement_yellow" => 1, "point_of_engagement_blue" => 1,
    "sworn_vengeance_red" => 1, "sworn_vengeance_yellow" => 1, "sworn_vengeance_blue" => 1,
    "coat_of_allegiance" => 1, "oath_of_loyalty_red" => 1, "hunt_to_the_ends_of_rathe_red" => 1,
    "up_sticks_and_run_red" => 1, "up_sticks_and_run_yellow" => 1, "up_sticks_and_run_blue" => 1,
    "pick_up_the_point_red" => 1, "pick_up_the_point_yellow" => 1, "pick_up_the_point_blue" => 1,
    "poisoned_blade_red" => 1, "poisoned_blade_yellow" => 1, "poisoned_blade_blue" => 1,
    "savor_bloodshed_red" => 1,
    "cut_from_the_same_cloth_red" => 1, "cut_from_the_same_cloth_yellow" => 1, "cut_from_the_same_cloth_blue" => 1,
    "dual_threat_yellow" => 1, "relentless_pursuit_blue" => 1, "outed_red" => 1, "trot_along_blue" => 1,
    "public_bounty_red" => 1, "public_bounty_yellow" => 1, "public_bounty_blue" => 1,
    "roiling_fissure_blue" => 1, "spur_locked_blue" => 1,
    "jack_o_lantern_red" => 1, "jack_o_lantern_yellow" => 1, "jack_o_lantern_blue" => 1,
    "flying_high_red" => 1, "flying_high_yellow" => 1, "flying_high_blue" => 1,
  ];
  static $goAgainFalse = [
    "healing_potion_blue" => 1, "potion_of_strength_blue" => 1, "imperial_seal_of_command_red" => 1,
    "optekal_monocle_blue" => 1, "imperial_edict_red" => 1, "induction_chamber_red" => 1,
    "convection_amplifier_red" => 1,
    "teklo_plasma_pistol" => 1,
    "great_library_of_solana" => 1, "plasma_barrel_shot" => 1,
    "kelpie_tangled_mess_yellow" => 1, "cutty_shark_quick_clip_yellow" => 1,
    "onyx_amulet_blue" => 1, "pearl_amulet_blue" => 1, "pounamu_amulet_blue" => 1,
    "performance_bonus_red" => 1, "performance bonus_yellow" => 1, "performance_bonus_blue" => 1,
  ];
  if (isset($goAgainTrue[$cardID])) return true;
  if (isset($goAgainFalse[$cardID])) return false;
  return match ($cardID) {
    "war_cry_of_themis_yellow" => GetResolvedAbilityType($cardID) == "A",
    "limpit_hop_a_long_yellow" => $from == "ATTACK",
    default => GeneratedGoAgain($cardID),
  };
}

function TriggerTargets($cardID)
{
  return match($cardID) {
    "blast_to_oblivion_red" => "aura_permanent",
    "blast_to_oblivion_yellow" => "aura_permanent",
    "blast_to_oblivion_blue" => "aura_permanent",
    "figment_of_ravages_yellow" => "any_arcane",
    "azvolai" => "any_arcane",
    "verdance", "verdance_thorn_of_the_rose" => "any_arcane",
    "leave_them_hanging_red" => "any_hero",
    "channel_the_tranquil_domain_yellow" => "aura_permanent",
    default => ""
  };
}

function GetAbilityType($cardID, $index = -1, $from = "-", $player="-")
{
  global $currentPlayer, $mainPlayer;
  $player = $player == "-" ? $currentPlayer : $player;
  $cardID = ShiyanaCharacter($cardID);
  $card = GetClass($cardID, $currentPlayer);
  if ($card != "-") {
    $abilityType = $card->AbilityType($index, $from);
    if ($abilityType != "") return $abilityType;
  }
  $subtype = CardSubtype($cardID);
  if ($from == "PLAY" && ClassContains($cardID, "ILLUSIONIST", $player) && DelimStringContains($subtype, "Aura")) {
    if (SearchCharacterForCard($currentPlayer, "luminaris") || SearchCharacterForCard($player, "iris_of_reality") || SearchCharacterForCard($player, "reality_refractor")) return "AA";
  }
  if ($from == "PLAY" && DelimStringContains($subtype, "Aura") && SearchCharacterForCard($player, "cosmo_scroll_of_ancestral_tapestry") && HasWard($cardID, $player) && $player == $mainPlayer) return "AA";
  if (DelimStringContains($subtype, "Dragon") && SearchCharacterActive($player, "storm_of_sandikai")) return "AA";
  if ($from == "PLAY" && SubtypeContains($cardID, "Zombie", $player) && SearchCharacterForCard($player, "vox_necropolis")) {
    return "AA";
  }
  if ($from == "PLAY" && (SearchCurrentTurnEffects("consuming_appetite_yellow", $player ) || SearchCurrentTurnEffects("consuming_command_blue", $player )) && NameOverride($cardID, $player) == "Blasmophet, the Insatiable Hunger") {
    return "AA";
  }
  $setResult = match(CardSet($cardID)) {
    "WTR" => WTRAbilityType($cardID, $index, $from),
    "ARC" => ARCAbilityType($cardID, $index),
    "CRU" => CRUAbilityType($cardID, $index),
    "MON" => MONAbilityType($cardID, $index, $from),
    "ELE" => ELEAbilityType($cardID, $index, $from),
    "EVR" => EVRAbilityType($cardID, $index, $from),
    "UPR" => UPRAbilityType($cardID, $index),
    "DVR" => DVRAbilityType($cardID),
    "RVD" => RVDAbilityType($cardID),
    "DYN" => DYNAbilityType($cardID, $index),
    "OUT" => OUTAbilityType($cardID, $index),
    "DTD" => DTDAbilityType($cardID, $index),
    "TCC" => TCCAbilityType($cardID, $index),
    "EVO" => EVOAbilityType($cardID, $index, $from),
    "HVY" => HVYAbilityType($cardID, $index, $from),
    "AKO" => AKOAbilityType($cardID, $index, $from),
    "MST" => MSTAbilityType($cardID, $index, $from),
    "AAZ" => AAZAbilityType($cardID, $index, $from),
    "ROS" => ROSAbilityType($cardID),
    "ASB" => ASBAbilityType($cardID, $index),
    "TER" => TERAbilityType($cardID),
    "AIO" => AIOAbilityType($cardID, $index, $from),
    "AJV" => AJVAbilityType($cardID),
    "HNT" => HNTAbilityType($cardID),
    "AST" => ASTAbilityType($cardID),
    "AMX" => AMXAbilityType($cardID),
    "SEA" => SEAAbilityType($cardID, $from),
    "ASR" => ASRAbilityType($cardID),
    "AGB" => AGBAbilityType($cardID, $from),
    "MPG" => MPGAbilityType($cardID, $from),
    "SUP" => SUPAbilityType($cardID, $index, $from),
    "APS" => APSAbilityType($cardID),
    "ARR" => ARRAbilityType($cardID),
    "AAC" => AACAbilityType($cardID),
    "PEN" => PENAbilityType($cardID),
    default => null,
  };
  if ($setResult !== null) return $setResult;
  switch ($cardID) {
    case "blaze_firemind": return "I";
    case "riggermortis_yellow": return $from == "PLAY" ? "AA" : "A";
    case "magrar":
    case "bravo_flattering_showman": return "A";
    case "tusk": // AI custom weapon
    case "wrenchtastic": return "AA"; // AI custom weapon
    default:
      return "";
  }
}

function GetAbilityTypes($cardID, $index = -1, $from = "-"): string
{
  global $currentPlayer;
  $card = GetClass($cardID, 1);
  if ($card != "-") $abilityTypes = $card->GetAbilityTypes($index, $from);
  else $abilityTypes = match ($cardID) {
    "guardian_of_the_shadowrealm_red" => $from == "BANISH" ? "A" : "",
    "teklo_plasma_pistol", "jinglewood_smash_hit", "plasma_barrel_shot" => "A,AA",

    "mighty_windup_red", "mighty_windup_yellow", "mighty_windup_blue", 
    "agile_windup_red", "agile_windup_yellow", "agile_windup_blue", 
    "vigorous_windup_red", "vigorous_windup_yellow", "vigorous_windup_blue", 
    "trip_the_light_fantastic_red", "trip_the_light_fantastic_yellow", "trip_the_light_fantastic_blue", 
    "fruits_of_the_forest_red", "fruits_of_the_forest_yellow", "fruits_of_the_forest_blue", 
    "reapers_call_red", "reapers_call_yellow", "reapers_call_blue",
    "tip_off_red", "tip_off_yellow", "tip_off_blue", 
    "outside_interference_blue", "fearless_confrontation_blue" => "I,AA",

    "chorus_of_the_amphitheater_red", "chorus_of_the_amphitheater_yellow", "chorus_of_the_amphitheater_blue", 
    "arcane_twining_red", "arcane_twining_yellow", "arcane_twining_blue", 
    "photon_splicing_red", "photon_splicing_yellow", "photon_splicing_blue", 
    "war_cry_of_themis_yellow", "burn_bare", "light_up_the_leaves_red" => "I,A",

    "haunting_rendition_red", "mental_block_blue" => "B,I",
    "shelter_from_the_storm_red" => $from == "HAND" ? "I,DR" : "-,DR",
    "war_cry_of_bellona_yellow" => "I,AR",

    "chum_friendly_first_mate_yellow" => ($from != "PLAY") ? "" : "I,AA",
    "anka_drag_under_yellow" => ($from != "PLAY") ? "" : "I,AA",
    "moray_le_fay_yellow" => ($from != "PLAY") ? "" : "I,AA",
    "shelly_hardened_traveler_yellow" => ($from != "PLAY") ? "" : "I,AA",
    "sawbones_dock_hand_yellow" => ($from != "PLAY") ? "" : "I,AA",
    "chowder_hearty_cook_yellow" => ($from != "PLAY") ? "" : "I,AA",
    "kelpie_tangled_mess_yellow" => ($from != "PLAY") ? "" : "A,AA",
    "cutty_shark_quick_clip_yellow" => ($from != "PLAY") ? "" : "A,AA",
    "bam_bam_yellow" => "I,AA",
    "deny_redemption_red" => "I,AA",
    "cogwerx_blunderbuss" => "I,AA",
    default => "",
  };
  if ($abilityTypes != "" && SearchCharacterAlive($currentPlayer, "vox_necropolis") && SubtypeContains($cardID, "Zombie"))
    $abilityTypes .= ",AA";
  return $abilityTypes;
}

function NameBlocked($cardID, $index, $from, $pitch=false, $nameGiven=false) {
  global $mainPlayer, $defPlayer;
  if (!$pitch && SearchCurrentTurnEffectsForIndex("imperial_edict_red", $mainPlayer) != -1
    && SearchCurrentTurnEffects("imperial_edict_red-" . GamestateSanitize(CardName($cardID)), $mainPlayer)) return true;
  $fromHand = $from == "HAND";
  if (!$fromHand && !$pitch) return false;
  $checkAuras = $fromHand && !$pitch;
  if (SearchItemForIndex("null_time_zone_blue", $mainPlayer) == -1 && SearchItemForIndex("null_time_zone_blue", $defPlayer) == -1
    && (!$checkAuras || (!SearchAuras("leave_em_speechless_blue", $mainPlayer) && !SearchAuras("leave_em_speechless_blue", $defPlayer)))) return false;

  $cardName = $nameGiven ? $cardID : NameOverride($cardID);
  $sanitizedName = GamestateSanitize($cardName);

  if (SearchItemForModalities($sanitizedName, $mainPlayer, "null_time_zone_blue") != -1) return true;
  if (SearchItemForModalities($sanitizedName, $defPlayer, "null_time_zone_blue") != -1) return true;

  if ($checkAuras) {
    if (SearchAuraForModalities($sanitizedName, $mainPlayer, "leave_em_speechless_blue") != -1) return true;
    if (SearchAuraForModalities($sanitizedName, $defPlayer, "leave_em_speechless_blue") != -1) return true;
  }
  return false;
}

//used to get modal ability names of cards with "simple" conditions, ie. no targeting
function GetEasyAbilityNames($cardID, $index, $from, $allNames=false) {
  global $mainPlayer, $currentPlayer, $defPlayer, $layers, $combatChain, $actionPoints, $CombatChain, $Stack;
  $layerCount = count($layers);
  $abilityTypes = GetAbilityTypes($cardID, $index, $from);
  $nameBlocked = NameBlocked($cardID, $index, $from);
  $instantRestricted = InstantRestricted($cardID, $from, $index);
  switch ($abilityTypes) {
    case "I,AA":
      if ($allNames) return "Ability,Attack";
      $names = ["-", "-"];
      //can it ability?
      if ($from == "HAND" && !$instantRestricted)
        $names[0] = "Ability"; //don't let it target itself
      // can it attack?
      $actionAttack = count($combatChain) == 0 && ($layerCount <= LayerPieces() || IsResolutionStep()) && $actionPoints > 0;
      $instantAttack = CanPlayAsInstant($cardID, $index, $from, skipAbilities:true);
      if ($currentPlayer == $mainPlayer && ($actionAttack || $instantAttack)) {
        if (!$nameBlocked && CanAttack($cardID, $from, $index, type:"AA", AQCheck:$instantAttack)) {
          // there has to be a better way to handle this
          if (SearchCurrentTurnEffects("oath_of_loyalty_red", $currentPlayer) && !SearchCurrentTurnEffects("fealty", $currentPlayer)) {
            $names[1] = "-";
          }
          elseif ($from != "ARS" && $from != "-" && SearchCurrentTurnEffects("three_of_a_kind_red", $currentPlayer)) {
            $names[1] = "-";
          }
          else {
            $names[1] = "Attack";
          }
        }
      }
      $names = $names[1] == "-" ? $names[0] : implode(",", $names);
      return $names;
    case "I,A":
      if ($allNames) return "Ability,Action";
      $names = ["-", "-"];
      //can it ability?
      if ($from == "HAND" && !$instantRestricted) $names[0] = "Ability";
      //can it be played?
      if (CanPlayNAA($cardID, $from, $index)) $names[1] = "Action";
      if ($names[1] == "-") return $names[0];
      return implode(",", $names);
    case "I,AR":
      // TODO
      $names = ["-", "-"];
      //can it ability?
      if ($from == "HAND" && !$instantRestricted) $names[0] = "Ability";
      else return "-,Action";
      //can it be played?
      if (CanPlayNAA($cardID, $from, $index)) $names[1] = "Action";
      if ($names[1] == "-") return $names[0];
      return implode(",", $names);
    default:
    return "";
  }
}

function GetAbilityNames($cardID, $index = -1, $from = "-", $facing = "-", $allNames = false): string
{
  global $currentPlayer, $mainPlayer, $combatChain, $layers, $actionPoints, $CS_PlayIndex, $CS_NumActionsPlayed;
  global $defPlayer, $CombatChain, $Stack;
  $auras = &GetAuras($currentPlayer);
  $names = "";
  $nameBlocked = NameBlocked($cardID, $index, $from);
  $layerCount = count($layers);
  //don't count resolution step as a layer blocking actions
  if (SearchLayersForPhase("RESOLUTIONSTEP") != -1) $layerCount -= LayerPieces();
  if ($index == -1) $index = GetClassState($currentPlayer, $CS_PlayIndex);
  $card = GetClass($cardID, $currentPlayer);
  if ($card != "-") {
    $names = $card->GetAbilityNames($index, $from, $nameBlocked, $layerCount, $facing, $allNames);
    if ($names == "") return $names;
    if (SearchCharacterAlive($currentPlayer, "vox_necropolis") && SubtypeContains($cardID, "Zombie") && CanAttack($cardID, $from, $index)) {
      $names .= ",Attack";
    }
    return $names;
  }
  $instantRestricted = InstantRestricted($cardID, $from, $index);
  switch ($cardID) {
    case "teklo_plasma_pistol":
      if ($allNames) return "Add_a_steam_counter,Attack";
      if (!is_numeric($index) || $index == -1) return "";
      $rv = SearchLayersForPhase("RESOLUTIONSTEP") == -1 ? "Add_a_steam_counter" : "-";
      if (GetPlayerCharacter($currentPlayer)[$index + 2] > 0 && !SearchCurrentTurnEffects("kabuto_of_imperial_authority", $mainPlayer)) $rv .= ",Attack";
      return $rv;
    case "plasma_barrel_shot":
      if ($allNames) return "Add_a_steam_counter,Attack";
      if (!is_numeric($index) || $index == -1) return "";
      $CharacterCard = new CharacterCard($index, $currentPlayer);
      $rv = SearchLayersForPhase("RESOLUTIONSTEP") == -1 ? "Add_a_steam_counter" : "-";
      if ($CharacterCard->NumCounters() > 0 && !SearchCurrentTurnEffects("kabuto_of_imperial_authority", $mainPlayer) && $CharacterCard->NumUses() > 0) $rv .= ",Attack";
      return $rv;
    case "jinglewood_smash_hit":
      if ($allNames) return "Create_tokens,Smash_Jinglewood";
      if ($index == -1) return "";
      return "Create_tokens,Smash_Jinglewood";
    case "mighty_windup_red":
    case "mighty_windup_yellow":
    case "mighty_windup_blue":
    case "agile_windup_red":
    case "agile_windup_yellow":
    case "agile_windup_blue":
    case "vigorous_windup_red":
    case "vigorous_windup_yellow":
    case "vigorous_windup_blue":
    case "trip_the_light_fantastic_red":
    case "trip_the_light_fantastic_yellow":
    case "trip_the_light_fantastic_blue":
    case "fruits_of_the_forest_red":
    case "fruits_of_the_forest_yellow":
    case "fruits_of_the_forest_blue":
    case "reapers_call_red":
    case "reapers_call_yellow":
    case "reapers_call_blue":
    case "tip_off_red":
    case "tip_off_yellow":
    case "tip_off_blue":
    case "deny_redemption_red":
    case "bam_bam_yellow":
    case "outside_interference_blue":
    case "chorus_of_the_amphitheater_red":
    case "chorus_of_the_amphitheater_yellow":
    case "chorus_of_the_amphitheater_blue":
    case "arcane_twining_red":
    case "arcane_twining_yellow":
    case "arcane_twining_blue":
    case "photon_splicing_red":
    case "photon_splicing_yellow":
    case "photon_splicing_blue":
    case "war_cry_of_themis_yellow":
      return GetEasyAbilityNames($cardID, $index, $from, $allNames);
    case "haunting_rendition_red": case "mental_block_blue":
      if ($allNames) return "Block,Ability";
      if ($instantRestricted) return "-";
      return "Block,Ability";
    case "burn_bare":
      if ($allNames) return "Ability,Action";
      $names = ["-", "-"];
      //can it ability?
      if ($from == "HAND" && IsPhantasmActive() && !$instantRestricted) $names[0] = "Ability";
      else return "-,Action";
      //can it be played?
      if (CanPlayNAA($cardID, $from, $index)) $names[1] = "Action";

      if ($names[1] == "-") return $names[0];
      return implode(",", $names);
    case "shelter_from_the_storm_red":
      if ($allNames) return "Ability,Defense Reaction";
      $names = ["-", "-"];
      if ($from == "HAND" && !$instantRestricted) $names[0] = "Ability";
      $dominateRestricted = $from == "HAND" && CachedDominateActive() && CachedNumDefendedFromHand() >= 1 && NumDefendedFromHand() >= 1;
      $restriction = "";
      $effectRestricted = !CanBlock($cardID, $from) || !IsDefenseReactionPlayable($cardID, $from, played:true) || EffectPlayCardConstantRestriction($cardID, $restriction, "", true);
      
      if ($currentPlayer == $defPlayer && count($combatChain) > 0 && !$dominateRestricted && !$effectRestricted && IsReactionPhase() && IsHeroAttackTarget() && !$nameBlocked) {
        $names[1] = "Defense Reaction";
      }
      if ($names[1] == "-") return $names[0];
      return implode(",", $names);
    case "war_cry_of_bellona_yellow":
      if ($allNames) return "Ability,Attack Reaction";
      $names = ["-", "-"];
      if ($from == "HAND" && !$instantRestricted)
        $names[0] = "Ability";
      $hasRaydn = false;
      $char = GetPlayerCharacter($currentPlayer);
      $countCharacter = count($char);
      $characterPieces = CharacterPieces();
      if (!$nameBlocked){
        for ($i = 0; $i < $countCharacter; $i += $characterPieces) {
          if (CardNameContains($char[$i], "Raydn", $currentPlayer)) { $hasRaydn = true; break; }
        }
      }
      if ($currentPlayer == $mainPlayer && count($combatChain) > 0 && IsReactionPhase() && $hasRaydn) $names[1] = "Attack Reaction";
      if ($names[1] == "-") return $names[0];
      return implode(",", $names);
    case "cogwerx_blunderbuss":
      if ($allNames) return "Ability,Attack";
      $canAttack = CanAttack($cardID, "EQUIP",$index, "MYCHAR", true);
      $names = GetUntapped($currentPlayer, "MYITEMS", "subtype=Cog") == "" || SearchCurrentTurnEffects("cogwerx_blunderbuss", $currentPlayer) ? "-" : "Ability";
      if (CheckTapped("MYCHAR-$index", $currentPlayer)) return $names;
      //catch other edge cases like warmongers later
      if (SearchCurrentTurnEffects("red_in_the_ledger_red", $currentPlayer) && GetClassState($currentPlayer, $CS_NumActionsPlayed) >= 1) {
        return $names;
      } else if ($canAttack) {
        $names != "" ? $names .= ",Attack" : $names = "-,Attack";
      }
      return $names;
    case "chum_friendly_first_mate_yellow":
    case "anka_drag_under_yellow":
      if ($allNames) return "Instant,Attack";
      $names = ["-", "-"];
      $canAttack = CanAttack($cardID, "PLAY", $index, "MYALLY", type:"AA");
      if (SearchHand($currentPlayer, hasWateryGrave: true) != "" && !$instantRestricted) $names[0] = "Instant";
      $allies = &GetAllies($currentPlayer);
      if (SearchCurrentTurnEffects("red_in_the_ledger_red", $currentPlayer) && GetClassState($currentPlayer, $CS_NumActionsPlayed) >= 1) {
        return $names[0];
      } else if ($canAttack) {
        $names[1] = "Attack";
      }
      if ($names[1] == "-") return $names[0];
      return implode(",", $names);
    case "sawbones_dock_hand_yellow":
    case "chowder_hearty_cook_yellow":
    case "moray_le_fay_yellow":
    case "shelly_hardened_traveler_yellow":
      if ($allNames) return "Instant,Attack";
      $canAttack = CanAttack($cardID, "PLAY", $index, "MYALLY", type:"AA");
      $names = ["-", "-"];
      if (!$instantRestricted) $names[0] = "Instant";
      $allies = &GetAllies($currentPlayer);
      if (SearchCurrentTurnEffects("red_in_the_ledger_red", $currentPlayer) && GetClassState($currentPlayer, $CS_NumActionsPlayed) >= 1) {
        return $names[0];
      } else if ($canAttack) {
        $names[1] = "Attack";
      }
      if ($names[1] == "-") return $names[0];
      return implode(",", $names);
    case "kelpie_tangled_mess_yellow":
      $canAttack = CanAttack($cardID, "PLAY", $index, "MYALLY", type:"AA");
      $names = "Tangle";
      $allies = &GetAllies($currentPlayer);
      if (SearchCurrentTurnEffects("red_in_the_ledger_red", $currentPlayer) && GetClassState($currentPlayer, $CS_NumActionsPlayed) >= 1) {
        return "";
      } else if ($canAttack) {
        $names != "" ? $names .= ",Attack" : $names = "-,Attack";
      }
      if (SearchLayersForPhase("RESOLUTIONSTEP") != -1) {
        return $canAttack ? "-,Attack" : "-";
      }
      return $names;
    case "cutty_shark_quick_clip_yellow":
      if ($allNames) return "Ability,Attack";
      $canAttack = CanAttack($cardID, "PLAY", $index, "MYALLY", type:"AA");
      $allies = &GetAllies($currentPlayer);
      $names = "";
      if (CheckTapped("MYALLY-$index", $currentPlayer)) return "Ability";
      if (SearchLayersForPhase("RESOLUTIONSTEP") != -1 && $canAttack) return "-,Attack";
      if ($allies[$index + 8] ?? 0 > 0) $names = "Ability";
      if ($canAttack) $names != "" ? $names .= ",Attack" : $names = "-,Attack";
      return $names;
    case "fearless_confrontation_blue":
      if ($allNames) return "Ability,Attack";
      $names = ["-", "-"];
      //can it ability?
      if ($from == "HAND" && ($CombatChain->HasCurrentLink() || IsLayerStep() || IsResolutionStep()) && !$instantRestricted) {
        if ($Stack->BottomLayer()->ID() != $cardID) $names[0] = "Ability"; //don't let it target itself
      }
      // can it attack?
      if ($currentPlayer == $mainPlayer && count($combatChain) == 0 && $layerCount <= LayerPieces() && $actionPoints > 0){
        if (!$nameBlocked && CanAttack($cardID, $from, $index, type:"AA")) {
          if (!SearchCurrentTurnEffects("oath_of_loyalty_red", $currentPlayer) || SearchCurrentTurnEffects("fealty", $currentPlayer)) $names[1] = "Attack";
        }
      }
      $names = $names[1] == "-" ? $names[0] : implode(",", $names);
      return $names;
    case "light_up_the_leaves_red":
      if ($allNames) return "Ability,Action";
      $names = ["-", "-"];
      //can it ability?
      if ($from == "HAND" && SearchCount(SearchHand($currentPlayer, talent:"EARTH")) > 0 && !$instantRestricted) $names[0] = "Ability";
      else return "-,Action";
      //can it be played?
      if (CanPlayNAA($cardID, $from, $index)) $names[1] = "Action";

      if ($names[1] == "-") return $names[0];
      return implode(",", $names);
    default:
      return "";
  }
}

function InstantRestricted($cardID, $from, $index, $zone="-", $type="-") {
  global $Stack, $CombatChain, $ChainLinks, $currentPlayer, $defPlayer;
  if ($Stack->BottomLayer()->ID() == "step_between_red" && IsLayerStep()) {
    return $currentPlayer == $defPlayer;
  }

  switch ($CombatChain->AttackCard()->ID()) {
    case "step_between_red":
      return $currentPlayer == $defPlayer;
    default:
      break;
  }

  $numLinks = $ChainLinks->NumLinks();
  for ($i = 0; $i < $numLinks; ++$i) {
    $Link = $ChainLinks->GetLink($i);
    $AttackCard = $Link->GetLinkCard(0);
    switch ($AttackCard->ID()) {
      case "step_between_red":
        return $currentPlayer == $defPlayer;
      default:
        break;
    }
  }
  return false;
}

// checks for stuff like warmongers
function CanAttack($cardID, $from, $index=-1, $zone="-", $isWeapon=false, $type="-", $AQCheck=false)
{
  global $currentPlayer, $mainPlayer, $combatChain, $actionPoints, $layers, $CurrentTurnEffects;
  // Effects that stop you from activating or playing attacks do not stop Queued attacks
  if (!$AQCheck && SearchCurrentTurnEffects("WarmongersPeace", $currentPlayer)) return false;
  $type = $type == "-" ? CardType($cardID, $from) : $type;
  if (!$AQCheck && EffectAttackRestricted($cardID, $type, $from, index:$index, overrideType:$type) != "") return false;
  if (!$AQCheck && ($currentPlayer != $mainPlayer || count($combatChain) > 0 || $actionPoints == 0)) return false;
  if (!$AQCheck) {
    $layerCount = count($layers);
    if (SearchLayersForPhase("RESOLUTIONSTEP") != -1) $layerCount -= LayerPieces();
    if ($layerCount > LayerPieces()) return false;
  }
  // kabuto stops attacking in general, so it can stop activated or queued attacks
  if ($isWeapon && SearchCurrentTurnEffects("kabuto_of_imperial_authority", $currentPlayer)) return false;
  if (SubtypeContains($cardID, "Sword") && $index != -1 && MomentsPeaceStopsWeapon($index, $mainPlayer, $cardID)) {
    if (!HasNonHeroAttackTarget(OtherPlayer($mainPlayer))) return false;
  }
  if ($index != -1) {
    switch($zone) {
      case "MYCHAR":
        // $char = GetPlayerCharacter($currentPlayer);
        // if ($char[$index + 2] == 0) return false;
        break;
      case "MYALLY":
        $allies = GetAllies($currentPlayer);
        if (!isset($allies[$index]) || !isset($allies[$index + 3])) return false;
        if ($allies[$index + 3] != 0) return false;
        break;
      case "MYAURA":
        $auras = GetAuras($currentPlayer);
        if (!isset($auras[$index]) || !isset($auras[$index + 1])) return false;
        if ($auras[$index + 1] != 2) return false;
        break;
      default:
        break;
    }
  }
  return true;
}

function CanPlayNAA($cardID, $from, $index=-1)
{
  global $currentPlayer, $mainPlayer, $CS_NextWizardNAAInstant, $defPlayer, $combatChainState, $CCS_EclecticMag, $combatChain, $actionPoints, $layers;
  //check for overall blockers
  if (SearchCurrentTurnEffects("WarmongersWar", $currentPlayer)) return false;
  $nameBlocked = NameBlocked($cardID, $from, $index);
  if($nameBlocked) return false;
  $underEdict = SearchCurrentTurnEffects("imperial_edict_red-" . GamestateSanitize(CardName($cardID)), $currentPlayer);
  if ($underEdict) return false;
  if (SearchCurrentTurnEffects("oath_of_loyalty_red", $currentPlayer) && !SearchCurrentTurnEffects("fealty", $currentPlayer)) return false;

  //check for if you can play at instant speed
  if (ClassContains($cardID, "WIZARD", $currentPlayer) && GetClassState($currentPlayer, $CS_NextWizardNAAInstant)) return true;
  if (GetCombatChainState($CCS_EclecticMag)) return true;
  if ($from == "BANISH") {
    $banishCard = new BanishCard($currentPlayer, $index);
    return PlayableFromBanish($banishCard->ID(), $banishCard->Modifier(), index:$index);
  }
  $Hero = new CharacterCard(0, $currentPlayer);
  if ($Hero->Status() > 1) {
    switch ($Hero->CardID()) {
      case "iyslander":
      case "iyslander_stormbind":
        if ($from == "ARS" && $currentPlayer != $mainPlayer && ColorContains($cardID, 3, $currentPlayer))
          return true;
        break;
      default:
        break;
    }
  }
  // check action points
  if ($currentPlayer != $mainPlayer || count($combatChain) > 0 || $actionPoints == 0) return false;
  // check for empty stack (other than the current card)
  if (count($layers) > LayerPieces()) return false;
  return true;
}

function CanBlock($cardID, $from)
{
  global $mainPlayer, $defPlayer;
  if (IsBlockRestricted($cardID, player:$defPlayer, from: $from)) return false;
  $dominateRestricted = IsDominateActive() && NumDefendedFromHand() >= 1;
  $overpowerRestricted = IsOverpowerActive() && NumActionsBlocking() >= 1;
  $confidenceRestricted = SearchCurrentTurnEffects("confidence", $mainPlayer) && IsCombatEffectActive("confidence") &&  NumNonBlocksDefending() >= 2;
  $veilRestricted = IsVeilActive() && NumDefendedMatchingColor($cardID) >= 1;
  if ($from == "HAND" && $dominateRestricted) return false;
  if ((TypeContains($cardID, "A") || TypeContains($cardID, "AA")) && $overpowerRestricted) return false;
  if (!TypeContains($cardID, "B") && $confidenceRestricted) return false;
  if ($veilRestricted) return false;
  return true;
}

function CanPitch($cardID, $from)
{
  global $mainPlayer, $defPlayer;
  $nameBlocked = NameBlocked($cardID, "-", $from, true);
  if ($nameBlocked) return false;
  return true;
}

function GetAbilityIndex($cardID, $index, $abilityName)
{
  $names = explode(",", GetAbilityNames($cardID, $index, allNames:true));
  $abilityName = GamestateUnsanitize($abilityName);
  $countNames = count($names);
  for ($i = 0; $i < $countNames; ++$i) {
    if ($abilityName == $names[$i]) return $i;
  }
  return 0;
}

function GetResolvedAbilityType($cardID, $from = "-", $player = -1)
{
  global $currentPlayer, $CS_AbilityIndex;
  $player = $player ==  -1 ? $currentPlayer : $player;
  $abilityIndex = GetClassState($player, $CS_AbilityIndex);
  $abilityTypes = GetAbilityTypes($cardID, from: $from);
  if ($abilityTypes == "" || $abilityIndex == "-" || !str_contains($abilityTypes, ",")) return GetAbilityType($cardID, -1, $from, $player);
  $abilityTypes = explode(",", $abilityTypes);
  if (isset($abilityTypes[$abilityIndex])) {
    return $abilityTypes[$abilityIndex];
  } else return "";
}

function GetResolvedAbilityName($cardID, $from = "-"): string
{
  global $currentPlayer, $CS_AbilityIndex;
  $abilityIndex = GetClassState($currentPlayer, $CS_AbilityIndex);
  $abilityNames = GetAbilityNames($cardID, -1, $from, allNames:true);
  if ($abilityNames == "" || $abilityIndex == "-") return "";
  $abilityNames = explode(",", $abilityNames);
  if (isset($abilityNames[$abilityIndex])) return $abilityNames[$abilityIndex];
  else return "";
}


function IsPlayable($cardID, $phase, $from, $index = -1, &$restriction = null, $player = "", $pitchRestriction = "", $checkGranted = true): bool
{
  global $currentPlayer;
  $restriction = "";
  if ($phase == "P") {
    if ($from != "HAND") return false;
  }
  elseif ($phase == "B" && ($from == "BANISH" || $from == "THEIRBANISH")) return false;
  if ($player == "") $player = $currentPlayer;
  $otherPlayer = 3 - $player;
  if ($from == "BANISH") {
    $banish = &GetBanish($player);
    $banishCardID  = $banish[$index] ?? "-";
    $banishCardMod = $banish[$index + 1] ?? null;
    if (!(PlayableFromBanish($banishCardID, $banishCardMod, index:$index) || AbilityPlayableFromBanish($banishCardID, $banishCardMod))) return false;
  }
  if ($from == "THEIRBANISH") {
    $theirBanish = &GetBanish($otherPlayer);
    if (!(PlayableFromOtherPlayerBanish($theirBanish[$index] ?? "-", $theirBanish[$index + 1] ?? null, $player, $index))) return false;
  } else if ($from == "THEIRARS") {
    $theirArs = GetArsenal($otherPlayer);
    if (!(PlayableFromOtherPlayerArsenal($theirArs[$index], $theirArs[$index + 1]))) return false;
  } else if ($from == "GY") {
    $gyFacing = "UP";
    if ($index != -1) {
      $gyDiscard = &GetDiscard($currentPlayer);
      $gyFacing = $gyDiscard[$index + 2] ?? "UP";
    }
    if (!PlayableFromGraveyard($cardID, $gyFacing, $player, $index) && !AbilityPlayableFromGraveyard($cardID, $index)) return false;
  } elseif (($from == "COMBATCHAINATTACKS" || $from == "PASTCHAINLINK") && (!AbilityPlayableFromCombatChain($cardID, "-") || !CanPlayInstant($phase))) {
    // a past chain link can also be activated for abilities it has gained (e.g. from Horrors of the Past)
    return $from == "COMBATCHAINATTACKS" && $checkGranted && PastLinkAbilityToActivate($cardID, $player, $index, $phase) != "-";
  }
  $character = &GetPlayerCharacter($player);
  $cardType = CardType($cardID, $from, $currentPlayer);
  $subtype = null;

  // Get type and name only below when needed
  $abilityType = null;
  $abilityNames = null;

  $abilityTypes = GetAbilityTypes($cardID, $index, $from);
  // modal card where none of the modes are live
  if ($abilityTypes != "" && $phase != "P" && $phase != "B" && ($abilityNames ??= GetAbilityNames($cardID, $index, $from)) == "-") return false;
  if ($from == "DECK" && ($character[5] == 0 || $character[1] < 2 || $character[0] != "dash_io" && $character[0] != "dash_database" || CardCost($cardID, $from) > 1 || !SubtypeContains($cardID, "Item", $player) || !ClassContains($cardID, "MECHANOLOGIST", $player))) return false;
  if (TypeContains($cardID, "E", $player) && isset($character[$index + 12]) && $character[$index + 12] == "DOWN" && HasCloaked($cardID, $player) == "UP") return false;
  if ($phase == "B") {
    if ($from == "CHAR" && TypeContains($cardID, "E", $player) && (new CharacterCard($index, $player))->OnChain() == 1) return false;
    if (IsBlockRestricted($cardID, $restriction, $player)) return false;
  }
  if ($phase != "B" && $from == "CHAR" && isset($character[$index + 1]) && $character[$index + 1] != "2") return false;
  if ($from == "CHAR" && $phase != "B" && IsFrozenMZ($character, "CHAR", $index, $player)) {
    $restriction = "Frozen";
    return false;
  }
  if ($from == "PLAY" && $phase != "B") {
    if (DelimStringContains($subtype ??= CardSubType($cardID), "Ally")) {
      $myAllies = &GetAllies($player);
      if (IsFrozenMZ($myAllies, "ALLY", $index, $player)) {
        $restriction = "Frozen";
        return false;
      }
      if (isset($myAllies[$index + 1]) && $myAllies[$index + 1] == "1") {
        switch ($cardID) {
          case "cutty_shark_quick_clip_yellow":
            //has a once per turn and a non-once per turn ability
            break;
          default:
            $restriction = "Already used";
            return false;
        }
      }
    }
    if (DelimStringContains($subtype ??= CardSubType($cardID), "Aura")) {
      $myAuras = &GetAuras($player);
      if (isset($myAuras[$index + 11]) && $myAuras[$index + 11] == "1") {
        $restriction = "Frozen";
        return false;
      }
    }
  }
  if ($from == "ARS" && $phase != "B") {
    $myArsenal = &GetArsenal($player);
    if (IsFrozenMZ($myArsenal, "ARS", $index, $currentPlayer)) {
      $restriction = "Frozen";
      return false;
    }
    if (SearchCurrentTurnEffects("annexation_of_all_things_known_yellow", $player) && $myArsenal[$index + 1] == "UP") {
      $restriction = "Annexed";
      return false;
    }
  }
  global $CS_NumActionsPlayed, $CCS_BaseAttackDefenseMax, $CS_NumNonAttackCards, $CS_NumAttackCards;
  global $CCS_ResourceCostDefenseMin, $CCS_CardTypeDefenseRequirement, $actionPoints, $mainPlayer, $defPlayer;
  global $CombatChain, $combatChain, $layers, $CCS_CachedTotalPower;
  if ($phase != "P" && $cardType == "DR" && !IsHeroAttackTarget() && $abilityTypes == "") return false;
  if ($phase == "D" && $cardType == "DR" && !IsHeroAttackTarget() && $currentPlayer != $mainPlayer) return false;
  $hasCurrentLink = $CombatChain->HasCurrentLink();
  $attackID = $hasCurrentLink ? ($combatChain[0] ?? "-") : "";
  if ($hasCurrentLink && ($phase == "B" || ($phase == "D" || $phase == "INSTANT") && $cardType == "DR")) {
    if ($from == "HAND") {
      if (!DelimStringContains($abilityTypes, "I", true) && CachedDominateActive() && CachedNumDefendedFromHand() >= 1 && NumDefendedFromHand() >= 1) return false;
      $benjiActive = CachedTotalPower() <= 2 && (SearchCharacterForCard($mainPlayer, "benji_the_piercing_wind") || SearchCurrentTurnEffects("benji_the_piercing_wind-SHIYANA", $mainPlayer)) && (SearchCharacterActive($mainPlayer, "benji_the_piercing_wind") || SearchCharacterActive($mainPlayer, "shiyana_diamond_gemini")) && CardType($attackID) == "AA";
      if ((!DelimStringContains($abilityTypes, "I", true) || $phase == "B") && $benjiActive) return false;
    }
    if (CachedOverpowerActive() && CachedNumActionBlocked() >= 1) {
      if (DelimStringContains($cardType, "A") || $cardType == "AA") return false;
      if (SubtypeContains($cardID, "Evo") && $cardID != "teklovossen_the_mechropotentb" && $cardID != "nitro_mechanoidb") {
        if (CardType(GetCardIDBeforeTransform($cardID)) == "A") return false;
      }
    }
    if (SearchCurrentTurnEffects("confidence", $mainPlayer) && IsCombatEffectActive("confidence")) {
      if (NumNonBlocksDefending() >= 2 && !TypeContains($cardID, "B") && !str_contains($abilityTypes, "I")) return false;
    }
    if (CachedVeilActive() && NumDefendedMatchingColor($cardID) >= 1 && !DelimStringContains($abilityTypes, "I", true))
      return false;
  }
  if ($phase == "B" && $from == "ARS" && !($cardType == "AA" && SearchCurrentTurnEffects("art_of_war_yellow-2", $player) || $cardID == "down_and_dirty_red" || HasAmbush($cardID, $defPlayer))) return false;
  if ($phase == "B" || $phase == "D") {
    if ($cardType == "AA") {
      $baseAttackMax = GetCombatChainState($CCS_BaseAttackDefenseMax);
      if ($baseAttackMax > -1 && PowerValue($cardID, $mainPlayer, "LAYER") > $baseAttackMax) return false;
    }
    if ($attackID == "regicide_blue" && $phase == "B" && SearchBanishForCardName($player, $cardID) > -1) return false;
    $resourceMin = GetCombatChainState($CCS_ResourceCostDefenseMin);
    if ($phase == "B") {
      if ($resourceMin > -1 && CardCost($cardID, $from) < $resourceMin && $cardType != "E") return false;
    }
    elseif ($resourceMin > -1 && CardCost($cardID, $from) < $resourceMin && $cardType == "DR") return false;
    if (GetCombatChainState($CCS_CardTypeDefenseRequirement) == "Attack_Action" && $cardType != "AA") return false;
    if (GetCombatChainState($CCS_CardTypeDefenseRequirement) == "Non-attack_Action" && $cardType != "A") return false;
  }
  if ($attackID == "regicide_blue" && $cardType == "DR") return SearchBanishForCardName($player, $cardID) == -1;
  if ($phase == "B" && $cardID == "nitro_mechanoidc") {
    $ItemCard = new ItemCard($index, $defPlayer);
    return !$ItemCard->OnChain();
  }
  if (($from != "PLAY") && $from != "GY" && $phase == "B" && $cardType != "DR") return BlockValue($cardID) > -1;
  if (($phase == "P" || $phase == "CHOOSEHANDCANCEL") && IsPitchRestricted($cardID, $restriction, $from, $index, $pitchRestriction, phase:$phase, player:$player)) return false;
  elseif ($phase == "CHOOSEHANDCANCEL" && $from == "HAND") {
    if (count($layers) > 0) {
      $topLayer = $layers[0];
      return match($topLayer) {
        "great_library_of_solana" => ColorContains($cardID, 2, $currentPlayer),
        "arakni_tarantula" => ClassContains($cardID, "ASSASSIN", $currentPlayer),
        default => true
      };
    }
  }
  elseif ($phase == "P") return true;
  if ($from != "PLAY" && $phase == "P" && PitchValue($cardID) > 0) return true;
  $isStaticType = IsStaticType($cardType, $from, $cardID);
  if ($isStaticType) $cardType = ($abilityType ??= GetAbilityType($cardID, $index, $from));
  // don't block cards with multiple abilities where one hasn't been decided yet
  if ($cardType == "" && ($abilityNames ??= GetAbilityNames($cardID, $index, $from)) == "") return false;
  if (RequiresDiscard($cardID) || $cardID == "enlightened_strike_red") {
    $myHand = &GetHand($player);
    if ($from == "HAND" && count($myHand) < 2) return false;
    else if (count($myHand) < 1) return false;
  }
  if (EffectPlayCardConstantRestriction($cardID, $restriction, $phase, from:$from)) return false;
  if ($phase != "B" && $phase != "P" && !str_contains($phase, "CHOOSE") && IsPlayRestricted($cardID, $restriction, $from, $index, $player)) return false;
  if ($phase == "M" && ($subtype ??= CardSubType($cardID)) == "Arrow") {
    if ($from != "ARS") return false;
    if (!SearchCharacterAliveSubtype($player, "Bow")) return false;
  }
  if (!$isStaticType && $from != "ARS" && SearchCurrentTurnEffects("three_of_a_kind_red", $player) && GetAbilityTypes($cardID, $index, $from) == "") return false;
  if (SearchCurrentTurnEffects("red_in_the_ledger_red", $player)) {
    if (!HasMeld($cardID) && (DelimStringContains($cardType, "A") || $cardType == "AA") && !str_contains($abilityTypes, "I") && GetClassState($player, $CS_NumActionsPlayed) >= 1) return false;
    if (str_contains($abilityTypes, "I") && ($from == "BANISH" || $from == "THEIRBANISH")) return false;
  }
  if (!$isStaticType && SearchCurrentTurnEffects("immobilizing_shot_red", $player)) {
    if (DelimStringContains($cardType, "A") && GetClassState($player, $CS_NumNonAttackCards) >= 1) return false;
    if ($cardType == "AA" && GetClassState($player, $CS_NumAttackCards) >= 1) return false;
  }
  if ($player == $defPlayer && !str_contains($phase, "CHOOSE") && (($abilityType ??= GetAbilityType($cardID, $index, $from)) == "I" || DelimStringContains($cardType, "I") || str_contains($abilityTypes, "I")) && ExudeConfidenceRestrictsReactions()) {
    $restriction = "Exude Confidence";
    return false;
  }
  if (($cardID == "chum_friendly_first_mate_yellow" || $cardID == "anka_drag_under_yellow" || $cardID == "gallow_end_of_the_line_yellow") && $from == "PLAY") {
    if (CheckTapped("MYALLY-$index", $currentPlayer)) return false;
    else if ($currentPlayer == $mainPlayer && $actionPoints > 0 && CanAttack($cardID, "PLAY", $index, "MYALLY", type:"AA")) return true;
    else if (CanPlayInstant($phase) && SearchHand($currentPlayer, hasWateryGrave:true) != "") return true;
    else return false;
  }
  if (($cardID == "sawbones_dock_hand_yellow" || $cardID == "chowder_hearty_cook_yellow" || $cardID == "moray_le_fay_yellow"|| $cardID == "shelly_hardened_traveler_yellow") && $from == "PLAY") {
    if (CheckTapped("MYALLY-$index", $currentPlayer)) return false;
    else if ($currentPlayer == $mainPlayer && $actionPoints > 0 && CanAttack($cardID, "PLAY", $index, "MYALLY", type:"AA")) return true;
    else if (CanPlayInstant($phase)) return true;
    else return false;
  }
  if ($cardID == "the_hand_that_pulls_the_strings" && $from == "ARS" && SearchArsenalForCard($currentPlayer, $cardID, "DOWN") != "" && $phase == "A") return true;
  if (CanPlayInstant($phase) && (DelimStringContains($cardType, "I") || CanPlayAsInstant($cardID, $index, $from))) return true;
  if (($from == "PLAY" || $from == "COMBATCHAINATTACKS" || $from == "PASTCHAINLINK") && AbilityPlayableFromCombatChain($cardID, $index) && CanPlayInstant($phase)) {
    return true;
  }
  if ($from == "GY" && AbilityPlayableFromGraveyard($cardID, $index) && CanPlayInstant($phase)) {
    return true;
  }
  if ((DelimStringContains($cardType, "A") || $cardType == "AA") && $actionPoints < 1) return false;
  if ($cardID == "nitro_mechanoida" || $cardID == "teklovossen_the_mechropotent") {
    if ($phase == "M" && $mainPlayer == $currentPlayer) {
      $charIndex = FindCharacterIndex($currentPlayer, $cardID);
      $CharacterCard = new CharacterCard($charIndex, $currentPlayer);
      switch ($cardID) {
        case "nitro_mechanoida":
          return $character[$charIndex + 2] > 0;
        case "teklovossen_the_mechropotent":
          return count(explode(",", $CharacterCard->Subcards())) > 1;
      }
    }
    return false;
  }
  switch ($cardType) {
    case "A":
    case "AA":
    case "Macro":
      return $phase == "M";
    case "AR":
      return $phase == "A";
    case "DR":
      if ($phase != "D") return false;
      if (!IsDefenseReactionPlayable($cardID, $from)) {
        $restriction = "Defense reaction not playable.";
        return false;
      }
      return true;
    default:
      return false;
  }
}

function IsBlockRestricted($cardID, &$restriction = null, $player = "", $from = "HAND")
{
  global $CombatChain, $mainPlayer, $CS_NumCardsDrawn, $CS_NumVigorDestroyed, $CS_NumMightDestroyed, $CS_NumAgilityDestroyed, $currentTurnEffects;
  global $defPlayer;
  $attackID = $CombatChain->AttackCard()->ID();
  if ($attackID == "evasive_nageboshi_blue") {
    $extendedType = CardTypeExtended($cardID);
    if (DelimStringContains($extendedType, "E") || DelimStringContains($extendedType, "AR") || DelimStringContains($extendedType, "DR")) {
      $restriction = "This attack disallows blocking with equipment and reactions";
      return true;
    }
  }
  $isEquipment = IsEquipment($cardID, $player);
  if ($isEquipment && !CanBlockWithEquipment()) {
    $restriction = "This attack disallows blocking with equipment";
    return true;
  }
  if ($isEquipment) {
    $char = GetPlayerCharacter($player);
    if ($char[FindCharacterIndex($player, $cardID) + 12] == "DOWN") {
      return true;
    }
    switch ($attackID) {
      case "headbutt_blue":
        if (!SubtypeContains($cardID, "Head")) return true;
      default:
        break;
    }
  }
  if (SearchCurrentTurnEffects("stasis_cell_blue-B-" . $cardID, $player)) {
    $restriction = "stasis_cell_blue";
    return true;
  }
  if ($attackID == "heavy_artillery_red" || $attackID == "heavy_artillery_yellow" || $attackID == "heavy_artillery_blue") {
    if (CardCost($cardID) < EvoUpgradeAmount($mainPlayer) && CardType($cardID) == "AA") {
      $restriction = $attackID;
      return true;
    }
  };
  //modal cards dominate and overpower restriction
  if (GetAbilityTypes($cardID, from:"HAND") != "") {
    if ($from == "HAND" && IsDominateActive() && NumDefendedFromHand() >= 1) return true;
    if (IsOverpowerActive() && NumActionsBlocking() >= 1) {
      $extendedType = CardTypeExtended($cardID);
      if ($extendedType == "A" || $extendedType == "AA") return true;
    }
  }
  if (SearchCurrentTurnEffects("confidence", $mainPlayer) && IsCombatEffectActive("confidence")) {
    if (NumNonBlocksDefending() >= 2 && !TypeContains($cardID, "B")) return true;
  }
  if (IsVeilActive() && NumDefendedMatchingColor($cardID) >= 1)
    return true;
  //current turn effects
  $countCurrentTurnEffects = count($currentTurnEffects);
  $currentTurnEffectsPieces = CurrentTurnEffectsPieces();
  for ($i = $countCurrentTurnEffects - $currentTurnEffectsPieces; $i >= 0; $i -= $currentTurnEffectsPieces) {
    if ($currentTurnEffects[$i + 1] != $defPlayer) continue;
    $effectStr = $currentTurnEffects[$i];
    $effectSuffix = null;
    $effectID = StripCardIDSuffix($effectStr, $effectSuffix);
    switch ($effectID) {
      case "chains_of_eminence_red":
        if ($effectSuffix !== null && GamestateSanitize(NameOverride($cardID)) == $effectSuffix) return true;
        break;
      default:
        break;
    }
  }
  if(SubtypeContains($cardID, "Aura", $player) && !CanBlockWithAura($cardID)) return true;
  switch ($cardID) {
    case "face_adversity":
      return GetClassState($mainPlayer, $CS_NumCardsDrawn) == 0;
    case "confront_adversity":
      return GetClassState($mainPlayer, $CS_NumVigorDestroyed) == 0;
    case "embrace_adversity":
      return GetClassState($mainPlayer, $CS_NumMightDestroyed) == 0;
    case "overcome_adversity":
      return GetClassState($mainPlayer, $CS_NumAgilityDestroyed) == 0;
    default:
      break;
  }
  return false;
}

function CanBlockWithEquipment()
{
  global $CombatChain, $mainPlayer;
  if (SearchCurrentTurnEffects("confidence", $mainPlayer) && IsCombatEffectActive("confidence")) {
    if (NumNonBlocksDefending() >= 2) return false;
  }
  switch ($CombatChain->AttackCard()->ID()) {
    case "burn_rubber_red":
      return !SearchCurrentTurnEffects("burn_rubber_red", $mainPlayer);
    case "out_pace_red":
    case "out_pace_yellow":
    case "out_pace_blue":
    case "lay_waste_red":
    case "lay_waste_yellow":
    case "lay_waste_blue":
      return false;
    default:
      return true;
  }
}

function CanBlockWithAura($cardID)
{
  global $CombatChain, $defPlayer;
  switch ($CombatChain->AttackCard()->ID()) {
    case "cut_through_the_facade_red":
      return false;
    case "disturb_the_peace_red":
      return !ClassContains($cardID, "GUARDIAN", $defPlayer);
    default:
      return true;
  }
}

function GoesWhereAfterResolving($cardID, $from = null, $player = "", $playedFrom = "", $stillOnCombatChain = 1, $additionalCosts = "-", $uniqueID = "-")
{
  global $currentPlayer, $CS_NumWizardNonAttack, $CS_NumBoosted, $mainPlayer, $CS_NumBluePlayed, $CS_NumAttacks;
  global $CS_NumTimesHeroAttacked;
  if ($player == "") $player = $currentPlayer;
  $otherPlayer = $player == 2 ? 1 : 2;
  if (HasMeld($cardID) && $additionalCosts == "Both" && $from != "MELD") return "-";
  if ($from == "THEIRBANISH" || $playedFrom == "THEIRBANISH") {
    switch ($cardID) {
      case "dig_up_dinner_blue":
        return "THEIRBANISH";
      case "sacred_art_undercurrent_desires_blue":
      case "sacred_art_immortal_lunar_shrine_blue":
      case "sacred_art_jade_tiger_domain_blue":
        if (GetClassState($currentPlayer, $CS_NumBluePlayed) > 1) return "-";
        else if ($additionalCosts != "-") {
          $modes = explode(",", $additionalCosts);
          $countModes = count($modes);
          for ($i = 0; $i < $countModes; ++$i) {
            if ($modes[$i] == "Transcend") return "-";
          }
        }
        return "THEIRDISCARD";
      case "a_drop_in_the_ocean_blue":
      case "homage_to_ancestors_blue":
      case "pass_over_blue":
      case "path_well_traveled_blue":
      case "preserve_tradition_blue":
      case "rising_sun_setting_moon_blue":
      case "stir_the_pot_blue":
      case "the_grain_that_tips_the_scale_blue":
        if (GetClassState($currentPlayer, $CS_NumBluePlayed) > 1) return "-";
        else return "THEIRDISCARD";
      default:
        return "THEIRDISCARD";
    }
  }
  $goesWhereEffect = GoesWhereEffectsModifier($cardID, $from, $player, $uniqueID);
  if ($goesWhereEffect != -1) return $goesWhereEffect;
  //hardcode in old favorite for now
  if (($from == "COMBATCHAIN" || $from == "CHAINCLOSING") && $player != $mainPlayer && CardType($cardID) != "DR" && $cardID != "old_favorite_yellow") return "GY"; //If it was blocking, don't put it where it would go if it was played
  $subtype = CardSubType($cardID);
  $type = CardType($cardID);
  if (DelimStringContains($type, "W")) return "-";
  if (DelimStringContains($subtype, "Invocation") || DelimStringContains($subtype, "Ash") || $cardID == "UPR439" || $cardID == "UPR440" || $cardID == "UPR441" || $cardID == "teklovossen_the_mechropotent") return "-";
  if (DelimStringContains($subtype, "Construct")) {
    switch ($cardID) {
      case "construct_nitro_mechanoid_yellow":
        if (SearchItemsForCard("nitro_mechanoidc", $currentPlayer) != "") return "-";
        break;
      case "singularity_red":
        if (SearchCharacterForCard($currentPlayer, "teklovossen_the_mechropotent")) return "-";
        break;
      default:
        break;
    }

  }
  $card = GetClass($cardID, $player);
  if ($card != "-") return $card->GoesWhereAfterResolving($from, $playedFrom, $stillOnCombatChain, $additionalCosts);
  switch ($cardID) {
    case "remembrance_yellow":
    case "pulse_of_candlehold_yellow":
    case "dig_up_dinner_blue":
      return "BANISH";
    case "gaze_the_ages_blue":
      if (substr($from, 0, 5) != "THEIR") return GetClassState($player, $CS_NumWizardNonAttack) >= 2 ? "HAND" : "GY";
      else return GetClassState($player, $CS_NumWizardNonAttack) >= 2 ? "THEIRHAND" : "THEIRDISCARD";
    case "soul_shield_yellow":
      return $from == "CHAINCLOSING" && $stillOnCombatChain ? "SOUL" : "GY";
    case "soul_food_yellow":
      return "SOUL";
    case "evergreen_red":
    case "evergreen_yellow":
    case "evergreen_blue":
      if ($playedFrom == "ARS" && $from == "CHAINCLOSING") return "BOTDECK";
      if (substr($from, 0, 5) != "THEIR") return "GY";
      else return "THEIRDISCARD";
    case "sow_tomorrow_red":
    case "sow_tomorrow_yellow":
    case "sow_tomorrow_blue":
    case "fabricate_red":
    case "the_hand_that_pulls_the_strings":
    case "tip_the_barkeep_blue":
    case "cog_in_the_machine_red":
    case "shifting_tides_blue":
      return "-";
    case "invigorating_light_red":
    case "invigorating_light_yellow":
    case "invigorating_light_blue":
      return $from == "CHAINCLOSING" && SearchCurrentTurnEffects($cardID, $mainPlayer) ? "SOUL" : "GY";
    case "ray_of_hope_yellow":
      $theirChar = &GetPlayerCharacter($otherPlayer);
      return PlayerHasLessHealth($player) && TalentContains($theirChar[0], "SHADOW") ? "SOUL" : "GY";
    case "guardian_of_the_shadowrealm_red":
      return $from == "BANISH" ? "HAND" : "GY";
    case "rotary_ram_red":
    case "rotary_ram_yellow":
    case "rotary_ram_blue":
      return GetClassState($player, $CS_NumBoosted) > 0 ? "BOTDECK" : "GY";
    case "timekeepers_whim_red":
    case "timekeepers_whim_yellow":
    case "timekeepers_whim_blue":
      if ($player != $mainPlayer && substr($from, 0, 5) != "THEIR") return "BOTDECK";
      else if ($player != $mainPlayer) return "THEIRBOTDECK";
      else return "GY";
    case "double_strike_red":
      if ($from == "COMBATCHAIN" && !SearchCurrentTurnEffects($cardID, $player)) {
        AddCurrentTurnEffect($cardID, $player);
        return "BANISH,TCC";
      } else SearchCurrentTurnEffects($cardID, $player, 1);
      return "GY";
    case "sacred_art_undercurrent_desires_blue":
    case "sacred_art_immortal_lunar_shrine_blue":
    case "sacred_art_jade_tiger_domain_blue":
      if (GetClassState($currentPlayer, $CS_NumBluePlayed) > 1) return "-";
      else if ($additionalCosts != "-") {
        $modes = explode(",", $additionalCosts);
        $countModes = count($modes);
        for ($i = 0; $i < $countModes; ++$i) {
          if ($modes[$i] == "Transcend") return "-";
        }
      }
      return "GY";
    case "a_drop_in_the_ocean_blue":
    case "homage_to_ancestors_blue":
    case "pass_over_blue":
    case "path_well_traveled_blue":
    case "preserve_tradition_blue":
    case "rising_sun_setting_moon_blue":
    case "stir_the_pot_blue":
    case "the_grain_that_tips_the_scale_blue":
      if (GetClassState($currentPlayer, $CS_NumBluePlayed) > 1) return "-";
      else return "GY";
    case "relentless_pursuit_blue":
      if (GetClassState($otherPlayer, $CS_NumTimesHeroAttacked) > 0) return "BOTDECK";
      else return "GY";
    default:
      return "GY";
  }
}

function GoesWhereEffectsModifier($cardID, $from, $player, $uniqueID)
{
  global $currentTurnEffects;
  $countCurrentTurnEffects = count($currentTurnEffects);
  $currentTurnEffectsPieces = CurrentTurnEffectsPieces();
  for ($i = $countCurrentTurnEffects - $currentTurnEffectsPieces; $i >= 0; $i -= $currentTurnEffectsPieces) {
    if ($currentTurnEffects[$i + 1] != $player) continue;
    $Effect = new CurrentEffect($i);
    $effectID = ExtractCardID($currentTurnEffects[$i]);
    switch ($effectID) {
      case "blossoming_spellblade_red":
        if (($from == "BANISH" || $from == "MELD") && SearchCurrentTurnEffectsForUniqueID($cardID) != -1) {
          RemoveCurrentTurnEffect($i);
          return "BANISH";
        }
        break;
      case "amulet_of_oblation_blue":
        $effectArr = explode("-", $currentTurnEffects[$i], 2);
        if ($cardID == $effectArr[1]) {
          RemoveCurrentTurnEffect($i);
          return "BOTDECK";
        }
        break;
      case "under_the_trap_door_blue":
        if ($uniqueID == $Effect->AppliestoUniqueID()) {
          $Effect->Remove();
          return "BANISH";
        }
      default:
        break;
    }
  }
  return -1;
}

function CanPlayInstant($phase)
{
  static $validPhases = ["M" => true, "A" => true, "D" => true, "INSTANT" => true];
  return isset($validPhases[$phase]);
}

// function to prevent players from pitching a card that they need to pay the cost
function IsCardSpecificPitchRestricted($cardID, $player, $from, &$restrictedBy): bool
{
  global $layers;
  if ($from != "HAND" || ($layers[1] ?? -1) != $player) return false;
  $source = $layers[0] ?? "";
  switch ($source) {
    case "undead_grasp":
      $restricted = SubtypeContains($cardID, "Zombie")
        && SearchCount(SearchHand($player, subtype: "Zombie")) == 1;
      break;
    case "art_of_the_phoenix_war_red":
      $restricted = CardName($cardID) == CardName("phoenix_flame_red")
        && SearchCount(SearchMultizone($player, "MYHAND:isSameName=phoenix_flame_red")) == 1;
      break;
    default:
      return false;
  }

  if (!$restricted) return false;
  $restrictedBy = $source;
  return true;
}

function IsPitchRestricted($cardID, &$restrictedBy, $from = "", $index = -1, $pitchRestriction = "", $phase = "P", $player = "")
{
  global $currentTurnEffects;
  if ($player === "") $player = $GLOBALS["playerID"];
  $playerID = $player;
  if(PitchValue($cardID) <= 0) return true; //Can't pitch mentors or landmarks
  if (IsCardSpecificPitchRestricted($cardID, $playerID, $from, $restrictedBy)) return true;
  $countCurrentTurnEffects = count($currentTurnEffects);
  $currentTurnEffectsPieces = CurrentTurnEffectsPieces();
  for ($i = $countCurrentTurnEffects - $currentTurnEffectsPieces; $i >= 0; $i -= $currentTurnEffectsPieces) {
    if ($currentTurnEffects[$i + 1] != $playerID) continue;
    $effectStr = $currentTurnEffects[$i];
    $effectSuffix = null;
    $effectID = StripCardIDSuffix($effectStr, $effectSuffix);
    switch ($effectID) {
      case "chains_of_eminence_red":
        if ($effectSuffix !== null && GamestateSanitize(NameOverride($cardID)) == $effectSuffix) {
          $restrictedBy = "chains_of_eminence_red";
          return true;
        }
      default:
        break;
    }
  }
  if (SearchCurrentTurnEffects("frost_lock_blue-3", $playerID) && CardCost($cardID) == 0) {
    $restrictedBy = "frost_lock_blue";
    return true;
  }
  if (SearchCurrentTurnEffects("barbed_undertow_red-1", $playerID) && ColorContains($cardID, 1, $playerID)) {
    $restrictedBy = "barbed_undertow_red";
    return true;
  } else if (SearchCurrentTurnEffects("barbed_undertow_red-2", $playerID) && ColorContains($cardID, 2, $playerID)) {
    $restrictedBy = "barbed_undertow_red";
    return true;
  } else if (SearchCurrentTurnEffects("barbed_undertow_red-3", $playerID) && ColorContains($cardID, 3, $playerID)) {
    $restrictedBy = "barbed_undertow_red";
    return true;
  }
  if (ChiOwed($playerID) > 0 && !SubtypeContains($cardID, "Chi", $playerID)) return true;
  $nameBlocked = NameBlocked($cardID, 0, $from, true);
  if(($phase == "P" || $phase == "CHOOSEHANDCANCEL") && $nameBlocked){
    $restrictedBy = "Name Blocked";
    return true;
  }
  return false;
}

//Cards that transform an Ash, so they can only be played with an Ash to target.
function AshTransformTargetCards(): array
{
  return [
    "silken_form",
    "invoke_dracona_optimai_red",
    "invoke_tomeltai_red",
    "invoke_dominia_red",
    "invoke_azvolai_red",
    "invoke_cromai_red",
    "invoke_kyloria_red",
    "invoke_miragai_red",
    "invoke_nekria_red",
    "invoke_ouvia_red",
    "invoke_themai_red",
    "invoke_vynserakai_red",
    "invoke_yendurai_red",
    "skittering_sands_red",
    "skittering_sands_yellow",
    "skittering_sands_blue"
  ];
}

//Cards that grant an Ash ward, so they can only be played with an Ash to target.
function AshWardTargetCards(): array
{
  return ["sand_cover_red", "sand_cover_yellow", "sand_cover_blue"];
}

//Cards that can only be played targeting a weapon attack.
function WeaponAttackTargetCards(): array
{
  return [
    "rout_red",
    "singing_steelblade_yellow",
    "overpower_red",
    "overpower_yellow",
    "overpower_blue",
    "biting_blade_red",
    "biting_blade_yellow",
    "biting_blade_blue",
    "stroke_of_foresight_red",
    "stroke_of_foresight_yellow",
    "stroke_of_foresight_blue"
  ];
}

function IsPlayRestricted($cardID, &$restriction, $from = "", $index = -1, $player = "", $resolutionCheck = false)
{
  global $CS_NumBoosted, $combatChain, $CombatChain, $currentPlayer, $mainPlayer, $CS_Num6PowBan;
  global $CS_NumFusedEarth, $CS_NumFusedIce, $CS_NumFusedLightning, $CS_NumNonAttackCards, $defPlayer, $CS_NumCardsPlayed, $CS_NumLightningPlayed;
  global $CS_NumAttackCards, $CS_NumBloodDebtPlayed, $layers, $CS_HitsWithWeapon, $CS_AttacksWithWeapon, $CS_CardsEnteredGY, $CS_NumRedPlayed, $CS_NumPhantasmAADestroyed;
  global $CS_Num6PowDisc, $CS_HighestRoll, $CS_NumCrouchingTigerPlayedThisTurn, $chainLinks, $CS_NumInstantPlayed, $CS_PowDamageDealt;
  global $CS_TunicTicks, $CS_NumActionsPlayed, $CCS_NumUsedInReactions, $CS_NumAllyPutInGraveyard, $turn, $CS_PlayedNimblism, $CS_NumAttackCardsAttacked, $CS_NumAttackCardsBlocked;
  global $CS_NumCardsDrawn, $chainLinkSummary, $CCS_AttackCost, $CS_HitCounter, $CS_Num6PowPutIntoBanish;
  if ($player == "") $player = $currentPlayer;
  $otherPlayer = 3 - $currentPlayer;
  $character = &GetPlayerCharacter($player);
  $printedType = CardType($cardID);
  $type = $printedType;
  if (IsStaticType($type, $from, $cardID)) $type = GetResolvedAbilityType($cardID, $from);
  if (!$resolutionCheck) { //when running a resoulution check, only check for targets
    if (SearchAuras("bait", $player) && $cardID != "bait" && !str_contains($from, "THEIR")) {
      //exception for manual tunic mode
      if ($cardID == "fyendals_spring_tunic" && $currentPlayer == $mainPlayer && ManualTunicSetting($player) && GetClassState($player, piece: $CS_TunicTicks) == 0) {
        if (GetClassState($player, $CS_NumCardsPlayed) == 0 && $character[$index + 2] < 3) return false;
      }
      return true;
    }
    if (!CanPayChiCost($player, ChiCost($cardID))) return true;
    if (SearchCurrentTurnEffects("herald_of_judgment_yellow", $player) && $from == "BANISH") {
      $restriction = "herald_of_judgment_yellow";
      return true;
    }
    if (SearchCurrentTurnEffects("light_it_up_yellow", $player) && TypeContains($cardID, "E", $player)) {
      $restriction = "light_it_up_yellow";
      return true;
    }
    if (SearchCurrentTurnEffects("frost_lock_blue-3", $player) && CardCost($cardID, $from) == 0 && !IsStaticType($printedType, $from, $cardID)) {
      $restriction = "frost_lock_blue";
      return true;
    }
    if (SearchCurrentTurnEffectsForIndex("imperial_edict_red", $player) != -1
      && SearchCurrentTurnEffects("imperial_edict_red-" . GamestateSanitize(CardName($cardID)), $player)) {
      if ($from != "PLAY" && $from != "EQUIP" && !DelimStringContains(GetAbilityNames($cardID, $from), "Ability", true) && GetAbilityNames($cardID, $index, $from) == "") {
        $restriction = "imperial_edict_red";
        return true;
      }
    } //Can't be played
    if (SearchCurrentTurnEffects("stasis_cell_blue-" . $cardID, $player)) {
      $restriction = "stasis_cell_blue";
      return true;
    } //Can't be activated
    if ($printedType == "A"
      && $from != "PLAY"
      && GetClassState($player, $CS_NumNonAttackCards) >= 1
      && (SearchItemsForCard("signal_jammer_blue", 1) != "" || SearchItemsForCard("signal_jammer_blue", 2) != "")
      && (($signalAbilityTypes = GetAbilityTypes($cardID, from:$from)) == "" || !DelimStringContains($signalAbilityTypes, "I"))
      ){
      $restriction = "signal_jammer_blue";
      return true;
    }
    if ($player != $mainPlayer && SearchAlliesActive($mainPlayer, "themai")) {
      $restriction = "Themai";
      return true;
    }
    $effectPlayRestriction = EffectPlayCardRestricted($cardID, $type, $from, resolutionCheck: $resolutionCheck, index: $index);
    if ($effectPlayRestriction != "") {
      $restriction = $effectPlayRestriction;
      return true;
    }
    $effectAttackRestriction = EffectAttackRestricted($cardID, $type, $from, index:$index);
    if ($effectAttackRestriction != "" && $currentPlayer == $mainPlayer) {
      $restriction = $effectAttackRestriction;
      return true;
    }
  }
  if ($type == "I" && InstantRestricted($cardID, $from, $index)) {
    $restriction = "Instant cannot be played.";
    return true;
  }
  if (SubtypeContains($cardID, "Ally") && AllyAbilityRestricted($cardID, $index, $from)) return true;
  $card = GetClass($cardID, $currentPlayer);
  if ($card != "-") {
    return $card->IsPlayRestricted($restriction, $from, $index, $resolutionCheck);
  }
  $attackID = $combatChain === [] ? "" : ($combatChain[0] ?? "-");
  if (in_array($cardID, AshTransformTargetCards(), true) || in_array($cardID, AshWardTargetCards(), true)) {
    return SearchCount(SearchPermanents($player, "", "Ash")) < 1;
  }
  if (in_array($cardID, WeaponAttackTargetCards(), true)) {
    if (!$CombatChain->HasCurrentLink()) return true;
    if (SearchCombatChainAttacks($mainPlayer, type:"W") != "") return false;
    if (TypeContains($attackID, "W", $mainPlayer)) return false;
    return true;
  }
  switch ($cardID) {
    case "braveforge_bracers":
      return GetClassState($player, $CS_HitsWithWeapon) == 0;
    case "ironsong_response_red":
    case "ironsong_response_yellow":
    case "ironsong_response_blue":
      if (!$CombatChain->HasCurrentLink()) return true;
      if (!RepriseActive()) return false;
      return !TypeContains($attackID, "W", $mainPlayer);
    case "fyendals_spring_tunic":
      if (($character[$index + 2] ?? 0) == 3) return false;
      if ($currentPlayer != $mainPlayer) return true; //only tick up on your own turn
      if (ManualTunicSetting($player) && GetClassState($player, piece: $CS_TunicTicks) == 0) {
        if (GetClassState($player, $CS_NumCardsPlayed) == 0) return false;
      }
      return true;
    case "snapdragon_scalers":
      if (!$CombatChain->HasCurrentLink()) return true;
      if (CardType($attackID) != "AA") return true;
      if (CardCost($attackID) > 1) return true;
      return false;
    case "flock_of_the_feather_walkers_red":
    case "flock_of_the_feather_walkers_yellow":
    case "flock_of_the_feather_walkers_blue":    
      return SearchCount(SearchHand($currentPlayer, "", "", 1, 0)) < 1;
    case "pummel_red":
    case "pummel_yellow":
    case "pummel_blue":
      if (!$CombatChain->HasCurrentLink()) return true;
      $subtype = CardSubtype($attackID);
      $isClub = SubtypeContains($attackID, "Club");
      $isHammer = SubtypeContains($attackID, "Hammer");
      if ($isClub || $isHammer || CardType($attackID) == "AA" && CardCost($attackID, "CC") >= 2 || GetCombatChainState($CCS_AttackCost) >= 2) return false;
      return true;
    case "teklo_plasma_pistol":
    case "plasma_barrel_shot":
      return GetAbilityNames($cardID, $index, $from) == "-";
    case "teklo_foundry_heart":
    case "achilles_accelerator":
      return GetClassState($player, $CS_NumBoosted) < 1;
    case "maximum_velocity_red":
      return GetClassState($player, $CS_NumBoosted) < 3;
    case "induction_chamber_red":
      return $CombatChain->HasCurrentLink()
        && $from == "PLAY"
        && (!ClassContains($attackID, "MECHANOLOGIST", $player)
          || GetItems($player)[$index + 1] == 0
          || CardSubtype($attackID) != "Pistol"
          || GetItems($player)[$index + 2] != 2);
    case "skullbone_crosswrap":
    case "lexi_livewire":
    case "lexi":
    case "crown_of_seeds":
    case "trench_of_sunken_treasure":
    case "the_hand_that_pulls_the_strings":
      return !ArsenalHasFaceDownCard($player);
    case "twinning_blade_yellow":
    case "unified_decree_yellow":
    case "out_for_blood_red":
    case "out_for_blood_yellow":
    case "out_for_blood_blue":
    case "blade_flurry_red":
      return !$CombatChain->HasCurrentLink() || !TypeContains($attackID, "W", $mainPlayer);
    case "shiyana_diamond_gemini":
      return IsPlayRestricted(ShiyanaCharacter("shiyana_diamond_gemini"), $restriction, $from, $index, $player);
    case "feign_death_yellow":
    case "runaways":
    case "hood_of_second_thoughts":
    case "bruised_leather":
    case "four_finger_gloves":
      return !HasTakenDamage($player);
    case "tripwire_trap_red":
    case "pitfall_trap_yellow":
    case "rockslide_trap_blue":
      return $from != "ARS";
    case "rattle_bones_red":
      return SearchCount(SearchDiscard($player, "AA", "", -1, -1, "RUNEBLADE")) == 0;
    case "aetherize_blue":
      return count($layers) == 0 || SearchLayer($player, "I", "", 1) == "";
    case "lunging_press_blue":
    case "fang_strike":
    case "slither":
      return !$CombatChain->HasCurrentLink() || CardType($attackID) != "AA";
    case "reinforce_the_line_red":
    case "reinforce_the_line_yellow":
    case "reinforce_the_line_blue":
      $found = SearchCombatChainLink($player, "AA");
      return $found == "" || $found == "0";
    case "great_library_of_solana":
      return $from == "PLAY" && SearchCount(SearchHand($player, "", "", -1, -1, "", "", false, false, 2)) < 2;
    case "prism_sculptor_of_arc_light":
    case "prism":
      return count(GetSoul($player)) == 0 || $character[$index + 5] == 0;
    case "ser_boltyn_breaker_of_dawn":
    case "boltyn":
      return count(GetSoul($player)) == 0 || !HasIncreasedAttack();
    case "radiant_view":
    case "radiant_raiment":
    case "radiant_touch":
    case "radiant_flow":
    case "solar_plexus":
      return count(GetSoul($player)) == 0;
    case "celestial_cataclysm_yellow":
      return count(GetSoul($player)) < 3;
    case "graveling_growl_red":
    case "graveling_growl_yellow":
    case "graveling_growl_blue":
      return GetClassState($player, $CS_Num6PowPutIntoBanish) == 0;
    case "endless_maw_red":
    case "endless_maw_yellow":
    case "endless_maw_blue":
    case "writhing_beast_hulk_red":
    case "writhing_beast_hulk_yellow":
    case "writhing_beast_hulk_blue":
    case "convulsions_from_the_bellows_of_hell_red":
    case "convulsions_from_the_bellows_of_hell_yellow":
    case "convulsions_from_the_bellows_of_hell_blue":
    case "boneyard_marauder_red":
    case "boneyard_marauder_yellow":
    case "boneyard_marauder_blue":
    case "dread_screamer_red":
    case "dread_screamer_yellow":
    case "dread_screamer_blue":
    case "hungering_slaughterbeast_red":
    case "hungering_slaughterbeast_yellow":
    case "hungering_slaughterbeast_blue":
    case "unworldly_bellow_red":
    case "unworldly_bellow_yellow":
    case "unworldly_bellow_blue":
      return (new Discard($player))->NumCards() < 3;
    case "doomsday_blue":
      return SearchCount(SearchBanish($player, "", "", -1, -1, "", "", true)) < 6;
    case "eclipse_blue":
      return GetClassState($player, $CS_NumBloodDebtPlayed) < 6;
    case "aether_ironweave":
      return GetClassState($player, $CS_NumAttackCards) == 0 || GetClassState($player, $CS_NumNonAttackCards) == 0;
    case "blood_drop_brocade":
      if ($player == $mainPlayer) return GetClassState($player, piece: $CS_PowDamageDealt) == 0;
      else return GetClassState($otherPlayer, piece: $CS_PowDamageDealt) == 0; // this is technically incorrect and will allow activating if the opponent hits your ally
    case "rally_the_rearguard_red":
    case "rally_the_rearguard_yellow":
    case "rally_the_rearguard_blue":
    case "rally_the_coast_guard_red":
    case "rally_the_coast_guard_yellow":
    case "rally_the_coast_guard_blue":
      if ($index == 0 && $from == "PLAY") return true;
      else if ($from == "PLAY" && is_numeric($index) && isset($combatChain[$index + 7])) return SearchCurrentTurnEffects($cardID, $player, false, true) == $combatChain[$index + 7];
      else if ($from == "PASTCHAINLINK") {
        return true;
        // $LinkNum = explode("-", $index)[1] ?? -1;
        // $ind = explode("-", $index)[0];
        // if ($ind == 0) return true;
        // if ($LinkNum == -1) return true;
        // $LinkCard = $ChainLinks->GetLink($LinkNum)->GetLinkCard($ind);
        // return $LinkCard->NumTimesUsed() >= 1;
      }
      else if ($from == "COMBATCHAINATTACKS") 
        return true; // don't let the defender activate an attacking rally
      else return false;
    case "memorial_ground_red":
    case "memorial_ground_yellow":
    case "memorial_ground_blue":
      $maxCost = 2;
      if ($cardID == "memorial_ground_yellow") $maxCost = 1;
      elseif ($cardID == "memorial_ground_blue") $maxCost = 0;
      return SearchDiscard($player, "AA", "", $maxCost) == "";
    case "plume_of_evergrowth":
      $found = CombineSearches(SearchDiscard($player, "AA", talent: "EARTH"), SearchDiscard($player, "A", talent: "EARTH"));
      $found = CombineSearches(SearchDiscard($player, "I", talent: "EARTH"), $found);
      return $found == "";
    case "tome_of_harvests_blue":
    case "seeds_of_tomorrow_blue":
      return $from == "ARS" || ArsenalEmpty($player);
    case "summerwood_shelter_red":
    case "summerwood_shelter_yellow":
    case "summerwood_shelter_blue":
      $found = CombineSearches(SearchCombatChainLink($defPlayer, "A", talent: "EARTH,ELEMENTAL"), SearchCombatChainLink($defPlayer, "AA", talent: "EARTH,ELEMENTAL"));
      return $found == "" || $found == "0";
    case "sow_tomorrow_red":
    case "sow_tomorrow_yellow":
    case "sow_tomorrow_blue":
      return SowTomorrowIndices($player, $cardID) == "";
    case "amulet_of_earth_blue":
      return $from == "PLAY" && GetClassState($player, $CS_NumFusedEarth) == 0;
    case "blizzard_blue":
      if ($CombatChain->HasCurrentAttack()) return false;//If there's an attack, there's a valid target
      return !IsLayerStep();
    case "amulet_of_ice_blue":
      return $from == "PLAY" && GetClassState($player, $CS_NumFusedIce) == 0;
    case "lightning_press_red":
    case "lightning_press_yellow":
    case "lightning_press_blue":
      $targets = TargetAttackActionCard(maxCost:1);
      return count($targets) == 0;
    case "shock_striker_red":
    case "shock_striker_yellow":
    case "shock_striker_blue":
      return SearchCurrentTurnEffects($cardID, $player);
    case "amulet_of_lightning_blue":
      return $from == "PLAY" && GetClassState($player, $CS_NumFusedLightning) == 0;
    case "spellbound_creepers":
      return GetClassState($player, $CS_NumAttackCardsAttacked) == 0 && GetClassState($player, $CS_NumAttackCardsBlocked) == 0; // Attacked with/Blocked with
    case "sutcliffes_suede_hides":
      return !$CombatChain->HasCurrentLink() || CardType($attackID) != "AA" || GetClassState($currentPlayer, $CS_NumNonAttackCards) == 0;
    case "ragamuffins_hat":
      return count(GetHand($player)) != 1;
    case "deep_blue":
      return count(GetHand($player)) == 0;
    case "shatter_yellow":
      return !$CombatChain->HasCurrentLink() || !TypeContains($attackID, "W", $mainPlayer) || Is1H($attackID);
    case "blade_runner_red":
    case "blade_runner_yellow":
    case "blade_runner_blue":
      if (!$CombatChain->HasCurrentLink()) return true;
      if (SearchCombatChainAttacks($mainPlayer, type:"W", is1h:true) != "") return false;
      if (TypeContains($attackID, "W", $mainPlayer) && Is1H($attackID)) return false;
      return true;
    case "crown_of_reflection":
      return $player != $mainPlayer;
    case "even_bigger_than_that_red":
    case "even_bigger_than_that_yellow":
    case "even_bigger_than_that_blue":
      return GetClassState($player, piece: $CS_PowDamageDealt) == 0;
    case "amulet_of_assertiveness_yellow":
      return $from == "PLAY" && count(GetHand($player)) < 4;
    case "amulet_of_echoes_blue":
      return $from == "PLAY" && IsAmuletOfEchoesRestricted($from);
    case "amulet_of_havencall_blue":
      return $from == "PLAY" && count(GetHand($player)) > 0;
    case "amulet_of_ignition_yellow":
      return $from == "PLAY" && GetClassState($player, $CS_NumCardsPlayed) >= 1;
    case "amulet_of_intervention_blue":
      return $from == "PLAY" && !IsTargetedByLethalSource($player);
    case "helm_of_sharp_eye":
      return !IsWeaponGreaterThanTwiceBasePower();
    case "amulet_of_oblation_blue":
      return $from == "PLAY" && (GetClassState(1, $CS_CardsEnteredGY) == 0 && GetClassState(2, $CS_CardsEnteredGY) == 0 || !$CombatChain->HasCurrentLink() || CardType($attackID) != "AA");
    case "thrust_red":
    case "blade_flash_blue":
      return !$CombatChain->HasCurrentLink() || CardSubType($attackID) != "Sword";
    case "flamescale_furnace":
    case "sash_of_sandikai":
      return GetClassState($player, $CS_NumRedPlayed) == 0;
    case "tome_of_firebrand_red":
      return $player != $mainPlayer || NumDraconicChainLinks() < 4;
    case "ghostly_touch":
      return $character[$index + 2] < 2 && !SearchCurrentTurnEffects($cardID, $player);
    case "frightmare_red":
      return GetClassState($player, $CS_NumPhantasmAADestroyed) < 1;
    case "semblance_blue":
      if ($CombatChain->HasCurrentLink()) return !ClassContains($attackID, "ILLUSIONIST", $player);
      else if (count($layers) != 0) return !ClassContains($layers[0], "ILLUSIONIST", $player);
      return true;
    case "tide_flippers":
      return !$CombatChain->HasCurrentLink() || PowerValue($attackID, $mainPlayer, "CC") > 2 || CardType($attackID) != "AA";
    case "waning_moon":
      return GetClassState($player, $CS_NumNonAttackCards) == 0;
    case "alluvion_constellas":
    case "hanabi_blaster":
      return $character[$index + 2] < 2;
    case "spellfire_cloak":
      return $player == $mainPlayer;
    case "rewind_blue":
      return SearchLayersForNAACard() == "";
    case "rok":
      return count(GetHand($player)) != 0;
    case "savage_beatdown_red":
    case "rumble_grunting_red":
    case "rumble_grunting_yellow":
    case "rumble_grunting_blue":
    case "run_roughshod_blue":
      return GetClassState($mainPlayer, $CS_Num6PowDisc) > 0 ? 0 : 1;
    case "puncture_red":
    case "puncture_yellow":
    case "puncture_blue":
      if (!$CombatChain->HasCurrentLink()) return true;
      $subtype = CardSubType($attackID);
      return $subtype != "Sword" && $subtype != "Dagger";
    case "blacktek_whisperers":
    case "mask_of_perdition":
      return !$CombatChain->HasCurrentLink() || !ClassContains($attackID, "ASSASSIN", $mainPlayer) || CardType($attackID) != "AA";
    case "shred_red":
    case "shred_yellow":
    case "shred_blue":
      $countChainLinks = count($chainLinks);
      $chainLinkPieces = ChainLinksPieces();
      for ($i = 0; $i < $countChainLinks; ++$i) {
        if (ClassContains($chainLinks[$i][0], "ASSASSIN", $mainPlayer)) {
          $chainLinkILen = count($chainLinks[$i]);
          for ($j = $chainLinkPieces; $j < $chainLinkILen; $j += $chainLinkPieces) {
            if ($chainLinks[$i][$j + 1] == $defPlayer && $chainLinks[$i][$j+2] == 1) return false;
          }
        }
      }
      return NumCardsBlocking() < 1 || !ClassContains($attackID, "ASSASSIN", $mainPlayer);
    case "cut_to_the_chase_red":
    case "cut_to_the_chase_yellow":
    case "cut_to_the_chase_blue":
      return !$CombatChain->HasCurrentLink() || !ClassContains($attackID, "ASSASSIN", $mainPlayer) || ContractType($attackID, player:$mainPlayer) == "";
    case "point_the_tip_red":
    case "point_the_tip_yellow":
    case "point_the_tip_blue":
      $arsenalHasFaceUp = ArsenalHasArrowCardFacing($mainPlayer, "UP");
      if (!$arsenalHasFaceUp) $restriction = "There must be a face up arrow in your arsenal.";
      return !$arsenalHasFaceUp;
    case "invoke_suraya_yellow":
      return CountAura("spectral_shield", $currentPlayer) < 1;
    case "uzuri_switchblade":
    case "uzuri":
      return !$CombatChain->HasCurrentLink() || !HasStealth($attackID) || count(GetHand($player)) == 0;
    case "silverwind_shuriken_blue":
      return $from == "PLAY" ? !$CombatChain->HasCurrentLink() || !HasCombo($attackID) : false;
    case "concealed_blade_blue":
      return !$CombatChain->HasCurrentLink() || CardType($attackID) != "AA" || !ClassContains($attackID, "ASSASSIN", $mainPlayer) && !ClassContains($attackID, "NINJA", $mainPlayer);
    case "short_and_sharp_red":
    case "short_and_sharp_yellow":
    case "short_and_sharp_blue":
      if (!$CombatChain->HasCurrentLink()) return true;
      $subtype = CardSubtype($attackID);
      if ($subtype == "Dagger" || CardType($attackID) == "AA" && PowerValue($attackID, $mainPlayer, "CC") <= 2) return false;
      return true;
    case "mask_of_malicious_manifestations":
      return count(GetHand($player)) + count(GetArsenal($player)) < 1;
    case "death_touch_red":
    case "death_touch_yellow":
    case "death_touch_blue":
    case "virulent_touch_red":
    case "virulent_touch_yellow":
    case "virulent_touch_blue":
      return $from == "HAND";
    case "threadbare_tunic":
      return count(GetHand($player)) > 0;
    case "fleet_foot_sandals":
      return !$CombatChain->HasCurrentLink() || CardType($attackID) != "AA" && !TypeContains($attackID, "W", $mainPlayer) || PowerValue($attackID, $mainPlayer, "CC", base:true) > 1;
    case "luminaris_celestial_fury":
      return !$CombatChain->HasCurrentLink() || !str_contains(NameOverride($attackID, $mainPlayer), "Herald") && !SubtypeContains($attackID, "Angel", $mainPlayer);
    case "angelic_descent_red":
    case "angelic_descent_yellow":
    case "angelic_descent_blue":
      return !$CombatChain->HasCurrentLink() || !str_contains(NameOverride($attackID, $mainPlayer), "Herald");
    case "angelic_wrath_red":
    case "angelic_wrath_yellow":
    case "angelic_wrath_blue":
      $found = GetChainLinkCards($defPlayer, nameContains: "Herald");
      if ($found != "" && $found != "0") {
        return false;  
      }
      $pastHeralds = SearchCombatChainAttacks($player, nameIncludes:"Herald");
      if ($pastHeralds != "") return false;
      return !$CombatChain->HasCurrentLink() || !str_contains(NameOverride($attackID, $mainPlayer), "Herald");
    case "celestial_reprimand_red":
    case "celestial_reprimand_yellow":
    case "celestial_reprimand_blue":
      return count($combatChain) < CombatChainPieces() * 2 || !str_contains(NameOverride($attackID, $mainPlayer), "Herald");
    case "celestial_resolve_red":
    case "celestial_resolve_yellow":
    case "celestial_resolve_blue":
      return count($combatChain) < CombatChainPieces() * 2 || GetChainLinkCards($defPlayer, nameContains: "Herald") == "";
    case "v_for_valor_red":
    case "v_for_valor_yellow":
    case "v_for_valor_blue":
      $hand = &GetHand($currentPlayer);
      return $from == "PLAY" && count($hand) == 0;
    case "resounding_courage_red":
    case "resounding_courage_yellow":
    case "resounding_courage_blue":
      return !$CombatChain->HasCurrentLink() || !ClassContains($attackID, "WARRIOR", $mainPlayer) || !TalentContains($attackID, "LIGHT", $mainPlayer);
    case "oblivion_blue":
      return NumRunechants($player) != 6;
    case "levia_redeemed":
      return $from != "PLAY" || SearchCount(SearchBanish($currentPlayer, bloodDebtOnly: true)) < 13;
    case "rugged_roller":
      return GetClassState($currentPlayer, $CS_HighestRoll) != 6;
    case "chorus_of_ironsong_yellow":
      return !$CombatChain->HasCurrentLink() || !CardNameContains($attackID, "Dawnblade", $mainPlayer, true);
    case "apocalypse_automaton_red":
      return EvoUpgradeAmount($player) == 0;//Restricted if no EVOs
    case "mask_of_three_tails":
      return HitsInCombatChain() < 3 || $player != $mainPlayer;
    case "blood_scent":
      return GetClassState($player, $CS_NumCrouchingTigerPlayedThisTurn) == 0;
    case "symbiosis_shot":
      return $character[$index + 2] <= 0;
    case "teklovossen_esteemed_magnate":
    case "teklovossen": 
      return $character[5] == 0;
    case "cogwerx_base_head":
    case "cogwerx_base_chest":
    case "cogwerx_base_arms":
    case "cogwerx_base_legs":
      return $character[$index + 2] == 0 || GetClassState($player, $CS_NumBoosted) == 0;
    case "prismatic_lens_yellow":
    case "quantum_processor_yellow":
    case "cerebellum_processor_blue":
      if ($from == "PLAY") return GetItems($player)[$index + 2] != 2; else return false;
    case "dissolving_shield_red":
    case "dissolving_shield_yellow":
    case "dissolving_shield_blue":
      if ($from == "PLAY") return GetItems($player)[$index + 1] == 0; else return false;
    case "moonshot_yellow":
      return GetClassState($player, $CS_NumBoosted) <= 0;
    case "shriek_razors":
      if (!$CombatChain->HasCurrentLink()) return true;
      if (!ClassContains($attackID, "ASSASSIN", $mainPlayer)) return true;
      //check for blocking AAs
      $countCombatChain = count($combatChain);
      $combatChainPieces = CombatChainPieces();
      for ($i = $combatChainPieces; $i < $countCombatChain; $i += $combatChainPieces) {
        if ($combatChain[$i+1] == $defPlayer && TypeContains($combatChain[$i], "AA")) return false;
      }
      return true; 
    case "evo_command_center_yellow_equip":
    case "evo_engine_room_yellow_equip":
    case "evo_smoothbore_yellow_equip":
    case "evo_thruster_yellow_equip":
    case "evo_data_mine_yellow_equip":
    case "evo_battery_pack_yellow_equip":
    case "evo_cogspitter_yellow_equip":
    case "evo_charging_rods_yellow_equip":
      return !EvoHasUnderCard($currentPlayer, $index);
    case "good_time_chapeau":
      return CountItem("gold", $currentPlayer) <= 0;
    case "kassai_of_the_golden_sand":
    case "kassai":
      return SearchCount(SearchDiscard($currentPlayer, pitch: 1)) < 2 || SearchCount(SearchDiscard($currentPlayer, pitch: 2)) < 2;
    case "prized_galea":
      return !TypeContains($attackID, "W", $currentPlayer);
    case "hood_of_red_sand":
      return SearchCount(SearchDiscard($currentPlayer, pitch: 1)) < 1 || SearchCount(SearchDiscard($currentPlayer, pitch: 2)) < 1 || !CardSubtype($attackID) == "Sword";
    case "cut_the_deck_red":
    case "cut_the_deck_yellow":
    case "cut_the_deck_blue":
    case "agile_engagement_red":
    case "agile_engagement_yellow":
    case "agile_engagement_blue":
    case "vigorous_engagement_red":
    case "vigorous_engagement_yellow":
    case "vigorous_engagement_blue":
      return !$CombatChain->HasCurrentLink() || !ClassContains($attackID, "WARRIOR", $mainPlayer);
    case "fatal_engagement_red":
    case "fatal_engagement_yellow":
    case "fatal_engagement_blue":
      return !$CombatChain->HasCurrentLink() || NumAttacksBlocking() == 0;
    case "cintari_sellsword":
      return GetClassState($player, $CS_AttacksWithWeapon) <= 0;
    case "balance_of_justice":
      return GetClassState($otherPlayer, $CS_NumCardsDrawn) < 2;
    case "graven_call":
      if ($from == "GY") return CountItem("silver", $currentPlayer) < 2; else return false;
    case "mask_of_recurring_nightmares":
      if (!$CombatChain->HasCurrentLink()) return true;
      return false;
    case "pass_over_blue":
      return count(GetDiscard($otherPlayer)) <= 0;
    case "preserve_tradition_blue":
      return CombineSearches(SearchDiscard($player, "A"), SearchDiscard($player, "AA")) == "";
    case "tide_chakra_red":
    case "tide_chakra_yellow":
    case "tide_chakra_blue":
    case "hiss_red":
    case "hiss_yellow":
    case "hiss_blue":
    case "intimate_inducement_red":
    case "intimate_inducement_yellow":
    case "intimate_inducement_blue":
    case "venomous_bite_red":
    case "venomous_bite_yellow":
    case "venomous_bite_blue":
      if (!$CombatChain->HasCurrentLink()) return true;
      if (CardType($attackID) == "AA" && (ClassContains($attackID, "ASSASSIN", $player) || TalentContains($attackID, "MYSTIC", $player))) return false;
      return true;
    case "truths_retold":
    case "uphold_tradition":
    case "aqua_seeing_shell":
    case "skycrest_keikoi":
    case "skybody_keikoi":
    case "skyhold_keikoi":
    case "skywalker_keikoi":
      $charIndex = FindCharacterIndex($player, $cardID);
      return $character[$charIndex + 12] != "DOWN";
    case "waves_of_aqua_marine":
    case "aqua_laps":
      $charIndex = FindCharacterIndex($player, $cardID);
      return $character[$charIndex + 12] != "DOWN" || !$CombatChain->HasCurrentLink();
    case "a_drop_in_the_ocean_blue":
    case "path_well_traveled_blue":
    case "the_grain_that_tips_the_scale_blue":
      if ($CombatChain->HasCurrentLink()) return false;//If there's an attack, there's a valid target
      if (count($chainLinks) > 0) return false; //If there's an attack on previous chain links, there's a valid target
      return !IsLayerStep();
    case "just_a_nick_red":
      if (!$CombatChain->HasCurrentLink()) return true;
      if (HasStealth($attackID)) return false;
      if (LinkBasePower() <= 1 && CardType($attackID) == "AA") return false;
      return true;
    case "astral_etchings_red":
    case "astral_etchings_yellow":
    case "astral_etchings_blue":
      $auras = &GetAuras($player);
      foreach ($auras as $aura) { 
        if (HasWard($aura, $player)) return false;
      }
      return true;
    case "maul_yellow":
      if (!$CombatChain->HasCurrentLink()) return true;
      if (CardNameContains($attackID, "Crouching Tiger", $player)) return false;
      if (LinkBasePower() <= 1 && CardType($attackID) == "AA") return false;
      return true;
    case "longdraw_half_glove":
      return count(GetHand($player)) + count(GetArsenal($player)) < 2;
    case "enigma_new_moon":
      return GetPlayerNumEquipment($player, "DOWN") <= 0;
    case "aurora_shooting_star":
    case "aurora":
    case "shock_frock":
      return GetClassState($player, $CS_NumLightningPlayed) == 0;
    case "oscilio_constella_intelligence":
    case "oscilio":
      return SearchCount(SearchMultiZone($player, "MYHAND:type=I")) == 0;
    case "hidden_agenda":
      return !ArsenalHasArrowCardFacing($player, "DOWN");
    case "flight_path":
      return !HasAimCounter();
    case "well_grounded":
      return SearchCount(SearchBanish($player, talent: "EARTH")) < 4;
    case "twinkle_toes":
      return GetClassState($player, $CS_NumInstantPlayed) <= 0;
    case "ink_lined_cloak":
      return !HasAuraWithSigilInName($currentPlayer);
    case "arakni_black_widow":
    case "arakni_funnel_web":
    case "arakni_redback":
      if (!($CombatChain->HasCurrentLink() && ClassContains($attackID, "ASSASSIN", $currentPlayer))) return true;
      if (SearchHand($currentPlayer, class:"ASSASSIN") == "") return true;
      return false;
    case "arakni_orb_weaver":
      if (SearchHand($currentPlayer, class:"ASSASSIN") == "") return true;
      return false;
    case "arakni_tarantula":
      $activeDagger = $CombatChain->HasCurrentLink() && SubtypeContains($attackID, "Dagger", $currentPlayer);
      $prevLinks = GetCombatChainAttacks();
      $prevDagger = false;
      $countPrevLinks = count($prevLinks);
      $chainLinkPieces = ChainLinksPieces();
      for ($i = 0; $i < $countPrevLinks; $i += $chainLinkPieces) {
        if (SubtypeContains($prevLinks[$i], "Dagger", $currentPlayer)) $prevDagger = true;
      }
      if (!$activeDagger && !$prevDagger) return true;
      if (SearchHand($currentPlayer, class:"ASSASSIN") == "") return true;
      return false;
    case "take_up_the_mantle_yellow":
      if (!$CombatChain->HasCurrentLink()) return true;
      if (HasStealth($attackID) && DelimStringContains(CardType($attackID), "AA", true)) return false;
      return true;
    case "tarantula_toxin_red":
      if (!$CombatChain->HasCurrentLink()) return true;
      $countChainLinks = count($chainLinks);
      $chainLinkPieces = ChainLinksPieces();
      for ($i = 0; $i < $countChainLinks; ++$i) {
        if (HasStealth($chainLinks[$i][0])) {
          $chainLinkILen = count($chainLinks[$i]);
          for ($j = $chainLinkPieces; $j < $chainLinkILen; $j += $chainLinkPieces) {
            if ($chainLinks[$i][$j + 1] == $defPlayer && $chainLinks[$i][$j+2] == 1) return false;
          }
        }
        if (SubtypeContains($chainLinks[$i][0], "Dagger", $currentPlayer)) {
          if ($chainLinks[$i][2] == 1) return false;
          if (SearchCharacterForUniqueID($chainLinks[$i][8], $currentPlayer) != -1) return false;
        }
      }
      if (HasStealth($attackID) && NumCardsBlocking() > 0) return false;
      if (SubtypeContains($attackID, "Dagger", $currentPlayer)) return false;
      return true;
    case "stains_of_the_redback_red":
    case "stains_of_the_redback_yellow":
    case "stains_of_the_redback_blue":
      return !$CombatChain->HasCurrentLink() || !HasStealth($attackID);
    case "two_sides_to_the_blade_red":
      if (!$CombatChain->HasCurrentLink()) return true;
      if (HasStealth($attackID)) return false;
      if (SubtypeContains($attackID, "Dagger", $currentPlayer)) return false;
      return true;
    case "affirm_loyalty_red":
    case "endear_devotion_red":
    case "blistering_blade_red":
    case "dynastic_dedication_red":
    case "imperial_intent_red":
      if (!$CombatChain->HasCurrentLink()) return true;
      if (SearchCombatChainAttacks($currentPlayer, subtype:"Dagger") != "") return false;
      if (SubtypeContains($CombatChain->CurrentAttack(), "Dagger", $currentPlayer)) return false;
      return true;
    case "brothers_of_flame_red":
      if (NumDraconicChainLinks() < 2) return true;
      if (!$CombatChain->HasCurrentLink()) return true;
      if (!SubtypeContains($CombatChain->CurrentAttack(), "Dagger", $currentPlayer)) return true;
      return false;
    case "scalding_iron_red":
    case "searing_gaze_red":
    case "sizzling_steel_red":
    case "stabbing_pain_red":
      if (!$CombatChain->HasCurrentLink()) return true;
      if (!SubtypeContains($CombatChain->CurrentAttack(), "Dagger", $currentPlayer)) return true;
      return false;
    case "sisters_of_fire_red":
      if (NumDraconicChainLinks() < 2) return true;
      // intentional fall-through: otherwise same restriction as the cases below
    case "blinding_beam_red":
    case "blinding_beam_yellow":
    case "blinding_beam_blue":
    case "provoke_blue":
      return !$CombatChain->HasCurrentLink();
    case "dragonscaler_flight_path":
      if(!$CombatChain->HasCurrentLink() && SearchLayersForPhase("RESOLUTIONSTEP") == -1) return true;
      $previousLink = SearchCombatChainAttacks($currentPlayer, talent:"DRACONIC") == "";
      $currentLink = !TalentContains($attackID, "DRACONIC", $currentPlayer);
      if ($previousLink && $currentLink) return true;
      return false;
    case "vow_of_vengeance":
    case "hand_of_vengeance":
    case "path_of_vengeance":
      $otherChar = &GetPlayerCharacter($otherPlayer);
      if (!CardNameContains($otherChar[0], "Arakni")) return true;
      break;
    case "oath_of_loyalty_red":
      return GetClassState($currentPlayer, piece: $CS_NumActionsPlayed) > 0;
    case "starting_point":
      return GetCombatChainState($CCS_NumUsedInReactions) == 0;
    case "perforate_yellow":
      // make sure you have at least one dagger equipped
      $mainCharacter = &GetPlayerCharacter($mainPlayer);
      $countMainCharacter = count($mainCharacter);
      $characterPieces = CharacterPieces();
      for ($i = 0; $i < $countMainCharacter; $i += $characterPieces) {
        if (SubtypeContains($mainCharacter[$i], "Dagger", $mainPlayer)) return false;
      }
      return true;
    case "to_the_point_red":
    case "to_the_point_yellow":
    case "to_the_point_blue":
    case "scar_tissue_red":
    case "scar_tissue_yellow":
    case "scar_tissue_blue":
    case "take_a_stab_red":
    case "take_a_stab_yellow":
    case "take_a_stab_blue":
      if (!$CombatChain->HasCurrentLink()) return true;
      $countChainLinksLocal = count($chainLinks);
      for ($i = 0; $i < $countChainLinksLocal; ++$i) {
        if (SubtypeContains($chainLinks[$i][0], "Dagger") && $chainLinks[$i][2] == 1) {
          return false;
        }
      }
      return !DelimStringContains(CardSubType($attackID), "Dagger");
    case "bunker_beard":
      if (!$CombatChain->HasCurrentLink()) return true;
      return SearchArsenal($currentPlayer, type:"A") == "" && SearchArsenal($currentPlayer, type:"AA");
    case "outed_red":
      return CheckMarked($currentPlayer);
    case "lay_low_yellow":
      return CheckMarked($currentPlayer) && !IsAllyAttacking();
    case "exposed_blue":
      if (!$CombatChain->HasCurrentLink()) return true;
      if (CheckMarked($currentPlayer)) return true;
      return false;
    case "put_in_context_blue":
      if (!$CombatChain->HasCurrentLink()) return true;
      if (LinkBasePower() > 3) return true;
      return false;
    case "nip_at_the_heels_blue":
      if (!$CombatChain->HasCurrentLink()) return true;
      if (PowerValue($attackID, $mainPlayer, "CC", base:true) > 3) return true;
      return false;
    case "war_cry_of_bellona_yellow":
      if ($from == "HAND") return false;
      if (!$CombatChain->HasCurrentLink()) return true;
      if (!CardNameContains($attackID, "Raydn", $mainPlayer, true)) return true;
      return false;
    case "quickdodge_flexors":
      if (!IsHeroAttackTarget()) return true;
      return false;
    case "gravy_bones_shipwrecked_looter":
    case "gravy_bones":
    case "puffin_hightail":
    case "puffin":
    case "marlynn_treasure_hunter":
    case "marlynn":
    case "scurv_stowaway":
      if (CheckTapped("MYCHAR-$index", $currentPlayer)) return true;
      return CountItemByName("Gold", $currentPlayer) == 0;
    case "compass_of_sunken_depths":
    case "redspine_manta":
    case "hammerhead_harpoon_cannon":
    case "polly_cranka":
    case "sticky_fingers":
    case "lyath_goldmane":
    case "lyath_goldmane_vile_savant":
    case "tuffnut":
    case "tuffnut_bumbling_hulkster":
    case "bravo_flattering_showman":
      return CheckTapped("MYCHAR-$index", $currentPlayer);
    case "rust_belt":
      return GetUntapped($player, "MYITEMS", "subtype=Cog") == "";
    case "spitfire":
      if (CheckTapped("MYCHAR-$index", $currentPlayer)) return true;
      if (GetUntapped($player, "MYITEMS", "subtype=Cog") == "") return true;
      return false;
    case "cogwerx_blunderbuss":
      if (!CheckTapped("MYCHAR-$index", $currentPlayer) && $turn[0] == "M") return false;
      if (SearchCurrentTurnEffects("cogwerx_blunderbuss", $player)) return true;
      if (GetUntapped($player, "MYITEMS", "subtype=Cog") != "") return false;
      return true;
    case "dead_threads":
      return CheckTapped("MYCHAR-$index", $currentPlayer) || GetClassState($currentPlayer, $CS_NumAllyPutInGraveyard) == 0;
    case "riggermortis_yellow":
    case "swabbie_yellow":
    case "limpit_hop_a_long_yellow":
    case "barnacle_yellow":
    case "oysten_heart_of_gold_yellow":
    case "wailer_humperdinck_yellow":
    case "polly_cranka_ally":
    case "sticky_fingers_ally":
    case "scooba_salty_sea_dog_yellow":
    case "kelpie_tangled_mess_yellow":
      if($from == "PLAY") return CheckTapped("MYALLY-$index", $currentPlayer);
      return false;
    case "sky_skimmer_red":
    case "sky_skimmer_yellow":
    case "sky_skimmer_blue":
    case "cloud_skiff_red":
    case "cloud_skiff_yellow":
    case "cloud_skiff_blue":
      if ($player != $mainPlayer) return true;
      if ($from != "PLAY" && $from != "COMBATCHAINATTACKS") return false;
      if (GetUntapped($player, "MYITEMS", "subtype=Cog") == "") return true;
      if ($from == "PLAY" && $combatChain[11] >= 1) return true;
      if ($from == "COMBATCHAINATTACKS" && $chainLinks[$index][9] >= 1) return true;
      return false;
    case "cloud_city_steamboat_red":
    case "cloud_city_steamboat_yellow":
    case "cloud_city_steamboat_blue":
    case "cogwerx_zeppelin_red":
    case "cogwerx_zeppelin_yellow":
    case "cogwerx_zeppelin_blue":
      if ($player != $mainPlayer) return true;
      if ($from != "PLAY" && $from != "COMBATCHAINATTACKS") return false;
      if (GetUntapped($player, "MYITEMS", "subtype=Cog") == "") return true;
      if ($from == "PLAY" && $combatChain[11] >= 2) return true;
      if ($from == "COMBATCHAINATTACKS" && $chainLinks[$index][9] >= 2) return true;
      return false;
    case "palantir_aeronought_red":
    case "jolly_bludger_yellow":
    case "cogwerx_dovetail_red":
      if ($player != $mainPlayer) return true;
      if ($from != "PLAY" && $from != "COMBATCHAINATTACKS") return false;
      if (GetUntapped($player, "MYITEMS", "subtype=Cog") == "") return true;
      if ($from == "PLAY" && $combatChain[11] >= 3) return true;
      if ($from == "COMBATCHAINATTACKS" && $chainLinks[$index][9] >= 3) return true;
      return false;
    case "old_knocker":
    case "goldkiss_rum":
      return CheckTapped("MYCHAR-0", $currentPlayer);
    case "swiftstrike_bracers":
    case "quick_clicks":
      return GetClassState($currentPlayer, $CS_PlayedNimblism) == 0;
    case "captains_coat":
      return GetClassState($currentPlayer, $CS_NumCardsDrawn) == 0;
    case "platinum_amulet_blue":
      return $from == "PLAY" && NumCardsBlocking() < 1;
    case "arcane_compliance_blue":
      return SearchLayersCardType("A") == "" && SearchLayersCardType("AA") == "";
    case "iris_of_the_blossom":
      $hand = GetHand($currentPlayer);
      if (GetClassState($player, $CS_HitCounter) == 0) return true;
      return CheckTapped("MYCHAR-$index", $currentPlayer) || count($hand) == 0;
    case "okana_scar_wraps":
      if (!$CombatChain->HasCurrentLink()) return true;
      if (!ClassContains($attackID, "NINJA", $currentPlayer) || !TypeContains($attackID, "AA", $currentPlayer)) return true;
      $edgeThere = SearchCharacterAlive($currentPlayer, "edge_of_autumn");
      $attacks = GetCombatChainAttacks();
      $countChainLinkSummary = count($chainLinkSummary);
      $chainLinkSummaryPieces = ChainLinkSummaryPieces();
      $chainLinksPieces = ChainLinksPieces();
      for ($i = 0; $i < $countChainLinkSummary; $i += $chainLinkSummaryPieces) {
        $ind = intdiv($i, $chainLinkSummaryPieces) * $chainLinksPieces;
        if (!isset($attacks[$ind], $chainLinkSummary[$i + 4])) continue;
        $attackID = $attacks[$ind];
        $names = GamestateUnsanitize($chainLinkSummary[$i+4]);
        if (!DelimStringContains(CardType($attackID), "W") && DelimStringContains($names, "Edge of Autumn")) {
          $edgeThere = true;
        }
      }
      return CheckTapped("MYCHAR-$index", $currentPlayer) || !$edgeThere;
    case "legacy_of_ikaru_blue":
      return !$CombatChain->HasCurrentLink() || !ClassContains($attackID, "NINJA", $player);
    case "pleiades":
    case "pleiades_superstar":
      if (CheckTapped("MYCHAR-$index", $currentPlayer)) return true;
      //check that there's an aura with a suspense counter
      if (count(GetSuspenseAuras($currentPlayer, true)) == 0) return true;
      return false;
    case "reapers_call_red":
    case "reapers_call_yellow":
    case "reapers_call_blue":
      $abilityNames = GetAbilityNames($cardID, $index, $from);
      if ($abilityNames == "Ability" && $from != "HAND") return true;
      return false;
    default:
      return false;
  }
}

function IsDefenseReactionPlayable($cardID, $from, $played=Null)
{
  global $CombatChain, $mainPlayer;
  if (!isset($played)) $played = !IsActivated($cardID, $from);
  $attackID = $CombatChain->AttackCard()->ID();
  $extraText = GetHorrorsBuff();
  static $blocksDreacts = [
    "command_and_conquer_red" => 1, "back_stab_red" => 1, "back_stab_yellow" => 1, "back_stab_blue" => 1,
    "widowmaker_red" => 1, "widowmaker_yellow" => 1, "widowmaker_blue" => 1,
    "wreck_havoc_red" => 1, "wreck_havoc_yellow" => 1, "wreck_havoc_blue" => 1,
    "evasive_nageboshi_blue" => 1,
  ];
  if ((isset($blocksDreacts[$attackID]) || isset($blocksDreacts[$extraText])) && CardType($cardID) == "DR") return false;
  if (ExudeConfidenceRestrictsReactions()) return false;
  if ($from == "HAND" && CardSubType($attackID) == "Arrow" && SearchCharacterForCard($mainPlayer, "dreadbore")) return false;
  if (CurrentEffectPreventsDefenseReaction($from)) return false;
  if (SearchCurrentTurnEffects("corrupt_and_conquer_red", $mainPlayer) && $played) return false;
  if (SearchCurrentTurnEffects("imperial_seal_of_command_red", $mainPlayer) && CardType($cardID) == "DR") return false;
  if ($from == "HAND" && CachedTotalPower() <= 2 && (SearchCharacterForCard($mainPlayer, "benji_the_piercing_wind") || SearchCurrentTurnEffects("benji_the_piercing_wind-SHIYANA", $mainPlayer)) && (SearchCharacterActive($mainPlayer, "benji_the_piercing_wind") || SearchCharacterActive($mainPlayer, "shiyana_diamond_gemini")) && CardType($attackID) == "AA") return false;
  return true;
}

function IsAction($cardID, $from="")
{
  if(IsStaticType(CardType($cardID), $from, $cardID)) {
    $abilityType = GetAbilityType($cardID, from: $from);
    if ($abilityType == "A" || $abilityType == "AA") return true;
  }
  elseif (IsActivated($cardID, $from)) {
    $cardType = GetResolvedAbilityType($cardID, $from);
    return (DelimStringContains($cardType, "A") || $cardType == "AA");
  }
  else {
    $cardType = CardType($cardID, $from);
    if (DelimStringContains($cardType, "A") || $cardType == "AA") return true;
  }
  return false;
}

function IsActionCard($cardID)
{
  $cardType = CardType($cardID);
  if (DelimStringContains($cardType, "A") || $cardType == "AA") return true;
  return false;
}

function GoesOnCombatChain($phase, $cardID, $from, $currentPlayer)
{
  global $layers, $combatChain;
  $card = GetClass($cardID, $currentPlayer);
  if ($card != "-" && $card->GoesOnCombatChain($phase, $from)) return true;
  switch ($cardID) {
    case "mighty_windup_red":
    case "mighty_windup_yellow":
    case "mighty_windup_blue":
    case "agile_windup_red":
    case "agile_windup_yellow":
    case "agile_windup_blue":
    case "vigorous_windup_red":
    case "vigorous_windup_yellow":
    case "vigorous_windup_blue":
    case "trip_the_light_fantastic_blue":
    case "trip_the_light_fantastic_yellow":
    case "trip_the_light_fantastic_red":
    case "fruits_of_the_forest_blue":
    case "fruits_of_the_forest_yellow":
    case "fruits_of_the_forest_red":
    case "reapers_call_red":
    case "reapers_call_yellow":
    case "reapers_call_blue":
    case "tip_off_red":
    case "tip_off_yellow":
    case "tip_off_blue":
    case "deny_redemption_red":
    case "bam_bam_yellow":
    case "outside_interference_blue":
    case "fearless_confrontation_blue":
      return $phase == "B" && count($layers) == 0 || GetResolvedAbilityType($cardID, $from) == "AA";
    case "chum_friendly_first_mate_yellow":
    case "anka_drag_under_yellow":
    case "sawbones_dock_hand_yellow":
    case "chowder_hearty_cook_yellow":
    case "cutty_shark_quick_clip_yellow":
      return GetResolvedAbilityType($cardID, $from) == "AA";
    case "shelter_from_the_storm_red":
      return GetResolvedAbilityType($cardID, $from) == "DR";
    case "quickdodge_flexors":
      if (!CanBlockWithEquipment()) return false;
      if (!CanBlock($cardID, "EQUIP")) return false;
      $countCombatChain = count($combatChain);
      $combatChainPieces = CombatChainPieces();
      for ($i = 0; $i < $countCombatChain; $i += $combatChainPieces) {
        if ($combatChain[$i] == $cardID) return false;
      }
      return true;
    case "bunker_beard":
    case "clip_flexor": // equipment that *don't* go on combat chain when activated
      return $phase == "B";
    case "oldhim":
    case "oldhim_grandfather_of_eternity":
      // dreacts that don't go onto the chain
      return false;
    default:
      break;
  }
  if (canBeAddedToChainDuringDR($cardID) && $phase == "D") return true;
  if ($phase != "B" && ($from == "EQUIP" || $from == "PLAY" || $from == "COMBATCHAINATTACKS"))
    $cardType = GetResolvedAbilityType($cardID, $from, $currentPlayer);
  else if ($phase == "M" && $cardID == "guardian_of_the_shadowrealm_red" && $from == "BANISH") $cardType = GetResolvedAbilityType($cardID, $from, $currentPlayer);
  else $cardType = CardType($cardID);
  if ($phase == "B" && count($layers) == 0) return true; //Anything you play during these combat phases would go on the chain
  if (DelimStringContains($cardType, "I")) return false; //Instants as yet never go on the combat chain
  if (($phase == "A" || $phase == "D") && DelimStringContains($cardType, "A")) return false; //Non-attacks played as instants never go on combat chain
  if ($cardType == "AR") return false; // AR goes to the graveyard instead of remaining on the active chain link. CR 2.4.0 - 8.1.2b
  $activatedDRGoesOnChain = ["quickdodge_flexors" => true];
  if ($cardType == "DR" && (!IsActivated($cardID, $from) || isset($activatedDRGoesOnChain[$cardID]))) return true;
  if ($cardType == "AA" && (!TypeContains($cardID, "AA") || !IsActivated($cardID, $from))) return true; //If it's an attack action, it goes on the chain
  return false;
}

function IsStaticType($cardType, $from = "", $cardID = "")
{
  if ($from === "PLAY" || $from === "COMBATCHAINATTACKS") return true;
  if ($cardType != null) {
    if (strpos($cardType, ",") === false) {
      if ($cardType == "C" || $cardType == "E" || $cardType == "W" || $cardType == "D" || $cardType == "Companion") return true;
      if ($from === "ARS" && $cardType == "M") return true;
    } else {
      $types = explode(",", $cardType);
      foreach ($types as $type) {
        if ($type == "C" || $type == "E" || $type == "W" || $type == "D" || $type == "Companion") return true;
      }
      if ($from === "ARS" && in_array("M", $types)) return true;
    }
  }
  if ($cardID !== "" && $from === "BANISH" && AbilityPlayableFromBanish($cardID)) return true;
  return false;
}

function IsActivated($cardID, $from) {
  $cardType = CardType($cardID, $from);
  if (IsStaticType($cardType, $from, $cardID)) return true;
  if (GetAbilityTypes($cardID, -1, $from) == "") return false;
  else return GetResolvedAbilityType($cardID, $from) != $cardType;
}

function HasBladeBreak($cardID)
{
  global $defPlayer, $CID_TekloHead, $CID_TekloChest, $CID_TekloArms, $CID_TekloLegs;
  static $generatedBladeBreakCache = [];
  if (isset($generatedBladeBreakCache[$cardID])) return $generatedBladeBreakCache[$cardID];
  switch ($cardID) {
    case $CID_TekloHead:
    case $CID_TekloChest:
    case $CID_TekloArms:
    case $CID_TekloLegs:
    case "mask_of_malicious_manifestations":
    case "bloodied_shield":
    case "second_salvos":
    case "isolation_vestment":
    case "plague_mask":
    case "wristcuff_injectors":
    case "bounty_brim":
    case "stimtek_vest":
    case "needlebane_cowl":
    case "murder_sprees":
    case "needlebane_coat":
    case "needlebane_gauntlets":
    case "needlebane_steppers":
    case "quickdigit_assemblers":
    case "investments_of_providence":
      return true;
    case "vambrace_of_determination":
      return SearchCurrentTurnEffects($cardID . "-BB", $defPlayer);
    case "heirloom_of_tiger_hide":
      $char = &GetPlayerCharacter($defPlayer);
      $index = FindCharacterIndex($defPlayer, $cardID);
      return $char[$index + 12] == "UP";
    case "gloves_of_azure_waves":
      return HighTideConditionMet($defPlayer);
    default:
      return $generatedBladeBreakCache[$cardID] = GeneratedHasBladeBreak($cardID);
  }
}

function HasBattleworn($cardID)
{
  global $defPlayer;
  static $generatedBattlewornCache = [];
  if (isset($generatedBattlewornCache[$cardID])) return $generatedBattlewornCache[$cardID];
  switch ($cardID) {
    case "teklovossen_the_mechropotentb":
    case "prizeworn_pathfinders":
    case "longsword_leggings":
    case "undead_grasp":
      return true;
    case "heirloom_of_snake_hide":
      $char = &GetPlayerCharacter($defPlayer);
      $index = FindCharacterIndex($defPlayer, $cardID);
      return $char[$index + 12] == "UP";
    default:
      return $generatedBattlewornCache[$cardID] = GeneratedHasBattleworn($cardID);
  }
}

function HasTemper($cardID)
{
  static $generatedTemperCache = [];
  if (isset($generatedTemperCache[$cardID])) return $generatedTemperCache[$cardID];
  $card = GetClass($cardID, 0);
  if ($card != "-") return $generatedTemperCache[$cardID] = $card->HasTemper();
  switch ($cardID) {
    case "trampling_trackers":
      return true;
  }
  return $generatedTemperCache[$cardID] = GeneratedHasTemper($cardID);
}

function HasGuardwell($cardID)
{
  static $generatedGuardwellCache = [];
  if (isset($generatedGuardwellCache[$cardID])) return $generatedGuardwellCache[$cardID];
  $card = GetClass($cardID, 0);
  if ($card != "-") return $generatedGuardwellCache[$cardID] = $card->HasGuardwell();
  return $generatedGuardwellCache[$cardID] = GeneratedHasGuardwell($cardID);
}

function HasPiercing($cardID, $from = "")
{
  static $generatedPiercingCache = [];
  if (isset($generatedPiercingCache[$cardID])) return $generatedPiercingCache[$cardID];
  $card = GetClass($cardID, 0);
  if ($card != "-") return $generatedPiercingCache[$cardID] = $card->HasPiercing();
  switch ($cardID) {
     //Weapons with Piercing
    case "spiders_bite":
    case "spiders_bite_r":
    case "nerve_scalpel":
    case "nerve_scalpel_r":
    case "orbitoclast":
    case "orbitoclast_r":
    case "scale_peeler":
    case "scale_peeler_r":
    case "graven_call":
    case "hunters_klaive":
    case "hunters_klaive_r":
      return true;
    case "precision_press_red":
    case "precision_press_yellow":
    case "precision_press_blue":
    case "puncture_red":
    case "puncture_yellow":
    case "puncture_blue":
    case "visit_the_imperial_forge_red":
    case "visit_the_imperial_forge_yellow":
    case "visit_the_imperial_forge_blue":
      return !IsPlayRestricted($cardID, $restriction, $from) || IsCombatEffectActive($cardID);
    case "drill_shot_red":
    case "drill_shot_yellow":
    case "drill_shot_blue":
      return HasAimCounter();
    default:
      return $generatedPiercingCache[$cardID] = GeneratedHasPiercing($cardID);
  }
}

function HasTower($cardID)
{
  static $generatedTowerCache = [];
  if (isset($generatedTowerCache[$cardID])) return $generatedTowerCache[$cardID];
  $card = GetClass($cardID, 0);
  if ($card != "-") return $generatedTowerCache[$cardID] = $card->HasTower();
  return $generatedTowerCache[$cardID] = GeneratedHasTower($cardID);
}

function RequiresDiscard($cardID)
{
  static $cards = [
    "bloodrush_bellow_yellow" => 1,
    "breakneck_battery_red" => 1, "breakneck_battery_yellow" => 1, "breakneck_battery_blue" => 1,
    "savage_feast_red" => 1, "savage_feast_yellow" => 1, "savage_feast_blue" => 1,
    "savage_swing_red" => 1, "savage_swing_yellow" => 1, "savage_swing_blue" => 1,
    "wrecker_romp_red" => 1, "wrecker_romp_yellow" => 1, "wrecker_romp_blue" => 1,
    "primeval_bellow_red" => 1, "primeval_bellow_yellow" => 1, "primeval_bellow_blue" => 1,
    "barraging_big_horn_red" => 1, "barraging_big_horn_yellow" => 1, "barraging_big_horn_blue" => 1,
    "swing_fist_think_later_red" => 1, "swing_fist_think_later_yellow" => 1, "swing_fist_think_later_blue" => 1,
    "savage_beatdown_red" => 1,
    "madcap_charger_red" => 1, "madcap_charger_yellow" => 1, "madcap_charger_blue" => 1,
    "madcap_muscle_red" => 1, "madcap_muscle_yellow" => 1, "madcap_muscle_blue" => 1,
  ];
  return isset($cards[$cardID]);
}

function RequiresBanish($cardID)
{
  static $cards = [
    "expendable_limbs_blue" => 1,
    "ram_raider_red" => 1, "ram_raider_yellow" => 1, "ram_raider_blue" => 1,
    "shaden_scream_red" => 1, "shaden_scream_yellow" => 1, "shaden_scream_blue" => 1,
    "shaden_swing_red" => 1, "shaden_swing_yellow" => 1, "shaden_swing_blue" => 1,
    "tribute_to_demolition_red" => 1, "tribute_to_demolition_yellow" => 1, "tribute_to_demolition_blue" => 1,
    "tribute_to_the_legions_of_doom_red" => 1, "tribute_to_the_legions_of_doom_yellow" => 1, "tribute_to_the_legions_of_doom_blue" => 1,
  ];
  return isset($cards[$cardID]);
}

function HasBeatChest($cardID)
{
  static $generatedBeatChestCache = [];
  if (isset($generatedBeatChestCache[$cardID])) return $generatedBeatChestCache[$cardID];
  $card = GetClass($cardID, 1);
  if ($card != "-") return $generatedBeatChestCache[$cardID] = $card->HasBeatChest();
  return $generatedBeatChestCache[$cardID] = GeneratedHasBeatChest($cardID);
}

function ETASteamCounters($cardID)
{
  global $currentPlayer;
  $card = GetClass($cardID, 0);
  static $steamCounterMap = [
    "aether_sink_yellow" => 1, "dissolution_sphere_yellow" => 1, "signal_jammer_blue" => 1,
    "prismatic_lens_yellow" => 1, "quantum_processor_yellow" => 1, "tick_tock_clock_red" => 1,
    "polarity_reversal_script_red" => 1, "penetration_script_yellow" => 1, "security_script_blue" => 1,
    "backup_protocol_red_red" => 1, "backup_protocol_yel_yellow" => 1, "backup_protocol_blu_blue" => 1,
    "boom_grenade_red" => 1, "boom_grenade_yellow" => 1, "boom_grenade_blue" => 1,
    "dissolving_shield_blue" => 1, "grinding_gears_blue" => 1, "overload_script_red" => 1,
    "mhz_script_yellow" => 1, "autosave_script_blue" => 1, "golden_cog" => 1, "assembly_module_blue" => 1,
    "teklo_core_blue" => 2, "convection_amplifier_red" => 2, "dissolving_shield_yellow" => 2,
    "mini_forcefield_blue" => 2, "hadron_collider_blue" => 2, "cerebellum_processor_blue" => 2,
    "null_time_zone_blue" => 2, "clamp_press_blue" => 2, "copper_cog_blue" => 2,
    "dissolving_shield_red" => 3, "mini_forcefield_yellow" => 3,
    "hadron_collider_yellow" => 3,
    "dissipation_shield_yellow" => 4, "mini_forcefield_red" => 4, "hadron_collider_red" => 4,
    "optekal_monocle_blue" => 5, "plasma_mainline_red" => 5,
  ];
  if (isset($steamCounterMap[$cardID])) return $steamCounterMap[$cardID];
  switch ($cardID) {
    case "hyper_driver_red":
      return SearchCharacterActive($currentPlayer, "puffer_jacket") ? 4 : 3;
    case "hyper_driver_yellow":
      return SearchCharacterActive($currentPlayer, "puffer_jacket") ? 3 : 2;
    case "hyper_driver_blue":
      return SearchCharacterActive($currentPlayer, "puffer_jacket") ? 2 : 1;
    default:
      break;
  }
  if ($card != "-") return $card->ETASteamCounters();
  return 0;
}

function AbilityHasGoAgain($cardID, $from)
{
  global $currentPlayer;
  $cardID = ShiyanaCharacter($cardID);
  $set = CardSet($cardID);
  $class = CardClass($cardID);
  $subtype = CardSubtype($cardID);
  $abilityType = GetResolvedAbilityType($cardID);
  if ($class == "ILLUSIONIST" && DelimStringContains($subtype, "Aura") && SearchCharacterForCard($currentPlayer, "iris_of_reality") && $abilityType == "AA") return true;
  $card = GetClass($cardID, $currentPlayer);
  if ($card != "-") {
    return $card->AbilityHasGoAgain($from);
  }
  if ($set == "SEA") return SEAAbilityHasGoAgain($cardID, $from);
  static $setDispatch = [
    "WTR" => "WTRAbilityHasGoAgain", "ARC" => "ARCAbilityHasGoAgain", "CRU" => "CRUAbilityHasGoAgain",
    "MON" => "MONAbilityHasGoAgain", "ELE" => "ELEAbilityHasGoAgain", "EVR" => "EVRAbilityHasGoAgain",
    "UPR" => "UPRAbilityHasGoAgain", "DYN" => "DYNAbilityHasGoAgain", "OUT" => "OUTAbilityHasGoAgain",
    "DTD" => "DTDAbilityHasGoAgain", "TCC" => "TCCAbilityHasGoAgain", "EVO" => "EVOAbilityHasGoAgain",
    "HVY" => "HVYAbilityHasGoAgain", "AKO" => "AKOAbilityHasGoAgain", "AAZ" => "AAZAbilityHasGoAgain",
    "ROS" => "ROSAbilityHasGoAgain", "AIO" => "AIOAbilityHasGoAgain", "AJV" => "AJVAbilityHasGoAgain",
    "HNT" => "HNTAbilityHasGoAgain", "AST" => "ASTAbilityHasGoAgain",
    "MPG" => "MPGAbilityHasGoAgain", "SUP" => "SUPAbilityHasGoAgain", "APS" => "APSAbilityHasGoAgain",
    "AAC" => "AACAbilityHasGoAgain", "ARR" => "ARRAbilityHasGoAgain", "PEN" => "PENAbilityHasGoAgain",
  ];
  if (isset($setDispatch[$set])) return $setDispatch[$set]($cardID);
  switch ($cardID) {
    case "blossom_of_spring":
    case "bravo_flattering_showman":
      return true;
    default:
      return false;
  }
}

function DoesEffectGrantsOverpower($cardID): bool
{
  $cardID = ShiyanaCharacter($cardID);
  global $CombatChain, $mainPlayer;
  $attackID = $CombatChain->AttackCard()->ID();
  $card = GetClass($cardID, $mainPlayer);
  if ($card != "-") return $card->DoesEffectGrantOverpower();
  return match ($cardID) {
    "betsy_skin_in_the_game", "betsy", "the_golden_son_yellow", "down_but_not_out_red", "down_but_not_out_yellow", "down_but_not_out_blue", "log_fall_red", "log_fall_yellow", "machinations_of_dominion_blue" => true,
    "bank_breaker", "board_the_ship_red" => true,
    "hammerhead_harpoon_cannon" => CardNameContains($attackID, "Harpoon", $mainPlayer, true),
    "jolly_bludger_yellow-OP" => true,
    "monkey_powder_red" => true,
    "heave_ho_blue" => true,
    "burly_bones_red", "burly_bones_yellow", "burly_bones_blue" => true,
    "sinker_blue" => true,
    "mutiny_on_the_nimbus_sovereign_blue" => true,
    default => false,
  };
}

function DoesEffectGrantsDominate($cardID, $i): bool
{
  global $combatChainState, $CCS_AttackFused, $mainPlayer;
  $cardID = ShiyanaCharacter($cardID);
  $card = GetClass($cardID, $mainPlayer);
  if ($card != "-") return $card->DoesEffectGrantDominate($i);
  switch ($cardID) {
    case "bravo_showstopper":
    case "bravo":
    case "regurgitating_slog_red":
    case "regurgitating_slog_yellow":
    case "regurgitating_slog_blue":
    case "pedal_to_the_metal_red":
    case "pedal_to_the_metal_yellow":
    case "pedal_to_the_metal_blue":
    case "convection_amplifier_red":
    case "azalea_ace_in_the_hole":
    case "azalea":
    case "predatory_assault_red":
    case "predatory_assault_yellow":
    case "predatory_assault_blue":
    case "emerging_dominance_red":
    case "emerging_dominance_yellow":
    case "emerging_dominance_blue":
    case "push_forward_red-2":
    case "push_forward_yellow-2":
    case "push_forward_blue-2":
    case "high_speed_impact_red":
    case "high_speed_impact_yellow":
    case "high_speed_impact_blue":
    case "spill_blood_red":
    case "writhing_beast_hulk_red":
    case "writhing_beast_hulk_yellow":
    case "writhing_beast_hulk_blue":
    case "convulsions_from_the_bellows_of_hell_red":
    case "convulsions_from_the_bellows_of_hell_yellow":
    case "convulsions_from_the_bellows_of_hell_blue":
    case "consuming_aftermath_red":
    case "consuming_aftermath_yellow":
    case "consuming_aftermath_blue":
    case "pulping_red":
    case "pulping_yellow":
    case "pulping_blue":
    case "pound_for_pound_red":
    case "pound_for_pound_yellow":
    case "pound_for_pound_blue":
    case "lady_barthimont":
    case "oaken_old_red":
    case "glacial_footsteps_red":
    case "glacial_footsteps_yellow":
    case "glacial_footsteps_blue":
    case "shiver-2":
    case "flake_out_red":
    case "flake_out_yellow":
    case "flake_out_blue":
    case "flashfreeze_red-DOMATK":
    case "entwine_ice_red":
    case "entwine_ice_yellow":
    case "entwine_ice_blue":
    case "polar_blast_red":
    case "polar_blast_yellow":
    case "polar_blast_blue":
    case "tear_asunder_blue":
    case "bravo_star_of_the_show":
    case "valda_brightaxe":
    case "valda_seismic_impact":
    case "rise_up_red":
    case "buckle_blue":
    case "figment_of_tenacity_yellow":
    case "metis_archangel_of_tenacity":
    case "crumble_to_eternity_blue":
    case "bravo_flattering_showman":
    case "murky_water_red":
    case "stone_rain_red":
    case "gauntlets_of_the_boreal_domain-I":
    case "craterhoof":
      return true;
    case "weave_ice_red":
    case "weave_ice_yellow":
    case "weave_ice_blue":
      return GetCombatChainState($CCS_AttackFused) == 1;
    default:
      return false;
  }
}

function CharacterNumUsesPerTurn($cardID)
{
  $card = GetClass($cardID, 0);
  if ($card != "-") return $card->NumUses();
  static $unlimitedUses = [
    "bravo_showstopper" => 1, "bravo" => 1, "helios_mitre" => 1, "emperor_dracai_of_aesir" => 1,
    "seerstone" => 1, "nitro_mechanoida" => 1, "teklovossen_the_mechropotent" => 1,
    "nuu_alluring_desire" => 1, "nuu" => 1, "enigma_new_moon" => 1, "sanctuary_of_aria" => 1,
    "quickdodge_flexors" => 1, "bravo_flattering_showman" => 1, "redspine_manta" => 1,
    "cogwerx_blunderbuss" => 1, "dead_threads" => 1, "puffin" => 1,
    "puffin_hightail" => 1, "hammerhead_harpoon_cannon" => 1, "spitfire" => 1,
    "compass_of_sunken_depths" => 1, "gravy_bones" => 1, "gravy_bones_shipwrecked_looter" => 1,
    "marlynn" => 1, "marlynn_treasure_hunter" => 1, "scurv_stowaway" => 1,
    "lyath_goldmane" => 1, "lyath_goldmane_vile_savant" => 1,"pleiades" => 1, "pleiades_superstar" => 1,
    "tuffnut" => 1,
    "tuffnut_bumbling_hulkster" => 1, "mbrio_base_digits" => 1, "farflight_longbow" => 1,
  ];
  if (isset($unlimitedUses[$cardID])) return 999;
  if ($cardID === "voltaire_strike_twice" || $cardID === "bank_breaker") return 2;
  return 1;
}

//Active (2 = Always Active, 1 = Yes, 0 = No)
function CharacterDefaultActiveState($cardID)
{
  $card = GetClass($cardID, 0);
  if ($card != "-") return $card->DefaultActiveState();
  static $state0 = [
    "silken_form" => 1, "heat_wave" => 1,
    "quelling_robe" => 1, "quelling_sleeves" => 1, "quelling_slippers" => 1,
    "shroud_of_darkness" => 1, "cloak_of_darkness" => 1, "grasp_of_darkness" => 1,
    "dance_of_darkness" => 1, "blasmophet_levia_consumed" => 1,
    "okana_scar_wraps" => 1, "verdance_thorn_of_the_rose" => 1,
    "verdance" => 1, "olympia" => 1, "olympia_prized_fighter" => 1,
    "vynnset" => 1, "vynnset_iron_maiden" => 1,
  ];
  static $state1 = [
    "refraction_bolters" => 1, "vest_of_the_first_fist" => 1, "breeze_rider_boots" => 1,
    "hooves_of_the_shadowbeast" => 1, "plume_of_evergrowth" => 1,
    "shock_charmers" => 1, "mark_of_lightning" => 1, "halo_of_illumination" => 1,
    "dream_weavers" => 1, "ebon_fold" => 1, "spell_fray_tiara" => 1,
    "spell_fray_cloak" => 1, "spell_fray_gloves" => 1, "spell_fray_leggings" => 1,
    "mask_of_the_pouncing_lynx" => 1, "beaten_trackers" => 1, "quiver_of_abyssal_depths" => 1,
    "quiver_of_rustling_leaves" => 1, "enchanted_quiver" => 1, "driftwood_quiver" => 1,
    "hide_tanner" => 1, "grains_of_bloodspill" => 1, "meridian_pathway" => 1,
    "longdraw_half_glove" => 1, "aether_crackers" => 1, "hard_knuckle" => 1,
    "arcanite_fortress" => 1, "widow_veil_respirator" => 1, "widow_back_abdomen" => 1,
    "widow_claw_tarsus" => 1, "widow_web_crawler" => 1, "blood_splattered_vest" => 1,
    "leap_frog_vocal_sac" => 1, "leap_frog_slime_skin" => 1, "leap_frog_gloves" => 1,
    "leap_frog_leggings" => 1, "robe_of_autumns_fall" => 1, "storm_striders" => 1, "alluvion_constellas" => 1,
    "compass_of_sunken_depths" => 1, "pouncing_paws" => 1, "fyendals_spring_tunic" => 1,
    "halo_of_lumina_light" => 1, "unicycle" => 1, "tuffnut" => 1,
    "tuffnut_bumbling_hulkster" => 1, "trench_of_sunken_treasure" => 1, "well_grounded" => 1,
    "tiara_of_suspense" => 1, "aether_bindings_of_the_third_age" => 1, "mask_of_many_faces" => 1,
    "ornate_tessen" => 1, "radiant_flow" => 1, "radiant_raiment" => 1,
    "radiant_touch" => 1, "radiant_view" => 1, "tremorshield_sabatons" => 1,
    "talismanic_lense" => 1, "gravy_bones" => 1,
    "gravy_bones_shipwrecked_looter" => 1, "dead_threads" => 1, "achilles_accelerator" => 1,
    "lyath_goldmane" => 1, "lyath_goldmane_vile_savant" => 1, "teklovossen" => 1,
    "teklovossen_esteemed_magnate" => 1, "fai" => 1, "fai_rising_rebellion" => 1,
    "tearing_shuko" => 1, "blood_scent" => 1, "honing_hood" => 1,
    "spellbound_creepers" => 1, "grimoire_of_the_haunt" => 1, "old_knocker" => 1,
    "dragonscaler_flight_path" => 1, "calming_gesture" => 1, 
    "prizeworn_pathfinders" => 1, "prizeworn_plating" => 1, "prizeworn_gauntlet" => 1,
    "lightning_greaves" => 1,
    "betsy" => 1, "betsy_skin_in_the_game" => 1, "bolfar_bear_hands" => 1,
    "bravo" => 1, "bravo_flattering_showman" => 1, "bravo_showstopper" => 1,
    "bravo_star_of_the_show" => 1, "brevant_civic_protector" => 1, "fightmaster_kox" => 1,
    "groundbreaker_crix" => 1, "oldhim" => 1, "oldhim_grandfather_of_eternity" => 1,
    "pleiades" => 1, "pleiades_superstar" => 1, "reya_the_unyielding" => 1,
    "terra" => 1, "valda_brightaxe" => 1, "valda_seismic_impact" => 1,
    "victor_goldmane" => 1, "victor_goldmane_high_and_mighty" => 1, "victor_goldmane_match_fixer" => 1,
    "yoji_royal_protector" => 1,
  ];
  if (isset($state0[$cardID])) return 0;
  if (isset($state1[$cardID])) return 1;
  return 2;
}

//Hold priority for triggers (2 = Always hold, 1 = Hold, 0 = Don't Hold)
function AuraDefaultHoldTriggerState($cardID): int
{
  global $Landmarks;
  if ($cardID == "lightning_flow") {
    if ($Landmarks->NumLandmarks() == 0) return 2;
    return $Landmarks->Card(0)->CardID() == "omens_of_arcana" ? 1 : 2;
  }
  return match ($cardID) {
    "forged_for_war_yellow", "show_time_blue", "blessing_of_deliverance_red", "blessing_of_deliverance_yellow", "blessing_of_deliverance_blue", "emerging_power_red", "emerging_power_yellow", "emerging_power_blue", "stonewall_confidence_red", "stonewall_confidence_yellow", "stonewall_confidence_blue",
    "seismic_surge", "eloquence", "tome_of_aeo_blue", "fog_down_yellow", "sigil_of_protection_red", "sigil_of_protection_yellow", "sigil_of_protection_blue", "runeblood_incantation_red", "runeblood_incantation_yellow", "runeblood_incantation_blue", "pyroglyphic_protection_red",
    "pyroglyphic_protection_yellow", "pyroglyphic_protection_blue", "emerging_avalanche_red", "emerging_avalanche_yellow", "emerging_avalanche_blue", "strength_of_sequoia_red", "strength_of_sequoia_yellow", "strength_of_sequoia_blue", "embolden_red", "embolden_yellow", "embolden_blue",
    "embodiment_of_earth", "embodiment_of_lightning", "frostbite", "stamp_authority_blue", "towering_titan_red", "towering_titan_yellow", "towering_titan_blue", "emerging_dominance_red", "emerging_dominance_yellow", "emerging_dominance_blue", "zen_state", "preach_modesty_red",
    "soul_shackle", "channel_mount_isen_blue" => 0,
    "runechant", "spellbane_aegis" => 1,
    default => 2
  };
}

//Active (2 = Always Active, 1 = Yes, 0 = No)
function AuraDefaultActiveState($cardID): int
{
  if ($cardID == "fealty") return 1;
  $card = GetClass($cardID, 0);
  if ($card != "-") return $card->DefaultActiveState();
  return 2;
}

function AuraActiveStateTracked($cardID) {
  return match($cardID) {
    "gate_to_iarathael" => true,
    "fealty" => true,
    default => false,
  };
}

function ItemDefaultHoldTriggerState($cardID, $player)
{
  switch ($cardID) {
    case "teklo_core_blue":
    case "dissipation_shield_yellow":
    case "talisman_of_dousing_yellow":
    case "dissolution_sphere_yellow":
    case "signal_jammer_blue":
      return 1;
    case "goldkiss_rum":
      return 0;
    default:
      break;
  }
  return ETASteamCounters($cardID) > 0 ? 0 : 2;
}

//cards where the Hold Trigger State is interpretted as an active state
function ItemActiveStateTracked($cardID) {
  return match($cardID) {
    "goldkiss_rum" => true,
    default => false,
  };
}

function IsCharacterActive($player, $index) 
{
  $character = &GetPlayerCharacter($player);
  if (isset($character[$index + 9])) {
    return $character[$index + 9] == "1" || $character[$index + 9] == "2";
  } else {
    return false;
  }
}

function HasReprise($cardID)
{
  return GeneratedHasReprise($cardID);
}

function RepriseActive()
{
  global $currentPlayer, $mainPlayer;
  if ($currentPlayer == $mainPlayer) return CachedNumDefendedFromHand() > 0;
  else return 0;
}

function HasCombo($cardID)
{
  static $generatedComboCache = [];
  if (isset($generatedComboCache[$cardID])) return $generatedComboCache[$cardID];
  $card = GetClass($cardID, 0);
  if ($card != "-") return $generatedComboCache[$cardID] = $card->HasCombo();
  return $generatedComboCache[$cardID] = GeneratedHasCombo($cardID);
}

function ComboActive($cardID = "")
{
  global $CombatChain, $chainLinkSummary, $mainPlayer, $ChainLinks;
  if ($cardID == "" && $CombatChain->HasCurrentLink()) $cardID = $CombatChain->AttackCard()->ID();
  if ($cardID == "") return false;
  if (count($chainLinkSummary) == 0) return false;//No combat active if no previous chain links
  $card = GetClass($cardID, $mainPlayer);
  $lastAttackNames = explode(",", $chainLinkSummary[count($chainLinkSummary) - ChainLinkSummaryPieces() + 4]);
  $countLastAttacks = count($lastAttackNames);
  $amnesiaActive = SearchCurrentTurnEffects("amnesia_red", $mainPlayer);
  for ($i = 0; $i < $countLastAttacks; ++$i) {
    $lastAttackName = GamestateUnsanitize($lastAttackNames[$i]);
    if ($amnesiaActive) $lastAttackName = "";
    if ($card != "-") {
      if ($card->ComboActive($lastAttackName)) return true;
    }
    switch ($cardID) {
      case "lord_of_wind_blue":
        if ($lastAttackName == "Mugenshi: RELEASE") return true;
        break;
      case "mugenshi_release_yellow":
        if ($lastAttackName == "Whelming Gustwave") return true;
        break;
      case "hurricane_technique_yellow":
      case "blackout_kick_red":
      case "blackout_kick_yellow":
      case "blackout_kick_blue":
        if ($lastAttackName == "Rising Knee Thrust") return true;
        break;
      case "pounding_gale_red":
      case "fluster_fist_red":
      case "fluster_fist_yellow":
      case "fluster_fist_blue":
        if ($lastAttackName == "Open the Center") return true;
        break;
      case "open_the_center_red":
      case "open_the_center_yellow":
      case "open_the_center_blue":
      case "recoil_red":
      case "recoil_yellow":
      case "recoil_blue":
      case "one_two_punch_red":
      case "one_two_punch_yellow":
      case "one_two_punch_blue":
        if ($lastAttackName == "Head Jab") return true;
        break;
      case "rising_knee_thrust_red":
      case "rising_knee_thrust_yellow":
      case "rising_knee_thrust_blue":
        if ($lastAttackName == "Leg Tap") return true;
        break;
      case "whelming_gustwave_red":
      case "whelming_gustwave_yellow":
      case "whelming_gustwave_blue":
      case "descendent_gustwave_red":
      case "descendent_gustwave_yellow":
      case "descendent_gustwave_blue":
      case "gustwave_of_the_second_wind_red":
        if ($lastAttackName == "Surging Strike") return true;
        break;
      case "find_center_blue":
      case "herons_flight_red":
        if ($lastAttackName == "Crane Dance") return true;
        break;
      case "flood_of_force_yellow":
      case "break_tide_yellow":
        if ($lastAttackName == "Rushing River" || $lastAttackName == "Flood of Force") return true;
        break;
      case "crane_dance_red":
      case "crane_dance_yellow":
      case "crane_dance_blue":
        if ($lastAttackName == "Soulbead Strike") return true;
        break;
      case "rushing_river_red":
      case "rushing_river_yellow":
      case "rushing_river_blue":
        if ($lastAttackName == "Torrent of Tempo") return true;
        break;
      case "winds_of_eternity_blue":
      case "hundred_winds_red":
      case "hundred_winds_yellow":
      case "hundred_winds_blue":
        if ($lastAttackName == "Hundred Winds") return true;
        break;
      case "tiger_swipe_red":
      case "pouncing_qi_red":
      case "pouncing_qi_yellow":
      case "pouncing_qi_blue":
      case "qi_unleashed_red":
      case "qi_unleashed_yellow":
      case "qi_unleashed_blue":
      case "mauling_qi_red":
      case "chase_the_tail_red":
      case "breed_anger_red":
      case "breed_anger_yellow":
      case "breed_anger_blue":
        if ($lastAttackName == "Crouching Tiger") return true;
        break;
      case "cyclone_roundhouse_yellow":
        if ($lastAttackName == "Spinning Wheel Kick") return true;
        break;
      case "dishonor_blue":
        if ($lastAttackName == "Bonds of Ancestry") return true;
        break;
      case "bonds_of_ancestry_red":
      case "bonds_of_ancestry_yellow":
      case "bonds_of_ancestry_blue":
      case "retrace_the_past_blue":
        if (str_contains($lastAttackName, "Gustwave")) return true;
        break;
      case "spinning_wheel_kick_red":
      case "spinning_wheel_kick_yellow":
      case "spinning_wheel_kick_blue":
        if ($lastAttackName == "Twin Twisters" || $lastAttackName == "Spinning Wheel Kick") return true;
        break;
      case "back_heel_kick_red":
      case "back_heel_kick_yellow":
      case "back_heel_kick_blue":
        if ($lastAttackName == "Twin Twisters") return true;
        break;
      case "aspect_of_tiger_body_red":
        $attackCard = $ChainLinks->LastLink()->AttackCard()->ID();
        return DelimStringContains($ChainLinks->LastLink()->Colors(), 1) && TypeContains($attackCard, "AA");
      case "aspect_of_tiger_soul_yellow":
        $attackCard = $ChainLinks->LastLink()->AttackCard()->ID();
        return DelimStringContains($ChainLinks->LastLink()->Colors(), 2) && TypeContains($attackCard, "AA");
      case "aspect_of_tiger_mind_blue":
        $attackCard = $ChainLinks->LastLink()->AttackCard()->ID();
        return DelimStringContains($ChainLinks->LastLink()->Colors(), 3) && TypeContains($attackCard, "AA");
      case "enact_vengeance_red":
        if ($lastAttackName == "Edge of Autumn") return true;
        if (str_contains($lastAttackName, "Vengeance")) return true;
        break;
      case "seek_vengeance_red":
      case "seek_vengeance_blue":
      case "vengeance_never_rests_blue":
        if ($lastAttackName == "Edge of Autumn") return true;
        break;
      default:
        break;
    }
  }
  return false;
}

function HasBloodDebt($cardID, $player="-")
{
  global $currentPlayer;
  $player = $player == "-" ? $currentPlayer : $player;
  $Hero = new CharacterCard(0, $player);
  if ($Hero->CardID() == "levia_redeemed" && $Hero->Status() == 2) return false;
  static $generatedBloodDebtCache = [];
  if (isset($generatedBloodDebtCache[$cardID])) return $generatedBloodDebtCache[$cardID];
  $card = GetClass($cardID, 0);
  if ($card != "-") return $generatedBloodDebtCache[$cardID] = $card->HasBloodDebt();
  return $generatedBloodDebtCache[$cardID] = GeneratedHasBloodDebt($cardID);
}

function HasRunegate($cardID)
{
  return GeneratedHasRunegate($cardID);
}

function PlayableFromBanish($cardID, $mod = "", $nonLimitedOnly = false, $player = "", $index = -1, $ignoredPlayModes = [])
{
  global $currentPlayer, $CS_NumNonAttackCards, $CS_Num6PowBan, $CurrentTurnEffects;
  if ($player == "") $player = $currentPlayer;
  $banishCard = new BanishCard($player, $index);
  $mod = explode("-", $mod ?? "", 2)[0];
  if ($mod == "TRAPDOOR") return SubtypeContains($cardID, "Trap", $currentPlayer);
  if (isFaceDownMod($mod)) return false;
  if ($mod == "TCL" || $mod == "TT" || $mod == "TCC" || $mod == "NT" || $mod == "INST" || $mod == "spew_shadow_red" || $mod == "sonic_boom_yellow" || $mod == "blossoming_spellblade_red") return true;
  if (!isset($ignoredPlayModes["Horror"]) && $CurrentTurnEffects->FindSpecificEffect("shadowrealm_horror_red-PLAY", $banishCard->UniqueID(), $player)->Index() != -1 && CardType($cardID) != "E") return true;
  if (!isset($ignoredPlayModes["Runegate"]) && HasRunegate($cardID) && NumRunechants($player) >= CardCost($cardID, "BANISH")) return true;
  $char = &GetPlayerCharacter($player);
  $banishHero = $char[0] ?? "";
  if (($banishHero == "professor_teklovossen" || $banishHero == "teklovossen_esteemed_magnate" || $banishHero == "teklovossen") && $char[1] < 3 && SubtypeContains($cardID, "Evo")) return true;
  if (!$nonLimitedOnly && !isset($ignoredPlayModes["Blasmophet"]) && $banishHero == "blasmophet_levia_consumed" && SearchCurrentTurnEffects("blasmophet_levia_consumed", $player) && HasBloodDebt($cardID) && $char[1] < 3 && !TypeContains($cardID, "E") && !TypeContains($cardID, "W")) return true;
  static $gateToIarathael = ["gate_to_iarathael" => true, "huxley" => true, "huxley_racketeer" => true];
  if ($CurrentTurnEffects->HasAnyEffectID($gateToIarathael)) {
    if (!isset($ignoredPlayModes["Gate"]) && $CurrentTurnEffects->FindSpecificEffect("gate_to_iarathael", $banishCard->UniqueID(), $player)->Index() != -1) return true;
    static $huxleyEffects = ["huxley" => true, "huxley_racketeer" => true];
    if ($CurrentTurnEffects->HasAnySpecificEffect($huxleyEffects, $banishCard->UniqueID(), $player)) return true;
  }
  if (!$nonLimitedOnly && !isset($ignoredPlayModes["Blasmophet"]) && SearchCurrentTurnEffects("blasmophet_the_insatiable_hunger", $player) && HasBloodDebt($cardID) && (TypeContains($cardID, "A") || TypeContains($cardID, "AA"))) return true;
  if (!$nonLimitedOnly && SearchCurrentTurnEffects("embrace_sin_yellow-SIN", $player) && IsRunechant($cardID, $player)) return true;
  $card = GetClass($cardID, $player);
  if ($card != "-") return $card->PlayableFromBanish($mod, $nonLimitedOnly);
  switch ($cardID) {
    case "deep_rooted_evil_yellow":
      return GetClassState($player, $CS_Num6PowBan) > 0;
    case "unhallowed_rites_red":
    case "unhallowed_rites_yellow":
    case "unhallowed_rites_blue":
      return GetClassState($player, $CS_NumNonAttackCards) > 0;
    case "invert_existence_blue":
    case "seeping_shadows_red":
    case "seeping_shadows_yellow":
    case "seeping_shadows_blue":
    case "piercing_shadow_vise_red":
    case "piercing_shadow_vise_yellow":
    case "piercing_shadow_vise_blue":
    case "rift_bind_red":
    case "rift_bind_yellow":
    case "rift_bind_blue":
    case "rifted_torment_red":
    case "rifted_torment_yellow":
    case "rifted_torment_blue":
    case "rip_through_reality_red":
    case "rip_through_reality_yellow":
    case "rip_through_reality_blue":
    case "eclipse_blue":
    case "mutated_mass_blue":
    case "tome_of_torment_red":
    case "howl_from_beyond_red":
    case "howl_from_beyond_yellow":
    case "howl_from_beyond_blue":
    case "ghostly_visit_red":
    case "ghostly_visit_yellow":
    case "ghostly_visit_blue":
    case "void_wraith_red":
    case "void_wraith_yellow":
    case "void_wraith_blue":
    case "requiem_for_the_damned_red":
    case "putrid_stirrings_red":
    case "putrid_stirrings_yellow":
    case "putrid_stirrings_blue":
    case "grim_feast_red":
    case "grim_feast_yellow":
    case "grim_feast_blue":
    case "funeral_moon_red":
    case "chains_of_mephetis_blue":
    case "dimenxxional_vortex":
    case "vile_inquisition_red":
    case "vile_inquisition_yellow":
    case "vile_inquisition_blue":
    case "cull_red":
      return true;
    case "hungering_demigon_red":
    case "hungering_demigon_yellow":
    case "hungering_demigon_blue":
      $soul = &GetSoul(OtherPlayer($player));
      return count($soul) > 0;
    default:
      break;
  }
  return false;
}

function IsUnique($cardID) {
  $card = GetClass($cardID, 0);
  if ($card != "-") return $card->IsUnique();
  return false;
}

function AbilityPlayableFromBanish($cardID, $mod = "")
{
  global $currentPlayer, $mainPlayer;
  $mod = explode("-", $mod ?? "", 2)[0];
  if (isFaceDownMod($mod)) return false;
  switch ($cardID) {
    case "guardian_of_the_shadowrealm_red":
      return $currentPlayer == $mainPlayer;
    default:
      return false;
  }
}

function PlayableFromOtherPlayerBanish($cardID, $mod = "", $player = "", $index = -1)
{
  global $currentPlayer, $CurrentTurnEffects;
  $mod = explode("-", $mod ?? "", 2)[0];
  if ($player == "") $player = $currentPlayer;
  $otherPlayer = 3 - $player;
  if (isFaceDownMod($mod)) return false;
  if (SearchCurrentTurnEffectsAny(["nuu_alluring_desire", "nuu"], $player) && ColorContains($cardID, 3, $otherPlayer)) return true;
  if ($mod == "NTFromOtherPlayer" || $mod == "TTFromOtherPlayer" || $mod == "TCCGorgonsGaze") return true;
  static $gateToIarathael = ["gate_to_iarathael-CHAOS" => true];
  if ($CurrentTurnEffects->HasAnyEffectID($gateToIarathael)) {
    $banishCard = new BanishCard($otherPlayer, $index);
    if ($CurrentTurnEffects->HasAnySpecificEffect($gateToIarathael, $banishCard->UniqueID(), $player)) return true;
  }
  else return false;
}

function PlayableFromOtherPlayerArsenal($cardID, $face="DOWN", $player ="")
{
  global $currentPlayer;
  if ($player == "") $player = $currentPlayer;
  if ($face == "UP" && SearchCurrentTurnEffects("annexation_of_all_things_known_yellow-MAIN", $player)) return true;
  else return false;
}

function PlayableFromGraveyard($cardID, $mod="-", $player = "", $index = -1)
{
  global $currentPlayer, $CurrentTurnEffects;
  if ($player == "") $player = $currentPlayer;
  if (isFaceDownMod($mod)) return false;
  if ($player == $currentPlayer && HasWateryGrave($cardID)) {
    if (SearchCurrentTurnEffects("gravy_bones_shipwrecked_looter", $player) && SearchCharacterActive($player, "gravy_bones_shipwrecked_looter")) return true;
    if (SearchCurrentTurnEffects("gravy_bones", $player) && SearchCharacterActive($player, "gravy_bones")) return true;
  }
  if (HasSuspense($cardID) && SearchCurrentTurnEffects("cries_of_encore_red", $player)) return true;
  static $graveyardPlayEffectIDs = [
    "oscilio_forked_continuum" => true,
    "oscilio_scion_of_the_third_age" => true,
    "astral_bridge_red" => true,
    "malice" => true,
    "malice_domina_of_the_dead" => true,
  ];
  if ($CurrentTurnEffects->HasAnyEffectID($graveyardPlayEffectIDs)) {
    $DiscardCard = new DiscardCard($index, $player);
    if ($CurrentTurnEffects->HasAnySpecificEffect($graveyardPlayEffectIDs, $DiscardCard->UniqueID())) return true;
  }
  $card = GetClass($cardID, $player);
  if ($card != "-") return $card->PlayableFromGraveyard($index);
  return match ($cardID) {
    "graven_call" => true,
    default => false,
  };
}

function ActivatedFromGraveyard($cardID) {
  return match ($cardID) {
    "graven_call" => true,
    "graven_gaslight" => true,
    default => false,
  };
}

function HasGraveyardGem($cardID) {
  return $cardID == "graven_call";
}

function IsGraveyardGemActive($player, $uniqueID) {
  global $CS_GraveyardGemsOff;
  return !in_array($uniqueID, explode(",", GetClassState($player, $CS_GraveyardGemsOff)), true);
}

function ToggleGraveyardGem($player, $index) {
  global $CS_GraveyardGemsOff;
  if (!is_numeric($index)) return;
  $DiscardCard = new DiscardCard(intval($index), $player);
  if (!HasGraveyardGem($DiscardCard->ID())) return;
  $toggledID = $DiscardCard->UniqueID();
  $wasOff = !IsGraveyardGemActive($player, $toggledID);
  $off = explode(",", GetClassState($player, $CS_GraveyardGemsOff));
  $discard = GetDiscard($player);
  $kept = [];
  for ($i = 0, $count = count($discard); $i < $count; $i += DiscardPieces()) {
    $uniqueID = $discard[$i + 1] ?? "-";
    if ($uniqueID == $toggledID ? !$wasOff : in_array($uniqueID, $off, true)) $kept[] = $uniqueID;
  }
  SetClassState($player, $CS_GraveyardGemsOff, count($kept) > 0 ? implode(",", $kept) : "-");
}

function RequiresDieRoll($cardID, $from, $player): bool
{
  global $turn;
  if (GetDieRoll($player) > 0) return false;
  if ($turn[0] == "B") return false;
  $type = CardType($cardID);
  if ($type == "AA" && (GetResolvedAbilityType($cardID, $from, $player) == "" || GetResolvedAbilityType($cardID, $from, $player) == "AA") && PowerValue($cardID, $player, "LAYER") >= 6 && (SearchCharacterActive($player, "kayo_berserker_runt") || SearchCurrentTurnEffects("kayo_berserker_runt-SHIYANA", $player))) return true;
  return match ($cardID) {
    "crazy_brew_blue" => $from == "PLAY",
    "scabskin_leathers", "bone_head_barrier_yellow", "argh_smash_yellow", "rolling_thunder_red", "bad_beats_red", "bad_beats_yellow", "bad_beats_blue", "knucklehead" => true,
    "reckless_charge_blue" => true,
    default => false
  };
}

function SpellVoidAmount($cardID, $player, $index=-1): int
{
  if ($cardID == "runechant" && SearchCurrentTurnEffects("amethyst_tiara", $player)) return 1;
  $card = GetClass($cardID, $player);
  if ($card != "-") return $card->SpellVoidAmount($index);
  return match ($cardID) {
    "arcanite_fortress" => SearchCount(SearchMultiZone($player, "MYCHAR:type=E;nameIncludes=Arcanite")),
    default => GeneratedSpellVoidAmount($cardID),
  };
}

function HasSpecialization($cardID): bool
{
  return GeneratedHasSpecialization($cardID);
}

function HasLegendary($cardID): bool
{
  return GeneratedHasLegendary($cardID);
}

function Is1H($cardID, $hero="-"): bool|int
{
  static $oneHandedCache = [];
  if (isset($oneHandedCache[$cardID])) return $oneHandedCache[$cardID];
  $subtype = CardSubtype($cardID);
  if ($hero == "zane_broadly_beloved" && DelimStringContains($subtype, "Sword")) return $oneHandedCache[$cardID] = true;
  switch ($cardID) {
    case "claw_of_vynserakai": 
    case "gavel_of_natural_order":
    case "lionclaw_maul":
    case "humour_plunge":
      return $oneHandedCache[$cardID] = true;
    default:
      break;
  }
  if (DelimStringContains($subtype, "Off-Hand")) return $oneHandedCache[$cardID] = true;
  return $oneHandedCache[$cardID] = GeneratedIs1H($cardID);
}

function HeroHandCount($hero): int
{
  return match ($hero) {
    "kayo_armed_and_dangerous", "kayo","kayo_underhanded_cheat", "kayo_strong_arm" => 1,
    default => 2,
  };
}

function StartingHandsUsed($cardID, $hero = "-"): int
{
  if ($cardID == "" || $cardID == "NONE00") return 0;
  $subtype = CardSubtype($cardID);
  if (DelimStringContains($subtype, "Quiver") || HasPerched($cardID)) return 0;
  if (DelimStringContains($subtype, "Off-Hand")) return 1;
  return Is1H($cardID, $hero) ? 1 : 2;
}

function AbilityPlayableFromCombatChain($cardID, $index="-"): bool
{
  global $currentPlayer, $mainPlayer;
  $card = GetClass($cardID, $currentPlayer);
  if ($card != "-") return $card->AbilityPlayableFromCombatChain($index);
  $isAttacking = $currentPlayer == $mainPlayer;
  $auras = GetAuras($currentPlayer);
  return match ($cardID) {
    "exude_confidence_red" => $isAttacking,
    "shock_striker_red", "shock_striker_yellow", "shock_striker_blue", "firebreathing_red" => $isAttacking,
    "sky_skimmer_red", "sky_skimmer_yellow", "sky_skimmer_blue" => $isAttacking,
    "cloud_skiff_red", "cloud_skiff_yellow", "cloud_skiff_blue" => $isAttacking,
    "cloud_city_steamboat_red", "cloud_city_steamboat_yellow", "cloud_city_steamboat_blue" => $isAttacking,
    "palantir_aeronought_red", "jolly_bludger_yellow", "cogwerx_dovetail_red" => $isAttacking,
    "cogwerx_zeppelin_red", "cogwerx_zeppelin_yellow", "cogwerx_zeppelin_blue" => $isAttacking,
    "rally_the_coast_guard_red", "rally_the_coast_guard_yellow", "rally_the_coast_guard_blue" => !$isAttacking && $currentPlayer != $mainPlayer,
    "rally_the_rearguard_red", "rally_the_rearguard_yellow", "rally_the_rearguard_blue" => !$isAttacking && $currentPlayer != $mainPlayer,
    default => false
  };
}

function AbilityPlayableFromGraveyard($cardID, $index) {
  global $currentPlayer;
  $discard = GetDiscard($currentPlayer);
  if (!isset($discard[$index + 2]) || isFaceDownMod($discard[$index + 2])) return false;
  $card = GetClass($cardID, $currentPlayer);
  if ($card != "-") return $card->AbilityPlayableFromGraveyard($index);
}

function CardCaresAboutPitch($cardID): bool
{
  $cardID = ShiyanaCharacter($cardID);
  $card = GetClass($cardID, 0);
  if ($card != "-") return $card->CardCaresAboutPitch();
  return match ($cardID) {
    "oldhim_grandfather_of_eternity", "oldhim", "winters_wail", "annals_of_sutcliffe", "cryptic_crossing_yellow", "diabolic_ultimatum_red", "deathly_duet_red", "deathly_duet_yellow", "deathly_duet_blue", "aether_slash_red", "aether_slash_yellow",
    "aether_slash_blue", "runic_reaping_red", "runic_reaping_yellow", "runic_reaping_blue", "gorgons_gaze_yellow", "manifestation_of_miragai_blue", "shifting_winds_of_the_mystic_beast_blue", "cosmic_awakening_blue", "unravel_aggression_blue", "dense_blue_mist_blue", "orihon_of_mystic_tenets_blue",
    "redwood_hammer", "bracken_rap_red", "bracken_rap_yellow", "strong_wood_red", "strong_wood_yellow", "seeds_of_strength_yellow", "seeds_of_strength_blue", "log_fall_red", "log_fall_yellow", "staff_of_verdant_shoots", "gauntlets_of_the_boreal_domain",
    "savage_claw", "leaven_sheath_red", "stormwind_sheath_red", "frosthaven_sheath_red" => true,
    default => false
  };
}

function IsIyslander($character)
{
  static $forms = ["iyslander" => true, "iyslander_stormbind" => true];
  return isset($forms[$character]);
}

function WardAmount($cardID, $player, $index = -1)
{
  global $mainPlayer;
  $auras = &GetAuras($player);
  $card = GetClass($cardID, $player);
  if ($card != "-") return $card->WardAmount($index);
  switch ($cardID) {
    case "empyrean_rapture":
      if (SearchCurrentTurnEffects("empyrean_rapture-1", $player)) return 1;
      else return 0;
    case "meridian_pathway":
      return SearchCurrentTurnEffects("MERIDIANWARD", $player) ? 3 : 0;
    case "manifestation_of_miragai_blue":
      return $auras[$index + 3] ?? 0;
    case "three_visits_red":
      return SearchPitchForColor($player, 3) * 3;
    case "haze_shelter_red":
      if (SearchPitchForColor($player, 3) > 0) return 4;
      else return 1;
    case "haze_shelter_yellow":
      if (SearchPitchForColor($player, 3) > 0) return 3;
      else return 1;
    case "haze_shelter_blue":
      if (SearchPitchForColor($player, 3) > 0) return 2;
      else return 1;
    case "rage_specter_blue":
      return $player == $mainPlayer ? 6 : 1;
    default:
      return GeneratedWardAmount($cardID);
  }
}

function HasWard($cardID, $player)
{
  static $generatedWardCache = [];
  if (isset($generatedWardCache[$cardID])) return $generatedWardCache[$cardID];
  $card = GetClass($cardID, $player);
  if ($card != "-" && method_exists($card, 'HasWard')) return $card->HasWard();
  switch ($cardID) {
    case "empyrean_rapture":
      return SearchCurrentTurnEffects("empyrean_rapture-1", $player);
    case "meridian_pathway":
      return SearchCurrentTurnEffects("MERIDIANWARD", $player);
    case "heirloom_of_rabbit_hide":
    case "truths_retold":
    case "uphold_tradition":
      $char = &GetPlayerCharacter($player);
      $index = FindCharacterIndex($player, $cardID);
      return $char[$index + 12] != "DOWN";
    case "manifestation_of_miragai_blue": //missing from generated
    case "haze_shelter_red":
    case "haze_shelter_yellow":
    case "haze_shelter_blue":
    case "three_visits_red":
      return true;
    default:
      return $generatedWardCache[$cardID] = GeneratedHasWard($cardID);
  }
}

function ArcaneShelterAmount($cardID)
{
  return GeneratedArcaneShelterAmount($cardID);
}

function HasArcaneShelter($cardID): bool
{
  return GeneratedHasArcaneShelter($cardID);
}

//Returns true or false when a card has the possibility to have dominate
function CanHaveDominate($cardID)
{
  global $mainPlayer, $combatChainState, $CombatChainState;
  global $CS_NumAuras, $CCS_NumBoosted;
  switch ($cardID) {
    case "open_the_center_red":
    case "open_the_center_yellow":
    case "open_the_center_blue":
    case "break_tide_yellow":
      return ComboActive() ? true : false;
    case "herald_of_erudition_yellow":
    case "herald_of_tenacity_red":
    case "herald_of_tenacity_yellow":
    case "herald_of_tenacity_blue":
    case "overload_red":
    case "overload_yellow":
    case "overload_blue":
    case "macho_grande_red":
    case "macho_grande_yellow":
    case "macho_grande_blue":
    case "isolate_red":
    case "isolate_yellow":
    case "isolate_blue":
      return true;
    case "nourishing_emptiness_red":
      return SearchDiscard($mainPlayer, "AA") == "";
    case "thump_red":
    case "thump_yellow":
    case "thump_blue":
      return HasIncreasedAttack();
    case "payload_red":
    case "payload_yellow":
    case "payload_blue":
      return $CombatChainState->NumBoosted() > 0;
    case "drowning_dire_red":
    case "drowning_dire_yellow":
    case "drowning_dire_blue":
      return GetClassState($mainPlayer, $CS_NumAuras) > 0;
    default:
      return null;
  }
}

function HasDominate($cardID)
{
  static $generatedDominateCache = [];
  if (isset($generatedDominateCache[$cardID])) return $generatedDominateCache[$cardID];
  $card = GetClass($cardID, 0);
  if ($card != "-" && $card->HasDominate()) return true;
  $hasDominate = CanHaveDominate($cardID);
  if ($hasDominate !== null) return $hasDominate;
  switch ($cardID) {
    case "elemental_strike":
    case "ice_aged_oak_blue":
      return false; //error in GeneratedFunction
    default:
      break;
  }
  $generatedResult = GeneratedHasDominate($cardID);
  if ($card != "-") return $generatedResult;
  return $generatedDominateCache[$cardID] = $generatedResult;
}

function HasAmbush($cardID, $player)
{
  static $generatedAmbushCache = [];
  if (isset($generatedAmbushCache[$cardID])) return $generatedAmbushCache[$cardID];
  $card = GetClass($cardID, $player);
  if ($card != "-") return $card->HasAmbush();
  return $generatedAmbushCache[$cardID] = GeneratedHasAmbush($cardID);
}

function HasScrap($cardID)
{
  return GeneratedHasScrap($cardID);
}

function HasGalvanize($cardID)
{
  return GeneratedHasGalvanize($cardID);

}

function HasStealth($cardID)
{
  static $generatedStealthCache = [];
  if (isset($generatedStealthCache[$cardID])) return $generatedStealthCache[$cardID];
  $card = GetClass($cardID, 0);
  if ($card != "-") return $generatedStealthCache[$cardID] = $card->HasStealth();
  return $generatedStealthCache[$cardID] = GeneratedHasStealth($cardID);
}

function PowerCantBeModified($cardID)
{
  switch ($cardID) {
    case "numbskull_red":
      return true;
    default:
      return false;
  }
}

function CostCantBeModified($cardID)
{
  switch ($cardID) {
    case "numbskull_red":
      return true;
    default:
      return false;
  }
}

function BlockCantBeModified($cardID)
{
  switch ($cardID) {
    case "numbskull_red":
      return true;
    default:
      return false;
  }
}

function Rarity($cardID)
{
  static $rarityCache = [];
  if (isset($rarityCache[$cardID])) return $rarityCache[$cardID];
  $set = CardSet($cardID);
  if ($cardID == "the_hand_that_pulls_the_strings") return $rarityCache[$cardID] = "R"; //downshift
  if ($cardID == "minerva_themis") return $rarityCache[$cardID] = "R"; //downshift
  if ($cardID == "embrace_sin_yellow") return $rarityCache[$cardID] = "R"; //fabcube error
  if ($cardID == "back_alley_bloodbank_red") return $rarityCache[$cardID] = "R"; //fabcube error
  if ($cardID == "back_alley_bilebank_yellow") return $rarityCache[$cardID] = "R"; //fabcube error
  if ($cardID == "back_alley_plasmabank_blue") return $rarityCache[$cardID] = "R"; //fabcube error
  if ($cardID == "bloodrot_courier_red") return $rarityCache[$cardID] = "C"; //fabcube error
  if ($cardID == "exertion_courier_yellow") return $rarityCache[$cardID] = "C"; //fabcube error
  if ($cardID == "inertia_courier_blue") return $rarityCache[$cardID] = "C"; //fabcube error
  if ($set != "DUM") {
    return $rarityCache[$cardID] = GeneratedRarity($cardID);
  }
}

function IsEquipment($cardID, $player = "")
{
  return TypeContains($cardID, "E", $player) || SubtypeContains($cardID, "Evo", $player);
}

function CardCareAboutChiPitch($cardID)
{
  $cardID = ShiyanaCharacter($cardID);
  $card = GetClass($cardID, 0);
  if ($card != "-") return $card->CardCareAboutChiPitch();
  switch ($cardID) {
    case "nuu_alluring_desire":
    case "nuu":
    case "mask_of_recurring_nightmares":
    case "enigma_ledger_of_ancestry":
    case "enigma":
    case "meridian_pathway":
    case "zen_tamer_of_purpose":
    case "zen":
    case "twelve_petal_kasaya":
    case "enigma_new_moon":
      return true;
    default:
      return false;
  }
}

// Amount of a card's cost that must be paid with chi {c}. Cost reductions never apply to it.
function ChiCost($cardID)
{
  $cardID = ShiyanaCharacter($cardID);
  $card = GetClass($cardID, 0);
  if ($card != "-") return $card->ChiCost();
  return CardCareAboutChiPitch($cardID) ? 3 : 0;
}

// Floating chi plus the chi that Chi cards in hand could pitch for.
function CanPayChiCost($player, $chiCost)
{
  if ($chiCost <= 0) return true;
  $available = FloatingChi($player);
  if ($available >= $chiCost) return true;
  $hand = &GetHand($player);
  $handCount = count($hand);
  $handPieces = HandPieces();
  for ($i = 0; $i < $handCount; $i += $handPieces) {
    if (SubtypeContains($hand[$i], "Chi", $player)) $available += PitchValue($hand[$i]);
    if ($available >= $chiCost) return true;
  }
  return false;
}

function IsModular($cardID)
{
  return GeneratedHasModular($cardID);
}

function GetSlot($cardID, &$numWeapons) {
  if (TypeContains($cardID, "C"))
    return "Hero";
  elseif (TypeContains($cardID, "W")) {
    ++$numWeapons;
    if ($numWeapons == 1)
      return "LWep";
    else
      return "RWep";
  }
  $subtype = CardSubType($cardID);
  if (DelimStringContains($subtype, "Legs")) return "Legs";
  if (DelimStringContains($subtype, "Arms")) return "Arms";
  if (DelimStringContains($subtype, "Chest")) return "Chest";
  if (DelimStringContains($subtype, "Head")) return "Head";
  if (DelimStringContains($subtype, "Quiver") || DelimStringContains($subtype, "Off-Hand") || DelimStringContains($subtype, "Companion")) return "Off-Hand";
  return "-";
}

function HasCloaked($cardID, $player = "", $hero = "")
{
	$HeroCard = new CharacterCard(0, $player);
	$hero = $hero == "" ? $HeroCard->CardID() : $hero;
  if (TypeContains($cardID, "E", $player) && $hero == "enigma_new_moon") return "DOWN";
  if (GeneratedHasCloaked($cardID)) {
    return "DOWN";
  }
  return "UP";
}

function HasEphemeral($cardID)
{
  return GeneratedHasEphemeral($cardID);
}

//Deprecated, use IsLayerStep() instead
function HasAttackLayer()
{
  global $layers;
  if (count($layers) == 0) return false;//If there's no attack, and no layers, nothing to do
  $layerIndex = count($layers) - LayerPieces();//Only the earliest layer can be an attack
  $layerID = $layers[$layerIndex];
  $parameters = explode("|", $layers[$layerIndex+2]);
  $player = $layers[$layerIndex+1];
  // if (strlen($layerID) != 6) return false;//Game phase, not a card - sorta hacky
  if (GetResolvedAbilityType($layerID, $parameters[0], $player) == "AA") return true;
  //handle modal cards separately
  if (GetAbilityTypes($layerID, from:$parameters[0]) != "") {
    if (GetResolvedAbilityType($layerID, $parameters[0], $player) != "AA") return false;
  }
  if ($layerID == "MELD") return false;
  $layerType = CardType($layerID);
  if ($layerType == "AA") return true; //It's an attack
  if ($parameters[0] == "PLAY" && DelimStringContains(CardSubType($layerID), "Aura")) return true;
  return false;
}

function HasMeld($cardID){
  return GeneratedHasMeld($cardID); 
}

function IsMeldInstantName($term): bool {
  static $names = ["Shock" => 1, "Life" => 1, "Rampant_Growth" => 1, "Null" => 1, "Vaporize" => 1];
  return isset($names[$term]);
}

function IsMeldActionName($term): bool {
  static $names = [
    "Pulsing_Aether" => 1, "Arcane_Seeds" => 1, "Comet_Storm" => 1, "Thistle_Bloom" => 1,
    "Burn_Up" => 1, "Regrowth" => 1, "Consign_To_Cosmos" => 1, "Everbloom" => 1,
  ];
  return isset($names[$term]);
}

function IsMeldRightSideName($term): bool {
  static $names = ["Shock" => 1, "Life" => 1];
  return isset($names[$term]);
}

function IsMeldLeftSideName($term): bool {
  static $names = [
    "Pulsing_Aether" => 1, "Arcane_Seeds" => 1, "Comet_Storm" => 1, "Thistle_Bloom" => 1,
    "Burn_Up" => 1, "Regrowth" => 1, "Null" => 1, "Rampant_Growth" => 1, "Vaporize" => 1,
  ];
  return isset($names[$term]);
}

function canBeAddedToChainDuringDR($cardID){
  switch ($cardID) {
    case "leap_frog_vocal_sac":
    case "leap_frog_slime_skin":
    case "leap_frog_gloves":
    case "leap_frog_leggings":
      return true;
    default:
      return false;
  }
}

function ExtractCardID($cardID) {
  if ($cardID === null) return "";
  if (str_contains($cardID, "NAMEDCARD")) return "";
  $end = strcspn($cardID, ",-|");
  if ($end === strlen($cardID)) return $cardID;
  return substr($cardID, 0, $end);
}

function CountAllies($player)
{
  $ally = &GetAllies($player);
  $char = GetPlayerCharacter($player);
  $count = count($ally);
  $countChar = count($char);
  $charPieces = CharacterPieces();
  for ($i = 0; $i < $countChar; $i += $charPieces) {
    if (HasPerched($char[$i])) $count++;
  }
  return $count;
}

//Function used for cosmetic effect to show when something is active. e.g. Hold the Line
function HasEffectActive($cardID) {
  global $CS_NumCardsDrawn, $playerID;
  $otherPlayer = OtherPlayer($playerID);
  switch ($cardID) {
    case "phoenix_form_red": return NumChainLinksWithName("Phoenix Flame") >= 3;
    case "hold_the_line_blue": return GetClassState($otherPlayer, $CS_NumCardsDrawn) >= 2;
  default:
    return false;
  }
}

function BlindCard($cardID, $unblind=false, $excludeEquips=false) {
  if ($unblind) {
    if ($cardID === null) return "";
    return str_contains($cardID, "BLIND") ? substr($cardID, 0, -6) : $cardID;
  }
  if ($excludeEquips && TypeContains($cardID, "E")) return $cardID;
  if ($cardID === null) return "";
  return str_contains($cardID, "BLIND") ? $cardID : "$cardID~BLIND";
}

//For effects that grant an ability to an AA card that then grants the attack power
function IsGrantedBuff($cardID) {
  $card = GetClass($cardID, 0);
  if ($card != "-") return $card->IsGrantedBuff();
  return match($cardID) {
    "barraging_beatdown_red", "barraging_beatdown_yellow", "barraging_beatdown_blue" => true,
    default => false,
  };
}

// equipment that count as gold
function IsGold($cardID) {
  $card = GetClass($cardID, 1);
  if ($card != "-") {
    return $card->IsGold();
  }
  return match ($cardID) {
    "aurum_aegis" => true,
    default => false
  };
}

function GetClass($cardID, $player, $from="-", $uniqueID="-") {
  static $classNameByRawID = [];
  $className = $classNameByRawID[$cardID] ?? null;
  if ($className === null) {
    $className = ResolveCardClassName($cardID);
    if (count($classNameByRawID) < 65536) $classNameByRawID[$cardID] = $className;
  }
  if ($className === "-") return "-";
  $rv = new $className($player);
  if ($from === "CC") {
    global $CurrentTurnEffects;
    $numEffects = $CurrentTurnEffects->NumEffects();
    for ($i = 0; $i < $numEffects; ++$i) {
      $Effect = $CurrentTurnEffects->Effect($i, true);
      if ($Effect->AppliestoUniqueID() != $uniqueID) continue;
      $effect = GetClass(ExtractCardID($Effect->EffectID()), $Effect->PlayerID());
      if ($effect !== "-") $rv->AddAbilities($effect->AbilitiesToAdd());
    }
  }
  else if ($from === "COMBATCHAINATTACKS") {
    // $uniqueID is the past chain link attack's unique ID: add abilities granted by its buffs
    global $ChainLinks;
    $LinkCard = $ChainLinks->FindAttackUID($uniqueID);
    if ($LinkCard->ID() === $cardID) {
      foreach (explode(",", $LinkCard->AddedOnHits()) as $buff) {
        if ($buff === "" || $buff === "-") continue;
        $effect = GetClass(ExtractCardID($buff), $LinkCard->PlayerID());
        if ($effect === "-") continue;
        $abilities = $effect->AbilitiesToAdd(explode("-", $buff, 2)[1] ?? "-");
        if ($abilities !== "") $rv->AddAbilities($abilities);
      }
    }
  }
  return $rv;
}

// cardIDs of abilities a past chain link's attack has gained (e.g. from Horrors of the Past)
function PastLinkGrantedAbilityIDs($cardID, $player, $linkNum) {
  global $ChainLinks;
  $card = GetClass($cardID, $player, "COMBATCHAINATTACKS", $ChainLinks->GetLink($linkNum)->AttackCard()->UniqueID());
  if ($card === "-") return [];
  return array_map(fn($ability) => $ability->cardID, $card->addedAbilities);
}

// the cardID to activate when a past chain link is clicked: its own ability, or one it has gained
function PastLinkAbilityToActivate($cardID, $player, $linkNum, $phase) {
  if (AbilityPlayableFromCombatChain($cardID) && IsPlayable($cardID, $phase, "COMBATCHAINATTACKS", $linkNum, player:$player, checkGranted:false)) return $cardID;
  foreach (PastLinkGrantedAbilityIDs($cardID, $player, $linkNum) as $abilityID) {
    if (AbilityPlayableFromCombatChain($abilityID) && IsPlayable($abilityID, $phase, "COMBATCHAINATTACKS", $linkNum, player:$player, checkGranted:false)) return $abilityID;
  }
  return "-";
}

function ResolveCardClassName($cardID) {
  if ($cardID === null || $cardID === "") return "-";
  $cardID = (string)$cardID;
  if (str_contains($cardID, "BLIND")) return "-";
  if ($cardID === "LAYER" || $cardID === "TRIGGER") return "-";
  static $classNameCache = [];
  $extracted = ExtractCardID($cardID);
  $className = $classNameCache[$extracted] ?? null;
  if ($className === null) {
    $className = match($extracted) {
      "10000_year_reunion" => "tenk_year_reunion", //class name can't start with digits
      default => $extracted
    };
    if ($className === "" || !class_exists($className) || !is_a($className, "Card", true)) $className = "-";
    $classNameCache[$extracted] = $className;
  }
  return $className;
}

function IsInstantMod($mod) {
  return match($mod) {
    "INST" => true,
    "blossoming_spellblade_red" => true,
    "sonic_boom_yellow" => true,
    default => false
  };
}

function Moniker($cardID) {
  return match ($cardID) {
    "ser_boltyn_breaker_of_dawn" => "boltyn",
    default => explode("_", $cardID)[0]
  };
}
