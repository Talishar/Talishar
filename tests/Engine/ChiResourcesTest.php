<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

/**
 * Chi {c} resources are tracked as part of the floating pool:
 * $resources = [floating total, owed total, floating chi, owed chi].
 * Chi cards create chi when pitched, and chi is always spent first.
 */

if (!function_exists('GetResources')) {
    function &GetResources($player) {
        if ($player == 1) return $GLOBALS['p1Resources'];
        return $GLOBALS['p2Resources'];
    }
}
if (!function_exists('PitchValue')) {
    function PitchValue($cardID) { return $GLOBALS['chiTestPitchValues'][$cardID] ?? 0; }
}
if (!function_exists('SubtypeContains')) {
    function SubtypeContains($cardID, $subtype, $player = "", $uniqueID = "") {
        return $subtype == "Chi" && str_contains($cardID, "inner_chi");
    }
}
require_once ROOT_PATH . '/CardSetters.php';

class ChiResourcesTest extends TestCase
{
    protected function setUp(): void
    {
        $GLOBALS['p1Resources'] = [0, 0, 0, 0];
        $GLOBALS['p2Resources'] = [0, 0, 0, 0];
        $GLOBALS['chiTestPitchValues'] = ['MST010_inner_chi_blue' => 3, 'sink_below_red' => 1];
    }

    public function testPitchingChiCardCreatesChi(): void
    {
        GainPitchResources(1, 'MST010_inner_chi_blue');
        $this->assertSame([3, 0, 3, 0], $GLOBALS['p1Resources']);
    }

    public function testPitchingOtherCardCreatesRegularResources(): void
    {
        GainPitchResources(1, 'sink_below_red');
        $this->assertSame([1, 0, 0, 0], $GLOBALS['p1Resources']);
    }

    public function testGainResourcesDefaultsToRegular(): void
    {
        GainResources(2, 1);
        GainChi(3, 1);
        $this->assertSame(5, $GLOBALS['p1Resources'][0]);
        $this->assertSame(3, FloatingChi(1));
    }

    public function testSpendingUsesChiFirst(): void
    {
        GainResources(2, 1);
        GainChi(3, 1);
        SpendResources(1, 1);
        $this->assertSame(4, $GLOBALS['p1Resources'][0]);
        $this->assertSame(2, FloatingChi(1));
        SpendResources(1, 3);
        $this->assertSame(1, $GLOBALS['p1Resources'][0]);
        $this->assertSame(0, FloatingChi(1));
    }

    public function testSpendingNeverGoesNegative(): void
    {
        GainChi(1, 1);
        SpendResources(1, 4);
        $this->assertSame(0, $GLOBALS['p1Resources'][0]);
        $this->assertSame(0, FloatingChi(1));
    }

    public function testChiOwedCountsOnlyFloatingChi(): void
    {
        $GLOBALS['p1Resources'] = [3, 3, 0, 3];
        $this->assertSame(3, ChiOwed(1), 'Three regular resources do not pay a chi cost');
        $GLOBALS['p1Resources'] = [3, 3, 3, 3];
        $this->assertSame(0, ChiOwed(1));
    }

    public function testLegacyTwoSlotResourcesStillWork(): void
    {
        $GLOBALS['p1Resources'] = ['2', '0'];
        $this->assertSame(0, FloatingChi(1));
        $this->assertSame(0, ChiOwed(1));
        SpendResources(1, 1);
        $this->assertSame(1, $GLOBALS['p1Resources'][0]);
    }

    public function testClearResourceCostClearsChiOwed(): void
    {
        $GLOBALS['p1Resources'] = [0, 3, 0, 3];
        ClearResourceCost(1);
        $this->assertSame([0, 0, 0, 0], $GLOBALS['p1Resources']);
    }
}
