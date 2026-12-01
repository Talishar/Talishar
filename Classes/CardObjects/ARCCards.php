<?php

class absorb_in_aether extends BaseCard {
	function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    AddCurrentTurnEffect($this->cardID, $this->controller);
		return "";
  }

	function CardEffectArcaneBonus($effectInd) {
		return 2;
	}

	function AssignEffectToCard($cardID, $effectIndex, $from, $uniqueID) {
		AssignEffectToArcaneCard($effectIndex, $cardID, $this->controller, $from);
	}
}

class absorb_in_aether_red extends Card {
  function __construct($controller) {
    $this->cardID = "absorb_in_aether_red";
    $this->controller = $controller;
		$this->baseCard = new absorb_in_aether($this->cardID, $this->controller);
	}
}

class absorb_in_aether_yellow extends Card {
  function __construct($controller) {
    $this->cardID = "absorb_in_aether_yellow";
    $this->controller = $controller;
		$this->baseCard = new absorb_in_aether($this->cardID, $this->controller);
	}
}

class absorb_in_aether_blue extends Card {
  function __construct($controller) {
    $this->cardID = "absorb_in_aether_blue";
    $this->controller = $controller;
		$this->baseCard = new absorb_in_aether($this->cardID, $this->controller);
	}
}


// class achilles_accelerator extends Card {

//   function __construct($controller) {
//     $this->cardID = "achilles_accelerator";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }

class aether_flare extends BaseCard {
	function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    DealArcane(ArcaneDamage($this->cardID), 1, "PLAYCARD", $this->cardID, resolvedTarget: $target);
		AddDecisionQueue("BUFFARCANE", $this->controller, $this->cardID, 1);
		return "";
  }

	function CardEffectArcaneBonus($effectInd) {
		$Effect = new CurrentEffect($effectInd);
		$modifier = explode(",", $Effect->EffectID())[1] ?? 0;
		return intval($modifier);
	}

	function PayAdditionalCosts($from, $index = '-') {
		SetArcaneTarget($this->controller, $this->cardID, "their_hero");
	}

	function ActionsThatDoArcaneDamage() {
		return true;
	}

	function AssignEffectToCard($cardID, $effectIndex, $from, $uniqueID) {
		AssignEffectToArcaneCard($effectIndex, $cardID, $this->controller, $from);
	}
}

class aether_flare_red extends Card {
  function __construct($controller) {
    $this->cardID = "aether_flare_red";
    $this->controller = $controller;
		$this->baseCard = new aether_flare($this->cardID, $this->controller);
	}

	function ArcaneDamage() {
		return 3;
	}
}

class aether_flare_yellow extends Card {
  function __construct($controller) {
    $this->cardID = "aether_flare_yellow";
    $this->controller = $controller;
		$this->baseCard = new aether_flare($this->cardID, $this->controller);
	}

	function ArcaneDamage() {
		return 2;
	}
}

class aether_flare_blue extends Card {
  function __construct($controller) {
    $this->cardID = "aether_flare_blue";
    $this->controller = $controller;
		$this->baseCard = new aether_flare($this->cardID, $this->controller);
	}

	function ArcaneDamage() {
		return 1;
	}
}

class aether_sink_yellow extends Card {

  function __construct($controller) {
    $this->cardID = "aether_sink_yellow";
    $this->controller = $controller;
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    if ($from == "PLAY") {
      $Items = new Items($this->controller);
      $ItemCard = $Items->FindCardUID($target);
      $abilityType = GetResolvedAbilityType($this->cardID, $from, $this->controller);
      if ($abilityType == "I")
        AddCurrentTurnEffect($this->cardID, $this->controller, uniqueID: $target);
      elseif ($ItemCard->NumCounters() == 0)
        $ItemCard->AddCounters(1);
    }
    return "";
  }

  function HasGoAgain($from) {
    return $from == "PLAY";
  }

  function AbilityHasGoAgain($from) {
    if ($from == "PLAY") {
      return GetResolvedAbilityType($this->cardID, $from, $this->controller) == "A";
    }
    return false;
  }

