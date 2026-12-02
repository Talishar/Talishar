<?php

static $OBKDiseases = ["bloodrot_pox", "exertion", "inertia"];

function GiveDisease($player, $name="-") {
	if ($name == "-") {
		$diseases = SearchMultizone($player, "MYAURAS:subtype=Disease");
		Await($player, "ChooseMultiZone", indices:$diseases, context:"Give a disease to your opponent", subsequent:0);
		Await($player, "GiveAura", final:true);
	}
	else {
		$Auras = new Auras($player);
		$Disease = $Auras->FindCardName($name);
		$otherPlayer = OtherPlayer($player);
		if ($Disease != "" && $Disease->Index() != -1) {
			WriteLog("Player $player gave " . CardLink($Disease->CardID()) . " to Player $otherPlayer!");
			StealAura($player, $Disease->Index(), $otherPlayer, "-", realSteal:false);
		}
	}
}

function GiveAuraAwait($player) {
	global $dqVars;
	$otherPlayer = OtherPlayer($player);
	$MZIndex = $dqVars["MZIndex"] ?? "-";
	$Disease = MZIndexToObject($player, $MZIndex);
	if ($Disease != "" && $Disease->Index() != -1) {
		WriteLog("Player $player gave " . CardLink($Disease->CardID()) . " to Player $otherPlayer!");
		StealAura($player, $Disease->Index(), $otherPlayer, "-", realSteal:false);
	}
}

function RandomNonEquipOnLink() {
	global $CombatChain;
	if (!$CombatChain->HasCurrentLink()) return -1;
	$choices = [];
	for ($i = 0; $i < $CombatChain->NumCardsActiveLink(); ++$i) {
		$LinkCard = $CombatChain->Card($i, true);
		if (!TypeContains($LinkCard->ID(), "E"))
			$choices[] = $LinkCard->Index();
	}
	$roll = GetRandom(0, count($choices) - 1);
	$choice = $choices[$roll];
	return $choice;
}

function UntapTwoWeapons($player, $wepType1, $wepType2) {
	$daggers = [];
    $pistols = [];
    $Character = new PlayerCharacter($player);
    for ($i = 0; $i < $Character->NumCards(); ++$i) {
      $CharacterCard = $Character->Card($i, true);
      if ($CharacterCard->Tapped()) {
        if (SubtypeContains($CharacterCard->CardID(), $wepType1))
          $daggers[] = "MYCHAR-" . $CharacterCard->Index();
        if (SubtypeContains($CharacterCard->CardID(), $wepType2))
          $pistols[] = "MYCHAR-" . $CharacterCard->Index();
      }
    }
    // technically this can untap kiss of death, but I'm skipping that.
    if (count($daggers) > 0) {
      Await($player, "ChooseMultiZone", context:"Untap a $wepType1 (or pass)", indices:implode(",", $daggers), may:true, subsequent:0);
      Await($player, "MZTap", tapState:0, final:true);
    }
    if (count($pistols) > 0) {
      Await($player, "ChooseMultiZone", context:"Untap a $wepType2 (or pass)", indices:implode(",", $pistols), may:true, subsequent:0);
      Await($player, "MZTap", tapState:0, final:true);
    }
}

function CureDisease($player, $name, $target="SELF") {
	$targetPlayer = $target == "SELF" ? $player : OtherPlayer($player);
	$Auras = new Auras($targetPlayer);
	$Disease = $Auras->FindCardName($name);
	if ($Disease->Index() != -1)
		$Disease->Destroy();
}

function SwapSpit($player) {
	$otherPlayer = OtherPlayer($player);
    $myDiseases = SearchMultizone($player, "MYAURAS:subtype=Disease");
    $theirDiseases = SearchMultizone($player, "THEIRAURAS:subtype=Disease");
    $chosenMyDisease = "-";
    $chosenTheirDisease = "-";
    // I need to do something silly like this to make sure you don't swap the same disease twice
    if (SearchCount($myDiseases) > 0) { 
      $myDiseases = explode(",", $myDiseases);
      $chosenMyDisease = $myDiseases[GetRandom(0, count($myDiseases) - 1)];
      $chosenMyDisease = CleanTarget($player, $chosenMyDisease);
    }
    if (SearchCount($theirDiseases) > 0) {
      $theirDiseases = explode(",", $theirDiseases);
      $chosenTheirDisease = $theirDiseases[GetRandom(0, count($theirDiseases) - 1)];
      $chosenTheirDisease = CleanTarget($player, $chosenTheirDisease);
    }
    foreach ([$chosenMyDisease, $chosenTheirDisease] as $chosenDisease) {
      $obj = CleanTargetToObject($player, $chosenDisease);
      if ($obj != "" && $obj->Index() != -1) {
        $srcPlayer = str_contains($chosenDisease, "MY") ? $player : $otherPlayer;
        $destPlayer = OtherPlayer($srcPlayer);
        WriteLog("Player $srcPlayer gave their " . CardLink($obj->CardID()) . " to Player $destPlayer!");
        StealAura($srcPlayer, $obj->Index(), $destPlayer, "-", realSteal:false);
      }
    }
}