<?php
include_once  __DIR__ . "/AHACards.php";

class sword_attack_reaction {
  public $cardID;
  public $controller;

  function __construct($cardID, $controller) {
    $this->cardID = $cardID;
    $this->controller = $controller;
  }

  function IsPlayRestricted() {
    return TargetSwordAttack($this->controller) == "";
  }

  function PayAdditionalCosts() {
    $choices = TargetSwordAttack($this->controller);
    AddDecisionQueue("PASSPARAMETER", $this->controller, $choices);
    AddDecisionQueue("CHOOSEMULTIZONE", $this->controller, "<-", 1);
    AddDecisionQueue("SETLAYERTARGET", $this->controller, $this->cardID, 1);
  }
}

class hala extends Card {
  function __construct($controller) {
    $this->cardID = "hala";
    $this->controller = $controller;
    $this->baseCard = new hala_base($this->cardID, $this->controller);
  }

  function IsPlayRestricted(&$restriction, $from = '', $index = -1, $resolutionCheck = false) {
    return $this->baseCard->IsPlayRestricted($index);
  }

  function AbilityCost() {
    return 3;
  }

  function AbilityType($index = -1, $from = '-') {
    return "A";
  }

  function AbilityHasGoAgain($from) {
    return true;
  }

  function PayAbilityAdditionalCosts($index, $from = '-', $zoneIndex = -1) {
    return $this->baseCard->PayAbilityAdditionalCosts($index);
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    return $this->baseCard->PlayAbility($target);
  }
}

class golden_grail extends Card {
  function __construct($controller) {
    $this->cardID = "golden_grail";
    $this->controller = $controller;
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    return "";
  }

  function AbilityType($index = -1, $from = '-') {
    return "AA";
  }

  function AddPostTargetDecisionQueue($from, $index = -1, $facing = '-') {
    if (SearchCurrentTurnEffects("heart_of_bladehold", $this->controller))
      return; // the cost is already satisfied
    PayGoldInstead($this->controller, $this->cardID);
  }

  function PowerModifier($from = '', $resourcesPaid = 0, $repriseActive = -1, $attackID = '-') {
    global $combatChainState, $CCS_WagersThisLink;
    return GetCombatChainState($CCS_WagersThisLink) > 0 ? 1 : 0;
  }

  function AbilityCost() {
    return 2;
  }

  function CurrentTurnEffectPaid($cardID, $from, &$remove, $index) {
    $remove = true;
    return true;
  }
}

class sharpening_sparks_red extends Card {
  function __construct($controller) {
    $this->cardID = "sharpening_sparks_red";
    $this->controller = $controller;
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    AddEffectToCurrentAttack($this->cardID);
    return "";
  }

  function IsPlayRestricted(&$restriction, $from = '', $index = -1, $resolutionCheck = false) {
    global $CombatChain;
    if (!SubTypeContains($CombatChain->AttackCard()->ID(), "Sword")) return true;
    return false;
  }

  function CombatEffectActive($parameter = '-', $defendingCard = '', $flicked = false) {
    return true;
  }

  function EffectPowerModifier($param, $attached = false) {
    return 2;
  }

  function AddEffectHitTrigger($source = '-', $fromCombat = true, $target = '-', $parameter = '-', $check = false) {
    if (!$check) AddLayer("TRIGGER", $this->controller, $this->cardID, $this->cardID, "EFFECTHITEFFECT");
    return true;
  }

  function EffectHitEffect($from, $source = '-', $effectSource = '-', $param = '-', $mode = '-', $target="-") {
    global $combatChainState, $CCS_WeaponIndex;

    Sharpen("MYCHAR-" . GetCombatChainState($CCS_WeaponIndex), $this->controller);
  }
}

class stand_tall_yellow extends Card {
  function __construct($controller) {
    $this->cardID = "stand_tall_yellow";
    $this->controller = $controller;
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    return "";
  }


  function WhileBlockPlayTrigger($index, $cardID, $from) {
    global $currentPlayer;
    $BlockCard = new ChainCard($index);
    if (TypeContains($cardID, "AR") || (IsStaticType(CardType($cardID, $from, $currentPlayer)) && GetResolvedAbilityType($cardID, $from, $currentPlayer) == "AR"))
      AddLayer("TRIGGER", $this->controller, $this->cardID, uniqueID:$BlockCard->UniqueID());
  }

  function ProcessTrigger($uniqueID, $target = '-', $additionalCosts = '-', $from = '-') {
    global $CombatChain;
    $BlockCard = $CombatChain->FindCardUID($uniqueID);
    $BlockCard->ModifyDefense(2);
  }
}

class golden_company extends BaseCard {
  function PostTargetDecisions() {
    PayGoldInstead($this->controller, $this->cardID);
  }

  function CurrentTurnEffectPaid(&$remove) {
    $remove = true;
    return true;
  }
}

class golden_company_red extends Card {
  function __construct($controller) {
    $this->cardID = "golden_company_red";
    $this->controller = $controller;
    $this->baseCard = new golden_company($this->cardID, $this->controller);
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    return "";
  }

  function AddPostTargetDecisionQueue($from, $index = -1, $facing = '-') {
    return $this->baseCard->PostTargetDecisions();
  }

  function CurrentTurnEffectPaid($cardID, $from, &$remove, $index) {
    return $this->baseCard->CurrentTurnEffectPaid($remove);
  }
}

class golden_company_yellow extends Card {
  function __construct($controller) {
    $this->cardID = "golden_company_yellow";
    $this->controller = $controller;
    $this->baseCard = new golden_company($this->cardID, $this->controller);
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    return "";
  }

  function AddPostTargetDecisionQueue($from, $index = -1, $facing = '-') {
    return $this->baseCard->PostTargetDecisions();
  }

  function CurrentTurnEffectPaid($cardID, $from, &$remove, $index) {
    return $this->baseCard->CurrentTurnEffectPaid($remove);
  }

  function SpecialBlock() {
    return 5;
  }
}

class golden_company_blue extends Card {
  function __construct($controller) {
    $this->cardID = "golden_company_blue";
    $this->controller = $controller;
    $this->baseCard = new golden_company($this->cardID, $this->controller);
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    return "";
  }

  function AddPostTargetDecisionQueue($from, $index = -1, $facing = '-') {
    return $this->baseCard->PostTargetDecisions();
  }

  function CurrentTurnEffectPaid($cardID, $from, &$remove, $index) {
    return $this->baseCard->CurrentTurnEffectPaid($remove);
  }

  function SpecialBlock() {
    return 4;
  }
}

class run_through extends BaseCard {
  function IsPlayRestricted() {
    return TargetSwordAttack($this->controller) == "";
  }

  function PlayAbility() {
    GiveAttackGoAgain();
    AddCurrentTurnEffectFromCombat($this->cardID, $this->controller);
    return "";
  }

  function CombatEffectActive() {
    global $CombatChain;
    return SubtypeContains($CombatChain->AttackCard()->ID(), "Sword");
  }
}

class run_through_red extends Card {
  function __construct($controller) {
    $this->cardID = "run_through_red";
    $this->controller = $controller;
    $this->baseCard = new run_through($this->cardID, $this->controller);
  }

  function IsPlayRestricted(&$restriction, $from = '', $index = -1, $resolutionCheck = false) {
    return $this->baseCard->IsPlayRestricted();
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    return $this->baseCard->PlayAbility();
  }

  function EffectPowerModifier($param, $attached = false) {
    return 3;
  }

  function CombatEffectActive($parameter = '-', $defendingCard = '', $flicked = false) {
    return $this->baseCard->CombatEffectActive();
  }
}

class run_through_yellow extends Card {
  function __construct($controller) {
    $this->cardID = "run_through_yellow";
    $this->controller = $controller;
    $this->baseCard = new run_through($this->cardID, $this->controller);
  }

  function IsPlayRestricted(&$restriction, $from = '', $index = -1, $resolutionCheck = false) {
    return $this->baseCard->IsPlayRestricted();
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    return $this->baseCard->PlayAbility();
  }

  function EffectPowerModifier($param, $attached = false) {
    return 2;
  }

  function CombatEffectActive($parameter = '-', $defendingCard = '', $flicked = false) {
    return $this->baseCard->CombatEffectActive();
  }
}

class run_through_blue extends Card {
  function __construct($controller) {
    $this->cardID = "run_through_blue";
    $this->controller = $controller;
    $this->baseCard = new run_through($this->cardID, $this->controller);
  }

  function IsPlayRestricted(&$restriction, $from = '', $index = -1, $resolutionCheck = false) {
    return $this->baseCard->IsPlayRestricted();
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    return $this->baseCard->PlayAbility();
  }

  function EffectPowerModifier($param, $attached = false) {
    return 1;
  }

  function CombatEffectActive($parameter = '-', $defendingCard = '', $flicked = false) {
    return $this->baseCard->CombatEffectActive();
  }
}

class shove_off_blue extends Card {
  function __construct($controller) {
    $this->cardID = "shove_off_blue";
    $this->controller = $controller;
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    global $ChainLinks, $CombatChain;
		$choices = [];
		if (SubtypeContains($CombatChain->AttackCard()->ID(), "Sword")) {
			for ($i = 1; $i < $CombatChain->NumCardsActiveLink(); ++$i) {
				$LinkCard = $CombatChain->Card($i, true);
				if (!TypeContains($LinkCard->ID(), "E"))
					$choices[] = "COMBATCHAINLINK-" . $LinkCard->Index();
			}
		}
		for ($j = 0; $j < $ChainLinks->NumLinks(); ++$j) {
			$Link = $ChainLinks->GetLink($j);
			if (SubtypeContains($Link->AttackCard()->ID(), "Sword") && $Link->AttackCard()->StillOnChain()) {
				for ($i = 1; $i < $Link->NumCards(); ++$i) {
					$LinkCard = $Link->GetLinkCard($i, true);
					if (!TypeContains($LinkCard->ID(), "E"))
						$choices[] = "PASTCHAINLINK-" . $LinkCard->Index() . "-$j";
				}
			}
		}
		$choices = implode(",", $choices);
    if ($choices != "") {
      AddDecisionQueue("PASSPARAMETER", $this->controller, $choices);
      AddDecisionQueue("SETDQCONTEXT", $this->controller, "Choose a defending card to return to its owner's hand", 1);
      AddDecisionQueue("CHOOSEMULTIZONE", $this->controller, "<-", 1);
      AddDecisionQueue("SPECIFICCARD", $this->controller, "RETURNCHAINLINKCARDTOHAND", 1);
    }
    return "";
  }

  function IsPlayRestricted(&$restriction, $from = '', $index = -1, $resolutionCheck = false) {
    return TargetSwordAttack($this->controller) == "";
  }
}

class squires_bracers extends Card {
  function __construct($controller) {
    $this->cardID = "squires_bracers";
    $this->controller = $controller;
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    return "";
  }

  function DefaultActiveState() {
    return 1;
  }

  function PermanentHitEffect($index, $damageSource, $targetPlayer, $flicked, $check) {
    global $CombatChain;
    $CharacterCard = new CharacterCard($index, $this->controller);
    if ($CharacterCard->IsActive() && SubtypeContains($CombatChain->AttackCard()->ID(), "Sword"))
      AddLayer("TRIGGER", $this->controller, $this->cardID, $index);
    return false;
  }

  function ProcessTrigger($uniqueID, $target = '-', $additionalCosts = '-', $from = '-') {
    $message = "if_you_want_to_buff_next_sword";
    $context = "Choose if you want to destroy " . CardLink($this->cardID) . " to buff your next sword attack";
    Await($this->controller, "YesNo", message: $message, context: $context, subsequent:0);
    Await($this->controller, $this->cardID, index: $target, final:true);
  }

  function CombatEffectActive($parameter = '-', $defendingCard = '', $flicked = false) {
    global $CombatChain;
    return SubtypeContains($CombatChain->AttackCard()->ID(), "Sword");
  }

  function EffectPowerModifier($param, $attached = false) {
    return 2;
  }

  function SpecificLogic() {
    global $dqVars;
    $index = $dqVars["index"];
    AddCurrentTurnEffectNextAttack($this->cardID, $this->controller);
    $CharacterCard = new CharacterCard($index, $this->controller);
    $CharacterCard->Destroy();
  }
}

class cutting_couriers extends Card {
  function __construct($controller) {
    $this->cardID = "cutting_couriers";
    $this->controller = $controller;
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    return "";
  }

  function DefaultActiveState() {
    return 1;
  }

  function PermanentHitEffect($index, $damageSource, $targetPlayer, $flicked, $check) {
    global $CombatChain;
    $CharacterCard = new CharacterCard($index, $this->controller);
    if ($CharacterCard->IsActive() && SubtypeContains($CombatChain->AttackCard()->ID(), "Sword"))
      AddLayer("TRIGGER", $this->controller, $this->cardID, $index);
    return false;
  }

  function ProcessTrigger($uniqueID, $target = '-', $additionalCosts = '-', $from = '-') {
    $message = "if_you_want_to_give_the_attack_go_again";
    $context = "Choose if you want to destroy " . CardLink($this->cardID) . " to give your attack go again";
    Await($this->controller, "YesNo", message: $message, context: $context, subsequent:0);
    Await($this->controller, $this->cardID, index: $target, final:true);
  }

  function SpecificLogic() {
    global $dqVars;
    $index = $dqVars["index"];
    AddCurrentTurnEffect($this->cardID, $this->controller, from:"PLAY");
    $CharacterCard = new CharacterCard($index, $this->controller);
    $CharacterCard->Destroy();
  }

  function CombatEffectActive($parameter = '-', $defendingCard = '', $flicked = false) {
    global $CombatChain;
    return SubtypeContains($CombatChain->AttackCard()->ID(), "Sword");
  }

  function CurrentEffectGrantsGoAgain($param) {
    return true;
  }
}

class back_for_seconds_yellow extends Card {
  function __construct($controller) {
    $this->cardID = "back_for_seconds_yellow";
    $this->controller = $controller;
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    global $CS_NumAttacks;
    if (GetClassState($this->controller, $CS_NumAttacks) == 2)
      AddCurrentTurnEffect("$this->cardID-3", $this->controller);
    else
      AddCurrentTurnEffect("$this->cardID-2", $this->controller);
    return "";
  }

