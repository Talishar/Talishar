<?php

class PlayerCharacter {

  // Properties
  private $char = [];
  private $player = 0;

  // Constructor
  function __construct($player) {
    $this->char = &GetPlayerCharacter($player);
    $this->player = $player;
  }

  // Methods
  function Card($index, $cardNumber=false) {
    if($cardNumber) $index *= CharacterPieces();
    return new CharacterCard($index, $this->player);
  }

  function FindCardUID($uid) {
    $count = count($this->char);
    if ($count == 0) return new CharacterCard(-1, $this->player);
    $characterPieces = CharacterPieces();
    for ($i = 0; $i < $count; $i += $characterPieces) {
      if ($this->char[$i + 11] == $uid) return new CharacterCard($i, $this->player);
    }
    return new CharacterCard(-1, $this->player);
  }

  function FindCardID($id) {
    $count = count($this->char);
    if ($count == 0) return new CharacterCard(-1, $this->player);
    $characterPieces = CharacterPieces();
    for ($i = 0; $i < $count; $i += $characterPieces) {
      if ($this->char[$i] == $id) return new CharacterCard($i, $this->player);
    }
    return new CharacterCard(-1, $this->player);
  }

  function GetSlot($slot) {
    $count = count($this->char);
    if ($count == 0) return new CharacterCard(-1, $this->player);
    $characterPieces = CharacterPieces();
    for ($i = 0; $i < $count; $i += $characterPieces) {
      if ($this->char[$i+15] == $slot) return new CharacterCard($i, $this->player);
    }
    return new CharacterCard(-1, $this->player);
  }

  function NumCards() {
    return intdiv(count($this->char), CharacterPieces());
  }
}

class CharacterCard {
  // Properties
  private $pieces = [];
  private $index;
  private $controller;

  // Constructor
  function __construct($index, $player) {
    if ($index != -1)
      $this->pieces = &GetPlayerCharacter($player);
    else
      $this->pieces = [];
    $this->index = $index;
    $this->controller = $player;
  }

  function Index() {
    return $this->index;
  }

  function CardID() {
    return $this->pieces[$this->index] ?? "-";
  }

  function ID() {
    return $this->CardID();
  }

  function PlayerID() {
    return $this->controller;
  }

  function Become($cardID) {
    global $CS_OriginalHero;
    if ($this->index == 0 && GetClassState($this->controller, $CS_OriginalHero) == "-") {
      SetClassState($this->controller, $CS_OriginalHero, $this->CardID());
    }
    if ($this->index == 0 && $this->CardID() != $cardID) {
      LogHeroTransformStats($this->controller, $cardID);
      $HeroObj = GetClass($this->CardID(), $this->controller);
      if ($HeroObj != "-" && ($HeroObj->Backside() == $cardID || $HeroObj->Frontside() == $cardID)) {
        $side = $HeroObj->Backside() == $cardID ? "BACK" : "FRONT";
        AddEvent("HERO_FLIP", $this->controller . ":" . $this->CardID() . ":" . $cardID . ":" . $side);
      }
    }
    $this->pieces[$this->index] = $cardID;
  }

  function Status() {
    // (2=ready, 1=unavailable, 0=destroyed, 3=Sleeping (Sleep Dart, Crush Confidance, etc)), 4=Dishonored
    return $this->pieces[$this->index+1] ?? 0;
  }

  function Sleep($wake=false) {
    $status = $wake ? 2 : 3;
    if (isset($this->pieces[$this->index+1]))
      $this->pieces[$this->index+1] = $status;
  }

  function SetUsed($status=1) {
    if (isset($this->pieces[$this->index+1])) $this->pieces[$this->index+1] = $status;
  }

  function NumCounters() {
    return intval($this->pieces[$this->index+2] ?? 0);
  }

  function SetCounters($num) {
    if (isset($this->pieces[$this->index + 2]))
      $this->pieces[$this->index + 2] = intval($num);
  }

  function AddCounters($num) {
    if (isset($this->pieces[$this->index + 2]))
      $this->pieces[$this->index + 2] = intval($this->pieces[$this->index + 2]) + intval($num);
  }

  function NumPowerCounters() {
    return $this->pieces[$this->index+3] ?? 0;
  }

  function AddPowerCounters($num) {
    if (isset($this->pieces[$this->index + 3]))
      $this->pieces[$this->index + 3] = intval($this->pieces[$this->index + 3]) + intval($num);
  }

  function NumDefCounters() { //alias
    return $this->NumDefenseCounters();
  }

  function NumDefenseCounters() { //also tracks damage dealt to perched allies
    return $this->pieces[$this->index+4] ?? 0;
  }

