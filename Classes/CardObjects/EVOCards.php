<?php

// class adaptive_plating extends Card {

//   function __construct($controller) {
//     $this->cardID = "adaptive_plating";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


class already_dead_red extends Card {

	function __construct($controller) {
		$this->cardID = "already_dead_red";
		$this->controller = $controller;
    }

	function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
		return "";
	}

	function AddOnHitTrigger($uniqueID, $source, $targetPlayer, $check) {
		return HeroHitTrigger($this->controller, $this->cardID, $check);
	}

	function HitEffect($cardID, $from = '-', $uniqueID = -1, $target = '-') {
		global $defPlayer, $chainLinks;
		if (IsHeroAttackTarget()) {
			$deck = new Deck($defPlayer);
			if ($deck->Empty()) {
				WriteLog("The opponent deck is already... depleted.");
				return ;
			}
			$deck->BanishTop(banishedBy: $cardID, banisher:$this->controller);
			$choices = GetChainLinkCards($defPlayer, exclCardTypes: "C", asMZInd: true);
			$chainLinkPieces = ChainLinksPieces();
			$chainLinksCount = count($chainLinks);
			for ($i = 0; $i < $chainLinksCount; ++$i) {
				$chainLinksICount = count($chainLinks[$i]);
				for ($j = 0; $j < $chainLinksICount; $j += $chainLinkPieces) {
					if ($chainLinks[$i][$j + 1] == $defPlayer && $chainLinks[$i][$j + 2] == "1") $choices = CombineSearches($choices, "PASTCHAINLINK-$j-$i");
				}
			}
			if ($choices == "") return;
			AddDecisionQueue("PASSPARAMETER", $this->controller, $choices);
			AddDecisionQueue("SETDQCONTEXT", $this->controller, "Choose which card to banish");
			AddDecisionQueue("CHOOSEMULTIZONE", $this->controller, "<-", 1);
			Await($this->controller, $this->cardID, final:true);
		}
	}

	function SpecificLogic() {
		global $dqVars, $defPlayer, $CombatChain, $chainLinks;
		$choice = explode("-", $dqVars["LASTRESULT"] ?? "-");
		if ($choice[0] == "PASTCHAINLINK") {
			$link = intval($choice[2] ?? -1);
			$index = intval($choice[1] ?? -1);
			$cardID = $chainLinks[$link][$index] ?? "-";
			$fromEquip = ($chainLinks[$link][$index + 3] ?? "-") == "EQUIP";
			$originUID = $chainLinks[$link][$index + 8] ?? "-";
		}
		else {
			$index = intval($choice[1] ?? -1);
			$ChainCard = $CombatChain->Card($index);
			$cardID = $ChainCard->ID();
			$fromEquip = $ChainCard->From() == "EQUIP";
			$originUID = $ChainCard->OriginUniqueID();
		}
		if ($cardID == "-" || $cardID == "") return;
		if ($fromEquip) {
			BanishCardForPlayer($cardID, $defPlayer, "CC", "-", $this->cardID, $this->controller);
			$charIndex = FindCharacterIndexUniqueID($defPlayer, $originUID);
			if ($charIndex == -1) $charIndex = FindCharacterIndex($defPlayer, $cardID);
			DestroyCharacter($defPlayer, $charIndex, wasBanished: true);
		}
		else {
			BanishCardForPlayer($cardID, $defPlayer, "CC", "REMOVEGRAVEYARD", $this->cardID, $this->controller);
			if ($choice[0] == "PASTCHAINLINK") $chainLinks[$link][$index + 2] = 0;
			else $CombatChain->Remove($index);
		}
		WriteLog(CardLink($cardID, $cardID) . " was banished.");
	}

	function ContractType($chosenName = '') {
		return "NONACTION";
	}

	function ContractCompleted() {
		PutItemIntoPlayForPlayer("silver", $this->controller, effectSource:$this->cardID);
	}
}


// class annihilator_engine_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "annihilator_engine_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class autosave_script_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "autosave_script_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class backup_protocol_blu_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "backup_protocol_blu_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class backup_protocol_red_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "backup_protocol_red_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class backup_protocol_yel_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "backup_protocol_yel_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


class banksy extends Card {

  function __construct($controller) {
    $this->cardID = "banksy";
    $this->controller = $controller;
  }

