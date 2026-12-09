<?php

// class amnesia_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "amnesia_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class amplifying_arrow_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "amplifying_arrow_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


class arakni_solitary_confinement extends Card {

  function __construct($controller) {
    $this->cardID = "arakni_solitary_confinement";
    $this->controller = $controller;
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    return "";
  }

  function PermanentGivesAttackGoAgain($attackID) {
    global $mainPlayer, $CS_NumStealthAttacks;
		$isFirstStealthAttack = HasStealth($attackID) && GetClassState($mainPlayer, $CS_NumStealthAttacks) == 1;
		return $isFirstStealthAttack;
  }
}


// class back_heel_kick_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "back_heel_kick_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class back_heel_kick_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "back_heel_kick_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class back_heel_kick_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "back_heel_kick_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class back_stab_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "back_stab_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class back_stab_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "back_stab_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class back_stab_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "back_stab_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


class barbed_castaway extends Card {

  function __construct($controller) {
    $this->cardID = "barbed_castaway";
    $this->controller = $controller;
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    if($additionalCosts == "Load") LoadArrow($this->controller);
    else if($additionalCosts == "Aim") {
      if(ArsenalHasArrowCardFacing($this->controller, "DOWN")) {
        Await($this->controller, "YesNo", context:"Flip an arrow face up and give it an aim counter?", subsequent:0);
        Await($this->controller, $this->cardID, final:true);
      }
    }
    return "";
  }

  function SpecificLogic() {
    $arsenal = &GetArsenal($this->controller);
    $indices = [];
    for ($i = 0; $i < count($arsenal); $i += ArsenalPieces()) {
      if ($arsenal[$i + 1] == "DOWN" && CardSubType($arsenal[$i]) == "Arrow") $indices[] = $i;
    }
    if (count($indices) == 0) return;
    PrependDecisionQueue("ADDAIMCOUNTER", $this->controller, "-", 1);
    PrependDecisionQueue("TURNARSENALFACEUP", $this->controller, "-", 1);
    PrependDecisionQueue("CHOOSEARSENAL", $this->controller, "<-", 1);
    PrependDecisionQueue("SETDQCONTEXT", $this->controller, "Choose an arrow to turn face up and give an aim counter", 1);
    PrependDecisionQueue("PASSPARAMETER", $this->controller, implode(",", $indices));
  }

  function GetAbilityTypes($index = -1, $from = '-') {
    return "I,I";
  }

  function GetAbilityNames($index = -1, $from = '-', $foundNullTime = false, $layerCount = 0, $facing = '-', $allNames = false) {
    if ($allNames) return "Load,Aim";
    if(!SearchCurrentTurnEffects("barbed_castaway-Load", $this->controller)) return "Aim";
    if(!SearchCurrentTurnEffects("barbed_castaway-Aim", $this->controller)) return "Load";
    return "Load,Aim";
  }

  function NumUses() {
    return 2;
  }

  function StartTurnAbility($index) {
    AddCurrentTurnEffect("$this->cardID-Load", $this->controller);
    AddCurrentTurnEffect("$this->cardID-Aim", $this->controller);
  }

  function PayAdditionalCosts($from, $index = '-') {
    global $CS_AdditionalCosts;
    $CharacterCard = new CharacterCard($index, $this->controller);
    $abilityName = GetResolvedAbilityName($this->cardID);
    SearchCurrentTurnEffects("barbed_castaway-".$abilityName, $this->controller, true);
    SetClassState($this->controller, $CS_AdditionalCosts, $abilityName);
  }

  function AbilityCost() {
    return 1;
  }

  function AbilityType($index = -1, $from = '-') {
    return "I";
  }
}


class barbed_undertow_red extends Card {

  function __construct($controller) {
    $this->cardID = "barbed_undertow_red";
    $this->controller = $controller;
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    return "";
  }

  function AddOnHitTrigger($uniqueID, $source, $targetPlayer, $check) {
    if (HasAimCounter()) return HeroHitTrigger($this->controller, $this->cardID, $check);
    return false;
  }

