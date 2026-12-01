<?php
// Deck Class to handle interactions involving the deck

class Deck {

  // Properties
  private $deck = [];
  private $playerID;

  // Constructor
  function __construct($playerID) {
    $this->deck = &GetDeck($playerID);
    $this->playerID = $playerID;
  }

  // Methods
  function Empty() {
    return count($this->deck) == 0;
  }

  function RemainingCards() {
    // Code to return the number of remaining cards in the deck
    return count($this->deck);
  }

  function Remove($indices) {
    if ($indices == "") return "";
    if ($indices === 0 || $indices === "0") {
      if (isset($this->deck[0])) return array_shift($this->deck);
      WriteLog("Something went wrong with removing a card from deck, please submit a bug report");
      return "";
    }
    $indexArr = explode(",", $indices);
    $cardIDs = [];
    for($i=count($indexArr)-1; $i>= 0; --$i) {
      if (isset($this->deck[$indexArr[$i]])) {
        $cardIDs[] = $this->deck[$indexArr[$i]];
        unset($this->deck[$indexArr[$i]]);
      }
      else WriteLog("Something went wrong with removing a card from deck, please submit a bug report");
    }
    $this->deck = array_values($this->deck);
    return implode(",", $cardIDs);
  }

  function Reveal($revealCount=1, $switched=false, $isClash=false) {
    // Code the reveal x number of cards from the top of the deck
    if(CanRevealCards($this->playerID)) {
      if($this->RemainingCards() > 0) {
        $otherPlayer = $this->playerID == 1 ? 2 : 1;
        $deckCount = count($this->deck);
        for($revealedCards = 0; $revealedCards < $revealCount && $deckCount > $revealedCards; $revealedCards++) {
          if (!$switched) WriteLog("👁️‍🗨️Player " . $this->playerID . " reveals " . CardLink($this->deck[$revealedCards], $this->deck[$revealedCards]));
          else WriteLog("👁️‍🗨️Player " . $otherPlayer . " reveals " . CardLink($this->deck[$revealedCards] , $this->deck[$revealedCards]) . " from their opponent's deck!");
          if ($isClash) {
            $char = &GetPlayerCharacter($this->playerID);
            // CLASHDASH: Dash's own deck reveal skip animation for Dash IO since they already see the top of their decks.
            $clashEvent = ($char[0] == "dash_database" || $char[0] == "dash_io") ? "CLASHDASH" : "CLASH";
            AddEvent($clashEvent, $this->playerID . ":" . $this->deck[$revealedCards]);
          } else AddEvent("REVEAL", $this->playerID . ":" . $this->deck[$revealedCards]);
        }
        if(SearchLandmark("korshem_crossroad_of_elements")) KorshemRevealAbility($this->playerID);
        return true;
      } else {
        WriteLog("Your deck is empty. Nothing was revealed.");
        return false;
      }
    }
    return false;
  }

  function Top($remove = false, $amount = 1)
  {
    $cards = [];
    if ($remove) {
      for ($i = 0; $i < $amount && !empty($this->deck); ++$i) {
        $cards[] = array_shift($this->deck);
      }
    } else {
      $deckCount = count($this->deck);
      for ($i = 0; $i < $amount && $i < $deckCount; ++$i) {
        $cards[] = $this->deck[$i];
      }
    }
    return implode(",", $cards);
  }

  function BanishTop($modifier = "-", $banishedBy = "", $amount=1, $banisher="-") {
    global $currentPlayer;
    if($this->Empty()) return "";
    if($banishedBy == "") $banishedBy = $currentPlayer;
    for($i=0; $i<$amount; ++$i)
    {
      $cardID = $this->Remove(0);
      $cardType = CardType($cardID);
      if($modifier == "TCC" && $cardType != "AR" && $cardType != "I" && $cardType != "AA" && !CanPlayAsInstant($cardID)) $modifier = "-";
      WriteLog(CardLink($cardID, $cardID). " was banished.");
      BanishCardForPlayer($cardID, $this->playerID, "DECK", $modifier, $banishedBy, $banisher);
    }
    return $cardID;
  }

  function DestroyTop($amount=1) {
    if($this->Empty()) return "";
    for($i=0; $i<$amount; ++$i)
    {
      $cardID = $this->Remove(0);
      DestroyTopCard($this->playerID);
    }
    return $cardID;
  }

  // 'T' type indicates the card is a token, and a token that leaves the arena ceases to exist.
  private function TokenCeasesToExist($cardID, $destination)
  {
    if (!TypeContains($cardID, "T", $this->playerID)) return false;
    WriteLog(CardLink($cardID) . " is a token. So instead of going on " . $destination . " of the deck, it ceases to exist.");
    return true;
  }

  function AddTop($cardID, $from="GY", $deckIndexModifier=0)
  {
    if ($this->TokenCeasesToExist($cardID, "the top")) return $cardID;
    if ($deckIndexModifier > 0) {
      array_splice($this->deck, $deckIndexModifier, 0, $cardID);
      SendDeckPut($cardID, $this->playerID, "TOP");
    }
    else {
      if (SearchCurrentTurnEffectsEitherPlayer("topsy_turvy")) {
        WriteLog("Things are " . CardLink("topsy_turvy") . " so the card goes to the bottom instead!");
        $this->AddBottom($cardID);
      }
      else {
        array_unshift($this->deck, $cardID);
        SendDeckPut($cardID, $this->playerID, "TOP");
      }
    }
    return $cardID;
  }

  function AddBottom($cardID, $from="GY")
  {
    if ($this->TokenCeasesToExist($cardID, "the bottom")) return $cardID;
    $this->deck[] = $cardID;
    SendDeckPut($cardID, $this->playerID, "BOTTOM");
    return $cardID;
  }

  function Opt($topCardID, $bottomCardID, $from="GY")
  {
    global $gameName;
    $validation = array_merge($topCardID, $this->deck, $bottomCardID);
    $valCounts = array_count_values($validation);
    $valid = true;
    $format = GetCachePiece($gameName, 13);
    foreach($valCounts as $key => $value) {
      if ($value >= 4 && !hasUnlimited($key) && $format != FORMAT_SEALED && $format != FORMAT_DRAFT && $format != FORMAT_OPEN) {
        WriteLog("A card may have been duplicated from opting! Consider undoing and trying the opt again", highlight: true);
        $valid = false;
      }
    }
    for($i = count($topCardID)-1; $i >= 0; --$i) $this->AddTop($topCardID[$i]);
    foreach($bottomCardID as $cardID) $this->AddBottom($cardID);
    return true;
  }

  function GetCard($index) {
    return $this->deck[$index];
  }

  function Shuffle($parameter) {
    if ($parameter == "SKIPSEED") {
      global $randomSeeded;
      $randomSeeded = true;
    }
    // Fisher-Yates in-place: O(n) vs the previous O(n²) build-and-replace
    $n = count($this->deck);
    for ($i = $n - 1; $i > 0; --$i) {
      $j = GetRandom(0, $i);
      $temp = $this->deck[$i];
      $this->deck[$i] = $this->deck[$j];
      $this->deck[$j] = $temp;
    }
    if ($parameter != "SKIPSEED") {
      $player = $this->playerID;
      WriteLog("🔄Player $player deck was shuffled");
      AddEvent("SHUFFLE", $player);
    }
  }
}
