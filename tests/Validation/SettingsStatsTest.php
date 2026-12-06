<?php

use PHPUnit\Framework\TestCase;

require_once ROOT_PATH . '/Libraries/SettingsStats.php';

final class SettingsStatsTest extends TestCase
{
    public function testValidSnapshotIsAccepted(): void
    {
        $parsed = ParseSettingsSnapshot([
            'd' => 'phone',
            'o' => 'landscape',
            's' => [['classicHand', 'off'], ['forcedMobileLayout', '1'], ['soundVolume', '70']],
        ]);

        $this->assertSame([
            'device' => 'phone',
            'orientation' => 'landscape',
            'settings' => [['classicHand', 'off'], ['forcedMobileLayout', '1'], ['soundVolume', '70']],
        ], $parsed);
    }

    public function testUnknownDeviceOrOrientationRejectsTheSnapshot(): void
    {
        $settings = [['classicHand', 'off']];

        $this->assertNull(ParseSettingsSnapshot(['d' => 'watch', 'o' => 'landscape', 's' => $settings]));
        $this->assertNull(ParseSettingsSnapshot(['d' => 'phone', 'o' => 'sideways', 's' => $settings]));
        $this->assertNull(ParseSettingsSnapshot(['o' => 'landscape', 's' => $settings]));
        $this->assertNull(ParseSettingsSnapshot('not a snapshot'));
        $this->assertNull(ParseSettingsSnapshot(null));
    }

    public function testJunkPairsAreDroppedAndTheRestKept(): void
    {
        $parsed = ParseSettingsSnapshot([
            'd' => 'desktop',
            'o' => 'portrait',
            's' => [
                ['bad-name', 'on'],
                ['1startsWithDigit', 'on'],
                ['classicHand', 'maybe'],
                ['cardSize', '1234567'],
                ['onlyKey'],
                ['too', 'many', 'parts'],
                ['k' => 'leftHanded', 'v' => 'on'],
                'not a pair',
                ['leftHanded', 'on'],
            ],
        ]);

        $this->assertSame([['leftHanded', 'on']], $parsed['settings']);
    }

    public function testASettingSentTwiceCountsOnce(): void
    {
        $parsed = ParseSettingsSnapshot([
            'd' => 'tablet',
            'o' => 'landscape',
            's' => [['classicHand', 'off'], ['classicHand', 'on'], ['classicHand', 'off']],
        ]);

        $this->assertSame([['classicHand', 'off']], $parsed['settings']);
    }

    public function testNumbersAreAcceptedAsValues(): void
    {
        $parsed = ParseSettingsSnapshot([
            'd' => 'desktop',
            'o' => 'landscape',
            's' => [['forcedMobileLayout', 2], ['soundVolume', -10]],
        ]);

        $this->assertSame([['forcedMobileLayout', '2']], $parsed['settings']);
    }

    public function testOnlyTheFirst16PairsAreRead(): void
    {
        $pairs = [];
        for ($i = 0; $i < 200; $i++) {
            $pairs[] = ['setting' . $i, 'on'];
        }

        $parsed = ParseSettingsSnapshot(['d' => 'phone', 'o' => 'portrait', 's' => $pairs]);

        $this->assertSame(16, SETTINGS_STATS_MAX_SETTINGS);
        $this->assertCount(SETTINGS_STATS_MAX_SETTINGS, $parsed['settings']);
        $this->assertSame('setting15', end($parsed['settings'])[0]);
    }

    public function testSettingKeysUpTo40Characters(): void
    {
        $this->assertSame(str_repeat('a', 40), SettingsStatsKey(str_repeat('a', 40)));
        $this->assertNull(SettingsStatsKey(str_repeat('a', 41)));
        $this->assertNull(SettingsStatsKey("classicHand\n"));
        $this->assertNull(SettingsStatsKey(''));
    }
}
