<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../Libraries/ArsenalView.php';

class ArsenalViewTest extends TestCase
{
    public function testViewIDDependsOnlyOnInstanceCounter(): void
    {
        $first = ArsenalViewID('1;first_card_red;42');
        $this->assertSame('ars-42', $first);
        $this->assertSame($first, ArsenalViewID('1;other_card_blue;42'));
        $this->assertNotSame($first, ArsenalViewID('1;first_card_red;43'));
    }

    public function testDeckAnimationMatchesTheRenderedInstanceForEitherPlayer(): void
    {
        foreach ([1, 2] as $player) {
            $id = "$player;test_card_red;17";
            $this->assertSame("$player:" . ArsenalViewID($id), ArsenalFromDeckViewValue("$player:$id"));
        }
    }

    public function testInvalidIDsAndEventsAreOmitted(): void
    {
        foreach ([null, '', '-', 'test_card_red', '1;test_card_red;bad', '1;test_card_red;8;extra'] as $id) {
            $this->assertNull(ArsenalViewID($id));
            $this->assertNull(ArsenalFromDeckViewValue("1:$id"));
        }
        $this->assertNull(ArsenalFromDeckViewValue(null));
        $this->assertNull(ArsenalFromDeckViewValue('other:1;test_card_red;8'));
    }
}
