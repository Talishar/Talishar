<?php

global $ChainLinks;
$ChainLinks = new ChainLinks();

class ChainLinks {

	// Properties
	private $chain = [];

	// Constructor
	function __construct() {
		global $chainLinks;
		$this->chain = &$chainLinks;
	}

	function GetLink($linkNum) {
		return new ChainLink($linkNum);
	}

	function NumLinks() {
			return count($this->chain);
	}

	function LastLink() {
		return new ChainLink($this->NumLinks() - 1);
	}

  	function SearchChainLinks($type="-", $talent="-", $maxCost=-1) {
		$found = [];
		$numLinks = $this->NumLinks();
		for ($i = 0; $i < $numLinks; ++$i) {
			$Link = $this->GetLink($i);
			$numCards = $Link->NumCards();
			for ($j = 0; $j < $numCards; ++$j) {
				$Card = $Link->GetLinkCard($j, true);
				$cardID = $Card->ID();
				$player = $Card->PlayerID();
				if ($type != "-" && !TypeContains($cardID, $type)) continue;
				if ($talent != "-" && !TalentContains($cardID, $talent, $player)) continue;
				if ($maxCost != -1 && CardCost($cardID) > $maxCost) continue;
				$found[] = $cardID;
			}
		}
		return implode(",", $found);
  }

	// finds a past chain link's attack by unique ID, even if it has since left the chain
	function FindAttackUID($uid) {
		if ($uid === "" || $uid === "-" || $uid == -1) return new LinkCard(-1, -1);
		$numLinks = $this->NumLinks();
		for ($i = 0; $i < $numLinks; ++$i) {
			$Card = $this->GetLink($i)->AttackCard();
			if ($Card->UniqueID() == $uid) return $Card;
		}
		return new LinkCard(-1, -1);
	}

	function RemoveOriginUID($uid) {
		$numLinks = $this->NumLinks();
		for ($i = 0; $i < $numLinks; ++$i) {
			$Link = $this->GetLink($i);
			$numCards = $Link->NumCards();
			for ($j = 0; $j < $numCards; ++$j) {
				$Card = $Link->GetLinkCard($j, true);
				if ($Card->OriginUniqueID() == $uid) {
					$Card->Remove();
					return true;
				}
			}
		}
		return false;
	}
}

class ChainLink {

  // Properties
  	private $link = [];
	private $linkSummary = null;
	private $linkNum;

  // Constructor
  function __construct($linkNum) {
    global $chainLinks;
    $this->linkNum = $linkNum;
    if (isset($chainLinks[$linkNum])) {
      $this->link = &$chainLinks[$linkNum];
    }
  }

	private function LoadSummary() {
		if ($this->linkSummary === null) {
			global $chainLinkSummary;
			$summaryPieces = ChainLinkSummaryPieces();
			$this->linkSummary = array_slice($chainLinkSummary, $this->linkNum * $summaryPieces, $summaryPieces);
		}
	}

	function NumCards() {
		return intdiv(count($this->link), ChainLinksPieces());
	}

	function FindCardUID($uid) {
		$count = count($this->link);
		if ($count == 0) return new LinkCard($this->linkNum, -1);
		$chainLinksPieces = ChainLinksPieces();
		for ($i = 0; $i < $count; $i += $chainLinksPieces) {
			if ($this->link[$i + 2] == 0) continue;
      		if ($this->link[$i + 8] == $uid) return new LinkCard($this->linkNum, $i);
		}
    	return new LinkCard($this->linkNum, -1);
	}

	function FindCardID($id, $player="-") {
		$count = count($this->link);
		if ($count == 0) return new LinkCard($this->linkNum, -1);
		$chainLinksPieces = ChainLinksPieces();
		for ($i = 0; $i < $count; $i += $chainLinksPieces) {
			if ($player != "-" && $this->link[$i + 1] != $player) continue;
      if ($this->link[$i] == $id) return new LinkCard($this->linkNum, $i);
    }
    return new LinkCard($this->linkNum, -1);
	}

	function GetLinkCard($index, $cardNumber=false) {
		if ($cardNumber) $index *= ChainLinksPieces();
		return new LinkCard($this->linkNum, $index);
	}

	function AttackCard() {
		return $this->GetLinkCard(0);
	}

	function DamageDealt() {
		$this->LoadSummary();
		return $this->linkSummary[0] ?? 0;
	}

	function TotalAttack() {
		$this->LoadSummary();
		return $this->linkSummary[1] ?? 0;
	}

	function Talents() {
		$this->LoadSummary();
		return $this->linkSummary[2] ?? "-";
	}

	function AddTalent($tal) {
		$this->LoadSummary();
		if ($this->linkSummary[2] == "-") $this->linkSummary[2] = $tal;
		else $this->linkSummary[2] .= ",$tal";
	}

	function Class() {
		$this->LoadSummary();
		return $this->linkSummary[3] ?? "-";
	}