  function PayAdditionalCosts($from, $index = '-') {
    global $Stack;
    if ($from == "PLAY") {
      $ItemCard = new ItemCard($index, $this->controller);
      $abilityType = GetResolvedAbilityType($this->cardID, $from, $this->controller);
      if ($abilityType == "I")
        $ItemCard->AddCounters(-1);
      $Layer = $Stack->TopLayer($this->cardID);
      $Layer->AddTarget($ItemCard->UniqueID());
      $ItemCard->AddUses(1); // not once per turn
    }
  }

  function AbilityCost() {
    return GetResolvedAbilityType($this->cardID, "PLAY") == "A" ? 1 : 0;
  }

  function GetAbilityTypes($index = -1, $from = '-') {
    return ($from != "PLAY") ? "" : "I,A";
  }

  function GetAbilityNames($index = -1, $from = '-', $foundNullTime = false, $layerCount = 0, $facing = "-", $allNames = false) {
    global $mainPlayer, $actionPoints;
    $names = ["-", "-"];
    $ItemCard = new ItemCard($index, $this->controller);
    if ($ItemCard->NumCounters() > 0) $names[0] = "Gain Arcane Barrier";
    if ($this->controller == $mainPlayer && $actionPoints > 0) $names[1] = "Add Steam";
    $ret = implode(",", $names);
    return $ret;
  }

  function IsPlayRestricted(&$restriction, $from = '', $index = -1, $resolutionCheck = false) {
    global $mainPlayer, $turn, $actionPoints;
    if ($from != "PLAY") return false;
    $ItemCard = new ItemCard($index, $this->controller);
    if ($ItemCard->NumCounters() > 0) return false;
    if ($this->controller != $mainPlayer || $turn[0] != "M" || $actionPoints == 0) return true;
    return false;
  }

  function AbilityType($index = -1, $from = '-') {
    return "I";
  }

  function ArcaneBarrier($index) {
    global $CurrentTurnEffects;
    $ItemCard = new ItemCard($index, $this->controller);
    $Effect = $CurrentTurnEffects->FindSpecificEffect($this->cardID, $ItemCard->UniqueID(), $this->controller);
    return $Effect->Index() != -1 ?  2 : 0;
  }
}


// class aether_spindle_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "aether_spindle_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class aether_spindle_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "aether_spindle_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class aether_spindle_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "aether_spindle_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class amplify_the_arknight_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "amplify_the_arknight_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class amplify_the_arknight_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "amplify_the_arknight_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class amplify_the_arknight_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "amplify_the_arknight_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class arcanite_skullcap extends Card {

//   function __construct($controller) {
//     $this->cardID = "arcanite_skullcap";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


class arknight_ascendancy_red extends Card {
  function __construct($controller) {
    $this->cardID = "arknight_ascendancy_red";
    $this->controller = $controller;
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    return "";
  }

  function HasDominate() {
    return true;
  }

  function AddOnHitTrigger($uniqueID, $source, $targetPlayer, $check) {
    return AnyHitTrigger($this->controller, $this->cardID, $check);
  }

  function SelfCostModifier($from) {
    return -1 * NumRunechants($this->controller);
  }

  function HitEffect($cardID, $from = '-', $uniqueID = -1, $target = '-') {
    global $CCS_DamageDealt;
    $damageDone = GetCombatChainState($CCS_DamageDealt);
    PlayAura("runechant", $this->controller, $damageDone);
  }
}


// class art_of_war_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "art_of_war_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class azalea extends Card {

//   function __construct($controller) {
//     $this->cardID = "azalea";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class azalea_ace_in_the_hole extends Card {

//   function __construct($controller) {
//     $this->cardID = "azalea_ace_in_the_hole";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class become_the_arknight_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "become_the_arknight_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class blazing_aether_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "blazing_aether_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class bloodspill_invocation_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "bloodspill_invocation_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class bloodspill_invocation_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "bloodspill_invocation_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class bloodspill_invocation_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "bloodspill_invocation_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class bracers_of_belief extends Card {

//   function __construct($controller) {
//     $this->cardID = "bracers_of_belief";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class bulls_eye_bracers extends Card {