  function IsPlayRestricted(&$restriction, $from = '', $index = -1, $resolutionCheck = false) {
    return TargetSwordAttack($this->controller) == "";
  }

  function CombatEffectActive($parameter = '-', $defendingCard = '', $flicked = false) {
    return true;
  }

  function EffectPowerModifier($param, $attached = false) {
    return intval($param);
  }
}

class blade_rush_yellow extends Card {
  function __construct($controller) {
    $this->cardID = "blade_rush_yellow";
    $this->controller = $controller;
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    AddCurrentTurnEffect("$this->cardID-GOAGAIN", $this->controller);
    AddCurrentTurnEffect("$this->cardID-1", $this->controller);
    return "";
  }

  function CombatEffectActive($parameter = '-', $defendingCard = '', $flicked = false) {
    global $CombatChain, $CS_NumSwordAttacks;
    $attackCard = $CombatChain->AttackCard()->ID();
    if (!SubtypeContains($attackCard, "Sword")) return false;
    switch ($parameter) {
      case "GOAGAIN":
        return GetClassState($this->controller, $CS_NumSwordAttacks) == 0;
      default:
        return GetClassState($this->controller, $CS_NumSwordAttacks) == 1;
    }
  }

  function CurrentEffectGrantsGoAgain($param) {
    return $param == "GOAGAIN";
  }

  function EffectPowerModifier($param, $attached = false) {
    return $param != "GOAGAIN" ? 1 : 0;
  }
}

class steel_on_steel_red extends Card {
  function __construct($controller) {
    $this->cardID = "steel_on_steel_red";
    $this->controller = $controller;
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    return "";
  }

  function CardBlockModifier($from, $resourcesPaid, $index) {
    return IsWeaponAttack() ? 1 : 0;
  }
}

class steel_on_steel_yellow extends Card {
  function __construct($controller) {
    $this->cardID = "steel_on_steel_yellow";
    $this->controller = $controller;
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    return "";
  }

  function CardBlockModifier($from, $resourcesPaid, $index) {
    return IsWeaponAttack() ? 1 : 0;
  }
}

class steel_on_steel_blue extends Card {
  function __construct($controller) {
    $this->cardID = "steel_on_steel_blue";
    $this->controller = $controller;
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    return "";
  }

  function CardBlockModifier($from, $resourcesPaid, $index) {
    return IsWeaponAttack() ? 1 : 0;
  }
}

class downswing_red extends Card {
  public $archetype;
  function __construct($controller) {
    $this->cardID = "downswing_red";
    $this->controller = $controller;
    $this->archetype = new sword_attack_reaction($this->cardID, $controller);
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    if (explode("-", $target, 2)[0] == "COMBATCHAINLINK") {
      AddCurrentTurnEffect($this->cardID, $this->controller);
      AddOnWagerEffects();
    }
    else
      WriteLog("A past chain link was targeted");
    return "";
  }

  function CombatEffectActive($parameter = '-', $defendingCard = '', $flicked = false) {
    return true;
  }

  function EffectPowerModifier($param, $attached = false) {
    return 1;
  }

  function IsPlayRestricted(&$restriction, $from = '', $index = -1, $resolutionCheck = false) {
    return $this->archetype->IsPlayRestricted();
  }

  function PayAdditionalCosts($from, $index = '-') {
    return $this->archetype->PayAdditionalCosts();
  }

  function WonWager($wonWager, $amount) {
    LoseHealth(1, $wonWager);
  }

  function IsWagerEffect($index) {
    return true;
  }
}

class drawing_dead_yellow extends Card {
  public $archetype;
  function __construct($controller) {
    $this->cardID = "drawing_dead_yellow";
    $this->controller = $controller;
    $this->archetype = new sword_attack_reaction($this->cardID, $controller);
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    if (explode("-", $target, 2)[0] == "COMBATCHAINLINK") {
      AddCurrentTurnEffect($this->cardID, $this->controller);
      AddOnWagerEffects();
    }
    else
      WriteLog("A past chain link was targeted");
    return "";
  }

  function CombatEffectActive($parameter = '-', $defendingCard = '', $flicked = false) {
    return true;
  }

  function EffectPowerModifier($param, $attached = false) {
    return 1;
  }

  function IsPlayRestricted(&$restriction, $from = '', $index = -1, $resolutionCheck = false) {
    return $this->archetype->IsPlayRestricted();
  }

  function PayAdditionalCosts($from, $index = '-') {
    return $this->archetype->PayAdditionalCosts();
  }

  function WonWager($wonWager, $amount) {
    PummelHit($wonWager);
  }

  function IsWagerEffect($index) {
    return true;
  }
}

class donkey_blue extends Card {
  public $archetype;
  function __construct($controller) {
    $this->cardID = "donkey_blue";
    $this->controller = $controller;
    $this->archetype = new sword_attack_reaction($this->cardID, $controller);
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    if (explode("-", $target, 2)[0] == "COMBATCHAINLINK") {
      AddCurrentTurnEffect($this->cardID, $this->controller);
      AddOnWagerEffects();
    }
    else
      WriteLog("A past chain link was targeted");
    return "";
  }

  function CombatEffectActive($parameter = '-', $defendingCard = '', $flicked = false) {
    return true;
  }

  function EffectPowerModifier($param, $attached = false) {
    return 1;
  }

  function IsPlayRestricted(&$restriction, $from = '', $index = -1, $resolutionCheck = false) {
    return $this->archetype->IsPlayRestricted();
  }

  function PayAdditionalCosts($from, $index = '-') {
    return $this->archetype->PayAdditionalCosts();
  }

  function WonWager($wonWager, $amount) {
    AddDecisionQueue("MULTIZONEINDICES", $wonWager, "MYARS", 1);
    AddDecisionQueue("SETDQCONTEXT", $wonWager, "Choose a card you want to destroy from your arsenal", 1);
    AddDecisionQueue("CHOOSEMULTIZONE", $wonWager, "<-", 1);
    AddDecisionQueue("MZDESTROY", $wonWager, false, 1);
  }

  function IsWagerEffect($index) {
    return true;
  }
}

class and_again_blue extends Card {
  function __construct($controller) {
    $this->cardID = "and_again_blue";
    $this->controller = $controller;
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    $targetParts = explode(",", $target, 2);
    $Sword = CleanTargetToObject($this->controller, $targetParts[0]);
    $attackTarget = $targetParts[1] ?? "NA";
    if ($Sword->Index() != -1) {
      $index = $Sword->Index();
      $uniqueID = $Sword->UniqueID();
      $cardID = $Sword->CardID();
      $parameter = "EQUIP|0|$index|$uniqueID|MYCHAR";
      AddAttackQueue($cardID, $this->controller, $attackTarget, $parameter, $uniqueID);
    }
      return "";
  }

  function IsAttackLayer() {
    return true;
  }

  function GetTargets() {
    global $CurrentTurnEffects, $CS_WeaponsAttackedWith;
    $targets = [];
    $Character = new PlayerCharacter($this->controller);
    $characterCount = $Character->NumCards();
    for ($i = 0; $i < $characterCount; ++$i) {
      $CharacterCard = $Character->Card($i, true);
      if (!SubtypeContains($CharacterCard->CardID(), "Sword")) continue;
      $foundSharpen = $CurrentTurnEffects->FindSpecificEffect("SHARPEN", $CharacterCard->UniqueID());
      if ($foundSharpen->Index() == -1) continue;
      if (!str_contains(GetClassState($this->controller, $CS_WeaponsAttackedWith), $CharacterCard->UniqueID())) continue;
      $targets[] = "MYCHAR-" . $CharacterCard->Index();
    }
    return $targets;
  }

  function IsPlayRestricted(&$restriction, $from = '', $index = -1, $resolutionCheck = false) {
    return count($this->GetTargets()) == 0;
  }

  function PayAdditionalCosts($from, $index = '-') {
    $targetSwords = $this->GetTargets();
    AddDecisionQueue("GETTARGETOFATTACK", $this->controller, "$targetSwords[0],EQUIP,1");
    Await($this->controller, "AQTargeting", "attackTarget", lastResultName:"target");
    Await($this->controller, "ChooseMultiZone", "targetSword", indices:implode(",", $targetSwords));
    Await($this->controller, $this->cardID, final:true);
  }

  function SpecificLogic() {
    global $dqVars, $Stack;
    $targetSword = CleanTarget($this->controller, $dqVars["targetSword"]);
    $attackTarget = $dqVars["attackTarget"]; // AQTargeting already cleaned this
    $target = "$targetSword,$attackTarget";
    $Layer = $Stack->TopLayer($this->cardID);
    $Layer->AddTarget($target);
  }
}

class durendal extends Card {
  function __construct($controller) {
    $this->cardID = "durendal";
    $this->controller = $controller;
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    return "";
  }

  function AbilityType($index = -1, $from = '-') {
    return "AA";
  }

  function AbilityCost() {
    return 1;
  }

  function CombatChainBlockModifier($cardID, $from, $index, $sourceIndex) {
    global $CombatChain;
    if ($sourceIndex != 0) return 0;
    $AttackCard = $CombatChain->AttackCard();
    $uid = $AttackCard->OriginUniqueID();
    $Character = new PlayerCharacter($this->controller);
    $Weapon = $Character->FindCardUID($uid);
    if ($Weapon->NumPowerCounters() <= 0) return 0;
    return TypeContains($cardID, "AR") || TypeContains($cardID, "DR") ? -1 : 0;
  }
}

class raise_blades_red extends Card {
  function __construct($controller) {
    $this->cardID = "raise_blades_red";
    $this->controller = $controller;
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    DrawAndPutBack($this->controller, $this->cardID);
    AddCurrentTurnEffect($this->cardID, $this->controller);
    return "";
  }

  function CombatEffectActive($parameter = '-', $defendingCard = '', $flicked = false) {
    global $CombatChain;
    return SubtypeContains($CombatChain->AttackCard()->ID(), "Sword", $this->controller);
  }

  function EffectPowerModifier($param, $attached = false) {
    return 3;
  }
}

class overwhelming_swing_yellow extends Card {
  function __construct($controller) {
    $this->cardID = "overwhelming_swing_yellow";
    $this->controller = $controller;
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    $targetParts = explode("-", $target, 3);
    $zone = $targetParts[0];
    $linkNum = $targetParts[2] ?? -1;
    $numDefended = match($zone) {
      "COMBATCHAINLINK" => NumCardsDefended(),
      "PASTCHAINLINK" => NumCardsDefended($linkNum), //future proofing
      default => 0
    };
    $val = 2 * $numDefended + 1;
    if ($zone == "COMBATCHAINLINK")
      AddCurrentTurnEffect("$this->cardID-$val", $this->controller);
    return "";
  }

  function CombatEffectActive($parameter = '-', $defendingCard = '', $flicked = false) {
    return true;
  }

  function EffectPowerModifier($param, $attached = false) {
    return $param;
  }

  private function GetTargets() {
    $attacks = TargetAttack($this->controller);
    $targets = [];
    foreach($attacks as $attack) {
      $Card = MZIndexToObject($this->controller, $attack);
      if (is_object($Card) && TypeContains($Card->ID(), "W"))
        $targets[] = $attack;
    }
    return implode(",", $targets);
  }

  function IsPlayRestricted(&$restriction, $from = '', $index = -1, $resolutionCheck = false) {
    return $this->GetTargets() == "";
  }

  function PayAdditionalCosts($from, $index = '-') {
    $targets = $this->GetTargets();
    Await($this->controller, "ChooseMultiZone", "index", indices:$targets, subsequent:0);
    Await($this->controller, "SetLayerTarget", layerID:$this->cardID, final:true);
  }

  function CardCost($from = '-',  $base = false) {
    return NumCardsDefended();
  }
}

class rake_back_blue extends Card {
  function __construct($controller) {
    $this->cardID = "rake_back_blue";
    $this->controller = $controller;
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    AddCurrentTurnEffect($this->cardID, $this->controller);
    return "";
  }

  function CombatEffectActive($parameter = '-', $defendingCard = '', $flicked = false) {
    global $CombatChain;
    return SubtypeContains($CombatChain->AttackCard()->ID(), "Sword");
  }

  function EffectPowerModifier($param, $attached = false) {
    return $param != "WAGER" ? 2 : 0;
  }

  function OnAttackEffect($cardID, $i) {
    global $CombatChain;
    $Effect = new CurrentEffect($i);
    if (SubtypeContains($CombatChain->AttackCard()->ID(), "Sword") && $Effect->EffectID() == $this->cardID)
    AddLayer("TRIGGER", $this->controller, $this->cardID);
    return false;
  }

  function ProcessTrigger($uniqueID, $target = '-', $additionalCosts = '-', $from = '-') {
    AddCurrentTurnEffect("$this->cardID-WAGER", $this->controller, from:"PLAY"); // contains the wager effect
    AddOnWagerEffects();
  }

  function AddPostTargetDecisionQueue($from, $index = -1, $facing = '-') {
    PayGoldInstead($this->controller, $this->cardID);
  }

  function CurrentTurnEffectPaid($cardID, $from, &$remove, $index) {
    $Effect = new CurrentEffect($index);
    if (str_contains($Effect->EffectID(), "PAID")) {
      $remove = true;
      return true;
    }
    return false;
  }

  function WonWager($wonWager, $amount) {
    Await($wonWager, "MultiZoneIndices", "indices", search:"MYDISCARD:type=E", subsequent:0);
    Await($wonWager, "ChooseMultiZone", "MZInd", may:true, context:"Equip an equipment from your graveyard (or pass)");
    Await($wonWager, $this->cardID, final:true);
  }

  function SpecificLogic() {
    global $dqVars;
    $Card = MZIndexToObject($this->controller, $dqVars["MZInd"] ?? "");
    if (is_object($Card)) {
      $cardID = $Card->CardID();
      if (IsModular($cardID)) {
        WriteLog("Raking Back module equipment is not yet supported", highlight:true);
        return;
      }
      if (SubtypeContains($cardID, "Evo"))
        $cardID .= "_equip";
      $cardSubtype = CardSubType($cardID);
      $subType = "-";
      if (str_contains($cardSubtype, "Head"))
        $subType = "Head";
      elseif (str_contains($cardSubtype, "Chest"))
        $subType = "Chest";
      elseif (str_contains($cardSubtype, "Legs"))
        $subType = "Legs";
      elseif (str_contains($cardSubtype, "Arms"))
        $subType = "Arms";
      if (!SearchCharacterAliveSubtype($this->controller, $subType)) {
        EquipEquipment($this->controller, $cardID, from:"MYDISCARD");
        $Card->Remove();
      }
    }
  }