  function AbilityType($index = -1, $from = '-') {
    return GetClassState($this->controller, "NumCranked") > 0 ? "AA" : "";
  }

  function AbilityCost() {
    return 1;
  }

  function AddOnHitTrigger($uniqueID, $source, $targetPlayer, $check) {
    global $mainPlayer;
    return AnyHitTrigger($mainPlayer, $this->cardID, $check);
  }

  function HitEffect($cardID, $from = '-', $uniqueID = -1, $target = '-') {
    global $mainPlayer;
    if (IsHeroAttackTarget()) {
      AddDecisionQueue("MULTIZONEINDICES", $mainPlayer, "MYITEMS:hasCrank=true");
      AddDecisionQueue("SETDQCONTEXT", $mainPlayer, "Choose a card with Crank to get a steam counter", 1);
      AddDecisionQueue("CHOOSEMULTIZONE", $mainPlayer, "<-", 1);
      AddDecisionQueue("MZADDCOUNTER", $mainPlayer, "-", 1);
    }
  }

  function LightUpCondition($index) {
    $CharacterCard = new CharacterCard($index, $this->controller);
    $character = &GetPlayerCharacter($this->controller);
    return $CharacterCard->Status() == 2 && GetClassState($this->controller, "NumCranked") > 0
      && !IsFrozenMZ($character, "CHAR", $index, $this->controller);
  }
}


// class big_bertha_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "big_bertha_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class big_bertha_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "big_bertha_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class big_bertha_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "big_bertha_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class big_shot_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "big_shot_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class boom_grenade_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "boom_grenade_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class boom_grenade_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "boom_grenade_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class boom_grenade_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "boom_grenade_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class bull_bar_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "bull_bar_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class bull_bar_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "bull_bar_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class bull_bar_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "bull_bar_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class burn_rubber_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "burn_rubber_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class cognition_field_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "cognition_field_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class cognition_field_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "cognition_field_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class cognition_field_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "cognition_field_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class cogwerx_base_arms extends Card {

//   function __construct($controller) {
//     $this->cardID = "cogwerx_base_arms";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class cogwerx_base_chest extends Card {

//   function __construct($controller) {
//     $this->cardID = "cogwerx_base_chest";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class cogwerx_base_head extends Card {

//   function __construct($controller) {
//     $this->cardID = "cogwerx_base_head";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class cogwerx_base_legs extends Card {

//   function __construct($controller) {
//     $this->cardID = "cogwerx_base_legs";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class contest_the_mindfield_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "contest_the_mindfield_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class dash_io extends Card {

//   function __construct($controller) {
//     $this->cardID = "dash_io";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class dash_database extends Card {

//   function __construct($controller) {
//     $this->cardID = "dash_database";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class data_link_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "data_link_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class data_link_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "data_link_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class data_link_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "data_link_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class demolition_protocol_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "demolition_protocol_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class dissolving_shield_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "dissolving_shield_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class dissolving_shield_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "dissolving_shield_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class dissolving_shield_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "dissolving_shield_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class dive_through_data_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "dive_through_data_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class dive_through_data_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "dive_through_data_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class dive_through_data_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "dive_through_data_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class dumpster_dive_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "dumpster_dive_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class dumpster_dive_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "dumpster_dive_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class dumpster_dive_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "dumpster_dive_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class dust_from_the_chrome_caverns_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "dust_from_the_chrome_caverns_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class emboldened_blade_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "emboldened_blade_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class evo_battery_pack_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "evo_battery_pack_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class evo_buzz_hive_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "evo_buzz_hive_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class evo_charging_rods_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "evo_charging_rods_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class evo_circuit_breaker_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "evo_circuit_breaker_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class evo_cogspitter_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "evo_cogspitter_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class evo_command_center_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "evo_command_center_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class evo_data_mine_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "evo_data_mine_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class evo_engine_room_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "evo_engine_room_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }

class evo_breaker extends BaseCard {
	function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
		return "";
	}

	function SpecialType() {
		return str_contains($this->cardID, "equip") ? "I,E" : "I";
	}

	function DefaultActiveState() {
		return 1;
	}

	function PermanentBoostAbility($index, $banishInd, $owner) {
		$CharacterCard = new CharacterCard($index, $this->controller);
		if ($CharacterCard->IsActive()) AddLayer("TRIGGER", $this->controller, $this->cardID, $CharacterCard->UniqueID());
	}

	function ProcessTrigger($uniqueID, $target = '-', $additionalCosts = '-', $from = '-') {
		$i = SearchCharacterForUniqueID($target, $this->controller);
        if ($i != -1 && EvoHasUnderCard($this->controller, $i)) {
          AddDecisionQueue("YESNO", $this->controller, "banish_a_card_from_under_".CardLink($this->cardID));
          AddDecisionQueue("NOPASS", $this->controller, "-");
		  switch($this->cardID) {
			case "evo_face_breaker_red_equip":
				AddDecisionQueue("ADDCURRENTTURNEFFECT", $this->controller, "$this->cardID-BUFF", 1);
				break;
			case "evo_atom_breaker_red_equip":
				AddDecisionQueue("GAINRESOURCES", $this->controller, 2, 1);
				break;
			case "evo_mach_breaker_red_equip":
				AddDecisionQueue("PLAYAURA", $this->controller, "quicken", 1);
				break;
			case "evo_circuit_breaker_red_equip":
				MZMoveCard($this->controller, "MYBANISH:type=AA", "MYTOPDECK", may: false, isSubsequent: true);
				MZMoveCard($this->controller, "MYBANISH:type=AA", "MYTOPDECK", may: false, isSubsequent: true);
				AddDecisionQueue("SHUFFLEDECK", $this->controller, "-", 1);
				break;
			default:
				break;
		  }
          CharacterChooseSubcard($this->controller, $i, isSubsequent:true);
          AddDecisionQueue("ADDDISCARD", $this->controller, "-", 1);
        }
	}

	function CurrentEffectDamagePrevention($type, $damage, $source, $index, &$remove, $preventable, $amount = false) {
		$Effect = new CurrentEffect($index);
		$effects = explode("-", $Effect->EffectID());
		if (!isset($effects[1]) || $effects[1] != "BUFF") {
			$remove = true;
			return intval($effects[1]);
        }
		return 0;
	}

	function TransformAbility() {
		$searchResult = SearchCharacterForCards($this->cardID . "_equip", $this->controller);
		if ($searchResult != "") {
			$index = intval(explode(",", $searchResult, 2)[0]);
			AddDecisionQueue("PASSPARAMETER", $this->controller, $index);
			AddDecisionQueue("SETDQVAR", $this->controller, "0");
			$maxRepeats = SearchCount(SearchItemsForCardName("Hyper Driver", $this->controller));
			for ($i = 0; $i < $maxRepeats; $i++) {
			AddDecisionQueue("MULTIZONEINDICES", $this->controller, "MYITEMS:isSameName=hyper_driver_red");
			AddDecisionQueue("SETDQCONTEXT", $this->controller, "Choose a Hyper Driver to transform (or pass)", 1);
			AddDecisionQueue("MAYCHOOSEMULTIZONE", $this->controller, "<-", 1);
			AddDecisionQueue("MZREMOVE", $this->controller, "-", 1);
			AddDecisionQueue("SPECIFICCARD", $this->controller, "EVOBREAKER", 1);
			}
			return "Light up the gem under the equipment when you want to use the conditional effect❗";
		}
	}
}

class evo_face_breaker_red extends Card {
	function __construct($controller) {
		$this->cardID = "evo_face_breaker_red";
		$this->controller = $controller;
		$this->baseCard = new evo_breaker($this->cardID, $this->controller);
    }

	function EffectPowerModifier($param, $attached = false) {
		return $param == "BUFF" ? 2 : 0;
	}

	function CombatEffectActive($parameter = '-', $defendingCard = '', $flicked = false) {
		global $combatChainState, $CCS_IsBoosted;
		return $parameter == "BUFF" && $combatChainState[$CCS_IsBoosted];
	}
}

class evo_face_breaker_red_equip extends Card {
	function __construct($controller) {
		$this->cardID = "evo_face_breaker_red_equip";
		$this->controller = $controller;
		$this->baseCard = new evo_breaker($this->cardID, $this->controller);
    }

	function EffectPowerModifier($param, $attached = false) {
		return $param == "BUFF" ? 2 : 0;
	}

	function CombatEffectActive($parameter = '-', $defendingCard = '', $flicked = false) {
		global $combatChainState, $CCS_IsBoosted;
		return $parameter == "BUFF" && $combatChainState[$CCS_IsBoosted];
	}
}

