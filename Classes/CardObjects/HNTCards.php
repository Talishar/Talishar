<?php

// class affirm_loyalty_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "affirm_loyalty_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class agility_stance_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "agility_stance_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class anaphylactic_shock_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "anaphylactic_shock_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


class arakni_5lp3d_7hru_7h3_cr4x extends Card {

	function __construct($controller) {
		$this->cardID = "arakni_5lp3d_7hru_7h3_cr4x";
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

	function DefPermanentGivesAttackGoAgain($attackID) {
		global $mainPlayer, $CS_NumStealthAttacks;
		$isFirstStealthAttack = HasStealth($attackID) && GetClassState($mainPlayer, $CS_NumStealthAttacks) == 1;
		return $isFirstStealthAttack;
	}
}


// class arakni_black_widow extends Card {

//   function __construct($controller) {
//     $this->cardID = "arakni_black_widow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class arakni_funnel_web extends Card {

//   function __construct($controller) {
//     $this->cardID = "arakni_funnel_web";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class arakni_marionette extends Card {

//   function __construct($controller) {
//     $this->cardID = "arakni_marionette";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class arakni_orb_weaver extends Card {

//   function __construct($controller) {
//     $this->cardID = "arakni_orb_weaver";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class arakni_redback extends Card {

//   function __construct($controller) {
//     $this->cardID = "arakni_redback";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class arakni_tarantula extends Card {

//   function __construct($controller) {
//     $this->cardID = "arakni_tarantula";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class arakni_trap_door extends Card {

//   function __construct($controller) {
//     $this->cardID = "arakni_trap_door";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class arakni_web_of_deceit extends Card {

//   function __construct($controller) {
//     $this->cardID = "arakni_web_of_deceit";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class art_of_the_dragon_blood_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "art_of_the_dragon_blood_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


class art_of_the_dragon_claw_red extends Card {
	function __construct($controller) {
		$this->cardID = "art_of_the_dragon_claw_red";
		$this->controller = $controller;
    }

	function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
		if(TalentContains($this->cardID, "DRACONIC", $this->controller)) {
			AddCurrentTurnEffect($this->cardID, $this->controller);
		}
		return "";
	}

	function AddEffectHitTrigger($source = '-', $fromCombat = true, $target = '-', $parameter = '-', $check = false) {
		return HeroHitTrigger($this->controller, $this->cardID, $check, true);
	}

	function EffectHitEffect($from, $source = '-', $effectSource = '-', $param = '-', $mode = '-', $target = '-') {
		global $defPlayer;
		DestroyArsenal($defPlayer, effectController:$this->controller);
	}

	function CombatEffectActive($parameter = '-', $defendingCard = '', $flicked = false) {
		return true;
	}
}


class art_of_the_dragon_fire_red extends Card {
	function __construct($controller) {
		$this->cardID = "art_of_the_dragon_fire_red";
		$this->controller = $controller;
    }

	function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
		global $CombatChain;
		if(TalentContains($this->cardID, "DRACONIC", $this->controller)) {
			$AttackCard = $CombatChain->AttackCard();
			SetArcaneTarget($this->controller, $this->cardID, "any");
			//need to specify unique id here to make sure oasis respite works
			Await($this->controller, "AddTrigger", lastResultName:"target", cardID:$this->cardID, uniqueID:$AttackCard->UniqueID(), additional:"ATTACKTRIGGER", final:true);
		}
		return "";
	}

	function ProcessAttackTrigger($target, $uniqueID) {
		AddDecisionQueue("PASSPARAMETER", $this->controller, CleanTargetToIndex($this->controller, $target));
		AddDecisionQueue("MZDAMAGE", $this->controller, "2,DAMAGE,$this->cardID", 1);
	}
}


class art_of_the_dragon_scale_red extends Card {

	function __construct($controller) {
		$this->cardID = "art_of_the_dragon_scale_red";
		$this->controller = $controller;
    }

	function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
		if(TalentContains($this->cardID, "DRACONIC", $this->controller)) {
			AddCurrentTurnEffect($this->cardID, $this->controller);
		}
		return "";
	}

	function AddEffectHitTrigger($source = '-', $fromCombat = true, $target = '-', $parameter = '-', $check = false) {
		return HeroHitTrigger($this->controller, $this->cardID, $check, true);
	}

	function EffectHitEffect($from, $source = '-', $effectSource = '-', $param = '-', $mode = '-', $target = '-') {
		Await($this->controller, "MultiZoneIndices", search:"THEIRCHAR:type=E", subsequent:0);
		Await($this->controller, "ChooseMultiZone", may:true, context:"Add a -1 counter to an equipment (or pass)");
		Await($this->controller, $this->cardID);
	}

	function SpecificLogic() {
		global $dqVars;
		$Object = MZIndexToObject($this->controller, $dqVars["MZIndex"] ?? "-");
		if ($Object != "") {
			$Object->AddDefCounters(-1);
			$baseDef = ModifiedBlockValue($Object->CardID(), $Object->PlayerID(), "EQUIP", "", $Object->UniqueID());
			if ($baseDef != -1 && $baseDef + $Object->NumDefCounters() <= 0)
              $Object->Destroy();
		}
	}

	function CombatEffectActive($parameter = '-', $defendingCard = '', $flicked = false) {
		return true;
	}
}