//   function __construct($controller) {
//     $this->cardID = "bulls_eye_bracers";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class cadaverous_contraband_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "cadaverous_contraband_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class cadaverous_contraband_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "cadaverous_contraband_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class cadaverous_contraband_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "cadaverous_contraband_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class chains_of_eminence_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "chains_of_eminence_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


class cognition_nodes_blue extends Card {

  function __construct($controller) {
    $this->cardID = "cognition_nodes_blue";
    $this->controller = $controller;
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    global $CS_PlayIndex, $CombatChain;
    if($from == "PLAY") {
      $Item = new ItemCard(GetClassState($this->controller, $CS_PlayIndex), $this->controller);
      if(!$CombatChain->HasCurrentLink()) {
        if ($Item->NumCounters() == 0) $Item->AddCounters(1);
      }
      else AddCurrentTurnEffect($this->cardID, $this->controller, $from);
    }
    return "";
  }

  function IsPlayRestricted(&$restriction, $from = '', $index = -1, $resolutionCheck = false) {
    global $CombatChain;
    $Item = new ItemCard($index, $this->controller);
    return $CombatChain->HasCurrentLink() && $from == "PLAY" && ($Item->NumCounters() == 0 || CardType($CombatChain->AttackCard()->ID()) != "AA" || $Item->NumUses() <= 0);
  }

  function AddEffectHitTrigger($source = '-', $fromCombat = true, $target = '-', $parameter = '-', $check = false) {
    if(!$check) AddLayer("TRIGGER", $this->controller, $parameter, $this->cardID, "EFFECTHITEFFECT", $source);
    return true;
  }

  function CombatEffectActive($parameter = '-', $defendingCard = '', $flicked = false) {
    return true;
  }

  function PayAdditionalCosts($from, $index = '-') {
    $Item = new ItemCard($index, $this->controller);
    $abilityType = GetResolvedAbilityType($this->cardID);
    if ($from == "PLAY" && $abilityType == "AR")
      $Item->AddCounters(-1);
    elseif ($from == "PLAY")
      $Item->AddUses(1);
  }

  function EffectHitEffect($from, $source = '-', $effectSource = '-', $param = '-', $mode = '-', $target="-") {
    global $CCS_GoesWhereAfterLinkResolves, $combatChainState, $CombatChain;
    $otherPlayer = $this->controller == 1 ? 2 : 1;
    if (GetCombatChainState($CCS_GoesWhereAfterLinkResolves) != "-") {
      SetCombatChainState($CCS_GoesWhereAfterLinkResolves, "-");
      $destPlayer = (substr($from, 0, 5) == "THEIR") ? $otherPlayer : $this->controller;
      $attackCardID = $CombatChain->AttackCard()->ID();
      AddBottomDeck($attackCardID, $destPlayer, "CC");
      WriteLog("⬇️ Adding " . CardLink($attackCardID) . " to the bottom of the deck");
    }
  }

  function AbilityCost() {
    global $CombatChain;
    return $CombatChain->HasCurrentLink() ? 0 : 1;
  }

  function AbilityType($index=-1, $from="-") {
    global $CombatChain;
    return ($CombatChain->HasCurrentLink() ? "AR" : "A");
  }

  function AbilityHasGoAgain($from) {
    $abilityType = GetResolvedAbilityType($this->cardID);
    return $abilityType == "A";
  }

  function HasGoAgain($from) {
    return false;
  }
}


// class come_to_fight_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "come_to_fight_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class come_to_fight_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "come_to_fight_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class come_to_fight_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "come_to_fight_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class command_and_conquer_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "command_and_conquer_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class convection_amplifier_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "convection_amplifier_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class crown_of_dichotomy extends Card {

//   function __construct($controller) {
//     $this->cardID = "crown_of_dichotomy";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


class crucible_of_aetherweave extends Card {

  function __construct($controller) {
    $this->cardID = "crucible_of_aetherweave";
    $this->controller = $controller;
	}

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    AddCurrentTurnEffect($this->cardID, $this->controller);
		return "";
  }

	function CardEffectArcaneBonus($effectInd) {
		return 1;
	}

	function AssignEffectToCard($cardID, $effectIndex, $from, $uniqueID) {
		AssignEffectToArcaneCard($effectIndex, $cardID, $this->controller, $from);
  }

	function AbilityType($index = -1, $from = '-') {
		return "I";
	}

	function AbilityCost() {
		return 1;
	}
}