class evo_atom_breaker_red extends Card {
	function __construct($controller) {
		$this->cardID = "evo_atom_breaker_red";
		$this->controller = $controller;
		$this->baseCard = new evo_breaker($this->cardID, $this->controller);
    }
}

class evo_atom_breaker_red_equip extends Card {
	function __construct($controller) {
		$this->cardID = "evo_atom_breaker_red_equip";
		$this->controller = $controller;
		$this->baseCard = new evo_breaker($this->cardID, $this->controller);
    }
}

class evo_mach_breaker_red extends Card {
	function __construct($controller) {
		$this->cardID = "evo_mach_breaker_red";
		$this->controller = $controller;
		$this->baseCard = new evo_breaker($this->cardID, $this->controller);
    }
}

class evo_mach_breaker_red_equip extends Card {
	function __construct($controller) {
		$this->cardID = "evo_mach_breaker_red_equip";
		$this->controller = $controller;
		$this->baseCard = new evo_breaker($this->cardID, $this->controller);
    }
}

class evo_circuit_breaker_red extends Card {
	function __construct($controller) {
		$this->cardID = "evo_circuit_breaker_red";
		$this->controller = $controller;
		$this->baseCard = new evo_breaker($this->cardID, $this->controller);
    }
}

class evo_circuit_breaker_red_equip extends Card {
	function __construct($controller) {
		$this->cardID = "evo_circuit_breaker_red_equip";
		$this->controller = $controller;
		$this->baseCard = new evo_breaker($this->cardID, $this->controller);
    }
}


// class evo_sentry_base_arms_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "evo_sentry_base_arms_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class evo_sentry_base_chest_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "evo_sentry_base_chest_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class evo_sentry_base_head_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "evo_sentry_base_head_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class evo_sentry_base_legs_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "evo_sentry_base_legs_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class evo_smoothbore_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "evo_smoothbore_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class evo_steel_soul_controller_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "evo_steel_soul_controller_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class evo_steel_soul_memory_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "evo_steel_soul_memory_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class evo_steel_soul_processor_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "evo_steel_soul_processor_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class evo_steel_soul_tower_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "evo_steel_soul_tower_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class evo_thruster_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "evo_thruster_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class evo_whizz_bang_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "evo_whizz_bang_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class evo_zip_line_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "evo_zip_line_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class evo_zoom_call_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "evo_zoom_call_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class expedite_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "expedite_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class expedite_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "expedite_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class expedite_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "expedite_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class fabricate_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "fabricate_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class fender_bender_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "fender_bender_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class fender_bender_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "fender_bender_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class fender_bender_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "fender_bender_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class fuel_injector_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "fuel_injector_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class full_tilt_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "full_tilt_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class full_tilt_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "full_tilt_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class full_tilt_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "full_tilt_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class gas_guzzler_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "gas_guzzler_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class gas_guzzler_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "gas_guzzler_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class gas_guzzler_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "gas_guzzler_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class gas_up_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "gas_up_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class gas_up_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "gas_up_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class gas_up_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "gas_up_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class gigawatt_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "gigawatt_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class gigawatt_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "gigawatt_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class gigawatt_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "gigawatt_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class grinding_gears_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "grinding_gears_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class hadron_collider_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "hadron_collider_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class hadron_collider_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "hadron_collider_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class hadron_collider_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "hadron_collider_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class heavy_artillery_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "heavy_artillery_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class heavy_artillery_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "heavy_artillery_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class heavy_artillery_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "heavy_artillery_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class heist_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "heist_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class hydraulic_press_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "hydraulic_press_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class hydraulic_press_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "hydraulic_press_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class hydraulic_press_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "hydraulic_press_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class hyper_driver extends Card {

//   function __construct($controller) {
//     $this->cardID = "hyper_driver";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class hyper_scrapper_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "hyper_scrapper_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class hyper_x3 extends Card {

