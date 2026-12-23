<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

class DeadwoodDirgeTest extends TestCase
{
    private const RUNECHANTS = ['red' => 3, 'yellow' => 2, 'blue' => 1];

    private static array $results = [];

    public static function setUpBeforeClass(): void
    {
        $script = __DIR__ . '/fixtures/DeadwoodDirgeScenarios.php';
        $output = shell_exec(escapeshellarg(PHP_BINARY) . ' -d memory_limit=1G ' . escapeshellarg($script) . ' 2>&1');
        $decoded = json_decode((string)$output, true);
        if (!is_array($decoded)) {
            self::fail("Scenario script did not return JSON:\n" . $output);
        }
        self::$results = $decoded;
    }

    public function testOffTurnWithoutAnAuraDoesNothing(): void
    {
        foreach (self::RUNECHANTS as $color => $amount) {
            $this->assertSame(['phase' => 'M', 'choices' => '', 'auras' => []], self::$results['offTurnNoAura'][$color], $color);
        }
    }

    public function testOwnTurnWithoutAnAuraDoesNothing(): void
    {
        foreach (self::RUNECHANTS as $color => $amount) {
            $this->assertSame(['phase' => 'M', 'choices' => '', 'auras' => []], self::$results['ownTurnNoAura'][$color], $color);
        }
    }

    public function testOffTurnWithAnAuraDestroysItAndCreatesRunechants(): void
    {
        foreach (self::RUNECHANTS as $color => $amount) {
            $this->assertSame(['phase' => 'CHOOSEMULTIZONE', 'choices' => 'MYAURAS-0', 'auras' => ['spectral_shield']], self::$results['offTurnPrompt'][$color], $color);
            $this->assertSame(['phase' => 'M', 'choices' => '', 'auras' => array_fill(0, $amount, 'runechant')], self::$results['offTurnChosen'][$color], $color);
        }
    }
}