// class dash extends Card {

//   function __construct($controller) {
//     $this->cardID = "dash";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class dash_inventor_extraordinaire extends Card {

//   function __construct($controller) {
//     $this->cardID = "dash_inventor_extraordinaire";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class death_dealer extends Card {

//   function __construct($controller) {
//     $this->cardID = "death_dealer";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class dissipation_shield_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "dissipation_shield_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class drawn_to_the_dark_dimension_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "drawn_to_the_dark_dimension_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class drawn_to_the_dark_dimension_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "drawn_to_the_dark_dimension_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class drawn_to_the_dark_dimension_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "drawn_to_the_dark_dimension_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class eirinas_prayer_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "eirinas_prayer_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class eirinas_prayer_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "eirinas_prayer_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class eirinas_prayer_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "eirinas_prayer_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class enchanting_melody_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "enchanting_melody_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class enchanting_melody_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "enchanting_melody_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class enchanting_melody_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "enchanting_melody_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class endless_arrow_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "endless_arrow_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class eye_of_ophidia_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "eye_of_ophidia_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class fate_foreseen_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "fate_foreseen_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class fate_foreseen_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "fate_foreseen_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class fate_foreseen_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "fate_foreseen_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class fervent_forerunner_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "fervent_forerunner_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class fervent_forerunner_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "fervent_forerunner_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class fervent_forerunner_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "fervent_forerunner_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class force_sight_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "force_sight_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class force_sight_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "force_sight_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class force_sight_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "force_sight_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class forked_lightning_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "forked_lightning_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class grasp_of_the_arknight extends Card {

//   function __construct($controller) {
//     $this->cardID = "grasp_of_the_arknight";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class hamstring_shot_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "hamstring_shot_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class hamstring_shot_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "hamstring_shot_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class hamstring_shot_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "hamstring_shot_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class head_shot_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "head_shot_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class head_shot_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "head_shot_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class head_shot_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "head_shot_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class high_octane_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "high_octane_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class hyper_driver_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "hyper_driver_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class index_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "index_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class index_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "index_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class index_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "index_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class induction_chamber_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "induction_chamber_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class kano extends Card {

//   function __construct($controller) {
//     $this->cardID = "kano";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class kano_dracai_of_aether extends Card {

//   function __construct($controller) {
//     $this->cardID = "kano_dracai_of_aether";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class lead_the_charge_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "lead_the_charge_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class lead_the_charge_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "lead_the_charge_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class lead_the_charge_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "lead_the_charge_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class lesson_in_lava_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "lesson_in_lava_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class life_for_a_life_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "life_for_a_life_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class life_for_a_life_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "life_for_a_life_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class life_for_a_life_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "life_for_a_life_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class locked_and_loaded_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "locked_and_loaded_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class locked_and_loaded_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "locked_and_loaded_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class locked_and_loaded_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "locked_and_loaded_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class mage_master_boots extends Card {

//   function __construct($controller) {
//     $this->cardID = "mage_master_boots";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class maximum_velocity_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "maximum_velocity_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }

class moon_wish extends BaseCard {
  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    AddCurrentTurnEffect("moon_wish_red-GA", $this->controller);
    return "";
  }

  function AddOnHitTrigger($uniqueID, $source, $targetPlayer, $check) {
    return AnyHitTrigger($this->controller, $this->cardID, $check);
  }

  function HitEffect($cardID, $from = '-', $uniqueID = -1, $target = '-') {
    MZMoveCard($this->controller, "MYDECK:isSameName=sun_kiss_red", "MYHAND", may:true, isReveal:true);
    AddDecisionQueue("SHUFFLEDECK", $this->controller, "-");
  }

  function CurrentTurnEffectPaid($cardID, $from, &$remove, $index) {
    $Effect = new CurrentEffect($index);
    if ($Effect->EffectID() == $this->cardID) {
      $remove = true;
      return true;
    }
    else
      return false;
  }

  function AddPrePitchDecisionQueue($from, $index = -1, $facing = '-') {
    HandToTopDeck($this->controller);
    AddDecisionQueue("ADDCURRENTTURNEFFECT", $this->controller, $this->cardID, 1);
  }

  function CurrentEffectGrantsNAAGoAgain($cardID, $from, $uniqueID, $parameter, &$remove) {
    if (str_contains($cardID, "sun_kiss") && $parameter == "GA") {
      return true;
    }
    return false;
  }
}