//   function __construct($controller) {
//     $this->cardID = "hyper_x3";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class infuse_alloy_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "infuse_alloy_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class infuse_alloy_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "infuse_alloy_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class infuse_alloy_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "infuse_alloy_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class infuse_titanium_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "infuse_titanium_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class infuse_titanium_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "infuse_titanium_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class infuse_titanium_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "infuse_titanium_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class intoxicating_shot_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "intoxicating_shot_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class junkyard_dogg_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "junkyard_dogg_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class junkyard_dogg_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "junkyard_dogg_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class junkyard_dogg_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "junkyard_dogg_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class lay_waste_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "lay_waste_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class lay_waste_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "lay_waste_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class lay_waste_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "lay_waste_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class liquid_cooled_mayhem_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "liquid_cooled_mayhem_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class mhz_script_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "mhz_script_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class master_cog_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "master_cog_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


class maxx_the_hype_nitro extends Card {

  function __construct($controller) {
    $this->cardID = "maxx_the_hype_nitro";
    $this->controller = $controller;
  }

  function AbilityType($index = -1, $from = '-') {
    return GetClassState($this->controller, "NumBoosted") > 0 ? "A" : "";
  }

  function AbilityCost() {
    return 2;
  }

  function IsPlayRestricted(&$restriction, $from = '', $index = -1, $resolutionCheck = false) {
    $character = &GetPlayerCharacter($this->controller);
    return $character[5] == 0;
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    $character = &GetPlayerCharacter($this->controller);
    PutItemIntoPlayForPlayer("hyper_driver", $this->controller, 2);
    --$character[5];
    return "";
  }

  function LightUpCondition($index) {
    $CharacterCard = new CharacterCard($index, $this->controller);
    $character = &GetPlayerCharacter($this->controller);
    return $CharacterCard->Status() == 2 && ($character[$index + 5] ?? 0) > 0
      && GetClassState($this->controller, "NumBoosted") > 0
      && !IsFrozenMZ($character, "CHAR", $index, $this->controller);
  }
}

class maxx_nitro extends maxx_the_hype_nitro {

  function __construct($controller) {
    $this->cardID = "maxx_nitro";
    $this->controller = $controller;
  }
}


// class mechanical_strength_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "mechanical_strength_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class medkit_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "medkit_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class meganetic_lockwave_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "meganetic_lockwave_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class meganetic_protocol_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "meganetic_protocol_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class metex_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "metex_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class metex_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "metex_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class metex_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "metex_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class mini_forcefield_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "mini_forcefield_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class mini_forcefield_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "mini_forcefield_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class mini_forcefield_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "mini_forcefield_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class moonshot_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "moonshot_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class out_pace_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "out_pace_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class out_pace_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "out_pace_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class out_pace_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "out_pace_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class overload_script_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "overload_script_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class panel_beater_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "panel_beater_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class panel_beater_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "panel_beater_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class panel_beater_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "panel_beater_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class penetration_script_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "penetration_script_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class phantom_tidemaw_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "phantom_tidemaw_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class polarity_reversal_script_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "polarity_reversal_script_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class prismatic_lens_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "prismatic_lens_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class pulsewave_protocol_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "pulsewave_protocol_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class quantum_processor_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "quantum_processor_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class quickfire_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "quickfire_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class quickfire_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "quickfire_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class quickfire_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "quickfire_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class ratchet_up_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "ratchet_up_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class ratchet_up_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "ratchet_up_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class ratchet_up_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "ratchet_up_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class razzle_dazzle_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "razzle_dazzle_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class razzle_dazzle_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "razzle_dazzle_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class razzle_dazzle_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "razzle_dazzle_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class re_charge_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "re_charge_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class re_charge_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "re_charge_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class re_charge_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "re_charge_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class rev_up_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "rev_up_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class rev_up_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "rev_up_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class rev_up_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "rev_up_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }

class scrap_compactor extends BaseCard {
	function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
		if (DelimStringContains($additionalCosts, "SCRAP", true))
			AddLayer("TRIGGER", $this->controller, $this->cardID, "-", "ATTACKTRIGGER");
		return "";
	}

	function ProcessAttackTrigger($target, $uniqueID) {
		AddCurrentTurnEffect($this->cardID, $this->controller);
	}
}

class scrap_compactor_red extends Card {
	function __construct($controller) {
		$this->cardID = "scrap_compactor_red";
		$this->controller = $controller;
		$this->baseCard = new scrap_compactor($this->cardID, $this->controller);
    }
}

class scrap_compactor_yellow extends Card {
	function __construct($controller) {
		$this->cardID = "scrap_compactor_yellow";
		$this->controller = $controller;
		$this->baseCard = new scrap_compactor($this->cardID, $this->controller);
    }
}