  function HitEffect($cardID, $from = '-', $uniqueID = -1, $target = '-') {
    global $defPlayer;
    AddDecisionQueue("SETDQCONTEXT", $this->controller, "Choose a pitch value", 1);
    AddDecisionQueue("BUTTONINPUT", $this->controller, "1,2,3", 1);
    AddDecisionQueue("SETDQVAR", $this->controller, "0", 1);
    AddDecisionQueue("PREPENDLASTRESULT", $this->controller, "barbed_undertow_red-", 1);
    AddDecisionQueue("ADDCURRENTANDNEXTTURNEFFECT", $defPlayer, "<-", 1);
    AddDecisionQueue("PASSPARAMETER", $this->controller, "{0}", 1);
    AddDecisionQueue("PREPENDLASTRESULT", $this->controller, "Cannot_pitch_", 1);
    AddDecisionQueue("APPENDLASTRESULT", $this->controller, "_resource_cards_this_turn_and_next", 1);
    AddDecisionQueue("WRITELOG", $this->controller, "<-", 1);
  }
}


// class be_like_water_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "be_like_water_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class be_like_water_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "be_like_water_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class be_like_water_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "be_like_water_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class blade_cuff extends Card {

//   function __construct($controller) {
//     $this->cardID = "blade_cuff";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class bleed_out_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "bleed_out_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class bleed_out_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "bleed_out_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class bleed_out_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "bleed_out_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class bloodrot_pox extends Card {

//   function __construct($controller) {
//     $this->cardID = "bloodrot_pox";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class bloodrot_trap_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "bloodrot_trap_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class bonds_of_ancestry_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "bonds_of_ancestry_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class bonds_of_ancestry_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "bonds_of_ancestry_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class bonds_of_ancestry_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "bonds_of_ancestry_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


class boulder_trap_yellow extends Card {
  function __construct($controller) {
    $this->cardID = "boulder_trap_yellow";
    $this->controller = $controller;
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    return "";
  }

  function OnDefenseReactionResolveEffects($from, $blockedFromHand) {
    if (HasIncreasedAttack()) AddLayer("TRIGGER", $this->controller, $this->cardID);
  }

  function ProcessTrigger($uniqueID, $target = '-', $additionalCosts = '-', $from = '-') {
    Await($this->controller, "MultiZoneIndices", search:"THEIRCHAR:type=E");
    Await($this->controller, "ChooseMultiZone", context:"Put a -1 def counter on an equipment");
    Await($this->controller, $this->cardID, final:true);
  }

  function SpecificLogic() {
    global $dqVars;
    $choice = $dqVars["MZIndex"] ?? "-";
    $chosenEquipment = MZIndexToObject($this->controller, $choice);
    if ($chosenEquipment != "") {
      $chosenEquipment->AddDefCounters(-1);
      WriteLog(CardLink($this->cardID) . " triggered and puts a -1 counter on an equipment");
    }
  }
}


// class brush_off_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "brush_off_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class brush_off_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "brush_off_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class brush_off_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "brush_off_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class burdens_of_the_past_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "burdens_of_the_past_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class buzzsaw_trap_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "buzzsaw_trap_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class codex_of_bloodrot_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "codex_of_bloodrot_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class codex_of_frailty_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "codex_of_frailty_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class codex_of_inertia_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "codex_of_inertia_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class collapsing_trap_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "collapsing_trap_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class concealed_blade_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "concealed_blade_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class crows_nest extends Card {

//   function __construct($controller) {
//     $this->cardID = "crows_nest";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class cut_down_to_size_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "cut_down_to_size_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class cut_down_to_size_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "cut_down_to_size_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class cut_down_to_size_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "cut_down_to_size_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class cyclone_roundhouse_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "cyclone_roundhouse_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class deadly_duo_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "deadly_duo_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class deadly_duo_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "deadly_duo_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class deadly_duo_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "deadly_duo_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class death_touch_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "death_touch_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class death_touch_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "death_touch_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class death_touch_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "death_touch_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class descendent_gustwave_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "descendent_gustwave_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class descendent_gustwave_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "descendent_gustwave_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class descendent_gustwave_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "descendent_gustwave_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class destructive_deliberation_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "destructive_deliberation_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class destructive_deliberation_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "destructive_deliberation_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class destructive_deliberation_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "destructive_deliberation_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class dishonor_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "dishonor_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class down_and_dirty_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "down_and_dirty_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class driftwood_quiver extends Card {

//   function __construct($controller) {
//     $this->cardID = "driftwood_quiver";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class falcon_wing_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "falcon_wing_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class falcon_wing_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "falcon_wing_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class falcon_wing_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "falcon_wing_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class feisty_locals_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "feisty_locals_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class feisty_locals_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "feisty_locals_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class feisty_locals_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "feisty_locals_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