class bite extends BaseCard {
  	function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
		if (IsHeroAttackTarget()) {
			ThrowDaggerTargeting($this->controller, $this->cardID, true, false);
			Await($this->controller, "AddTrigger", lastResultName:"target", cardID:$this->cardID, additional:"ATTACKTRIGGER", final:true);
		}
		return "";
	}

	function ProcessAttackTrigger($target, $uniqueID) {
		ThrowWeapon("Dagger", $this->cardID, target:$target);
	}
}

class bite_red extends Card {
	function __construct($controller) {
		$this->cardID = "bite_red";
		$this->controller = $controller;
		$this->baseCard = new bite($this->cardID, $this->controller);
	}
}

class bite_yellow extends Card {
	function __construct($controller) {
		$this->cardID = "bite_yellow";
		$this->controller = $controller;
		$this->baseCard = new bite($this->cardID, $this->controller);
	}
}

class bite_blue extends Card {
	function __construct($controller) {
		$this->cardID = "bite_blue";
		$this->controller = $controller;
		$this->baseCard = new bite($this->cardID, $this->controller);
	}
}


// class blade_beckoner_boots extends Card {

//   function __construct($controller) {
//     $this->cardID = "blade_beckoner_boots";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class blade_beckoner_gauntlets extends Card {

//   function __construct($controller) {
//     $this->cardID = "blade_beckoner_gauntlets";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class blade_beckoner_helm extends Card {

//   function __construct($controller) {
//     $this->cardID = "blade_beckoner_helm";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class blade_beckoner_plating extends Card {

//   function __construct($controller) {
//     $this->cardID = "blade_beckoner_plating";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class blessing_of_vynserakai_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "blessing_of_vynserakai_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class blistering_blade_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "blistering_blade_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class blood_drop_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "blood_drop_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class blood_line_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "blood_line_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class blood_runs_deep_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "blood_runs_deep_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class blood_splattered_vest extends Card {

//   function __construct($controller) {
//     $this->cardID = "blood_splattered_vest";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class brothers_of_flame_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "brothers_of_flame_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class bubble_to_the_surface_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "bubble_to_the_surface_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class bunker_beard extends Card {

//   function __construct($controller) {
//     $this->cardID = "bunker_beard";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


class burning_blade_dance_red extends Card {
	function __construct($controller) {
		$this->cardID = "burning_blade_dance_red";
		$this->controller = $controller;
    }

	function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
		return "";
	}

	function AddOnHitTrigger($uniqueID, $source, $targetPlayer, $check) {
		if (IsHeroAttackTarget() && NumDraconicChainLinks() > 1) {
			if (!$check) {
				ThrowDaggerTargeting($this->controller, $this->cardID, true, false);
				Await($this->controller, "AddTrigger", lastResultName:"target", cardID:$this->cardID, additional:"ONHITEFFECT", final:true);
			}
			return true;
		}
		return false;
	}

	function HitEffect($cardID, $from = '-', $uniqueID = -1, $target = '-') {
		ThrowWeapon("Dagger", $this->cardID, target:$target);
	}

	function DoesAttackHaveGoAgain() {
		return NumDraconicChainLinks() > 1;
	}
}


// class calming_breeze_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "calming_breeze_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class chain_reaction_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "chain_reaction_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class cindra extends Card {

//   function __construct($controller) {
//     $this->cardID = "cindra";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class cindra_dracai_of_retribution extends Card {

//   function __construct($controller) {
//     $this->cardID = "cindra_dracai_of_retribution";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class coat_of_allegiance extends Card {

//   function __construct($controller) {
//     $this->cardID = "coat_of_allegiance";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class compounding_anger_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "compounding_anger_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class cull_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "cull_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class cut_deep_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "cut_deep_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class cut_deep_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "cut_deep_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class cut_deep_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "cut_deep_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class cut_through_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "cut_through_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class cut_through_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "cut_through_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class cut_through_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "cut_through_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class cut_from_the_same_cloth_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "cut_from_the_same_cloth_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class cut_from_the_same_cloth_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "cut_from_the_same_cloth_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class cut_from_the_same_cloth_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "cut_from_the_same_cloth_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


class danger_digits extends Card {
	function __construct($controller) {
		$this->cardID = "danger_digits";
		$this->controller = $controller;
    }

	function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
		ThrowWeapon("Dagger", $this->cardID, target:$target);
		return "";
	}

	function PayAdditionalCosts($from, $index = '-') {
		ThrowDaggerTargeting($this->controller, $this->cardID);
		$CharacterCard = new CharacterCard($index, $this->controller);
		$CharacterCard->Destroy();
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


// class defang_the_dragon_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "defang_the_dragon_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class demonstrate_devotion_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "demonstrate_devotion_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class den_of_the_spider_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "den_of_the_spider_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class devotion_never_dies_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "devotion_never_dies_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }

class diced extends BaseCard {
	function PlayAbility($i) {
		AddCurrentTurnEffect("$this->cardID-1", $this->controller);
		AddCurrentTurnEffectNextAttack("$this->cardID-$i", $this->controller);
	}
}

class diced_red extends Card {

	function __construct($controller) {
		$this->cardID = "diced_red";
		$this->controller = $controller;
		$this->baseCard = new diced($this->cardID, $this->controller);
	}

	function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
		$this->baseCard->PlayAbility(3);
		return "";
	}

	function IsPlayRestricted(&$restriction, $from = '', $index = -1, $resolutionCheck = false) {
		global $CombatChain;
		if (!$CombatChain->HasCurrentLink()) return true;
		return CardSubType($CombatChain->AttackCard()->ID()) != "Dagger";
	}

	function EffectPowerModifier($param, $attached = false) {
		if (is_numeric($param)) return intval($param);
		else return 0;
	}

	function CombatEffectActive($parameter = '-', $defendingCard = '', $flicked = false) {
		global $CombatChain;
		$attackCard = $CombatChain->AttackCard()->ID();
		return SubtypeContains($attackCard, "Dagger", $this->controller);
	}
}