class scrap_compactor_blue extends Card {
	function __construct($controller) {
		$this->cardID = "scrap_compactor_blue";
		$this->controller = $controller;
		$this->baseCard = new scrap_compactor($this->cardID, $this->controller);
    }
}


// class scrap_harvester_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "scrap_harvester_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class scrap_harvester_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "scrap_harvester_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class scrap_harvester_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "scrap_harvester_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }

class scrap_hopper extends BaseCard {
	function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
		if (DelimStringContains($additionalCosts, "SCRAP", true))
			AddLayer("TRIGGER", $this->controller, $this->cardID, "-", "ATTACKTRIGGER");
		return "";
	}

	function ProcessAttackTrigger($target, $uniqueID) {
		PlayAura("quicken", $this->controller);
	}
}

class scrap_hopper_red extends Card {
	function __construct($controller) {
		$this->cardID = "scrap_hopper_red";
		$this->controller = $controller;
		$this->baseCard = new scrap_hopper($this->cardID, $this->controller);
    }
}


class scrap_hopper_yellow extends Card {
	function __construct($controller) {
		$this->cardID = "scrap_hopper_yellow";
		$this->controller = $controller;
		$this->baseCard = new scrap_hopper($this->cardID, $this->controller);
    }
}


class scrap_hopper_blue extends Card {
	function __construct($controller) {
		$this->cardID = "scrap_hopper_blue";
		$this->controller = $controller;
		$this->baseCard = new scrap_hopper($this->cardID, $this->controller);
    }
}


// class scrap_prospector_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "scrap_prospector_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class scrap_prospector_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "scrap_prospector_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class scrap_prospector_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "scrap_prospector_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class scrap_trader_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "scrap_trader_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class security_script_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "security_script_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class shriek_razors extends Card {

//   function __construct($controller) {
//     $this->cardID = "shriek_razors";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class singularity_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "singularity_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class slay_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "slay_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class smash_and_grab_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "smash_and_grab_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class smashing_performance_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "smashing_performance_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class sonata_fantasmia_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "sonata_fantasmia_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class soup_up_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "soup_up_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class soup_up_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "soup_up_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class soup_up_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "soup_up_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class spring_a_leak_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "spring_a_leak_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class spring_a_leak_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "spring_a_leak_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class spring_a_leak_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "spring_a_leak_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class sprocket_rocket_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "sprocket_rocket_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class sprocket_rocket_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "sprocket_rocket_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class sprocket_rocket_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "sprocket_rocket_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


class stasis_cell_blue extends Card {

  function __construct($controller) {
    $this->cardID = "stasis_cell_blue";
    $this->controller = $controller;
	}

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
		if ($from == "PLAY") {
			AddDecisionQueue("MULTIZONEINDICES", $this->controller, "THEIRCHAR:type=E");
			AddDecisionQueue("CHOOSEMULTIZONE", $this->controller, "<-", 1);
			AddDecisionQueue("EQUIPCANTDEFEND", $this->controller, "stasis_cell_blue-B-", 1);
		}
    return "";
  }

	private
	function TriggerAbility() {
		SetTargets($this->controller, $this->cardID, "THEIRCHAR:type=E", playCard:false);
		Await($this->controller, "AddTrigger", lastResultName:"target", cardID:$this->cardID, final:true);
	}

	function EntersArenaAbility($index=-1) {
		$this->TriggerAbility();
	}

	function LeavesPlayAbility($index, $uniqueID, $location, $mainPhase, $destinationUID = '-') {
		$this->TriggerAbility();
	}

	function ProcessTrigger($uniqueID, $target = '-', $additionalCosts = '-', $from = '-') {
		global $mainPlayer;
		$otherPlayer = $this->controller == 1 ? 2 : 1;
		$Target = CleanTargetToObject($this->controller, $target);
		if ($Target != "") {
			$targetPlayer = str_contains($target, "THEIR") ? $otherPlayer : $this->controller;
			$targetID = $Target->CardID();
			WriteLog(CardLink($targetID) . " can't be activated this turn.");
			$effect = "$this->cardID-$targetID";
			AddCurrentTurnEffect($effect, $targetPlayer);
			AddNextTurnEffect($effect, $targetPlayer);
			if ($this->controller == $mainPlayer) AddNextTurnEffect($effect, $targetPlayer, numTurns: 2); //If played at instant speed from Dash
		}
	}

	function PayAdditionalCosts($from, $index = '-') {
		if ($from == "PLAY") {
			RemoveItem($this->controller, $index);
      $deck = new Deck($this->controller);
      $deck->AddBottom($this->cardID, from: "PLAY");
		}
	}

	function AbilityType($index = -1, $from = '-') {
		return "A";
	}

	function AbilityHasGoAgain($from) {
		return $from == "PLAY";
	}

	function HasGoAgain($from) {
		return $from == "PLAY";
	}

	function NumUses() {
		return 1;
	}
}