class fisticuffs extends Card {

  function __construct($controller) {
    $this->cardID = "fisticuffs";
    $this->controller = $controller;
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    AddCurrentTurnEffect($this->cardID, $this->controller);
    return "";
  }

  function IsPlayRestricted(&$restriction, $from = '', $index = -1, $resolutionCheck = false) {
    global $CombatChain;
    return !$CombatChain->HasCurrentLink() || CardType($CombatChain->AttackCard()->ID()) != "AA";
  }

  function PayAdditionalCosts($from, $index = '-') {
    $CharCard = new CharacterCard($index, $this->controller);
    $CharCard->Destroy();
  }

  function CombatEffectActive($parameter = '-', $defendingCard = '', $flicked = false) {
    return true;
  }

  function EffectPowerModifier($param, $attached = false) {
    return 1;
  }

  function AbilityCost() {
    return 2;
  }

  function AbilityType($index = -1, $from = '-') {
    return "AR";
  }
}


// class fleet_foot_sandals extends Card {

//   function __construct($controller) {
//     $this->cardID = "fleet_foot_sandals";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class fletch_a_blue_tail_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "fletch_a_blue_tail_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class fletch_a_red_tail_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "fletch_a_red_tail_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class fletch_a_yellow_tail_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "fletch_a_yellow_tail_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


class flick_knives extends Card {
  function __construct($controller) {
    $this->cardID = "flick_knives";
    $this->controller = $controller;
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    ThrowWeapon("Dagger", $this->cardID, target:$target);
    return "";
  }

  function PayAdditionalCosts($from, $index = '-') {
    $targetSearch = ShouldAutotargetOpponent($this->controller) ? "THEIRCHAR:type=C" : "THEIRCHAR:type=C&MYCHAR:type=C";
    ThrowDaggerTargeting($this->controller, $this->cardID);
    SetTargets($this->controller, $this->cardID, $targetSearch);
  }

  function AbilityType($index = -1, $from = '-') {
    return "AR";
  }

  function IsPlayRestricted(&$restriction, $from = '', $index = -1, $resolutionCheck = false) {
    global $CombatChain;
    $searchResult = ThrowDaggerIndices($this->controller);
    if (!$CombatChain->HasCurrentLink()) return true;
    if ($searchResult == "") return true;
    return false;
  }
}


// class frailty extends Card {

//   function __construct($controller) {
//     $this->cardID = "frailty";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class frailty_trap_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "frailty_trap_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class freewheeling_renegades_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "freewheeling_renegades_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class freewheeling_renegades_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "freewheeling_renegades_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class freewheeling_renegades_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "freewheeling_renegades_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class give_and_take_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "give_and_take_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class gore_belching_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "gore_belching_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class head_leads_the_tail_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "head_leads_the_tail_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class humble_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "humble_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class humble_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "humble_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class humble_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "humble_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


class hurl extends BaseCard {
  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    if(DelimStringContains($additionalCosts, "PAY1")) {
      ThrowDaggerTargeting($this->controller, $this->cardID, false, false);
      Await($this->controller, "AddTrigger", lastResultName:"target", cardID:$this->cardID, additional:"ATTACKTRIGGER", final:true);
    }
    return "";
  }

  function ProcessAttackTrigger($target, $uniqueID) {
    ThrowWeapon("Dagger", $this->cardID, target:$target);
  }

  function PayAdditionalCosts($from, $index = '-') {
    global $CS_AdditionalCosts;
    AddDecisionQueue("SETDQCONTEXT", $this->controller, "Choose how much to pay for " . CardLink($this->cardID));
    AddPayPrompt("BUTTONINPUT", $this->controller, "0,1");
    AddDecisionQueue("PAYRESOURCES", $this->controller, "<-", 1);
    AddDecisionQueue("LESSTHANPASS", $this->controller, "1", 1);
    AddDecisionQueue("APPENDCLASSSTATE", $this->controller, $CS_AdditionalCosts . "-PAY1", 1);
    AddDecisionQueue("WRITELOG", $this->controller, "Paid extra resource to throw a dagger", 1);
  }
}

class hurl_red extends Card {
  function __construct($controller) {
    $this->cardID = "hurl_red";
    $this->controller = $controller;
    $this->baseCard = new hurl($this->cardID, $this->controller);
  }
}