  function IsWagerEffect($index) {
    $Effect = new CurrentEffect($index);
    return $Effect->EffectID() == "$this->cardID-WAGER"; // no -WAGER or -BUFF
  }
}

class into_the_muck_red extends Card {
  function __construct($controller) {
    $this->cardID = "into_the_muck_red";
    $this->controller = $controller;
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    global $CombatChain;
    $inds = [];
    $activeLinkCardCount = $CombatChain->NumCardsActiveLink();
    for ($i = 1; $i < $activeLinkCardCount; ++$i) {
      $LinkCard = $CombatChain->Card($i, true);
      if (!TypeContains($LinkCard->ID(), "E")) $inds[] = "COMBATCHAINLINK-" . $LinkCard->Index();
    }
    $inds = implode(",", $inds);
    Await($this->controller, "ChooseMultiZone", "MZIndex", indices:$inds, context:"Banish a defending card", subsequent:0);
    Await($this->controller, $this->cardID, final:true);
    return "";
  }

  function SpecificLogic() {
    global $dqVars, $CombatChain;
    $MZIndex = $dqVars["MZIndex"];
    $ind = explode("-", $MZIndex)[1] ?? -1;
    if ($ind != -1) {
      $LinkCard = new ChainCard($ind);
      BanishCardForPlayer($LinkCard->ID(), $LinkCard->PlayerID(), "CC", banishedBy:$this->cardID, banisher:$this->controller);
      $LinkCard->Remove();
    }
  }

  function IsPlayRestricted(&$restriction, $from = '', $index = -1, $resolutionCheck = false) {
    global $CombatChain, $combatChainState, $CCS_WagersThisLink;
    return !$CombatChain->HasCurrentLink() || GetCombatChainState($CCS_WagersThisLink) == 0;
  }
}

class honed_for_honor_blue extends Card {
  function __construct($controller) {
    $this->cardID = "honed_for_honor_blue";
    $this->controller = $controller;
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    $uid = explode("-", $target, 2)[1] ?? -1;
    $index = SearchCharacterForUniqueID($uid, $this->controller);
    if ($index != -1) {
      Sharpen("MYCHAR-$index", $this->controller);
      Await($this->controller, $this->cardID, uid:$uid);
      Await($this->controller, final:true);
    }
  }

  function SpecificLogic() {
    global $dqVars;
    $second = $dqVars["second"] ?? false;
    if (!$second) {
      $uid= $dqVars["uid"];
      $threshold = 3;
      $Character = new PlayerCharacter($this->controller);
      $Weapon = $Character->FindCardUID($uid);
      if ($Weapon->NumPowerCounters() >= $threshold) {
        Await($this->controller, $this->cardID, second:true, prepend:true);
        Await($this->controller, "ChooseMultiZone", "choice", context:"Put an attack reaction on top of your deck (or pass)", may:true, prepend:true);
        Await($this->controller, "MultiZoneIndices", "indices", search:"MYDISCARD:type=AR", prepend:true);
      }
    }
    else {
      $choice = $dqVars["choice"] ?? "-";
      $ind = explode("-", $choice)[1] ?? -1;
      if ($ind != -1) {
        $DisCard = new DiscardCard($ind, $this->controller);
        $Deck = new Deck($this->controller);
        WriteLog(CardLink($DisCard->CardID()) . " was put back on top!");
        $Deck->AddTop($DisCard->CardID());
        $DisCard->Remove();
      }
    }
  }

  function PayAdditionalCosts($from, $index = '-') {
    $search = "MYCHAR:subtype=Sword";
    AddDecisionQueue("SETDQCONTEXT", $this->controller, "Choose a sword to sharpen");
    AddDecisionQueue("MULTIZONEINDICES", $this->controller, $search, 1);
    AddDecisionQueue("CHOOSEMULTIZONE", $this->controller, "<-", 1);
    AddDecisionQueue("SHOWSELECTEDTARGET", $this->controller, "<-", 1);
    AddDecisionQueue("SETLAYERTARGET", $this->controller, $this->cardID, 1);
  }

  function IsPlayRestricted(&$restriction, $from = '', $index = -1, $resolutionCheck = false) {
    $search = "MYCHAR:subtype=Sword";
    $result = MultiZoneIndices($this->controller, $search);
    return $result == "";
  }
}

class terms_of_combat_red extends Card {
  function __construct($controller) {
    $this->cardID = "terms_of_combat_red";
    $this->controller = $controller;
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    AddCurrentTurnEffect($this->cardID, $this->controller);
    return "";
  }

  function CombatEffectActive($parameter = '-', $defendingCard = '', $flicked = false) {
    global $CombatChain;
    return TypeContains($CombatChain->AttackCard()->ID(), "W");
  }

  function EffectPowerModifier($param, $attached = false) {
    return 4;
  }

  function PlayCardEffectAbility($cardID, $from, &$remove, $index = -1) {
    global $CombatChain;
    if (!TypeContains($CombatChain->AttackCard()->ID(), "W")) {
      return;
    }
    $isActivated = IsActivated($cardID, $from);

    $shouldTrigger =
      ($isActivated && GetResolvedAbilityType($cardID, $from) == "DR") ||
      (!$isActivated && TypeContains($cardID, "DR"));

    if ($shouldTrigger) {
      AddLayer("TRIGGER", $this->controller, $this->cardID);
    }
  }

  function ProcessTrigger($uniqueID, $target = '-', $additionalCosts = '-', $from = '-') {
    Draw($this->controller);
  }
}

class shimmer_of_the_blade_red extends Card {
  public $archetype;
  function __construct($controller) {
    $this->cardID = "shimmer_of_the_blade_red";
    $this->controller = $controller;
    $this->archetype = new windup($this->cardID, $this->controller);
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    global $CombatChain;
    if (TypeContains($CombatChain->AttackCard()->ID(), "W"))
      AddCurrentTurnEffect($this->cardID, $this->controller);
      // AddEffectToCurrentAttack($this->cardID); switch back to this once the card has a set id
    return "";
  }

  function EffectPowerModifier($param, $attached = false) {
    return 3;
  }

  function CombatEffectActive($parameter = '-', $defendingCard = '', $flicked = false) {
    global $CombatChain;
    return TypeContains($CombatChain->AttackCard()->ID(), "W");
  }

  function ProcessAbility($uniqueID, $target = '-', $additionalCosts = '-', $from = '-') {
    PlayAura("blade_dance", $this->controller, effectSource:$this->cardID);
  }

  function GetAbilityTypes($index = -1, $from = '-') {
    return "I,AR";
  }

  function GetAbilityNames($index = -1, $from = '-', $foundNullTime = false, $layerCount = 0, $facing = '-', $allNames = false) {
    global $mainPlayer, $CombatChain;
    $names = "Ability";
    $nameBlocked = NameBlocked($this->cardID, $index, $from);
    if($nameBlocked) return $names;
    if ($from != "HAND") $names = "-,Attack Reaction";
    elseif ($this->controller == $mainPlayer && $CombatChain->HasCurrentLink() && IsReactionPhase() && TypeContains($CombatChain->AttackCard()->ID(), "W")) $names .= ",Attack Reaction";
    return $names;
  }

  function CanActivateAsInstant($index = -1, $from = '') {
    return $this->archetype->CanActivateAsInstant($index, $from);
  }

  function CardCost($from = '-',  $base = false) {
    if (GetResolvedAbilityType($this->cardID, "HAND") == "I" && $from == "HAND") return 0;
    return 1;
  }

  function AddPrePitchDecisionQueue($from, $index = -1, $facing="-") {
    return $this->archetype->AddPrePitchDecisionQueue($from, $index);
  }
}

class blade_dance extends Card {
  function __construct($controller) {
    $this->cardID = "blade_dance";
    $this->controller = $controller;
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    return "";
  }

  function PermanentPlayAbility($cardID, $from, $i) {
    $AuraCard = new AuraCard($i, $this->controller);
    $resolvedAbilityType = GetResolvedAbilityType($cardID, $from);
    if ($resolvedAbilityType == "AA" && IsWeapon($cardID, $from)) {
      AddLayer("TRIGGER", $this->controller, $this->cardID, uniqueID:$AuraCard->UniqueID());
    }
  }

  function ProcessTrigger($uniqueID, $target = '-', $additionalCosts = '-', $from = '-') {
    WriteLog(CardLink($this->cardID) . " gives the attack go again");
    GiveAttackGoAgain();
    $Auras = new Auras($this->controller);
    $AuraCard = $Auras->FindCardUID($uniqueID);
    $AuraCard->Destroy();
  }
}

class drawn_to_the_blade_yellow extends Card {
  function __construct($controller) {
    $this->cardID = "drawn_to_the_blade_yellow";
    $this->controller = $controller;
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    $uid = explode("-", $target, 2)[1] ?? -1;
    $index = SearchCharacterForUniqueID($uid, $this->controller);
    if ($index != -1) {
      Sharpen("MYCHAR-$index", $this->controller);
      Await($this->controller, $this->cardID, uid:$uid, final:true);
    }
  }

  function SpecificLogic() {
    global $dqVars;
    $uid= $dqVars["uid"];
    $threshold = 2;
    $Character = new PlayerCharacter($this->controller);
    $Weapon = $Character->FindCardUID($uid);
    if ($Weapon->NumPowerCounters() >= $threshold)
      AddCurrentTurnEffect($this->cardID, $this->controller, uniqueID:$uid);
  }

  function CombatEffectActive($parameter = '-', $defendingCard = '', $flicked = false) {
    return true;
  }

  function IsCombatEffectPersistent($mode) {
    return true;
  }

  function AddEffectHitTrigger($source = '-', $fromCombat = true, $target = '-', $parameter = '-', $check = false) {
    return AnyHitTrigger($this->controller, $this->cardID, $check, true);
  }

  function EffectHitEffect($from, $source = '-', $effectSource = '-', $param = '-', $mode = '-', $target = '-') {
    Draw($this->controller);
    SearchCurrentTurnEffects($this->cardID, $this->controller, true);
  }

  function PayAdditionalCosts($from, $index = '-') {
    $search = "MYCHAR:subtype=Sword";
    AddDecisionQueue("SETDQCONTEXT", $this->controller, "Choose a sword to sharpen");
    AddDecisionQueue("MULTIZONEINDICES", $this->controller, $search, 1);
    AddDecisionQueue("CHOOSEMULTIZONE", $this->controller, "<-", 1);
    AddDecisionQueue("SHOWSELECTEDTARGET", $this->controller, "<-", 1);
    AddDecisionQueue("SETLAYERTARGET", $this->controller, $this->cardID, 1);
  }

  function IsPlayRestricted(&$restriction, $from = '', $index = -1, $resolutionCheck = false) {
    $search = "MYCHAR:subtype=Sword";
    $result = MultiZoneIndices($this->controller, $search);
    return $result == "";
  }
}

class bluff_catcher_yellow extends Card {
  function __construct($controller) {
    $this->cardID = "bluff_catcher_yellow";
    $this->controller = $controller;
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    AddCurrentTurnEffect($this->cardID, $this->controller);
    return "";
  }

  function AddPostTargetDecisionQueue($from, $index = -1, $facing = '-') {
    PayGoldInstead($this->controller, $this->cardID);
  }

  function CombatEffectActive($parameter = '-', $defendingCard = '', $flicked = false) {
    global $CombatChain;
    if ($parameter == "INT") return false;
    return SubtypeContains($CombatChain->AttackCard()->ID(), "Sword");
  }

  function EffectPowerModifier($param, $attached = false) {
    return $param != "WAGER" && $param != "INT" ? 3 : 0;
  }

  function CurrentTurnEffectPaid($cardID, $from, &$remove, $index) {
    $Effect = new CurrentEffect($index);
    if (str_contains($Effect->EffectID(), "PAID")) {
      $remove = true;
      return true;
    }
    return false;
  }

  function OnAttackEffect($cardID, $i) {
    global $CombatChain;
    $Effect = new CurrentEffect($i);
    if (SubtypeContains($CombatChain->AttackCard()->ID(), "Sword") && $Effect->EffectID() == $this->cardID)
    AddLayer("TRIGGER", $this->controller, $this->cardID);
    return false;
  }

  function ProcessTrigger($uniqueID, $target = '-', $additionalCosts = '-', $from = '-') {
    AddCurrentTurnEffect("$this->cardID-WAGER", $this->controller, from:"PLAY"); // contains the wager effect
    AddOnWagerEffects();
  }

  function IsWagerEffect($index) {
    $Effect = new CurrentEffect($index);
    return $Effect->EffectID() == "$this->cardID-WAGER"; // no -WAGER or -BUFF
  }

  function WonWager($wonWager, $amount) {
    global $mainPlayer;
    if ($wonWager == $mainPlayer)
      AddCurrentTurnEffect("$this->cardID-INT", $wonWager);
    else
      AddNextTurnEffect("$this->cardID-INT", $wonWager);
  }

  function EffectIntellectModifier($i, $remove) {
    $Effect = new CurrentEffect($i);
    if ($Effect->EffectID() != "$this->cardID-INT") return 0;
    if($remove){// Handle transformations (Blasmophet, Dishonor, etc) restarting Intellect
      $Effect->Remove();
      return 0;
    }
    return 1;
  }
}

