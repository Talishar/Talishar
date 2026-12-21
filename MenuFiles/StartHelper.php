<?php

include_once __DIR__ . "/../Libraries/IOLibraries.php";
include_once __DIR__ . "/../Libraries/PlayerSettings.php";
include_once __DIR__ . "/../Libraries/FormatCodes.php";

function initializePlayerState($handler, $deckHandler, $player)
{
  global $p1IsPatron, $p2IsPatron, $p1IsChallengeActive, $p2IsChallengeActive, $p1id, $p2id;
  global $SET_Mute, $SET_IsPatron, $SET_GemsOffByDefault, $SET_OpenHands, $p1Inventory, $p2Inventory, $openHands;
  global $classStateDefaults;
  $charEquip = GetArray($deckHandler);
  $deckCards = GetArray($deckHandler);
  // Lines 3-11 are sideboard slots (headSB, chestSB, armsSB, legsSB, offhandSB,
  for ($i = 0; $i < 9; $i++) GetArray($deckHandler);
  $inventory = GetArray($deckHandler);
  if($player == 1) $p1Inventory = $inventory;
  else $p2Inventory = $inventory;
  fwrite($handler, "\r\n"); //Hand

  if($player == 1) $p1IsChallengeActive = "0";
  else if($player == 2) $p2IsChallengeActive = "0";

  //In a shared deck format, both players draw from player 1's deck
  global $format;
  if ($player == 2 && IsSharedDeckFormat($format ?? "")) $deckCards = [];
  fwrite($handler, implode(" ", $deckCards) . "\r\n");

  $userId = ($player == 1 ? $p1id : $p2id);
  $savedSettings = LoadSavedSettings($userId);
  $gemsOffByDefault = SavedSettingValue($savedSettings, $SET_GemsOffByDefault) == "1";

  $hero = "";
  $charEquipCount = count($charEquip);
  $equipParts = [];
  $numWeapons = 0;
  for ($i = 0; $i < $charEquipCount; ++$i) {
    if(TypeContains($charEquip[$i], "C")) $hero = $charEquip[$i];
    if (IsModular($charEquip[$i])) $charEquip[$i] = "NONE00";
    $slot = GetSlot($charEquip[$i], $numWeapons);
    $activeState = CharacterDefaultActiveState($charEquip[$i]);
    if ($gemsOffByDefault && $activeState == 1) $activeState = 0;
    $equipParts[] = $charEquip[$i] . " 2 0 0 0 " . CharacterNumUsesPerTurn($charEquip[$i]) . " 0 0 0 " . $activeState . " - " . GetUniqueId() . " " . HasCloaked($charEquip[$i], hero:$hero) . " 0 0 $slot";
  }
  if ($charEquipCount > 0) {
    fwrite($handler, implode(" ", $equipParts) . "\r\n");
  }
  //Character and equipment. First is ID. Four numbers each. First is status (0=Destroy/unavailable, 1=Used, 2=Unused, 3=Disabled). Second is num counters
  //Third is power modifier, fourth is block modifier
  //Order: Character, weapon 1, weapon 2, head, chest, arms, legs

  // Batch all static init lines into one write to cut 13 syscalls down to 1.
  fwrite($handler,
    "0 0 0 0\r\n" .    //Resources float/needed/chi float/chi needed
    "\r\n" .        //Arsenal
    "\r\n" .        //Item
    "\r\n" .        //Aura
    "\r\n" .        //Discard
    "\r\n" .        //Pitch
    "\r\n" .        //Banish
    ClassStateToString($classStateDefaults) . "\r\n" . //Class State
    "\r\n" .        //Character effects
    "\r\n" .        //Soul
    "\r\n" .        //Card Stats
    "\r\n" .        //Turn Stats
    "\r\n" .        //Allies
    "\r\n"          //Permanents
  );
  $holdPriority = "0"; //Auto-pass layers
  $isPatron = ($player == 1 ? $p1IsPatron : $p2IsPatron) ?: "0";
  $settingArray = [];
  $settingsPieces = SettingsPieces();
  for($i=0; $i<$settingsPieces; ++$i)
  {
    $settingArray[] = SettingDefaultValue($i, $charEquip[0]);
  }
  $settingArray[$SET_Mute] = 0;
  $settingArray[$SET_IsPatron] = $isPatron;
  $savedSettingsCount = count($savedSettings);
  for($i=0; $i<$savedSettingsCount; $i+=2)
  {
    $settingArray[$savedSettings[$i]] = $savedSettings[$i+1];
  }
  $settingArray[$SET_OpenHands] = ($openHands ?? "") === "openhands" ? "1" : "0";
  ksort($settingArray);
  fwrite($handler, implode(" ", $settingArray) . "\r\n"); //Settings
}

function SettingDefaultValue($setting, $hero)
{
  global $SET_TryUI2, $SET_AutotargetArcane, $SET_Playmat, $SET_MirroredBoardLayout;
  global $SET_DisableHoldToAutoPass, $SET_AutoPitchForced;
  switch($setting)
  {
    case $SET_TryUI2: return "1";
    case $SET_DisableHoldToAutoPass: return "1";
    case $SET_AutoPitchForced: return "1";
    case $SET_AutotargetArcane: return "1";
    case $SET_Playmat: return $hero == "DUMMY" ? 2 : 0;
    case $SET_MirroredBoardLayout: return "1";
    default: return IsUnsetAwareSetting($setting) ? "" : "0";
  }
}