class diced_yellow extends Card {

	function __construct($controller) {
		$this->cardID = "diced_yellow";
		$this->controller = $controller;
		$this->baseCard = new diced($this->cardID, $this->controller);
	}

  	function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
		$this->baseCard->PlayAbility(2);
		return "";
	}

	function IsPlayRestricted(&$restriction, $from = '', $index = -1, $resolutionCheck = false) {
		global $CombatChain;
		if (!$CombatChain->HasCurrentLink()) return true;
		return CardSubType($CombatChain->AttackCard()->ID()) != "Dagger";
	}

	function EffectPowerModifier($param, $attached = false) {
		if (is_numeric($param)) return intval($param);
		else return 0;
	}

	function CombatEffectActive($parameter = '-', $defendingCard = '', $flicked = false) {
		global $CombatChain;
		$attackCard = $CombatChain->AttackCard()->ID();
		return SubtypeContains($attackCard, "Dagger", $this->controller);
	}
}


class diced_blue extends Card {

	function __construct($controller) {
		$this->cardID = "diced_blue";
		$this->controller = $controller;
		$this->baseCard = new diced($this->cardID, $this->controller);
	}

  	function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
		$this->baseCard->PlayAbility(1);
		return "";
	}

	function IsPlayRestricted(&$restriction, $from = '', $index = -1, $resolutionCheck = false) {
		global $CombatChain;
		if (!$CombatChain->HasCurrentLink()) return true;
		return CardSubType($CombatChain->AttackCard()->ID()) != "Dagger";
	}

	function EffectPowerModifier($param, $attached = false) {
		if (is_numeric($param)) return intval($param);
		else return 0;
	}

	function CombatEffectActive($parameter = '-', $defendingCard = '', $flicked = false) {
		global $CombatChain;
		$attackCard = $CombatChain->AttackCard()->ID();
		return SubtypeContains($attackCard, "Dagger", $this->controller);
	}
}


// class display_loyalty_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "display_loyalty_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class douse_in_runeblood_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "douse_in_runeblood_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class dragon_power_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "dragon_power_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class dragon_power_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "dragon_power_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class dragon_power_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "dragon_power_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class dragonscaler_flight_path extends Card {

//   function __construct($controller) {
//     $this->cardID = "dragonscaler_flight_path";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class drop_of_dragon_blood_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "drop_of_dragon_blood_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class dual_threat_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "dual_threat_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class dynastic_dedication_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "dynastic_dedication_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class enchanted_quiver extends Card {

//   function __construct($controller) {
//     $this->cardID = "enchanted_quiver";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class endear_devotion_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "endear_devotion_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class exposed_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "exposed_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class extinguish_the_flames_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "extinguish_the_flames_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class fang extends Card {

//   function __construct($controller) {
//     $this->cardID = "fang";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class fang_dracai_of_blades extends Card {

//   function __construct($controller) {
//     $this->cardID = "fang_dracai_of_blades";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class fealty extends Card {

//   function __construct($controller) {
//     $this->cardID = "fealty";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class fire_tenet_strike_first_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "fire_tenet_strike_first_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class fire_tenet_strike_first_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "fire_tenet_strike_first_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class fire_tenet_strike_first_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "fire_tenet_strike_first_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class fire_and_brimstone_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "fire_and_brimstone_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class flurry_stance_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "flurry_stance_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class for_the_dracai_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "for_the_dracai_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class for_the_emperor_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "for_the_emperor_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class for_the_realm_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "for_the_realm_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class graphene_chelicera extends Card {

//   function __construct($controller) {
//     $this->cardID = "graphene_chelicera";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class grow_claws_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "grow_claws_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class grow_claws_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "grow_claws_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class grow_claws_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "grow_claws_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class grow_wings_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "grow_wings_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class grow_wings_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "grow_wings_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class grow_wings_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "grow_wings_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class hand_of_vengeance extends Card {

//   function __construct($controller) {
//     $this->cardID = "hand_of_vengeance";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class heart_of_vengeance extends Card {

//   function __construct($controller) {
//     $this->cardID = "heart_of_vengeance";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class hot_on_their_heels_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "hot_on_their_heels_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class hunt_a_killer_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "hunt_a_killer_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class hunt_a_killer_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "hunt_a_killer_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class hunt_a_killer_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "hunt_a_killer_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class hunt_the_hunter_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "hunt_the_hunter_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class hunt_to_the_ends_of_rathe_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "hunt_to_the_ends_of_rathe_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


class hunts_end_red extends Card {

	function __construct($controller) {
		$this->cardID = "hunts_end_red";
		$this->controller = $controller;
	}

  	function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
		AddCurrentTurnEffect($this->cardID, $this->controller);
		return "";
	}

	function IsPlayRestricted(&$restriction, $from = '', $index = -1, $resolutionCheck = false) {
		global $CombatChain;
		if (!$CombatChain->HasCurrentLink()) return true;
		if (CountAura("fealty", $this->controller) < 3) return true;
		$subtype = CardSubType($CombatChain->AttackCard()->ID());
		return $subtype != "Dagger";
	}

	function CombatEffectActive($parameter = '-', $defendingCard = '', $flicked = false) {
		return true;
	}

	function EffectPowerModifier($param, $attached = false) {
		return 4;
	}
}


