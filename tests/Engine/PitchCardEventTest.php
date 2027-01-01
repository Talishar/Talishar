<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

/**
 * PITCH_CARD events tell the frontend where a card came from, so it can fly the
 * card from that zone into the pitch zone.
 * Value: player:cardID:zone:zoneOwner:slotIndex:handRef:hidden:pitchUID
 */

if (!function_exists('AddEvent')) {
    function AddEvent($type, $value) {
        $GLOBALS['events'][] = $type;
        $GLOBALS['events'][] = $value;
    }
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

class PitchCardEventTest extends TestCase
{
    protected function setUp(): void
    {
        $GLOBALS['events'] = [];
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

    private function sent(string $type = 'PITCH_CARD'): ?string
    {
        $this->assertLessThanOrEqual(2, count($GLOBALS['events']));
        if (count($GLOBALS['events']) == 0) return null;
        $this->assertSame($type, $GLOBALS['events'][0]);
        return $GLOBALS['events'][1];
    }

    public function testPitchFromHandTargetsTheNewPitchCard(): void
    {
        SendPitchCardEvent('card_b', 1, 'HAND', 1);
        $this->assertSame('1:card_b:HAND:1:1:h7:OPP:1;card_b;30', $this->sent());
    }

    public function testPitchFromDeck(): void
    {
        SendPitchCardEvent('top_card', 2, 'DECK');
        $this->assertSame('2:top_card:DECK:2:0:-:ALL:2;top_card;31', $this->sent());
    }

    public function testPitchAfterRemoveMyHandUsesTheNotedSlotOnce(): void
    {
        // What NoteDeckPutSource records when REMOVEMYHAND takes hand card 1.
        $GLOBALS['deckPutSources'][] = ['player' => 1, 'zone' => 'HAND', 'index' => 1, 'id' => 'h7', 'cardID' => 'card_b'];
        SendPitchCardEvent('card_b', 1, 'NOTED');
        $this->assertSame('1:card_b:HAND:1:1:h7:OPP:1;card_b;30', $this->sent());
        // Consumed, so the card going to the bottom of the deck later doesn't fly from the hand.
        $GLOBALS['events'] = [];
        SendDeckPut('card_b', 1, 'BOTTOM');
        $this->assertNull($this->sent('DECK_PUT'));
    }

    public function testPitchWithNothingNotedFallsBackToTheHand(): void
    {
        SendPitchCardEvent('card_b', 1, 'NOTED');
        $this->assertSame('1:card_b:HAND:1:-1:-:OPP:1;card_b;30', $this->sent());
    }
}