class hurl_yellow extends Card {
  function __construct($controller) {
    $this->cardID = "hurl_yellow";
    $this->controller = $controller;
    $this->baseCard = new hurl($this->cardID, $this->controller);
  }
}

class hurl_blue extends Card {
  function __construct($controller) {
    $this->cardID = "hurl_blue";
    $this->controller = $controller;
    $this->baseCard = new hurl($this->cardID, $this->controller);
  }
}


// class inertia extends Card {

//   function __construct($controller) {
//     $this->cardID = "inertia";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class inertia_trap_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "inertia_trap_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class infect_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "infect_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class infect_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "infect_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class infect_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "infect_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class infecting_shot_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "infecting_shot_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class infecting_shot_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "infecting_shot_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class infecting_shot_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "infecting_shot_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class infectious_host_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "infectious_host_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class infectious_host_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "infectious_host_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class infectious_host_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "infectious_host_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class infiltrate_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "infiltrate_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class isolate_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "isolate_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class isolate_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "isolate_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class isolate_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "isolate_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class knives_out_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "knives_out_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class lace_with_bloodrot_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "lace_with_bloodrot_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class lace_with_frailty_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "lace_with_frailty_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class lace_with_inertia_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "lace_with_inertia_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class looking_for_a_scrap_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "looking_for_a_scrap_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class looking_for_a_scrap_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "looking_for_a_scrap_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class looking_for_a_scrap_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "looking_for_a_scrap_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class malign_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "malign_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class malign_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "malign_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class malign_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "malign_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class mask_of_malicious_manifestations extends Card {

//   function __construct($controller) {
//     $this->cardID = "mask_of_malicious_manifestations";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class mask_of_many_faces extends Card {

//   function __construct($controller) {
//     $this->cardID = "mask_of_many_faces";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class mask_of_shifting_perspectives extends Card {

//   function __construct($controller) {
//     $this->cardID = "mask_of_shifting_perspectives";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class melting_point_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "melting_point_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class murkmire_grapnel_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "murkmire_grapnel_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class murkmire_grapnel_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "murkmire_grapnel_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class murkmire_grapnel_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "murkmire_grapnel_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class nerve_scalpel extends Card {

//   function __construct($controller) {
//     $this->cardID = "nerve_scalpel";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class one_two_punch_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "one_two_punch_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class one_two_punch_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "one_two_punch_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class one_two_punch_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "one_two_punch_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class orbitoclast extends Card {

//   function __construct($controller) {
//     $this->cardID = "orbitoclast";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class peace_of_mind_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "peace_of_mind_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class peace_of_mind_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "peace_of_mind_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class peace_of_mind_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "peace_of_mind_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class pendulum_trap_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "pendulum_trap_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class plague_hive_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "plague_hive_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class plunge_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "plunge_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class plunge_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "plunge_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class plunge_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "plunge_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


class premeditate_red extends Card {

  function __construct($controller) {
    $this->cardID = "premeditate_red";
    $this->controller = $controller;
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    AddCurrentTurnEffect("$this->cardID-1", $this->controller);
    AddCurrentTurnEffect("$this->cardID-2", $this->controller);
    return "";
  }

  function CombatEffectActive($parameter = '-', $defendingCard = '', $flicked = false) {
    global $CombatChain;
    $attackID = $CombatChain->AttackCard()->ID();
    if ($parameter === "1") return CardType($attackID) == "AA";
    else if ($parameter === "2") return CardType($attackID) == "AA" && AttackPlayedFrom() == "ARS";
    else return false;
  }

  function EffectPowerModifier($param, $attached = false) {
    return $param == "2" ? 3 : 0;
  }

  function IsCombatEffectPersistent($mode) {
    return $mode == "1";
  }

  function AddEffectHitTrigger($source = '-', $fromCombat = true, $target = '-', $parameter = '-', $check = false) {
    if (($source == "-" || TypeContains($source, "AA")) && $parameter == "$this->cardID-1")
      return HeroHitTrigger($this->controller, $this->cardID, $check, true);
    else
      return false;
  }

  function EffectHitEffect($from, $source = '-', $effectSource = '-', $param = '-', $mode = '-', $target = '-') {
    global $CurrentTurnEffects;
    PlayAura("ponder", $this->controller);
    $Effect = $CurrentTurnEffects->FindEffect("$this->cardID-1");
    $Effect->Remove();
    return 1;
  }
}


