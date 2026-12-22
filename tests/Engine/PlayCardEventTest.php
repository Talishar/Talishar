<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

/**
 * PLAY_CARD and PITCH_CARD events tell the frontend where a card came from, so
 * it can fly the card from that zone onto the stack or into the pitch zone.
 * Value: player:cardID:zone:zoneOwner:slotIndex:handRef:hidden:targetUID
 */

if (!function_exists('AddEvent')) {
    function AddEvent($type, $value) {
        $GLOBALS['events'][] = $type;
        $GLOBALS['events'][] = $value;
    }
}
if (!function_exists('ArsenalPieces')) {
    function ArsenalPieces() { return 7; }
}
if (!function_exists('ActivatedFromGraveyard')) {
    function ActivatedFromGraveyard($cardID) { return $cardID == 'graveyard_ability'; }
}
if (!function_exists('GetPitch')) {
    // Same lookup as the real one once a player's gamestate is built.
    function &GetPitch($player) {
        if ($player == $GLOBALS['myStateBuiltFor']) return $GLOBALS['myPitch'];
        return $GLOBALS['theirPitch'];
    }
}
require_once ROOT_PATH . '/Libraries/HandInstanceIDs.php';
require_once ROOT_PATH . '/CardSetters.php';

class PlayCardEventTest extends TestCase
{
    protected function setUp(): void
    {
        $GLOBALS['events'] = [];
        unset($GLOBALS['playCardSource']);
        $GLOBALS['deckPutSources'] = [];
        $GLOBALS['mainPlayerGamestateStillBuilt'] = false;
        $GLOBALS['myStateBuiltFor'] = 1;
        $GLOBALS['myPitch'] = ['old_card', '1;old_card;3', 'card_b', '1;card_b;30'];
        $GLOBALS['theirPitch'] = ['top_card', '2;top_card;31'];
        $GLOBALS['handInstanceIDs'] = DecodeHandInstanceIDs(json_encode([
            'n' => 9,
            1 => ['h' => ['card_a', 'card_b', 'card_c'], 'i' => ['h4', 'h7', 'h8']],
        ]));
    }

    private function sent(string $type = 'PLAY_CARD'): ?string
    {
        $this->assertLessThanOrEqual(2, count($GLOBALS['events']));
        if (count($GLOBALS['events']) == 0) return null;
        $this->assertSame($type, $GLOBALS['events'][0]);
        return $GLOBALS['events'][1];
    }

    public function testHandPlayCarriesTheCardsHandInstanceID(): void
    {
        SendPlayCardEvent('card_b', 1, 'HAND', 1, 0, '1;card_b;20');
        $this->assertSame('1:card_b:HAND:1:1:h7:OPP:1;card_b;20', $this->sent());
    }

    public function testHandPlayWithoutAMatchingInstanceIDFallsBackToIndex(): void
    {
        SendPlayCardEvent('card_z', 1, 'HAND', 1, 0, 'u');
        $this->assertSame('1:card_z:HAND:1:1:-:OPP:u', $this->sent());
    }

    public function testArsenalPlayUsesTheNotedSlot(): void
    {
        NotePlayCardSource(2, 'ARS', 1);
        SendPlayCardEvent('arrow', 2, 'ARS', -1, 'UP', 'u');
        $this->assertSame('2:arrow:ARS:2:1:-:NONE:u', $this->sent());
        $this->assertArrayNotHasKey('playCardSource', $GLOBALS);
    }

    public function testFaceDownArsenalIsHiddenFromTheOpponent(): void
    {
        NotePlayCardSource(1, 'ARS', 0);
        SendPlayCardEvent('trap', 1, 'ARS', -1, 'DOWN', 'u');
        $this->assertSame('1:trap:ARS:1:0:-:OPP:u', $this->sent());
    }

    public function testOpponentsZonesNameTheirOwner(): void
    {
        SendPlayCardEvent('stolen', 1, 'THEIRARS', 7, 'UP', 'u');
        $this->assertSame('1:stolen:ARS:2:1:-:NONE:u', $this->sent());
        $GLOBALS['events'] = [];
        SendPlayCardEvent('stolen', 2, 'THEIRBANISH', 3, 0, 'u');
        $this->assertSame('2:stolen:BANISH:1:3:-:NONE:u', $this->sent());
    }

    public function testDeckPlayIsHiddenFromEveryone(): void
    {
        SendPlayCardEvent('top_card', 1, 'DECK', -1, 0, 'u');
        $this->assertSame('1:top_card:DECK:1:0:-:ALL:u', $this->sent());
    }

    public function testAbilitiesOfCardsInPlaySendNothing(): void
    {
        foreach (['PLAY', 'EQUIP', 'COMBATCHAINATTACKS', 'PASTCHAINLINK|1'] as $from) {
            SendPlayCardEvent('some_card', 1, $from, 0, 0, 'u');
        }
        SendPlayCardEvent('graveyard_ability', 1, 'GY', 0, 0, 'u');
        $this->assertNull($this->sent());
    }

    public function testGraveyardPlay(): void
    {
        SendPlayCardEvent('ghost', 1, 'GY', 6, 0, 'u');
        $this->assertSame('1:ghost:GY:1:6:-:NONE:u', $this->sent());
    }

    public function testPitchFromHandTargetsTheNewPitchCard(): void
    {
        SendPitchCardEvent('card_b', 1, 'HAND', 1);
        $this->assertSame('1:card_b:HAND:1:1:h7:OPP:1;card_b;30', $this->sent('PITCH_CARD'));
    }

    public function testPitchFromDeck(): void
    {
        SendPitchCardEvent('top_card', 2, 'DECK');
        $this->assertSame('2:top_card:DECK:2:0:-:ALL:2;top_card;31', $this->sent('PITCH_CARD'));
    }

    public function testPitchAfterRemoveMyHandUsesTheNotedSlotOnce(): void
    {
        // What NoteDeckPutSource records when REMOVEMYHAND takes hand card 1.
        $GLOBALS['deckPutSources'][] = ['player' => 1, 'zone' => 'HAND', 'index' => 1, 'id' => 'h7', 'cardID' => 'card_b'];
        SendPitchCardEvent('card_b', 1, 'NOTED');
        $this->assertSame('1:card_b:HAND:1:1:h7:OPP:1;card_b;30', $this->sent('PITCH_CARD'));
        // Consumed, so the card going to the bottom of the deck later doesn't fly from the hand.
        $GLOBALS['events'] = [];
        SendDeckPut('card_b', 1, 'BOTTOM');
        $this->assertNull($this->sent('DECK_PUT'));
    }

    public function testPitchWithNothingNotedFallsBackToTheHand(): void
    {
        SendPitchCardEvent('card_b', 1, 'NOTED');
        $this->assertSame('1:card_b:HAND:1:-1:-:OPP:1;card_b;30', $this->sent('PITCH_CARD'));
    }
}