	function ListofNames() {
		$this->LoadSummary();
		return $this->linkSummary[4] ?? "";
	}

	function HitOnLink() {
		$this->LoadSummary();
		return $this->linkSummary[5] ?? 0;
	}

	function ModifiedBaseAttack() {
		$this->LoadSummary();
		return $this->linkSummary[6] ?? 0;
	}

	function ModalPlayAbility() {
		$this->LoadSummary();
		return $this->linkSummary[7] ?? "-";
	}

	function Colors() {
		$this->LoadSummary();
		return $this->linkSummary[8] ?? "-";
	}
}

class LinkCard {
	private $link = [];
	private $index;
	private $linkNum;

	// Constructor
	function __construct($linkNum, $index) {
		global $chainLinks, $chainLinkSummary;
		if ($index != -1 && isset($chainLinks[$linkNum]))
			$this->link = &$chainLinks[$linkNum];
		else
			$this->link = [];
		$this->index = $index;
		$this->linkNum = $linkNum;
	}

	function Index() {
		return $this->index;
	}

	function ID() {
		return $this->link[$this->index] ?? "-";
	}

	function CardID() {
		return $this->ID();
	}

	function PlayerID() {
		return $this->link[$this->index+1] ?? "-";
	}

	function StillOnChain() {
		return $this->link[$this->index+2] ?? 0;
	}

	function From() {
		return $this->link[$this->index+3] ?? "-";
	}

	function PowerModifier() {
		return $this->link[$this->index+4] ?? 0;
	}

	function TotalPower() {
		$powerModifiers = [];
		$player = $this->PlayerID();
		$cardID = $this->ID();
		$power = PowerValue($cardID, $player, "CC");
		if(PowerCantBeModified($cardID)) return $power;
		$powerValue = ModifiedPowerValue($cardID, $player, "CC", $cardID, $this->index);
		$powerValue += AuraPowerModifiers("$this->index-$this->linkNum", $powerModifiers);
		$powerValue += ItemsPowerModifiers($cardID, $player, "CC");
		$powerValue += $this->PowerModifier();//Combat chain power modifier
		return $powerValue;
	}

	function DefenseModifier() {
		return $this->link[$this->index+5] ?? 0;
	}

	function AddedOnHits() {
		return $this->link[$this->index+6] ?? "";
	}

	function AddBuff($effectID) {
		if (!isset($this->link[$this->index+6])) return;
		if ($this->link[$this->index+6] == "" || $this->link[$this->index+6] == "-")
			$this->link[$this->index+6] = $effectID;
		else
			$this->link[$this->index+6] .= ",$effectID";
	}

	function OriginalCardID() {
		return $this->link[$this->index+7] ?? "";
	}

	function OriginUniqueID() {
		return $this->link[$this->index+8] ?? "";
	}

	function UniqueID() {
		return $this->OriginUniqueID();
	}

	function NumTimesUsed() {
		return $this->link[$this->index+9] ?? 0;
	}

	function AddUse($n=1) {
		if (isset($this->link[$this->index + 9]))
			$this->link[$this->index + 9] += $n;
	}

	function Remove() {
		if (isset($this->link[$this->index+2]))
			$this->link[$this->index+2] = 0;
	}

	function Bounce() {
		if ($this->index == -1) return;
		$otherPlayer = $this->PlayerID() == 1 ? 2 : 1;
		$destPlayer = str_contains($this->From(), "THEIR") ? $otherPlayer : $this->PlayerID();
		AddPlayerHand($this->OriginalCardID(), $destPlayer, "CC");
		$this->Remove();
	}

	function Destroy($agent = "-", $banish = false, $effectSource="-") {
		global $currentPlayer;
		if ($agent == "-") $agent = $currentPlayer;
		if ($this->ID() == "-" || !$this->StillOnChain()) return;
		LogDisruptionStats($this->PlayerID(), $this->ID(), $agent);
		$card = GetClass($this->ID(), $this->PlayerID());
		if ($card != "-") $card->LeavesCombatChainAbility();
		if (TypeContains($this->ID(), "E")) {
			if (SubtypeContains($this->ID(), "Item")) {
				$uid = $this->OriginUniqueID();
				$Items = new Items($this->PlayerID());
				$TargetItem = $Items->FindCardUID($uid);
				if ($banish)
					$TargetItem->Banish();
				else
					$TargetItem->Destroy();
			}
			else {
				$index = FindCharacterIndex($this->PlayerID(), $this->ID());
				DestroyCharacter($this->PlayerID(), $index, animateDestroy: $agent != $this->PlayerID(), wasBanished: $banish);
			}
		}
		else {
			if ($banish)
				BanishCardForPlayer($this->ID(), $this->PlayerID(), "CC", "Source-$effectSource", $effectSource, banisher:$agent);
			else
				AddGraveyard($this->OriginalCardID(), $this->PlayerID(), "CC", $agent, uniqueID:$this->UniqueID());
			$this->Remove();
		}
	}
}