// class hunted_or_hunter_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "hunted_or_hunter_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class hunters_klaive extends Card {

//   function __construct($controller) {
//     $this->cardID = "hunters_klaive";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class ignite_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "ignite_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class imperial_intent_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "imperial_intent_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class imperial_seal_of_command_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "imperial_seal_of_command_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }

class incision extends BaseCard {
	function IsPlayRestricted() {
		global $CombatChain, $chainLinks;
		if (!$CombatChain->HasCurrentLink()) return true;
		$chainLinksCount = count($chainLinks);
		for ($i = 0; $i < $chainLinksCount; ++$i) {
			if (SubtypeContains($chainLinks[$i][0], "Dagger") && $chainLinks[$i][2] == 1) {
				return false;
			}
		}
		return !DelimStringContains(CardSubType($CombatChain->AttackCard()->ID()), "Dagger");
	}

	function PlayAbility() {
		global $CombatChain;
		if (SubtypeContains($CombatChain->AttackCard()->ID(), "Dagger")) AddCurrentTurnEffect($this->cardID, $this->controller);
	}
}

class incision_red extends Card {

  function __construct($controller) {
    $this->cardID = "incision_red";
    $this->controller = $controller;
		$this->baseCard = new incision($this->cardID, $this->controller);
	}

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
		$this->baseCard->PlayAbility();
    return "";
  }

	function IsPlayRestricted(&$restriction, $from = '', $index = -1, $resolutionCheck = false) {
		return $this->baseCard->IsPlayRestricted();
	}

	function EffectPowerModifier($param, $attached = false) {
		return 3;
	}

	function CombatEffectActive($parameter = '-', $defendingCard = '', $flicked = false) {
		return true;
	}
}


class incision_yellow extends Card {

  function __construct($controller) {
    $this->cardID = "incision_yellow";
    $this->controller = $controller;
    $this->baseCard = new incision($this->cardID, $this->controller);
	}

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
		$this->baseCard->PlayAbility();
    return "";
  }

	function IsPlayRestricted(&$restriction, $from = '', $index = -1, $resolutionCheck = false) {
		return $this->baseCard->IsPlayRestricted();
	}

	function EffectPowerModifier($param, $attached = false) {
		return 2;
	}

	function CombatEffectActive($parameter = '-', $defendingCard = '', $flicked = false) {
		return true;
	}
}


class incision_blue extends Card {

	function __construct($controller) {
		$this->cardID = "incision_blue";
		$this->controller = $controller;
		$this->baseCard = new incision($this->cardID, $this->controller);
	}

  	function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
		$this->baseCard->PlayAbility();
		return "";
	}

	function IsPlayRestricted(&$restriction, $from = '', $index = -1, $resolutionCheck = false) {
		return $this->baseCard->IsPlayRestricted();
	}

	function EffectPowerModifier($param, $attached = false) {
		return 1;
	}

	function CombatEffectActive($parameter = '-', $defendingCard = '', $flicked = false) {
		return true;
	}
}


class jagged_edge_red extends Card {

	function __construct($controller) {
		$this->cardID = "jagged_edge_red";
		$this->controller = $controller;
	}

  	function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
		AddCurrentTurnEffect($this->cardID, $this->controller);
		return "";
	}

	function EffectPowerModifier($param, $attached = false) {
		return 3;
	}

	function CombatEffectActive($parameter = '-', $defendingCard = '', $flicked = false) {
		return true;
	}

	function IsPlayRestricted(&$restriction, $from = '', $index = -1, $resolutionCheck = false) {
		global $CombatChain;
		return !$CombatChain->HasCurrentLink() || !TypeContains($CombatChain->AttackCard()->ID(), "W", $this->controller);
	}
}


// class kabuto_of_imperial_authority extends Card {

//   function __construct($controller) {
//     $this->cardID = "kabuto_of_imperial_authority";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class kiss_of_death_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "kiss_of_death_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class knife_through_butter_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "knife_through_butter_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class knife_through_butter_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "knife_through_butter_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class knife_through_butter_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "knife_through_butter_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class kunai_of_retribution extends Card {

//   function __construct($controller) {
//     $this->cardID = "kunai_of_retribution";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class lair_of_the_spider_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "lair_of_the_spider_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class lay_low_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "lay_low_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class leap_frog_gloves extends Card {

//   function __construct($controller) {
//     $this->cardID = "leap_frog_gloves";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class leap_frog_leggings extends Card {

//   function __construct($controller) {
//     $this->cardID = "leap_frog_leggings";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class leap_frog_slime_skin extends Card {

//   function __construct($controller) {
//     $this->cardID = "leap_frog_slime_skin";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class leap_frog_vocal_sac extends Card {

//   function __construct($controller) {
//     $this->cardID = "leap_frog_vocal_sac";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


class long_whisker_loyalty_red extends Card {
	function __construct($controller) {
		$this->cardID = "long_whisker_loyalty_red";
		$this->controller = $controller;
    }