class point_of_escalation_yellow extends Card {
  private $archetype;
  function __construct($controller) {
    $this->cardID = "point_of_escalation_yellow";
    $this->controller = $controller;
    $this->archetype = new sword_attack_reaction($this->cardID, $controller);
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    global $CS_WeaponsAttackedWith, $CombatChain, $AttackQueue;
    $weaponAttacks = explode(",", GetClassState($this->controller, $CS_WeaponsAttackedWith));
    $pow = 0;
    $uid = "-";
    if ($target == "COMBATCHAINLINK-0")
      $uid = $CombatChain->AttackCard()->OriginUniqueID();
    elseif (str_contains($target, "ATTACKQUEUE")) {
      $ind = explode("-", $target)[1] ?? -1;
      if ($ind != -1) {
        $QueueCard = $AttackQueue->Card($ind);
        $uid = $QueueCard->SourceUniqueID();
      }
    }
    foreach ($weaponAttacks as $attack)
      if ($attack == $uid) $pow += 2;
    if ($pow > 0)
      AddEffectToAttack($this->controller, "$this->cardID-$pow", $target);
    return "";
  }

  function CombatEffectActive($parameter = '-', $defendingCard = '', $flicked = false) {
    return true;
  }

  function EffectPowerModifier($param, $attached = false) {
    return intval($param);
  }

  function IsPlayRestricted(&$restriction, $from = '', $index = -1, $resolutionCheck = false) {
    return $this->archetype->IsPlayRestricted();
  }

  function PayAdditionalCosts($from, $index = '-') {
    return $this->archetype->PayAdditionalCosts();
  }
}

class zane_broadly_beloved extends Card {
  function __construct($controller) {
    $this->cardID = "zane_broadly_beloved";
    $this->controller = $controller;
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    return "";
  }

  function ProcessTrigger($uniqueID, $target = '-', $additionalCosts = '-', $from = '-') {
    if ($additionalCosts == "CHEER") {
      Draw($this->controller);
      Draw($this->controller == 1 ? 2 : 1);
    }
    else
      Cheer($this->controller);
  }

  function CheerTrigger() {
    global $CS_CheeredThisTurn;
    if (GetClassState($this->controller, $CS_CheeredThisTurn) == 1)
      AddLayer("TRIGGER", $this->controller, $this->cardID, "-", "CHEER");
  }

  function LightUpCondition($index) {
    $CharacterCard = new CharacterCard($index, $this->controller);
    return $CharacterCard->Status() != 0 && GetClassState($this->controller, "CheeredThisTurn") > 0;
  }
}

class killjoy_the_crooked_blade extends Card {
  function __construct($controller) {
    $this->cardID = "killjoy_the_crooked_blade";
    $this->controller = $controller;
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    return "";
  }

  function ProcessTrigger($uniqueID, $target = '-', $additionalCosts = '-', $from = '-') {
    if ($additionalCosts == "BOO") {
      $otherPlayer = $this->controller == 1 ? 2 : 1;
      if (PlayerHasLessHealth($this->controller))
        LoseHealth(1, $otherPlayer);
    }
    else
      BOO($this->controller);
  }

  function BooTrigger() {
    global $CS_BooedThisTurn;
    if (GetClassState($this->controller, $CS_BooedThisTurn) == 1)
      AddLayer("TRIGGER", $this->controller, $this->cardID, "-", "BOO");
  }

  function LightUpCondition($index) {
    $CharacterCard = new CharacterCard($index, $this->controller);
    return $CharacterCard->Status() != 0 && GetClassState($this->controller, "BooedThisTurn") > 0;
  }
}

class all_in_red extends Card {
  function __construct($controller) {
    $this->cardID = "all_in_red";
    $this->controller = $controller;
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    AddCurrentTurnEffect($this->cardID, $this->controller);
    return "";
  }

  function OnAttackEffect($cardID, $i) {
    AddLayer("TRIGGER", $this->controller, $this->cardID, );
  }

  function ProcessTrigger($uniqueID, $target = '-', $additionalCosts = '-', $from = '-') {
    global $CombatChain, $CurrentTurnEffects;
    if ($additionalCosts == "FAILURE") {
      WriteLog("🎰The house always wins", highlight:true);
      PlayerLoseHealth(GetHealth($this->controller), $this->controller, true); //Your own gamble, logged as life lost instead of opponent damage
    }
    else {
      if (SubtypeContains($CombatChain->AttackCard()->ID(), "Sword")) {
        WriteLog("🪙Player $this->controller is going all in!");
        $Effect = $CurrentTurnEffects->FindEffect($this->cardID);
        $goldIndices = explode(",", GetGoldIndices($this->controller));
        $num = 0;
        for ($i = count($goldIndices) - 1; $i >=0; --$i) {
          if ($goldIndices[$i] != "") {
            MZDestroy($this->controller, $goldIndices[$i]);
            ++$num;
          }
        }
        $Effect->Replace("$this->cardID-$num");
      }
    }
  }

  function CombatEffectActive($parameter = '-', $defendingCard = '', $flicked = false) {
    global $CombatChain;
    return SubtypeContains($CombatChain->AttackCard()->ID(), "Sword");
  }

  function EffectPowerModifier($param, $attached = false) {
    return $param == "-" ? 0 : 2 * intval($param);
  }

  function ResolutionStepEffectTriggers($parameter, $index) {
    global $CCS_DamageDealt, $combatChainState, $CombatChain;
    if (IsCombatEffectActive($this->cardID, effectIndex:$index) && GetCombatChainState($CCS_DamageDealt) == 0)
      AddLayer("TRIGGER", $this->controller, $this->cardID, "-", "FAILURE");
  }
}


class big_slick extends BaseCard {
  function PlayAbility() {
    AddCurrentTurnEffect($this->cardID, $this->controller);
  }

  function CombatEffectActive() {
    global $CombatChain;
    return SubtypeContains($CombatChain->AttackCard()->ID(), "Sword");
  }

  function OnAttackEffect($i) {
    global $CombatChain;
    $Effect = new CurrentEffect($i);
    if (SubtypeContains($CombatChain->AttackCard()->ID(), "Sword") && $Effect->EffectID() == $this->cardID)
    AddLayer("TRIGGER", $this->controller, $this->cardID);
    return false;
  }

  function ProcessTrigger() {
    AddCurrentTurnEffect("$this->cardID-WAGER", $this->controller, from:"PLAY"); // contains the wager effect
    AddOnWagerEffects();
  }

  function WonWager($wonWager) {
    Draw($wonWager);
  }

  function IsWagerEffect($index) {
    $Effect = new CurrentEffect($index);
    return $Effect->EffectID() == "$this->cardID-WAGER"; // no -WAGER or -BUFF
  }
}

class big_slick_red extends Card {
  function __construct($controller) {
    $this->cardID = "big_slick_red";
    $this->controller = $controller;
    $this->baseCard = new big_slick($this->cardID, $this->controller);
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    $this->baseCard->PlayAbility();
    return "";
  }

  function CombatEffectActive($parameter = '-', $defendingCard = '', $flicked = false) {
    return $this->baseCard->CombatEffectActive();
  }

  function EffectPowerModifier($param, $attached = false) {
    return $param != "WAGER" ? 5 : 0;
  }

  function OnAttackEffect($cardID, $i) {
    $this->baseCard->OnAttackEffect($i);
  }

  function ProcessTrigger($uniqueID, $target = '-', $additionalCosts = '-', $from = '-') {
    $this->baseCard->ProcessTrigger();
  }

  function WonWager($wonWager, $amount) {
    $this->baseCard->WonWager($wonWager);
  }

  function IsWagerEffect($index) {
    return $this->baseCard->IsWagerEffect($index);
  }
}

class big_slick_yellow extends Card {
  function __construct($controller) {
    $this->cardID = "big_slick_yellow";
    $this->controller = $controller;
    $this->baseCard = new big_slick($this->cardID, $this->controller);
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    $this->baseCard->PlayAbility();
    return "";
  }

  function CombatEffectActive($parameter = '-', $defendingCard = '', $flicked = false) {
    return $this->baseCard->CombatEffectActive();
  }

  function EffectPowerModifier($param, $attached = false) {
    return $param != "WAGER" ? 4 : 0;
  }

  function OnAttackEffect($cardID, $i) {
    $this->baseCard->OnAttackEffect($i);
  }

  function ProcessTrigger($uniqueID, $target = '-', $additionalCosts = '-', $from = '-') {
    $this->baseCard->ProcessTrigger();
  }

  function WonWager($wonWager, $amount) {
    $this->baseCard->WonWager($wonWager);
  }

  function IsWagerEffect($index) {
    return $this->baseCard->IsWagerEffect($index);
  }
}

class big_slick_blue extends Card {
  function __construct($controller) {
    $this->cardID = "big_slick_blue";
    $this->controller = $controller;
    $this->baseCard = new big_slick($this->cardID, $this->controller);
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    $this->baseCard->PlayAbility();
    return "";
  }

  function CombatEffectActive($parameter = '-', $defendingCard = '', $flicked = false) {
    return $this->baseCard->CombatEffectActive();
  }

  function EffectPowerModifier($param, $attached = false) {
    return $param != "WAGER" ? 3 : 0;
  }

  function OnAttackEffect($cardID, $i) {
    $this->baseCard->OnAttackEffect($i);
  }

  function ProcessTrigger($uniqueID, $target = '-', $additionalCosts = '-', $from = '-') {
    $this->baseCard->ProcessTrigger();
  }

  function WonWager($wonWager, $amount) {
    $this->baseCard->WonWager($wonWager);
  }

  function IsWagerEffect($index) {
    return $this->baseCard->IsWagerEffect($index);
  }
}

class check_raise extends BaseCard {
  function PlayAbility() {
    AddCurrentTurnEffect($this->cardID, $this->controller);
  }

  function CombatEffectActive() {
    global $combatChainState, $CCS_WagersThisLink;
    // technically wrong, it should trigger and create a new effect that's active, but I can't
    // see any strategic difference
    return GetCombatChainState($CCS_WagersThisLink) > 0;
  }
}

class check_raise_red extends Card {
  function __construct($controller) {
    $this->cardID = "check_raise_red";
    $this->controller = $controller;
    $this->baseCard = new check_raise($this->cardID, $this->controller);
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    $this->baseCard->PlayAbility();
    return "";
  }

  function CombatEffectActive($parameter = '-', $defendingCard = '', $flicked = false) {
    return $this->baseCard->CombatEffectActive();
  }

  function EffectPowerModifier($param, $attached = false) {
    return 4;
  }
}

class check_raise_yellow extends Card {
  function __construct($controller) {
    $this->cardID = "check_raise_yellow";
    $this->controller = $controller;
    $this->baseCard = new check_raise($this->cardID, $this->controller);
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    $this->baseCard->PlayAbility();
    return "";
  }

  function CombatEffectActive($parameter = '-', $defendingCard = '', $flicked = false) {
    return $this->baseCard->CombatEffectActive();
  }

  function EffectPowerModifier($param, $attached = false) {
    return 3;
  }
}

class check_raise_blue extends Card {
  function __construct($controller) {
    $this->cardID = "check_raise_blue";
    $this->controller = $controller;
    $this->baseCard = new check_raise($this->cardID, $this->controller);
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    $this->baseCard->PlayAbility();
    return "";
  }

  function CombatEffectActive($parameter = '-', $defendingCard = '', $flicked = false) {
    return $this->baseCard->CombatEffectActive();
  }

  function EffectPowerModifier($param, $attached = false) {
    return 2;
  }
}

class below_the_belt_red extends Card {
  function __construct($controller) {
    $this->cardID = "below_the_belt_red";
    $this->controller = $controller;
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    AddCurrentTurnEffect($this->cardID, $this->controller);
    return "";
  }

  function CombatEffectActive($parameter = '-', $defendingCard = '', $flicked = false) {
    global $CombatChain;
    return SubtypeContains($CombatChain->AttackCard()->ID(), "Sword");
  }

  function EffectPowerModifier($param, $attached = false) {
    return 4;
  }

  function AddEffectHitTrigger($source = '-', $fromCombat = true, $target = '-', $parameter = '-', $check = false) {
    global $defPlayer;
    $DefHeroChar = new CharacterCard(0, $defPlayer);
    if (ClassContains($DefHeroChar->CardID(), "WARRIOR", $defPlayer))
      return HeroHitTrigger($this->controller, $this->cardID, $check, true);
    else
      return false;
  }

  function EffectHitEffect($from, $source = '-', $effectSource = '-', $param = '-', $mode = '-', $target = '-') {
    ArsenalChooseAndDestroy($this->controller);
  }
}

class steel_to_the_dome_red extends Card {
  function __construct($controller) {
    $this->cardID = "steel_to_the_dome_red";
    $this->controller = $controller;
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    AddCurrentTurnEffect($this->cardID, $this->controller);
    return "";
  }

  function CombatEffectActive($parameter = '-', $defendingCard = '', $flicked = false) {
    global $CombatChain;
    return SubtypeContains($CombatChain->AttackCard()->ID(), "Sword");
  }

  function EffectPowerModifier($param, $attached = false) {
    return 4;
  }

  function AddEffectHitTrigger($source = '-', $fromCombat = true, $target = '-', $parameter = '-', $check = false) {
    global $defPlayer;
    $DefHeroChar = new CharacterCard(0, $defPlayer);
    if (ClassContains($DefHeroChar->CardID(), "WARRIOR", $defPlayer))
      return HeroHitTrigger($this->controller, $this->cardID, $check, true);
    else
      return false;
  }

  function EffectHitEffect($from, $source = '-', $effectSource = '-', $param = '-', $mode = '-', $target = '-') {
    global $defPlayer;
    PummelHit($defPlayer);
  }
}

class peaceful_sanctuary_red extends Card {
  function __construct($controller) {
    $this->cardID = "peaceful_sanctuary_red";
    $this->controller = $controller;
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    return "";
  }

  function BeginningActionPhaseAbility($index) {
    $AuraCard = new AuraCard($index, $this->controller);
    AddLayer("TRIGGER", $this->controller, $this->cardID, uniqueID: $AuraCard->UniqueID());
  }

  function ProcessTrigger($uniqueID, $target = '-', $additionalCosts = '-', $from = '-') {
    $Auras = new Auras($this->controller);
    $AuraCard = $Auras->FindCardUID($uniqueID);
    $AuraCard->Destroy();
  }
}

class rest_before_battle_yellow extends Card {
  function __construct($controller) {
    $this->cardID = "rest_before_battle_yellow";
    $this->controller = $controller;
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    return "";
  }

  function IsPlayRestricted(&$restriction, $from = '', $index = -1, $resolutionCheck = false) {
    global $CS_AttacksWithWeapon;
    return GetClassState($this->controller, $CS_AttacksWithWeapon) == 0;
  }

