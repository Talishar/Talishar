<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

// KanKan games share one deck, stored as player 1's.
class SharedDeckTest extends TestCase
{
    private static array $results = [];

    public static function setUpBeforeClass(): void
    {
        $script = __DIR__ . '/fixtures/SharedDeckScenarios.php';
        $output = shell_exec(escapeshellarg(PHP_BINARY) . ' -d memory_limit=1G ' . escapeshellarg($script) . ' 2>&1');
        $decoded = json_decode((string)$output, true);
        if (!is_array($decoded)) {
            self::fail("Scenario script did not return JSON:\n" . $output);
        }
        self::$results = $decoded;
    }

    public function testBothPlayersDrawFromPlayerOnesDeck(): void
    {
        $expected = ['p1Deck' => ['c', 'd'], 'p2Deck' => [], 'p1Hand' => ['a'], 'p2Hand' => ['b']];
        $this->assertSame($expected, self::$results['sharedDrawFromMyView']);
    }

    public function testSharingHoldsWhenPlayerTwoIsViewing(): void
    {
        $expected = ['p1Deck' => ['c', 'd'], 'p2Deck' => [], 'p1Hand' => ['b'], 'p2Hand' => ['a']];
        $this->assertSame($expected, self::$results['sharedDrawFromTheirView']);
    }

    public function testSharingHoldsInTheMainPlayerView(): void
    {
        $expected = ['p1Deck' => ['b', 'c', 'd', 'z'], 'p2Deck' => [], 'p1Hand' => [], 'p2Hand' => ['a']];
        $this->assertSame($expected, self::$results['sharedMainPlayerView']);
    }

    public function testOpponentDeckZoneIsTheSharedDeck(): void
    {
        $this->assertTrue(self::$results['sharedIsShared']);
        $this->assertSame(['a', 'b', 'c', 'd'], self::$results['sharedTheirDeckZone']);
    }

    public function testOtherFormatsKeepSeparateDecks(): void
    {
        $this->assertFalse(self::$results['normalIsShared']);
        $expected = ['p1Deck' => ['b'], 'p2Deck' => ['y'], 'p1Hand' => ['a'], 'p2Hand' => ['x']];
        $this->assertSame($expected, self::$results['normalDraw']);
    }
}