	function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
		$targets = explode(",", $target);
		$modes = explode(",", $additionalCosts);
		for ($i = 0; $i < count($modes); ++$i) {
			switch($modes[$i]) {
				case "Buff_Power":
					if (explode("-", $targets[$i])[0] == "COMBATCHAINLINK")
						AddCurrentTurnEffect("$this->cardID-BUFF", $this->controller);
					break;
				case "Additional_Attack":
					$targetDagger = CleanTargetToObject($this->controller, $targets[$i]);
					if ($targetDagger != "") {
						$targetDagger->AddUse();
						$targetDagger->SetUsed(2);
					}
					break;
				case "Mark":
					$targetDagger = CleanTargetToObject($this->controller, $targets[$i]);
					if ($targetDagger != "")
						AddCurrentTurnEffect("$this->cardID-MARK", $this->controller, uniqueID:$targetDagger->UniqueID());
					break;
				default:
					break;
			}
		}
		return "";
	}

	function EffectPowerModifier($param, $attached = false) {
		return $param == "BUFF" ? 2 : 0;
	}

	function CombatEffectActive($parameter = '-', $defendingCard = '', $flicked = false) {
		return true;
	}

	function IsCombatEffectPersistent($mode) {
		return $mode == "MARK";
	}

	function AddEffectHitTrigger($source = '-', $fromCombat = true, $target = '-', $parameter = '-', $check = false) {
		if ($parameter == "$this->cardID-BUFF") return false;
		return HeroHitTrigger($this->controller, $this->cardID, $check, true);
	}

	function EffectHitEffect($from, $source = '-', $effectSource = '-', $param = '-', $mode = '-', $target = '-') {
		global $defPlayer;
		MarkHero($defPlayer);
		$index = FindCurrentTurnEffectIndex($this->controller, "$this->cardID-MARK");
        if ($index != -1) RemoveCurrentTurnEffect($index);
		return 0;
	}

	function IsPlayRestricted(&$restriction, $from = '', $index = -1, $resolutionCheck = false) {
		global $CombatChain;
		if (!$CombatChain->HasCurrentLink()) return true;
		// This next line is based on my interpretation of the card. It seems to require you to pick all 3 modes
		// if you have 3 draconic chain links, and you can't pick the first mode without a dagger attack
		// this could change with release notes
		if (NumDraconicChainLinks() > 2 && !SubtypeContains($CombatChain->CurrentAttack(), "Dagger", $this->controller)) return true;
		if (NumDraconicChainLinks() > 0) {
			// make sure you have at least one dagger equipped
			$mainCharacter = &GetPlayerCharacter($this->controller);
			$countMainCharacter = count($mainCharacter);
			$characterPieces = CharacterPieces();
			for ($i = 0; $i < $countMainCharacter; $i += $characterPieces) {
				if (SubtypeContains($mainCharacter[$i], "Dagger", $this->controller)) return false;
			}
			return true;
		}
		// you can play it, but it won't do anything
		return false;
	}

	function PayAdditionalCosts($from, $index = '-') {
		global $CombatChain, $CS_AdditionalCosts;
		$modalities = (SubtypeContains($CombatChain->AttackCard()->ID(), "Dagger")) ? "Buff_Power,Additional_Attack,Mark" : "Additional_Attack,Mark";
		$numModes = min(substr_count($modalities, ",") + 1, NumDraconicChainLinks());
		if ($numModes > 0) {
			if ($numModes < 3) {
				AddDecisionQueue("SETDQCONTEXT", $this->controller, $numModes == 1 ? "Choose 1 mode" : "Choose " . $numModes . " modes");
				AddDecisionQueue("MULTICHOOSETEXT", $this->controller, $numModes . "-" . $modalities . "-" . $numModes);
				AddDecisionQueue("SETCLASSSTATE", $this->controller, $CS_AdditionalCosts, 1);
				AddDecisionQueue("SHOWMODES", $this->controller, $this->cardID, 1);
			} else {
				AddDecisionQueue("PASSPARAMETER", $this->controller, $modalities);
				AddDecisionQueue("SETCLASSSTATE", $this->controller, $CS_AdditionalCosts);
				AddDecisionQueue("SHOWMODES", $this->controller, $this->cardID);
			}
			Await($this->controller, $this->cardID, final:true);
		}
	}

	function SpecificLogic() {
		global $dqVars, $Stack;
		$lastResult = $dqVars["LASTRESULT"] ?? "-";
		if ($lastResult != "-") {
			$choices = explode(",", $lastResult);
			foreach ($choices as $choice) {
				switch ($choice) {
					case "Buff_Power":
						$daggerAttacks = TargetDaggerAttack($this->controller);
						SetTargetsChoices($this->controller, $this->cardID, $daggerAttacks, "Target a dagger attack for the buff");
						break;
					case "Additional_Attack":
						$context = "Target a dagger to give an additional attack";
						SetTargets($this->controller, $this->cardID, "MYCHAR:subtype=Dagger", context:$context);
						break;
					case "Mark":
						$context = "Target a dagger to give a on-hit mark";
						SetTargets($this->controller, $this->cardID, "MYCHAR:subtype=Dagger", context:$context);
						break;
					default:
						break;
				}
			}
		}
	}
}


// class loyalty_beyond_the_grave_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "loyalty_beyond_the_grave_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class march_of_loyalty_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "march_of_loyalty_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class mark_of_the_black_widow_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "mark_of_the_black_widow_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class mark_of_the_black_widow_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "mark_of_the_black_widow_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class mark_of_the_black_widow_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "mark_of_the_black_widow_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class mark_of_the_funnel_web_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "mark_of_the_funnel_web_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class mark_of_the_funnel_web_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "mark_of_the_funnel_web_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class mark_of_the_funnel_web_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "mark_of_the_funnel_web_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }

class huntsman_mark extends BaseCard {
	function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
		return "";
	}

	function WeaponPowerModifier($basePower, $from) {
		global $defPlayer;
		if (!IsHeroAttackTarget() || $from != "CC") return $basePower;
		else return CheckMarked($defPlayer) ? $basePower+1 : $basePower;
	}

	function AddOnHitTrigger($uniqueID, $source, $targetPlayer, $check) {
		if (IsHeroAttackTarget() || $targetPlayer != "-") {
			if (!$check) AddLayer("TRIGGER", $this->controller, $this->cardID, $targetPlayer, "ONHITEFFECT", $uniqueID);
			return true;
		}
		return false;
	}

	function HitEffect($cardID, $from = '-', $uniqueID = -1, $target = '-') {
		$context = "if you want to destroy " . CardLink($this->cardID) . " and mark the opponent";
		Await($this->controller, "YesNo", context: $context, subsequent:0);
		Await($this->controller, $this->cardID, target:$target, uniqueID:$uniqueID, final:true);
	}

	function SpecificLogic() {
		global $dqVars;
		$targetPlayer = $dqVars["target"] ?? OtherPlayer($this->controller);
		$uid = $dqVars["uniqueID"] ?? "-";
		$Character = new PlayerCharacter($this->controller);
		$CharacterCard = $Character->FindCardUID($uid);
		if ($CharacterCard->Index() != -1) $CharacterCard->Destroy();
		MarkHero($targetPlayer);
	}

	function AbilityType($index = -1, $from = '-') {
		return "AA";
	}

	function AbilityCost() {
		return 2;
	}
}

class mark_of_the_huntsman extends Card {
	function __construct($controller) {
		$this->cardID = "mark_of_the_huntsman";
		$this->controller = $controller;
		$this->baseCard = new huntsman_mark($this->cardID, $this->controller);
	}
}

class mark_of_the_huntsman_r extends Card {
	function __construct($controller) {
		$this->cardID = "mark_of_the_huntsman_r";
		$this->controller = $controller;
		$this->baseCard = new huntsman_mark($this->cardID, $this->controller);
	}
}


// class mark_the_prey_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "mark_the_prey_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class mark_the_prey_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "mark_the_prey_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class mark_the_prey_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "mark_the_prey_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class mark_with_magma_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "mark_with_magma_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class marked extends Card {

//   function __construct($controller) {
//     $this->cardID = "marked";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class mask_of_deceit extends Card {

//   function __construct($controller) {
//     $this->cardID = "mask_of_deceit";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class misfire_dampener extends Card {

//   function __construct($controller) {
//     $this->cardID = "misfire_dampener";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class nip_at_the_heels_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "nip_at_the_heels_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class null_time_zone_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "null_time_zone_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class oath_of_loyalty_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "oath_of_loyalty_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class obsidian_fire_vein extends Card {

//   function __construct($controller) {
//     $this->cardID = "obsidian_fire_vein";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class orb_weaver_spinneret_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "orb_weaver_spinneret_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class orb_weaver_spinneret_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "orb_weaver_spinneret_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class orb_weaver_spinneret_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "orb_weaver_spinneret_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class outed_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "outed_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


class pain_in_the_backside_red extends Card {

	function __construct($controller) {
		$this->cardID = "pain_in_the_backside_red";
		$this->controller = $controller;
    }

	function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
		return "";
	}
	
	function AddOnHitTrigger($uniqueID, $source, $targetPlayer, $check) {
		if (IsHeroAttackTarget()) {
			if (!$check) {
				ThrowDaggerTargeting($this->controller, $this->cardID, false, false);
				Await($this->controller, "AddTrigger", lastResultName:"target", cardID:$this->cardID, additional:"ONHITEFFECT", final:true);
			}
			return true;
		}
		return false;
	}

	function HitEffect($cardID, $from = '-', $uniqueID = -1, $target = '-') {
		ThrowWeapon("Dagger", $cardID, destroy:false, target:$target);
	}
}


// class path_of_vengeance extends Card {

//   function __construct($controller) {
//     $this->cardID = "path_of_vengeance";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class perforate_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "perforate_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class pick_up_the_point_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "pick_up_the_point_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class pick_up_the_point_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "pick_up_the_point_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class pick_up_the_point_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "pick_up_the_point_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class pledge_fealty_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "pledge_fealty_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class plunge_the_prospect_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "plunge_the_prospect_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class plunge_the_prospect_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "plunge_the_prospect_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class plunge_the_prospect_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "plunge_the_prospect_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class point_of_engagement_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "point_of_engagement_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class point_of_engagement_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "point_of_engagement_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class point_of_engagement_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "point_of_engagement_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class poisoned_blade_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "poisoned_blade_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class poisoned_blade_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "poisoned_blade_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class poisoned_blade_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "poisoned_blade_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class power_stance_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "power_stance_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class proclaim_vengeance_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "proclaim_vengeance_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class provoke_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "provoke_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class prowess_of_agility_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "prowess_of_agility_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class public_bounty_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "public_bounty_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class public_bounty_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "public_bounty_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class public_bounty_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "public_bounty_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class pursue_to_the_edge_of_oblivion_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "pursue_to_the_edge_of_oblivion_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class pursue_to_the_pits_of_despair_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "pursue_to_the_pits_of_despair_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class put_in_context_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "put_in_context_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class quickdodge_flexors extends Card {