  function StartTurnAbility($index) {
    $AuraCard = new AuraCard($index, $this->controller);
    AddLayer("TRIGGER", $this->controller, $this->cardID, uniqueID:$AuraCard->UniqueID());
  }

  function ProcessTrigger($uniqueID, $target = '-', $additionalCosts = '-', $from = '-') {
    $Auras = new Auras($this->controller);
    $AuraCard = $Auras->FindCardUID($uniqueID);
    if ($AuraCard->Index() != -1) {
      $AuraCard->Destroy();
      Draw($this->controller, false);
    }
  }
}

class lessons_learned_blue extends Card {
  function __construct($controller) {
    $this->cardID = "lessons_learned_blue";
    $this->controller = $controller;
  }

  private
  function GetInds($names) {
    $inds = [];
    $cardIDs = [];
    $discard = GetDiscard($this->controller);
    $discardPieces = DiscardPieces();
    $discardCount = count($discard);
    for ($i = 0; $i < $discardCount; $i += $discardPieces) {
      if (!isFaceDownMod($discard[$i + 2]) && TypeContains($discard[$i], "AR")) {
        $name = GamestateSanitize(CardName($discard[$i]));
        if (!in_array($name, $names) && !in_array($discard[$i], $cardIDs)) {
          $inds[] = "MYDISCARD-$i";
          $cardIDs[] = $discard[$i];
        }
      }
    }
    return implode(",", $inds);
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    global $CS_AdditionalCosts;
    $maxChoosable = (SearchCurrentTurnEffects("amnesia_red", $this->controller)) ? 0 : 3;
    for ($i = 0; $i < $maxChoosable; ++$i) {
      Await($this->controller, $this->cardID, "indices", mode:"inds", subsequent:$i>0);
      Await($this->controller, "ChooseMultiZone", may:true, context:"Return an attack reaction to your deck (or pass)");
      Await($this->controller, $this->cardID);
    }
    Await($this->controller, "ShuffleDeck", subsequent:0);
    Await($this->controller, "SetClassState", piece:$CS_AdditionalCosts, value:"-", final:true);
    return "";
  }

  function SpecificLogic() {
    global $dqVars, $CS_AdditionalCosts;
    $mode = $dqVars["mode"] ?? "shuffle";
    $names = GetClassState($this->controller, $CS_AdditionalCosts);
    $names = $names == "-" ? [] : explode("~", $names);
    if ($mode == "inds") {
      $inds = $this->GetInds($names);
      return $inds;
    }
    elseif ($mode == "shuffle") {
      $index = $dqVars["MZIndex"] ?? "-";
      $discardIndex = explode("-", $index)[1] ?? -1;
      if ($discardIndex != -1) {
        $discard = new Discard($this->controller);
        $deck = new Deck($this->controller);
        $chosenCard = $discard->Remove($discardIndex);
        $deck->AddBottom($chosenCard);
        WriteLog(CardLink($this->cardID) . " shuffled " . CardLink($chosenCard) . " into your deck.");
        $deck->Shuffle("-");
        $names[] = GamestateSanitize(CardName($chosenCard));
        SetClassState($this->controller, $CS_AdditionalCosts, implode("~", $names));
      }
    }
  }
}

class longsword_leggings extends Card {
  function __construct($controller) {
    $this->cardID = "longsword_leggings";
    $this->controller = $controller;
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    Await($this->controller, "ChooseMultiZone", "cardID", indices:"CARDID-blade_dance,CARDID-flurry", context:"create a token", subsequent:0);
    Await($this->controller, "PlayAura", final:true);
    return "";
  }

  function PayAdditionalCosts($from, $index = '-') {
    $CharCard = new CharacterCard($index, $this->controller);
    $CharCard->Destroy();
  }

  function AbilityType($index = -1, $from = '-') {
    return "A";
  }
}

class thwart_yellow extends Card {
  function __construct($controller) {
    $this->cardID = "thwart_yellow";
    $this->controller = $controller;
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    return "";
  }

  function OnBlockResolveEffects($blockedFromHand, $i, $start) {
    AddLayer("TRIGGER", $this->controller, $this->cardID);
  }

  function ProcessTrigger($uniqueID, $target = '-', $additionalCosts = '-', $from = '-') {
    global $combatChainState, $CCS_NumPowerCounters;
    if (IsWeaponAttack()) {
      $Weapon = $this->AttackingWeapon();
      if ($Weapon != null && $Weapon->NumPowerCounters() > 0)
        $Weapon->AddPowerCounters(-$Weapon->NumPowerCounters());
    }
    else {
      if (GetCombatChainState($CCS_NumPowerCounters) > 0)
        SetCombatChainState($CCS_NumPowerCounters, 0);
    }
  }

  private
  function AttackingWeapon() {
    global $CombatChain, $mainPlayer;
    $MainCharacter = new PlayerCharacter($mainPlayer);
    $Auras = new Auras($mainPlayer);
    $AttackingCard = $CombatChain->AttackCard();
    if (TypeContains($AttackingCard->ID(), "W"))
      return $MainCharacter->FindCardUID($AttackingCard->OriginUniqueID());
    elseif (SubtypeContains($AttackingCard->ID(), "Aura"))
      return $Auras->FindCardUID($AttackingCard->OriginUniqueID());
    return null;
  }
}

class take_the_lead_red extends Card {
  function __construct($controller) {
    $this->cardID = "take_the_lead_red";
    $this->controller = $controller;
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    AddCurrentTurnEffect($this->cardID, $this->controller);
    return "";
  }

  function CurrentEffectDamagePrevention($type, $damage, $source, $index, &$remove, $preventable, $amount = false) {
    $prevented = 2;
    if (!$amount) {
      if ($preventable) PlayAura("blade_dance", $this->controller);
      $remove = true;
    }
    return $prevented;
  }
}

class sharp_n_shine extends BaseCard {
  function PayAdditionalCosts() {
    $search = "MYCHAR:subtype=Sword";
    AddDecisionQueue("SETDQCONTEXT", $this->controller, "Choose a sword to sharpen");
    AddDecisionQueue("MULTIZONEINDICES", $this->controller, $search, 1);
    AddDecisionQueue("CHOOSEMULTIZONE", $this->controller, "<-", 1);
    AddDecisionQueue("SHOWSELECTEDTARGET", $this->controller, "<-", 1);
    AddDecisionQueue("SETLAYERTARGET", $this->controller, $this->cardID, 1);
  }

  function PlayAbility($target, $threshold) {
    $uid = explode("-", $target, 2)[1] ?? -1;
    $index = SearchCharacterForUniqueID($uid, $this->controller);
    if ($index != -1) {
      Sharpen("MYCHAR-$index", $this->controller);
      Await($this->controller, $this->cardID, uid:$uid, threshold:$threshold);
    }
  }

  function SpecificLogic() {
    global $dqVars;
    $uid= $dqVars["uid"];
    $threshold = $dqVars["threshold"];
    $Character = new PlayerCharacter($this->controller);
    $Weapon = $Character->FindCardUID($uid);
    if ($Weapon->NumPowerCounters() >= $threshold) {
      PlayAura("blade_dance", $this->controller, 1, true, effectController:$this->controller, effectSource:$this->cardID);
    }
  }
}

class sharp_n_shine_red extends Card {
  function __construct($controller) {
    $this->cardID = "sharp_n_shine_red";
    $this->controller = $controller;
    $this->baseCard = new sharp_n_shine($this->cardID, $this->controller);
  }

  function PayAdditionalCosts($from, $index = '-') {
    $this->baseCard->PayAdditionalCosts();
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    $this->baseCard->PlayAbility($target, 1);
    return "";
  }

  function SpecificLogic() {
    return $this->baseCard->SpecificLogic();
  }
}

class sharp_n_shine_yellow extends Card {
  function __construct($controller) {
    $this->cardID = "sharp_n_shine_yellow";
    $this->controller = $controller;
    $this->baseCard = new sharp_n_shine($this->cardID, $this->controller);
  }

  function PayAdditionalCosts($from, $index = '-') {
    $this->baseCard->PayAdditionalCosts();
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    $this->baseCard->PlayAbility($target, 2);
    return "";
  }

  function SpecificLogic() {
    return $this->baseCard->SpecificLogic();
  }
}

class sharp_n_shine_blue extends Card {
  function __construct($controller) {
    $this->cardID = "sharp_n_shine_blue";
    $this->controller = $controller;
    $this->baseCard = new sharp_n_shine($this->cardID, $this->controller);
  }

  function PayAdditionalCosts($from, $index = '-') {
    $this->baseCard->PayAdditionalCosts();
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    $this->baseCard->PlayAbility($target, 3);
    return "";
  }

  function SpecificLogic() {
    return $this->baseCard->SpecificLogic();
  }
}

class gutshot extends BaseCard {
  function PlayAbility() {
    AddCurrentTurnEffect($this->cardID, $this->controller);
  }

  function CombatEffectActive() {
    global $CombatChain;
    return SubtypeContains($CombatChain->AttackCard()->ID(), "Sword");
  }

  function OnAttackEffect($i) {
    global $CombatChain;
    $Effect = new CurrentEffect($i);
    if (SubtypeContains($CombatChain->AttackCard()->ID(), "Sword") && $Effect->EffectID() == $this->cardID)
    AddLayer("TRIGGER", $this->controller, $this->cardID);
    return false;
  }

  function ProcessTrigger() {
    AddCurrentTurnEffect("$this->cardID-WAGER", $this->controller, from:"PLAY"); // contains the wager effect
    AddOnWagerEffects();
  }

  function WonWager($wonWager, $amount) {
    PlayAura("blade_dance", $wonWager, $amount);
  }

  function IsWagerEffect($index) {
    $Effect = new CurrentEffect($index);
    return $Effect->EffectID() == "$this->cardID-WAGER"; // no -WAGER or -BUFF
  }
}

class gutshot_red extends Card {
  function __construct($controller) {
    $this->cardID = "gutshot_red";
    $this->controller = $controller;
    $this->baseCard = new gutshot($this->cardID, $this->controller);
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    $this->baseCard->PlayAbility();
    return "";
  }

  function CombatEffectActive($parameter = '-', $defendingCard = '', $flicked = false) {
    return $this->baseCard->CombatEffectActive();
  }

  function EffectPowerModifier($param, $attached = false) {
    return $param != "WAGER" ? 3 : 0;
  }

  function OnAttackEffect($cardID, $i) {
    $this->baseCard->OnAttackEffect($i);
  }

  function ProcessTrigger($uniqueID, $target = '-', $additionalCosts = '-', $from = '-') {
    $this->baseCard->ProcessTrigger();
  }

  function WonWager($wonWager, $amount) {
    $this->baseCard->WonWager($wonWager, $amount);
  }

  function IsWagerEffect($index) {
    return $this->baseCard->IsWagerEffect($index);
  }
}

class gutshot_yellow extends Card {
  function __construct($controller) {
    $this->cardID = "gutshot_yellow";
    $this->controller = $controller;
    $this->baseCard = new gutshot($this->cardID, $this->controller);
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    $this->baseCard->PlayAbility();
    return "";
  }

  function CombatEffectActive($parameter = '-', $defendingCard = '', $flicked = false) {
    return $this->baseCard->CombatEffectActive();
  }

  function EffectPowerModifier($param, $attached = false) {
    return $param != "WAGER" ? 2 : 0;
  }

  function OnAttackEffect($cardID, $i) {
    $this->baseCard->OnAttackEffect($i);
  }

  function ProcessTrigger($uniqueID, $target = '-', $additionalCosts = '-', $from = '-') {
    $this->baseCard->ProcessTrigger();
  }

  function WonWager($wonWager, $amount) {
    $this->baseCard->WonWager($wonWager, $amount);
  }

  function IsWagerEffect($index) {
    return $this->baseCard->IsWagerEffect($index);
  }
}

class gutshot_blue extends Card {
  function __construct($controller) {
    $this->cardID = "gutshot_blue";
    $this->controller = $controller;
    $this->baseCard = new gutshot($this->cardID, $this->controller);
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    $this->baseCard->PlayAbility();
    return "";
  }

  function CombatEffectActive($parameter = '-', $defendingCard = '', $flicked = false) {
    return $this->baseCard->CombatEffectActive();
  }

  function EffectPowerModifier($param, $attached = false) {
    return $param != "WAGER" ? 1 : 0;
  }

  function OnAttackEffect($cardID, $i) {
    $this->baseCard->OnAttackEffect($i);
  }

  function ProcessTrigger($uniqueID, $target = '-', $additionalCosts = '-', $from = '-') {
    $this->baseCard->ProcessTrigger();
  }

  function WonWager($wonWager, $amount) {
    $this->baseCard->WonWager($wonWager, $amount);
  }

  function IsWagerEffect($index) {
    return $this->baseCard->IsWagerEffect($index);
  }
}

class blunt_retort extends Card {
  function __construct($controller) {
    $this->cardID = "blunt_retort";
    $this->controller = $controller;
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    return "";
  }

  function OnBlockResolveEffects($blockedFromHand, $i, $start) {
    if (IsWeaponAttack())
      AddLayer("TRIGGER", $this->controller, $this->cardID);
  }

  function ProcessTrigger($uniqueID, $target = '-', $additionalCosts = '-', $from = '-') {
    $Weapon = $this->AttackingWeapon();
    if ($Weapon != null && $Weapon->NumPowerCounters() > 0) {
      $message = "if_you_want_to_remove_a_counter_from_the_weapon";
      $context = "Choose if you want to remove a +1 counter from the weapon";
      Await($this->controller, "YesNo", message: $message, context: $context, subsequent:0);
      Await($this->controller, $this->cardID, final:true);
    }
  }

  function SpecificLogic() {
    $Weapon = $this->AttackingWeapon();
    if ($Weapon != null && $Weapon->NumPowerCounters() > 0)
      $Weapon->AddPowerCounters(-1);
  }