// class prowl_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "prowl_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class prowl_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "prowl_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class prowl_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "prowl_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class quiver_of_abyssal_depths extends Card {

//   function __construct($controller) {
//     $this->cardID = "quiver_of_abyssal_depths";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class quiver_of_rustling_leaves extends Card {

//   function __construct($controller) {
//     $this->cardID = "quiver_of_rustling_leaves";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }

class razors_edge extends BaseCard {
  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    $obj = MZIndexToObject($this->controller, $target);
    if (HasStealth($obj->ID()))
      AddEffectToAttack($this->controller, $this->cardID, $target, true);
    return "";
  }

  private
  function GetTargets() {
    $attacks = TargetAttack($this->controller);
    $targets = [];
    foreach ($attacks as $attack) {
      $obj = MZIndexToObject($this->controller, $attack);
      if (HasStealth($obj->ID()) && TypeContains($obj->ID(), "AA"))
        $targets[] = $attack;
    }
    return implode(",", $targets);
  }

  function PayAdditionalCosts($from, $index = '-') {
    $targets = $this->GetTargets();
    SetTargetsChoices($this->controller, $this->cardID, $targets);
  }

  function IsPlayRestricted(&$restriction, $from = '', $index = -1, $resolutionCheck = false) {
    $targets = $this->GetTargets();
    return $targets == "";
  }

  function CombatEffectActive($parameter = '-', $defendingCard = '', $flicked = false) {
    return true;
  }

  function EffectPowerModifier($param, $attached = false) {
    return ByColor($this->cardID, 3, 2, 1);;
  }
}

class razors_edge_red extends Card {
  function __construct($controller) {
    $this->cardID = "razors_edge_red";
    $this->controller = $controller;
    $this->baseCard = new razors_edge($this->cardID, $this->controller);
  }
}

class razors_edge_yellow extends Card {
  function __construct($controller) {
    $this->cardID = "razors_edge_yellow";
    $this->controller = $controller;
    $this->baseCard = new razors_edge($this->cardID, $this->controller);
  }
}

class razors_edge_blue extends Card {
  function __construct($controller) {
    $this->cardID = "razors_edge_blue";
    $this->controller = $controller;
    $this->baseCard = new razors_edge($this->cardID, $this->controller);
  }
}


// class recoil_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "recoil_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class recoil_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "recoil_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class recoil_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "recoil_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class redback_shroud extends Card {

//   function __construct($controller) {
//     $this->cardID = "redback_shroud";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class riptide extends Card {

//   function __construct($controller) {
//     $this->cardID = "riptide";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class riptide_lurker_of_the_deep extends Card {

//   function __construct($controller) {
//     $this->cardID = "riptide_lurker_of_the_deep";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class scale_peeler extends Card {

//   function __construct($controller) {
//     $this->cardID = "scale_peeler";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class scout_the_periphery_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "scout_the_periphery_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class scout_the_periphery_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "scout_the_periphery_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class scout_the_periphery_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "scout_the_periphery_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class sedate_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "sedate_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class sedate_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "sedate_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class sedate_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "sedate_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class sedation_shot_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "sedation_shot_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class sedation_shot_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "sedation_shot_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class sedation_shot_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "sedation_shot_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class seekers_gilet extends Card {

//   function __construct($controller) {
//     $this->cardID = "seekers_gilet";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class seekers_hood extends Card {

//   function __construct($controller) {
//     $this->cardID = "seekers_hood";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class seekers_leggings extends Card {

//   function __construct($controller) {
//     $this->cardID = "seekers_leggings";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class seekers_mitts extends Card {

//   function __construct($controller) {
//     $this->cardID = "seekers_mitts";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


class shake_down_red extends Card {

  function __construct($controller) {
    $this->cardID = "shake_down_red";
    $this->controller = $controller;
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    return "";
  }

  function AddOnHitTrigger($uniqueID, $source, $targetPlayer, $check) {
    if (NumAttackReactionsPlayed() > 0)
      return HeroHitTrigger($this->controller, $this->cardID, $check);
    return false;
  }