//   function __construct($controller) {
//     $this->cardID = "quickdodge_flexors";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


class rake_over_the_coals_red extends Card {

	function __construct($controller) {
		$this->cardID = "rake_over_the_coals_red";
		$this->controller = $controller;
    }

	function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
		AddCurrentTurnEffect($this->cardID, $this->controller);
      	AddCurrentTurnEffect($this->cardID, $this->controller == 1 ? 2 : 1);
		return "";
  	}

	function EffectPowerModifier($param, $attached = false) {
		return 1;
	}

	function IsCombatEffectPersistent($mode) {
		return true;
	}

	function CombatEffectActive($parameter = '-', $defendingCard = '', $flicked = false) {
		global $CombatChain;
		$attackID = $CombatChain->AttackCard()->ID();
		$from = $CombatChain->AttackCard()->From();
		$isDraconic = TalentContains($attackID, "DRACONIC", $this->controller, $from);
		return $isDraconic;
	}
}


// class reapers_call_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "reapers_call_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class reapers_call_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "reapers_call_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class reapers_call_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "reapers_call_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class red_alert_boots extends Card {

//   function __construct($controller) {
//     $this->cardID = "red_alert_boots";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class red_alert_gloves extends Card {

//   function __construct($controller) {
//     $this->cardID = "red_alert_gloves";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class red_alert_vest extends Card {

//   function __construct($controller) {
//     $this->cardID = "red_alert_vest";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class red_alert_visor extends Card {

//   function __construct($controller) {
//     $this->cardID = "red_alert_visor";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class relentless_pursuit_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "relentless_pursuit_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class retrace_the_past_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "retrace_the_past_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class ring_of_roses_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "ring_of_roses_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class roiling_fissure_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "roiling_fissure_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class rotten_remains_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "rotten_remains_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class savor_bloodshed_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "savor_bloodshed_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class scalding_iron_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "scalding_iron_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class scar_tissue_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "scar_tissue_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class scar_tissue_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "scar_tissue_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class scar_tissue_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "scar_tissue_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class schism_of_chaos_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "schism_of_chaos_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class scuttle_the_canal_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "scuttle_the_canal_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class scuttle_the_canal_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "scuttle_the_canal_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class scuttle_the_canal_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "scuttle_the_canal_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class searing_gaze_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "searing_gaze_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class sharpened_senses_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "sharpened_senses_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class shelter_from_the_storm_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "shelter_from_the_storm_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


class silver_talons extends BaseCard {
	function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
		if(TalentContains($this->cardID, "DRACONIC", $this->controller) && IsHeroAttackTarget()) {
			ThrowDaggerTargeting($this->controller, $this->cardID, true, false);
			Await($this->controller, "AddTrigger", lastResultName:"target", cardID:$this->cardID, additional:"ATTACKTRIGGER", final:true);
		}
		return "";
	}

  	function ProcessAttackTrigger($target, $uniqueID) {
		ThrowWeapon("Dagger", $this->cardID, target:$target);
	}
}

class silver_talons_red extends Card {
	function __construct($controller) {
		$this->cardID = "silver_talons_red";
		$this->controller = $controller;
		$this->baseCard = new silver_talons($this->cardID, $this->controller);
	}
}

class silver_talons_yellow extends Card {
	function __construct($controller) {
		$this->cardID = "silver_talons_yellow";
		$this->controller = $controller;
		$this->baseCard = new silver_talons($this->cardID, $this->controller);
	}
}

class silver_talons_blue extends Card {
	function __construct($controller) {
		$this->cardID = "silver_talons_blue";
		$this->controller = $controller;
		$this->baseCard = new silver_talons($this->cardID, $this->controller);
	}
}


// class sisters_of_fire_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "sisters_of_fire_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class sizzling_steel_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "sizzling_steel_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class smoke_out_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "smoke_out_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class sound_the_alarm_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "sound_the_alarm_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class spur_locked_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "spur_locked_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class stabbing_pain_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "stabbing_pain_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class stains_of_the_redback_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "stains_of_the_redback_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class stains_of_the_redback_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "stains_of_the_redback_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class stains_of_the_redback_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "stains_of_the_redback_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class starting_point extends Card {

//   function __construct($controller) {
//     $this->cardID = "starting_point";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class sworn_vengeance_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "sworn_vengeance_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class sworn_vengeance_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "sworn_vengeance_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class sworn_vengeance_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "sworn_vengeance_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class tag_the_target_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "tag_the_target_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class tag_the_target_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "tag_the_target_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class tag_the_target_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "tag_the_target_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class take_up_the_mantle_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "take_up_the_mantle_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class take_a_stab_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "take_a_stab_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class take_a_stab_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "take_a_stab_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class take_a_stab_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "take_a_stab_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class tarantula_toxin_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "tarantula_toxin_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class thick_hide_hunter_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "thick_hide_hunter_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


class throw_dagger_blue extends Card {
	function __construct($controller) {
		$this->cardID = "throw_dagger_blue";
		$this->controller = $controller;
	}
	
	function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
		ThrowWeapon("Dagger", $this->cardID, onHitDraw: true, target:$target);
		return "";
	}

	function IsPlayRestricted(&$restriction, $from = '', $index = -1, $resolutionCheck = false) {
		global $CombatChain;
		$searchResult = ThrowDaggerIndices($this->controller);
		if (!$CombatChain->HasCurrentLink()) return true;
		if ($searchResult == "") return true;
		return false;
	}

	function PayAdditionalCosts($from, $index = '-') {
		ThrowDaggerTargeting($this->controller, $this->cardID);
	}
}