  function AddDefenseCounters($num) {
    if (isset($this->pieces[$this->index + 4]))
      $this->pieces[$this->index + 4] = intval($this->pieces[$this->index + 4]) + intval($num);
  }

  function AddDefCounters($num) { //alias
    $this->AddDefenseCounters($num);
  }

  function NumUses() {
    return $this->pieces[$this->index+5] ?? 0;
  }

  function AddUse($n=1) {
    if (isset($this->pieces[$this->index+5])) $this->pieces[$this->index+5] = intval($this->pieces[$this->index+5]) + intval($n);
  }

  function OnChain() {
    // 1 = yes, 0 = no
    return $this->pieces[$this->index+6] ?? 0;
  }

  function FlaggedForDestruction() {
    // 1  = yes, 0 = no
    return $this->pieces[$this->index+7] ?? 0;
  }

  function FlagDestroy($state=1) {
    if (isset($this->pieces[$this->index + 7]))
      $this->pieces[$this->index+7] = $state;
  }

  function Frozen() {
    // 1 = yes, 0 = no
    return $this->pieces[$this->index+8] ?? 0;
  }

  function IsActive() {
    // the "gem", 2 = always active, 1 = yes, 0 = no
    return $this->pieces[$this->index+9] ?? 0;
  }

  function ToggleGem($player=0) {
    $offset = 9;
    if (!is_numeric($this->index)) return;
    if (isset($this->pieces[$this->index+$offset])) {
      $state = $this->pieces[$this->index+$offset]  == "1" ? "0" : "1";
      $this->pieces[$this->index+$offset] = $state;
    }
  }

  function Subcards() {
    // , delimited
    return $this->pieces[$this->index+10] ?? "-";
  }
  
  function AddSubcard($cardID) {
    if (!isset($this->pieces[$this->index + 10])) return "";
    elseif ($this->pieces[$this->index + 10] == "-")
      $this->pieces[$this->index + 10] = $cardID;
    else {
      $this->pieces[$this->index + 10] .= ",$cardID";
    }
    return $cardID;
  }

  function RemoveSubcard($cardID) {
    if (!isset($this->pieces[$this->index + 10])) return;
    $newSubCards = [];
    foreach (explode(",", $this->Subcards()) as $subCard) {
      if ($subCard == $cardID)
        $cardID = "-";
      else
        $newSubCards[] = $subCard;
    }
    if (count($newSubCards) == 0)
      $newSubCards = "-";
    else
      $newSubCards = implode(",", $newSubCards);
    $this->pieces[$this->index+10] = $newSubCards;
  }

  function UniqueID() {
    return $this->pieces[$this->index+11] ?? "-";
  }

  function Facing() {
    // UP or DOWN
    return $this->pieces[$this->index+12] ?? "-";
  }

  function Flip($facing) {
    if (isset($this->pieces[$this->index+12]))
      $this->pieces[$this->index+12] = $facing;
  }

  function Marked() {
    //1 = yes, 0 = no
    return $this->pieces[$this->index+13] ?? 0;
  }

  function Tapped() {
    //1 = yes, 0 = no
    return $this->pieces[$this->index+14] ?? 0;
  }

  function Remove() {
    RemoveCharacter($this->controller, $this->index);
  }

  function Destroy($skipDestroy = false, $wasBanished = false) {
    DestroyCharacter($this->controller, $this->index, $skipDestroy, $wasBanished);
  }

  function Banish($mod="-", $banishedBy="", $banisher="-") {
    if ($this->index != -1) {
      $cardID = $this->CardID();
      $this->Remove();
      return BanishCardForPlayer($cardID, $this->controller, "EQUIP", $mod, $banishedBy, $banisher);
    }
    return -1;
  }

  function Tap($tapState=1, $endStepUntap=false) {
    Tap("MYCHAR-" . $this->index, $this->controller, $tapState, $endStepUntap);
  }

  function TapForCost() { //used when tap is a cost instead of once per turn.
    $this->Tap();
    $this->AddUse();
    $this->SetUsed(2);
  }

  function Slot() {
    return $this->pieces[$this->index+15] ?? "-";
  }

  function Move($slot) {
    if (isset($this->pieces[$this->index+15])) $this->pieces[$this->index+15] = $slot;
  }

  function FlipBecome() {
    $HeroObj = GetClass($this->CardID(), $this->controller);
    $origID = $this->CardID();
    if ($HeroObj == "-") return;
    if ($HeroObj->Backside() != "-") {
      $this->Become($HeroObj->Backside());
    }
    elseif ($HeroObj->Frontside() != $this->CardID()) {
      $this->Become($HeroObj->Frontside());
    }
    WriteLog(CardLink($origID) . " became " . CardLink($this->CardID()) ."!");
  }
}