  function HitEffect($cardID, $from = '-', $uniqueID = -1, $target = '-') {
    global $defPlayer;
    AddDecisionQueue("SETDQCONTEXT", $this->controller, "Choose a color", 1);
    AddDecisionQueue("BUTTONINPUT", $this->controller, "Red,Yellow,Blue", 1);
    AddDecisionQueue("SETDQVAR", $this->controller, "0", 1);
    AddDecisionQueue("WRITELOG", $this->controller, "Main player chose: {0}", 1);
    AddDecisionQueue("FINDINDICES", $defPlayer, "HAND");
    AddDecisionQueue("REVEALHANDCARDS", $defPlayer, "-", 1);
    AddDecisionQueue("MULTIZONEINDICES", $this->controller, "THEIRHAND:pitch={0}", 1);
    AddDecisionQueue("CHOOSEMULTIZONE", $this->controller, "<-", 1);
    AddDecisionQueue("MZBANISH", $this->controller, "HAND,-,$this->controller", 1);
    AddDecisionQueue("MZREMOVE", $this->controller, "-", 1);
  }
}


// class short_and_sharp_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "short_and_sharp_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class short_and_sharp_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "short_and_sharp_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class short_and_sharp_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "short_and_sharp_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class silken_gi extends Card {

//   function __construct($controller) {
//     $this->cardID = "silken_gi";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class silverwind_shuriken_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "silverwind_shuriken_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class skybound_shot_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "skybound_shot_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class skybound_shot_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "skybound_shot_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class skybound_shot_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "skybound_shot_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class sneak_attack_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "sneak_attack_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class sneak_attack_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "sneak_attack_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class sneak_attack_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "sneak_attack_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class spike_pit_trap_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "spike_pit_trap_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }

class spike_with extends BaseCard {
  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    $obj = MZIndexToObject($this->controller, $target);
    if (HasStealth($obj->ID()))
      AddEffectToAttack($this->controller, $this->cardID, $target, true);
    return "";
  }

  private
  function GetTargets() {
    $attacks = TargetAttack($this->controller);
    $targets = [];
    foreach ($attacks as $attack) {
      $obj = MZIndexToObject($this->controller, $attack);
      if (HasStealth($obj->ID()) && TypeContains($obj->ID(), "AA"))
        $targets[] = $attack;
    }
    return implode(",", $targets);
  }

  function PayAdditionalCosts($from, $index = '-') {
    $targets = $this->GetTargets();
    SetTargetsChoices($this->controller, $this->cardID, $targets);
  }

  function IsPlayRestricted(&$restriction, $from = '', $index = -1, $resolutionCheck = false) {
    $targets = $this->GetTargets();
    return $targets == "";
  }

  function CombatEffectActive($parameter = '-', $defendingCard = '', $flicked = false) {
    return true;
  }

  function EffectPowerModifier($param, $attached = false) {
    return 3;
  }

  function AddEffectHitTrigger($source = '-', $fromCombat = true, $target = '-', $parameter = '-', $check = false) {
    global $EffectContext;
    return HeroHitTrigger($this->controller, $this->cardID, $check, true, target:$target, sourceUID:$EffectContext);
  }

  function EffectHitEffect($from, $source = '-', $effectSource = '-', $param = '-', $mode = '-', $target = '-') {
    global $defPlayer;
    $disease = match($this->cardID) {
      "spike_with_bloodrot_red" => "bloodrot_pox",
      "spike_with_frailty_red" => "frailty",
      "spike_with_inertia_red" => "inertia"
    };
    $target = $target == "HERO" ? $defPlayer : $target;
    PlayAura($disease, $target, effectController:$this->controller, effectSource:$source, effectAgent:$this->controller);
  }
}

class spike_with_bloodrot_red extends Card {
  function __construct($controller) {
    $this->cardID = "spike_with_bloodrot_red";
    $this->controller = $controller;
    $this->baseCard = new spike_with($this->cardID, $this->controller);
  }
}


class spike_with_frailty_red extends Card {
  function __construct($controller) {
    $this->cardID = "spike_with_frailty_red";
    $this->controller = $controller;
    $this->baseCard = new spike_with($this->cardID, $this->controller);
  }
}


class spike_with_inertia_red extends Card {
  function __construct($controller) {
    $this->cardID = "spike_with_inertia_red";
    $this->controller = $controller;
    $this->baseCard = new spike_with($this->cardID, $this->controller);
  }
}


// class spinning_wheel_kick_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "spinning_wheel_kick_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class spinning_wheel_kick_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "spinning_wheel_kick_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class spinning_wheel_kick_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "spinning_wheel_kick_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class spire_sniping_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "spire_sniping_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class spire_sniping_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "spire_sniping_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class spire_sniping_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "spire_sniping_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class spreading_plague_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "spreading_plague_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class spring_load_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "spring_load_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class spring_load_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "spring_load_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class spring_load_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "spring_load_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class stab_wound_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "stab_wound_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