class throw_yourself_at_them extends BaseCard {
  	function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
		if (IsHeroAttackTarget()) {
			ThrowDaggerTargeting($this->controller, $this->cardID, true, false);
			Await($this->controller, "AddTrigger", lastResultName:"target", cardID:$this->cardID, additional:"ATTACKTRIGGER", final:true);
		}
		return "";
	}

	function ProcessAttackTrigger($target, $uniqueID) {
		ThrowWeapon("Dagger", $this->cardID, target:$target);
	}
}

class throw_yourself_at_them_red extends Card {
	function __construct($controller) {
		$this->cardID = "throw_yourself_at_them_red";
		$this->controller = $controller;
		$this->baseCard = new throw_yourself_at_them($this->cardID, $this->controller);
	}
}

class throw_yourself_at_them_yellow extends Card {
	function __construct($controller) {
		$this->cardID = "throw_yourself_at_them_yellow";
		$this->controller = $controller;
		$this->baseCard = new throw_yourself_at_them($this->cardID, $this->controller);
	}
}

class throw_yourself_at_them_blue extends Card {
	function __construct($controller) {
		$this->cardID = "throw_yourself_at_them_blue";
		$this->controller = $controller;
		$this->baseCard = new throw_yourself_at_them($this->cardID, $this->controller);
	}
}


// class tip_off_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "tip_off_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class tip_off_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "tip_off_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class tip_off_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "tip_off_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class to_the_point_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "to_the_point_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class to_the_point_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "to_the_point_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class to_the_point_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "to_the_point_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class tooth_of_the_dragon_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "tooth_of_the_dragon_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class trap_and_release_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "trap_and_release_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class trap_and_release_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "trap_and_release_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class trap_and_release_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "trap_and_release_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class tremorshield_sabatons extends Card {

//   function __construct($controller) {
//     $this->cardID = "tremorshield_sabatons";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class trot_along_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "trot_along_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class twist_and_turn_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "twist_and_turn_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class twist_and_turn_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "twist_and_turn_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class twist_and_turn_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "twist_and_turn_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class two_sides_to_the_blade_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "two_sides_to_the_blade_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


class under_the_trap_door_blue extends Card {
	public $archetype;
	function __construct($controller) {
		$this->cardID = "under_the_trap_door_blue";
		$this->controller = $controller;
		$this->archetype = new windup($this->cardID, $this->controller);
	}

	function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
		return "";
	}

	function ProcessAbility($uniqueID, $target = '-', $additionalCosts = '-', $from = '-') {
		$uid = explode("-", $target)[1] ?? "-";
		$Discard = new Discard($this->controller);
		$TargetCard = $Discard->FindCardUID($uid);
		if ($TargetCard->Index() != -1) {
			$banishInd = $TargetCard->Banish("TT");
			$banishCard = new BanishCard($this->controller, $banishInd);
			AddCurrentTurnEffect($this->cardID, $this->controller, "", $banishCard->UniqueID());
		}
	}

	function CardCost($from = '-',  $base = false) {
		return 0;
	}

	function GetAbilityTypes($index = -1, $from = '-') {
		return $this->archetype->GetAbilityTypes($index, $from);
	}

	private
	function GetTargets() {
		$rv = SearchMultizone($this->controller, "MYDISCARD:subtype=Trap");
		return $rv;
	}

	function GetAbilityNames($index = -1, $from = '-', $foundNullTime = false, $layerCount = 0, $facing = "-", $allNames = false) {
		$names = explode(",", GetEasyAbilityNames($this->cardID, $index, $from));
		if ($this->GetTargets() == "") {
			$rv = [];
			foreach($names as $name)
				if ($name != "Ability") $rv[] = $name;
			return implode(",", $rv);
		}
		else
			return implode(",", $names);
	}

	function GoesOnCombatChain($phase, $from) {
		return $this->archetype->GoesOnCombatChain($phase, $from);
	}

	function CanActivateAsInstant($index = -1, $from = '') {
		return $this->archetype->CanActivateAsInstant($index, $from) && $this->GetTargets() != "";
	}

	function AddPrePitchDecisionQueue($from, $index = -1, $facing="-") {
		$this->archetype->AddPrePitchDecisionQueue($from, $index);
		Await($this->controller, "MultiZoneIndices", search:"MYDISCARD:subtype=Trap");
		Await($this->controller, "ChooseMultiZone", "index", context:"Target a trap in your graveyard");
		Await($this->controller, "SetLayerTarget", layerID:"ABILITY", final:true);
	}
}


// class up_sticks_and_run_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "up_sticks_and_run_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class up_sticks_and_run_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "up_sticks_and_run_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class up_sticks_and_run_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "up_sticks_and_run_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class vow_of_vengeance extends Card {

//   function __construct($controller) {
//     $this->cardID = "vow_of_vengeance";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class war_cry_of_bellona_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "war_cry_of_bellona_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class war_cry_of_themis_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "war_cry_of_themis_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class whittle_from_bone_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "whittle_from_bone_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class whittle_from_bone_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "whittle_from_bone_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class whittle_from_bone_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "whittle_from_bone_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class wrath_of_retribution_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "wrath_of_retribution_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


?>