  private
  function AttackingWeapon() {
    global $CombatChain, $mainPlayer;
    $MainCharacter = new PlayerCharacter($mainPlayer);
    $Auras = new Auras($mainPlayer);
    $AttackingCard = $CombatChain->AttackCard();
    if (TypeContains($AttackingCard->ID(), "W"))
      return $MainCharacter->FindCardUID($AttackingCard->OriginUniqueID());
    elseif (SubtypeContains($AttackingCard->ID(), "Aura"))
      return $Auras->FindCardUID($AttackingCard->OriginUniqueID());
    return null;
  }
}

class edge_laden_plate extends Card {
  function __construct($controller) {
    $this->cardID = "edge_laden_plate";
    $this->controller = $controller;
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    GainResources(1, $this->controller);
    return "";
  }

  function AbilityType($index = -1, $from = '-') {
    return "I";
  }

  function PayAdditionalCosts($from, $index = '-') {
    $CharacterCard = new CharacterCard($index, $this->controller);
    $CharacterCard->Destroy();
  }

  function IsPlayRestricted(&$restriction, $from = '', $index = -1, $resolutionCheck = false) {
    global $CurrentTurnEffects;
    $targets = [];
    $Character = new PlayerCharacter($this->controller);
    $characterCount = $Character->NumCards();
    for ($i = 0; $i < $characterCount; ++$i) {
      $CharacterCard = $Character->Card($i, true);
      if (!SubtypeContains($CharacterCard->CardID(), "Sword")) continue;
      $foundSharpen = $CurrentTurnEffects->FindSpecificEffect("SHARPEN", $CharacterCard->UniqueID());
      if ($foundSharpen->Index() == -1) continue;
      $targets[] = "MYCHAR-" . $CharacterCard->Index();
    }
    return count($targets) == 0;
  }

  function DefaultActiveState() {
    return 1;
  }
}

class duelist_gauntlets extends Card {
  function __construct($controller) {
    $this->cardID = "duelist_gauntlets";
    $this->controller = $controller;
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    global $defPlayer;
    AddCurrentTurnEffect($this->cardID, $defPlayer);
    return "";
  }

  function AbilityType($index = -1, $from = '-') {
    return "AR";
  }

  function AbilityCost() {
    return 1;
  }

  function PayAdditionalCosts($from, $index = '-') {
    $CharacterCard = new CharacterCard($index, $this->controller);
    $CharacterCard->Destroy();
  }

  private
  function GetTargets() {
    return TargetSwordAttack($this->controller);
  }

  function IsPlayRestricted(&$restriction, $from = '', $index = -1, $resolutionCheck = false) {
    return $this->GetTargets() == "";
  }

  function EffectBlockModifier($index, $from, $effectInd) {
    global $CombatChain;
    if (is_numeric($index)) {
      $BlockingCard = $CombatChain->Card($index);
      $blockingCardID = $BlockingCard->ID();
      return TypeContains($blockingCardID, "AR") || TypeContains($blockingCardID, "DR") ? -1 : 0;
    }
    return 0;
  }

  function CombatEffectActive($parameter = '-', $defendingCard = '', $flicked = false) {
    return true;
  }
}

class hot_top extends Card {
  function __construct($controller) {
    $this->cardID = "hot_top";
    $this->controller = $controller;
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    return "";
  }

  function OnBlockResolveEffects($blockedFromHand, $i, $start) {
    if (IsWeaponAttack())
      AddLayer("TRIGGER", $this->controller, $this->cardID);
  }

  function ProcessTrigger($uniqueID, $target = '-', $additionalCosts = '-', $from = '-') {
    Await($this->controller, "MultiZoneIndices", "indices", search:"MYDISCARD:type=AR", subsequent:0);
    Await($this->controller, "ChooseMultiZone", "choice", may:true, context:"Put an attack reaction on top of your deck (or pass)");
    Await($this->controller, $this->cardID, final:true);
  }

  function SpecificLogic() {
    global $dqVars;
    $choice = $dqVars["choice"] ?? "";
    $ind = explode("-", $choice)[1] ?? "";
    if ($ind != "") {
      $DiscardCard = new DiscardCard($ind, $this->controller);
      $Deck = new Deck($this->controller);
      $Deck->AddTop($DiscardCard->CardID());
      $DiscardCard->Remove();
    }
  }
}

class heart_of_bladehold extends Card {
  function __construct($controller) {
    $this->cardID = "heart_of_bladehold";
    $this->controller = $controller;
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    AddCurrentTurnEffect($this->cardID, $this->controller);
    return "";
  }

  function AbilityType($index = -1, $from = '-') {
    return "A";
  }

  function AbilityHasGoAgain($from) {
    return true;
  }

  function PayAdditionalCosts($from, $index = '-') {
    $CharacterCard = new CharacterCard($index, $this->controller);
    $CharacterCard->Destroy();
  }

  function CurrentTurnEffectPaid($cardID, $from, &$remove, $index) {
    global $CS_NumSwordAttacks;
    if (SubtypeContains($cardID, "Sword") && GetClassState($this->controller, $CS_NumSwordAttacks) == 1) {
      $remove = true;
      return true;
    }
    return false;
  }
}

class dealers_grip extends Card {
  function __construct($controller) {
    $this->cardID = "dealers_grip";
    $this->controller = $controller;
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    AddCurrentTurnEffect($this->cardID, $this->controller);
    return "";
  }

  function EffectPowerModifier($param, $attached = false) {
    return 1;
  }

  function CombatEffectActive($parameter = '-', $defendingCard = '', $flicked = false) {
    return true;
  }

  function AbilityType($index = -1, $from = '-') {
    return "AR";
  }

  function AbilityCost() {
    return 2;
  }

  function PayAdditionalCosts($from, $index = '-') {
    $CharacterCard = new CharacterCard($index, $this->controller);
    $CharacterCard->Destroy();
  }

  function IsPlayRestricted(&$restriction, $from = '', $index = -1, $resolutionCheck = false) {
    global $CCS_WagersThisLink, $combatChainState;
    return GetCombatChainState($CCS_WagersThisLink) == 0;
  }
}

class display_of_artistry extends BaseCard {
  function PlayAbility() {
    global $CurrentTurnEffects, $CombatChain, $defPlayer;
    $AttackCard = $CombatChain->AttackCard();
    $foundSharpen = $CurrentTurnEffects->FindSpecificEffect("SHARPEN", $AttackCard->OriginUniqueID());
    AddCurrentTurnEffect($this->cardID, $this->controller);
    if ($foundSharpen->Index() != -1)
      AddCurrentTurnEffect("$this->cardID-SHARP", $defPlayer);
  }

  function CombatEffectActive() {
    return true;
  }

  function EffectPowerModifier($param, $val) {
    return $param != "SHARP" ? $val : 0;
  }

  function EffectBlockModifier($index, $effectInd) {
    global $CombatChain;
    $Effect = new CurrentEffect($effectInd);
    if ($Effect->EffectID() != "$this->cardID-SHARP") return 0;
    if (is_numeric($index)) {
      $BlockingCard = $CombatChain->Card($index);
      $blockingCardID = $BlockingCard->ID();
      return TypeContains($blockingCardID, "AR") || TypeContains($blockingCardID, "DR") ? -1 : 0;
    }
    return 0;
  }

  function IsPlayRestricted() {
    return !IsWeaponAttack();
  }
}

class display_of_artistry_red extends Card {
  function __construct($controller) {
    $this->cardID = "display_of_artistry_red";
    $this->controller = $controller;
    $this->baseCard = new display_of_artistry($this->cardID, $this->controller);
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    $this->baseCard->PlayAbility();
    return "";
  }

  function CombatEffectActive($parameter = '-', $defendingCard = '', $flicked = false) {
    return $this->baseCard->CombatEffectActive();
  }

  function EffectPowerModifier($param, $attached = false) {
    return $this->baseCard->EffectPowerModifier($param, 3);
  }

  function EffectBlockModifier($index, $from, $effectInd) {
    $ret = $this->baseCard->EffectBlockModifier($index, $effectInd);
    return $ret;
  }

  function IsPlayRestricted(&$restriction, $from = '', $index = -1, $resolutionCheck = false) {
    return $this->baseCard->IsPlayRestricted();
  }
}

class display_of_artistry_yellow extends Card {
  function __construct($controller) {
    $this->cardID = "display_of_artistry_yellow";
    $this->controller = $controller;
    $this->baseCard = new display_of_artistry($this->cardID, $this->controller);
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    $this->baseCard->PlayAbility();
    return "";
  }

  function CombatEffectActive($parameter = '-', $defendingCard = '', $flicked = false) {
    return $this->baseCard->CombatEffectActive();
  }

  function EffectPowerModifier($param, $attached = false) {
    return $this->baseCard->EffectPowerModifier($param, 2);
  }

  function EffectBlockModifier($index, $from, $effectInd) {
    $ret = $this->baseCard->EffectBlockModifier($index, $effectInd);
    return $ret;
  }

  function IsPlayRestricted(&$restriction, $from = '', $index = -1, $resolutionCheck = false) {
    return $this->baseCard->IsPlayRestricted();
  }
}

class display_of_artistry_blue extends Card {
  function __construct($controller) {
    $this->cardID = "display_of_artistry_blue";
    $this->controller = $controller;
    $this->baseCard = new display_of_artistry($this->cardID, $this->controller);
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    $this->baseCard->PlayAbility();
    return "";
  }

  function CombatEffectActive($parameter = '-', $defendingCard = '', $flicked = false) {
    return $this->baseCard->CombatEffectActive();
  }

  function EffectPowerModifier($param, $attached = false) {
    return $this->baseCard->EffectPowerModifier($param, 1);
  }

  function EffectBlockModifier($index, $from, $effectInd) {
    $ret = $this->baseCard->EffectBlockModifier($index, $effectInd);
    return $ret;
  }

  function IsPlayRestricted(&$restriction, $from = '', $index = -1, $resolutionCheck = false) {
    return $this->baseCard->IsPlayRestricted();
  }
}

class quicksilver_dance_blue extends Card {
  function __construct($controller) {
    $this->cardID = "quicksilver_dance_blue";
    $this->controller = $controller;
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    global $CombatChain, $ChainLinks;
    $obj = MZIndexToObject($this->controller, $target);
    if ($obj != "" && method_exists($obj, "OriginUniqueID")) {
      $uid = $obj->OriginUniqueID();
      if (TypeContains($obj->ID(), "W")) {
        $Character = new PlayerCharacter($this->controller);
        $Weapon = $Character->FindCardUID($uid);
      }
      elseif (SubtypeContains($obj->ID(), "Aura")) {
        $Auras = new Auras($this->controller);
        $Weapon = $Auras->FindCardUID($uid);
      }
      if ($Weapon->NumPowerCounters() > 0) {
        $Weapon->AddPowerCounters(-1);
        PlayAura("blade_dance", $this->controller);
        Draw($this->controller);
      }
    }
    return "";
  }

  private
  function GetTargets() {
    $attacks = TargetAttack($this->controller);
    $targets = [];
    foreach ($attacks as $attack) {
      $obj = MZIndexToObject($this->controller, $attack);
      if ($obj == "") continue;
      if (TypeContains($obj->ID(), "W"))
        $targets[] = $attack;
      // account for auras here sometime
    }
    return $targets;
  }

  function IsPlayRestricted(&$restriction, $from = '', $index = -1, $resolutionCheck = false) {
    return count($this->GetTargets()) == 0;
  }

  function PayAdditionalCosts($from, $index = '-') {
    $targets = implode(",", $this->GetTargets());
    Await($this->controller, "ChooseMultiZone", "index", indices:$targets, context: "Choose target weapon attack", subsequent:0);
    Await($this->controller, "SetLayerTarget", layerID:$this->cardID, final:true);
  }
}

class crimson_waltz_yellow extends Card {
  function __construct($controller) {
    $this->cardID = "crimson_waltz_yellow";
    $this->controller = $controller;
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    AddCurrentTurnEffect($this->cardID, $this->controller);
    return "";
  }

  function CombatEffectActive($parameter = '-', $defendingCard = '', $flicked = false) {
    global $CombatChain;
    return SubtypeContains($CombatChain->AttackCard()->ID(), "Sword");
  }

  function EffectPowerModifier($param, $attached = false) {
    return 4;
  }

  function OnAttackEffect($cardID, $i) {
    global $CombatChain;
    if (SubtypeContains($CombatChain->AttackCard()->ID(), "Sword"))
      AddLayer("TRIGGER", $this->controller, $this->cardID);
  }

  function ProcessTrigger($uniqueID, $target = '-', $additionalCosts = '-', $from = '-') {
    DrawAndPutBack($this->controller, $this->cardID);
  }
}

class off_beat_blue extends Card {
  private $search;
  function __construct($controller) {
    $this->cardID = "off_beat_blue";
    $this->controller = $controller;
    $this->search = "MYCHAR:subtype=Sword";
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    foreach (["blade_dance", "flurry"] as $token) {
      Await($this->controller, "MultiZoneIndices", "indices", search:"MYAURAS:isSameName=$token&THEIRAURAS:isSameName=$token", subsequent:0);
      Await($this->controller, "ChooseMultiZone", "MZInd", may:true, context:"Destroy a " . CardLink($token) . " to sharpen your sword?");
      Await($this->controller, "MZDestroy");
      Await($this->controller, $this->cardID, target:$target, final:true);
    }
    return "";
  }

  function SpecificLogic() {
    global $dqVars;
    $target = explode("-", $dqVars["target"])[1] ?? "-";
    $Character = new PlayerCharacter($this->controller);
    $Sword = $Character->FindCardUID($target);
    if ($Sword->Index() != -1)
      Sharpen("MYCHAR-" . $Sword->Index(), $this->controller);
  }

  function PayAdditionalCosts($from, $index = '-') {
    AddDecisionQueue("MULTIZONEINDICES", $this->controller, $this->search, 1);
    AddDecisionQueue("SETDQCONTEXT", $this->controller, "Choose a sword to sharpen", 1);
    AddDecisionQueue("CHOOSEMULTIZONE", $this->controller, "<-", 1);
    AddDecisionQueue("SHOWSELECTEDTARGET", $this->controller, "<-", 1);
    AddDecisionQueue("SETLAYERTARGET", $this->controller, $this->cardID, 1);
  }

  function IsPlayRestricted(&$restriction, $from = '', $index = -1, $resolutionCheck = false) {
    return MultiZoneIndices($this->controller, $this->search) == "";
  }
}