class tarpit_trap_yellow extends Card {
  function __construct($controller) {
    $this->cardID = "tarpit_trap_yellow";
    $this->controller = $controller;
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    return "";
  }

  function SpecificLogic() {
    SearchCurrentTurnEffects($this->cardID, $this->controller, true);
  }

  function OnDefenseReactionResolveEffects($from, $blockedFromHand) {
    if (DoesAttackHaveGoAgain()) AddLayer("TRIGGER", $this->controller, $this->cardID);
  }

  function ProcessTrigger($uniqueID, $target = '-', $additionalCosts = '-', $from = '-') {
    AddCurrentTurnEffect($this->cardID, $this->controller);
  }
}


// class threadbare_tunic extends Card {

//   function __construct($controller) {
//     $this->cardID = "threadbare_tunic";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class toxic_tips extends Card {

//   function __construct($controller) {
//     $this->cardID = "toxic_tips";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class toxicity_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "toxicity_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class toxicity_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "toxicity_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class toxicity_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "toxicity_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class trench_of_sunken_treasure extends Card {

//   function __construct($controller) {
//     $this->cardID = "trench_of_sunken_treasure";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class uzuri extends Card {

//   function __construct($controller) {
//     $this->cardID = "uzuri";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class uzuri_switchblade extends Card {

//   function __construct($controller) {
//     $this->cardID = "uzuri_switchblade";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class vambrace_of_determination extends Card {

//   function __construct($controller) {
//     $this->cardID = "vambrace_of_determination";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class virulent_touch_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "virulent_touch_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class virulent_touch_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "virulent_touch_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class virulent_touch_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "virulent_touch_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


class visit_the_floating_dojo_blue extends Card {

  function __construct($controller) {
    $this->cardID = "visit_the_floating_dojo_blue";
    $this->controller = $controller;
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    AddDecisionQueue("MULTIZONEINDICES", $this->controller, "MYDISCARD:isSameName=surging_strike_red");
    AddDecisionQueue("SETDQCONTEXT", $this->controller, "Choose a Surging Strike from your graveyard");
    AddDecisionQueue("CHOOSEMULTIZONE", $this->controller, "<-", 1);
    AddDecisionQueue("MZREMOVE", $this->controller, "-", 1);
    AddDecisionQueue("WRITELOGCARDLINK", $this->controller, "<-", 1);
    AddDecisionQueue("SETDQVAR", $this->controller, "0", 1);
    AddDecisionQueue("BUTTONINPUT", $this->controller, "Top,Bottom", 1);
    AddDecisionQueue("PREPENDLASTRESULT", $this->controller, "{0},", 1);
    AddDecisionQueue("ADDTOPORBOT", $this->controller, "-", 1);
    AddDecisionQueue("MULTIZONEINDICES", $this->controller, "MYDISCARD:comboOnly=true");
    AddDecisionQueue("SETDQCONTEXT", $this->controller, "Choose a Combo card from your graveyard");
    AddDecisionQueue("CHOOSEMULTIZONE", $this->controller, "<-", 1);
    AddDecisionQueue("MZREMOVE", $this->controller, "-", 1);
    AddDecisionQueue("WRITELOGCARDLINK", $this->controller, "<-", 1);
    AddDecisionQueue("SETDQVAR", $this->controller, "0", 1);
    AddDecisionQueue("BUTTONINPUT", $this->controller, "Top,Bottom", 1);
    AddDecisionQueue("PREPENDLASTRESULT", $this->controller, "{0},", 1);
    AddDecisionQueue("ADDTOPORBOT", $this->controller, "-", 1);
    return "";
  }
}


// class wander_with_purpose_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "wander_with_purpose_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class wayfinders_crest extends Card {

//   function __construct($controller) {
//     $this->cardID = "wayfinders_crest";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class widowmaker_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "widowmaker_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class widowmaker_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "widowmaker_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class widowmaker_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "widowmaker_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class wither_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "wither_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class wither_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "wither_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class wither_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "wither_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class withering_shot_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "withering_shot_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class withering_shot_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "withering_shot_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class withering_shot_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "withering_shot_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class wreck_havoc_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "wreck_havoc_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class wreck_havoc_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "wreck_havoc_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class wreck_havoc_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "wreck_havoc_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


?>