class moon_wish_red extends Card {
  function __construct($controller) {
    $this->cardID = "moon_wish_red";
    $this->controller = $controller;
    $this->baseCard = new moon_wish($this->cardID, $this->controller);
  }
}


class moon_wish_yellow extends Card {
  function __construct($controller) {
    $this->cardID = "moon_wish_yellow";
    $this->controller = $controller;
    $this->baseCard = new moon_wish($this->cardID, $this->controller);
  }
}

class moon_wish_blue extends Card {
  function __construct($controller) {
    $this->cardID = "moon_wish_blue";
    $this->controller = $controller;
    $this->baseCard = new moon_wish($this->cardID, $this->controller);
  }
}


// class mordred_tide_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "mordred_tide_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class nebula_blade extends Card {

//   function __construct($controller) {
//     $this->cardID = "nebula_blade";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class ninth_blade_of_the_blood_oath_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "ninth_blade_of_the_blood_oath_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class nock_the_deathwhistle_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "nock_the_deathwhistle_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class nullrune_boots extends Card {

//   function __construct($controller) {
//     $this->cardID = "nullrune_boots";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class nullrune_gloves extends Card {

//   function __construct($controller) {
//     $this->cardID = "nullrune_gloves";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class nullrune_hood extends Card {

//   function __construct($controller) {
//     $this->cardID = "nullrune_hood";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class nullrune_robe extends Card {

//   function __construct($controller) {
//     $this->cardID = "nullrune_robe";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class oath_of_the_arknight_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "oath_of_the_arknight_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class oath_of_the_arknight_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "oath_of_the_arknight_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class oath_of_the_arknight_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "oath_of_the_arknight_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class optekal_monocle_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "optekal_monocle_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class over_loop_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "over_loop_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class over_loop_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "over_loop_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class over_loop_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "over_loop_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class pedal_to_the_metal_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "pedal_to_the_metal_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class pedal_to_the_metal_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "pedal_to_the_metal_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class pedal_to_the_metal_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "pedal_to_the_metal_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }

class plunder_run extends BaseCard {
  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    AddCurrentTurnEffect("$this->cardID-DRAW", $this->controller);
    if ($from == "ARS")
      AddCurrentTurnEffect("$this->cardID-BUFF", $this->controller);
    return "";
  }

  function EffectNeedsAttaching($effectIndex) {
    $Effect = new CurrentEffect($effectIndex);
    return $Effect->EffectID() == "$this->cardID-BUFF";
  }

  function AssignEffectToCard($cardID, $effectIndex, $from, $uniqueID) {
    $Effect = new CurrentEffect($effectIndex);
    if (TypeContains($cardID, "AA") <= 1 && $Effect->EffectID() == "$this->cardID-BUFF")
      $Effect->ApplyToUniqueID($uniqueID);
  }

  function AddCardEffectHitTrigger($sourceID, $targetPlayer, $mode, &$remove) {
    if ($mode == "DRAW" && TypeContains($sourceID, "AA")) {
      AddLayer("TRIGGER", $this->controller, $this->cardID, $this->cardID, "EFFECTHITEFFECT", $sourceID);
      $remove = true;
    }
  }

  function EffectHitEffect($from, $source = '-', $effectSource = '-', $param = '-', $mode = '-', $target = '-') {
    Draw($this->controller);
  }

  function CombatEffectActive($parameter = '-', $defendingCard = '', $flicked = false) {
    return $parameter == "DRAW";
  }

  function IsCombatEffectPersistent($mode) {
    return $mode == "DRAW";
  }
}