class shatter_the_weakpoint_red extends Card {
  function __construct($controller) {
    $this->cardID = "shatter_the_weakpoint_red";
    $this->controller = $controller;
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    AddCurrentTurnEffect($this->cardID, $this->controller);
    return "";
  }

  function CombatEffectActive($parameter = '-', $defendingCard = '', $flicked = false) {
    global $CombatChain;
    return SubtypeContains($CombatChain->AttackCard()->ID(), "Sword");
  }

  function EffectPowerModifier($param, $attached = false) {
    return 4;
  }

  function AddEffectHitTrigger($source = '-', $fromCombat = true, $target = '-', $parameter = '-', $check = false) {
    global $defPlayer;
    $DefHeroChar = new CharacterCard(0, $defPlayer);
    if (ClassContains($DefHeroChar->CardID(), "WARRIOR", $defPlayer))
      return HeroHitTrigger($this->controller, $this->cardID, $check, true);
    else
      return false;
  }

  function EffectHitEffect($from, $source = '-', $effectSource = '-', $param = '-', $mode = '-', $target = '-') {
    global $defPlayer;
    $inds = [];
    $defChar = new PlayerCharacter($defPlayer);
    $characterCount = $defChar->NumCards();
    for ($i = 0; $i < $characterCount; ++$i) {
      $CharCard = $defChar->Card($i, true);
      $cardID = $CharCard->CardID();
      $baseBlock = BlockValue($cardID);
      $defVal = $baseBlock + $CharCard->NumDefenseCounters();
      // technically should also check for any effects like shred applying
      if ($defVal <= 0 && $baseBlock > -1)
        $inds[] = "THEIRCHAR-" . $CharCard->Index();
    }
    Await($this->controller, "ChooseMultiZone", "MZInd", indices:implode(",", $inds), context:"Destroy an equipment");
    Await($this->controller, "MZDestroy", final:true);
  }
}

class a_moments_peace_blue extends Card {
  function __construct($controller) {
    $this->cardID = "a_moments_peace_blue";
    $this->controller = $controller;
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    return "";
  }

  function OnBlockResolveEffects($blockedFromHand, $i, $start) {
    global $CombatChain;
    if (SubtypeContains($CombatChain->AttackCard()->ID(), "Sword"))
      AddLayer("TRIGGER", $this->controller, $this->cardID, $CombatChain->AttackCard()->OriginUniqueID());
  }

  function ProcessTrigger($uniqueID, $target = '-', $additionalCosts = '-', $from = '-') {
    global $mainPlayer, $CombatChain;
    AddCurrentTurnEffect($this->cardID, $mainPlayer, uniqueID:$target);
  }

  function EffectPlayCardRestricted($cardID, $from, $playIndex, $effectIndex) {
    if (($from == "CHAR" || $from == "EQUIP") && is_numeric($playIndex) && $playIndex >= 0) {
      $Weapon = new CharacterCard($playIndex, $this->controller);
      $Effect = new CurrentEffect($effectIndex);
      // the weapon can still attack the allies they control
      if ($Weapon->UniqueID() == $Effect->AppliestoUniqueID() && !HasNonHeroAttackTarget($this->controller == 1 ? 2 : 1))
        return $this->cardID;
    }
    return "";
  }
}

class big_blinder extends BaseCard {
  function __construct($cardID, $controller) {
    parent::__construct($cardID, $controller);
    $this->archetype = new sword_attack_reaction($cardID, $controller);
  }

  function PlayAbility($target) {
    if (explode("-", $target, 2)[0] == "COMBATCHAINLINK") {
      AddCurrentTurnEffect($this->cardID, $this->controller);
      AddOnWagerEffects();
    }
    else
      WriteLog("A past chain link was targeted");
  }

  function WonWager($wonWager, $amount) {
    PlayAura("flurry", $wonWager, $amount);
  }

  function IsPlayRestricted() {
    return $this->archetype->IsPlayRestricted();
  }

  function PayAdditionalCosts() {
    return $this->archetype->PayAdditionalCosts();
  }
}

class big_blinder_red extends Card {
  function __construct($controller) {
    $this->cardID = "big_blinder_red";
    $this->controller = $controller;
    $this->baseCard = new big_blinder($this->cardID, $this->controller);
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    $this->baseCard->PlayAbility($target);
    return "";
  }

  function EffectPowerModifier($param, $attached = false) {
    return 4;
  }

  function IsWagerEffect($index) {
    return true;
  }

  function IsPlayRestricted(&$restriction, $from = '', $index = -1, $resolutionCheck = false) {
    return $this->baseCard->IsPlayRestricted();
  }

  function PayAdditionalCosts($from, $index = '-') {
    return $this->baseCard->PayAdditionalCosts();
  }

  function WonWager($wonWager, $amount) {
    $this->baseCard->WonWager($wonWager, $amount);
  }

  function CombatEffectActive($parameter = '-', $defendingCard = '', $flicked = false) {
    return true;
  }
}

class big_blinder_yellow extends Card {
  function __construct($controller) {
    $this->cardID = "big_blinder_yellow";
    $this->controller = $controller;
    $this->baseCard = new big_blinder($this->cardID, $this->controller);
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    $this->baseCard->PlayAbility($target);
    return "";
  }

  function EffectPowerModifier($param, $attached = false) {
    return 3;
  }

  function IsWagerEffect($index) {
    return true;
  }

  function IsPlayRestricted(&$restriction, $from = '', $index = -1, $resolutionCheck = false) {
    return $this->baseCard->IsPlayRestricted();
  }

  function PayAdditionalCosts($from, $index = '-') {
    return $this->baseCard->PayAdditionalCosts();
  }

  function WonWager($wonWager, $amount) {
    $this->baseCard->WonWager($wonWager, $amount);
  }

  function CombatEffectActive($parameter = '-', $defendingCard = '', $flicked = false) {
    return true;
  }
}

class big_blinder_blue extends Card {
  function __construct($controller) {
    $this->cardID = "big_blinder_blue";
    $this->controller = $controller;
    $this->baseCard = new big_blinder($this->cardID, $this->controller);
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    $this->baseCard->PlayAbility($target);
    return "";
  }

  function EffectPowerModifier($param, $attached = false) {
    return 2;
  }

  function IsWagerEffect($index) {
    return true;
  }

  function IsPlayRestricted(&$restriction, $from = '', $index = -1, $resolutionCheck = false) {
    return $this->baseCard->IsPlayRestricted();
  }

  function PayAdditionalCosts($from, $index = '-') {
    return $this->baseCard->PayAdditionalCosts();
  }

  function WonWager($wonWager, $amount) {
    $this->baseCard->WonWager($wonWager, $amount);
  }

  function CombatEffectActive($parameter = '-', $defendingCard = '', $flicked = false) {
    return true;
  }
}

class small_blinder extends BaseCard {
  function __construct($cardID, $controller) {
    parent::__construct($cardID, $controller);
    $this->archetype = new sword_attack_reaction($cardID, $controller);
  }

  function PlayAbility($target) {
    if (explode("-", $target, 2)[0] == "COMBATCHAINLINK") {
      AddCurrentTurnEffect($this->cardID, $this->controller);
      AddOnWagerEffects();
    }
    else
      WriteLog("A past chain link was targeted");
  }

  function WonWager($wonWager, $amount) {
    PlayAura("blade_dance", $wonWager, $amount);
  }

  function IsPlayRestricted() {
    return $this->archetype->IsPlayRestricted();
  }

  function PayAdditionalCosts() {
    return $this->archetype->PayAdditionalCosts();
  }
}

class small_blinder_red extends Card {
  function __construct($controller) {
    $this->cardID = "small_blinder_red";
    $this->controller = $controller;
    $this->baseCard = new small_blinder($this->cardID, $this->controller);
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    $this->baseCard->PlayAbility($target);
    return "";
  }

  function EffectPowerModifier($param, $attached = false) {
    return 4;
  }

  function IsWagerEffect($index) {
    return true;
  }

  function IsPlayRestricted(&$restriction, $from = '', $index = -1, $resolutionCheck = false) {
    return $this->baseCard->IsPlayRestricted();
  }

  function PayAdditionalCosts($from, $index = '-') {
    return $this->baseCard->PayAdditionalCosts();
  }

  function WonWager($wonWager, $amount) {
    $this->baseCard->WonWager($wonWager, $amount);
  }

  function CombatEffectActive($parameter = '-', $defendingCard = '', $flicked = false) {
    return true;
  }
}

class small_blinder_yellow extends Card {
  function __construct($controller) {
    $this->cardID = "small_blinder_yellow";
    $this->controller = $controller;
    $this->baseCard = new small_blinder($this->cardID, $this->controller);
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    $this->baseCard->PlayAbility($target);
    return "";
  }

  function EffectPowerModifier($param, $attached = false) {
    return 3;
  }

  function IsWagerEffect($index) {
    return true;
  }

  function IsPlayRestricted(&$restriction, $from = '', $index = -1, $resolutionCheck = false) {
    return $this->baseCard->IsPlayRestricted();
  }

  function PayAdditionalCosts($from, $index = '-') {
    return $this->baseCard->PayAdditionalCosts();
  }

  function WonWager($wonWager, $amount) {
    $this->baseCard->WonWager($wonWager, $amount);
  }

  function CombatEffectActive($parameter = '-', $defendingCard = '', $flicked = false) {
    return true;
  }
}

class small_blinder_blue extends Card {
  function __construct($controller) {
    $this->cardID = "small_blinder_blue";
    $this->controller = $controller;
    $this->baseCard = new small_blinder($this->cardID, $this->controller);
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    $this->baseCard->PlayAbility($target);
    return "";
  }

  function EffectPowerModifier($param, $attached = false) {
    return 2;
  }

  function IsWagerEffect($index) {
    return true;
  }

  function IsPlayRestricted(&$restriction, $from = '', $index = -1, $resolutionCheck = false) {
    return $this->baseCard->IsPlayRestricted();
  }

  function PayAdditionalCosts($from, $index = '-') {
    return $this->baseCard->PayAdditionalCosts();
  }

  function WonWager($wonWager, $amount) {
    $this->baseCard->WonWager($wonWager, $amount);
  }

  function CombatEffectActive($parameter = '-', $defendingCard = '', $flicked = false) {
    return true;
  }
}

class carve_up_yellow extends Card {
  function __construct($controller) {
    $this->cardID = "carve_up_yellow";
    $this->controller = $controller;
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    AddCurrentTurnEffect($this->cardID, $this->controller);
    return "";
  }

  function CombatEffectActive($parameter = '-', $defendingCard = '', $flicked = false) {
    return true;
  }

  function IsPlayRestricted(&$restriction, $from = '', $index = -1, $resolutionCheck = false) {
    return !IsWeaponAttack();
  }

  function AddEffectHitTrigger($source = '-', $fromCombat = true, $target = '-', $parameter = '-', $check = false) {
    return HeroHitTrigger($this->controller, $this->cardID, $check, true);
  }

  function EffectHitEffect($from, $source = '-', $effectSource = '-', $param = '-', $mode = '-', $target = '-') {
    global $CCS_WeaponIndex, $combatChainState;
    $Weapon = new CharacterCard(GetCombatChainState($CCS_WeaponIndex), $this->controller);
    if ($Weapon->NumPowerCounters() > 0) {
      $message = "if_you_want_to_destroy_arsenal";
      $context = "Choose if you want to remove a counter from your weapon to destroy their arsenal";
      Await($this->controller, "YesNo", message: $message, context: $context, subsequent:0);
      Await($this->controller, $this->cardID, final:true);
    }
  }

  function SpecificLogic() {
    global $CCS_WeaponIndex, $combatChainState, $dqVars;
    $Weapon = new CharacterCard(GetCombatChainState($CCS_WeaponIndex), $this->controller);
    $Weapon->AddPowerCounters(-1);
    ArsenalChooseAndDestroy($this->controller);
  }
}

class dice_up_blue extends Card {
  function __construct($controller) {
    $this->cardID = "dice_up_blue";
    $this->controller = $controller;
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    AddCurrentTurnEffect($this->cardID, $this->controller);
    return "";
  }

  function CombatEffectActive($parameter = '-', $defendingCard = '', $flicked = false) {
    return true;
  }

  function IsPlayRestricted(&$restriction, $from = '', $index = -1, $resolutionCheck = false) {
    return !IsWeaponAttack();
  }

  function AddEffectHitTrigger($source = '-', $fromCombat = true, $target = '-', $parameter = '-', $check = false) {
    return HeroHitTrigger($this->controller, $this->cardID, $check, true);
  }

  function EffectHitEffect($from, $source = '-', $effectSource = '-', $param = '-', $mode = '-', $target = '-') {
    global $CCS_WeaponIndex, $combatChainState;
    $Weapon = new CharacterCard(GetCombatChainState($CCS_WeaponIndex), $this->controller);
    if ($Weapon->NumPowerCounters() > 0) {
      $message = "if_you_want_to_destroy_an_aura";
      $context = "Choose if you want to remove a counter from your weapon to destroy an aura they control";
      Await($this->controller, "YesNo", message: $message, context: $context, subsequent:0);
      Await($this->controller, "MultiZoneIndices", "indices", search:"THEIRAURAS");
      Await($this->controller, "ChooseMultiZone", "MZInd", context: "Destroy an Aura");
      Await($this->controller, "MZDestroy");
      Await($this->controller, $this->cardID, final:true);
    }
  }

  function SpecificLogic() {
    global $CCS_WeaponIndex, $combatChainState, $dqVars;
    $Weapon = new CharacterCard(GetCombatChainState($CCS_WeaponIndex), $this->controller);
    $Weapon->AddPowerCounters(-1);
  }
}

class slice_up_red extends Card {
  function __construct($controller) {
    $this->cardID = "slice_up_red";
    $this->controller = $controller;
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    AddCurrentTurnEffect($this->cardID, $this->controller);
    return "";
  }

  function CombatEffectActive($parameter = '-', $defendingCard = '', $flicked = false) {
    return true;
  }

  function IsPlayRestricted(&$restriction, $from = '', $index = -1, $resolutionCheck = false) {
    return !IsWeaponAttack();
  }