// class steam_canister_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "steam_canister_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class steel_street_enforcement_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "steel_street_enforcement_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class steel_street_hoons_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "steel_street_hoons_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class symbiosis_shot extends Card {

//   function __construct($controller) {
//     $this->cardID = "symbiosis_shot";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class system_failure_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "system_failure_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class system_reset_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "system_reset_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class tectonic_rift_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "tectonic_rift_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class teklo_base_arms extends Card {

//   function __construct($controller) {
//     $this->cardID = "teklo_base_arms";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class teklo_base_chest extends Card {

//   function __construct($controller) {
//     $this->cardID = "teklo_base_chest";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class teklo_base_head extends Card {

//   function __construct($controller) {
//     $this->cardID = "teklo_base_head";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class teklo_base_legs extends Card {

//   function __construct($controller) {
//     $this->cardID = "teklo_base_legs";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class teklo_leveler extends Card {

//   function __construct($controller) {
//     $this->cardID = "teklo_leveler";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class teklonetic_force_field_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "teklonetic_force_field_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class teklonetic_force_field_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "teklonetic_force_field_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class teklonetic_force_field_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "teklonetic_force_field_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class teklovossen extends Card {

//   function __construct($controller) {
//     $this->cardID = "teklovossen";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class teklovossen_esteemed_magnate extends Card {

//   function __construct($controller) {
//     $this->cardID = "teklovossen_esteemed_magnate";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


class teklovossen_the_mechropotent extends Card {

	function __construct($controller) {
		$this->cardID = "teklovossen_the_mechropotent";
		$this->controller = $controller;
    }

	function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
		if (IsHeroAttackTarget())
			AddLayer("TRIGGER", $this->controller, $this->cardID, "-", "ATTACKTRIGGER");
		return "";
	}

	function ProcessAttackTrigger($target, $uniqueID) {
		PummelHit();
	}

	function AbilityType($index = -1, $from = '-') {
		return "AA";
	}

	function AbilityCost() {
		return 3;
	}
}


// class terminator_tank_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "terminator_tank_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class tick_tock_clock_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "tick_tock_clock_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class tome_of_imperial_flame_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "tome_of_imperial_flame_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class torque_tuned_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "torque_tuned_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class torque_tuned_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "torque_tuned_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class torque_tuned_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "torque_tuned_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class twin_drive_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "twin_drive_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class under_loop_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "under_loop_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class under_loop_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "under_loop_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class war_machine_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "war_machine_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class warband_of_bellona extends Card {

//   function __construct($controller) {
//     $this->cardID = "warband_of_bellona";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class wax_off_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "wax_off_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class zero_to_fifty_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "zero_to_fifty_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class zero_to_fifty_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "zero_to_fifty_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class zero_to_fifty_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "zero_to_fifty_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class teklovossen_the_mechropotenta extends Card {

//   function __construct($controller) {
//     $this->cardID = "teklovossen_the_mechropotenta";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class teklovossen_the_mechropotentb extends Card {

//   function __construct($controller) {
//     $this->cardID = "teklovossen_the_mechropotentb";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class evo_steel_soul_memory_blue_equip extends Card {

//   function __construct($controller) {
//     $this->cardID = "evo_steel_soul_memory_blue_equip";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class evo_steel_soul_processor_blue_equip extends Card {

//   function __construct($controller) {
//     $this->cardID = "evo_steel_soul_processor_blue_equip";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class evo_steel_soul_controller_blue_equip extends Card {

//   function __construct($controller) {
//     $this->cardID = "evo_steel_soul_controller_blue_equip";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class evo_steel_soul_tower_blue_equip extends Card {

//   function __construct($controller) {
//     $this->cardID = "evo_steel_soul_tower_blue_equip";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


?>