class plunder_run_red extends Card {
  function __construct($controller) {
    $this->cardID = "plunder_run_red";
    $this->controller = $controller;
    $this->baseCard = new plunder_run($this->cardID, $this->controller);
  }

  function EffectPowerModifier($param, $attached = false) {
    return $param == "BUFF" ? 3 : 0;
  }
}

class plunder_run_yellow extends Card {
  function __construct($controller) {
    $this->cardID = "plunder_run_yellow";
    $this->controller = $controller;
    $this->baseCard = new plunder_run($this->cardID, $this->controller);
  }

  function EffectPowerModifier($param, $attached = false) {
    return $param == "BUFF" ? 2 : 0;
  }
}

class plunder_run_blue extends Card {
  function __construct($controller) {
    $this->cardID = "plunder_run_blue";
    $this->controller = $controller;
    $this->baseCard = new plunder_run($this->cardID, $this->controller);
  }

  function EffectPowerModifier($param, $attached = false) {
    return $param == "BUFF" ? 1 : 0;
  }
}

// class pour_the_mold_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "pour_the_mold_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class pour_the_mold_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "pour_the_mold_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class pour_the_mold_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "pour_the_mold_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class pursuit_of_knowledge_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "pursuit_of_knowledge_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class push_the_point_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "push_the_point_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class push_the_point_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "push_the_point_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class push_the_point_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "push_the_point_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class rapid_fire_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "rapid_fire_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }

class ravenous_rabble extends BaseCard {
  function PlayAbility() {
    AddLayer("TRIGGER", $this->controller, $this->cardID, "-", "ATTACKTRIGGER");
  }

  function ProcessAttackTrigger() {
  $deck = new Deck($this->controller);
    if($deck->Empty()) return CardLink($this->cardID, $this->cardID). " does not get negative power because your deck is empty";
    if($deck->Reveal(1)) {
      $top = $deck->Top();
      $pitch = PitchValue($top);
      $pitch = $pitch > -1 ? $pitch : 0;
      AddCurrentTurnEffect($this->cardID . "-$pitch", $this->controller);
      return "Reveals " . CardLink($top, $top) . " and gets -" . $pitch . " power";
    }
    return CardLink($this->cardID, $this->cardID). " does not get negative power because the reveal was prevented";
  }

  function EffectPowerModifier($param) {
    return -1 * intval($param);
  }
}

class ravenous_rabble_red extends Card {

  function __construct($controller) {
    $this->cardID = "ravenous_rabble_red";
    $this->controller = $controller;
    $this->baseCard = new ravenous_rabble($this->cardID, $this->controller);
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    return $this->baseCard->PlayAbility();
  }

  function ProcessAttackTrigger($target, $uniqueID) {
    return $this->baseCard->ProcessAttackTrigger();
  }

  function CombatEffectActive($parameter = '-', $defendingCard = '', $flicked = false) {
    return true;
  }

  function EffectPowerModifier($param, $attached = false) {
    return $this->baseCard->EffectPowerModifier($param);
  }
}


class ravenous_rabble_yellow extends Card {

  function __construct($controller) {
    $this->cardID = "ravenous_rabble_yellow";
    $this->controller = $controller;
    $this->baseCard = new ravenous_rabble($this->cardID, $this->controller);
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    return $this->baseCard->PlayAbility();
  }

  function ProcessAttackTrigger($target, $uniqueID) {
    return $this->baseCard->ProcessAttackTrigger();
  }

  function CombatEffectActive($parameter = '-', $defendingCard = '', $flicked = false) {
    return true;
  }

  function EffectPowerModifier($param, $attached = false) {
    return $this->baseCard->EffectPowerModifier($param);
  }
}


class ravenous_rabble_blue extends Card {

  function __construct($controller) {
    $this->cardID = "ravenous_rabble_blue";
    $this->controller = $controller;
    $this->baseCard = new ravenous_rabble($this->cardID, $this->controller);
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    return $this->baseCard->PlayAbility();
  }

  function ProcessAttackTrigger($target, $uniqueID) {
    return $this->baseCard->ProcessAttackTrigger();
  }