  function AddEffectHitTrigger($source = '-', $fromCombat = true, $target = '-', $parameter = '-', $check = false) {
    return HeroHitTrigger($this->controller, $this->cardID, $check, true);
  }

  function EffectHitEffect($from, $source = '-', $effectSource = '-', $param = '-', $mode = '-', $target = '-') {
    global $CCS_WeaponIndex, $combatChainState;
    $Weapon = new CharacterCard(GetCombatChainState($CCS_WeaponIndex), $this->controller);
    if ($Weapon->NumPowerCounters() > 0) {
      $message = "if_you_want_to_pummel";
      $context = "Choose if you want to remove a counter from your weapon to have the defending player discard";
      Await($this->controller, "YesNo", message: $message, context: $context, subsequent:0);
      Await($this->controller, $this->cardID, final:true);
    }
  }

  function SpecificLogic() {
    global $CCS_WeaponIndex, $combatChainState, $dqVars, $defPlayer;
    $Weapon = new CharacterCard(GetCombatChainState($CCS_WeaponIndex), $this->controller);
    $Weapon->AddPowerCounters(-1);
    PummelHit($defPlayer);
  }
}

class jive_blue extends Card {
  function __construct($controller) {
    $this->cardID = "jive_blue";
    $this->controller = $controller;
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    PlayAura("blade_dance", $this->controller);
    return "";
  }
}

class showdown extends BaseCard {
  function PlayAbility() {
    AddCurrentTurnEffect($this->cardID, $this->controller);
  }

  function CombatEffectActive() {
    global $CombatChain;
    return SubtypeContains($CombatChain->AttackCard()->ID(), "Sword");
  }

  function OnAttackEffect($i) {
    global $CombatChain;
    $Effect = new CurrentEffect($i);
    if (SubtypeContains($CombatChain->AttackCard()->ID(), "Sword") && $Effect->EffectID() == $this->cardID)
    AddLayer("TRIGGER", $this->controller, $this->cardID);
    return false;
  }

  function ProcessTrigger() {
    AddCurrentTurnEffect("$this->cardID-WAGER", $this->controller, from:"PLAY"); // contains the wager effect
    AddOnWagerEffects();
  }

  function WonWager($wonWager, $amount) {
    PlayAura("flurry", $wonWager, $amount);
  }

  function IsWagerEffect($index) {
    $Effect = new CurrentEffect($index);
    return $Effect->EffectID() == "$this->cardID-WAGER"; // no -WAGER or -BUFF
  }
}

class showdown_red extends Card {
  function __construct($controller) {
    $this->cardID = "showdown_red";
    $this->controller = $controller;
    $this->baseCard = new showdown($this->cardID, $this->controller);
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    $this->baseCard->PlayAbility();
    return "";
  }

  function CombatEffectActive($parameter = '-', $defendingCard = '', $flicked = false) {
    return $this->baseCard->CombatEffectActive();
  }

  function EffectPowerModifier($param, $attached = false) {
    return $param != "WAGER" ? 3 : 0;
  }

  function OnAttackEffect($cardID, $i) {
    $this->baseCard->OnAttackEffect($i);
  }

  function ProcessTrigger($uniqueID, $target = '-', $additionalCosts = '-', $from = '-') {
    $this->baseCard->ProcessTrigger();
  }

  function WonWager($wonWager, $amount) {
    $this->baseCard->WonWager($wonWager, $amount);
  }

  function IsWagerEffect($index) {
    return $this->baseCard->IsWagerEffect($index);
  }
}

class showdown_yellow extends Card {
  function __construct($controller) {
    $this->cardID = "showdown_yellow";
    $this->controller = $controller;
    $this->baseCard = new showdown($this->cardID, $this->controller);
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    $this->baseCard->PlayAbility();
    return "";
  }

  function CombatEffectActive($parameter = '-', $defendingCard = '', $flicked = false) {
    return $this->baseCard->CombatEffectActive();
  }

  function EffectPowerModifier($param, $attached = false) {
    return $param != "WAGER" ? 2 : 0;
  }

  function OnAttackEffect($cardID, $i) {
    $this->baseCard->OnAttackEffect($i);
  }

  function ProcessTrigger($uniqueID, $target = '-', $additionalCosts = '-', $from = '-') {
    $this->baseCard->ProcessTrigger();
  }

  function WonWager($wonWager, $amount) {
    $this->baseCard->WonWager($wonWager, $amount);
  }

  function IsWagerEffect($index) {
    return $this->baseCard->IsWagerEffect($index);
  }
}

class showdown_blue extends Card {
  function __construct($controller) {
    $this->cardID = "showdown_blue";
    $this->controller = $controller;
    $this->baseCard = new showdown($this->cardID, $this->controller);
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    $this->baseCard->PlayAbility();
    return "";
  }

  function CombatEffectActive($parameter = '-', $defendingCard = '', $flicked = false) {
    return $this->baseCard->CombatEffectActive();
  }

  function EffectPowerModifier($param, $attached = false) {
    return $param != "WAGER" ? 1 : 0;
  }

  function OnAttackEffect($cardID, $i) {
    $this->baseCard->OnAttackEffect($i);
  }

  function ProcessTrigger($uniqueID, $target = '-', $additionalCosts = '-', $from = '-') {
    $this->baseCard->ProcessTrigger();
  }

  function WonWager($wonWager, $amount) {
    $this->baseCard->WonWager($wonWager, $amount);
  }

  function IsWagerEffect($index) {
    return $this->baseCard->IsWagerEffect($index);
  }
}

class heavy_swing_red extends Card {
  function __construct($controller) {
    $this->cardID = "heavy_swing_red";
    $this->controller = $controller;
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    return "";
  }

  function StartTurnAbility($index) {
    $AuraCard = new AuraCard($index, $this->controller);
    AddLayer("TRIGGER", $this->controller, $this->cardID, uniqueID:$AuraCard->UniqueID());
  }

  function ProcessTrigger($uniqueID, $target = '-', $additionalCosts = '-', $from = '-') {
    $Auras = new Auras($this->controller);
    $AuraCard = $Auras->FindCardUID($uniqueID);
    $AuraCard->Destroy();
    AddCurrentTurnEffect($this->cardID, $this->controller);
  }

  function CombatEffectActive($parameter = '-', $defendingCard = '', $flicked = false) {
    global $CombatChain;
    return SubtypeContains($CombatChain->AttackCard()->ID(), "Sword");
  }

  function EffectPowerModifier($param, $attached = false) {
    return 3;
  }
}

class clip_flexor extends Card {
  function __construct($controller) {
    $this->cardID = "clip_flexor";
    $this->controller = $controller;
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    Await($this->controller, "MultiZoneIndices", "indices", search:"MYHAND:type=AR", subsequent:0);
    Await($this->controller, "ChooseMultiZone", "choice", may:true, context:"Add an attack reaction as a blocking card");
    Await($this->controller, $this->cardID, final:true);
    return "";
  }

  function SpecificLogic() {
    global $dqVars;
    $choice = $dqVars["choice"];
    $ind = explode("-", $choice)[1] ?? -1;
    if ($ind != -1)
      AddBlockingFromHand($this->controller, $ind);
  }

  function AbilityType($index = -1, $from = '-') {
    return "DR";
  }

  function PayAdditionalCosts($from, $index = '-') {
    $CharacterCard = new CharacterCard($index, $this->controller);
    $CharacterCard->Destroy();
  }
}

class vigilant_dodgers extends Card {
  function __construct($controller) {
    $this->cardID = "vigilant_dodgers";
    $this->controller = $controller;
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    AddCurrentTurnEffect($this->cardID, $this->controller);
    return "";
  }

  function CurrentEffectDamagePrevention($type, $damage, $source, $index, &$remove, $preventable, $amount = false) {
    return FloatingPrevention($index, $damage, $amount, $remove, $preventable);
  }

  function CurrentTurnEffectUses() {
    return 1;
  }

  function PayAdditionalCosts($from, $index = '-') {
    $CharacterCard = new CharacterCard($index, $this->controller);
    $CharacterCard->Destroy();
  }

  function IsPlayRestricted(&$restriction, $from = '', $index = -1, $resolutionCheck = false) {
    global $CS_WeaponsAttackedWith;
    return GetClassState(1, $CS_WeaponsAttackedWith) == "-" && GetClassState(2, $CS_WeaponsAttackedWith) == "-";
  }

  function AbilityType($index = -1, $from = '-') {
    return "I";
  }
}

class olde_leather_helm extends Card {
  function __construct($controller) {
    $this->cardID = "olde_leather_helm";
    $this->controller = $controller;
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    return "";
  }

  function CardBlockModifier($from, $resourcesPaid, $index) {
    global $CS_NumTimesHeroAttacked;
    return GetClassState($this->controller, $CS_NumTimesHeroAttacked) >= 2 ? 2 : 0;
  }
}

class olde_leather_plate extends Card {
  function __construct($controller) {
    $this->cardID = "olde_leather_plate";
    $this->controller = $controller;
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    return "";
  }

  function CardBlockModifier($from, $resourcesPaid, $index) {
    global $CS_NumTimesHeroAttacked;
    return GetClassState($this->controller, $CS_NumTimesHeroAttacked) >= 2 ? 2 : 0;
  }
}

class olde_leather_gloves extends Card {
  function __construct($controller) {
    $this->cardID = "olde_leather_gloves";
    $this->controller = $controller;
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    return "";
  }

  function CardBlockModifier($from, $resourcesPaid, $index) {
    global $CS_NumTimesHeroAttacked;
    return GetClassState($this->controller, $CS_NumTimesHeroAttacked) >= 2 ? 2 : 0;
  }
}

class olde_leather_boots extends Card {
  function __construct($controller) {
    $this->cardID = "olde_leather_boots";
    $this->controller = $controller;
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    return "";
  }

  function CardBlockModifier($from, $resourcesPaid, $index) {
    global $CS_NumTimesHeroAttacked;
    return GetClassState($this->controller, $CS_NumTimesHeroAttacked) >= 2 ? 2 : 0;
  }
}

class overbear_red extends Card {
  function __construct($controller) {
    $this->cardID = "overbear_red";
    $this->controller = $controller;
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    AddCurrentTurnEffect($this->cardID, $this->controller);
    return "";
  }

  function CombatEffectActive($parameter = '-', $defendingCard = '', $flicked = false) {
    return IsWeaponAttack();
  }

  function DoesEffectGrantDominate($effectIndex) {
    return true;
  }
}

class engage_steel extends BaseCard {
  function PlayAbility() {
    AddCurrentTurnEffect($this->cardID, $this->controller);
  }

  function CombatEffectActive() {
    global $CombatChain;
    return SubtypeContains($CombatChain->AttackCard()->ID(), "Sword");
  }

  function EffectPowerModifier($val) {
    global $CombatChain;
    $defByWarriorCard = false;
    $activeLinkCardCount = $CombatChain->NumCardsActiveLink();
    for ($i = 1; $i < $activeLinkCardCount; ++$i) {
      $LinkCard = $CombatChain->Card($i, true);
      $cardID = $LinkCard->ID();
      if (ClassContains($cardID, "WARRIOR", $LinkCard->PlayerID())) {
        $defByWarriorCard = true;
        break;
      }
    }
    return $defByWarriorCard ? $val + 1 : $val;
  }
}

class engage_steel_red extends Card {
  function __construct($controller) {
    $this->cardID = "engage_steel_red";
    $this->controller = $controller;
    $this->baseCard = new engage_steel($this->cardID, $this->controller);
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    $this->baseCard->PlayAbility();
    return "";
  }

  function CombatEffectActive($parameter = '-', $defendingCard = '', $flicked = false) {
    return $this->baseCard->CombatEffectActive();
  }

  function EffectPowerModifier($param, $attached = false) {
    return $this->baseCard->EffectPowerModifier(3);
  }
}

class engage_steel_yellow extends Card {
  function __construct($controller) {
    $this->cardID = "engage_steel_yellow";
    $this->controller = $controller;
    $this->baseCard = new engage_steel($this->cardID, $this->controller);
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    $this->baseCard->PlayAbility();
    return "";
  }

  function CombatEffectActive($parameter = '-', $defendingCard = '', $flicked = false) {
    return $this->baseCard->CombatEffectActive();
  }

  function EffectPowerModifier($param, $attached = false) {
    return $this->baseCard->EffectPowerModifier(2);
  }
}

class engage_steel_blue extends Card {
  function __construct($controller) {
    $this->cardID = "engage_steel_blue";
    $this->controller = $controller;
    $this->baseCard = new engage_steel($this->cardID, $this->controller);
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    $this->baseCard->PlayAbility();
    return "";
  }

  function CombatEffectActive($parameter = '-', $defendingCard = '', $flicked = false) {
    return $this->baseCard->CombatEffectActive();
  }

  function EffectPowerModifier($param, $attached = false) {
    return $this->baseCard->EffectPowerModifier(1);
  }
}

class cutpurse_rapier extends Card {
  function __construct($controller) {
    $this->cardID = "cutpurse_rapier";
    $this->controller = $controller;
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    return "";
  }

  function AbilityType($index = -1, $from = '-') {
    return "AA";
  }

  function AbilityCost() {
    return 1;
  }

  function AddOnHitTrigger($uniqueID, $source, $targetPlayer, $check) {
    return HeroHitTrigger($this->controller, $this->cardID, $check);
  }

  function HitEffect($cardID, $from = '-', $uniqueID = -1, $target = '-') {
    AddDecisionQueue("MULTIZONEINDICES", $this->controller, "THEIRITEMS:type=T;cardID=gold");
    AddDecisionQueue("CHOOSEMULTIZONE", $this->controller, "<-", 1);
    AddDecisionQueue("MZOP", $this->controller, "GAINCONTROL", 1);
  }
}

class celebrant_broadsword extends Card {
  function __construct($controller) {
    $this->cardID = "celebrant_broadsword";
    $this->controller = $controller;
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    return "";
  }

  function AbilityType($index = -1, $from = '-') {
    return "AA";
  }

  function AbilityCost() {
    return 2;
  }

  function DoesAttackHaveGoAgain() {
    global $CS_CheeredThisTurn;
    return GetClassState($this->controller, $CS_CheeredThisTurn) > 0;
  }
}