  function CombatEffectActive($parameter = '-', $defendingCard = '', $flicked = false) {
    return true;
  }

  function EffectPowerModifier($param, $attached = false) {
    return $this->baseCard->EffectPowerModifier($param);
  }
}


// class read_the_runes_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "read_the_runes_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class read_the_runes_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "read_the_runes_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class read_the_runes_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "read_the_runes_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class red_in_the_ledger_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "red_in_the_ledger_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class reduce_to_runechant_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "reduce_to_runechant_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class reduce_to_runechant_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "reduce_to_runechant_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class reduce_to_runechant_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "reduce_to_runechant_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class reverberate_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "reverberate_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class reverberate_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "reverberate_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class reverberate_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "reverberate_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class ridge_rider_shot_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "ridge_rider_shot_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class ridge_rider_shot_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "ridge_rider_shot_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class ridge_rider_shot_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "ridge_rider_shot_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class rifting_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "rifting_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class rifting_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "rifting_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class rifting_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "rifting_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class robe_of_rapture extends Card {

//   function __construct($controller) {
//     $this->cardID = "robe_of_rapture";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class rune_flash_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "rune_flash_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class rune_flash_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "rune_flash_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class rune_flash_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "rune_flash_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class runechant extends Card {

//   function __construct($controller) {
//     $this->cardID = "runechant";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class rusted_relic_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "rusted_relic_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class salvage_shot_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "salvage_shot_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class salvage_shot_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "salvage_shot_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class salvage_shot_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "salvage_shot_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class scalding_rain_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "scalding_rain_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class scalding_rain_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "scalding_rain_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class scalding_rain_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "scalding_rain_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class searing_shot_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "searing_shot_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class searing_shot_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "searing_shot_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class searing_shot_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "searing_shot_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class sic_em_shot_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "sic_em_shot_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class sic_em_shot_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "sic_em_shot_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class sic_em_shot_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "sic_em_shot_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class silver_the_tip_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "silver_the_tip_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class silver_the_tip_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "silver_the_tip_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class silver_the_tip_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "silver_the_tip_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class skullbone_crosswrap extends Card {

//   function __construct($controller) {
//     $this->cardID = "skullbone_crosswrap";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class sonic_boom_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "sonic_boom_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class spark_of_genius_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "spark_of_genius_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class spellblade_assault_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "spellblade_assault_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class spellblade_assault_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "spellblade_assault_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class spellblade_assault_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "spellblade_assault_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class spellblade_strike_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "spellblade_strike_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class spellblade_strike_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "spellblade_strike_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class spellblade_strike_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "spellblade_strike_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


class stir_the_aetherwinds extends BaseCard {
  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    global $CS_NextWizardNAAInstant;
    AddCurrentTurnEffect($this->cardID, $this->controller);
    SetClassState($this->controller, $CS_NextWizardNAAInstant, 1);
		return "";
  }

  function AssignEffectToCard($cardID, $effectIndex, $from, $uniqueID) {
    global $Stack;
    $Effect = new CurrentEffect($effectIndex);
    $TopLayer = $Stack->TopLayer($cardID);
    if ($TopLayer->PlayerID() != $this->controller) return;
    if (IsActivated($cardID, $from)) return;
    if (ClassContains($TopLayer->ID(), "WIZARD", $this->controller) && TypeContains($TopLayer->ID(), "A")) {
      $Effect->ApplyToUniqueID($TopLayer->LayerUniqueID());
		}
  }
}

class stir_the_aetherwinds_red extends Card {
  function __construct($controller) {
    $this->cardID = "stir_the_aetherwinds_red";
    $this->controller = $controller;
    $this->baseCard = new stir_the_aetherwinds($this->cardID, $this->controller);
  }

  function CardEffectArcaneBonus($effectInd) {
    return 3;
  }

}

class stir_the_aetherwinds_yellow extends Card {
  function __construct($controller) {
    $this->cardID = "stir_the_aetherwinds_yellow";
    $this->controller = $controller;
    $this->baseCard = new stir_the_aetherwinds($this->cardID, $this->controller);
  }

  function CardEffectArcaneBonus($effectInd) {
      return 2;
  }
}

class stir_the_aetherwinds_blue extends Card {
  function __construct($controller) {
    $this->cardID = "stir_the_aetherwinds_blue";
    $this->controller = $controller;
    $this->baseCard = new stir_the_aetherwinds($this->cardID, $this->controller);
  }

  function CardEffectArcaneBonus($effectInd) {
    return 1;
  }
}


// class storm_striders extends Card {

//   function __construct($controller) {
//     $this->cardID = "storm_striders";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class sun_kiss_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "sun_kiss_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class sun_kiss_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "sun_kiss_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class sun_kiss_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "sun_kiss_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class take_aim_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "take_aim_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class take_aim_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "take_aim_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class take_aim_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "take_aim_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class take_cover_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "take_cover_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class take_cover_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "take_cover_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class take_cover_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "take_cover_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class talismanic_lens extends Card {

//   function __construct($controller) {
//     $this->cardID = "talismanic_lens";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class teklo_core_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "teklo_core_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class teklo_foundry_heart extends Card {

//   function __construct($controller) {
//     $this->cardID = "teklo_foundry_heart";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class teklo_plasma_pistol extends Card {

//   function __construct($controller) {
//     $this->cardID = "teklo_plasma_pistol";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class three_of_a_kind_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "three_of_a_kind_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class throttle_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "throttle_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class throttle_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "throttle_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class throttle_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "throttle_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


class tome_of_aetherwind_red extends Card {
  function __construct($controller) {
    $this->cardID = "tome_of_aetherwind_red";
    $this->controller = $controller;
	}

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
		$params = explode(",", $additionalCosts);
		$countParams = count($params);
		for($i = 0; $i < $countParams; ++$i) {
			switch($params[$i]) {
				case "Buff_Arcane":
					AddCurrentTurnEffect("tome_of_aetherwind_red", $this->controller);
					break;
				case "Draw_card":
					Draw($this->controller);
					break;
				default: break;
			}
		}
		return "";
  }

	function CardEffectArcaneBonus($effectInd) {
		return 1;
	}

	function PayAdditionalCosts($from, $index = '-') {
		global $CS_AdditionalCosts;
		AddDecisionQueue("SETDQCONTEXT", $this->controller, "Choose 2 modes");
		AddDecisionQueue("MULTICHOOSETEXT", $this->controller, "2-Buff_Arcane,Buff_Arcane,Draw_card,Draw_card-2");
		AddDecisionQueue("SETCLASSSTATE", $this->controller, $CS_AdditionalCosts, 1);
		AddDecisionQueue("SHOWMODES", $this->controller, $this->cardID, 1);
	}

	function AssignEffectToCard($cardID, $effectIndex, $from, $uniqueID) {
		AssignEffectToArcaneCard($effectIndex, $cardID, $this->controller, $from);
  }
}


// class tome_of_the_arknight_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "tome_of_the_arknight_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class vest_of_the_first_fist extends Card {

//   function __construct($controller) {
//     $this->cardID = "vest_of_the_first_fist";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class vigor_rush_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "vigor_rush_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class vigor_rush_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "vigor_rush_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class vigor_rush_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "vigor_rush_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class viserai extends Card {

//   function __construct($controller) {
//     $this->cardID = "viserai";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class viserai_rune_blood extends Card {

//   function __construct($controller) {
//     $this->cardID = "viserai_rune_blood";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class voltic_bolt_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "voltic_bolt_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class voltic_bolt_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "voltic_bolt_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class voltic_bolt_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "voltic_bolt_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class whisper_of_the_oracle_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "whisper_of_the_oracle_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class whisper_of_the_oracle_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "whisper_of_the_oracle_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class whisper_of_the_oracle_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "whisper_of_the_oracle_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class zap_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "zap_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class zap_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "zap_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class zap_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "zap_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class zero_to_sixty_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "zero_to_sixty_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class zero_to_sixty_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "zero_to_sixty_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class zero_to_sixty_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "zero_to_sixty_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class zipper_hit_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "zipper_hit_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class zipper_hit_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "zipper_hit_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class zipper_hit_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "zipper_hit_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


?>
